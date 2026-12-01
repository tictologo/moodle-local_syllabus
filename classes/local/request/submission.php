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
 * Submission of a request to CREA and the manual exception to its checklist (HU-SOL-06, 07, 08).
 *
 * The submission checks again, on the server and under the lock, the effective permission and the whole checklist
 * (RN-SOL-11): a criterion that stopped being met since the page was loaded refuses it and lists the criteria
 * (CA-SOL-06.2). It refuses an active request of the same subject with the same type that shares a context of use
 * (RN-SOL-13, CA-SOL-06.5). When it proceeds it fixes the revision, the contexts, the fields and the inputs, stores the
 * package (HU-SOL-08), records the history and, after the commit, emits the events and notifies CREA reception (N7).
 *
 * The exception is granted only by the technical administrator with the capability local/syllabus:grantexception, with a
 * reason; it covers the criteria not met at that moment and gives no academic authority (D-029, CA-SOL-07.7): the academic
 * lead still sends.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class submission {
    /** @var string Capability of CREA reception, recipient of N7 (HU-SOL-06). */
    public const CAP_RECEIVE = 'local/syllabus:receive';

    /** @var int Most recipients of one notice. */
    public const MAX_RECIPIENTS = 200;

    /**
     * Sends a request to CREA (HU-SOL-06).
     *
     * @param int $userid Academic lead or current substitute.
     * @param int $requestid Request.
     * @param int $seen Version of the request the page was built on.
     * @param bool $confirmed Whether the user confirmed the submission explicitly (CA-SOL-06.7).
     * @return \stdClass The package stored: id, version, contenthash.
     * @throws access_denied_exception If the user may not send the request.
     * @throws validation_exception If it is not confirmed, changed meanwhile, the checklist fails or it is a duplicate.
     */
    public static function send(int $userid, int $requestid, int $seen, bool $confirmed): \stdClass {
        global $DB;
        [$packages, $request, $items, $exception] = code_generator::with_lock(
            function () use ($DB, $userid, $requestid, $seen, $confirmed): array {
                $target = permission_service::require_access_by_id($userid, action::REQUEST_SEND, target::REQUEST, $requestid);
                $decision = permission_service::require_access($userid, action::REQUEST_SEND, $target);
                if (!$confirmed) {
                    throw new validation_exception(['confirm' => get_string('sol:error:confirm', 'local_syllabus')]);
                }
                $request = request_service::get($requestid);
                if ((int) $request->lockversion !== $seen) {
                    throw new validation_exception(['lockversion' => get_string('sol:error:changed', 'local_syllabus')]);
                }
                $items = request_service::items($requestid);
                // The deliveries the checklist took are the ones the package fixes: resolved once, under the lock
                // (Codex S11-S12 H8).
                $lists = [];
                $taken = [];
                foreach ($items as $item) {
                    [$lists[(int) $item->id], $taken[(int) $item->id]] = checklist::evaluate_with_deliveries(
                        $requestid,
                        (int) $item->id
                    );
                }
                $first = reset($items);
                $criteria = $lists[(int) $first->id];
                $unmet = checklist::unmet($criteria);
                $exception = false;
                if ((int) $request->grouped) {
                    // Each subject with its own list: the refusal names the subject and the criterion (CA-SOL-05.3). The
                    // manual exception is for individual requests only (D-095 c).
                    $lines = [];
                    foreach ($items as $item) {
                        $missing = checklist::unmet($lists[(int) $item->id]);
                        if ($missing) {
                            $labels = array_map(fn(string $key): string => $lists[(int) $item->id][$key]->label, $missing);
                            $lines[] = $item->code . ': ' . implode('; ', $labels);
                        }
                    }
                    if ($lines) {
                        throw new validation_exception(['checklist' => get_string(
                            'sol:error:checklist',
                            'local_syllabus',
                            implode(' | ', $lines)
                        )]);
                    }
                    $unmet = [];
                } else {
                    // The exception covers a criterion only with the references it was granted on (D-088 f, Codex H2).
                    $uncovered = self::uncovered($request, $criteria);
                    $exception = $unmet && !$uncovered;
                    if ($unmet && !$exception) {
                        $labels = array_map(fn(string $key): string => $criteria[$key]->label, $uncovered);
                        throw new validation_exception(['checklist' => get_string(
                            'sol:error:checklist',
                            'local_syllabus',
                            implode('; ', $labels)
                        )]);
                    }
                }
                foreach ($items as $item) {
                    $duplicate = self::duplicate($request, $item);
                    if ($duplicate) {
                        throw new validation_exception(['duplicate' => get_string(
                            'sol:error:duplicate',
                            'local_syllabus',
                            $duplicate
                        )]);
                    }
                }
                $now = institutional_clock::now();
                $resend = (int) $request->timesent > 0;
                $from = (string) $request->status;
                $transaction = $DB->start_delegated_transaction();
                $fields = [
                    'id' => $request->id,
                    'status' => request_service::SENT,
                    'timesent' => $now,
                    'lockversion' => (int) $request->lockversion + 1,
                    'timemodified' => $now,
                    'usermodified' => $userid,
                ];
                if (!$exception) {
                    // An exception that this submission does not use is spent: nothing is marked (D-088 f).
                    $fields += ['exceptionby' => 0, 'exceptionreason' => null, 'exceptioncriteria' => null];
                }
                $DB->update_record(request_service::TABLE, (object) $fields);
                $request = request_service::get($requestid);
                // One package per item, each with its own identifiers and the reference to the request (CA-SOL-05.4).
                $packages = [];
                $alldeliveries = [];
                foreach ($items as $item) {
                    $deliveries = $taken[(int) $item->id];
                    $alldeliveries[(string) $item->code] = $deliveries;
                    $DB->update_record(request_service::ITEMS, (object) [
                        'id' => $item->id,
                        'deliveryid' => $deliveries ? (int) reset($deliveries) : 0,
                        'checklist' => json_encode(array_map(fn(\stdClass $c): array => ['met' => $c->met,
                            'pendingcrea' => $c->pendingcrea], $lists[(int) $item->id])),
                        'admissibility' => 'pending',
                        'admissreason' => null,
                        'timemodified' => $now,
                        'usermodified' => $userid,
                    ]);
                    $packages[(int) $item->id] = package_builder::store($requestid, $userid, $resend ? get_string(
                        'sol:package:resend',
                        'local_syllabus'
                    ) : null, null, (int) $item->id, $deliveries);
                }
                $package = $packages[(int) $first->id];
                $details = [
                    'code' => request_service::codes($items),
                    'from' => $from,
                    'to' => request_service::SENT,
                    'package' => (int) $package->version,
                    'exception' => $exception,
                    'unmet' => $exception ? $unmet : [],
                    'deliveries' => (int) $request->grouped ? $alldeliveries : reset($alldeliveries),
                ];
                if ((int) $request->grouped) {
                    $details['packages'] = array_map(fn(\stdClass $p): int => (int) $p->version, $packages);
                }
                recorder::record(
                    request_service::ENTITY,
                    $requestid,
                    $target->unitid,
                    $resend ? 'request_resend' : 'request_send',
                    $userid,
                    $decision->capacity,
                    $details + $decision->history_details(),
                    null,
                    (string) $package->contenthash
                );
                $transaction->allow_commit();
                return [$packages, $request, request_service::items($requestid), $exception];
            }
        );
        // Events and notices after the commit: a failure here never undoes the submission. One project per item.
        foreach ($items as $item) {
            \local_syllabus\event\request_sent::create_from_item($request, $item, $userid)->trigger();
            \local_syllabus\event\package_version_created::create_from_package(
                $request,
                $item,
                $packages[(int) $item->id],
                $userid
            )->trigger();
        }
        self::notify_reception($request, $items, $exception);
        return reset($packages);
    }

    /**
     * Grants the manual exception to the checklist of a request (HU-SOL-07).
     *
     * @param int $userid Technical administrator with the capability of exception.
     * @param int $requestid Request in draft or returned.
     * @param string $reason Reason, required.
     * @param int $seen Version of the request the page was built on.
     * @param string $shown Fingerprint of the criteria not met and their references shown on the page
     *     (checklist::fingerprint()): the criteria shown are the criteria covered (D-088 f).
     * @throws access_denied_exception If the user lacks the capability.
     * @throws validation_exception If the reason is empty, the request or the criteria not met changed meanwhile or every
     *     criterion is met.
     */
    public static function grant_exception(int $userid, int $requestid, string $reason, int $seen, string $shown): void {
        global $DB;
        [$request, $item, $unmet] = code_generator::with_lock(function () use (
            $DB,
            $userid,
            $requestid,
            $reason,
            $seen,
            $shown
        ): array {
            $target = permission_service::require_access_by_id(
                $userid,
                action::REQUEST_EXCEPTION,
                target::REQUEST,
                $requestid
            );
            $decision = permission_service::require_access($userid, action::REQUEST_EXCEPTION, $target);
            $reason = trim($reason);
            if ($reason === '') {
                throw new validation_exception(['reason' => get_string('sol:error:reason', 'local_syllabus')]);
            }
            if (\core_text::strlen($reason) > request_service::MAX_TEXT) {
                throw new validation_exception(['reason' => get_string('maximumchars', '', request_service::MAX_TEXT)]);
            }
            $request = request_service::get($requestid);
            if ((int) $request->lockversion !== $seen) {
                throw new validation_exception(['lockversion' => get_string('sol:error:changed', 'local_syllabus')]);
            }
            if ((int) $request->grouped) {
                // A grouped request is sent only with every list complete (D-095 c).
                throw new validation_exception(['reason' => get_string('sol:error:groupexception', 'local_syllabus')]);
            }
            $criteria = checklist::evaluate($requestid);
            $unmet = checklist::unmet($criteria);
            if (!$unmet) {
                throw new validation_exception(['reason' => get_string('sol:error:nothingunmet', 'local_syllabus')]);
            }
            // A condition outside the request (the verification of a plan, a resource, the syllabus) may change without
            // raising its version: the set shown must be the set granted (Codex S11-S12 H2).
            if (!hash_equals(checklist::fingerprint($criteria), $shown)) {
                throw new validation_exception(['fingerprint' => get_string('sol:error:exceptionchanged', 'local_syllabus')]);
            }
            $transaction = $DB->start_delegated_transaction();
            // The exception does not edit the request: its version stays, so the page of the lead stays valid.
            $DB->update_record(request_service::TABLE, (object) [
                'id' => $request->id,
                'exceptionby' => $userid,
                'exceptionreason' => $reason,
                'exceptioncriteria' => json_encode(array_values($unmet)),
                'timemodified' => institutional_clock::now(),
            ]);
            recorder::record(
                request_service::ENTITY,
                $requestid,
                $target->unitid,
                'request_exception',
                $userid,
                $decision->capacity,
                [
                    'reason' => $reason,
                    'criteria' => array_values($unmet),
                    'labels' => array_values(array_map(fn(string $k): string => $criteria[$k]->label, $unmet)),
                    'refs' => array_map(fn(string $k): array => $criteria[$k]->refs, array_combine($unmet, $unmet)),
                    'fingerprints' => checklist::fingerprints($criteria),
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
            return [request_service::get($requestid), request_service::item($requestid), $unmet];
        });
        \local_syllabus\event\request_exception_granted::create_from_item($request, $item, $userid)->trigger();
        // N6: the academic lead learns that the request may now be sent.
        // Without the final stop of the reason, which the text of the notice adds itself (AG-43).
        $a = (object) ['code' => (string) $item->code, 'reason' => self::reason_text((string) $request->exceptionreason)];
        $url = new \core\url('/local/syllabus/request.php', ['id' => $request->id]);
        foreach (assignment_service::current_authorities((int) $request->unitid) as $leadid) {
            try {
                dispatcher::send(
                    dispatcher::PROVIDER_EXCEPTION,
                    $leadid,
                    'sol:notify:exception:subject',
                    'sol:notify:exception:body',
                    $a,
                    $url
                );
            } catch (\Throwable $e) {
                debugging('Syllabus N6 not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Criteria that the exception of a request covers: only an exception granted after its last submission counts, so
     * an exception serves one submission and a resend after a return needs a new one (D-088 f).
     *
     * @param \stdClass $request Request.
     * @return string[] Keys of the criteria covered.
     */
    public static function covered(\stdClass $request): array {
        return array_keys(self::covered_fingerprints($request));
    }

    /**
     * Criteria not met now that the exception does not cover: not granted, or granted on other references (another
     * plan, resource, finding or revision behind the same criterion). A submission with any of them is refused
     * (D-088 f, Codex S11-S12 H2).
     *
     * @param \stdClass $request Request.
     * @param \stdClass[] $criteria Result of checklist::evaluate() now.
     * @return string[] Keys.
     */
    public static function uncovered(\stdClass $request, array $criteria): array {
        $granted = self::covered_fingerprints($request);
        $uncovered = [];
        foreach (checklist::fingerprints($criteria) as $key => $print) {
            if (!isset($granted[$key]) || !hash_equals($granted[$key], $print)) {
                $uncovered[] = $key;
            }
        }
        return $uncovered;
    }

    /**
     * Fingerprints of the criteria covered by the exception in force, from the entry of its grant in the history.
     *
     * An exception granted before the fingerprints existed (0.8.5 and earlier) has none and covers nothing: it must be
     * granted again on what is shown now.
     *
     * @param \stdClass $request Request.
     * @return array<string, string> Fingerprint by key.
     */
    private static function covered_fingerprints(\stdClass $request): array {
        global $DB;
        if (!(int) $request->exceptionby) {
            return [];
        }
        $last = $DB->get_records_select(
            'local_syllabus_history',
            "entitytype = :entity AND entityid = :id AND action IN ('request_exception', 'request_send', 'request_resend')",
            ['entity' => request_service::ENTITY, 'id' => $request->id],
            'id DESC',
            'id, action, details',
            0,
            1
        );
        $last = reset($last);
        if (!$last || $last->action !== 'request_exception') {
            return [];
        }
        $details = (array) json_decode((string) $last->details, true);
        $prints = (array) ($details['fingerprints'] ?? []);
        $keys = (array) json_decode((string) $request->exceptioncriteria, true);
        return array_intersect_key($prints, array_flip($keys));
    }

    /**
     * Code of an active request already sent or admitted of the same subject and type with a shared context.
     *
     * Two such requests over the same receiving plan would ask CREA twice for the same work (RN-SOL-13, QN-SOL-3).
     *
     * @param \stdClass $request Request being sent.
     * @param \stdClass $item Its item.
     * @return string|null Code of the other request, null if none.
     */
    public static function duplicate(\stdClass $request, \stdClass $item): ?string {
        global $DB;
        $sql = "SELECT i.code
                  FROM {" . request_service::ITEMS . "} i
                  JOIN {" . request_service::TABLE . "} r ON r.id = i.requestid
                  JOIN {" . request_service::CONTEXTS . "} c ON c.requestitemid = i.id
                  JOIN {" . request_service::CONTEXTS . "} mine ON mine.participationid = c.participationid
                 WHERE i.subjectid = :subjectid AND r.id <> :requestid AND r.interventiontype = :type
                       AND r.status IN ('sent', 'admitted') AND mine.requestitemid = :itemid";
        $codes = $DB->get_fieldset_sql($sql, ['subjectid' => $item->subjectid, 'requestid' => $request->id,
            'type' => $request->interventiontype, 'itemid' => $item->id]);
        return $codes ? (string) reset($codes) : null;
    }

    /**
     * A reason to be placed before the full stop of a sentence: trimmed and without its own final stops.
     *
     * @param string $reason Reason as typed.
     * @return string
     */
    public static function reason_text(string $reason): string {
        return rtrim(trim($reason), ". \t\n\r");
    }

    /**
     * Notifies CREA reception of a submission (N7), with the reason and the criteria of an exception (CA-SOL-07.6).
     *
     * @param \stdClass $request Request sent.
     * @param \stdClass[] $items Its items.
     * @param bool $exception Whether it was sent by exception.
     */
    private static function notify_reception(\stdClass $request, array $items, bool $exception): void {
        $recipients = get_users_by_capability(
            \core\context\system::instance(),
            self::CAP_RECEIVE,
            'u.id',
            'u.id',
            0,
            self::MAX_RECIPIENTS,
            '',
            '',
            false
        );
        $a = (object) [
            'code' => request_service::codes($items),
            'reason' => self::reason_text((string) $request->exceptionreason),
            'criteria' => '',
        ];
        if ($exception) {
            $keys = (array) json_decode((string) $request->exceptioncriteria, true);
            $a->criteria = implode('; ', array_map(fn(string $k): string => get_string(
                'sol:check:' . $k,
                'local_syllabus'
            ), $keys));
        }
        $body = $exception ? 'sol:notify:sent:exception' : 'sol:notify:sent:body';
        $url = new \core\url('/local/syllabus/request.php', ['id' => $request->id]);
        foreach ($recipients as $recipient) {
            try {
                dispatcher::send(
                    dispatcher::PROVIDER_REQUESTSENT,
                    (int) $recipient->id,
                    'sol:notify:sent:subject',
                    $body,
                    $a,
                    $url
                );
            } catch (\Throwable $e) {
                debugging('Syllabus N7 not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }
}
