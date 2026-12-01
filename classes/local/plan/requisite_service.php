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
use local_syllabus\local\access\permission_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Prerequisites and corequisites between participations of the same plan, by exception (HU-PLA-08, D-019, RN-PLA-29).
 *
 * Requisites are optional: a plan without them is approved without error nor warning (CA-PLA-08.2). They belong to the
 * working revision of the plan, like its structure (QN-PLA-2): the approved revision keeps its own until the working one
 * is approved. Both subjects take part in that revision of the same plan (CA-PLA-08.1, 08.3); a subject never requires
 * itself and prerequisites never close a cycle (CA-PLA-08.4, QN-PLA-3). Two subjects are related once at most: a
 * prerequisite and a corequisite between the same pair, in either direction, would contradict each other.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class requisite_service {
    /** @var string Table of requisites. */
    public const TABLE = 'local_syllabus_plan_requisite';

    /** @var string Kind: prerequisite, taken before. */
    public const PRE = 'pre';

    /** @var string Kind: corequisite, taken at the same time or before. */
    public const CO = 'co';

    /** @var string[] Kinds. */
    public const KINDS = [self::PRE, self::CO];

    /** @var int Most requisites listed for one revision. */
    public const MAX_LIST = 600;

    /**
     * Records that a participation requires another one in the working revision of the plan.
     *
     * @param int $userid Academic lead of the programme.
     * @param int $participationid Participation that requires.
     * @param int $requiredid Participation required.
     * @param string $kind pre or co.
     * @return int Id of the requisite in the working revision.
     * @throws access_denied_exception If the participation is missing or the user may not edit its plan (CA-PLA-08.6).
     * @throws validation_exception If the classification, the kind or the required subject is not valid.
     */
    public static function add(int $userid, int $participationid, int $requiredid, string $kind): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $participationid, $requiredid, $kind): int {
            [$participation, $plan, $decision] = self::require_edit($userid, $participationid);
            $revid = self::editable_revision($plan);
            validation_exception::throw_if(self::validate($plan, $revid, $participation, $requiredid, $kind));

            $transaction = $DB->start_delegated_transaction();
            $revid = plan_service::working_revision($plan, $userid);
            $id = (int) $DB->insert_record(self::TABLE, (object) [
                'planrevid' => $revid,
                'participationid' => $participationid,
                'requiredid' => $requiredid,
                'kind' => $kind,
            ]);
            recorder::record(
                participation_service::ENTITY,
                $participationid,
                (int) $plan->unitid,
                'requisite_add',
                $userid,
                $decision->capacity,
                [
                    'planid' => (int) $plan->id,
                    'planrevid' => $revid,
                    'requiredid' => $requiredid,
                    'kind' => $kind,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $id;
        });
    }

    /**
     * Removes a requisite from the working revision of the plan; the approved revision keeps it (QN-PLA-2).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $requisiteid Requisite shown, of the working revision or of the approved one.
     * @throws access_denied_exception If the requisite is missing or the user may not edit its plan.
     * @throws validation_exception If the classification does not allow it.
     */
    public static function remove(int $userid, int $requisiteid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $requisiteid): void {
            $requisite = $DB->get_record(self::TABLE, ['id' => $requisiteid]);
            if (!$requisite) {
                permission_service::deny_not_found($userid, action::PLAN_EDIT, participation_service::ENTITY, $requisiteid);
            }
            [, $plan, $decision] = self::require_edit($userid, (int) $requisite->participationid);
            $shown = [self::editable_revision($plan), (int) $plan->currentrevid];
            if (!in_array((int) $requisite->planrevid, $shown, true)) {
                // A requisite of a historic revision is not shown for editing: it is answered as missing.
                permission_service::deny_not_found($userid, action::PLAN_EDIT, participation_service::ENTITY, $requisiteid);
            }
            $transaction = $DB->start_delegated_transaction();
            $revid = plan_service::working_revision($plan, $userid);
            $DB->delete_records(self::TABLE, [
                'planrevid' => $revid,
                'participationid' => $requisite->participationid,
                'requiredid' => $requisite->requiredid,
                'kind' => $requisite->kind,
            ]);
            recorder::record(
                participation_service::ENTITY,
                (int) $requisite->participationid,
                (int) $plan->unitid,
                'requisite_remove',
                $userid,
                $decision->capacity,
                [
                    'planid' => (int) $plan->id,
                    'planrevid' => $revid,
                    'requiredid' => (int) $requisite->requiredid,
                    'kind' => (string) $requisite->kind,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Validates a new requisite against the revision that the working one starts from (CA-PLA-08.3, 08.4).
     *
     * @param \stdClass $plan Plan.
     * @param int $revid Working revision, or the approved one that the working revision will copy.
     * @param \stdClass $participation Participation that requires.
     * @param int $requiredid Participation required.
     * @param string $kind pre or co.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(\stdClass $plan, int $revid, \stdClass $participation, int $requiredid, string $kind): array {
        global $DB;
        if (!in_array($kind, self::KINDS, true)) {
            return ['kind' => get_string('error:requisitekind', 'local_syllabus')];
        }
        $participationid = (int) $participation->id;
        if ($requiredid === $participationid) {
            return ['requiredid' => get_string('error:requisiteself', 'local_syllabus')];
        }
        $inrevision = fn(int $id): bool => $DB->record_exists(participation_service::ENTRIES, [
            'planrevid' => $revid,
            'participationid' => $id,
        ]);
        $required = $DB->get_record(participation_service::TABLE, ['id' => $requiredid], 'id, planid, subjectid');
        $inplan = $required && (int) $required->planid === (int) $plan->id;
        if (!$inplan || !$inrevision($requiredid) || !$inrevision($participationid)) {
            // Only subjects that take part in this plan (CA-PLA-08.1, CA-PLA-08.3).
            return ['requiredid' => get_string('error:requisiteplan', 'local_syllabus')];
        }
        if ((int) $required->subjectid === (int) $participation->subjectid) {
            return ['requiredid' => get_string('error:requisiteself', 'local_syllabus')];
        }
        $select = 'planrevid = :revid AND ((participationid = :a1 AND requiredid = :b1)'
            . ' OR (participationid = :b2 AND requiredid = :a2))';
        $params = ['revid' => $revid, 'a1' => $participationid, 'b1' => $requiredid, 'a2' => $participationid, 'b2' => $requiredid];
        if ($DB->record_exists_select(self::TABLE, $select, $params)) {
            // A pair is related once: the reverse prerequisite is a cycle of two (CA-PLA-08.4).
            $reverse = $DB->record_exists(self::TABLE, [
                'planrevid' => $revid,
                'participationid' => $requiredid,
                'requiredid' => $participationid,
                'kind' => self::PRE,
            ]);
            $key = $reverse && $kind === self::PRE ? 'error:requisitecycle' : 'error:requisiteexists';
            return ['requiredid' => get_string($key, 'local_syllabus')];
        }
        if ($kind === self::PRE && self::reaches($revid, $requiredid, $participationid)) {
            return ['requiredid' => get_string('error:requisitecycle', 'local_syllabus')];
        }
        return [];
    }

    /**
     * Requisites of a revision of a plan, with the codes and names of both subjects.
     *
     * @param int $planrevid Revision, already authorised (action::PLAN_VIEW).
     * @return \stdClass[] Keyed by id: participationid, requiredid, kind, code, name, requiredcode and requiredname.
     */
    public static function for_revision(int $planrevid): array {
        global $DB;
        $sql = "SELECT q.id, q.participationid, q.requiredid, q.kind, s1.code, s1.name, s2.code AS requiredcode,
                       s2.name AS requiredname
                  FROM {" . self::TABLE . "} q
                  JOIN {local_syllabus_participation} p1 ON p1.id = q.participationid
                  JOIN {local_syllabus_subject} s1 ON s1.id = p1.subjectid
                  JOIN {local_syllabus_participation} p2 ON p2.id = q.requiredid
                  JOIN {local_syllabus_subject} s2 ON s2.id = p2.subjectid
                 WHERE q.planrevid = :revid
              ORDER BY s1.code, q.kind DESC, s2.code";
        return $DB->get_records_sql($sql, ['revid' => $planrevid], 0, self::MAX_LIST);
    }

    /**
     * Whether a participation takes part in a requisite of the revision, on either side (E4 of HU-PLA-08).
     *
     * @param int $planrevid Revision.
     * @param int $participationid Participation.
     * @return bool
     */
    public static function involves(int $planrevid, int $participationid): bool {
        global $DB;
        $select = 'planrevid = :revid AND (participationid = :a OR requiredid = :b)';
        return $DB->record_exists_select(self::TABLE, $select, [
            'revid' => $planrevid,
            'a' => $participationid,
            'b' => $participationid,
        ]);
    }

    /**
     * Copies the requisites of a revision to another (the working revision starts as the approved one, QN-PLA-2).
     *
     * @param int $fromrevid Approved revision.
     * @param int $torevid New working revision.
     */
    public static function copy(int $fromrevid, int $torevid): void {
        global $DB;
        foreach ($DB->get_records(self::TABLE, ['planrevid' => $fromrevid], 'id') as $requisite) {
            unset($requisite->id);
            $requisite->planrevid = $torevid;
            $DB->insert_record(self::TABLE, $requisite);
        }
    }

    /**
     * Revision whose structure an operation changes: the draft, or the approved one that a new draft will copy.
     *
     * Rejects the operation when the classification does not allow it (a plan in transition, CA-PLA-08.5) or when a
     * revision is pending, whose content is fixed (RN-APR-10).
     *
     * @param \stdClass $plan Plan.
     * @return int Revision id; 0 if the plan has no revision yet.
     * @throws validation_exception If the plan does not take the operation now.
     */
    public static function editable_revision(\stdClass $plan): int {
        global $DB;
        if (!plan_service::allows($plan->classification, plan_service::OP_REQUISITE)) {
            throw new validation_exception(['requiredid' => get_string('error:planoperation', 'local_syllabus')]);
        }
        plan_service::require_no_pending((int) $plan->id, 'requiredid');
        $drafts = $DB->get_records(
            plan_service::REVISIONS,
            ['planid' => $plan->id, 'status' => plan_service::DRAFT],
            'revnum DESC',
            'id',
            0,
            1
        );
        return $drafts ? (int) reset($drafts)->id : (int) $plan->currentrevid;
    }

    /**
     * Whether a participation reaches another one following prerequisites of the revision.
     *
     * @param int $revid Revision.
     * @param int $from Start.
     * @param int $to Participation looked for.
     * @return bool
     */
    private static function reaches(int $revid, int $from, int $to): bool {
        global $DB;
        $edges = [];
        $conditions = ['planrevid' => $revid, 'kind' => self::PRE];
        $prerequisites = $DB->get_records(self::TABLE, $conditions, '', 'id, participationid, requiredid');
        foreach ($prerequisites as $edge) {
            $edges[(int) $edge->participationid][] = (int) $edge->requiredid;
        }
        $seen = [];
        $pending = [$from];
        while ($pending) {
            $current = array_pop($pending);
            if ($current === $to) {
                return true;
            }
            if (isset($seen[$current])) {
                continue;
            }
            $seen[$current] = true;
            foreach ($edges[$current] ?? [] as $next) {
                $pending[] = $next;
            }
        }
        return false;
    }

    /**
     * Loads a participation and requires the edition of its plan, or denies it like a missing record.
     *
     * @param int $userid User who acts.
     * @param int $participationid Participation.
     * @return array{0: \stdClass, 1: \stdClass, 2: \local_syllabus\local\access\decision}
     * @throws access_denied_exception If the participation is missing or the user may not edit its plan.
     */
    private static function require_edit(int $userid, int $participationid): array {
        $participation = participation_service::load($userid, $participationid, action::PLAN_EDIT);
        $decision = plan_service::require_edit($userid, (int) $participation->planid);
        return [$participation, plan_service::get((int) $participation->planid), $decision];
    }
}
