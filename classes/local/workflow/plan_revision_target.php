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

namespace local_syllabus\local\workflow;

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\subject\dedication;
use local_syllabus\local\unit\code_generator;

/**
 * Revision of a study plan in the common engine of decisions (HU-PLA-03, ADR-005, ADR-015).
 *
 * The academic lead submits the working revision and the lead or the current substitute approves it with the PDF of
 * the act (D-016 extended by Q-32) or returns it. Every own subject must keep 48 hours per credit (D-021). Approving
 * makes the revision the approved structure of the plan; the previous one is superseded. The plan writes under the lock
 * of the plan service, so a decision never interleaves with a change of the structure. Syllabus raises no warning about
 * the Ministry for a change of the plan (D-079): a plan revision has no warnings.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_revision_target implements workflow_target {
    /** @var string Type in local_syllabus_decision. */
    public const TYPE = 'planrev';

    /** @var int Most pending revisions listed. */
    private const MAX_LIST = 200;

    /**
     * Type in local_syllabus_decision.
     *
     * @return string
     */
    public function type(): string {
        return self::TYPE;
    }

    /**
     * Entity type in the history.
     *
     * @return string
     */
    public function entity(): string {
        return target::PLAN_REVISION;
    }

    /**
     * Table of the revisions.
     *
     * @return string
     */
    public function table(): string {
        return plan_service::REVISIONS;
    }

    /**
     * Status after an operation.
     *
     * @param string $operation Operation.
     * @return string
     */
    public function status_after(string $operation): string {
        return match ($operation) {
            decision_service::SUBMIT => 'pending',
            decision_service::APPROVE => plan_service::APPROVED,
            default => plan_service::DRAFT,
        };
    }

    /**
     * Revision with its plan and unit.
     *
     * @param int $id Revision.
     * @return \stdClass|null
     */
    public function load(int $id): ?\stdClass {
        $records = $this->select('r.id = :id', ['id' => $id]);
        return $records ? reset($records) : null;
    }

    /**
     * The lock of the plan service, shared with every change of the structure.
     *
     * @param \stdClass $record Revision.
     * @return string
     */
    public function lock_resource(\stdClass $record): string {
        return code_generator::LOCK_RESOURCE;
    }

    /**
     * Reading follows the plan; submitting and withdrawing are writes of the plan; returning and approving need the
     * academic authority.
     *
     * @param \stdClass $record Revision.
     * @param string $operation Operation.
     * @return array{0: string, 1: target}
     */
    public function access(\stdClass $record, string $operation): array {
        if ($operation === decision_service::VIEW) {
            return [action::PLAN_VIEW, target::plan((int) $record->planid)];
        }
        if ($operation === decision_service::SUBMIT || $operation === decision_service::WITHDRAW) {
            return [action::PLAN_EDIT, target::plan((int) $record->planid)];
        }
        return [action::PLAN_APPROVE, target::plan_revision((int) $record->id)];
    }

    /**
     * Header and structure of the revision, by subject code (no row ids).
     *
     * @param \stdClass $record Revision.
     * @return array
     */
    public function content(\stdClass $record): array {
        global $DB;
        $structure = $DB->get_record('local_syllabus_catalog_item', ['id' => $record->structureid], 'code, name');
        $entries = [];
        foreach ($this->entries($record) as $entry) {
            $entries[] = [
                'subject' => (string) $entry->code,
                'owner' => (string) $entry->subjectunitcode,
                'level' => (int) $entry->planlevel,
                'mandatory' => (int) $entry->mandatory,
                'credits' => $entry->credits === null ? null : (int) $entry->credits,
                'hoursdirect' => (int) $entry->hoursdirect,
                'hoursindep' => (int) $entry->hoursindep,
                'totalhours' => $entry->totalhours === null ? null : (int) $entry->totalhours,
            ];
        }
        $sql = "SELECT q.id, q.kind, s1.code AS subject, s2.code AS required
                  FROM {local_syllabus_plan_requisite} q
                  JOIN {local_syllabus_participation} p1 ON p1.id = q.participationid
                  JOIN {local_syllabus_subject} s1 ON s1.id = p1.subjectid
                  JOIN {local_syllabus_participation} p2 ON p2.id = q.requiredid
                  JOIN {local_syllabus_subject} s2 ON s2.id = p2.subjectid
                 WHERE q.planrevid = :revid
              ORDER BY s1.code, s2.code, q.kind";
        $requisites = [];
        foreach ($DB->get_records_sql($sql, ['revid' => $record->id]) as $requisite) {
            $requisites[] = ['subject' => $requisite->subject, 'required' => $requisite->required, 'kind' => $requisite->kind];
        }
        return [
            'plan' => [
                'unit' => (string) $record->unitcode,
                'code' => (string) $record->code,
                'name' => (string) $record->name,
                'actref' => (string) $record->actref,
                'structure' => $structure ? (string) $structure->code : '',
                'levels' => (int) $record->levels,
            ],
            'revnum' => (int) $record->revnum,
            'entries' => $entries,
            'requisites' => $requisites,
        ];
    }

    /**
     * A revision without subjects, or with an own subject without 48 hours per credit, is not submitted nor approved
     * (HU-PLA-03 E2, CA-PLA-03.3, D-021).
     *
     * @param \stdClass $record Revision.
     * @return string[]
     */
    public function blockers(\stdClass $record): array {
        if (!plan_service::allows((string) $record->classification, plan_service::OP_PARTICIPATION)) {
            // A plan in transition or historic receives no change of its structure (D-020).
            return [get_string('error:planclassified', 'local_syllabus')];
        }
        $entries = $this->entries($record);
        if (!$entries) {
            return [get_string('error:planempty', 'local_syllabus')];
        }
        $blockers = [];
        foreach ($entries as $entry) {
            if (!$entry->common && !dedication::subject_is_consistent($entry)) {
                $blockers[] = get_string('error:planinconsistent', 'local_syllabus', (object) [
                    'code' => $entry->code,
                    'message' => dedication::message((int) $entry->credits, (int) $entry->hoursdirect, (int) $entry->hoursindep),
                ]);
            }
        }
        return $blockers;
    }

    /**
     * No warnings: the notices about the Ministry of D-043 and D-044 b are left out (D-079).
     *
     * @param \stdClass $record Revision.
     * @return array<string, string>
     */
    public function warnings(\stdClass $record): array {
        return [];
    }

    /**
     * Every revision of a plan is a new plan or a change of its structure: it needs the act (D-016, Q-32).
     *
     * @param \stdClass $record Revision.
     * @return bool
     */
    public function requires_act(\stdClass $record): bool {
        return true;
    }

    /**
     * Approving makes the revision the approved structure: the previous one is superseded and the institutional
     * verification starts again (QN-PLA-11).
     *
     * @param \stdClass $record Revision before the transition.
     * @param string $operation Operation.
     * @param int $userid User who acted.
     * @param int $now Instant.
     */
    public function transition(\stdClass $record, string $operation, int $userid, int $now): void {
        global $DB;
        if ($operation !== decision_service::APPROVE) {
            return;
        }
        $credits = 0;
        foreach ($this->entries($record) as $entry) {
            $credits += (int) $entry->credits;
        }
        $DB->set_field(plan_service::REVISIONS, 'totalcredits', $credits, ['id' => $record->id]);
        if ((int) $record->currentrevid) {
            $DB->update_record(plan_service::REVISIONS, (object) [
                'id' => (int) $record->currentrevid,
                'status' => 'superseded',
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
        }
        $DB->update_record(plan_service::TABLE, (object) [
            'id' => (int) $record->planid,
            'currentrevid' => (int) $record->id,
            'verification' => plan_service::UNVERIFIED,
            'verificationnote' => null,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
    }

    /**
     * Event of the operation.
     *
     * @param \stdClass $record Revision.
     * @param string $operation Operation.
     * @param int $decisionid Decision.
     * @param int $userid User who acted.
     * @return \core\event\base|null
     */
    public function event(\stdClass $record, string $operation, int $decisionid, int $userid): ?\core\event\base {
        $class = match ($operation) {
            decision_service::SUBMIT => \local_syllabus\event\plan_revision_submitted::class,
            decision_service::WITHDRAW => \local_syllabus\event\plan_revision_withdrawn::class,
            decision_service::SENDBACK => \local_syllabus\event\plan_revision_returned::class,
            decision_service::APPROVE => \local_syllabus\event\plan_revision_approved::class,
        };
        return $class::create_from_revision($record, $decisionid, $userid);
    }

    /**
     * Code and revision of the plan.
     *
     * @param \stdClass $record Revision.
     * @return string
     */
    public function label(\stdClass $record): string {
        return get_string('plan:revisionlabel', 'local_syllabus', (object) [
            'code' => $record->code,
            'name' => $record->name,
            'revnum' => (int) $record->revnum,
        ]);
    }

    /**
     * Page of the plan.
     *
     * @param \stdClass $record Revision.
     * @return \core\url
     */
    public function url(\stdClass $record): \core\url {
        return new \core\url('/local/syllabus/plan.php', ['id' => (int) $record->planid]);
    }

    /**
     * Pending revisions of some units.
     *
     * @param int[] $unitids Units.
     * @return \stdClass[]
     */
    public function pending(array $unitids): array {
        global $DB;
        if (!$unitids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($unitids), SQL_PARAMS_NAMED);
        return $this->select("r.status = :pending AND p.unitid {$insql}", ['pending' => 'pending'] + $params, self::MAX_LIST);
    }

    /**
     * Structure of the revision.
     *
     * @param \stdClass $record Revision.
     * @return \stdClass[]
     */
    private function entries(\stdClass $record): array {
        return participation_service::entries((int) $record->id, (int) $record->unitid);
    }

    /**
     * Revisions with their plan and unit.
     *
     * @param string $where Condition.
     * @param array $params Parameters.
     * @param int $limit Most rows, 0 for all.
     * @return \stdClass[]
     */
    private function select(string $where, array $params, int $limit = 0): array {
        global $DB;
        $sql = "SELECT r.id, r.planid, r.revnum, r.status, r.contenthash, r.lockversion, r.timemodified,
                       p.unitid, p.code, p.name, p.actref, p.structureid, p.levels, p.currentrevid, p.classification,
                       u.unittype, u.code AS unitcode
                  FROM {local_syllabus_plan_rev} r
                  JOIN {local_syllabus_plan} p ON p.id = r.planid
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
                 WHERE {$where}
              ORDER BY r.timemodified, r.id";
        return array_values($DB->get_records_sql($sql, $params, 0, $limit));
    }
}
