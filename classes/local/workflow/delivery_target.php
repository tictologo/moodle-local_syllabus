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
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\unit\code_generator;

/**
 * Delivery of academic inputs in the common engine of decisions (HU-INS-07, D-034, ADR-005).
 *
 * The inputs collaborator with a current assignment, or the academic lead of the owner unit when the subject has none
 * (D-060), submits the draft when every topic of its scope is developed; the author or the lead withdraws it with a
 * reason (D-034). While pending it does not change (RN-APR-10). A delivery on a revision of the syllabus that is no
 * longer current is neither submitted nor approved (Q-48). Approving needs the rubric of sufficiency with the five
 * criteria in sufficient (D-027, HU-INS-08): until that rubric exists, the approval is blocked.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_target implements workflow_target {
    /** @var string Type in local_syllabus_decision (letters only: decision.php reads it as PARAM_ALPHA). */
    public const TYPE = 'delivery';

    /** @var int Most pending deliveries listed. */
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
        return target::DELIVERY;
    }

    /**
     * Table of the deliveries.
     *
     * @return string
     */
    public function table(): string {
        return delivery_service::TABLE;
    }

    /**
     * Status after an operation.
     *
     * @param string $operation Operation.
     * @return string
     */
    public function status_after(string $operation): string {
        return match ($operation) {
            decision_service::SUBMIT => delivery_service::PENDING,
            decision_service::APPROVE => delivery_service::APPROVED,
            default => delivery_service::DRAFT,
        };
    }

    /**
     * Delivery with its subject, owner unit and revision of the syllabus.
     *
     * @param int $id Delivery.
     * @return \stdClass|null
     */
    public function load(int $id): ?\stdClass {
        $records = $this->select('d.id = :id', ['id' => $id]);
        return $records ? reset($records) : null;
    }

    /**
     * The lock of the editor, shared with every change of the content of the delivery.
     *
     * @param \stdClass $record Delivery.
     * @return string
     */
    public function lock_resource(\stdClass $record): string {
        return code_generator::LOCK_RESOURCE;
    }

    /**
     * Each operation has its own action of the matrix, on the delivery and its state.
     *
     * @param \stdClass $record Delivery.
     * @param string $operation Operation.
     * @return array{0: string, 1: target}
     */
    public function access(\stdClass $record, string $operation): array {
        $action = match ($operation) {
            decision_service::VIEW => action::DELIVERY_VIEW,
            decision_service::SUBMIT => action::DELIVERY_SUBMIT,
            decision_service::WITHDRAW => action::DELIVERY_WITHDRAW,
            default => action::DELIVERY_DECIDE,
        };
        return [$action, target::delivery((int) $record->id)];
    }

    /**
     * Canonical content of the delivery, by logical keys.
     *
     * @param \stdClass $record Delivery.
     * @return array
     */
    public function content(\stdClass $record): array {
        return delivery_service::content((int) $record->id);
    }

    /**
     * What blocks: a revision no longer current (Q-48, CA-INS-07.5); in a draft, any topic not developed
     * (CA-INS-07.2); in a pending delivery, the rubric that S10 brings (D-027).
     *
     * @param \stdClass $record Delivery.
     * @return string[]
     */
    public function blockers(\stdClass $record): array {
        $blockers = [];
        if ((int) $record->syllabusrevid !== (int) $record->currentrevid) {
            $blockers[] = get_string('ins:error:revnotcurrent', 'local_syllabus');
        }
        if ($record->status === delivery_service::DRAFT) {
            $undeveloped = delivery_service::undeveloped($record);
            if ($undeveloped) {
                $blockers[] = get_string('ins:error:undeveloped', 'local_syllabus', implode('; ', $undeveloped));
            }
        } else if ($record->status === delivery_service::PENDING) {
            $blockers[] = get_string('ins:error:rubric', 'local_syllabus');
        }
        return $blockers;
    }

    /**
     * No warnings to acknowledge: the rubric replaces them (D-027).
     *
     * @param \stdClass $record Delivery.
     * @return array
     */
    public function warnings(\stdClass $record): array {
        return [];
    }

    /**
     * A delivery is approved with the rubric, not with an act (D-027).
     *
     * @param \stdClass $record Delivery.
     * @return bool
     */
    public function requires_act(\stdClass $record): bool {
        return false;
    }

    /**
     * Nothing else changes with a submission or a withdrawal: the engine writes the state and the fingerprint.
     *
     * @param \stdClass $record Delivery before the transition.
     * @param string $operation Operation.
     * @param int $userid User who acted.
     * @param int $now Instant.
     */
    public function transition(\stdClass $record, string $operation, int $userid, int $now): void {
    }

    /**
     * Event of the operation (docs/diseno/servicios-y-eventos.md, section 4).
     *
     * @param \stdClass $record Delivery.
     * @param string $operation Operation.
     * @param int $decisionid Decision.
     * @param int $userid User who acted.
     * @return \core\event\base|null
     */
    public function event(\stdClass $record, string $operation, int $decisionid, int $userid): ?\core\event\base {
        $class = match ($operation) {
            decision_service::SUBMIT => \local_syllabus\event\delivery_submitted::class,
            decision_service::WITHDRAW => \local_syllabus\event\delivery_withdrawn::class,
            decision_service::SENDBACK => \local_syllabus\event\delivery_returned::class,
            default => null,
        };
        return $class ? $class::create_from_delivery($record, $decisionid, $userid) : null;
    }

    /**
     * Revision, subject and scope, for instance «10401A r1 · Matemáticas básicas · Integral».
     *
     * @param \stdClass $record Delivery.
     * @return string
     */
    public function label(\stdClass $record): string {
        return self::label_of($record);
    }

    /**
     * Label of a delivery with code, letter, revnum, subjectname and scope.
     *
     * @param \stdClass $record Delivery.
     * @return string
     */
    public static function label_of(\stdClass $record): string {
        return $record->code . $record->letter . ' r' . (int) $record->revnum . ' · ' . $record->subjectname . ' · '
            . get_string('ins:scope:' . $record->scope, 'local_syllabus');
    }

    /**
     * Page of the delivery.
     *
     * @param \stdClass $record Delivery.
     * @return \core\url
     */
    public function url(\stdClass $record): \core\url {
        return new \core\url('/local/syllabus/delivery.php', ['id' => (int) $record->id]);
    }

    /**
     * Pending deliveries of the subjects owned by some units.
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
        return $this->select("d.status = :pending AND s.unitid {$insql}", ['pending' => 'pending'] + $params, self::MAX_LIST);
    }

    /**
     * Deliveries with their subject, unit and revision.
     *
     * @param string $where Condition.
     * @param array $params Parameters.
     * @param int $limit Most rows, 0 for all.
     * @return \stdClass[]
     */
    private function select(string $where, array $params, int $limit = 0): array {
        global $DB;
        $sql = "SELECT d.id, d.subjectid, d.syllabusrevid, d.scope, d.status, d.contenthash, d.lockversion, d.timemodified,
                       r.letter, r.revnum, y.currentrevid, s.code, s.name AS subjectname, s.unitid, u.unittype,
                       u.code AS unitcode
                  FROM {local_syllabus_delivery} d
                  JOIN {local_syllabus_syllabus_rev} r ON r.id = d.syllabusrevid
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                  JOIN {local_syllabus_subject} s ON s.id = d.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE {$where}
              ORDER BY d.timemodified, d.id";
        return array_values($DB->get_records_sql($sql, $params, 0, $limit));
    }
}
