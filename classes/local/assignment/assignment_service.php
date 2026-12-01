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

namespace local_syllabus\local\assignment;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\access\validity_calculator;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Academic team of a unit: assignments, substitutions, deanery, extensions and revocations (HU-EQU-01 to 04, 07, 09, 10).
 *
 * The curriculum manager assigns the academic lead, the substitute, the deanery and the supervisors (institutional
 * roles); the academic lead with current authority assigns the collaborators of the own subjects (team roles,
 * D-001, D-012, Q-50). Nobody assigns themselves (RN-EQU-28). The validity is never stored: it is derived at each
 * check by validity_calculator (HU-EQU-06), so nothing here depends on cron.
 *
 * Dates are whole institutional days: timestart is 00:00:00 of the first day and timeend 00:00:00 of the last
 * day (0 = open), the last day included. New assignments, extensions and shortenings never reach into the past,
 * so the history of who held a role on a given day does not change after the fact.
 *
 * Every write takes the common lock of units and catalogues (code_generator::with_lock) and validates again under
 * it, so two managers cannot leave two principals or two substitutes of the same unit at the same instant
 * (CA-EQU-01.2, RN-EQU-16).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignment_service {
    /** @var string Entity type of an assignment in the history. */
    public const ENTITY = 'assignment';

    /** @var string Component of a collaborator: syllabi. */
    public const COMPONENT_SYLLABUS = 'syllabus';

    /** @var string Component of a collaborator: academic inputs. */
    public const COMPONENT_INPUTS = 'inputs';

    /** @var array<string, string> Role of each component (RN-EQU-06, RN-EQU-18). */
    public const COMPONENT_ROLES = [
        self::COMPONENT_SYLLABUS => policy::ROLE_SYLLABUSCOLLAB,
        self::COMPONENT_INPUTS => policy::ROLE_INPUTCOLLAB,
    ];

    /** @var string[] Roles that the curriculum manager assigns (docs/diseno/capabilities.md, section 3). */
    public const INSTITUTIONAL_ROLES = [
        policy::ROLE_RESPONSIBLE,
        policy::ROLE_SUBSTITUTE,
        policy::ROLE_DEANERY,
        policy::ROLE_SUPERVISOR,
    ];

    /** @var string[] Roles that the academic lead assigns. The reviewer arrives with the deliveries (HU-EQU-05, S10). */
    public const TEAM_ROLES = [policy::ROLE_SYLLABUSCOLLAB, policy::ROLE_INPUTCOLLAB, policy::ROLE_REVIEWER];

    /** @var string[] Roles whose final date is mandatory (D-015, RN-EQU-06, Q-49). */
    public const END_REQUIRED = [
        policy::ROLE_SUBSTITUTE,
        policy::ROLE_SYLLABUSCOLLAB,
        policy::ROLE_INPUTCOLLAB,
        policy::ROLE_REVIEWER,
    ];

    /** @var string[] Roles with a single person at any instant of a unit: the principal and the substitute (RN-EQU-16). */
    private const SINGLE_ROLES = [policy::ROLE_RESPONSIBLE, policy::ROLE_SUBSTITUTE];

    /** @var string[] Denials of an actor without any relation to the unit of an assignment: told like a missing id. */
    private const FOREIGN_REASONS = [
        decision::REASON_CAPABILITY,
        decision::REASON_SCOPE,
        decision::REASON_ACTION,
        decision::REASON_UNITTYPE,
        decision::REASON_TARGET,
    ];

    /** @var int Most people in one operation: bounded work per request. */
    public const MAX_USERS = 20;

    /** @var int Most people found by one search of candidates. */
    public const MAX_CANDIDATES = 30;

    /** @var int Most subjects in one operation. */
    public const MAX_SUBJECTS = 30;

    /** @var int Most assignments created by one operation (people × subjects × components). */
    public const MAX_ROWS = 200;

    /** @var int Most units of one bulk assignment of a supervisor (HU-PRO-13). */
    public const MAX_BULK_UNITS = 200;

    /** @var int Most rows of the team or of «My work» listed on one page. */
    public const MAX_LIST = 500;

    /** @var string History kind of the reminders of the final date, deleted when the date changes (CA-EQU-11 E1). */
    public const REMINDER_END = 'assignmentend';

    /** @var string History kind of the reminders of the first day. */
    public const REMINDER_START = 'assignmentstart';

    /** @var string Table of the assignments. */
    private const TABLE = 'local_syllabus_assignment';

    /** @var string Columns of an assignment used by the validity calculator and the views. */
    private const FIELDS = 'id, userid, role, unitid, subjectid, deliveryid, principalid, timestart, timeend, timerevoked, '
        . 'revokedby, revokereason, createdby, timecreated';

    /**
     * Action that authorises managing an assignment role.
     *
     * @param string $role Assignment role.
     * @return string action::ASSIGNMENT_MANAGE_INSTITUTIONAL or action::ASSIGNMENT_MANAGE_TEAM.
     */
    public static function manage_action(string $role): string {
        if (in_array($role, self::INSTITUTIONAL_ROLES, true)) {
            return action::ASSIGNMENT_MANAGE_INSTITUTIONAL;
        }
        if (in_array($role, self::TEAM_ROLES, true)) {
            return action::ASSIGNMENT_MANAGE_TEAM;
        }
        throw new \coding_exception('Unknown Syllabus assignment role: ' . $role);
    }

    /**
     * Validates an institutional assignment on the server, whatever the client sent.
     *
     * @param int $actorid Curriculum manager.
     * @param int $unitid Unit, already authorised.
     * @param string $role responsible, substitute, deanery or supervisor.
     * @param array $data userids (int[]), timestart, timeend (0 = open) and replace (close the current principal).
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_institutional(int $actorid, int $unitid, string $role, array $data): array {
        if (!in_array($role, self::INSTITUTIONAL_ROLES, true)) {
            throw new \coding_exception('Not an institutional role: ' . $role);
        }
        $errors = [];
        $userids = self::clean_ids($data['userids'] ?? []);
        self::check_people($errors, $actorid, $userids, !in_array($role, self::SINGLE_ROLES, true));
        [$start, $end] = self::check_dates($errors, $role, $data);
        if ($errors) {
            return $errors;
        }

        $assignments = self::unit_assignments($unitid);
        if (in_array($role, self::SINGLE_ROLES, true)) {
            // One principal and one substitute at any instant of the unit (CA-EQU-01.2, CA-EQU-09 E1).
            $overlapping = self::overlapping($assignments, $role, $start, $end);
            $replace = $role === policy::ROLE_RESPONSIBLE && !empty($data['replace']);
            if ($overlapping && !$replace) {
                $errors['userids'] = get_string('error:assignoverlap' . $role, 'local_syllabus');
            } else if ($overlapping && self::replace_plan($overlapping, $start) === null) {
                $errors['replace'] = get_string('error:assignreplace', 'local_syllabus');
            }
        }
        if ($role === policy::ROLE_SUBSTITUTE) {
            $principal = self::principal_at($assignments, $start);
            if ($principal && in_array((int) $principal->userid, $userids, true)) {
                $errors['userids'] = get_string('error:substituteprincipal', 'local_syllabus');
            }
        }
        if (!in_array($role, self::SINGLE_ROLES, true)) {
            // The same person twice in the same role and unit at the same time is a duplicate (CA-EQU-02 E1).
            foreach ($userids as $userid) {
                if (self::overlapping($assignments, $role, $start, $end, $userid)) {
                    $errors['userids'] = get_string('error:assignduplicate', 'local_syllabus', self::name($userid));
                    break;
                }
            }
        }
        return $errors;
    }

    /**
     * Assigns an academic lead, a substitute, the deanery or supervisors of a unit (HU-EQU-01, 02, 09, 10).
     *
     * @param int $actorid Curriculum manager.
     * @param int $unitid Unit.
     * @param string $role responsible, substitute, deanery or supervisor.
     * @param array $data Fields described in validate_institutional().
     * @return int[] Ids of the new assignments, one per person.
     * @throws access_denied_exception If the actor may not assign institutional roles in the unit.
     * @throws validation_exception If the data is rejected.
     */
    public static function assign_institutional(int $actorid, int $unitid, string $role, array $data): array {
        global $DB;
        [$ids, $closed] = code_generator::with_lock(function () use ($DB, $actorid, $unitid, $role, $data): array {
            // Authorised and validated under the common lock, right before writing: an archiving, a substitution or
            // the end of the actor's assignment confirmed while this operation waited applies to it.
            $decision = self::require_unit_action($actorid, action::ASSIGNMENT_MANAGE_INSTITUTIONAL, $unitid);
            validation_exception::throw_if(self::validate_institutional($actorid, $unitid, $role, $data));
            $userids = self::clean_ids($data['userids']);
            [$start, $end] = self::dates($role, $data);
            $assignments = self::unit_assignments($unitid);
            $now = institutional_clock::now();

            $transaction = $DB->start_delegated_transaction();
            $closed = [];
            if ($role === policy::ROLE_RESPONSIBLE) {
                // The current principal is closed in the same operation: never two at the same instant (CA-EQU-01.2).
                $plan = self::replace_plan(self::overlapping($assignments, $role, $start, $end), $start) ?? [];
                foreach ($plan as $assignmentid => $newend) {
                    $closed[] = self::close($actorid, $assignments[$assignmentid], $newend, $decision->capacity, $now);
                }
            }
            $principal = $role === policy::ROLE_SUBSTITUTE ? self::principal_at($assignments, $start) : null;
            $ids = [];
            foreach ($userids as $userid) {
                $ids[] = self::insert($actorid, $decision->capacity, [
                    'userid' => $userid,
                    'role' => $role,
                    'unitid' => $unitid,
                    'principalid' => $principal ? (int) $principal->id : 0,
                    'timestart' => $start,
                    'timeend' => $end,
                ], $now);
            }
            $transaction->allow_commit();
            return [$ids, $closed];
        });

        foreach ($closed as $assignmentid) {
            self::trigger('assignment_updated', $assignmentid, $actorid);
        }
        foreach ($ids as $assignmentid) {
            self::trigger('assignment_created', $assignmentid, $actorid);
        }
        return $ids;
    }

    /**
     * Assigns one academic supervisor to several concrete units in one operation (HU-PRO-13, D-036).
     *
     * One independent assignment per unit: «every existing unit» is turned into the list of units of the moment, so a
     * unit created later is never covered (CA-PRO-13.2). Without the institutional permission nothing is created
     * (CA-PRO-13.3); an inactive person or wrong dates create nothing either (E1). An archived unit and a unit where
     * the person already supervises in the interval are left out with their reason, and the rest is assigned (E2,
     * CA-PRO-13.4).
     *
     * @param int $actorid Curriculum manager.
     * @param array $data userids (one person), unitids (int[]), timestart and timeend (0 = open).
     * @return array{created: array<int, int>, skipped: array<int, string>} Assignments keyed by unit, and the key of
     *         the reason (archived, duplicate, missing) of each unit left out.
     * @throws access_denied_exception If the actor may not assign supervisors.
     * @throws validation_exception If the person, the dates or the list of units are rejected.
     */
    public static function assign_supervisor_units(int $actorid, array $data): array {
        global $DB;
        $role = policy::ROLE_SUPERVISOR;
        $action = action::ASSIGNMENT_MANAGE_INSTITUTIONAL;
        [$ids, $skipped] = code_generator::with_lock(function () use ($DB, $actorid, $data, $role, $action): array {
            $errors = [];
            $userids = self::clean_ids($data['userids'] ?? []);
            $unitids = self::clean_ids($data['unitids'] ?? []);
            if (count($unitids) > self::MAX_BULK_UNITS) {
                // Bounded work per request, before any query.
                throw new validation_exception([
                    'unitids' => get_string('error:bulktoomanyunits', 'local_syllabus', self::MAX_BULK_UNITS),
                ]);
            }
            // The permission comes first, so a user without it learns nothing about the people or the units: the
            // institutional grant, even if no unit exists, and then each unit.
            permission_service::require_access($actorid, $action, target::active_units());
            $decisions = [];
            $skipped = [];
            foreach ($unitids as $unitid) {
                try {
                    $target = target::unit($unitid);
                } catch (access_denied_exception $e) {
                    $skipped[$unitid] = 'missing';
                    continue;
                }
                $decision = permission_service::check($actorid, $action, $target);
                if (!$decision->allowed && $decision->reason === decision::REASON_STATE) {
                    // An archived unit is read only (CA-PRO-05.3): left out, the rest goes on (CA-PRO-13.4).
                    $skipped[$unitid] = 'archived';
                    continue;
                }
                if (!$decision->allowed) {
                    // Any other denial is the actor's (capability, user): nothing is created (CA-PRO-13.3).
                    permission_service::deny($actorid, $action, $target, (string) $decision->reason);
                }
                $decisions[$unitid] = $decision;
            }
            if (!$unitids) {
                $errors['unitids'] = get_string('required');
            }
            self::check_people($errors, $actorid, $userids, false);
            [$start, $end] = self::check_dates($errors, $role, $data);
            validation_exception::throw_if($errors);
            $userid = reset($userids);

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $ids = [];
            foreach ($decisions as $unitid => $decision) {
                if (self::overlapping(self::unit_assignments($unitid, [$role]), $role, $start, $end, $userid)) {
                    // Already supervises there in the interval: that unit is left out and reported (E2).
                    $skipped[$unitid] = 'duplicate';
                    continue;
                }
                $ids[$unitid] = self::insert($actorid, $decision->capacity, [
                    'userid' => $userid,
                    'role' => $role,
                    'unitid' => $unitid,
                    'timestart' => $start,
                    'timeend' => $end,
                ], $now);
            }
            $transaction->allow_commit();
            return [$ids, $skipped];
        });

        foreach ($ids as $assignmentid) {
            self::trigger('assignment_created', $assignmentid, $actorid);
        }
        return ['created' => $ids, 'skipped' => $skipped];
    }

    /**
     * Validates an assignment of collaborators on the server (HU-EQU-04).
     *
     * One row per person, subject and component. If any row is invalid no assignment of the batch is created, and
     * the message names the row (CA-EQU-04.6).
     *
     * @param int $actorid Academic lead with current authority.
     * @param int $unitid Owner unit of the subjects.
     * @param array $data userids, subjectids (int[]), components (syllabus, inputs), timestart and timeend (required).
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_team(int $actorid, int $unitid, array $data): array {
        global $DB;
        $errors = [];
        $userids = self::clean_ids($data['userids'] ?? []);
        $subjectids = self::clean_ids($data['subjectids'] ?? []);
        $components = array_values(array_intersect(array_keys(self::COMPONENT_ROLES), (array) ($data['components'] ?? [])));

        self::check_people($errors, $actorid, $userids, true);
        if (!$subjectids) {
            $errors['subjectids'] = get_string('required');
        } else if (count($subjectids) > self::MAX_SUBJECTS) {
            $errors['subjectids'] = get_string('error:assigntoomanysubjects', 'local_syllabus', self::MAX_SUBJECTS);
        }
        if (!$components) {
            $errors['components'] = get_string('error:assigncomponent', 'local_syllabus');
        }
        [$start, $end] = self::check_dates($errors, policy::ROLE_SYLLABUSCOLLAB, $data);
        if ($errors) {
            return $errors;
        }
        if (count($userids) * count($subjectids) * count($components) > self::MAX_ROWS) {
            return ['subjectids' => get_string('error:assigntoomanyrows', 'local_syllabus', self::MAX_ROWS)];
        }

        // Only subjects owned by the unit and active: a common subject of another unit is assigned by its
        // department, even when it takes part in a plan of this unit (D-001, D-012, CA-EQU-04.7).
        // Only those records are read, so an id of another unit and a missing one get the same answer, which names
        // no subject of the other unit (T-01).
        [$insql, $inparams] = $DB->get_in_or_equal($subjectids, SQL_PARAMS_NAMED, 'subject');
        $subjects = $DB->get_records_select(
            'local_syllabus_subject',
            "id {$insql} AND unitid = :unitid AND status = 1",
            $inparams + ['unitid' => $unitid],
            '',
            'id, code'
        );
        $invalid = array_diff($subjectids, array_keys($subjects));
        if ($invalid) {
            // The row is named by the id received, which tells nothing the client did not send (CA-EQU-04.6).
            $rows = implode(', ', array_map(fn(int $id): string => '#' . $id, $invalid));
            return ['subjectids' => get_string('error:assignsubject', 'local_syllabus', $rows)];
        }

        $assignments = self::unit_assignments($unitid);
        foreach ($userids as $userid) {
            foreach ($subjectids as $subjectid) {
                foreach ($components as $component) {
                    $role = self::COMPONENT_ROLES[$component];
                    if (self::overlapping($assignments, $role, $start, $end, $userid, $subjectid)) {
                        $row = (object) [
                            'user' => self::name($userid),
                            'subject' => $subjects[$subjectid]->code,
                            'component' => get_string('component:' . $component, 'local_syllabus'),
                        ];
                        return ['userids' => get_string('error:assignduplicaterow', 'local_syllabus', $row)];
                    }
                }
            }
        }
        return [];
    }

    /**
     * Assigns syllabus or inputs collaborators to subjects of the unit, one assignment per row (HU-EQU-04).
     *
     * @param int $actorid Academic lead with current authority (the principal does not act during a substitution).
     * @param int $unitid Owner unit.
     * @param array $data Fields described in validate_team().
     * @return int[] Ids of the new assignments.
     * @throws access_denied_exception If the actor may not manage the team of the unit.
     * @throws validation_exception If any row is rejected; then nothing is created.
     */
    public static function assign_team(int $actorid, int $unitid, array $data): array {
        global $DB;
        $ids = code_generator::with_lock(function () use ($DB, $actorid, $unitid, $data): array {
            // Authorised under the lock: a substitution confirmed during the wait takes the authority away.
            $decision = self::require_unit_action($actorid, action::ASSIGNMENT_MANAGE_TEAM, $unitid);
            validation_exception::throw_if(self::validate_team($actorid, $unitid, $data));
            [$start, $end] = self::dates(policy::ROLE_SYLLABUSCOLLAB, $data);
            $components = array_values(array_intersect(array_keys(self::COMPONENT_ROLES), (array) $data['components']));
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $ids = [];
            foreach (self::clean_ids($data['userids']) as $userid) {
                foreach (self::clean_ids($data['subjectids']) as $subjectid) {
                    foreach ($components as $component) {
                        $ids[] = self::insert($actorid, $decision->capacity, [
                            'userid' => $userid,
                            'role' => self::COMPONENT_ROLES[$component],
                            'unitid' => $unitid,
                            'subjectid' => $subjectid,
                            'timestart' => $start,
                            'timeend' => $end,
                        ], $now);
                    }
                }
            }
            $transaction->allow_commit();
            return $ids;
        });

        foreach ($ids as $assignmentid) {
            self::trigger('assignment_created', $assignmentid, $actorid);
        }
        return $ids;
    }

    /**
     * Validates a disciplinary reviewer of a delivery (HU-EQU-05): one active person, other than the actor, with a
     * final date, on a draft or pending delivery of a subject owned by the unit, without another overlapping reviewer
     * assignment of the same person on it.
     *
     * @param int $actorid Academic lead with current authority.
     * @param int $deliveryid Delivery.
     * @param array $data userids (one), timestart and timeend (required).
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_reviewer(int $actorid, int $deliveryid, array $data): array {
        global $DB;
        $errors = [];
        $userids = self::clean_ids($data['userids'] ?? []);
        self::check_people($errors, $actorid, $userids, false);
        [$start, $end] = self::check_dates($errors, policy::ROLE_REVIEWER, $data);
        $delivery = $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid], 'id, subjectid');
        // The review supports a valuation still to come: never on a decided delivery, nor on one of an archived subject
        // or unit, which the target reports as archived.
        if (!$delivery || !in_array(target::delivery($deliveryid)->status, ['draft', 'pending'], true)) {
            $errors['userids'] = get_string('error:reviewerstate', 'local_syllabus');
        }
        if ($errors) {
            return $errors;
        }
        $unitid = (int) $DB->get_field('local_syllabus_subject', 'unitid', ['id' => $delivery->subjectid]);
        $userid = (int) $userids[0];
        $assignments = self::unit_assignments($unitid, [policy::ROLE_REVIEWER, policy::ROLE_INPUTCOLLAB]);
        $reviewers = array_filter(
            $assignments,
            fn(\stdClass $assignment): bool => (int) $assignment->deliveryid === $deliveryid
        );
        if (self::overlapping($reviewers, policy::ROLE_REVIEWER, $start, $end, $userid)) {
            return ['userids' => get_string('error:reviewerduplicate', 'local_syllabus')];
        }
        // Whoever prepares the inputs of the subject does not review them nor reads the comments (QN-INS-9, D-087 c).
        if (self::overlapping($assignments, policy::ROLE_INPUTCOLLAB, $start, $end, $userid, (int) $delivery->subjectid)) {
            return ['userids' => get_string('error:reviewercollab', 'local_syllabus')];
        }
        return [];
    }

    /**
     * Assigns a disciplinary reviewer to one delivery: it reads it and comments, never edits nor decides (HU-EQU-05,
     * D-028, D-036).
     *
     * @param int $actorid Academic lead of the owner unit with current authority.
     * @param int $deliveryid Delivery.
     * @param array $data Fields described in validate_reviewer().
     * @return int Id of the new assignment.
     * @throws access_denied_exception If the actor may not manage the team of the unit or the delivery is unknown.
     * @throws validation_exception If the person, the dates or the state of the delivery are rejected.
     */
    public static function assign_reviewer(int $actorid, int $deliveryid, array $data): int {
        global $DB;
        $delivery = $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid], 'id, subjectid');
        if (!$delivery) {
            permission_service::deny_not_found($actorid, action::ASSIGNMENT_MANAGE_TEAM, target::DELIVERY, $deliveryid);
        }
        $unitid = (int) $DB->get_field('local_syllabus_subject', 'unitid', ['id' => $delivery->subjectid], MUST_EXIST);
        $id = code_generator::with_lock(function () use ($DB, $actorid, $unitid, $delivery, $data): int {
            $decision = self::require_unit_action($actorid, action::ASSIGNMENT_MANAGE_TEAM, $unitid);
            validation_exception::throw_if(self::validate_reviewer($actorid, (int) $delivery->id, $data));
            [$start, $end] = self::dates(policy::ROLE_REVIEWER, $data);
            $userids = self::clean_ids($data['userids']);
            $transaction = $DB->start_delegated_transaction();
            $id = self::insert($actorid, $decision->capacity, [
                'userid' => (int) $userids[0],
                'role' => policy::ROLE_REVIEWER,
                'unitid' => $unitid,
                'subjectid' => (int) $delivery->subjectid,
                'deliveryid' => (int) $delivery->id,
                'timestart' => $start,
                'timeend' => $end,
            ], institutional_clock::now());
            $transaction->allow_commit();
            return $id;
        });
        self::trigger('assignment_created', $id, $actorid);
        return $id;
    }

    /**
     * Loads an assignment and requires the action that manages its role, or denies it like a missing record.
     *
     * @param int $actorid User who acts.
     * @param int $assignmentid Assignment id received by the entry point.
     * @return array{0: \stdClass, 1: \local_syllabus\local\access\decision} The assignment and the allowed decision.
     * @throws access_denied_exception If the assignment does not exist or the actor may not manage it.
     */
    public static function require_manage(int $actorid, int $assignmentid): array {
        global $DB;
        $assignment = $DB->get_record(self::TABLE, ['id' => $assignmentid], self::FIELDS);
        if (!$assignment) {
            permission_service::deny_not_found($actorid, action::ASSIGNMENT_MANAGE_INSTITUTIONAL, self::ENTITY, $assignmentid);
        }
        $action = self::manage_action($assignment->role);
        $target = target::unit((int) $assignment->unitid);
        $decision = permission_service::check($actorid, $action, $target);
        if ($decision->allowed) {
            return [$assignment, $decision];
        }
        if (in_array($decision->reason, self::FOREIGN_REASONS, true)) {
            // An assignment the actor has nothing to do with is denied like a missing one, without attributing the
            // attempt to its real unit, so that the history does not tell them apart (CA-GEN-02.4).
            permission_service::deny_not_found($actorid, $action, self::ENTITY, $assignmentid);
        }
        // Denied within the unit (an ended assignment, a substitution, an archived unit): recorded with its reason.
        return [$assignment, permission_service::require_access($actorid, $action, $target)];
    }

    /**
     * Requires an action on a unit received by id and returns the allowed decision.
     *
     * @param int $actorid User who acts.
     * @param string $action Action on the unit.
     * @param int $unitid Unit.
     * @return decision
     * @throws access_denied_exception If the unit is missing or the action is not allowed.
     */
    private static function require_unit_action(int $actorid, string $action, int $unitid): decision {
        $target = permission_service::require_access_by_id($actorid, $action, target::UNIT, $unitid);
        return permission_service::require_access($actorid, $action, $target);
    }

    /**
     * Validates a new final date of an assignment (HU-EQU-07).
     *
     * @param \stdClass $assignment Assignment.
     * @param int $timeend New final date (any second of the day; 0 = open, only for the roles that allow it).
     * @param string $reason Reason; mandatory when the date is earlier than the current one (E2).
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_extend(\stdClass $assignment, int $timeend, string $reason): array {
        $now = institutional_clock::now();
        $state = validity_calculator::state($assignment, $now);
        if ($state === validity_calculator::REVOKED) {
            // A revoked assignment is not reopened: a new one is created (CA-EQU-07.7).
            return ['timeend' => get_string('error:extendrevoked', 'local_syllabus')];
        }
        $end = $timeend > 0 ? institutional_clock::day_start($timeend) : 0;
        if ($end === 0 && in_array($assignment->role, self::END_REQUIRED, true)) {
            return ['timeend' => get_string('error:assignendrequired', 'local_syllabus')];
        }
        if ($end !== 0 && $end < (int) $assignment->timestart) {
            return ['timeend' => get_string('error:assignendbeforestart', 'local_syllabus')];
        }
        if ($end !== 0 && $end < institutional_clock::day_start($now)) {
            return ['timeend' => get_string('error:assignendpast', 'local_syllabus')];
        }
        $current = (int) $assignment->timeend;
        if ($end === $current) {
            return ['timeend' => get_string('error:extendsame', 'local_syllabus')];
        }
        $shorter = $current === 0 || ($end !== 0 && $end < $current);
        if ($shorter && trim($reason) === '') {
            return ['reason' => get_string('error:shortenreason', 'local_syllabus')];
        }
        $others = array_filter(
            self::unit_assignments((int) $assignment->unitid),
            fn(\stdClass $other): bool => (int) $other->id !== (int) $assignment->id
        );
        $single = in_array($assignment->role, self::SINGLE_ROLES, true);
        $userid = $single ? null : (int) $assignment->userid;
        $start = (int) $assignment->timestart;
        if (self::overlapping($others, $assignment->role, $start, $end, $userid, (int) $assignment->subjectid)) {
            $key = $single ? 'error:assignoverlap' . $assignment->role : 'error:extendoverlap';
            return ['timeend' => get_string($key, 'local_syllabus')];
        }
        return [];
    }

    /**
     * Extends or shortens the final date of an assignment, keeping the previous date in the history (HU-EQU-07).
     *
     * @param int $actorid Grantor: curriculum manager for institutional roles, academic lead for collaborators.
     * @param int $assignmentid Assignment.
     * @param int $timeend New final date (0 = open, only for the roles that allow it).
     * @param string $reason Reason, mandatory when shortening.
     * @throws access_denied_exception If the actor may not manage the assignment.
     * @throws validation_exception If the date is rejected.
     */
    public static function extend(int $actorid, int $assignmentid, int $timeend, string $reason = ''): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $actorid, $assignmentid, $timeend, $reason): void {
            // The assignment is read and the permission required under the lock, right before writing.
            [$assignment, $decision] = self::require_manage($actorid, $assignmentid);
            validation_exception::throw_if(self::validate_extend($assignment, $timeend, $reason));
            $end = $timeend > 0 ? institutional_clock::day_start($timeend) : 0;
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $assignmentid,
                'timeend' => $end,
                'timemodified' => $now,
                'usermodified' => $actorid,
            ]);
            permission_service::forget_display();
            // Reminders are calculated again with the new date (CA-EQU-11 E1).
            $DB->delete_records('local_syllabus_reminder', ['kind' => self::REMINDER_END, 'itemid' => $assignmentid]);
            $unitid = (int) $assignment->unitid;
            recorder::record(self::ENTITY, $assignmentid, $unitid, 'assignment_extend', $actorid, $decision->capacity, [
                'role' => $assignment->role,
                'userid' => (int) $assignment->userid,
                'subjectid' => (int) $assignment->subjectid,
                'oldend' => (int) $assignment->timeend,
                'newend' => $end,
                'reason' => trim($reason),
            ]);
            $transaction->allow_commit();
        });
        self::trigger('assignment_updated', $assignmentid, $actorid);
    }

    /**
     * Validates a revocation.
     *
     * @param \stdClass $assignment Assignment.
     * @param string $reason Reason (mandatory).
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_revoke(\stdClass $assignment, string $reason): array {
        $state = validity_calculator::state($assignment);
        if ($state === validity_calculator::REVOKED || $state === validity_calculator::EXPIRED) {
            return ['reason' => get_string('error:revokeended', 'local_syllabus')];
        }
        if (trim($reason) === '') {
            return ['reason' => get_string('error:revokereason', 'local_syllabus')];
        }
        return [];
    }

    /**
     * Revokes an assignment from this instant, with a reason; contributions and history are kept (HU-EQU-07, RN-EQU-13).
     *
     * Revoking a substitute ends the substitution early and returns the authority to the principal at once (Q-50).
     *
     * @param int $actorid Grantor.
     * @param int $assignmentid Assignment.
     * @param string $reason Reason.
     * @throws access_denied_exception If the actor may not manage the assignment.
     * @throws validation_exception If the assignment already ended or the reason is missing.
     */
    public static function revoke(int $actorid, int $assignmentid, string $reason): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $actorid, $assignmentid, $reason): void {
            [$assignment, $decision] = self::require_manage($actorid, $assignmentid);
            validation_exception::throw_if(self::validate_revoke($assignment, $reason));
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $assignmentid,
                'timerevoked' => $now,
                'revokedby' => $actorid,
                'revokereason' => trim($reason),
                'timemodified' => $now,
                'usermodified' => $actorid,
            ]);
            permission_service::forget_display();
            $unitid = (int) $assignment->unitid;
            recorder::record(self::ENTITY, $assignmentid, $unitid, 'assignment_revoke', $actorid, $decision->capacity, [
                'role' => $assignment->role,
                'userid' => (int) $assignment->userid,
                'subjectid' => (int) $assignment->subjectid,
                'reason' => trim($reason),
            ]);
            $transaction->allow_commit();
        });
        self::trigger('assignment_revoked', $assignmentid, $actorid);
    }

    /**
     * Whether a unit has no current academic authority: no active principal nor substitute (D-017, HU-EQU-10).
     *
     * A deanery assignment alone is not authority: the deanery acts only when registered as lead or
     * substitute (CA-EQU-10.5).
     *
     * @param int $unitid Unit.
     * @param int|null $now Instant; null for now.
     * @return bool
     */
    public static function is_vacant(int $unitid, ?int $now = null): bool {
        $now = $now ?? institutional_clock::now();
        foreach (self::unit_assignments($unitid, policy::LEAD_ROLES) as $assignment) {
            if (validity_calculator::is_active($assignment, $now)) {
                return false;
            }
        }
        return true;
    }

    /**
     * Active units without academic authority where the user has a current assignment, for the alert (CA-EQU-10.1).
     *
     * @param int $userid User.
     * @return \stdClass[] Units (id, code, name), keyed by id.
     */
    public static function vacant_units_of(int $userid): array {
        global $DB;
        $now = institutional_clock::now();
        $sql = "SELECT a.id, a.unitid, a.timestart, a.timeend, a.timerevoked
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
                 WHERE a.userid = :userid AND u.status = 1 AND (a.timerevoked = 0 OR a.timerevoked > :now)";
        $unitids = [];
        foreach ($DB->get_records_sql($sql, ['userid' => $userid, 'now' => $now], 0, self::MAX_LIST) as $assignment) {
            if (validity_calculator::is_active($assignment, $now)) {
                $unitids[(int) $assignment->unitid] = (int) $assignment->unitid;
            }
        }
        if (!$unitids) {
            return [];
        }
        // The authority of every unit in one query, instead of one per unit (bounded by MAX_LIST).
        [$unitsql, $unitparams] = $DB->get_in_or_equal(array_values($unitids), SQL_PARAMS_NAMED, 'unit');
        [$rolesql, $roleparams] = $DB->get_in_or_equal(policy::LEAD_ROLES, SQL_PARAMS_NAMED, 'role');
        $leads = $DB->get_records_select(
            self::TABLE,
            "unitid {$unitsql} AND role {$rolesql} AND (timerevoked = 0 OR timerevoked > :now)",
            $unitparams + $roleparams + ['now' => $now],
            '',
            'id, unitid, timestart, timeend, timerevoked'
        );
        foreach ($leads as $lead) {
            if (validity_calculator::is_active($lead, $now)) {
                unset($unitids[(int) $lead->unitid]);
            }
        }
        return $unitids ? $DB->get_records_list('local_syllabus_unit', 'id', array_values($unitids), 'code', 'id, code, name') : [];
    }

    /**
     * Team of a unit for the team view: every assignment with its person, subject and state (HU-EQU-12).
     *
     * @param int $unitid Unit, already authorised (action::TEAM_VIEW).
     * @return \stdClass[] Rows with the assignment fields, fullname, subjectcode, subjectname, state and principalname.
     */
    public static function unit_team(int $unitid): array {
        global $DB;
        $names = \core_user\fields::for_name()->get_sql('us', true);
        $sql = "SELECT a.id, a.userid, a.role, a.unitid, a.subjectid, a.deliveryid, a.principalid, a.timestart, a.timeend,
                       a.timerevoked, a.revokedby, a.revokereason, a.createdby, a.timecreated,
                       s.code AS subjectcode, s.name AS subjectname {$names->selects}
                  FROM {local_syllabus_assignment} a
                  JOIN {user} us ON us.id = a.userid
             LEFT JOIN {local_syllabus_subject} s ON s.id = a.subjectid
                 WHERE a.unitid = :unitid
              ORDER BY a.timerevoked ASC, a.role ASC, s.code ASC, us.lastname ASC, a.timestart DESC";
        $rows = $DB->get_records_sql($sql, ['unitid' => $unitid] + $names->params, 0, self::MAX_LIST);
        return self::decorate($rows, fn(\stdClass $row): string => fullname($row));
    }

    /**
     * Assignments of a user in every unit, for «My work» (HU-EQU-12, closing test of S3).
     *
     * Ended assignments are listed too, so the user sees that the access ended and why.
     *
     * @param int $userid User (always the current user: nobody reads the work of another person here).
     * @return \stdClass[] Rows with the assignment fields, unitcode, unitname, subjectcode, subjectname and state.
     */
    public static function user_work(int $userid): array {
        global $DB;
        $sql = "SELECT a.id, a.userid, a.role, a.unitid, a.subjectid, a.deliveryid, a.principalid, a.timestart, a.timeend,
                       a.timerevoked, a.revokedby, a.revokereason, a.createdby, a.timecreated,
                       u.code AS unitcode, u.name AS unitname, u.status AS unitstatus,
                       s.code AS subjectcode, s.name AS subjectname
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
             LEFT JOIN {local_syllabus_subject} s ON s.id = a.subjectid
                 WHERE a.userid = :userid
              ORDER BY a.timestart DESC, a.id DESC";
        $rows = $DB->get_records_sql($sql, ['userid' => $userid], 0, self::MAX_LIST);
        return self::decorate($rows, null);
    }

    /**
     * Whether the user has any assignment, current or not, so that «My work» is offered.
     *
     * @param int $userid User.
     * @return bool
     */
    public static function has_any(int $userid): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, ['userid' => $userid]);
    }

    /**
     * Units where the user holds an active academic lead or substitute assignment, for the home page.
     *
     * @param int $userid User.
     * @return \stdClass[] Units (id, code, name), keyed by id.
     */
    public static function led_units(int $userid): array {
        global $DB;
        $now = institutional_clock::now();
        [$insql, $params] = $DB->get_in_or_equal(policy::LEAD_ROLES, SQL_PARAMS_NAMED);
        $sql = "SELECT a.id, a.unitid, a.timestart, a.timeend, a.timerevoked, u.code, u.name
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
                 WHERE a.userid = :userid AND a.role {$insql} AND (a.timerevoked = 0 OR a.timerevoked > :now)
              ORDER BY u.code";
        $units = [];
        foreach ($DB->get_records_sql($sql, $params + ['userid' => $userid, 'now' => $now], 0, self::MAX_LIST) as $row) {
            if (validity_calculator::is_active($row, $now)) {
                $units[(int) $row->unitid] = (object) ['id' => (int) $row->unitid, 'code' => $row->code, 'name' => $row->name];
            }
        }
        return $units;
    }

    /**
     * Active users that match a search, as candidates of an assignment (bounded, server side).
     *
     * The caller has already been authorised to manage assignments of the unit. Moodle roles or categories never
     * grant anything: candidates are only a suggestion (CA-EQU-01.3). The label carries the name and, like the rest of
     * Moodle, the identity fields of the setting showuseridentity only when the actor may see them
     * (moodle/site:viewuseridentity); a field that is not shown is not searched either, so it cannot be probed.
     *
     * @param int $actorid User who searches.
     * @param string $search Text to look for in the name or the identity fields shown (at least two characters).
     * @param int[] $keep Ids already selected in the form; more than MAX_USERS is refused before any query.
     * @param int $limit Most users found by the search.
     * @return array<int, string> Labels keyed by user id.
     * @throws validation_exception If more people than MAX_USERS are kept.
     */
    public static function candidates(int $actorid, string $search, array $keep = [], int $limit = 30): array {
        global $DB, $CFG;
        $keep = self::clean_ids($keep);
        if (count($keep) > self::MAX_USERS) {
            $message = get_string('error:assigntoomanyusers', 'local_syllabus', self::MAX_USERS);
            throw new validation_exception(['userids' => $message]);
        }
        $limit = max(1, min($limit, self::MAX_CANDIDATES));
        $search = trim($search);
        $identity = self::identity_fields($actorid);
        $names = \core_user\fields::for_name()->get_sql('u', true);
        $select = $identity ? ', ' . implode(', ', array_map(fn(string $field): string => 'u.' . $field, $identity)) : '';
        $base = "SELECT u.id {$select} {$names->selects}
                   FROM {user} u
                  WHERE u.deleted = 0 AND u.suspended = 0 AND u.confirmed = 1 AND u.auth <> :nologin AND u.id <> :guest";
        $params = ['nologin' => 'nologin', 'guest' => (int) $CFG->siteguest] + $names->params;
        $users = [];
        if ($keep) {
            [$insql, $inparams] = $DB->get_in_or_equal($keep, SQL_PARAMS_NAMED, 'keep');
            $users += $DB->get_records_sql("{$base} AND u.id {$insql}", $params + $inparams, 0, self::MAX_USERS);
        }
        if (\core_text::strlen($search) >= 2) {
            $like = [];
            foreach (array_merge(['firstname', 'lastname'], $identity) as $i => $field) {
                $like[] = $DB->sql_like('u.' . $field, ':q' . $i, false, false);
                $params['q' . $i] = '%' . $DB->sql_like_escape($search) . '%';
            }
            $fullname = $DB->sql_like($DB->sql_concat('u.firstname', "' '", 'u.lastname'), ':qfull', false, false);
            $params['qfull'] = '%' . $DB->sql_like_escape($search) . '%';
            $sql = "{$base} AND (" . implode(' OR ', $like) . " OR {$fullname}) ORDER BY u.lastname, u.firstname";
            $users += $DB->get_records_sql($sql, $params, 0, $limit);
        }
        $labels = [];
        foreach ($users as $user) {
            $shown = array_filter(array_map(fn(string $field): string => (string) $user->$field, $identity), 'strlen');
            $labels[(int) $user->id] = implode(' · ', array_merge([fullname($user)], $shown));
        }
        return $labels;
    }

    /**
     * Identity fields of the user table that the actor may see in the candidates (setting showuseridentity).
     *
     * @param int $actorid User who searches.
     * @return string[] Field names; empty without moodle/site:viewuseridentity.
     */
    private static function identity_fields(int $actorid): array {
        if (!has_capability('moodle/site:viewuseridentity', \core\context\system::instance(), $actorid)) {
            return [];
        }
        $columns = ['email', 'idnumber', 'username', 'phone1', 'phone2', 'institution', 'department', 'city', 'country'];
        return array_values(array_intersect(\core_user\fields::get_identity_fields(null, false), $columns));
    }

    /**
     * Assignment of the principal academic lead at an instant, if any.
     *
     * @param int $unitid Unit.
     * @param int|null $now Instant; null for now.
     * @return \stdClass|null
     */
    public static function current_principal(int $unitid, ?int $now = null): ?\stdClass {
        $now = $now ?? institutional_clock::now();
        foreach (self::unit_assignments($unitid, [policy::ROLE_RESPONSIBLE]) as $assignment) {
            if (validity_calculator::is_active($assignment, $now)) {
                return $assignment;
            }
        }
        return null;
    }

    /**
     * Users who hold the academic authority of a unit now: the current substitutes or, without them, the principal
     * (D-015). Empty during a vacancy (D-017). Recipients of N1 and N3 (HU-GEN-06).
     *
     * @param int $unitid Unit.
     * @return int[] User ids.
     */
    public static function current_authorities(int $unitid): array {
        $substitutes = self::current_users($unitid, policy::ROLE_SUBSTITUTE);
        if ($substitutes) {
            return $substitutes;
        }
        return self::current_users($unitid, policy::ROLE_RESPONSIBLE);
    }

    /**
     * Disciplinary reviewers of a delivery that are current or still to come (not revoked, not ended), to show who reviews
     * it (HU-EQU-05, AG-41). The caller decides who may see the list.
     *
     * @param int $deliveryid Delivery.
     * @return \stdClass[] id, userid, timestart, timeend and active (whether it is current now), by start.
     */
    public static function delivery_reviewers(int $deliveryid): array {
        global $DB;
        $now = institutional_clock::now();
        $rows = $DB->get_records_select(
            self::TABLE,
            'role = :role AND deliveryid = :deliveryid AND timerevoked = 0',
            ['role' => policy::ROLE_REVIEWER, 'deliveryid' => $deliveryid],
            'timestart, id',
            self::FIELDS
        );
        $list = [];
        foreach ($rows as $row) {
            $row->active = validity_calculator::is_active($row, $now);
            if ($row->active || (int) $row->timestart > $now) {
                $list[] = $row;
            }
        }
        return $list;
    }

    /**
     * Users with a current assignment of a role in a unit.
     *
     * @param int $unitid Unit.
     * @param string $role Role.
     * @param int $subjectid Only the assignments of this subject, if given (collaborators).
     * @return int[] User ids, without repetitions.
     */
    public static function current_users(int $unitid, string $role, int $subjectid = 0): array {
        $now = institutional_clock::now();
        $users = [];
        foreach (self::unit_assignments($unitid, [$role]) as $assignment) {
            if ($subjectid && (int) $assignment->subjectid !== $subjectid) {
                continue;
            }
            if (validity_calculator::is_active($assignment, $now)) {
                $users[(int) $assignment->userid] = (int) $assignment->userid;
            }
        }
        return array_values($users);
    }

    /**
     * Checks the people of an operation.
     *
     * @param array $errors Messages, by reference.
     * @param int $actorid User who acts.
     * @param int[] $userids People to assign.
     * @param bool $several Whether several people are accepted.
     */
    private static function check_people(array &$errors, int $actorid, array $userids, bool $several): void {
        if (!$userids) {
            $errors['userids'] = get_string('required');
        } else if (!$several && count($userids) > 1) {
            $errors['userids'] = get_string('error:assignoneperson', 'local_syllabus');
        } else if (count($userids) > self::MAX_USERS) {
            $errors['userids'] = get_string('error:assigntoomanyusers', 'local_syllabus', self::MAX_USERS);
        } else if (in_array($actorid, $userids, true)) {
            // Nobody assigns themselves (RN-EQU-28).
            $errors['userids'] = get_string('error:assignself', 'local_syllabus');
        } else if (count(self::active_users($userids)) !== count($userids)) {
            // Suspended, deleted, unconfirmed or without login: rejected (CA-EQU-01.5).
            $errors['userids'] = get_string('error:assigninactive', 'local_syllabus');
        }
    }

    /**
     * Checks and normalises the dates of a new assignment.
     *
     * @param array $errors Messages, by reference.
     * @param string $role Role, to know whether the final date is mandatory.
     * @param array $data timestart and timeend.
     * @return int[] First and last day (00:00:00); 0 for an open end.
     */
    private static function check_dates(array &$errors, string $role, array $data): array {
        if (empty($data['timestart'])) {
            $errors['timestart'] = get_string('required');
            return [0, 0];
        }
        [$start, $end] = self::dates($role, $data);
        $today = institutional_clock::day_start(institutional_clock::now());
        if ($start < $today) {
            $errors['timestart'] = get_string('error:assignstartpast', 'local_syllabus');
        }
        if ($end === 0 && in_array($role, self::END_REQUIRED, true)) {
            // Substitutes and collaborators always have a final date (D-015, RN-EQU-06; CA-EQU-04.9, CA-EQU-09.5).
            $errors['timeend'] = get_string('error:assignendrequired', 'local_syllabus');
        } else if ($end !== 0 && $end < $start) {
            $errors['timeend'] = get_string('error:assignendbeforestart', 'local_syllabus');
        }
        return [$start, $end];
    }

    /**
     * First and last day of the data, normalised to 00:00:00 of the institutional day.
     *
     * @param string $role Role.
     * @param array $data timestart and timeend.
     * @return int[]
     */
    private static function dates(string $role, array $data): array {
        $start = institutional_clock::day_start((int) $data['timestart']);
        $end = empty($data['timeend']) ? 0 : institutional_clock::day_start((int) $data['timeend']);
        return [$start, $end];
    }

    /**
     * Assignments of a unit, optionally of some roles.
     *
     * @param int $unitid Unit.
     * @param string[] $roles Roles; every role if empty.
     * @return \stdClass[] Keyed by id.
     */
    private static function unit_assignments(int $unitid, array $roles = []): array {
        global $DB;
        $select = 'unitid = :unitid';
        $params = ['unitid' => $unitid];
        if ($roles) {
            [$insql, $inparams] = $DB->get_in_or_equal($roles, SQL_PARAMS_NAMED);
            $select .= " AND role {$insql}";
            $params += $inparams;
        }
        return $DB->get_records_select(self::TABLE, $select, $params, 'timestart', self::FIELDS);
    }

    /**
     * Assignments of a role whose interval overlaps another one.
     *
     * The interval of an assignment goes from its first second to the last second of its final day, or to the
     * instant of its revocation (RN-EQU-13).
     *
     * @param \stdClass[] $assignments Candidates.
     * @param string $role Role.
     * @param int $start First day of the new interval.
     * @param int $end Last day of the new interval, 0 if open.
     * @param int|null $userid Only of this user, if given.
     * @param int $subjectid Only of this subject, if given (collaborators).
     * @return \stdClass[] Keyed by id.
     */
    private static function overlapping(
        array $assignments,
        string $role,
        int $start,
        int $end,
        ?int $userid = null,
        int $subjectid = 0
    ): array {
        $newend = $end === 0 ? PHP_INT_MAX : institutional_clock::day_end($end);
        $found = [];
        foreach ($assignments as $assignment) {
            if ($assignment->role !== $role) {
                continue;
            }
            if ($userid !== null && (int) $assignment->userid !== $userid) {
                continue;
            }
            if ($subjectid > 0 && (int) $assignment->subjectid !== $subjectid) {
                continue;
            }
            [$otherstart, $otherend] = self::interval($assignment);
            if ($otherstart <= $otherend && $start <= $otherend && $otherstart <= $newend) {
                $found[(int) $assignment->id] = $assignment;
            }
        }
        return $found;
    }

    /**
     * Effective interval of an assignment, in seconds.
     *
     * @param \stdClass $assignment Assignment.
     * @return int[] First and last second; the last is before the first if it was revoked before it started.
     */
    private static function interval(\stdClass $assignment): array {
        $start = (int) $assignment->timestart;
        $end = (int) $assignment->timeend === 0 ? PHP_INT_MAX : institutional_clock::day_end((int) $assignment->timeend);
        if ((int) $assignment->timerevoked > 0) {
            $end = min($end, (int) $assignment->timerevoked - 1);
        }
        return [$start, $end];
    }

    /**
     * How to close the principals that overlap a new one: their final date becomes the day before (D-015 E5).
     *
     * @param \stdClass[] $overlapping Principals that overlap the new interval.
     * @param int $start First day of the new principal.
     * @return array<int, int>|null New final date by assignment id, or null if one of them cannot be closed that way
     *                             because it starts on the same day or later.
     */
    private static function replace_plan(array $overlapping, int $start): ?array {
        $daybefore = (new \DateTimeImmutable('@' . $start))->setTimezone(institutional_clock::timezone())
            ->modify('-1 day')->setTime(0, 0, 0)->getTimestamp();
        $plan = [];
        foreach ($overlapping as $assignment) {
            if ((int) $assignment->timestart > $daybefore) {
                return null;
            }
            $plan[(int) $assignment->id] = $daybefore;
        }
        return $plan;
    }

    /**
     * Closes an assignment the day before a replacement, inside the transaction of the replacement.
     *
     * @param int $actorid User who acts.
     * @param \stdClass $assignment Assignment to close.
     * @param int $newend New final date.
     * @param string $capacity Capacity of the actor.
     * @param int $now Instant.
     * @return int Id of the assignment closed.
     */
    private static function close(int $actorid, \stdClass $assignment, int $newend, string $capacity, int $now): int {
        global $DB;
        $DB->update_record(self::TABLE, (object) [
            'id' => $assignment->id,
            'timeend' => $newend,
            'timemodified' => $now,
            'usermodified' => $actorid,
        ]);
        permission_service::forget_display();
        $DB->delete_records('local_syllabus_reminder', ['kind' => self::REMINDER_END, 'itemid' => $assignment->id]);
        $unitid = (int) $assignment->unitid;
        recorder::record(self::ENTITY, (int) $assignment->id, $unitid, 'assignment_replace', $actorid, $capacity, [
            'role' => $assignment->role,
            'userid' => (int) $assignment->userid,
            'oldend' => (int) $assignment->timeend,
            'newend' => $newend,
        ]);
        return (int) $assignment->id;
    }

    /**
     * Principal whose interval contains an instant.
     *
     * @param \stdClass[] $assignments Assignments of the unit.
     * @param int $instant Instant.
     * @return \stdClass|null
     */
    private static function principal_at(array $assignments, int $instant): ?\stdClass {
        foreach ($assignments as $assignment) {
            if ($assignment->role !== policy::ROLE_RESPONSIBLE) {
                continue;
            }
            [$start, $end] = self::interval($assignment);
            if ($start <= $instant && $instant <= $end) {
                return $assignment;
            }
        }
        return null;
    }

    /**
     * Inserts an assignment and its history entry, inside the transaction of the operation.
     *
     * @param int $actorid Grantor.
     * @param string $capacity Capacity of the grantor.
     * @param array $fields userid, role, unitid, timestart, timeend and, by role, subjectid or principalid.
     * @param int $now Instant.
     * @return int Id.
     */
    private static function insert(int $actorid, string $capacity, array $fields, int $now): int {
        global $DB;
        $record = (object) ($fields + [
            'subjectid' => 0,
            'deliveryid' => 0,
            'principalid' => 0,
            'timerevoked' => 0,
            'revokedby' => 0,
            'createdby' => $actorid,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $actorid,
        ]);
        $id = (int) $DB->insert_record(self::TABLE, $record);
        permission_service::forget_display();
        recorder::record(self::ENTITY, $id, (int) $record->unitid, 'assignment_create', $actorid, $capacity, [
            'role' => $record->role,
            'userid' => (int) $record->userid,
            'subjectid' => (int) $record->subjectid,
            'deliveryid' => (int) $record->deliveryid,
            'principalid' => (int) $record->principalid,
            'timestart' => (int) $record->timestart,
            'timeend' => (int) $record->timeend,
        ]);
        return $id;
    }

    /**
     * Triggers an event of an assignment after the commit (the observers send N9).
     *
     * @param string $event assignment_created, assignment_updated or assignment_revoked.
     * @param int $assignmentid Assignment.
     * @param int $actorid User who acted.
     */
    private static function trigger(string $event, int $assignmentid, int $actorid): void {
        global $DB;
        $class = '\\local_syllabus\\event\\' . $event;
        $class::create_from_assignment($DB->get_record(self::TABLE, ['id' => $assignmentid], '*', MUST_EXIST), $actorid)->trigger();
    }

    /**
     * Ids received from a client: positive integers, without repetitions.
     *
     * @param mixed $ids Ids.
     * @return int[]
     */
    private static function clean_ids(mixed $ids): array {
        $clean = [];
        foreach ((array) $ids as $id) {
            $id = (int) $id;
            if ($id > 0) {
                $clean[$id] = $id;
            }
        }
        return array_values($clean);
    }

    /**
     * Active users among some ids: not deleted, not suspended, confirmed, with login and not the guest.
     *
     * @param int[] $userids Ids.
     * @return int[] Active ids.
     */
    private static function active_users(array $userids): array {
        global $DB, $CFG;
        if (!$userids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $select = "id {$insql} AND deleted = 0 AND suspended = 0 AND confirmed = 1 AND auth <> :nologin AND id <> :guest";
        $params += ['nologin' => 'nologin', 'guest' => (int) $CFG->siteguest];
        return array_map('intval', array_keys($DB->get_records_select('user', $select, $params, '', 'id')));
    }

    /**
     * Full name of a user, for messages.
     *
     * @param int $userid User.
     * @return string
     */
    private static function name(int $userid): string {
        $user = \core_user::get_user($userid);
        return $user ? fullname($user) : '#' . $userid;
    }

    /**
     * Adds the state and, for substitutes, the name of the principal to the rows of a view.
     *
     * @param \stdClass[] $rows Rows.
     * @param callable|null $fullname Function that gives the full name of a row, or null.
     * @return \stdClass[]
     */
    private static function decorate(array $rows, ?callable $fullname): array {
        global $DB;
        $now = institutional_clock::now();
        $principalids = array_filter(array_map(fn($row) => (int) $row->principalid, $rows));
        $principals = [];
        if ($principalids) {
            $sql = "SELECT a.id, " . implode(', ', array_map(fn($f) => 'u.' . $f, \core_user\fields::get_name_fields()))
                . " FROM {local_syllabus_assignment} a JOIN {user} u ON u.id = a.userid WHERE a.id ";
            [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($principalids)), SQL_PARAMS_NAMED);
            $principals = $DB->get_records_sql($sql . $insql, $params);
        }
        foreach ($rows as $row) {
            $row->state = validity_calculator::state($row, $now);
            $row->fullname = $fullname ? $fullname($row) : '';
            $principal = $principals[(int) $row->principalid] ?? null;
            $row->principalname = $principal ? fullname($principal) : '';
        }
        return $rows;
    }
}
