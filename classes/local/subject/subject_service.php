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

namespace local_syllabus\local\subject;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;

/**
 * Identity of a subject: code, owner unit, SUI code, credits, hours and course type (HU-PLA-05, 06, 15).
 *
 * One subject has one code and one owner unit in every plan where it takes part (D-010). Other credits or purposes
 * mean another subject with its own code (D-011): there are no variants. The code is the unit code plus a two-digit
 * sequence, given atomically under the common lock and never reused, not even after archiving or deleting (D-018,
 * CA-PLA-15.4). Level and character belong to the participation in each plan, not to the subject (D-019, Q-33).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class subject_service {
    /** @var string Table. */
    private const TABLE = 'local_syllabus_subject';

    /** @var string Entity type in the history. */
    public const ENTITY = 'subject';

    /** @var int Status of an active subject. */
    public const ACTIVE = 1;

    /** @var int Status of an archived subject. */
    public const ARCHIVED = 0;

    /** @var int Last sequence of a unit: 99 subjects per unit code (D-018). */
    public const LAST_SEQUENCE = 99;

    /** @var int Most credits of one subject (bounded input). */
    public const MAX_CREDITS = 60;

    /** @var int Most hours of one field (bounded input). */
    public const MAX_HOURS = 9999;

    /** @var int Most rows of a list. */
    public const MAX_LIST = 500;

    /** @var string[] Fields that make the dedication of the subject. */
    private const DEDICATION_FIELDS = ['credits', 'hoursdirect', 'hoursindep', 'totalhours'];

    /** @var string Format of the SUI code: three letters and three digits, as «PSM 033» (Q-57, D-069). */
    private const SUI_PATTERN = '/^([A-Z]{3}) ?([0-9]{3})$/';

    /**
     * SUI code as stored: upper case and single spaces; «psm033» becomes «PSM 033» (CA-PLA-05.11).
     *
     * @param string $code Code typed.
     * @return string
     */
    public static function normalize_sui(string $code): string {
        $code = \core_text::strtoupper(trim(preg_replace('/\s+/u', ' ', $code)));
        return preg_match(self::SUI_PATTERN, $code, $parts) ? $parts[1] . ' ' . $parts[2] : $code;
    }

    /**
     * Validates the identity of a subject on the server. Unknown keys are ignored: there is no exception (CA-PLA-06.4).
     *
     * @param \stdClass $unit Owner unit (usescredits).
     * @param array $data name, institutionalcode, coursetypeid, modalityid (optional), credits, hoursdirect,
     *                    hoursindep; totalhours instead of the credits in a continuing programme without credits.
     * @param \stdClass|null $subject Subject being edited, to keep its archived catalogue elements.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(\stdClass $unit, array $data, ?\stdClass $subject = null): array {
        $errors = [];
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = get_string('required');
        } else if (\core_text::strlen($name) > 255) {
            $errors['name'] = get_string('maximumchars', '', 255);
        }
        $sui = self::normalize_sui((string) ($data['institutionalcode'] ?? ''));
        if ($sui === '') {
            // Every subject has a SUI code, also when it is edited (D-056, CA-PLA-05.9, CA-PLA-05.10).
            $errors['institutionalcode'] = get_string('required');
        } else if (\core_text::strlen($sui) > 30) {
            $errors['institutionalcode'] = get_string('maximumchars', '', 30);
        }
        $coursetypeid = (int) ($data['coursetypeid'] ?? 0);
        $keeptype = $subject ? [(int) $subject->coursetypeid] : [];
        if (!$coursetypeid) {
            $errors['coursetypeid'] = get_string('required');
        } else if (!self::usable($coursetypeid, catalog_service::TYPE_COURSETYPE, $keeptype)) {
            // A course type that does not exist, or is archived or unverified, is rejected (CA-PLA-05.2, Q-44).
            $errors['coursetypeid'] = get_string('error:catalogitem', 'local_syllabus');
        }
        $modalityid = (int) ($data['modalityid'] ?? 0);
        $keepmodality = $subject ? [(int) $subject->modalityid] : [];
        if ($modalityid && !self::usable($modalityid, catalog_service::TYPE_MODALITY, $keepmodality)) {
            $errors['modalityid'] = get_string('error:catalogitem', 'local_syllabus');
        }

        if ((int) $unit->usescredits) {
            $credits = $data['credits'] ?? null;
            if ($credits === null || $credits === '' || (int) $credits < 1 || (int) $credits > self::MAX_CREDITS) {
                $errors['credits'] = get_string('error:subjectcredits', 'local_syllabus', self::MAX_CREDITS);
            }
            foreach (['hoursdirect', 'hoursindep'] as $field) {
                if (!self::is_hours($data[$field] ?? null)) {
                    $errors[$field] = get_string('error:subjecthours', 'local_syllabus', self::MAX_HOURS);
                }
            }
        } else if (!self::is_hours($data['totalhours'] ?? null) || (int) $data['totalhours'] < 1) {
            // A continuing programme without credits registers the total hours only (Q-54 b, CA-PLA-01.7).
            $errors['totalhours'] = get_string('error:subjecthours', 'local_syllabus', self::MAX_HOURS);
        }
        return $errors;
    }

    /**
     * Non blocking warnings of a subject: the 48 hours per credit, the SUI format or a repeated SUI code in the unit, and
     * the reference ratio of the programme (D-021, D-044 a, D-069).
     *
     * @param \stdClass $subject Subject record (saved or about to be).
     * @return string[] Messages.
     */
    public static function warnings(\stdClass $subject): array {
        global $DB;
        $warnings = [];
        if ($subject->credits !== null && !dedication::subject_is_consistent($subject)) {
            $warnings[] = dedication::message((int) $subject->credits, (int) $subject->hoursdirect, (int) $subject->hoursindep);
        }
        if (!preg_match(self::SUI_PATTERN, (string) $subject->institutionalcode)) {
            $warnings[] = get_string('subject:suiformat', 'local_syllabus');
        }
        $repeated = $DB->record_exists_select(
            self::TABLE,
            'unitid = :unitid AND institutionalcode = :code AND id <> :id',
            ['unitid' => $subject->unitid, 'code' => $subject->institutionalcode, 'id' => (int) ($subject->id ?? 0)]
        );
        if ($repeated) {
            $warnings[] = get_string('subject:suirepeated', 'local_syllabus');
        }
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $subject->unitid], 'id, ratiodirect, ratioindep');
        $ratiodirect = $unit && $unit->ratiodirect !== null ? (int) $unit->ratiodirect : null;
        $ratioindep = $unit && $unit->ratioindep !== null ? (int) $unit->ratioindep : null;
        if (dedication::departs_from_ratio((int) $subject->hoursdirect, (int) $subject->hoursindep, $ratiodirect, $ratioindep)) {
            $warnings[] = get_string('subject:ratiowarning', 'local_syllabus', (object) [
                'direct' => $ratiodirect,
                'indep' => $ratioindep,
            ]);
        }
        return $warnings;
    }

    /**
     * Creates a subject in its owner unit with the next code of the unit (CA-PLA-05.1, CA-PLA-05.3).
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $unitid Owner unit: programme, department or continuing programme.
     * @param array $data See validate().
     * @return int Id of the subject.
     * @throws access_denied_exception If the user may not create subjects in the unit.
     * @throws validation_exception If the data is rejected or the unit used its 99 codes.
     */
    public static function create(int $userid, int $unitid, array $data): int {
        return code_generator::with_lock(fn(): int => self::create_locked($userid, $unitid, $data, 0));
    }

    /**
     * Creates a subject; the caller already holds the lock of codes (code_generator::with_lock).
     *
     * A subject created to attend a request of a programme keeps the subject it comes from as a reading reference
     * only: nothing of the origin is copied and no ownership link is made (D-011, CA-PLA-10.2).
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $unitid Owner unit.
     * @param array $data See validate().
     * @param int $originsubjectid Subject it comes from, 0 if none.
     * @return int Id of the subject.
     * @throws access_denied_exception If the user may not create subjects in the unit.
     * @throws validation_exception If the data is rejected or the unit used its 99 codes.
     */
    public static function create_locked(int $userid, int $unitid, array $data, int $originsubjectid): int {
        global $DB;
        // Authorised and validated under the lock, right before the code is taken.
        $target = permission_service::require_access_by_id($userid, action::SUBJECT_CREATE, target::UNIT, $unitid);
        $decision = permission_service::require_access($userid, action::SUBJECT_CREATE, $target);
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, lastsubjectseq, usescredits', MUST_EXIST);
        validation_exception::throw_if(self::validate($unit, $data));
        $sequence = (int) $unit->lastsubjectseq + 1;
        if ($sequence > self::LAST_SEQUENCE) {
            // Never a six-digit code: the curriculum manager gives the unit a new code first (D-018, CA-PLA-05.4).
            throw new validation_exception(['name' => get_string('error:subjectcodeexhausted', 'local_syllabus')]);
        }
        $code = $unit->code . sprintf('%02d', $sequence);
        $now = institutional_clock::now();
        $record = self::fields($unit, $data) + [
            'unitid' => $unitid,
            'code' => $code,
            'originsubjectid' => $originsubjectid,
            'status' => self::ACTIVE,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ];

        $transaction = $DB->start_delegated_transaction();
        $DB->set_field('local_syllabus_unit', 'lastsubjectseq', $sequence, ['id' => $unitid]);
        $subjectid = (int) $DB->insert_record(self::TABLE, (object) $record);
        recorder::record(self::ENTITY, $subjectid, $unitid, 'subject_create', $userid, $decision->capacity, [
            'code' => $code,
            'institutionalcode' => $record['institutionalcode'],
        ] + ($originsubjectid ? ['originsubjectid' => $originsubjectid] : []) + $decision->history_details());
        $transaction->allow_commit();
        return $subjectid;
    }

    /**
     * Edits the identity of a subject; its code and owner unit never change (CA-PLA-05.10).
     *
     * Credits and hours of a subject with an approved syllabus do not change: other credits mean another subject
     * (D-011, CA-PLA-05.6). A change of the SUI code creates no curricular version nor syllabus revision and stays in
     * the history with its author.
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $subjectid Subject.
     * @param array $data See validate().
     * @throws access_denied_exception If the user may not manage the subject.
     * @throws validation_exception If the data is rejected.
     */
    public static function update(int $userid, int $subjectid, array $data): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $subjectid, $data): void {
            $decision = self::require_manage($userid, $subjectid);
            $subject = $DB->get_record(self::TABLE, ['id' => $subjectid], '*', MUST_EXIST);
            $unit = $DB->get_record('local_syllabus_unit', ['id' => $subject->unitid], 'id, code, usescredits', MUST_EXIST);
            validation_exception::throw_if(self::validate($unit, $data, $subject));
            $fields = self::fields($unit, $data);
            $changed = [];
            foreach ($fields as $field => $value) {
                if ((string) $subject->$field !== (string) $value) {
                    $changed[$field] = ['old' => $subject->$field, 'new' => $value];
                }
            }
            if (!$changed) {
                return;
            }
            if (array_intersect(array_keys($changed), self::DEDICATION_FIELDS) && self::has_approved_syllabus($subjectid)) {
                throw new validation_exception(['credits' => get_string('error:subjectdedicationlocked', 'local_syllabus')]);
            }
            if (array_intersect(array_keys($changed), self::DEDICATION_FIELDS) && ($plans = self::pending_plans($subjectid))) {
                // The content under decision does not change (RN-APR-10): the decider would no longer see it.
                $message = get_string('error:subjectinpendingplan', 'local_syllabus', implode(', ', $plans));
                throw new validation_exception(['credits' => $message]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) ($fields + [
                'id' => $subjectid,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]));
            recorder::record(self::ENTITY, $subjectid, (int) $subject->unitid, 'subject_update', $userid, $decision->capacity, [
                'changes' => $changed,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Archives a subject with a reason: it is kept with its history and is not offered to new plans (HU-PLA-15).
     *
     * A subject that takes part in a current plan is first removed from that plan (QN-PLA-13); the participations
     * of plans in transition or historic are kept.
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $subjectid Subject.
     * @param string $reason Reason (required).
     * @throws access_denied_exception If the user may not manage the subject.
     * @throws validation_exception If the reason is missing or the subject is in a current plan.
     */
    public static function archive(int $userid, int $subjectid, string $reason): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $subjectid, $reason): void {
            $decision = self::require_manage($userid, $subjectid);
            if (trim($reason) === '') {
                throw new validation_exception(['reason' => get_string('error:reasonrequired', 'local_syllabus')]);
            }
            $sql = "SELECT p.code
                      FROM {local_syllabus_participation} pa
                      JOIN {local_syllabus_plan} p ON p.id = pa.planid
                     WHERE pa.subjectid = :subjectid AND p.classification = :current";
            $plans = $DB->get_fieldset_sql($sql, ['subjectid' => $subjectid, 'current' => 'current']);
            if ($plans) {
                $message = get_string('error:subjectincurrentplan', 'local_syllabus', implode(', ', $plans));
                throw new validation_exception(['reason' => $message]);
            }
            $subject = $DB->get_record(self::TABLE, ['id' => $subjectid], 'id, unitid, code', MUST_EXIST);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $subjectid,
                'status' => self::ARCHIVED,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            recorder::record(self::ENTITY, $subjectid, (int) $subject->unitid, 'subject_archive', $userid, $decision->capacity, [
                'code' => $subject->code,
                'reason' => trim($reason),
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Deletes a subject that has nothing associated (CA-PLA-15.3); otherwise it can only be archived (CA-PLA-15.1).
     *
     * Its code is not reused: the sequence of the unit never goes back (CA-PLA-15.4). The history keeps the event.
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $subjectid Subject.
     * @throws access_denied_exception If the user may not manage the subject.
     * @throws validation_exception If the subject has syllabi, deliveries, requests, participations or assignments.
     */
    public static function delete(int $userid, int $subjectid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $subjectid): void {
            $decision = self::require_manage($userid, $subjectid);
            if (self::has_curricular_history($subjectid)) {
                throw new validation_exception(['subjectid' => get_string('error:subjectdeletehistory', 'local_syllabus')]);
            }
            $subject = $DB->get_record(self::TABLE, ['id' => $subjectid], '*', MUST_EXIST);
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(self::TABLE, ['id' => $subjectid]);
            recorder::record(self::ENTITY, $subjectid, (int) $subject->unitid, 'subject_delete', $userid, $decision->capacity, [
                'code' => $subject->code,
                'institutionalcode' => $subject->institutionalcode,
                'name' => $subject->name,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Whether the subject has anything that prevents deleting it: a syllabus, a delivery, a request item, a
     * participation in a plan or an assignment.
     *
     * @param int $subjectid Subject.
     * @return bool
     */
    public static function has_curricular_history(int $subjectid): bool {
        global $DB;
        foreach (['syllabus', 'delivery', 'request_item', 'participation', 'assignment'] as $table) {
            if ($DB->record_exists('local_syllabus_' . $table, ['subjectid' => $subjectid])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether the subject has a current or historic syllabus revision, that is, an approved one.
     *
     * @param int $subjectid Subject.
     * @return bool
     */
    public static function has_approved_syllabus(int $subjectid): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {local_syllabus_syllabus_rev} r
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                 WHERE y.subjectid = :subjectid AND r.status IN ('current', 'historic')";
        return $DB->record_exists_sql($sql, ['subjectid' => $subjectid]);
    }

    /**
     * Codes of the plans where the subject takes part and whose revision waits for a decision (RN-APR-10).
     *
     * @param int $subjectid Subject.
     * @return string[]
     */
    public static function pending_plans(int $subjectid): array {
        global $DB;
        $sql = "SELECT DISTINCT p.code
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_plan_rev} r ON r.planid = p.id
                 WHERE pa.subjectid = :subjectid AND r.status = :pending
              ORDER BY p.code";
        return $DB->get_fieldset_sql($sql, ['subjectid' => $subjectid, 'pending' => 'pending']);
    }

    /**
     * Requires the dedication rule before something confirms the subject (D-021, CA-PLA-06.3).
     *
     * The approval of a plan (S6) and of a syllabus (S8) call it; nothing lets it be skipped (CA-PLA-06.4).
     *
     * @param \stdClass $subject Subject.
     * @throws validation_exception If credits × 48 differs from the hours.
     */
    public static function require_consistent(\stdClass $subject): void {
        if (!dedication::subject_is_consistent($subject)) {
            throw new validation_exception([
                'credits' => dedication::message((int) $subject->credits, (int) $subject->hoursdirect, (int) $subject->hoursindep),
            ]);
        }
    }

    /**
     * One subject.
     *
     * @param int $subjectid Subject.
     * @return \stdClass
     */
    public static function get(int $subjectid): \stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $subjectid], '*', MUST_EXIST);
    }

    /**
     * Subjects owned by a unit, ordered by code, bounded.
     *
     * @param int $unitid Unit, already authorised.
     * @param bool $archived Whether archived subjects are listed too.
     * @return \stdClass[] Keyed by id.
     */
    public static function unit_subjects(int $unitid, bool $archived = true): array {
        global $DB;
        $conditions = ['unitid' => $unitid];
        if (!$archived) {
            $conditions['status'] = self::ACTIVE;
        }
        return $DB->get_records(self::TABLE, $conditions, 'code', '*', 0, self::MAX_LIST);
    }

    /**
     * Active subjects that a plan of the unit can take: its own and the common ones of active departments (D-012).
     *
     * Archived subjects are never offered (CA-PLA-15.2, HU-PLA-09 E1).
     *
     * @param int $unitid Unit of the plan.
     * @return array<int, string> Labels keyed by id: own subjects first, then common ones.
     */
    public static function offerable(int $unitid): array {
        global $DB;
        $sql = "SELECT s.id, s.code, s.name, s.unitid
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE s.status = :active AND u.status = 1 AND (s.unitid = :unitid OR u.unittype = :department)
              ORDER BY CASE WHEN s.unitid = :own THEN 0 ELSE 1 END, s.code";
        $params = ['active' => self::ACTIVE, 'unitid' => $unitid, 'own' => $unitid, 'department' => unit_service::TYPE_DEPARTMENT];
        $labels = [];
        foreach ($DB->get_records_sql($sql, $params, 0, self::MAX_LIST) as $subject) {
            $common = (int) $subject->unitid !== $unitid ? ' · ' . get_string('subject:common', 'local_syllabus') : '';
            $labels[(int) $subject->id] = $subject->code . ' · ' . $subject->name . $common;
        }
        return $labels;
    }

    /**
     * Plans that take a subject, with their unit, for the owner department (CA-PLA-09.4).
     *
     * @param int $subjectid Subject, already authorised (action::SUBJECT_VIEW).
     * @return \stdClass[] Rows with planid, plancode, planname, classification, unitcode, unitname and adoptedrevid.
     */
    public static function receiving_plans(int $subjectid): array {
        global $DB;
        $sql = "SELECT pa.id, p.id AS planid, p.code AS plancode, p.name AS planname, p.classification,
                       u.code AS unitcode, u.name AS unitname, pa.adoptedrevid
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
                 WHERE pa.subjectid = :subjectid
              ORDER BY u.code, p.code";
        return array_values($DB->get_records_sql($sql, ['subjectid' => $subjectid], 0, self::MAX_LIST));
    }

    /**
     * Requires the management of a subject received by id; a missing one is denied like any other id.
     *
     * @param int $userid User who acts.
     * @param int $subjectid Subject.
     * @return decision
     * @throws access_denied_exception If the subject is missing or the user may not manage it.
     */
    private static function require_manage(int $userid, int $subjectid): decision {
        $target = permission_service::require_access_by_id($userid, action::SUBJECT_MANAGE, target::SUBJECT, $subjectid);
        return permission_service::require_access($userid, action::SUBJECT_MANAGE, $target);
    }

    /**
     * Fields of the identity taken from validated data.
     *
     * @param \stdClass $unit Owner unit.
     * @param array $data Validated data.
     * @return array<string, mixed>
     */
    private static function fields(\stdClass $unit, array $data): array {
        $credits = (int) $unit->usescredits;
        return [
            'name' => trim((string) $data['name']),
            'institutionalcode' => self::normalize_sui((string) $data['institutionalcode']),
            'coursetypeid' => (int) $data['coursetypeid'],
            'modalityid' => (int) ($data['modalityid'] ?? 0),
            'credits' => $credits ? (int) $data['credits'] : null,
            'hoursdirect' => $credits ? (int) $data['hoursdirect'] : 0,
            'hoursindep' => $credits ? (int) $data['hoursindep'] : 0,
            'totalhours' => $credits ? null : (int) $data['totalhours'],
        ];
    }

    /**
     * Whether a value is a whole number of hours within bounds.
     *
     * @param mixed $value Value received.
     * @return bool
     */
    private static function is_hours($value): bool {
        if ($value === null || $value === '' || !is_numeric($value) || (string) (int) $value !== trim((string) $value)) {
            return false;
        }
        return (int) $value >= 0 && (int) $value <= self::MAX_HOURS;
    }

    /**
     * Whether a catalogue element can be used: selectable, or already referenced by the record (CA-PRO-04.2).
     *
     * @param int $itemid Element.
     * @param string $type Catalogue type.
     * @param int[] $keep Elements already referenced.
     * @return bool
     */
    private static function usable(int $itemid, string $type, array $keep): bool {
        global $DB;
        if (in_array($itemid, $keep, true)) {
            return $DB->record_exists('local_syllabus_catalog_item', ['id' => $itemid, 'catalogtype' => $type]);
        }
        return catalog_service::is_selectable($itemid, $type);
    }
}
