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

namespace local_syllabus\local\request;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Decisions of CREA reception on a request sent: admit, return and close (HU-SOL-09, HU-SOL-10).
 *
 * Every decision runs under the common lock, with the effective permission evaluated inside it and the version of the
 * request that the page showed (CA-SOL-09.7). The admission records the six verifications and, when the request
 * justifies not bringing new inputs, the explicit confirmation of that justification (RN-SOL-03, CA-SOL-09.4). It fixes
 * the time of complete reception as the time of the submission admitted, never the time of the admission, so the
 * internal delay of the review never changes the order (RN-SOL-26, CA-SOL-10.1); a request returned and sent again
 * takes the time of the new submission (RN-SOL-27). Syllabus keeps no queue position, priority nor project (D-031,
 * D-048): the admission emits request_admitted and the public API serves the item to Virtualización.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class reception {
    /** @var string[] Verifications of the admission (HU-SOL-09, step 2). */
    public const CHECKS = ['sufficiency', 'scope', 'viability', 'specialconditions', 'capacity', 'materials'];

    /**
     * Admits a request sent (CA-SOL-09.1).
     *
     * @param int $userid CREA reception.
     * @param int $requestid Request.
     * @param int $seen Version of the request the page was built on.
     * @param string[] $checks Verifications made; all of CHECKS are required.
     * @param bool $confirmnonew Explicit confirmation of the justification without new inputs, when the request has it.
     * @param string $note Optional observation.
     * @throws access_denied_exception If the user is not CREA reception or the request is not sent.
     * @throws validation_exception If a verification or the confirmation is missing, the request changed meanwhile or the
     *     version of its package is altered or missing.
     */
    public static function admit(
        int $userid,
        int $requestid,
        int $seen,
        array $checks,
        bool $confirmnonew,
        string $note = ''
    ): void {
        global $DB;
        [$request, $items, $timereceived, $versions] = code_generator::with_lock(
            function () use ($DB, $userid, $requestid, $seen, $checks, $confirmnonew, $note): array {
                [$request, , $target, $decision] = self::require_decide($userid, $requestid, $seen, request_service::SENT);
                if (self::archived($request)) {
                    // An archived unit or subject only reads (D-078): its request is returned, never admitted (D-096 a).
                    permission_service::record_state_refusal($userid, action::REQUEST_DECIDE, $target);
                    throw new validation_exception(['status' => get_string('sol:error:archivedadmit', 'local_syllabus')]);
                }
                $missing = array_diff(self::CHECKS, $checks);
                if ($missing) {
                    throw new validation_exception(['checks' => get_string('sol:error:checks', 'local_syllabus')]);
                }
                $items = request_service::items($requestid);
                $nonew = (bool) array_filter($items, fn(\stdClass $item): bool => (int) $item->nonewinputs === 1);
                if ($nonew && !$confirmnonew) {
                    throw new validation_exception(['confirmnonew' => get_string('sol:error:confirmnonew', 'local_syllabus')]);
                }
                $note = self::text($note, false, 'note');
                // Admitting needs the version of the package that was sent, intact, of every item: an altered or missing
                // version is refused and the refusal stays in the history, outside the transaction (Codex S11-S12 H5).
                $packages = [];
                foreach ($items as $item) {
                    $versions = package_builder::versions((int) $item->id);
                    $package = reset($versions);
                    $read = $package ? package_builder::read((int) $package->id) : null;
                    if (!$read || !$read['intact']) {
                        package_builder::record_altered($userid, $item, $read, 'admit');
                        throw new validation_exception(['package' => get_string(
                            $read ? 'sol:error:packagealtered' : 'sol:error:packagemissing',
                            'local_syllabus'
                        )]);
                    }
                    $packages[(int) $item->id] = $package;
                }
                $now = institutional_clock::now();
                // The complete reception is the submission admitted (RN-SOL-26): the review delay never moves it.
                $timereceived = (int) $request->timesent;
                $transaction = $DB->start_delegated_transaction();
                $DB->update_record(request_service::TABLE, (object) [
                    'id' => $request->id,
                    'status' => request_service::ADMITTED,
                    'timereceived' => $timereceived,
                    'lockversion' => (int) $request->lockversion + 1,
                    'timemodified' => $now,
                    'usermodified' => $userid,
                ]);
                // The technical cursor of the reconciliation: a number that only grows, taken under the common lock and
                // committed in this transaction, so an admission never lands behind one already served (D-091 b). Each item
                // of a grouped request takes its own number, in the order of the items (HU-SOL-05).
                $admissionseq = (int) $DB->get_field_sql('SELECT MAX(admissionseq) FROM {' . request_service::ITEMS . '}');
                $sequences = [];
                foreach ($items as $item) {
                    $sequences[(int) $item->id] = ++$admissionseq;
                    $DB->update_record(request_service::ITEMS, (object) [
                        'id' => $item->id,
                        'admissibility' => 'admitted',
                        'admissionseq' => $admissionseq,
                        'admissreason' => null,
                        'timemodified' => $now,
                        'usermodified' => $userid,
                    ]);
                }
                $first = reset($packages);
                $details = [
                    'code' => request_service::codes($items),
                    'from' => request_service::SENT,
                    'to' => request_service::ADMITTED,
                    'checks' => array_values(self::CHECKS),
                    'nonewconfirmed' => $nonew,
                    'timereceived' => $timereceived,
                    'admissionseq' => count($sequences) === 1 ? reset($sequences) : array_values($sequences),
                    'package' => (int) $first->version,
                    'note' => $note === '' ? null : $note,
                ];
                if ((int) $request->grouped) {
                    $details['packages'] = array_map(fn(\stdClass $p): int => (int) $p->version, $packages);
                }
                $entity = request_service::ENTITY;
                recorder::record(
                    $entity,
                    $requestid,
                    $target->unitid,
                    'request_admit',
                    $userid,
                    $decision->capacity,
                    $details + $decision->history_details(),
                    null,
                    (string) $first->contenthash
                );
                $transaction->allow_commit();
                return [request_service::get($requestid), request_service::items($requestid), $timereceived,
                    array_map(fn(\stdClass $p): int => (int) $p->version, $packages)];
            }
        );
        // One admission per item: each is a project of Virtualización (contrato §05).
        foreach ($items as $item) {
            \local_syllabus\event\request_admitted::create_from_item($request, $item, $userid, [
                'timereceived' => $timereceived,
                'packageversion' => $versions[(int) $item->id],
            ])->trigger();
        }
        self::notify_lead($request, $items, 'sol:notify:admitted:subject', 'sol:notify:admitted:body', '');
    }

    /**
     * Returns a request sent with a reason (CA-SOL-09.2, 09.3).
     *
     * The complete reception stays empty: an incomplete request reserves no turn (RN-SOL-16, RN-SOL-27).
     *
     * @param int $userid CREA reception.
     * @param int $requestid Request.
     * @param int $seen Version of the request the page was built on.
     * @param string $reason Reason, required.
     * @throws access_denied_exception If the user is not CREA reception or the request is not sent.
     * @throws validation_exception If the reason is empty or the request changed meanwhile.
     */
    public static function return(int $userid, int $requestid, int $seen, string $reason): void {
        global $DB;
        [$request, $items, $reason] = code_generator::with_lock(
            function () use ($DB, $userid, $requestid, $seen, $reason): array {
                [$request, , $target, $decision] = self::require_decide($userid, $requestid, $seen, request_service::SENT);
                $reason = self::text($reason, true);
                $now = institutional_clock::now();
                $items = request_service::items($requestid);
                $transaction = $DB->start_delegated_transaction();
                $DB->update_record(request_service::TABLE, (object) [
                    'id' => $request->id,
                    'status' => request_service::RETURNED,
                    'lockversion' => (int) $request->lockversion + 1,
                    'timemodified' => $now,
                    'usermodified' => $userid,
                ]);
                foreach ($items as $item) {
                    $DB->update_record(request_service::ITEMS, (object) [
                        'id' => $item->id,
                        'admissibility' => 'returned',
                        'admissreason' => $reason,
                        'timemodified' => $now,
                        'usermodified' => $userid,
                    ]);
                }
                $entity = request_service::ENTITY;
                recorder::record($entity, $requestid, $target->unitid, 'request_return', $userid, $decision->capacity, [
                    'code' => request_service::codes($items),
                    'from' => request_service::SENT,
                    'to' => request_service::RETURNED,
                    'reason' => $reason,
                ] + $decision->history_details());
                $transaction->allow_commit();
                return [request_service::get($requestid), request_service::items($requestid), $reason];
            }
        );
        foreach ($items as $item) {
            \local_syllabus\event\request_returned::create_from_item($request, $item, $userid)->trigger();
        }
        self::notify_lead($request, $items, 'sol:notify:returned:subject', 'sol:notify:returned:body', $reason);
    }

    /**
     * Closes an admitted request with a reason (D-069, CA-SOL-09.9): it becomes cancelled, keeps its history and a new
     * request of the same subject and version may be opened, with the next consecutive code (D-062 e).
     *
     * @param int $userid CREA reception.
     * @param int $requestid Request.
     * @param int $seen Version of the request the page was built on.
     * @param string $reason Reason, required.
     * @throws access_denied_exception If the user is not CREA reception or the request is not admitted.
     * @throws validation_exception If the reason is empty or the request changed meanwhile.
     */
    public static function close(int $userid, int $requestid, int $seen, string $reason): void {
        global $DB;
        [$request, $items] = code_generator::with_lock(function () use ($DB, $userid, $requestid, $seen, $reason): array {
            [$request, , $target, $decision] = self::require_decide($userid, $requestid, $seen, request_service::ADMITTED);
            $reason = self::text($reason, true);
            $items = request_service::items($requestid);
            $transaction = $DB->start_delegated_transaction();
            request_service::touch($request, $userid, ['status' => request_service::CANCELLED]);
            // Every item stops being admissible: Virtualización checks it before creating a project (CA-SOL-10.6).
            foreach ($items as $item) {
                $DB->update_record(request_service::ITEMS, (object) ['id' => $item->id, 'admissibility' => 'closed',
                    'timemodified' => institutional_clock::now(), 'usermodified' => $userid]);
            }
            $entity = request_service::ENTITY;
            recorder::record($entity, $requestid, $target->unitid, 'request_close', $userid, $decision->capacity, [
                'code' => request_service::codes($items),
                'from' => request_service::ADMITTED,
                'to' => request_service::CANCELLED,
                'reason' => $reason,
            ] + $decision->history_details());
            $transaction->allow_commit();
            return [request_service::get($requestid), request_service::items($requestid)];
        });
        foreach ($items as $item) {
            \local_syllabus\event\request_cancelled::create_from_item($request, $item, $userid, [
                'from' => request_service::ADMITTED,
            ])->trigger();
        }
    }

    /**
     * Requires the decision of CREA reception on a request in the expected state, with the version seen.
     *
     * The policy admits sent and admitted requests for REQUEST_DECIDE; each operation then requires its own state, so an
     * admission of an admitted request or a return of a draft is refused (CA-SOL-09.6, CA-SOL-11.2).
     *
     * @param int $userid User.
     * @param int $requestid Request.
     * @param int $seen Version seen.
     * @param string $state State that the operation requires.
     * @return array{0: \stdClass, 1: \stdClass, 2: target, 3: \local_syllabus\local\access\decision}
     * @throws access_denied_exception If the user may not decide.
     * @throws validation_exception If the request is in another state or changed meanwhile.
     */
    private static function require_decide(int $userid, int $requestid, int $seen, string $state): array {
        $target = permission_service::require_access_by_id($userid, action::REQUEST_DECIDE, target::REQUEST, $requestid);
        $decision = permission_service::check($userid, action::REQUEST_DECIDE, $target);
        $request = request_service::get($requestid);
        // The state first: the second of two decisions gets the error of state and its refusal is recorded (CA-SOL-09.7).
        if ($request->status !== $state) {
            permission_service::record_state_refusal($userid, action::REQUEST_DECIDE, $target);
            throw new validation_exception(['status' => get_string('sol:error:state', 'local_syllabus')]);
        }
        if ((int) $request->lockversion !== $seen) {
            throw new validation_exception(['lockversion' => get_string('sol:error:changed', 'local_syllabus')]);
        }
        return [$request, request_service::item($requestid), $target, $decision];
    }

    /**
     * Whether the owner unit or a subject of the request is archived (Codex S11-S12, question 4; D-096 a).
     *
     * @param \stdClass $request Request.
     * @return bool
     */
    public static function archived(\stdClass $request): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {local_syllabus_unit} u
                 WHERE u.id = :unitid AND u.status <> :unitactive
                 UNION ALL
                SELECT 1
                  FROM {" . request_service::ITEMS . "} i
                  JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                 WHERE i.requestid = :requestid AND s.status <> :subjectactive";
        return $DB->record_exists_sql($sql, ['unitid' => $request->unitid, 'requestid' => $request->id,
            'unitactive' => \local_syllabus\local\unit\unit_service::ACTIVE,
            'subjectactive' => \local_syllabus\local\subject\subject_service::ACTIVE]);
    }

    /**
     * Cleans a reason or note.
     *
     * @param string $text Text.
     * @param bool $required Whether it may not be empty.
     * @param string $field Field of the form that gets the error.
     * @return string
     * @throws validation_exception If it is empty and required, or too long.
     */
    private static function text(string $text, bool $required, string $field = 'reason'): string {
        $text = trim($text);
        if ($required && $text === '') {
            throw new validation_exception([$field => get_string('sol:error:reason', 'local_syllabus')]);
        }
        if (\core_text::strlen($text) > request_service::MAX_TEXT) {
            throw new validation_exception([$field => get_string('maximumchars', '', request_service::MAX_TEXT)]);
        }
        return $text;
    }

    /**
     * Notifies the academic lead of the unit (or the current substitute) of the decision; a failure never undoes it.
     *
     * @param \stdClass $request Request.
     * @param \stdClass[] $items Its items.
     * @param string $subject String of the subject.
     * @param string $body String of the body.
     * @param string $reason Reason of a return.
     */
    private static function notify_lead(\stdClass $request, array $items, string $subject, string $body, string $reason): void {
        $a = (object) ['code' => request_service::codes($items), 'reason' => submission::reason_text($reason)];
        $url = new \core\url('/local/syllabus/request.php', ['id' => $request->id]);
        foreach (assignment_service::current_authorities((int) $request->unitid) as $leadid) {
            try {
                dispatcher::send(dispatcher::PROVIDER_RESULT, $leadid, $subject, $body, $a, $url);
            } catch (\Throwable $e) {
                debugging('Syllabus reception notice not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }
}
