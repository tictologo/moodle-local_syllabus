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
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\unit\code_generator;

/**
 * Delivery of academic inputs in the common engine of decisions (HU-INS-07, D-034, ADR-005).
 *
 * The inputs collaborator with a current assignment, or the academic lead of the owner unit when the subject has none
 * (D-060), submits the draft when every topic of its scope is developed; the author or the lead withdraws it with a
 * reason (D-034). While pending it does not change (RN-APR-10). A delivery on a revision of the syllabus that is no
 * longer current is neither submitted nor approved (Q-48). Approving and returning go with the rubric of sufficiency
 * (D-027, HU-INS-08, HU-INS-09).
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
     * What blocks: a revision no longer current (Q-48, CA-INS-07.5, CA-INS-12.3) and, in a draft, any topic not
     * developed (CA-INS-07.2). The rubric of sufficiency is checked with the approval itself (D-027).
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
        }
        return $blockers;
    }

    /**
     * Resources pending verification of their condition of use: they do not block the approval, but each one is
     * acknowledged as reviewed, and the approval with warnings alerts the deanery (D-029, QN-INS-3, D-025).
     *
     * @param \stdClass $record Delivery.
     * @return array<string, string>
     */
    public function warnings(\stdClass $record): array {
        $warnings = [];
        foreach (resource_service::pending_verification((int) $record->id) as $resource) {
            $warnings['resource' . (int) $resource->id] = get_string(
                'ins:warn:pendingresource',
                'local_syllabus',
                $resource->name
            );
        }
        return $warnings;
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
     * The engine writes the state and the fingerprint; an approval also supersedes the approved origin.
     *
     * @param \stdClass $record Delivery before the transition.
     * @param string $operation Operation.
     * @param int $userid User who acted.
     * @param int $now Instant.
     */
    public function transition(\stdClass $record, string $operation, int $userid, int $now): void {
        global $DB;
        if ($operation === decision_service::SUBMIT) {
            // The fingerprint just taken is of the current format: the decision recomputes it in the same one.
            $DB->set_field(delivery_service::TABLE, 'hashformat', delivery_service::HASH_FORMAT, ['id' => $record->id]);
            return;
        }
        if ($operation !== decision_service::APPROVE || !(int) $record->originid) {
            return;
        }
        // The approved delivery it was derived from stays as it is, readable and fixed in any request, and is marked
        // as superseded by this one (HU-INS-11, CA-INS-11.3).
        $origin = $DB->get_record(delivery_service::TABLE, ['id' => (int) $record->originid], 'id, status');
        if ($origin && $origin->status === delivery_service::APPROVED) {
            $DB->update_record(delivery_service::TABLE, (object) [
                'id' => (int) $origin->id,
                'status' => delivery_service::SUPERSEDED,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            recorder::record(
                delivery_service::ENTITY,
                (int) $origin->id,
                (int) $record->unitid,
                'delivery_superseded',
                $userid,
                null,
                ['by' => (int) $record->id]
            );
        }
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
            decision_service::APPROVE => \local_syllabus\event\delivery_approved::class,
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
                       d.originid,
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
