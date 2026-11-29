<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace local_syllabus\local\access;

use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;

/**
 * Single evaluator of the effective permission (ADR-003, HU-GEN-01, HU-EQU-08).
 *
 * Effective permission = active user + entry capability + current assignment + scope + action +
 * state of the record. Every protected operation (pages, external functions, pluginfile, tasks,
 * observers and the public API) calls require_access() with a target loaded from the server.
 * Capabilities are always checked with doanything = false, so the site administrator gains no
 * academic authority without a grant (HU-EQU-14, threat T-02).
 *
 * Cost of one check: one query for the user, cached capability checks and, only when the user may
 * act through an assignment, one indexed query for their assignments in the unit, plus one more
 * for the authority (D-015) or input (D-060) rules when the action needs it.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class permission_service {
    /** @var string History action of a denied attempt. */
    public const HISTORY_DENIED = 'access_denied';

    /**
     * Evaluates an action without side effects, for instance to decide which buttons to show.
     *
     * A visible button is never an authorisation: the operation itself calls require_access().
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param target $target Record loaded from the server.
     * @return decision
     */
    public static function check(int $userid, string $action, target $target): decision {
        global $DB;

        $rule = policy::rule($action);

        if (!self::is_active_user($userid)) {
            return decision::deny(decision::REASON_USER);
        }
        if ($rule['unittypes'] && !in_array($target->unittype, $rule['unittypes'], true)) {
            return decision::deny(decision::REASON_UNITTYPE);
        }

        // Entry capability: institutional grants first, then the roles that could act by assignment.
        // Only the catalogue capability lets site administrators through without a role (D-070).
        $context = \core\context\system::instance();
        foreach ($rule['institutional'] as $capability => $capacity) {
            $doanything = in_array($capability, policy::SITEADMIN_CAPABILITIES, true);
            if (has_capability($capability, $context, $userid, $doanything)) {
                return self::check_state($rule, $target, $capacity);
            }
        }
        $roles = array_values(array_filter(
            $rule['roles'],
            fn(string $role): bool => has_capability(policy::role_capability($role), $context, $userid, false)
        ));
        if (!$roles) {
            return decision::deny(decision::REASON_CAPABILITY);
        }

        // Assignments of the user in the owner unit of the record.
        $assignments = $DB->get_records(
            'local_syllabus_assignment',
            ['userid' => $userid, 'unitid' => $target->unitid],
            '',
            'id, role, subjectid, deliveryid, timestart, timeend, timerevoked'
        );

        $now = institutional_clock::now();
        $denial = decision::deny(decision::REASON_SCOPE);
        $rank = 0;
        foreach ($assignments as $assignment) {
            if (!self::covers($assignment, $target)) {
                continue;
            }
            $state = validity_calculator::state($assignment, $now);
            $granted = in_array($assignment->role, $rule['roles'], true);
            if ($state !== validity_calculator::ACTIVE) {
                if ($granted) {
                    self::keep($denial, $rank, self::validity_reason($state), 3);
                }
                continue;
            }
            if (!$granted) {
                self::keep($denial, $rank, decision::REASON_ACTION, 2);
                continue;
            }
            if (!in_array($assignment->role, $roles, true)) {
                self::keep($denial, $rank, decision::REASON_CAPABILITY, 4);
                continue;
            }
            $principal = $assignment->role === policy::ROLE_RESPONSIBLE;
            if ($rule['authority'] && $principal && self::is_displaced((int) $assignment->id, $target->unitid, $now)) {
                self::keep($denial, $rank, decision::REASON_SUBSTITUTED, 5);
                continue;
            }
            $lead = in_array($assignment->role, policy::LEAD_ROLES, true);
            if ($rule['inputrule'] && $lead && self::has_current_inputcollab($target->subjectid, $now)) {
                self::keep($denial, $rank, decision::REASON_ACTION, 5);
                continue;
            }
            $result = self::check_state($rule, $target, policy::capacity($assignment->role));
            if ($result->allowed) {
                return $result;
            }
            self::keep($denial, $rank, decision::REASON_STATE, 6);
        }
        return $denial;
    }

    /**
     * Requires an action: returns the decision if allowed; otherwise records the attempt and throws.
     *
     * The denied attempt is written to the history with the precise reason, while the exception
     * carries a generic message. Call it before opening the transaction of the operation, so that
     * the entry is kept when the operation does not run.
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param target $target Record loaded from the server.
     * @return decision The allowed decision, with the capacity in which the user acts.
     * @throws access_denied_exception If the action is not allowed.
     */
    public static function require_access(int $userid, string $action, target $target): decision {
        $decision = self::check($userid, $action, $target);
        if ($decision->allowed) {
            return $decision;
        }
        if ($userid > 0) {
            recorder::record(
                $target->entitytype,
                $target->entityid,
                $target->unitid,
                self::HISTORY_DENIED,
                $userid,
                null,
                ['attempted' => $action, 'reason' => $decision->reason, 'status' => $target->status]
            );
        }
        throw new access_denied_exception();
    }

    /**
     * Whether the user exists, is not deleted nor suspended, is not the guest and can log in.
     *
     * Read from the database on each check, so a suspension applies to sessions already open.
     *
     * @param int $userid User id.
     * @return bool
     */
    private static function is_active_user(int $userid): bool {
        global $DB;
        if ($userid <= 0 || isguestuser($userid)) {
            return false;
        }
        $user = $DB->get_record('user', ['id' => $userid], 'id, deleted, suspended, auth');
        return $user && !$user->deleted && !$user->suspended && $user->auth !== 'nologin';
    }

    /**
     * Whether the scope of an assignment covers the record.
     *
     * @param \stdClass $assignment Assignment of the user in the owner unit.
     * @param target $target Record.
     * @return bool
     */
    private static function covers(\stdClass $assignment, target $target): bool {
        return match (policy::role_scope($assignment->role)) {
            policy::SCOPE_UNIT => true,
            policy::SCOPE_SUBJECT => $target->subjectid > 0 && (int) $assignment->subjectid === $target->subjectid,
            policy::SCOPE_DELIVERY => $target->deliveryid > 0 && (int) $assignment->deliveryid === $target->deliveryid,
        };
    }

    /**
     * Whether a current substitute displaces the principal academic lead (D-015).
     *
     * @param int $assignmentid Assignment of the principal.
     * @param int $unitid Unit.
     * @param int $now Instant of the check.
     * @return bool
     */
    private static function is_displaced(int $assignmentid, int $unitid, int $now): bool {
        global $DB;
        $substitutes = $DB->get_records_select(
            'local_syllabus_assignment',
            'unitid = :unitid AND role = :role AND principalid IN (0, :principalid) AND (timerevoked = 0 OR timerevoked > :now)',
            ['unitid' => $unitid, 'role' => policy::ROLE_SUBSTITUTE, 'principalid' => $assignmentid, 'now' => $now],
            '',
            'id, timestart, timeend, timerevoked'
        );
        foreach ($substitutes as $substitute) {
            if (validity_calculator::is_active($substitute, $now)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the subject has an inputs collaborator with a current assignment (D-060).
     *
     * @param int $subjectid Subject.
     * @param int $now Instant of the check.
     * @return bool
     */
    private static function has_current_inputcollab(int $subjectid, int $now): bool {
        global $DB;
        $collaborators = $DB->get_records_select(
            'local_syllabus_assignment',
            'subjectid = :subjectid AND role = :role AND (timerevoked = 0 OR timerevoked > :now)',
            ['subjectid' => $subjectid, 'role' => policy::ROLE_INPUTCOLLAB, 'now' => $now],
            '',
            'id, timestart, timeend, timerevoked'
        );
        foreach ($collaborators as $collaborator) {
            if (validity_calculator::is_active($collaborator, $now)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Checks the state of the record once a grant matched.
     *
     * @param array $rule Rule of the action.
     * @param target $target Record.
     * @param string $capacity Capacity of the grant.
     * @return decision
     */
    private static function check_state(array $rule, target $target, string $capacity): decision {
        if ($rule['states'] && !in_array($target->status, $rule['states'], true)) {
            return decision::deny(decision::REASON_STATE);
        }
        return decision::allow($capacity);
    }

    /**
     * Reason of a denial for a validity state.
     *
     * @param string $state Validity state other than active.
     * @return string
     */
    private static function validity_reason(string $state): string {
        return match ($state) {
            validity_calculator::SCHEDULED => decision::REASON_SCHEDULED,
            validity_calculator::REVOKED => decision::REASON_REVOKED,
            default => decision::REASON_EXPIRED,
        };
    }

    /**
     * Keeps the most informative denial: the one that got furthest in the evaluation.
     *
     * @param decision $denial Current denial, replaced if the new one ranks higher.
     * @param int $rank Rank of the current denial.
     * @param string $reason New reason.
     * @param int $newrank Rank of the new reason.
     */
    private static function keep(decision &$denial, int &$rank, string $reason, int $newrank): void {
        if ($newrank > $rank) {
            $denial = decision::deny($reason);
            $rank = $newrank;
        }
    }
}
