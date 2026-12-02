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

/**
 * Record on which an action is evaluated, always loaded from the server (ADR-003, threat T-01).
 *
 * The scope (unit, subject, delivery) and the state come from the database, never from ids or
 * states sent by the client. A missing id gets the same denial as an unauthorised one, so the
 * response does not reveal whether a record exists (CA-GEN-02.4).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class target {
    /** @var string Entity type of a unit. */
    public const UNIT = 'unit';

    /** @var string State of an active unit or catalogue element. */
    public const STATUS_ACTIVE = 'active';

    /** @var string State of an archived unit or catalogue element: read only (CA-PRO-04.5, CA-PRO-05.3). */
    public const STATUS_ARCHIVED = 'archived';

    /**
     * @var string State of a request in preparation of an active unit with an archived subject among its items: read
     * only, except the exit of its owner (cancel it, or remove the archived item before the first sending), so the other
     * subjects are not blocked (Codex S16-S19, H4).
     */
    public const STATUS_ITEM_ARCHIVED = 'itemarchived';

    /** @var string Entity type of a subject. */
    public const SUBJECT = 'subject';

    /** @var string Entity type of a syllabus revision. */
    public const SYLLABUS_REVISION = 'syllabus_rev';

    /** @var string Entity type of a delivery of academic inputs. */
    public const DELIVERY = 'delivery';

    /** @var string Entity type of a revision of a RAI or RAP (HU-PRO-10). */
    public const OUTCOME_REVISION = 'outcome_rev';

    /** @var string Entity type of a request to CREA; its status is the state of the request (estados.md). */
    public const REQUEST = 'request';

    /** @var string Entity type of a study plan; its status is the classification (D-020). */
    public const PLAN = 'plan';

    /** @var string Entity type of a revision of a study plan; its status is the state of the revision (ADR-015). */
    public const PLAN_REVISION = 'plan_rev';

    /**
     * Builds a target from values already loaded from the database.
     *
     * Internal to domain services: entry points use the loaders and never pass values sent by the client (T-01).
     *
     * @param string $entitytype Entity type, recorded in the history.
     * @param int $entityid Entity id.
     * @param int $unitid Owner unit (for a common subject, the department that owns it, D-012).
     * @param string $unittype Type of the owner unit: program, department or continuing (D-042).
     * @param int $subjectid Subject in scope, 0 for unit-level records.
     * @param int $deliveryid Delivery in scope, 0 if none.
     * @param string|null $status State of the record, null when the record has no state.
     */
    public function __construct(
        /** @var string Entity type, recorded in the history. */
        public readonly string $entitytype,
        /** @var int Entity id. */
        public readonly int $entityid,
        /** @var int Owner unit. */
        public readonly int $unitid,
        /** @var string Type of the owner unit. */
        public readonly string $unittype,
        /** @var int Subject in scope, 0 for unit-level records. */
        public readonly int $subjectid = 0,
        /** @var int Delivery in scope, 0 if none. */
        public readonly int $deliveryid = 0,
        /** @var string|null State of the record, null when it has no state. */
        public readonly ?string $status = null,
    ) {
    }

    /**
     * Target for a unit, with its management state: active or archived (RN-PRO-11).
     *
     * @param int $unitid Unit id.
     * @return self
     * @throws access_denied_exception If the unit does not exist.
     */
    public static function unit(int $unitid): self {
        global $DB;
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, unittype, status');
        if (!$unit) {
            throw new access_denied_exception();
        }
        $status = (int) $unit->status === 1 ? self::STATUS_ACTIVE : self::STATUS_ARCHIVED;
        return new self(self::UNIT, (int) $unit->id, (int) $unit->id, $unit->unittype, 0, 0, $status);
    }

    /**
     * Target for a unit that does not exist yet.
     *
     * @param string $unittype Type of the new unit: program, department or continuing.
     * @return self
     */
    public static function new_unit(string $unittype): self {
        return new self(self::UNIT, 0, 0, $unittype);
    }

    /**
     * Target for a subject.
     *
     * @param int $subjectid Subject id.
     * @return self
     * @throws access_denied_exception If the subject does not exist.
     */
    public static function subject(int $subjectid): self {
        global $DB;
        $sql = "SELECT s.id, s.unitid, s.status, u.unittype, u.status AS unitstatus
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE s.id = :id";
        $record = $DB->get_record_sql($sql, ['id' => $subjectid]);
        if (!$record) {
            throw new access_denied_exception();
        }
        $status = (int) $record->status === 1 && (int) $record->unitstatus === 1 ? self::STATUS_ACTIVE : self::STATUS_ARCHIVED;
        return new self(self::SUBJECT, (int) $record->id, (int) $record->unitid, $record->unittype, (int) $record->id, 0, $status);
    }

    /**
     * Target of the active units taken together: an institutional operation over several units (HU-PRO-13).
     *
     * Only the institutional grant decides it; the service checks every unit again.
     *
     * @return self
     */
    public static function active_units(): self {
        return new self(self::UNIT, 0, 0, 'program', 0, 0, self::STATUS_ACTIVE);
    }

    /**
     * Target of the subjects of a unit taken together: a grouped request to CREA being prepared (HU-SOL-05).
     *
     * Only a probe for the page: the service checks every subject again when the request is created.
     *
     * @param int $unitid Owner unit.
     * @return self
     * @throws access_denied_exception If the unit does not exist.
     */
    public static function new_request_of_unit(int $unitid): self {
        $unit = self::unit($unitid);
        return new self(self::SUBJECT, 0, $unit->unitid, $unit->unittype, 0, 0, $unit->status);
    }

    /**
     * Target of a study plan, with its classification as status (D-020).
     *
     * @param int $planid Plan.
     * @return self
     * @throws access_denied_exception If the plan does not exist.
     */
    public static function plan(int $planid): self {
        global $DB;
        $sql = "SELECT p.id, p.unitid, p.classification, u.unittype, u.status AS unitstatus
                  FROM {local_syllabus_plan} p
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
                 WHERE p.id = :id";
        $record = $DB->get_record_sql($sql, ['id' => $planid]);
        if (!$record) {
            throw new access_denied_exception();
        }
        // An archived programme is read only: its plans too (CA-PRO-05.3).
        $status = (int) $record->unitstatus === 1 ? $record->classification : self::STATUS_ARCHIVED;
        return new self(self::PLAN, (int) $record->id, (int) $record->unitid, $record->unittype, 0, 0, $status);
    }

    /**
     * Target of a revision of a study plan, with the state of the revision as status (draft, pending, approved,
     * superseded; docs/diseno/estados.md).
     *
     * @param int $revisionid Revision of the plan.
     * @return self
     * @throws access_denied_exception If the revision does not exist.
     */
    public static function plan_revision(int $revisionid): self {
        global $DB;
        $sql = "SELECT r.id, r.status, p.unitid, u.unittype, u.status AS unitstatus
                  FROM {local_syllabus_plan_rev} r
                  JOIN {local_syllabus_plan} p ON p.id = r.planid
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
                 WHERE r.id = :id";
        $record = $DB->get_record_sql($sql, ['id' => $revisionid]);
        if (!$record) {
            throw new access_denied_exception();
        }
        // An archived programme decides nothing: its revisions are read only (CA-PRO-05.3).
        $status = (int) $record->unitstatus === 1 ? $record->status : self::STATUS_ARCHIVED;
        return new self(self::PLAN_REVISION, (int) $record->id, (int) $record->unitid, $record->unittype, 0, 0, $status);
    }

    /**
     * Target of a plan not yet created in a unit.
     *
     * @param int $unitid Unit.
     * @return self
     * @throws access_denied_exception If the unit does not exist.
     */
    public static function new_plan(int $unitid): self {
        $unit = self::unit($unitid);
        return new self(self::PLAN, 0, $unit->unitid, $unit->unittype, 0, 0, $unit->status);
    }

    /**
     * Target for a syllabus revision, with its state.
     *
     * @param int $revisionid Revision id (local_syllabus_syllabus_rev).
     * @return self
     * @throws access_denied_exception If the revision does not exist.
     */
    public static function syllabus_revision(int $revisionid): self {
        global $DB;
        $sql = "SELECT r.id, r.status, s.id AS subjectid, s.unitid, s.status AS subjectstatus, u.unittype, u.status AS unitstatus
                  FROM {local_syllabus_syllabus_rev} r
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                  JOIN {local_syllabus_subject} s ON s.id = y.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE r.id = :id";
        $record = $DB->get_record_sql($sql, ['id' => $revisionid]);
        if (!$record) {
            throw new access_denied_exception();
        }
        // An archived unit or subject is read only: the revisions of its syllabus keep their state for reading, but a
        // working revision, draft or pending, is neither written, submitted, withdrawn nor decided (CA-PRO-05.3,
        // RN-PLA-16; review of S7 and S8, finding 1). Current and historic revisions keep their state for reading.
        $writable = (int) $record->unitstatus === 1 && (int) $record->subjectstatus === 1;
        $status = $writable || !in_array($record->status, ['draft', 'pending'], true) ? $record->status : self::STATUS_ARCHIVED;
        return new self(
            self::SYLLABUS_REVISION,
            (int) $record->id,
            (int) $record->unitid,
            $record->unittype,
            (int) $record->subjectid,
            0,
            $status
        );
    }

    /**
     * Target for a delivery of academic inputs, with its state.
     *
     * @param int $deliveryid Delivery id.
     * @return self
     * @throws access_denied_exception If the delivery does not exist.
     */
    public static function delivery(int $deliveryid): self {
        global $DB;
        $sql = "SELECT d.id, d.status, s.id AS subjectid, s.unitid, s.status AS subjectstatus, u.unittype,
                       u.status AS unitstatus
                  FROM {local_syllabus_delivery} d
                  JOIN {local_syllabus_subject} s ON s.id = d.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE d.id = :id";
        $record = $DB->get_record_sql($sql, ['id' => $deliveryid]);
        if (!$record) {
            throw new access_denied_exception();
        }
        // An archived unit or subject is read only: a delivery keeps its content but is neither written, submitted,
        // decided, migrated nor linked again, whatever its state (CA-PRO-05.3, RN-PLA-16).
        $writable = (int) $record->unitstatus === 1 && (int) $record->subjectstatus === 1;
        $status = $writable ? $record->status : self::STATUS_ARCHIVED;
        return new self(
            self::DELIVERY,
            (int) $record->id,
            (int) $record->unitid,
            $record->unittype,
            (int) $record->subjectid,
            (int) $record->id,
            $status
        );
    }

    /**
     * The deliveries of a subject as a whole, to list them or start one: a delivery target without entity, in the scope
     * of the subject, so that an inputs collaborator of another subject is denied (CA-INS-02.3).
     *
     * @param int $subjectid Subject.
     * @return self
     * @throws access_denied_exception If the subject does not exist.
     */
    public static function subject_deliveries(int $subjectid): self {
        $subject = self::subject($subjectid);
        return new self(self::DELIVERY, 0, $subject->unitid, $subject->unittype, $subject->subjectid, 0, null);
    }

    /**
     * Revision of a RAP, loaded from the server with its programme and state (HU-PRO-10, 11).
     *
     * A RAI has no owner unit (unitid 0): its revisions are catalogue targets, not of this loader.
     *
     * @param int $revisionid Revision id.
     * @return self
     * @throws access_denied_exception If the revision does not exist or is not of a RAP.
     */
    public static function outcome_revision(int $revisionid): self {
        global $DB;
        $sql = "SELECT r.id, r.status, u.id AS unitid, u.unittype
                  FROM {local_syllabus_outcome_rev} r
                  JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
                  JOIN {local_syllabus_unit} u ON u.id = o.unitid
                 WHERE r.id = :id AND o.kind = :kind";
        $record = $DB->get_record_sql($sql, ['id' => $revisionid, 'kind' => 'rap']);
        if (!$record) {
            throw new access_denied_exception();
        }
        return new self(
            self::OUTCOME_REVISION,
            (int) $record->id,
            (int) $record->unitid,
            $record->unittype,
            0,
            0,
            $record->status
        );
    }

    /**
     * Target of a request to CREA, with its state (draft, sent, admitted, returned, cancelled).
     *
     * The unit is the owner unit of the request (D-001, D-012); the subject is the one of its first item. A request in
     * preparation of an archived unit or subject is read only (CA-PRO-05.3, RN-PLA-16). When the unit is active and only
     * a subject is archived, the state is STATUS_ITEM_ARCHIVED: the owner may still cancel the request or remove the
     * archived item (Codex S16-S19, H4).
     *
     * @param int $requestid Request.
     * @return self
     * @throws access_denied_exception If the request does not exist.
     */
    public static function request(int $requestid): self {
        global $DB;
        $sql = "SELECT i.id AS itemid, r.id, r.status, r.unitid, u.unittype, u.status AS unitstatus, i.subjectid,
                       s.status AS subjectstatus
                  FROM {local_syllabus_request} r
                  JOIN {local_syllabus_unit} u ON u.id = r.unitid
             LEFT JOIN {local_syllabus_request_item} i ON i.requestid = r.id
             LEFT JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                 WHERE r.id = :id
              ORDER BY i.id";
        // Every item of a grouped request counts: one archived subject leaves the preparation read only (HU-SOL-05).
        $limit = \local_syllabus\local\request\request_service::MAX_ITEMS;
        $records = array_values($DB->get_records_sql($sql, ['id' => $requestid], 0, $limit));
        $record = $records ? $records[0] : null;
        if (!$record) {
            throw new access_denied_exception();
        }
        $archived = array_filter($records, fn(\stdClass $row): bool => (int) $row->subjectstatus !== 1);
        $writable = (int) $record->unitstatus === 1 && !$archived;
        $status = $record->status;
        if (!$writable && in_array($record->status, ['draft', 'returned'], true)) {
            $status = (int) $record->unitstatus === 1 ? self::STATUS_ITEM_ARCHIVED : self::STATUS_ARCHIVED;
        }
        return new self(
            self::REQUEST,
            (int) $record->id,
            (int) $record->unitid,
            $record->unittype,
            (int) $record->subjectid,
            0,
            $status
        );
    }

    /**
     * Target of a RAP of a programme that is being registered (entity id 0).
     *
     * @param int $unitid Programme.
     * @return self
     * @throws access_denied_exception If the unit does not exist.
     */
    public static function new_outcome(int $unitid): self {
        $unit = self::unit($unitid);
        return new self(self::OUTCOME_REVISION, 0, $unit->unitid, $unit->unittype, 0, 0, null);
    }
}
