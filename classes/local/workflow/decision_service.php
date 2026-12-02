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

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\access\validity_calculator;
use local_syllabus\local\delivery\rubric;
use local_syllabus\local\history\recorder;
use local_syllabus\local\notification\approval_notifier;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;

/**
 * Common engine of submission, withdrawal, return and approval of records (ADR-005, HU-APR-01 to 07, 09 to 12).
 *
 * Each operation runs under the lock of the record and in one transaction: it loads the record from the server,
 * evaluates the effective permission at that instant (RN-EQU-22), checks the state, the fingerprint and the version
 * the decider saw (HU-APR-10), the blocking validations, the acknowledgement of every current warning (D-025) and the
 * PDF of the act (D-016); then it writes one decision row, the transition and the history. The event and the
 * notifications go after the commit. Decision rows are only inserted: nothing in the plugin updates or deletes them
 * (RN-APR-16, CA-APR-11.4). Without a current academic lead nobody decides and the pending records wait (D-017): the
 * permission service denies the authority, and the inbox of the next lead lists them.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decision_service {
    /** @var string Table of decisions. */
    public const TABLE = 'local_syllabus_decision';

    /** @var string File area of the acts: item id = decision (ADR-007). */
    public const ACTAREA = 'act';

    /** @var string Operation: submit a draft for review. */
    public const SUBMIT = 'submit';

    /** @var string Operation: withdraw a pending record (D-034). */
    public const WITHDRAW = 'withdraw';

    /** @var string Operation: return a pending record with observations. */
    public const SENDBACK = 'return';

    /** @var string Operation: approve a pending record. */
    public const APPROVE = 'approve';

    /** @var string Reading of the record and of its decisions and acts (not a decision). */
    public const VIEW = 'view';

    /** @var string Action recorded when the approval acknowledged warnings (D-025). */
    public const APPROVEWARN = 'approvewarn';

    /** @var string Status of a pending record. */
    public const PENDING = 'pending';

    /** @var int Seconds to wait for the lock of a record. */
    private const LOCK_TIMEOUT = 10;

    /** @var int Seconds each record of a grouped approval waits for its lock: a busy one is left out, not awaited. */
    private const BATCH_LOCK_TIMEOUT = 2;

    /** @var int Seconds that a whole grouped approval may wait for locks (Codex S16-S19, H9). */
    private const BATCH_WAIT_BUDGET = 10;

    /** @var int Most rows of the inbox. */
    public const MAX_INBOX = 200;

    /** @var string Table of the grouped operations (HU-APR-08). */
    public const BATCHES = 'local_syllabus_batch';

    /** @var int Most records of one grouped approval: bounded work and locks per request. */
    public const MAX_BATCH = 50;

    /** @var string Entity type of a grouped operation in the history. */
    public const BATCH_ENTITY = 'batch';

    /** @var string Action recorded when a user without lead assignment opens the inbox (CA-APR-01.4). */
    public const INBOX_ACTION = 'approval_inbox';

    /** @var string[] Capacities of the academic lead and the current substitute, who act on any record of the unit. */
    private const LEAD_CAPACITIES = ['principal', 'substitute'];

    /** @var array<string, string> Adapter class of each type of record. */
    private const ADAPTERS = [
        plan_revision_target::TYPE => plan_revision_target::class,
        syllabus_revision_target::TYPE => syllabus_revision_target::class,
        delivery_target::TYPE => delivery_target::class,
    ];

    /** @var array<string, workflow_target> Adapters replaced by unit tests. */
    private static array $testadapters = [];

    /**
     * Submits a draft for review: computes and keeps its fingerprint (HU-APR-02, CA-APR-02.2).
     *
     * @param int $userid Author.
     * @param string $type Type of record.
     * @param int $id Record.
     * @return int Decision row.
     * @throws access_denied_exception If the user may not submit it.
     * @throws validation_exception If the record is not a draft or a validation blocks it.
     */
    public static function submit(int $userid, string $type, int $id): int {
        $work = function (workflow_target $adapter, \stdClass $record): array {
            self::require_status($record, 'draft');
            self::throw_blockers($adapter->blockers($record));
            return ['hash' => hasher::hash($adapter->content($record))];
        };
        return self::run($userid, $type, $id, self::SUBMIT, $work);
    }

    /**
     * Withdraws a pending record with a reason: it goes back to draft (HU-APR-07, D-034).
     *
     * @param int $userid Author with a current assignment or academic lead.
     * @param string $type Type of record.
     * @param int $id Record.
     * @param string $reason Reason (required).
     * @return int Decision row.
     * @throws access_denied_exception If the user may not withdraw it.
     * @throws validation_exception If the record is not pending or the reason is missing.
     */
    public static function withdraw(int $userid, string $type, int $id, string $reason): int {
        $work = function (
            workflow_target $adapter,
            \stdClass $record,
            decision $decision,
            array $access
        ) use (
            $userid,
            $reason
        ): array {
            self::require_status($record, self::PENDING);
            // Only its author withdraws it as a collaborator; the academic lead or the current substitute withdraws any
            // submission of the unit (D-034, CA-CAR-08.3; review of S7 and S8, finding 2).
            $lead = in_array($decision->capacity, self::LEAD_CAPACITIES, true);
            if (!$lead && self::author($adapter, (int) $record->id) !== $userid) {
                permission_service::deny($userid, $access[0], $access[1], decision::REASON_AUTHOR);
            }
            return ['hash' => $record->contenthash, 'reason' => self::required_text($reason)];
        };
        return self::run($userid, $type, $id, self::WITHDRAW, $work);
    }

    /**
     * Returns a pending record with observations: it goes back to draft (HU-APR-06).
     *
     * @param int $userid Academic lead or current substitute.
     * @param string $type Type of record.
     * @param int $id Record.
     * @param string $observations Observations (required, RN-APR-12).
     * @param array $seen contenthash and lockversion the decider saw (HU-APR-10).
     * @param array $options rubric: required for a delivery (rubric::normalise(), HU-INS-09).
     * @return int Decision row.
     * @throws access_denied_exception If the user may not decide on it.
     * @throws validation_exception If the record is not pending, changed, the observations are missing or the rubric of
     *                              a delivery is incomplete.
     */
    public static function send_back(
        int $userid,
        string $type,
        int $id,
        string $observations,
        array $seen,
        array $options = []
    ): int {
        $work = function (workflow_target $adapter, \stdClass $record) use ($observations, $seen, $options): array {
            self::require_status($record, self::PENDING);
            self::require_seen($adapter, $record, $seen);
            $reason = self::required_text($observations);
            // A delivery is returned with its rubric: the affected topics of a critical criterion and the principal
            // cause (HU-INS-09, D-027).
            $rubric = $adapter instanceof delivery_target
                ? rubric::normalise((array) ($options['rubric'] ?? []), (int) $record->id, self::SENDBACK) : [];
            return ['hash' => $record->contenthash, 'reason' => $reason, 'rubric' => $rubric];
        };
        return self::run($userid, $type, $id, self::SENDBACK, $work);
    }

    /**
     * Approves the exact content that was submitted (HU-APR-03, 04, 05).
     *
     * Options: acknowledged (keys of the warnings marked as reviewed), actdraftitemid (draft area of the user with the
     * PDF of the act), selfapproval (explicit confirmation when the decider is the author, RN-APR-03), note and, for a
     * delivery, rubric (the five criteria in sufficient, rubric::normalise(), D-027).
     *
     * @param int $userid Academic lead or current substitute.
     * @param string $type Type of record.
     * @param int $id Record.
     * @param array $seen contenthash and lockversion the decider saw.
     * @param array $options See above.
     * @return int Decision row.
     * @throws access_denied_exception If the user may not decide on it.
     * @throws validation_exception If the state, the content, a blocker, a warning, the act or the confirmation fails.
     */
    public static function approve(int $userid, string $type, int $id, array $seen, array $options = []): int {
        return self::run($userid, $type, $id, self::APPROVE, self::approval_check($userid, $seen, $options, null));
    }

    /**
     * Checks of an approval, run under the lock of the record.
     *
     * @param int $userid Academic lead or current substitute.
     * @param array $seen contenthash and lockversion the decider saw.
     * @param array $options See approve().
     * @param callable|null $batch Header of the grouped operation, written on demand inside the transaction; null for
     *     an individual approval.
     * @return callable
     */
    private static function approval_check(int $userid, array $seen, array $options, ?callable $batch): callable {
        return function (workflow_target $adapter, \stdClass $record) use ($userid, $seen, $options, $batch): array {
            self::require_status($record, self::PENDING);
            self::require_seen($adapter, $record, $seen);
            if ($batch) {
                // Checked again under the lock: what needs the act, warnings, a confirmation or self-approval is decided
                // one by one (D-059 a, RN-APR-26).
                $obstacle = self::batch_obstacle($userid, $adapter, $record);
                if ($obstacle !== null) {
                    throw new validation_exception(['batch' => $obstacle]);
                }
            }
            self::throw_blockers($adapter->blockers($record));

            $errors = [];
            $warnings = $adapter->warnings($record);
            $acknowledged = array_values(array_unique(array_map('strval', $options['acknowledged'] ?? [])));
            $keys = array_map('strval', array_keys($warnings));
            sort($acknowledged);
            sort($keys);
            if ($acknowledged !== $keys) {
                // Every current warning, and only those, must be marked (CA-APR-05.1, CA-APR-10.5).
                $errors['warnings'] = get_string('error:warningsack', 'local_syllabus');
            }
            if (self::needs_formal_confirmation($adapter, $record) && empty($options['formalconfirm'])) {
                // A formal correction is approved only confirming that it does not change the academic meaning
                // (CA-CAR-12.7, D-024).
                $errors['formalconfirm'] = get_string('error:formalconfirm', 'local_syllabus');
            }
            $self = self::author($adapter, (int) $record->id) === $userid;
            if ($self && empty($options['selfapproval'])) {
                $errors['selfapproval'] = get_string('error:selfapproval', 'local_syllabus');
            }
            $act = null;
            if ($adapter->requires_act($record)) {
                $act = self::draft_act($userid, (int) ($options['actdraftitemid'] ?? 0));
                if (is_string($act)) {
                    $errors['act'] = $act;
                    $act = null;
                }
            }
            $rubric = [];
            if ($adapter instanceof delivery_target) {
                // Explicit approval with the five criteria in sufficient (D-027, RN-INS-46).
                try {
                    $rubric = rubric::normalise((array) ($options['rubric'] ?? []), (int) $record->id, self::APPROVE);
                } catch (validation_exception $e) {
                    $errors += $e->errors;
                }
            }
            validation_exception::throw_if($errors);
            $list = [];
            foreach ($warnings as $key => $text) {
                $list[] = ['key' => (string) $key, 'text' => $text, 'acknowledged' => 1];
            }
            return [
                'hash' => $record->contenthash,
                'reason' => trim((string) ($options['note'] ?? '')) !== '' ? trim((string) $options['note']) : null,
                'warnings' => $list,
                'selfapproval' => $self,
                'act' => $act,
                'rubric' => $rubric,
                'batch' => $batch,
            ];
        };
    }

    /**
     * Why a record that the user may approve cannot go in a grouped approval, or null if it can (D-059 a, RN-APR-26).
     *
     * A record that needs the act, has warnings, needs the confirmation of a formal correction or was submitted by the
     * decider is decided one by one, with its own act and acknowledgement.
     *
     * @param int $userid Decider.
     * @param workflow_target $adapter Adapter.
     * @param \stdClass $record Pending record.
     * @return string|null act, warnings, formal or selfapproval.
     */
    private static function batch_obstacle(int $userid, workflow_target $adapter, \stdClass $record): ?string {
        if ($adapter->requires_act($record)) {
            return 'act';
        }
        if ($adapter->warnings($record)) {
            return 'warnings';
        }
        if (self::needs_formal_confirmation($adapter, $record)) {
            return 'formal';
        }
        if (self::author($adapter, (int) $record->id) === $userid) {
            return 'selfapproval';
        }
        return null;
    }

    /**
     * Key of a record in a grouped operation: type and id.
     *
     * @param string $type Type of record.
     * @param int $id Record.
     * @return string
     */
    public static function batch_key(string $type, int $id): string {
        return $type . ':' . $id;
    }

    /**
     * Confirmation of a grouped approval: each selected record with what identifies it, or the reason it is left out
     * (HU-APR-08, CA-APR-08.2, 08.5, 08.6). Only to show it: approve_batch() checks everything again under each lock.
     *
     * @param int $userid Academic lead or current substitute.
     * @param string[] $keys Selected records as «type:id».
     * The rows included are recorded as a confirmation on the server, bound to the user and consumed once by
     * approve_batch() (Codex S16-S19, H1).
     *
     * @return array{included: \stdClass[], excluded: array<string, array{label: string, reason: string}>, token: string}
     *         Included rows carry type, id, key, unitid, unitcode, label, revnum, authorid, url, contenthash and
     *         lockversion; token identifies the confirmation, empty if nothing is included.
     * @throws validation_exception If nothing or too much is selected.
     */
    public static function batch_preview(int $userid, array $keys): array {
        $keys = self::clean_keys($keys);
        $included = [];
        $excluded = [];
        foreach ($keys as $key => [$type, $id]) {
            $adapter = isset(self::ADAPTERS[$type]) ? self::adapter($type) : null;
            $record = $adapter ? $adapter->load($id) : null;
            if (!$record) {
                // Missing and foreign records give the same answer: nothing is learnt about other units.
                $excluded[$key] = ['label' => $key, 'reason' => 'denied'];
                continue;
            }
            [$action, $target] = $adapter->access($record, self::VIEW);
            $label = permission_service::check_for_display($userid, $action, $target)->allowed ? $adapter->label($record) : $key;
            // Only to show: the approval checks again, fresh and under the lock (BD-04, Codex S16-S19 H9).
            $reason = self::batch_exclusion($userid, $adapter, $record, true);
            if ($reason === 'denied') {
                $label = $key;
            }
            if ($reason !== null) {
                $excluded[$key] = ['label' => $label, 'reason' => $reason];
                continue;
            }
            $included[] = (object) [
                'type' => $type,
                'id' => $id,
                'key' => $key,
                'unitid' => (int) $record->unitid,
                'unitcode' => (string) $record->unitcode,
                'label' => $label,
                'revnum' => (int) $record->revnum,
                'authorid' => 0,
                'url' => $adapter->url($record),
                'contenthash' => (string) $record->contenthash,
                'lockversion' => (int) $record->lockversion,
            ];
        }
        // The authors in one read per type (Codex S16-S19, H9).
        $bytype = [];
        foreach ($included as $row) {
            $bytype[$row->type][] = $row->id;
        }
        $submissions = [];
        foreach ($bytype as $type => $ids) {
            $submissions[$type] = self::last_submissions($type, $ids);
        }
        foreach ($included as $row) {
            $submission = $submissions[$row->type][$row->id] ?? null;
            $row->authorid = $submission ? (int) $submission->actorid : 0;
        }
        $token = $included ? batch_confirmation::issue($userid, array_map(fn($row) => (array) $row, $included)) : '';
        return ['included' => $included, 'excluded' => $excluded, 'token' => $token];
    }

    /**
     * Why a record is left out of a grouped approval now, or null; also whether the user may approve it at all.
     *
     * @param int $userid Decider.
     * @param workflow_target $adapter Adapter.
     * @param \stdClass $record Record.
     * @param bool $fordisplay Only to show a confirmation: the permission may come from the cache of the request.
     * @return string|null state, denied, blockers, act, warnings, formal or selfapproval.
     */
    public static function batch_exclusion(
        int $userid,
        workflow_target $adapter,
        \stdClass $record,
        bool $fordisplay = false
    ): ?string {
        // The permission comes first: the state of a record the user may not approve is not told (D-095 a).
        [$action, $target] = $adapter->access($record, self::APPROVE);
        $decision = $fordisplay ? permission_service::check_for_display($userid, $action, $target)
            : permission_service::check($userid, $action, $target);
        if (!$decision->allowed && $decision->reason !== decision::REASON_STATE) {
            return 'denied';
        }
        if ($record->status !== self::PENDING || !$decision->allowed) {
            return 'state';
        }
        return self::batch_obstacle($userid, $adapter, $record) ?? ($adapter->blockers($record) ? 'blockers' : null);
    }

    /**
     * Approves several identified records in one operation (HU-APR-08, D-059, RN-APR-17).
     *
     * Only the records listed in the confirmation, each with the fingerprint and version the decider saw, are
     * approved (CA-APR-08.2, 08.3). The confirmation is the one batch_preview() recorded on the server: it is consumed
     * once, and a listed record that it does not cover, with the same fingerprint and version, is left out as notshown
     * (Codex S16-S19, H1). Each one runs the individual approval under its own lock and transaction and keeps
     * its own decision row, fingerprint, history and notifications, with the common reference of the operation
     * (CA-APR-08.1). A record that changed, was withdrawn, is denied or needs to be decided one by one is left out with
     * its reason; the rest are approved; none is left halfway (CA-APR-08.3 to 08.7). A delivery is approved with the
     * five criteria of the rubric in sufficient, as the confirmation says (D-027, D-095 a).
     *
     * @param int $userid Academic lead or current substitute.
     * @param string $token Confirmation given by batch_preview().
     * @param array[] $items Each with type, id, contenthash and lockversion.
     * @return array{batchid: int, approved: array<string, int>, excluded: array<string, string>} Decisions keyed by
     *         «type:id» and the reason of each record left out (state, changed, denied, blockers, act, warnings, formal,
     *         selfapproval, busy, notshown); a missing or foreign record is told as denied. The batch row is written
     *         with the first approval, in its transaction: without any approval there is none and batchid is 0.
     * @throws validation_exception If nothing or too much is listed, or the confirmation is not valid (expired, used,
     *         of another user).
     */
    public static function approve_batch(int $userid, string $token, array $items): array {
        global $DB;
        $seen = [];
        foreach ($items as $item) {
            $item = (array) $item;
            $type = (string) ($item['type'] ?? '');
            $id = (int) ($item['id'] ?? 0);
            if ($type === '' || $id <= 0) {
                continue;
            }
            $seen[self::batch_key($type, $id)] = [
                'type' => $type,
                'id' => $id,
                'contenthash' => (string) ($item['contenthash'] ?? ''),
                'lockversion' => (int) ($item['lockversion'] ?? -1),
            ];
        }
        self::clean_keys(array_keys($seen));
        $shown = batch_confirmation::consume($userid, $token);
        if ($shown === null) {
            throw new validation_exception(['items' => get_string('approvals:batchexpired', 'local_syllabus')]);
        }

        // The header is written inside the transaction of the first approval: a batch that approves nothing, or that
        // stops before, leaves no row behind (Codex S16-S19, H1).
        $batchid = 0;
        $requested = count($seen);
        $header = function () use ($DB, $userid, $requested, &$batchid): int {
            if (!$batchid) {
                $batchid = (int) $DB->insert_record(self::BATCHES, (object) [
                    'operation' => self::APPROVE,
                    'actorid' => $userid,
                    'requested' => $requested,
                    'timecreated' => institutional_clock::now(),
                ]);
            }
            return $batchid;
        };
        // Bounded wait for the locks of the whole batch: after the budget, a busy record is left out at once.
        $deadline = microtime(true) + self::BATCH_WAIT_BUDGET;
        $sufficient = [];
        foreach (rubric::CRITERIA as $criterion) {
            $sufficient[$criterion] = ['rating' => rubric::SUFFICIENT];
        }
        $conflict = get_string('error:decisionconflict', 'local_syllabus');
        $approved = [];
        $excluded = [];
        try {
            foreach ($seen as $key => $item) {
                if (!isset(self::ADAPTERS[$item['type']])) {
                    $excluded[$key] = 'denied';
                    continue;
                }
                if (!isset($shown[batch_confirmation::tuple($item)])) {
                    // Not in the confirmation the decider saw, or not with that fingerprint and version.
                    $excluded[$key] = 'notshown';
                    continue;
                }
                $options = $item['type'] === delivery_target::TYPE ? ['rubric' => $sufficient] : [];
                $check = self::approval_check($userid, $item, $options, $header);
                $timeout = max(0, min(self::BATCH_LOCK_TIMEOUT, (int) floor($deadline - microtime(true))));
                try {
                    $approved[$key] = self::run(
                        $userid,
                        $item['type'],
                        $item['id'],
                        self::APPROVE,
                        $check,
                        $timeout
                    );
                } catch (validation_exception $e) {
                    $excluded[$key] = (string) ($e->errors['batch']
                        ?? (isset($e->errors['blockers']) ? 'blockers'
                        : (($e->errors['status'] ?? '') === $conflict ? 'changed' : 'state')));
                } catch (access_denied_exception $e) {
                    // Recorded in the history by the permission service with its precise reason (CA-APR-08.4).
                    $excluded[$key] = 'denied';
                } catch (\moodle_exception $e) {
                    if ($e->errorcode !== 'error:decisionbusy') {
                        throw $e;
                    }
                    $excluded[$key] = 'busy';
                } finally {
                    if (!$approved) {
                        // The header of a rolled back first approval went with it.
                        $batchid = 0;
                    }
                }
            }
        } finally {
            if ($approved) {
                // The operation stays in the history with what it approved, even if an unexpected error stopped it.
                recorder::record(self::BATCH_ENTITY, $batchid, 0, 'batch_' . self::APPROVE, $userid, null, [
                    'approved' => $approved,
                    'excluded' => $excluded,
                ]);
            }
        }
        return ['batchid' => $batchid, 'approved' => $approved, 'excluded' => $excluded];
    }

    /**
     * Names of the records of a grouped operation that the user may read; the key «type:id» for the rest.
     *
     * @param int $userid User.
     * @param string[] $keys Keys «type:id».
     * @return array<string, string> Label keyed by key.
     */
    public static function batch_labels(int $userid, array $keys): array {
        $labels = [];
        foreach (array_slice($keys, 0, 2 * self::MAX_BATCH) as $key) {
            $labels[$key] = $key;
            [$type, $id] = array_pad(explode(':', (string) $key, 2), 2, 0);
            $record = isset(self::ADAPTERS[$type]) ? self::adapter($type)->load((int) $id) : null;
            if ($record) {
                [$action, $target] = self::adapter($type)->access($record, self::VIEW);
                if (permission_service::check_for_display($userid, $action, $target)->allowed) {
                    $labels[$key] = self::adapter($type)->label($record);
                }
            }
        }
        return $labels;
    }

    /**
     * Distinct, well formed keys «type:id» of a grouped operation, bounded.
     *
     * @param string[] $keys Keys received.
     * @return array<string, array{0: string, 1: int}> Type and id keyed by «type:id».
     * @throws validation_exception If none is valid or there are too many.
     */
    private static function clean_keys(array $keys): array {
        $clean = [];
        foreach ($keys as $key) {
            if (preg_match('/^([a-z]{1,20}):(\d{1,10})$/', (string) $key, $match)) {
                $clean[self::batch_key($match[1], (int) $match[2])] = [$match[1], (int) $match[2]];
            }
        }
        if (!$clean) {
            throw new validation_exception(['items' => get_string('approvals:batchnone', 'local_syllabus')]);
        }
        if (count($clean) > self::MAX_BATCH) {
            throw new validation_exception(['items' => get_string('approvals:batchtoomany', 'local_syllabus', self::MAX_BATCH)]);
        }
        return $clean;
    }

    /**
     * Whether the approval of a record needs the confirmation that a formal correction keeps its academic meaning.
     *
     * @param workflow_target $adapter Adapter.
     * @param \stdClass $record Record.
     * @return bool
     */
    public static function needs_formal_confirmation(workflow_target $adapter, \stdClass $record): bool {
        return $adapter instanceof syllabus_revision_target && $record->classification === 'formal';
    }

    /**
     * Adapter of a type of record.
     *
     * @param string $type Type.
     * @return workflow_target
     * @throws \coding_exception If the type is unknown.
     */
    public static function adapter(string $type): workflow_target {
        if (isset(self::$testadapters[$type])) {
            return self::$testadapters[$type];
        }
        if (!isset(self::ADAPTERS[$type])) {
            throw new \coding_exception('Unknown Syllabus workflow type: ' . $type);
        }
        $class = self::ADAPTERS[$type];
        return new $class();
    }

    /**
     * Replaces the adapter of a type, only inside unit tests (to exercise warnings that no record type raises yet).
     *
     * @param string $type Type.
     * @param workflow_target|null $adapter Adapter, null to restore the real one.
     */
    public static function set_test_adapter(string $type, ?workflow_target $adapter): void {
        if (!defined('PHPUNIT_TEST') || !PHPUNIT_TEST) {
            throw new \coding_exception('Test adapters are only for unit tests');
        }
        if ($adapter) {
            self::$testadapters[$type] = $adapter;
        } else {
            unset(self::$testadapters[$type]);
        }
    }

    /**
     * Decisions on a record, oldest first.
     *
     * @param string $type Type of record.
     * @param int $id Record, already authorised for reading.
     * @return \stdClass[]
     */
    public static function decisions(string $type, int $id): array {
        global $DB;
        return array_values($DB->get_records(self::TABLE, ['targettype' => $type, 'targetid' => $id], 'timecreated, id'));
    }

    /**
     * Whether a user may withdraw a pending record now: the matrix and, for a collaborator, the authorship (D-034).
     *
     * Only to decide which buttons to show: withdraw() checks it again under the lock.
     *
     * @param int $userid User.
     * @param string $type Type of record.
     * @param int $id Record.
     * @return bool
     */
    public static function can_withdraw(int $userid, string $type, int $id): bool {
        $adapter = self::adapter($type);
        $record = $adapter->load($id);
        if (!$record || $record->status !== self::PENDING) {
            return false;
        }
        [$action, $target] = $adapter->access($record, self::WITHDRAW);
        $decision = permission_service::check($userid, $action, $target);
        if (!$decision->allowed) {
            return false;
        }
        return in_array($decision->capacity, self::LEAD_CAPACITIES, true) || self::author($adapter, $id) === $userid;
    }

    /**
     * Decisions on several records of a type, newest first and bounded, keyed by id.
     *
     * @param string $type Type of record.
     * @param int[] $ids Records, already authorised for reading.
     * @param int $limit Most decisions.
     * @return \stdClass[]
     */
    public static function decisions_of(string $type, array $ids, int $limit): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($ids), SQL_PARAMS_NAMED);
        return $DB->get_records_select(
            self::TABLE,
            "targettype = :type AND targetid {$insql}",
            ['type' => $type] + $params,
            'timecreated DESC, id DESC',
            '*',
            0,
            $limit
        );
    }

    /**
     * The acts stored with several decisions, in one query, keyed by decision.
     *
     * @param int[] $decisionids Decisions.
     * @return array<int, \stored_file>
     */
    public static function act_files(array $decisionids): array {
        global $DB;
        if (!$decisionids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($decisionids), SQL_PARAMS_NAMED);
        $rows = $DB->get_records_select(
            'files',
            "contextid = :contextid AND component = :component AND filearea = :area AND itemid {$insql} AND filename <> '.'",
            ['contextid' => \core\context\system::instance()->id, 'component' => 'local_syllabus', 'area' => self::ACTAREA]
                + $params
        );
        $fs = get_file_storage();
        $files = [];
        foreach ($rows as $row) {
            $files[(int) $row->itemid] = $fs->get_file_instance($row);
        }
        return $files;
    }

    /**
     * Author of the pending submission of a record: who submitted it last.
     *
     * @param workflow_target $adapter Adapter.
     * @param int $id Record.
     * @return int User, 0 if never submitted.
     */
    public static function author(workflow_target $adapter, int $id): int {
        global $DB;
        $rows = $DB->get_records(
            self::TABLE,
            ['targettype' => $adapter->type(), 'targetid' => $id, 'action' => self::SUBMIT],
            'id DESC',
            'id, actorid',
            0,
            1
        );
        return $rows ? (int) reset($rows)->actorid : 0;
    }

    /**
     * Inbox of a user: pending records of the units where the user is academic lead or substitute (HU-APR-01).
     *
     * Each row says whether the user may decide now: the principal displaced by a current substitute sees the queue
     * without decisions (D-015). A unit without authority is not in anyone's inbox until a lead is registered (D-017).
     *
     * @param int $userid User.
     * @return \stdClass[] Rows with type, id, unitid, unitcode, label, revnum, authorid, timesubmitted, warnings,
     *                     candecide, batchable, capacity and url.
     * @throws access_denied_exception If the user is not academic lead nor substitute of any unit (CA-APR-01.4).
     */
    public static function inbox(int $userid): array {
        $units = self::lead_units($userid);
        if (!$units) {
            permission_service::deny_without_scope($userid, self::INBOX_ACTION, target::PLAN_REVISION);
        }
        $rows = [];
        foreach (array_keys(self::ADAPTERS) as $type) {
            $adapter = self::adapter($type);
            $visible = [];
            $allowed = [];
            $pending = [];
            foreach ($adapter->pending(array_keys($units)) as $record) {
                $unitid = (int) $record->unitid;
                // The effective permission depends on the unit and on the subject, whose archiving leaves its records
                // read only: one check per unit, subject and type (Codex S9-S10, H8). Reading needs an active user
                // with the capability, not only the assignment.
                $key = $unitid . ':' . (int) ($record->subjectid ?? 0);
                if (!isset($visible[$key])) {
                    [$action, $target] = $adapter->access($record, self::VIEW);
                    $visible[$key] = permission_service::check_for_display($userid, $action, $target)->allowed;
                    [$action, $target] = $adapter->access($record, self::APPROVE);
                    $allowed[$key] = permission_service::check_for_display($userid, $action, $target);
                }
                if ($visible[$key]) {
                    $pending[(int) $record->id] = [$record, $allowed[$key]];
                }
            }
            // The submissions of every pending record in one read (Codex S16-S19, H9).
            $submissions = self::last_submissions($type, array_keys($pending));
            foreach ($pending as $id => [$record, $allowed]) {
                $submission = $submissions[$id] ?? null;
                $rows[] = (object) [
                    'type' => $type,
                    'id' => $id,
                    'unitid' => (int) $record->unitid,
                    'unitcode' => (string) $record->unitcode,
                    'revnum' => (int) $record->revnum,
                    'authorid' => $submission ? (int) $submission->actorid : 0,
                    'timesubmitted' => $submission ? (int) $submission->timecreated : (int) $record->timemodified,
                    'candecide' => $allowed->allowed,
                    'capacity' => $allowed->allowed ? $allowed->capacity : $units[(int) $record->unitid],
                    'record' => $record,
                ];
            }
        }
        // Oldest first across every type, then the bound: the oldest are never left out (HU-APR-01). The labels and the
        // warnings, which read more, are computed only for the rows kept (Codex S16-S19, H9).
        usort($rows, fn($a, $b) => [$a->timesubmitted, $a->id] <=> [$b->timesubmitted, $b->id]);
        $rows = array_slice($rows, 0, self::MAX_INBOX);
        foreach ($rows as $row) {
            $adapter = self::adapter($row->type);
            $record = $row->record;
            unset($row->record);
            $row->label = $adapter->label($record);
            $row->warnings = count($adapter->warnings($record));
            // Only a hint for the checkbox of the grouped approval: approve_batch() checks again (D-059 a).
            $row->batchable = $row->candecide && !$row->warnings && !$adapter->requires_act($record)
                && !self::needs_formal_confirmation($adapter, $record)
                && $row->authorid !== $userid;
            $row->url = $adapter->url($record);
        }
        return $rows;
    }

    /**
     * Whether the user has an inbox of approvals: academic lead or current substitute of some unit (CA-APR-01.4).
     *
     * A light entry check for the pages of the inbox: it reads the assignments, not the pending records.
     *
     * @param int $userid User.
     * @throws access_denied_exception If the user is not academic lead nor substitute of any unit.
     */
    public static function require_inbox(int $userid): void {
        if (!self::lead_units($userid)) {
            permission_service::deny_without_scope($userid, self::INBOX_ACTION, target::PLAN_REVISION);
        }
    }

    /**
     * Last submission of several records of a type, in one read.
     *
     * @param string $type Type.
     * @param int[] $ids Records.
     * @return array<int, \stdClass> Submission keyed by record.
     */
    public static function last_submissions(string $type, array $ids): array {
        global $DB;
        if (!$ids) {
            return [];
        }
        $result = [];
        foreach (array_chunk($ids, 500) as $chunk) {
            [$in, $params] = $DB->get_in_or_equal($chunk, SQL_PARAMS_NAMED, 'tg');
            $sql = "SELECT d.*
                      FROM {" . self::TABLE . "} d
                     WHERE d.id IN (
                           SELECT MAX(m.id)
                             FROM {" . self::TABLE . "} m
                            WHERE m.targettype = :type AND m.action = :action AND m.targetid {$in}
                         GROUP BY m.targetid
                     )";
            foreach ($DB->get_records_sql($sql, ['type' => $type, 'action' => self::SUBMIT] + $params) as $row) {
                $result[(int) $row->targetid] = $row;
            }
        }
        return $result;
    }

    /**
     * Last submission of a record.
     *
     * @param string $type Type.
     * @param int $id Record.
     * @return \stdClass|null
     */
    public static function last_submission(string $type, int $id): ?\stdClass {
        global $DB;
        $rows = $DB->get_records(
            self::TABLE,
            ['targettype' => $type, 'targetid' => $id, 'action' => self::SUBMIT],
            'id DESC',
            '*',
            0,
            1
        );
        return $rows ? reset($rows) : null;
    }

    /**
     * The act stored with a decision, if any.
     *
     * @param int $decisionid Decision.
     * @return \stored_file|null
     */
    public static function act_file(int $decisionid): ?\stored_file {
        $files = get_file_storage()->get_area_files(
            \core\context\system::instance()->id,
            'local_syllabus',
            self::ACTAREA,
            $decisionid,
            'id',
            false
        );
        return $files ? reset($files) : null;
    }

    /**
     * Runs an operation under the lock of the record, with the permission evaluated at that instant.
     *
     * @param int $userid User who acts.
     * @param string $type Type of record.
     * @param int $id Record.
     * @param string $operation Operation.
     * @param callable $check Checks of the operation: returns hash, reason, warnings, selfapproval and act.
     * @param int $timeout Seconds to wait for the lock of the record.
     * @return int Decision row.
     */
    private static function run(
        int $userid,
        string $type,
        int $id,
        string $operation,
        callable $check,
        int $timeout = self::LOCK_TIMEOUT
    ): int {
        global $DB;
        $adapter = self::adapter($type);
        $record = $adapter->load($id);
        if (!$record) {
            permission_service::deny_not_found($userid, $adapter->entity() . '_' . $operation, $adapter->entity(), $id);
        }
        $lock = \core\lock\lock_config::get_lock_factory('local_syllabus')->get_lock(
            $adapter->lock_resource($record),
            $timeout
        );
        if (!$lock) {
            throw new \moodle_exception('error:decisionbusy', 'local_syllabus');
        }
        try {
            // Read again under the lock: another decision may have run meanwhile (HU-APR-10).
            $record = $adapter->load($id);
            if (!$record) {
                permission_service::deny_not_found($userid, $adapter->entity() . '_' . $operation, $adapter->entity(), $id);
            }
            [$action, $target] = $adapter->access($record, $operation);
            $decision = permission_service::check($userid, $action, $target);
            if ($decision->reason === decision::REASON_STATE) {
                // Allowed but for the state: another decision got there first (CA-APR-10.1, CA-PLA-03.8). The attempt
                // stays in the history like any other refusal (Codex S9-S10, H6).
                permission_service::record_state_refusal($userid, $action, $target);
                throw new validation_exception(['status' => get_string('error:decisionstate', 'local_syllabus')]);
            }
            $decision = permission_service::require_access($userid, $action, $target);
            $result = $check($adapter, $record, $decision, [$action, $target])
                + ['reason' => null, 'warnings' => [], 'selfapproval' => false, 'rubric' => []];
            $now = institutional_clock::now();

            $transaction = $DB->start_delegated_transaction();
            try {
                $decisionid = self::write($adapter, $record, $operation, $decision, $result, $userid, $now);
                $transaction->allow_commit();
            } catch (\Throwable $e) {
                $transaction->rollback($e);
            }
        } finally {
            $lock->release();
        }

        $saved = $DB->get_record(self::TABLE, ['id' => $decisionid], '*', MUST_EXIST);
        try {
            // The decision is already committed: a failure of an observer or of a message output does not undo it,
            // and the user must not see an error that invites to decide again.
            $event = $adapter->event($record, $operation, $decisionid, $userid);
            if ($event) {
                $event->trigger();
            }
            if ($saved->action === self::APPROVEWARN) {
                \local_syllabus\event\approval_with_warnings::create_from_decision($saved)->trigger();
            }
            approval_notifier::notify($adapter, $record, $saved);
        } catch (\Throwable $e) {
            $message = 'Decision ' . $decisionid . ' saved; its event or notifications failed: ' . $e->getMessage();
            debugging($message, DEBUG_DEVELOPER);
        }
        return $decisionid;
    }

    /**
     * Writes the decision row, the transition, the act and the history, inside the transaction.
     *
     * @param workflow_target $adapter Adapter.
     * @param \stdClass $record Record before the transition.
     * @param string $operation Operation.
     * @param decision $decision Allowed decision of the permission service.
     * @param array $result Result of the checks.
     * @param int $userid User who acts.
     * @param int $now Instant.
     * @return int Decision row.
     */
    private static function write(
        workflow_target $adapter,
        \stdClass $record,
        string $operation,
        decision $decision,
        array $result,
        int $userid,
        int $now
    ): int {
        global $DB;
        $recorded = $operation === self::APPROVE && $result['warnings'] ? self::APPROVEWARN : $operation;
        // The header of a grouped operation is written with its first decision, in the same transaction.
        $result['batchid'] = isset($result['batch']) ? (int) ($result['batch'])() : 0;
        $newhash = $operation === self::SUBMIT ? $result['hash'] : $record->contenthash;
        $decisionid = (int) $DB->insert_record(self::TABLE, (object) [
            'targettype' => $adapter->type(),
            'targetid' => (int) $record->id,
            'unitid' => (int) $record->unitid,
            'action' => $recorded,
            'actorid' => $userid,
            'capacity' => (string) $decision->capacity,
            'contenthash' => $result['hash'],
            'reason' => $result['reason'],
            'warnings' => $result['warnings'] ? json_encode($result['warnings'], JSON_UNESCAPED_UNICODE) : null,
            // A syllabus approval keeps the classification it confirms (CA-CAR-10.5); other records carry none.
            'classification' => $operation === self::APPROVE && $adapter instanceof syllabus_revision_target
                ? (string) $record->classification : null,
            'selfapproval' => $result['selfapproval'] ? 1 : 0,
            'timecreated' => $now,
            'batchid' => (int) ($result['batchid'] ?? 0),
        ]);
        $DB->update_record($adapter->table(), (object) [
            'id' => (int) $record->id,
            'status' => $adapter->status_after($operation),
            'contenthash' => $newhash,
            'lockversion' => (int) $record->lockversion + 1,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
        $adapter->transition($record, $operation, $userid, $now);

        $details = [
            'decisionid' => $decisionid,
            'revnum' => (int) $record->revnum,
            'from' => $record->status,
            'to' => $adapter->status_after($operation),
        ];
        if ($result['reason'] !== null) {
            $details['reason'] = $result['reason'];
        }
        if ($result['warnings']) {
            $details['warnings'] = $result['warnings'];
        }
        if ($result['selfapproval']) {
            $details['selfapproval'] = 1;
        }
        if (!empty($result['batchid'])) {
            $details['batchid'] = (int) $result['batchid'];
        }
        if ($result['rubric']) {
            rubric::save($decisionid, $result['rubric']);
            $details['rubric'] = rubric::summary($result['rubric']);
        }
        if (!empty($result['act'])) {
            // Name, size, who and when: Syllabus keeps the act and never validates its content (CA-PLA-03.4).
            $act = self::save_act($result['act'], $decisionid);
            $details['act'] = ['filename' => $act->get_filename(), 'filesize' => (int) $act->get_filesize()];
        }
        recorder::record(
            $adapter->entity(),
            (int) $record->id,
            (int) $record->unitid,
            'decision_' . $recorded,
            $userid,
            $decision->capacity,
            $details + $decision->history_details(),
            $record->contenthash,
            $newhash
        );
        return $decisionid;
    }

    /**
     * Requires the status of the record (CA-APR-02, CA-APR-03.7, CA-APR-06.4, CA-APR-07.5).
     *
     * @param \stdClass $record Record.
     * @param string $status Expected status.
     * @throws validation_exception If the status differs.
     */
    private static function require_status(\stdClass $record, string $status): void {
        if ($record->status !== $status) {
            throw new validation_exception(['status' => get_string('error:decisionstate', 'local_syllabus')]);
        }
    }

    /**
     * Requires that the content is the one submitted and the one the decider saw (HU-APR-10, CA-APR-10.3).
     *
     * @param workflow_target $adapter Adapter.
     * @param \stdClass $record Record.
     * @param array $seen contenthash and lockversion sent by the decider.
     * @throws validation_exception On any difference: the decider reloads.
     */
    private static function require_seen(workflow_target $adapter, \stdClass $record, array $seen): void {
        $hash = (string) ($seen['contenthash'] ?? '');
        $version = (int) ($seen['lockversion'] ?? -1);
        $same = $hash !== '' && hash_equals((string) $record->contenthash, $hash) && $version === (int) $record->lockversion;
        if (!$same || !hash_equals((string) $record->contenthash, hasher::hash($adapter->content($record)))) {
            throw new validation_exception(['status' => get_string('error:decisionconflict', 'local_syllabus')]);
        }
    }

    /**
     * Throws the blocking validations, if any.
     *
     * @param string[] $blockers Messages.
     * @throws validation_exception If any.
     */
    private static function throw_blockers(array $blockers): void {
        if ($blockers) {
            throw new validation_exception(['blockers' => implode(' ', $blockers)]);
        }
    }

    /**
     * A required text, trimmed.
     *
     * @param string $text Text.
     * @return string
     * @throws validation_exception If blank (CA-APR-06.2, CA-APR-07.6).
     */
    private static function required_text(string $text): string {
        $text = trim($text);
        if ($text === '') {
            throw new validation_exception(['reason' => get_string('error:reasonrequired', 'local_syllabus')]);
        }
        return $text;
    }

    /**
     * The PDF of the act in the draft area of the user, or the message of why it is rejected (CA-APR-04.3, 04.4).
     *
     * The type is checked by extension, MIME type and signature; the content is never reviewed (D-016).
     *
     * @param int $userid Decider: only the own draft area is read.
     * @param int $draftitemid Draft area.
     * @return \stored_file|string The file, or the error message.
     */
    private static function draft_act(int $userid, int $draftitemid): \stored_file|string {
        if ($draftitemid <= 0) {
            return get_string('error:actrequired', 'local_syllabus');
        }
        $files = get_file_storage()->get_area_files(
            \core\context\user::instance($userid)->id,
            'user',
            'draft',
            $draftitemid,
            'id',
            false
        );
        if (!$files) {
            return get_string('error:actrequired', 'local_syllabus');
        }
        if (count($files) > 1) {
            return get_string('error:actone', 'local_syllabus');
        }
        $file = reset($files);
        $pdfname = \core_text::strtolower(pathinfo($file->get_filename(), PATHINFO_EXTENSION)) === 'pdf';
        $handle = $file->get_content_file_handle();
        $signature = $handle ? (string) fread($handle, 5) : '';
        if ($handle) {
            fclose($handle);
        }
        if (!$pdfname || $file->get_mimetype() !== 'application/pdf' || $signature !== '%PDF-') {
            return get_string('error:actpdf', 'local_syllabus');
        }
        return $file;
    }

    /**
     * Copies the act from the draft area of the decider to the evidence of the decision; it is never replaced nor
     * deleted (D-038).
     *
     * @param \stored_file $draft Validated file of the draft area.
     * @param int $decisionid Decision.
     * @return \stored_file
     */
    private static function save_act(\stored_file $draft, int $decisionid): \stored_file {
        return get_file_storage()->create_file_from_storedfile([
            'contextid' => \core\context\system::instance()->id,
            'component' => 'local_syllabus',
            'filearea' => self::ACTAREA,
            'itemid' => $decisionid,
            'filepath' => '/',
            'filename' => clean_filename($draft->get_filename()),
            'userid' => $draft->get_userid(),
        ], $draft);
    }

    /**
     * Units where the user holds a current assignment of academic lead or substitute, with its capacity.
     *
     * @param int $userid User.
     * @return array<int, string> Capacity keyed by unit.
     */
    private static function lead_units(int $userid): array {
        global $DB;
        $now = institutional_clock::now();
        [$insql, $params] = $DB->get_in_or_equal(policy::LEAD_ROLES, SQL_PARAMS_NAMED);
        $sql = "SELECT a.id, a.unitid, a.role, a.timestart, a.timeend, a.timerevoked
                  FROM {local_syllabus_assignment} a
                 WHERE a.userid = :userid AND a.role {$insql}";
        $units = [];
        foreach ($DB->get_records_sql($sql, ['userid' => $userid] + $params) as $assignment) {
            if (validity_calculator::is_active($assignment, $now)) {
                $capacity = policy::capacity($assignment->role);
                $units[(int) $assignment->unitid] = $units[(int) $assignment->unitid] ?? $capacity;
                if ($capacity === 'substitute') {
                    $units[(int) $assignment->unitid] = $capacity;
                }
            }
        }
        return $units;
    }
}
