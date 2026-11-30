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
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\validator;
use local_syllabus\local\unit\code_generator;

/**
 * Revision of a syllabus in the common engine of decisions (HU-CAR-08 to HU-CAR-11, ADR-005).
 *
 * The syllabus collaborator with a current assignment, or the academic lead, submits the working revision without
 * blocking findings and may withdraw it with a reason; the lead or the current substitute of the owner unit returns it
 * with observations or approves it with the PDF of the act of the curriculum committee, always required, even for a
 * formal correction (D-016). The warnings of the validator are acknowledged one by one (D-025). Approving makes the
 * revision the current one and the previous current one historic, in the same transaction (RN-CAR-35). The revision
 * writes under the lock of the editor, so a decision never interleaves with a change of its content.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_revision_target implements workflow_target {
    /** @var string Type in local_syllabus_decision (letters only: decision.php reads it as PARAM_ALPHA). */
    public const TYPE = 'sylrev';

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
        return target::SYLLABUS_REVISION;
    }

    /**
     * Table of the revisions.
     *
     * @return string
     */
    public function table(): string {
        return syllabus_service::REVISIONS;
    }

    /**
     * Status after an operation.
     *
     * @param string $operation Operation.
     * @return string
     */
    public function status_after(string $operation): string {
        return match ($operation) {
            decision_service::SUBMIT => syllabus_service::PENDING,
            decision_service::APPROVE => syllabus_service::CURRENT,
            default => syllabus_service::DRAFT,
        };
    }

    /**
     * Revision with its syllabus, subject and owner unit.
     *
     * @param int $id Revision.
     * @return \stdClass|null
     */
    public function load(int $id): ?\stdClass {
        $records = $this->select('r.id = :id', ['id' => $id]);
        return $records ? reset($records) : null;
    }

    /**
     * The lock of the editor of the syllabus, shared with every change of its content.
     *
     * @param \stdClass $record Revision.
     * @return string
     */
    public function lock_resource(\stdClass $record): string {
        return code_generator::LOCK_RESOURCE;
    }

    /**
     * Each operation has its own action of the matrix, on the revision and its state.
     *
     * @param \stdClass $record Revision.
     * @param string $operation Operation.
     * @return array{0: string, 1: target}
     */
    public function access(\stdClass $record, string $operation): array {
        $action = match ($operation) {
            decision_service::VIEW => action::SYLLABUS_VIEW,
            decision_service::SUBMIT => action::SYLLABUS_SUBMIT,
            decision_service::WITHDRAW => action::SYLLABUS_WITHDRAW,
            default => action::SYLLABUS_DECIDE,
        };
        return [$action, target::syllabus_revision((int) $record->id)];
    }

    /**
     * Canonical content of the revision, by logical keys (RN-CAR-48).
     *
     * @param \stdClass $record Revision.
     * @return array
     */
    public function content(\stdClass $record): array {
        return syllabus_service::content((int) $record->id);
    }

    /**
     * Blocking findings of the validator, including 48 hours per credit (CA-CAR-07.1, D-021).
     *
     * @param \stdClass $record Revision.
     * @return string[]
     */
    public function blockers(\stdClass $record): array {
        $blockers = [];
        foreach (validator::findings((int) $record->id) as $finding) {
            if ($finding->severity === validator::BLOCKING) {
                $blockers[] = $finding->message;
            }
        }
        return $blockers;
    }

    /**
     * Warnings of the validator, keyed by finding and element, so that a changed list asks again (CA-CAR-11.5).
     *
     * @param \stdClass $record Revision.
     * @return array
     */
    public function warnings(\stdClass $record): array {
        $warnings = [];
        foreach (validator::findings((int) $record->id) as $finding) {
            if ($finding->severity === validator::WARNING) {
                $warnings[$finding->code . '-' . (int) $finding->itemid] = $finding->message;
            }
        }
        return $warnings;
    }

    /**
     * Every revision of a syllabus needs the act, a formal correction too (D-016, CA-CAR-10.2).
     *
     * @param \stdClass $record Revision.
     * @return bool
     */
    public function requires_act(\stdClass $record): bool {
        return true;
    }

    /**
     * Approving makes the revision the current one and the previous current one historic (RN-CAR-35, CA-CAR-10.1).
     *
     * The identifier was fixed when the revision was opened or reclassified; the unique index on syllabus, letter and
     * revision keeps two approvals from producing the same identifier (CA-CAR-10.7).
     *
     * @param \stdClass $record Revision before the transition.
     * @param string $operation Operation.
     * @param int $userid User who acted.
     * @param int $now Instant.
     */
    public function transition(\stdClass $record, string $operation, int $userid, int $now): void {
        global $DB;
        if ($operation === decision_service::SUBMIT) {
            // The fingerprint just taken is of the current format: the decision recomputes it in the same one.
            $DB->set_field(syllabus_service::REVISIONS, 'hashformat', syllabus_service::HASH_FORMAT, ['id' => $record->id]);
            return;
        }
        if ($operation !== decision_service::APPROVE) {
            return;
        }
        $previous = (int) $record->currentrevid;
        if ($previous && $previous !== (int) $record->id) {
            $DB->update_record(syllabus_service::REVISIONS, (object) [
                'id' => $previous,
                'status' => syllabus_service::HISTORIC,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
        }
        $DB->set_field(syllabus_service::REVISIONS, 'timeapproved', $now, ['id' => $record->id]);
        // The approval fixes code, name, credits, hours, course type, modality and requisites (D-086 d).
        $snapshot = json_encode(syllabus_service::snapshot_of((int) $record->id), JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $DB->set_field(syllabus_service::REVISIONS, 'snapshot', $snapshot, ['id' => $record->id]);
        $DB->set_field(syllabus_service::TABLE, 'currentrevid', (int) $record->id, ['id' => $record->syllabusid]);
    }

    /**
     * Event of the operation (CA-CAR-17.5).
     *
     * @param \stdClass $record Revision.
     * @param string $operation Operation.
     * @param int $decisionid Decision.
     * @param int $userid User who acted.
     * @return \core\event\base|null
     */
    public function event(\stdClass $record, string $operation, int $decisionid, int $userid): ?\core\event\base {
        $class = match ($operation) {
            decision_service::SUBMIT => \local_syllabus\event\syllabus_revision_submitted::class,
            decision_service::WITHDRAW => \local_syllabus\event\syllabus_revision_withdrawn::class,
            decision_service::SENDBACK => \local_syllabus\event\syllabus_revision_returned::class,
            decision_service::APPROVE => \local_syllabus\event\syllabus_revision_approved::class,
        };
        return $class::create_from_revision($record, $decisionid, $userid);
    }

    /**
     * Identifier and name of the subject, for instance «10106A r1 · Gestión de proyectos».
     *
     * @param \stdClass $record Revision.
     * @return string
     */
    public function label(\stdClass $record): string {
        return syllabus_service::label($record, (string) $record->code) . ' · ' . $record->subjectname;
    }

    /**
     * Page of the revision.
     *
     * @param \stdClass $record Revision.
     * @return \core\url
     */
    public function url(\stdClass $record): \core\url {
        return new \core\url('/local/syllabus/syllabus.php', ['id' => (int) $record->id]);
    }

    /**
     * Pending revisions of the syllabi owned by some units.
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
        return $this->select("r.status = :pending AND s.unitid {$insql}", ['pending' => 'pending'] + $params, self::MAX_LIST);
    }

    /**
     * Revisions with their syllabus, subject and unit.
     *
     * @param string $where Condition.
     * @param array $params Parameters.
     * @param int $limit Most rows, 0 for all.
     * @return \stdClass[]
     */
    private function select(string $where, array $params, int $limit = 0): array {
        global $DB;
        $sql = "SELECT r.id, r.syllabusid, r.letter, r.revnum, r.status, r.classification, r.reason, r.contenthash,
                       r.lockversion, r.timemodified, y.subjectid, y.currentrevid, s.code, s.name AS subjectname, s.unitid,
                       u.unittype, u.code AS unitcode
                  FROM {local_syllabus_syllabus_rev} r
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                  JOIN {local_syllabus_subject} s ON s.id = y.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE {$where}
              ORDER BY r.timemodified, r.id";
        return array_values($DB->get_records_sql($sql, $params, 0, $limit));
    }
}
