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
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Contribution of a subject to the RAP of a receiving plan: objective of the adopted revision → RAP of the programme
 * of the plan, registered and confirmed by the academic lead of that plan, never in the syllabus of the owner
 * (HU-PLA-11, RN-PLA-22, Q-40). The articulation matrix derives from the confirmed contributions.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class contribution_service {
    /** @var string Table. */
    public const TABLE = 'local_syllabus_contribution';

    /** @var string Proposed, not confirmed yet. */
    public const PROPOSED = 'proposed';

    /** @var string Confirmed by the academic lead of the receiving plan. */
    public const CONFIRMED = 'confirmed';

    /**
     * Sets the RAP an objective of the adopted revision contributes to; see relate_all().
     *
     * @param int $userid Academic lead of the programme of the plan.
     * @param int $participationid Participation of the receiving plan.
     * @param int $objectiveid Objective of the adopted revision.
     * @param int[] $raprevids Revisions of approved RAP of the programme of the plan.
     * @throws access_denied_exception If the user may not edit the plan or the plan is historic.
     * @throws validation_exception If there is no adopted revision, the objective is not of it or a RAP is rejected.
     */
    public static function relate(int $userid, int $participationid, int $objectiveid, array $raprevids): void {
        self::relate_all($userid, $participationid, [$objectiveid => $raprevids]);
    }

    /**
     * Sets the RAP that several objectives of the adopted revision contribute to, as one operation: one lock, every
     * objective and RAP checked before any write and one transaction, so a form is saved whole or not at all (review
     * of S7 and S8, finding 4). The relations of each objective sent go back to «proposed» until they are confirmed.
     *
     * @param int $userid Academic lead of the programme of the plan.
     * @param int $participationid Participation of the receiving plan.
     * @param array $changes Revisions of approved RAP of the programme, keyed by objective of the adopted revision.
     * @throws access_denied_exception If the user may not edit the plan or the plan is historic.
     * @throws validation_exception If there is no adopted revision, an objective is not of it or a RAP is rejected.
     */
    public static function relate_all(int $userid, int $participationid, array $changes): void {
        global $DB;
        if (!$changes) {
            return;
        }
        code_generator::with_lock(function () use ($DB, $userid, $participationid, $changes): void {
            [$participation, $plan, $decision] = self::require_edit($userid, $participationid);
            $objectives = $DB->get_records_menu(
                item_service::TABLE,
                ['revid' => (int) $participation->adoptedrevid, 'kind' => item_service::OBJECTIVE],
                '',
                'id, revid'
            );
            $allowed = rap_service::selectable((int) $plan->unitid);
            $clean = [];
            foreach ($changes as $objectiveid => $raprevids) {
                if (!isset($objectives[(int) $objectiveid])) {
                    throw new validation_exception(['objectiveid' => get_string('error:contributionobjective', 'local_syllabus')]);
                }
                $raprevids = array_values(array_unique(array_map('intval', (array) $raprevids)));
                foreach ($raprevids as $raprevid) {
                    if (!isset($allowed[$raprevid])) {
                        // A RAP of another programme or not approved (CA-PLA-11.3).
                        throw new validation_exception(['raprevids' => get_string('error:contributionrap', 'local_syllabus')]);
                    }
                }
                $clean[(int) $objectiveid] = $raprevids;
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            foreach ($clean as $objectiveid => $raprevids) {
                $DB->delete_records(self::TABLE, [
                    'participationid' => $participationid,
                    'syllabusrevid' => $participation->adoptedrevid,
                    'objectiveid' => $objectiveid,
                ]);
                foreach ($raprevids as $raprevid) {
                    $DB->insert_record(self::TABLE, (object) [
                        'participationid' => $participationid,
                        'syllabusrevid' => (int) $participation->adoptedrevid,
                        'objectiveid' => $objectiveid,
                        'raprevid' => $raprevid,
                        'status' => self::PROPOSED,
                        'timecreated' => $now,
                    ]);
                }
                recorder::record(
                    participation_service::ENTITY,
                    $participationid,
                    (int) $plan->unitid,
                    'contribution_relate',
                    $userid,
                    $decision->capacity,
                    ['objectiveid' => $objectiveid, 'raprevids' => $raprevids] + $decision->history_details()
                );
            }
            $transaction->allow_commit();
        });
    }

    /**
     * Fingerprint of the proposed contributions of a participation on its adopted revision: the confirmation carries
     * the one the user reviewed, so a set changed meanwhile is not confirmed blindly (review of S7 and S8, finding 4).
     *
     * @param int $participationid Participation.
     * @param int $revid Adopted revision.
     * @return string
     */
    public static function proposed_token(int $participationid, int $revid): string {
        global $DB;
        $rows = $DB->get_records(
            self::TABLE,
            ['participationid' => $participationid, 'syllabusrevid' => $revid, 'status' => self::PROPOSED],
            'objectiveid, raprevid',
            'id, objectiveid, raprevid'
        );
        $pairs = array_map(fn(\stdClass $r): string => (int) $r->objectiveid . '-' . (int) $r->raprevid, $rows);
        return sha1(implode(',', $pairs));
    }

    /**
     * Confirms every proposed contribution of the participation on its adopted revision.
     *
     * @param int $userid Academic lead of the programme of the plan.
     * @param int $participationid Participation.
     * @param string|null $seen Fingerprint of the proposed set the user reviewed (proposed_token()); null skips it.
     * @return int Contributions confirmed.
     * @throws access_denied_exception If the user may not edit the plan or the plan is historic.
     */
    public static function confirm(int $userid, int $participationid, ?string $seen = null): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $participationid, $seen): int {
            [$participation, $plan, $decision] = self::require_edit($userid, $participationid);
            if ($seen !== null && $seen !== self::proposed_token($participationid, (int) $participation->adoptedrevid)) {
                throw new validation_exception(['confirm' => get_string('error:contributionchanged', 'local_syllabus')]);
            }
            $conditions = [
                'participationid' => $participationid,
                'syllabusrevid' => $participation->adoptedrevid,
                'status' => self::PROPOSED,
            ];
            $count = $DB->count_records(self::TABLE, $conditions);
            if (!$count) {
                return 0;
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->execute(
                "UPDATE {" . self::TABLE . "} SET status = :confirmed, confirmedby = :userid, timeconfirmed = :now
                  WHERE participationid = :participationid AND syllabusrevid = :revid AND status = :proposed",
                [
                    'confirmed' => self::CONFIRMED,
                    'userid' => $userid,
                    'now' => institutional_clock::now(),
                    'participationid' => $participationid,
                    'revid' => $participation->adoptedrevid,
                    'proposed' => self::PROPOSED,
                ]
            );
            recorder::record(
                participation_service::ENTITY,
                $participationid,
                (int) $plan->unitid,
                'contribution_confirm',
                $userid,
                $decision->capacity,
                ['count' => $count] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $count;
        });
    }

    /**
     * Proposes again, on a newly adopted revision, the confirmed contributions whose objective is still there by its
     * logical key; nothing is confirmed by itself (Q-40). Call it inside the lock and transaction of the adoption.
     *
     * @param int $participationid Participation.
     * @param int $from Revision adopted before.
     * @param int $to Revision adopted now.
     * @return int Contributions proposed.
     */
    public static function carry(int $participationid, int $from, int $to): int {
        global $DB;
        if (!$from) {
            return 0;
        }
        $sql = "SELECT c.id, c.raprevid, n.id AS newobjectiveid
                  FROM {" . self::TABLE . "} c
                  JOIN {local_syllabus_syllabus_item} o ON o.id = c.objectiveid
                  JOIN {local_syllabus_syllabus_item} n ON n.logicalkey = o.logicalkey AND n.revid = :to AND n.kind = o.kind
                 WHERE c.participationid = :participationid AND c.syllabusrevid = :from AND c.status = :confirmed";
        $rows = $DB->get_records_sql($sql, [
            'to' => $to,
            'participationid' => $participationid,
            'from' => $from,
            'confirmed' => self::CONFIRMED,
        ]);
        $now = institutional_clock::now();
        foreach ($rows as $row) {
            $DB->insert_record(self::TABLE, (object) [
                'participationid' => $participationid,
                'syllabusrevid' => $to,
                'objectiveid' => (int) $row->newobjectiveid,
                'raprevid' => (int) $row->raprevid,
                'status' => self::PROPOSED,
                'timecreated' => $now,
            ]);
        }
        return count($rows);
    }

    /**
     * Contributions of a participation on its adopted revision, for whoever reads the plan: the objectives of that
     * revision, read only, with the RAP each one contributes to and whether it is confirmed (HU-PLA-11, CA-PLA-11.1).
     *
     * @param int $userid User who reads.
     * @param int $participationid Participation.
     * @return array Keys: participation, revision (null without an adopted one), objectives (id => record with
     *               title, code and raps: raprevid => status) and pending (number of proposed relations).
     * @throws access_denied_exception If the participation is missing or the user may not read its plan.
     */
    public static function for_participation(int $userid, int $participationid): array {
        global $DB;
        $participation = participation_service::load($userid, $participationid, action::PLAN_VIEW);
        permission_service::require_access_by_id(
            $userid,
            action::PLAN_VIEW,
            \local_syllabus\local\access\target::PLAN,
            (int) $participation->planid
        );
        $revid = (int) $participation->adoptedrevid;
        $objectives = [];
        $pending = 0;
        if ($revid) {
            $records = $DB->get_records(
                item_service::TABLE,
                ['revid' => $revid, 'kind' => item_service::OBJECTIVE],
                'sortorder, id',
                'id, title, sortorder'
            );
            foreach ($records as $record) {
                $record->raps = [];
                $objectives[(int) $record->id] = $record;
            }
            $rows = $DB->get_records(self::TABLE, ['participationid' => $participationid, 'syllabusrevid' => $revid]);
            foreach ($rows as $row) {
                if (isset($objectives[(int) $row->objectiveid])) {
                    $objectives[(int) $row->objectiveid]->raps[(int) $row->raprevid] = $row->status;
                    $pending += $row->status === self::PROPOSED ? 1 : 0;
                }
            }
        }
        return [
            'participation' => $participation,
            'revision' => $revid ? \local_syllabus\local\syllabus\syllabus_service::get_revision($revid) : null,
            'objectives' => $objectives,
            'pending' => $pending,
        ];
    }

    /**
     * Articulation matrix of a plan: for each RAP of its programme, the subjects that contribute to it by confirmed
     * contributions on their adopted revision; no levels are asked (CA-PLA-11.2).
     *
     * The official matrix follows the approved revision of the plan; the working one (draft or pending) is read apart
     * and never mixed with it (D-086 c).
     *
     * @param int $userid User who reads.
     * @param int $planid Plan.
     * @param bool $working True for the matrix of the working revision of the plan.
     * @return array RAP code => list of subject codes.
     * @throws access_denied_exception If the user may not read the plan.
     */
    public static function matrix(int $userid, int $planid, bool $working = false): array {
        global $DB;
        permission_service::require_access_by_id($userid, action::PLAN_VIEW, \local_syllabus\local\access\target::PLAN, $planid);
        $states = $working ? [plan_service::DRAFT, plan_service::PENDING] : [plan_service::APPROVED];
        $sql = "SELECT c.id, o.code AS rapcode, s.code AS subjectcode
                  FROM {" . self::TABLE . "} c
                  JOIN {local_syllabus_participation} pa ON pa.id = c.participationid AND pa.adoptedrevid = c.syllabusrevid
                  JOIN {local_syllabus_subject} s ON s.id = pa.subjectid
                  JOIN {local_syllabus_outcome_rev} r ON r.id = c.raprevid
                  JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
                 WHERE pa.planid = :planid AND c.status = :confirmed
                       AND " . participation_service::in_revision_sql('pa', $states) . "
              ORDER BY o.code, s.code";
        $matrix = [];
        foreach ($DB->get_records_sql($sql, ['planid' => $planid, 'confirmed' => self::CONFIRMED]) as $row) {
            $matrix[$row->rapcode][$row->subjectcode] = $row->subjectcode;
        }
        return array_map('array_values', $matrix);
    }

    /**
     * Articulation matrix with every approved RAP of the programme, also those without contribution, which keep an
     * empty list so that the gaps of curricular coherence stay visible (answer to Antigravity, D-093 g).
     *
     * @param int $userid User who reads.
     * @param int $planid Plan.
     * @param bool $working Whether to read the working revision of the plan instead of the approved one.
     * @return array Lists of subject codes keyed by RAP code, in natural order of the RAP codes.
     * @throws access_denied_exception If the plan is missing or the user may not read it.
     */
    public static function articulation(int $userid, int $planid, bool $working = false): array {
        global $DB;
        $matrix = self::matrix($userid, $planid, $working);
        $plan = plan_service::get($planid);
        $sql = "SELECT o.code
                  FROM {local_syllabus_outcome} o
                  JOIN {local_syllabus_outcome_rev} r ON r.id = o.currentrevid
                 WHERE o.kind = :kind AND o.unitid = :unitid AND o.status = 1 AND r.status = :approved";
        $params = ['kind' => rap_service::KIND, 'unitid' => (int) $plan->unitid, 'approved' => rap_service::APPROVED];
        foreach ($DB->get_fieldset_sql($sql, $params) as $code) {
            $matrix += [(string) $code => []];
        }
        ksort($matrix, SORT_NATURAL);
        return $matrix;
    }

    /**
     * Requires the edition of the plan of a participation for its contributions.
     *
     * @param int $userid User who acts.
     * @param int $participationid Participation.
     * @return array Participation, plan and decision.
     * @throws access_denied_exception If missing or not allowed.
     * @throws validation_exception If the plan does not take contributions or there is no adopted revision.
     */
    private static function require_edit(int $userid, int $participationid): array {
        global $DB;
        $participation = participation_service::load($userid, $participationid, action::PLAN_EDIT);
        $decision = plan_service::require_edit($userid, (int) $participation->planid);
        $plan = plan_service::get((int) $participation->planid);
        if (!plan_service::allows($plan->classification, plan_service::OP_CONTRIBUTION)) {
            throw new validation_exception(['objectiveid' => get_string('error:planoperation', 'local_syllabus')]);
        }
        if (!(int) $participation->adoptedrevid) {
            // Without an adopted revision there is no contribution until it adopts one (E2).
            throw new validation_exception(['objectiveid' => get_string('error:contributionnorevision', 'local_syllabus')]);
        }
        if (!participation_service::is_applicable($participationid)) {
            // Kept only by a superseded revision of the plan (review of S7 and S8, finding 5).
            throw new validation_exception(['objectiveid' => get_string('error:participationremoved', 'local_syllabus')]);
        }
        return [$participation, $plan, $decision];
    }
}
