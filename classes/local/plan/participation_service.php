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

namespace local_syllabus\local\plan;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;

/**
 * Participation of a subject in a plan: level and character in the working revision (HU-PLA-07, 09).
 *
 * A subject takes part once per plan (RN-PLA-09). The plan takes its own subjects and the common subjects of a
 * department by reference, with the same code and owner (D-001, D-012): the receiving programme writes only the level,
 * the character and, later, the contribution to its RAP. When the subject has a current syllabus, the participation
 * adopts that revision. A plan in transition takes no new participations and a historic one is read only (D-020).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class participation_service {
    /** @var string Table of participations. */
    public const TABLE = 'local_syllabus_participation';

    /** @var string Table of the structure of each revision. */
    public const ENTRIES = 'local_syllabus_plan_entry';

    /** @var string Entity type in the history. */
    public const ENTITY = 'participation';

    /** @var int Most participations shown for one revision. */
    public const MAX_LIST = 300;

    /**
     * Validates a new participation or a change of its level and character (CA-PLA-07.3, CA-PLA-07.4).
     *
     * @param \stdClass $plan Plan.
     * @param int $subjectid Subject.
     * @param int $level Level within the structure of the plan.
     * @param bool $new Whether the participation is new.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(\stdClass $plan, int $subjectid, int $level, bool $new): array {
        global $DB;
        $errors = [];
        if ($level < 1 || $level > (int) $plan->levels) {
            $errors['planlevel'] = get_string('error:participationlevel', 'local_syllabus', (int) $plan->levels);
        }
        if (!$new) {
            return $errors;
        }
        $sql = "SELECT s.id, s.unitid, s.status, u.unittype, u.status AS unitstatus
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE s.id = :id";
        $subject = $DB->get_record_sql($sql, ['id' => $subjectid]);
        $own = $subject && (int) $subject->unitid === (int) $plan->unitid;
        $common = $subject && $subject->unittype === unit_service::TYPE_DEPARTMENT;
        if (!$subject || (int) $subject->status !== 1 || (int) $subject->unitstatus !== 1 || (!$own && !$common)) {
            // Only active subjects of the programme or common subjects of a department; never a subject of another
            // programme. A missing id and one that cannot be taken get the same answer (CA-PLA-15.2, T-01).
            $errors['subjectid'] = get_string('error:participationsubject', 'local_syllabus');
        } else if ($DB->record_exists(self::TABLE, ['planid' => $plan->id, 'subjectid' => $subjectid])) {
            $errors['subjectid'] = get_string('error:participationduplicate', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Adds a subject to a plan with its level and character (CA-PLA-07.1, CA-PLA-09.1).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $planid Plan.
     * @param int $subjectid Subject of the programme or common subject of a department.
     * @param int $level Level within the structure.
     * @param bool $mandatory True for mandatory, false for elective.
     * @return int Id of the participation.
     * @throws access_denied_exception If the user may not edit the plan.
     * @throws validation_exception If the classification does not allow it or the data is rejected.
     */
    public static function add(int $userid, int $planid, int $subjectid, int $level, bool $mandatory): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $planid, $subjectid, $level, $mandatory): int {
            $decision = plan_service::require_edit($userid, $planid);
            $plan = plan_service::get($planid);
            if (!plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION)) {
                // A plan in transition takes no new participations (D-020, CA-PLA-07.5, CA-PLA-09.5).
                throw new validation_exception(['subjectid' => get_string('error:planoperation', 'local_syllabus')]);
            }
            validation_exception::throw_if(self::validate($plan, $subjectid, $level, true));
            plan_service::require_no_pending((int) $plan->id);

            $now = institutional_clock::now();
            $adopted = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subjectid]);
            $transaction = $DB->start_delegated_transaction();
            $participationid = (int) $DB->insert_record(self::TABLE, (object) [
                'planid' => $planid,
                'subjectid' => $subjectid,
                'adoptedrevid' => $adopted,
                'timeadopted' => $adopted ? $now : 0,
                'adoptedby' => $adopted ? $userid : 0,
                'timecreated' => $now,
            ]);
            $revid = plan_service::working_revision($plan, $userid);
            $DB->insert_record(self::ENTRIES, (object) [
                'planrevid' => $revid,
                'participationid' => $participationid,
                'planlevel' => $level,
                'mandatory' => $mandatory ? 1 : 0,
            ]);
            $unitid = (int) $plan->unitid;
            recorder::record(self::ENTITY, $participationid, $unitid, 'participation_add', $userid, $decision->capacity, [
                'planid' => $planid,
                'planrevid' => $revid,
                'subjectid' => $subjectid,
                'planlevel' => $level,
                'mandatory' => $mandatory ? 1 : 0,
                'adoptedrevid' => $adopted,
            ] + $decision->history_details());
            $transaction->allow_commit();
            return $participationid;
        });
    }

    /**
     * Adopts in a receiving plan the current revision of the syllabus of a subject, by explicit decision of its
     * academic lead (HU-PLA-12, D-012, D-014). The revision adopted before stays in the history and every package
     * or request that fixed it keeps it (CA-PLA-12.3).
     *
     * @param int $userid Academic lead of the programme of the plan.
     * @param int $participationid Participation.
     * @param int $revid Revision to adopt: it must be the current one.
     * @throws access_denied_exception If the user may not edit the plan, or the plan is historic.
     * @throws validation_exception If the revision is not the current one or is already adopted.
     */
    public static function adopt(int $userid, int $participationid, int $revid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $participationid, $revid): void {
            $participation = self::load($userid, $participationid, action::PLAN_EDIT);
            $decision = plan_service::require_edit($userid, (int) $participation->planid);
            $plan = plan_service::get((int) $participation->planid);
            if (!plan_service::allows($plan->classification, plan_service::OP_ADOPT)) {
                throw new validation_exception(['revid' => get_string('error:planoperation', 'local_syllabus')]);
            }
            $current = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $participation->subjectid]);
            if (!$current || $revid !== $current) {
                // Only the current revision is adopted (D-014, CA-PLA-12.4).
                throw new validation_exception(['revid' => get_string('error:adoptnotcurrent', 'local_syllabus')]);
            }
            if ((int) $participation->adoptedrevid === $current) {
                throw new validation_exception(['revid' => get_string('error:adoptsame', 'local_syllabus')]);
            }
            if (!self::is_applicable($participationid)) {
                // Kept only by a superseded revision of the plan: it is history (review of S7 and S8, finding 5).
                throw new validation_exception(['revid' => get_string('error:participationremoved', 'local_syllabus')]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $participationid,
                'adoptedrevid' => $current,
                'timeadopted' => $now,
                'adoptedby' => $userid,
            ]);
            // The contributions that still apply are proposed again, never confirmed by themselves (Q-40).
            $carried = contribution_service::carry($participationid, (int) $participation->adoptedrevid, $current);
            recorder::record(
                self::ENTITY,
                $participationid,
                (int) $plan->unitid,
                'participation_adopt',
                $userid,
                $decision->capacity,
                [
                    'planid' => (int) $plan->id,
                    'subjectid' => (int) $participation->subjectid,
                    'from' => (int) $participation->adoptedrevid,
                    'to' => $current,
                    'carried' => $carried,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Loads a participation received by id. A missing one, and one whose plan the user may not reach at all (no
     * capability, out of scope), get the same answer and trace: «notfound», not attributed to the real plan (review of
     * S7 and S8, finding 7; CA-GEN-02.4). Any other refusal is left to the call that requires the action.
     *
     * @param int $userid User who acts.
     * @param int $participationid Participation received.
     * @param string $action Action the caller is about to require on the plan.
     * @return \stdClass The participation.
     * @throws access_denied_exception If it is missing or out of reach.
     */
    public static function load(int $userid, int $participationid, string $action): \stdClass {
        global $DB;
        $participation = $DB->get_record(self::TABLE, ['id' => $participationid]);
        if (!$participation) {
            permission_service::deny_not_found($userid, $action, self::ENTITY, $participationid);
        }
        $decision = permission_service::check($userid, $action, target::plan((int) $participation->planid));
        if (!$decision->allowed && in_array($decision->reason, decision::OUT_OF_SCOPE, true)) {
            permission_service::deny_not_found($userid, $action, self::ENTITY, $participationid);
        }
        return $participation;
    }

    /**
     * SQL condition: the participation belongs to the applicable structure of its plan, that is, to a revision of the
     * plan that is not superseded (the approved one or the working one). A participation kept only by a superseded
     * revision is history: it takes no adoption, contribution, matrix nor notice (review of S7 and S8, finding 5).
     *
     * @param string $alias Alias of the participation table in the query.
     * @return string Condition without parameters.
     */
    public static function applicable_sql(string $alias): string {
        return "EXISTS (SELECT 1 FROM {" . self::ENTRIES . "} ae
                          JOIN {local_syllabus_plan_rev} ar ON ar.id = ae.planrevid
                         WHERE ae.participationid = {$alias}.id AND ar.status <> 'superseded')";
    }

    /**
     * SQL condition: the participation belongs to a revision of its plan in one of some states, for instance the
     * approved one for the official matrix, or the draft and pending ones for the working view (D-086 c).
     *
     * @param string $alias Alias of the participation table in the query.
     * @param string[] $statuses States of the revision of the plan, from a fixed list of the code.
     * @return string Condition without parameters.
     */
    public static function in_revision_sql(string $alias, array $statuses): string {
        $allowed = [plan_service::DRAFT, plan_service::PENDING, plan_service::APPROVED];
        $statuses = array_values(array_intersect($statuses, $allowed));
        $list = $statuses ? "'" . implode("', '", $statuses) . "'" : "''";
        return "EXISTS (SELECT 1 FROM {" . self::ENTRIES . "} re
                          JOIN {local_syllabus_plan_rev} rr ON rr.id = re.planrevid
                         WHERE re.participationid = {$alias}.id AND rr.status IN ({$list}))";
    }

    /**
     * Whether a participation belongs to the applicable structure of its plan; see applicable_sql().
     *
     * @param int $participationid Participation.
     * @return bool
     */
    public static function is_applicable(int $participationid): bool {
        global $DB;
        return $DB->record_exists_sql(
            "SELECT 1 FROM {" . self::TABLE . "} pa WHERE pa.id = :id AND " . self::applicable_sql('pa'),
            ['id' => $participationid]
        );
    }

    /**
     * Participations of receiving plans whose adopted revision is not the current one of the subject, for the notice
     * of a new revision (CA-PLA-12.1). Historic plans are left out: they adopt nothing.
     *
     * @param int $subjectid Subject.
     * @return array Records with id, planid, unitid and adoptedrevid.
     */
    public static function behind(int $subjectid): array {
        global $DB;
        $sql = "SELECT pa.id, pa.planid, p.unitid, pa.adoptedrevid
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_syllabus} y ON y.subjectid = pa.subjectid
                 WHERE pa.subjectid = :subjectid AND pa.adoptedrevid <> y.currentrevid AND p.classification <> :historic
                       AND " . self::applicable_sql('pa');
        return $DB->get_records_sql($sql, ['subjectid' => $subjectid, 'historic' => plan_service::HISTORIC]);
    }

    /**
     * Changes the level or the character of a participation in the working revision (CA-PLA-07.2, CA-PLA-09.2).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $participationid Participation.
     * @param int $level Level.
     * @param bool $mandatory Character.
     * @throws access_denied_exception If the participation is missing or the user may not edit its plan.
     * @throws validation_exception If the classification does not allow it or the level is out of the structure.
     */
    public static function update(int $userid, int $participationid, int $level, bool $mandatory): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $participationid, $level, $mandatory): void {
            [$participation, $plan, $decision] = self::require_edit($userid, $participationid);
            if (!plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION)) {
                throw new validation_exception(['planlevel' => get_string('error:planoperation', 'local_syllabus')]);
            }
            validation_exception::throw_if(self::validate($plan, (int) $participation->subjectid, $level, false));
            plan_service::require_no_pending((int) $plan->id);
            $transaction = $DB->start_delegated_transaction();
            $revid = plan_service::working_revision($plan, $userid);
            $entry = $DB->get_record(self::ENTRIES, ['planrevid' => $revid, 'participationid' => $participationid]);
            if (!$entry) {
                throw new validation_exception(['planlevel' => get_string('error:participationremoved', 'local_syllabus')]);
            }
            $DB->update_record(self::ENTRIES, (object) [
                'id' => $entry->id,
                'planlevel' => $level,
                'mandatory' => $mandatory ? 1 : 0,
            ]);
            $unitid = (int) $plan->unitid;
            recorder::record(self::ENTITY, $participationid, $unitid, 'participation_update', $userid, $decision->capacity, [
                'planrevid' => $revid,
                'oldlevel' => (int) $entry->planlevel,
                'newlevel' => $level,
                'oldmandatory' => (int) $entry->mandatory,
                'newmandatory' => $mandatory ? 1 : 0,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Removes a participation from the working revision of the plan.
     *
     * While no approved revision holds it, the participation itself is deleted; otherwise the approved revision keeps
     * it until the working one is approved (QN-PLA-2).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $participationid Participation.
     * @throws access_denied_exception If the participation is missing or the user may not edit its plan.
     * @throws validation_exception If the classification does not allow it.
     */
    public static function remove(int $userid, int $participationid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $participationid): void {
            [$participation, $plan, $decision] = self::require_edit($userid, $participationid);
            if (!plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION)) {
                throw new validation_exception(['subjectid' => get_string('error:planoperation', 'local_syllabus')]);
            }
            plan_service::require_no_pending((int) $plan->id);
            if (requisite_service::involves(requisite_service::editable_revision($plan), $participationid)) {
                // A subject that requires or is required by another is removed after its requisites (E4 of HU-PLA-08).
                throw new validation_exception(['subjectid' => get_string('error:requisiteinuse', 'local_syllabus')]);
            }
            $transaction = $DB->start_delegated_transaction();
            $revid = plan_service::working_revision($plan, $userid);
            $DB->delete_records(self::ENTRIES, ['planrevid' => $revid, 'participationid' => $participationid]);
            $kept = $DB->record_exists(self::ENTRIES, ['participationid' => $participationid]);
            if (!$kept) {
                $DB->delete_records(self::TABLE, ['id' => $participationid]);
            }
            $unitid = (int) $plan->unitid;
            recorder::record(self::ENTITY, $participationid, $unitid, 'participation_remove', $userid, $decision->capacity, [
                'planid' => (int) $plan->id,
                'planrevid' => $revid,
                'subjectid' => (int) $participation->subjectid,
                'deleted' => $kept ? 0 : 1,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Structure of a revision of a plan: each participation with its subject, level and character, by level and code.
     *
     * @param int $planrevid Revision, already authorised (action::PLAN_VIEW).
     * @param int $unitid Unit of the plan, to tell own subjects from common ones.
     * @return \stdClass[] Rows with participationid, subjectid, code, name, credits, hoursdirect, hoursindep, totalhours,
     *                     subjectunitid, subjectunitcode, planlevel, mandatory, adoptedrevid and common (bool).
     */
    public static function entries(int $planrevid, int $unitid): array {
        global $DB;
        $sql = "SELECT e.id, e.participationid, e.planlevel, e.mandatory, pa.subjectid, pa.adoptedrevid,
                       s.code, s.institutionalcode, s.coursetypeid, s.name, s.credits, s.hoursdirect, s.hoursindep, s.totalhours,
                       s.status,
                       s.unitid AS subjectunitid, u.code AS subjectunitcode
                  FROM {local_syllabus_plan_entry} e
                  JOIN {local_syllabus_participation} pa ON pa.id = e.participationid
                  JOIN {local_syllabus_subject} s ON s.id = pa.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE e.planrevid = :revid
              ORDER BY e.planlevel, s.code";
        $rows = array_values($DB->get_records_sql($sql, ['revid' => $planrevid], 0, self::MAX_LIST));
        foreach ($rows as $row) {
            $row->common = (int) $row->subjectunitid !== $unitid;
        }
        return $rows;
    }

    /**
     * Loads a participation and requires the edition of its plan, or denies it like a missing record.
     *
     * @param int $userid User who acts.
     * @param int $participationid Participation received.
     * @return array{0: \stdClass, 1: \stdClass, 2: \local_syllabus\local\access\decision}
     * @throws access_denied_exception If the participation is missing or the user may not edit its plan.
     */
    private static function require_edit(int $userid, int $participationid): array {
        $participation = self::load($userid, $participationid, action::PLAN_EDIT);
        $decision = plan_service::require_edit($userid, (int) $participation->planid);
        return [$participation, plan_service::get((int) $participation->planid), $decision];
    }
}
