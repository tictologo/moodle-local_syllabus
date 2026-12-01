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
 * check_for_display() answers the same question to decide what a page shows (buttons, rows of a list): it keeps the
 * rows it reads (user, assignments, substitutes, inputs collaborators and the revision of a delivery) in a request
 * cache, so a list with many rows reads them once per unit (BD-04, S19). The cache starts empty in each request, so a
 * page that decides at its start what to show (even whether to open) reads the database as check() would; it is emptied
 * by every change of an assignment and of the revision of a delivery, and is never read by check() nor require_access():
 * an operation always evaluates against the database. A suspension made in the same request applies to every operation
 * at once and to what pages show from the next request.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class permission_service {
    /** @var string History action of a denied attempt. */
    public const HISTORY_DENIED = 'access_denied';

    /** @var string History action of a reading done through the read-only view of site administrators (D-083). */
    public const HISTORY_ADMINVIEW = 'admin_view';

    /** @var bool Whether the evaluation in course only decides what a page shows (check_for_display()). */
    private static bool $display = false;

    /** @var array<string, string> Loader of target for each entity type that an entry point may receive by id. */
    private const LOADERS = [
        target::UNIT => 'unit',
        target::SUBJECT => 'subject',
        target::SYLLABUS_REVISION => 'syllabus_revision',
        target::DELIVERY => 'delivery',
        target::OUTCOME_REVISION => 'outcome_revision',
        target::PLAN => 'plan',
        target::PLAN_REVISION => 'plan_revision',
        target::REQUEST => 'request',
    ];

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
        $decision = self::evaluate($userid, $action, $target);
        // A site administrator reads what no assignment opens to them, and only reads (D-083). The denials that do
        // not depend on the person (wrong target, inactive user, type of unit) stand.
        $fixed = [decision::REASON_TARGET, decision::REASON_USER, decision::REASON_UNITTYPE];
        if (
            !$decision->allowed && !in_array($decision->reason, $fixed, true)
            && in_array($action, policy::VIEWALL_ACTIONS, true)
            && has_capability(policy::VIEWALL_CAPABILITY, \core\context\system::instance(), $userid, true)
        ) {
            return decision::allow(policy::CAPACITY_ADMINVIEW);
        }
        return $decision;
    }

    /**
     * Evaluates an action only to decide what a page shows: a button, a link or a row of a list (BD-04, S19).
     *
     * Same answer as check(), with the rows it reads kept in the request cache. Never call it to authorise an
     * operation: the operation calls require_access(), which does not read that cache.
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param target $target Record loaded from the server.
     * @return decision
     */
    public static function check_for_display(int $userid, string $action, target $target): decision {
        $previous = self::$display;
        self::$display = true;
        try {
            return self::check($userid, $action, $target);
        } finally {
            self::$display = $previous;
        }
    }

    /**
     * Empties the request cache of check_for_display(), after any change of an assignment or of the revision of a
     * delivery.
     */
    public static function forget_display(): void {
        \cache::make('local_syllabus', 'displayaccess')->purge();
    }

    /**
     * Reads through the request cache when the evaluation is only for display; otherwise straight from the database.
     *
     * @param string $key Key of the cache (letters, digits and underscores).
     * @param callable $read Reader of the value from the database.
     * @return mixed
     */
    private static function remembered(string $key, callable $read): mixed {
        if (!self::$display) {
            return $read();
        }
        $cache = \cache::make('local_syllabus', 'displayaccess');
        $value = $cache->get($key);
        if ($value === false) {
            $value = ['v' => $read()];
            $cache->set($key, $value);
        }
        return $value['v'];
    }

    /**
     * Evaluates an action by grants and assignments only, without the read-only view of site administrators.
     *
     * The public API reads on behalf of the people of a project: the global reading of D-083 belongs to the interface of
     * Syllabus and never opens a reading through the API (D-091 a). Without side effects, like check().
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param target $target Record loaded from the server.
     * @return decision
     */
    public static function check_assigned(int $userid, string $action, target $target): decision {
        return self::evaluate($userid, $action, $target);
    }

    /**
     * Evaluates an action by grants and assignments only; see check().
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param target $target Record loaded from the server.
     * @return decision
     */
    private static function evaluate(int $userid, string $action, target $target): decision {
        global $DB;

        $rule = policy::rule($action);

        if ($rule['targets'] !== null && !in_array($target->entitytype, $rule['targets'], true)) {
            debugging("Syllabus action {$action} does not accept a target of type {$target->entitytype}", DEBUG_DEVELOPER);
            return decision::deny(decision::REASON_TARGET);
        }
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
        $assignments = self::remembered('a_' . $userid . '_' . $target->unitid, fn(): array => $DB->get_records(
            'local_syllabus_assignment',
            ['userid' => $userid, 'unitid' => $target->unitid],
            '',
            'id, role, subjectid, deliveryid, principalid, timestart, timeend, timerevoked'
        ));

        $now = institutional_clock::now();
        $denial = decision::deny(decision::REASON_SCOPE);
        $rank = 0;
        foreach ($assignments as $assignment) {
            if (!$rule['unitwide'] && !self::covers($assignment, $target)) {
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
            $staterule = isset($rule['rolestates'][$assignment->role])
                ? ['states' => $rule['rolestates'][$assignment->role]] + $rule
                : $rule;
            $result = self::check_state($staterule, $target, policy::capacity($assignment->role));
            if ($result->allowed) {
                if ($assignment->role === policy::ROLE_SUBSTITUTE) {
                    $principal = self::substituted_principal((int) $assignment->principalid, $target->unitid, $now);
                    return decision::allow((string) $result->capacity, $principal);
                }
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
            if ($decision->capacity === policy::CAPACITY_ADMINVIEW) {
                // Every reading of a site administrator stays in the history, not hidden as an assignment (D-083).
                recorder::record(
                    $target->entitytype,
                    $target->entityid,
                    $target->unitid,
                    self::HISTORY_ADMINVIEW,
                    $userid,
                    policy::CAPACITY_ADMINVIEW,
                    ['attempted' => $action]
                );
            }
            return $decision;
        }
        self::record_denial($userid, $action, $target, $decision->reason);
        throw new access_denied_exception();
    }

    /**
     * Loads the target by the id that an entry point received and requires the action on it.
     *
     * A missing record is denied and recorded like any other denial, with the same generic
     * exception, so a client cannot tell a missing id from one it may not use (CA-GEN-02.4).
     *
     * @param int $userid User who acts.
     * @param string $action One of the constants of action.
     * @param string $entitytype Entity type expected by the entry point (a target:: constant with a loader).
     * @param int $entityid Id received from the client.
     * @return target The target, loaded from the server and allowed.
     * @throws access_denied_exception If the record is missing or the action is not allowed.
     * @throws \coding_exception If the entity type has no loader or the action does not accept it.
     */
    public static function require_access_by_id(int $userid, string $action, string $entitytype, int $entityid): target {
        $targets = policy::rule($action)['targets'];
        $accepted = $targets === null || in_array($entitytype, $targets, true);
        if (!isset(self::LOADERS[$entitytype]) || !$accepted) {
            throw new \coding_exception("No Syllabus target loader of type {$entitytype} for the action {$action}");
        }
        try {
            $target = call_user_func([target::class, self::LOADERS[$entitytype]], $entityid);
        } catch (access_denied_exception $e) {
            self::deny_not_found($userid, $action, $entitytype, $entityid);
        }
        self::require_access($userid, $action, $target);
        return $target;
    }

    /**
     * Denies an attempt on a record that does not exist or does not belong where it was asked for.
     *
     * Every entry point that loads a record by an id received uses it, so that the response is the generic one and
     * the attempt is recorded with the same reason (CA-GEN-02.4).
     *
     * @param int $userid User who acted.
     * @param string $action Attempted action.
     * @param string $entitytype Type of the record that was looked for.
     * @param int $requestedid Id received.
     * @param array $extra Further details for the history, such as the unit the id was tried under.
     * @throws access_denied_exception Always.
     */
    public static function deny_not_found(
        int $userid,
        string $action,
        string $entitytype,
        int $requestedid,
        array $extra = []
    ): never {
        // Not attributed to an entity or unit that was never verified: the id received goes in the details only.
        $missing = new target($entitytype, 0, 0, '');
        self::record_denial($userid, $action, $missing, decision::REASON_NOTFOUND, ['requestedid' => $requestedid] + $extra);
        throw new access_denied_exception();
    }

    /**
     * Denies an attempt of a user who holds no assignment where the action applies, such as an inbox (CA-APR-01.4).
     *
     * No record is involved: the history keeps the attempted action with the scope reason.
     *
     * @param int $userid User who acted.
     * @param string $action Attempted action.
     * @param string $entitytype Type of the records the action is about.
     * @throws access_denied_exception Always.
     */
    public static function deny_without_scope(int $userid, string $action, string $entitytype): never {
        self::record_denial($userid, $action, new target($entitytype, 0, 0, ''), decision::REASON_SCOPE);
        throw new access_denied_exception();
    }

    /**
     * Denies an action that the matrix allowed but a rule of the operation refuses, such as the authorship of a
     * withdrawal (D-034): the attempt stays in the history with the reason, the user gets the generic denial.
     *
     * @param int $userid User who acted.
     * @param string $action Attempted action.
     * @param target $target Record loaded from the server.
     * @param string $reason One of the decision::REASON_ constants.
     * @throws access_denied_exception Always.
     */
    public static function deny(int $userid, string $action, target $target, string $reason): never {
        self::record_denial($userid, $action, $target, $reason);
        throw new access_denied_exception();
    }

    /**
     * Records an attempt that the matrix allowed but for the state of the record, without throwing: the operation then
     * answers its own conflict message to the authorised user (Codex S9-S10, H6). Only the action, the reason and the
     * state are stored, never the text of the record.
     *
     * @param int $userid User who acted.
     * @param string $action Attempted action.
     * @param target $target Record loaded from the server.
     */
    public static function record_state_refusal(int $userid, string $action, target $target): void {
        self::record_denial($userid, $action, $target, decision::REASON_STATE);
    }

    /**
     * Writes a denied attempt to the history, with the precise reason (never shown to the user).
     *
     * @param int $userid User who acted; nothing is written for the guest or a visitor (0).
     * @param string $action Attempted action.
     * @param target $target Target; for a missing record, only its type (entity and unit 0).
     * @param string $reason One of the decision::REASON_ constants.
     * @param array $extra Further details, such as the id received for a missing record.
     */
    private static function record_denial(int $userid, string $action, target $target, string $reason, array $extra = []): void {
        if ($userid <= 0) {
            return;
        }
        $details = ['attempted' => $action, 'reason' => $reason, 'status' => $target->status] + $extra;
        recorder::record($target->entitytype, $target->entityid, $target->unitid, self::HISTORY_DENIED, $userid, null, $details);
    }

    /**
     * Whether the user exists, is not deleted nor suspended, is not the guest and can log in.
     *
     * Read from the database on each check, so a suspension applies to sessions already open; only the evaluation for
     * display keeps it for the rest of the request (check_for_display()).
     *
     * @param int $userid User id.
     * @return bool
     */
    public static function is_active_user(int $userid): bool {
        global $DB;
        if ($userid <= 0 || isguestuser($userid)) {
            return false;
        }
        return self::remembered('u_' . $userid, function () use ($DB, $userid): bool {
            $user = $DB->get_record('user', ['id' => $userid], 'id, deleted, suspended, auth');
            return $user && !$user->deleted && !$user->suspended && $user->auth !== 'nologin';
        });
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
            policy::SCOPE_DELIVERY => self::covers_delivery($assignment, $target),
        };
    }

    /**
     * Whether an assignment on a delivery covers the record: that delivery, or the exact revision of the syllabus it is
     * linked to, which the disciplinary reviewer reads (CA-INS-10.1, CA-EQU-05.1). Nothing else of the subject.
     *
     * @param \stdClass $assignment Assignment with a delivery scope.
     * @param target $target Record.
     * @return bool
     */
    private static function covers_delivery(\stdClass $assignment, target $target): bool {
        global $DB;
        $deliveryid = (int) $assignment->deliveryid;
        if ($deliveryid <= 0) {
            return false;
        }
        if ($target->entitytype === target::SYLLABUS_REVISION) {
            $revid = (int) self::remembered('d_' . $deliveryid, fn(): int => (int) $DB->get_field(
                'local_syllabus_delivery',
                'syllabusrevid',
                ['id' => $deliveryid]
            ));
            return $revid > 0 && $revid === $target->entityid;
        }
        return $target->deliveryid === $deliveryid;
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
        $substitutes = self::remembered('s_' . $unitid . '_' . $assignmentid, fn(): array => $DB->get_records_select(
            'local_syllabus_assignment',
            'unitid = :unitid AND role = :role AND principalid IN (0, :principalid) AND (timerevoked = 0 OR timerevoked > :now)',
            ['unitid' => $unitid, 'role' => policy::ROLE_SUBSTITUTE, 'principalid' => $assignmentid, 'now' => $now],
            '',
            'id, timestart, timeend, timerevoked'
        ));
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
        $collaborators = self::remembered('c_' . $subjectid, fn(): array => $DB->get_records_select(
            'local_syllabus_assignment',
            'subjectid = :subjectid AND role = :role AND (timerevoked = 0 OR timerevoked > :now)',
            ['subjectid' => $subjectid, 'role' => policy::ROLE_INPUTCOLLAB, 'now' => $now],
            '',
            'id, timestart, timeend, timerevoked'
        ));
        foreach ($collaborators as $collaborator) {
            if (validity_calculator::is_active($collaborator, $now)) {
                return true;
            }
        }
        return false;
    }

    /**
     * User replaced by a substitute: the principal named in the substitution, or the current principal of the unit.
     *
     * @param int $principalid Assignment of the principal named in the substitution; 0 if none.
     * @param int $unitid Unit.
     * @param int $now Instant.
     * @return int User id, 0 if the unit has no principal.
     */
    private static function substituted_principal(int $principalid, int $unitid, int $now): int {
        global $DB;
        if ($principalid) {
            return (int) $DB->get_field('local_syllabus_assignment', 'userid', ['id' => $principalid]);
        }
        $principals = $DB->get_records(
            'local_syllabus_assignment',
            ['unitid' => $unitid, 'role' => policy::ROLE_RESPONSIBLE],
            'timestart DESC',
            'id, userid, timestart, timeend, timerevoked'
        );
        foreach ($principals as $principal) {
            if (validity_calculator::is_active($principal, $now)) {
                return (int) $principal->userid;
            }
        }
        return 0;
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
