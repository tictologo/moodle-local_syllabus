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
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;

/**
 * Request of a programme to a department for a new subject (HU-PLA-10, D-011, Q-39).
 *
 * Other credits, hours or purposes mean another subject (D-011): the programme never edits the common subject of the
 * department, it asks for a new one. The academic lead of the programme sends the request with a reason, the desired
 * credits, hours and purposes and, optionally, the subject it comes from; the academic lead of the department attends
 * it by creating the new subject in the department, with the link «comes from» as a reading reference only, or rejects
 * it with a reason (CA-PLA-10.1 to 10.5). States: sent, attended and rejected; a request is sent when it is created.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class subject_request_service {
    /** @var string Table of requests. */
    public const TABLE = 'local_syllabus_subject_request';

    /** @var string Entity type in the history and in the permission target. */
    public const ENTITY = 'subject_request';

    /** @var string State: sent to the department, waiting for it. */
    public const SENT = 'sent';

    /** @var string State: attended with a new subject. */
    public const ATTENDED = 'attended';

    /** @var string State: rejected with a reason. */
    public const REJECTED = 'rejected';

    /** @var int Most characters of the reason, the purposes and the response. */
    public const MAX_TEXT = 4000;

    /** @var int Most requests listed for a unit. */
    public const MAX_LIST = 200;

    /**
     * Validates a request before it is sent.
     *
     * @param \stdClass $unit Requesting programme, with id.
     * @param array $data depunitid, reason, credits, hoursdirect, hoursindep, purposes and originsubjectid.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(\stdClass $unit, array $data): array {
        global $DB;
        $errors = [];
        $depunitid = (int) ($data['depunitid'] ?? 0);
        $department = $depunitid ? $DB->get_record('local_syllabus_unit', ['id' => $depunitid], 'id, unittype, status') : null;
        if (!$department || $department->unittype !== unit_service::TYPE_DEPARTMENT || (int) $department->status !== 1) {
            // Only an active department attends requests (D-001, D-012).
            $errors['depunitid'] = get_string('error:subjectrequestdepartment', 'local_syllabus');
        }
        $reason = trim((string) ($data['reason'] ?? ''));
        if ($reason === '') {
            $errors['reason'] = get_string('required');
        } else if (\core_text::strlen($reason) > self::MAX_TEXT) {
            $errors['reason'] = get_string('maximumchars', '', self::MAX_TEXT);
        }
        if (\core_text::strlen(trim((string) ($data['purposes'] ?? ''))) > self::MAX_TEXT) {
            $errors['purposes'] = get_string('maximumchars', '', self::MAX_TEXT);
        }
        $credits = $data['credits'] ?? null;
        if ($credits !== null && $credits !== '' && ((int) $credits < 1 || (int) $credits > subject_service::MAX_CREDITS)) {
            $errors['credits'] = get_string('error:subjectcredits', 'local_syllabus', subject_service::MAX_CREDITS);
        }
        foreach (['hoursdirect', 'hoursindep'] as $field) {
            $hours = $data[$field] ?? null;
            if ($hours !== null && $hours !== '' && ((int) $hours < 0 || (int) $hours > subject_service::MAX_HOURS)) {
                $errors[$field] = get_string('error:subjecthours', 'local_syllabus', subject_service::MAX_HOURS);
            }
        }
        $originid = (int) ($data['originsubjectid'] ?? 0);
        if ($originid && !self::is_origin($originid)) {
            // The origin is a common subject of a department; one of another department is a reading reference (E2).
            $errors['originsubjectid'] = get_string('error:subjectrequestorigin', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Sends a request of the programme to a department (CA-PLA-10.1). The subject it comes from does not change.
     *
     * @param int $userid Academic lead of the programme.
     * @param int $unitid Requesting programme.
     * @param array $data See validate().
     * @return int Id of the request.
     * @throws access_denied_exception If the user may not request for the programme.
     * @throws validation_exception If the data is rejected.
     */
    public static function create(int $userid, int $unitid, array $data): int {
        global $DB;
        // The actor, the programme, the department and the origin are read and checked under the lock, at the instant of
        // the writing: an archiving or a change of authority while waiting for it is not missed (Codex S16-S19, H5).
        [$id, $unit, $depunitid] = code_generator::with_lock(function () use ($DB, $userid, $unitid, $data): array {
            $unittarget = target::unit($unitid);
            $target = new target(self::ENTITY, 0, $unittarget->unitid, $unittarget->unittype, 0, 0, $unittarget->status);
            $decision = permission_service::require_access($userid, action::SUBJECTREQUEST_CREATE, $target);
            $unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
            validation_exception::throw_if(self::validate($unit, $data));
            return [self::create_locked($userid, $unit, $data, $decision), $unit, (int) $data['depunitid']];
        });
        // The notice goes once the request is committed and the lock released.
        self::notify($depunitid, $id, dispatcher::PROVIDER_SUBMITTED, 'notify:subjectrequest:sent', $unit->code);
        return $id;
    }

    /**
     * Stores a validated request, under the lock: a second sent request of the programme to the same department for the
     * same origin is a double submission and is refused.
     *
     * @param int $userid Academic lead of the programme.
     * @param \stdClass $unit Requesting programme.
     * @param array $data See validate().
     * @param decision $decision Decision that allowed it.
     * @return int Id of the request.
     * @throws validation_exception If the same request is already sent.
     */
    private static function create_locked(int $userid, \stdClass $unit, array $data, decision $decision): int {
        global $DB;
        $unitid = (int) $unit->id;
        $same = [
            'requnitid' => $unitid,
            'depunitid' => (int) $data['depunitid'],
            'originsubjectid' => (int) ($data['originsubjectid'] ?? 0),
            'status' => self::SENT,
        ];
        if ($DB->record_exists(self::TABLE, $same)) {
            throw new validation_exception(['depunitid' => get_string('error:subjectrequestduplicate', 'local_syllabus')]);
        }
        $now = institutional_clock::now();
        $int = fn(string $field): ?int => isset($data[$field]) && $data[$field] !== '' ? (int) $data[$field] : null;
        $record = (object) [
            'requnitid' => $unitid,
            'depunitid' => (int) $data['depunitid'],
            'reason' => trim((string) $data['reason']),
            'credits' => $int('credits'),
            'hoursdirect' => $int('hoursdirect'),
            'hoursindep' => $int('hoursindep'),
            'purposes' => trim((string) ($data['purposes'] ?? '')),
            'originsubjectid' => (int) ($data['originsubjectid'] ?? 0),
            'status' => self::SENT,
            'resultsubjectid' => 0,
            'response' => null,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ];
        $transaction = $DB->start_delegated_transaction();
        $id = (int) $DB->insert_record(self::TABLE, $record);
        recorder::record(self::ENTITY, $id, $unitid, 'subjectrequest_send', $userid, $decision->capacity, [
            'depunitid' => $record->depunitid,
            'originsubjectid' => $record->originsubjectid,
            'credits' => $record->credits,
        ] + $decision->history_details());
        $transaction->allow_commit();
        return $id;
    }

    /**
     * Attends a request by creating the new subject in the department, with a new code of the department and the link
     * «comes from» when the request names a subject (CA-PLA-10.2, 10.3). Nothing of the origin is copied: neither its
     * participations nor its contributions; its syllabus can be duplicated afterwards (HU-CAR-14).
     *
     * @param int $userid Academic lead of the department.
     * @param int $requestid Request.
     * @param array $subject Identity of the new subject, as subject_service::validate().
     * @return int Id of the new subject.
     * @throws access_denied_exception If the request is missing or the user may not attend it (CA-PLA-10.4).
     * @throws validation_exception If the subject is rejected.
     */
    public static function attend(int $userid, int $requestid, array $subject): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $requestid, $subject): int {
            [$request, $decision] = self::require_attend($userid, $requestid);
            $transaction = $DB->start_delegated_transaction();
            $origin = (int) $request->originsubjectid;
            $subjectid = subject_service::create_locked($userid, (int) $request->depunitid, $subject, $origin);
            $DB->update_record(self::TABLE, (object) [
                'id' => $requestid,
                'status' => self::ATTENDED,
                'resultsubjectid' => $subjectid,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(
                self::ENTITY,
                $requestid,
                (int) $request->depunitid,
                'subjectrequest_attend',
                $userid,
                $decision->capacity,
                ['resultsubjectid' => $subjectid] + $decision->history_details()
            );
            $transaction->allow_commit();
            $code = (string) $DB->get_field('local_syllabus_subject', 'code', ['id' => $subjectid]);
            $key = 'notify:subjectrequest:attended';
            self::notify((int) $request->requnitid, $requestid, dispatcher::PROVIDER_RESULT, $key, $code);
            return $subjectid;
        });
    }

    /**
     * Rejects a request with a reason (CA-PLA-10.5).
     *
     * @param int $userid Academic lead of the department.
     * @param int $requestid Request.
     * @param string $response Reason of the rejection (required).
     * @throws access_denied_exception If the request is missing or the user may not attend it.
     * @throws validation_exception If the reason is missing.
     */
    public static function reject(int $userid, int $requestid, string $response): void {
        global $DB;
        $response = trim($response);
        if ($response === '') {
            throw new validation_exception(['response' => get_string('error:subjectrequestreason', 'local_syllabus')]);
        }
        if (\core_text::strlen($response) > self::MAX_TEXT) {
            throw new validation_exception(['response' => get_string('maximumchars', '', self::MAX_TEXT)]);
        }
        code_generator::with_lock(function () use ($DB, $userid, $requestid, $response): void {
            [$request, $decision] = self::require_attend($userid, $requestid);
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $requestid,
                'status' => self::REJECTED,
                'response' => $response,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(
                self::ENTITY,
                $requestid,
                (int) $request->depunitid,
                'subjectrequest_reject',
                $userid,
                $decision->capacity,
                ['response' => $response] + $decision->history_details()
            );
            $transaction->allow_commit();
            $key = 'notify:subjectrequest:rejected';
            self::notify((int) $request->requnitid, $requestid, dispatcher::PROVIDER_RESULT, $key, '');
        });
    }

    /**
     * Requests that a unit sent or received, newest first.
     *
     * @param int $unitid Unit, already authorised.
     * @return \stdClass[] Keyed by id, with the codes of both units, of the origin and of the resulting subject.
     */
    public static function for_unit(int $unitid): array {
        global $DB;
        $sql = "SELECT r.*, ru.code AS requnitcode, ru.name AS requnitname, du.code AS depunitcode, du.name AS depunitname,
                       os.code AS origincode, os.name AS originname, rs.code AS resultcode, rs.name AS resultname
                  FROM {" . self::TABLE . "} r
                  JOIN {local_syllabus_unit} ru ON ru.id = r.requnitid
                  JOIN {local_syllabus_unit} du ON du.id = r.depunitid
             LEFT JOIN {local_syllabus_subject} os ON os.id = r.originsubjectid
             LEFT JOIN {local_syllabus_subject} rs ON rs.id = r.resultsubjectid
                 WHERE r.requnitid = :a OR r.depunitid = :b
              ORDER BY r.timecreated DESC, r.id DESC";
        return $DB->get_records_sql($sql, ['a' => $unitid, 'b' => $unitid], 0, self::MAX_LIST);
    }

    /**
     * Target of a request on the side of the department, with its state; for the permission service.
     *
     * A request of an archived department takes the state of the unit, so that nobody attends nor rejects it there: the
     * unit only reads (D-078, CA-PRO-05.3).
     *
     * @param \stdClass $request Request.
     * @return target
     */
    public static function target(\stdClass $request): target {
        $unit = target::unit((int) $request->depunitid);
        $status = $unit->status === target::STATUS_ACTIVE ? (string) $request->status : $unit->status;
        return new target(self::ENTITY, (int) $request->id, $unit->unitid, $unit->unittype, 0, 0, $status);
    }

    /**
     * Common subjects that a request may name as origin: active subjects owned by an active department.
     *
     * @return array<int, string> Labels keyed by subject id.
     */
    public static function origins(): array {
        global $DB;
        $sql = "SELECT s.id, s.code, s.name, u.code AS unitcode
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE u.unittype = :type AND u.status = 1 AND s.status = :active
              ORDER BY s.code";
        $params = ['type' => unit_service::TYPE_DEPARTMENT, 'active' => subject_service::ACTIVE];
        $rows = $DB->get_records_sql($sql, $params, 0, subject_service::MAX_LIST);
        $options = [];
        foreach ($rows as $row) {
            $options[(int) $row->id] = $row->code . ' · ' . $row->name . ' (' . $row->unitcode . ')';
        }
        return $options;
    }

    /**
     * Whether a subject may be named as origin: active and owned by an active department.
     *
     * @param int $subjectid Subject.
     * @return bool
     */
    public static function is_origin(int $subjectid): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE s.id = :id AND u.unittype = :type AND u.status = 1 AND s.status = :active";
        $params = ['id' => $subjectid, 'type' => unit_service::TYPE_DEPARTMENT, 'active' => subject_service::ACTIVE];
        return $DB->record_exists_sql($sql, $params);
    }

    /**
     * Active departments, the units that attend requests.
     *
     * @return array<int, string> Labels keyed by unit id.
     */
    public static function departments(): array {
        global $DB;
        $conditions = ['unittype' => unit_service::TYPE_DEPARTMENT, 'status' => 1];
        $rows = $DB->get_records('local_syllabus_unit', $conditions, 'code', 'id, code, name');
        return array_map(fn($row) => $row->code . ' · ' . $row->name, $rows);
    }

    /**
     * Loads a request and requires its attention by the department: a missing one and one out of reach get the same
     * answer (CA-GEN-02.4); a request already attended or rejected is closed (state).
     *
     * @param int $userid User who acts.
     * @param int $requestid Request.
     * @return array{0: \stdClass, 1: decision}
     * @throws access_denied_exception If it is missing, out of reach or closed.
     */
    private static function require_attend(int $userid, int $requestid): array {
        global $DB;
        $request = $DB->get_record(self::TABLE, ['id' => $requestid]);
        if (!$request) {
            permission_service::deny_not_found($userid, action::SUBJECTREQUEST_ATTEND, self::ENTITY, $requestid);
        }
        $target = self::target($request);
        $check = permission_service::check($userid, action::SUBJECTREQUEST_ATTEND, $target);
        if (!$check->allowed && in_array($check->reason, decision::OUT_OF_SCOPE, true)) {
            permission_service::deny_not_found($userid, action::SUBJECTREQUEST_ATTEND, self::ENTITY, $requestid);
        }
        return [$request, permission_service::require_access($userid, action::SUBJECTREQUEST_ATTEND, $target)];
    }

    /**
     * Notifies the academic authorities of a unit: N1 to the department, N2 back to the programme.
     *
     * @param int $unitid Unit notified.
     * @param int $requestid Request.
     * @param string $provider Provider.
     * @param string $key Prefix of the strings :subject and :body.
     * @param string $code Code of the requesting programme or of the new subject.
     */
    private static function notify(int $unitid, int $requestid, string $provider, string $key, string $code): void {
        $url = new \core\url('/local/syllabus/subject_requests.php', ['unitid' => $unitid]);
        $a = (object) ['code' => $code, 'id' => $requestid];
        foreach (assignment_service::current_authorities($unitid) as $recipient) {
            dispatcher::send($provider, (int) $recipient, $key . ':subject', $key . ':body', $a, $url);
        }
    }
}
