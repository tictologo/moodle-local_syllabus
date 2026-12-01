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
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;

/**
 * Requests of virtualisation to CREA in preparation: draft, revision fixed, contexts of use and modality warning
 * (HU-SOL-01 to 04, D-001, D-012, D-014, D-020, D-030, D-062).
 *
 * A request belongs to the owner unit of its subject: only its academic lead, or the current substitute, prepares it
 * (RN-SOL-05). In the MVP each request has one item (HU-SOL-05, grouped, is out of scope). The item carries the code of
 * the project in CREA: code of the subject, letter of the curricular version and a consecutive when an earlier request
 * on the same subject and version exists (D-062). Only one request is active per subject and version: a new one is
 * refused and the active one is offered instead (CA-SOL-06.13).
 *
 * Every write runs under the lock of the editor (code_generator::with_lock), with the permission evaluated at that
 * instant, so that the submission (submission::send) never interleaves with a change.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_service {
    /** @var string Table of the requests. */
    public const TABLE = 'local_syllabus_request';

    /** @var string Table of the items of a request. */
    public const ITEMS = 'local_syllabus_request_item';

    /** @var string Table of the contexts of use of an item. */
    public const CONTEXTS = 'local_syllabus_request_context';

    /** @var string Entity type of a request in the history. */
    public const ENTITY = 'request';

    /** @var string State of a request in preparation. */
    public const DRAFT = 'draft';

    /** @var string State of a request sent to CREA. */
    public const SENT = 'sent';

    /** @var string State of a request admitted by CREA reception (S12). */
    public const ADMITTED = 'admitted';

    /** @var string State of a request returned by CREA reception (S12). */
    public const RETURNED = 'returned';

    /** @var string State of a cancelled request. */
    public const CANCELLED = 'cancelled';

    /** @var string[] States of an active request: one per subject and curricular version (D-062 e). */
    public const ACTIVE = [self::DRAFT, self::SENT, self::RETURNED, self::ADMITTED];

    /** @var string Virtualisation of a whole course (contratos §04). */
    public const TYPE_FULL = 'full';

    /** @var string Integral redesign. */
    public const TYPE_REDESIGN = 'redesign';

    /** @var string Didactic support. */
    public const TYPE_SUPPORT = 'support';

    /** @var string Partial update. */
    public const TYPE_PARTIAL = 'partialupdate';

    /** @var string Technical or communicative improvement. */
    public const TYPE_TECHNICAL = 'technical';

    /** @var string Reuse or adaptation. */
    public const TYPE_REUSE = 'reuse';

    /** @var string[] The six types of intervention of RN-SOL-21, in the order of the selector. */
    public const TYPES = [
        self::TYPE_FULL, self::TYPE_REDESIGN, self::TYPE_SUPPORT, self::TYPE_PARTIAL, self::TYPE_TECHNICAL, self::TYPE_REUSE,
    ];

    /** @var string[] Types that need the full approved delivery (contratos §04, RN-SOL-03). */
    public const NEEDS_FULL_DELIVERY = [self::TYPE_FULL, self::TYPE_REDESIGN];

    /** @var string[] Types whose inputs depend on a disciplinary change of some topics (CA-SOL-03.3). */
    public const NEEDS_TOPICS = [self::TYPE_SUPPORT, self::TYPE_PARTIAL];

    /** @var string[] Fields of the request that the form writes. */
    public const REQUEST_FIELDS = ['description', 'population', 'duration', 'requirements', 'desireddate'];

    /** @var string[] Fields of the item that the form writes. */
    public const ITEM_FIELDS = ['scope', 'disciplinary', 'topics', 'nonewinputs', 'nonewinputsjust', 'material', 'adaptations'];

    /** @var int Longest text of a field, in characters. */
    public const MAX_TEXT = 20000;

    /** @var int Longest duration, the size of its column. */
    public const MAX_DURATION = 100;

    /**
     * Creates a draft request of one subject (HU-SOL-01).
     *
     * Only the academic lead of the owner unit, or the current substitute, with the authority at the instant (RN-SOL-05,
     * D-015, D-078). The subject needs a current syllabus and at least one plan where it takes part that admits requests
     * (current or in transition, D-020, CA-SOL-01.8). The draft fixes the current revision and proposes the code.
     *
     * @param int $userid Academic lead.
     * @param int $subjectid Subject.
     * @param string $type One of TYPES.
     * @param array $data Fields of REQUEST_FIELDS and ITEM_FIELDS, all optional (D-029: a draft saves incomplete).
     * @return int Request.
     * @throws access_denied_exception If the subject is missing or the user may not create a request.
     * @throws validation_exception If the type is unknown, there is no current syllabus, no admissible plan or an active
     *                              request already exists.
     */
    public static function create(int $userid, int $subjectid, string $type, array $data = []): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $subjectid, $type, $data): int {
            $target = permission_service::require_access_by_id($userid, action::REQUEST_CREATE, target::SUBJECT, $subjectid);
            $decision = permission_service::require_access($userid, action::REQUEST_CREATE, $target);
            if (!in_array($type, self::TYPES, true)) {
                throw new validation_exception(['interventiontype' => get_string('sol:error:type', 'local_syllabus')]);
            }
            $syllabus = syllabus_service::for_subject($subjectid);
            $revid = $syllabus ? (int) $syllabus->currentrevid : 0;
            if (!$revid) {
                throw new validation_exception(['subjectid' => get_string('sol:error:nocurrent', 'local_syllabus')]);
            }
            if (!self::admissible_contexts($subjectid)) {
                throw new validation_exception(['subjectid' => get_string('sol:error:noplan', 'local_syllabus')]);
            }
            $revision = syllabus_service::get_revision($revid);
            $active = self::active_for($subjectid, (string) $revision->letter);
            if ($active) {
                throw new validation_exception(['subjectid' => get_string('sol:error:active', 'local_syllabus', $active->code)]);
            }
            [$request, $item] = self::clean($data, $type, $revid);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $requestid = (int) $DB->insert_record(self::TABLE, (object) ($request + [
                'unitid' => $target->unitid,
                'interventiontype' => $type,
                'grouped' => 0,
                'status' => self::DRAFT,
                'lockversion' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]));
            $code = self::next_code((string) $revision->code, (string) $revision->letter);
            $itemid = (int) $DB->insert_record(self::ITEMS, (object) ($item + [
                'requestid' => $requestid,
                'subjectid' => $subjectid,
                'code' => $code,
                'syllabusrevid' => $revid,
                'deliveryid' => 0,
                'admissibility' => 'pending',
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]));
            recorder::record(self::ENTITY, $requestid, $target->unitid, 'request_create', $userid, $decision->capacity, [
                'requestitemid' => $itemid,
                'code' => $code,
                'type' => $type,
                'to' => self::DRAFT,
                'revision' => syllabus_service::label($revision, (string) $revision->code),
            ] + $decision->history_details());
            $transaction->allow_commit();
            return $requestid;
        });
    }

    /**
     * Saves the fields of a request in preparation (HU-SOL-01, 03).
     *
     * A returned request goes back to draft when it is edited (estados.md). The version seen guards against a change
     * made meanwhile by another tab or person.
     *
     * @param int $userid Academic lead.
     * @param int $requestid Request.
     * @param array $data Fields of REQUEST_FIELDS and ITEM_FIELDS present in the form.
     * @param int $seen Version of the request the form was built on.
     * @throws access_denied_exception If the user may not edit the request.
     * @throws validation_exception If a value is rejected or the request changed meanwhile.
     */
    public static function update(int $userid, int $requestid, array $data, int $seen): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $requestid, $data, $seen): void {
            [$request, $item, $target, $decision] = self::require_edit($userid, $requestid, $seen);
            [$fields, $itemfields] = self::clean($data, (string) $request->interventiontype, (int) $item->syllabusrevid);
            $transaction = $DB->start_delegated_transaction();
            $transition = self::touch($request, $userid, $fields);
            if ($itemfields) {
                $DB->update_record(self::ITEMS, (object) ($itemfields + [
                    'id' => $item->id,
                    'timemodified' => institutional_clock::now(),
                    'usermodified' => $userid,
                ]));
            }
            recorder::record(self::ENTITY, $requestid, $target->unitid, 'request_edit', $userid, $decision->capacity, [
                'fields' => array_keys($fields + $itemfields),
            ] + $transition + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Fixes the revision of the syllabus of the request (HU-SOL-02, D-014).
     *
     * The current revision is always admissible. A historic one only when an approved delivery exists on it and the
     * academic lead gives a reason (CA-SOL-02.4 to 02.6); a working revision never (CA-SOL-02.3). Once sent, a request
     * keeps its curricular version: its code was given to CREA (D-062 e); another letter needs a new request.
     *
     * @param int $userid Academic lead.
     * @param int $requestid Request.
     * @param int $revid Revision of the syllabus of the subject.
     * @param string $reason Reason for a revision that is not current.
     * @param int $seen Version of the request the form was built on.
     * @throws access_denied_exception If the user may not edit the request.
     * @throws validation_exception If the revision is not admissible.
     */
    public static function set_revision(int $userid, int $requestid, int $revid, string $reason, int $seen): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $requestid, $revid, $reason, $seen): void {
            [$request, $item, $target, $decision] = self::require_edit($userid, $requestid, $seen);
            $revision = $DB->record_exists(syllabus_service::REVISIONS, ['id' => $revid])
                ? syllabus_service::get_revision($revid) : null;
            if (!$revision || (int) $revision->subjectid !== (int) $item->subjectid) {
                throw new validation_exception(['syllabusrevid' => get_string('sol:error:revision', 'local_syllabus')]);
            }
            $reason = trim($reason);
            if ($revision->status === syllabus_service::CURRENT) {
                $reason = '';
            } else if ($revision->status === syllabus_service::HISTORIC) {
                if (!self::approved_deliveries($revid)) {
                    // The context must adopt the current revision (D-014, CA-SOL-02.5).
                    throw new validation_exception(['syllabusrevid' => get_string('sol:error:noncurrent', 'local_syllabus')]);
                }
                if ($reason === '') {
                    throw new validation_exception(['noncurrentreason' => get_string('sol:error:reason', 'local_syllabus')]);
                }
                if (\core_text::strlen($reason) > self::MAX_TEXT) {
                    throw new validation_exception(['noncurrentreason' => get_string('maximumchars', '', self::MAX_TEXT)]);
                }
            } else {
                // A working revision, draft or pending, is never fixed (RN-SOL-02, CA-SOL-02.3).
                throw new validation_exception(['syllabusrevid' => get_string('sol:error:working', 'local_syllabus')]);
            }
            $code = (string) $item->code;
            $previous = syllabus_service::get_revision((int) $item->syllabusrevid);
            if ($revision->letter !== $previous->letter) {
                if ((int) $request->timesent) {
                    throw new validation_exception(['syllabusrevid' => get_string('sol:error:lettersent', 'local_syllabus')]);
                }
                $active = self::active_for((int) $item->subjectid, (string) $revision->letter, (int) $request->id);
                if ($active) {
                    throw new validation_exception(['syllabusrevid' => get_string(
                        'sol:error:active',
                        'local_syllabus',
                        $active->code
                    )]);
                }
                $code = self::next_code((string) $revision->code, (string) $revision->letter, (int) $item->id);
            }
            $transaction = $DB->start_delegated_transaction();
            $transition = self::touch($request, $userid);
            $DB->update_record(self::ITEMS, (object) [
                'id' => $item->id,
                'syllabusrevid' => $revid,
                'code' => $code,
                'noncurrentreason' => $reason === '' ? null : $reason,
                // Affected topics are logical keys of the revision: kept, and checked again by the checklist.
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(self::ENTITY, $requestid, $target->unitid, 'request_revision', $userid, $decision->capacity, [
                'revision' => syllabus_service::label($revision, (string) $revision->code),
                'code' => $code,
                'reason' => $reason === '' ? null : $reason,
            ] + $transition + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Records the contexts of use: receiving plans with the modality of use of the experience (HU-SOL-02, HU-SOL-04).
     *
     * Every participation must belong to the subject, in the approved revision of a plan that admits requests (current
     * or in transition, D-020, CA-SOL-02.2). The modality warning (D-030) is computed here for each context against the
     * authorised modalities of its programme; it never blocks the draft: the checklist asks for the justification.
     *
     * @param int $userid Academic lead.
     * @param int $requestid Request.
     * @param array $contexts Keyed by participation: modalityid (int) and justification (string).
     * @param int $seen Version of the request the form was built on.
     * @throws access_denied_exception If the user may not edit the request.
     * @throws validation_exception If a participation or modality is not admissible.
     */
    public static function set_contexts(int $userid, int $requestid, array $contexts, int $seen): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $requestid, $contexts, $seen): void {
            [$request, $item, $target, $decision] = self::require_edit($userid, $requestid, $seen);
            $admissible = self::admissible_contexts((int) $item->subjectid);
            $kept = $DB->get_fieldset_select(self::CONTEXTS, 'usemodalityid', 'requestitemid = :id', ['id' => $item->id]);
            $modalities = catalog_service::selectable(catalog_service::TYPE_MODALITY, $kept);
            $rows = [];
            $errors = [];
            foreach ($contexts as $participationid => $context) {
                $participationid = (int) $participationid;
                if (!isset($admissible[$participationid])) {
                    $errors['contexts'] = get_string('sol:error:context', 'local_syllabus');
                    continue;
                }
                $modalityid = (int) ($context['modalityid'] ?? 0);
                if ($modalityid && !isset($modalities[$modalityid])) {
                    $errors['contexts'] = get_string('sol:error:modality', 'local_syllabus');
                    continue;
                }
                $justification = trim((string) ($context['justification'] ?? ''));
                if (\core_text::strlen($justification) > self::MAX_TEXT) {
                    $errors['contexts'] = get_string('maximumchars', '', self::MAX_TEXT);
                }
                $warning = $modalityid ? self::modality_warning($admissible[$participationid], $modalityid) : null;
                $rows[] = (object) [
                    'requestitemid' => (int) $item->id,
                    'participationid' => $participationid,
                    'usemodalityid' => $modalityid,
                    'modalitywarning' => $warning ? 1 : 0,
                    'justification' => $justification === '' ? null : $justification,
                ];
            }
            validation_exception::throw_if($errors);
            $transaction = $DB->start_delegated_transaction();
            $transition = self::touch($request, $userid);
            $DB->delete_records(self::CONTEXTS, ['requestitemid' => $item->id]);
            if ($rows) {
                $DB->insert_records(self::CONTEXTS, $rows);
            }
            recorder::record(self::ENTITY, $requestid, $target->unitid, 'request_contexts', $userid, $decision->capacity, [
                'contexts' => array_map(fn(\stdClass $row): array => [
                    'plan' => (string) $admissible[$row->participationid]->plancode,
                    'modalityid' => (int) $row->usemodalityid,
                    'warning' => (int) $row->modalitywarning,
                    'justification' => $row->justification,
                ], $rows),
            ] + $transition + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Cancels a request in preparation, with a reason; the history stays and a new request may be opened (D-062 e).
     *
     * @param int $userid Academic lead.
     * @param int $requestid Request.
     * @param string $reason Reason, required.
     * @param int $seen Version of the request the page was built on.
     * @throws access_denied_exception If the user may not cancel the request.
     * @throws validation_exception If the reason is empty or the request changed meanwhile.
     */
    public static function cancel(int $userid, int $requestid, string $reason, int $seen): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $requestid, $reason, $seen): void {
            $target = permission_service::require_access_by_id($userid, action::REQUEST_CANCEL, target::REQUEST, $requestid);
            $decision = permission_service::require_access($userid, action::REQUEST_CANCEL, $target);
            $reason = trim($reason);
            if ($reason === '') {
                throw new validation_exception(['reason' => get_string('sol:error:reason', 'local_syllabus')]);
            }
            if (\core_text::strlen($reason) > self::MAX_TEXT) {
                throw new validation_exception(['reason' => get_string('maximumchars', '', self::MAX_TEXT)]);
            }
            $request = self::get($requestid);
            if ((int) $request->lockversion !== $seen) {
                throw new validation_exception(['lockversion' => get_string('sol:error:changed', 'local_syllabus')]);
            }
            $item = self::item($requestid);
            $transaction = $DB->start_delegated_transaction();
            self::touch($request, $userid, ['status' => self::CANCELLED]);
            recorder::record(self::ENTITY, $requestid, $target->unitid, 'request_cancel', $userid, $decision->capacity, [
                'code' => (string) $item->code,
                'from' => (string) $request->status,
                'to' => self::CANCELLED,
                'reason' => $reason,
            ] + $decision->history_details());
            $transaction->allow_commit();
            \local_syllabus\event\request_cancelled::create_from_item($request, $item, $userid)->trigger();
        });
    }

    /**
     * Requires the edition of a request received by id, with the version seen.
     *
     * @param int $userid User who acts.
     * @param int $requestid Request.
     * @param int $seen Version seen.
     * @return array{0: \stdClass, 1: \stdClass, 2: target, 3: decision} Request, item, target and allowed decision.
     * @throws access_denied_exception If the user may not edit the request.
     * @throws validation_exception If the request changed meanwhile.
     */
    public static function require_edit(int $userid, int $requestid, int $seen): array {
        $target = permission_service::require_access_by_id($userid, action::REQUEST_EDIT, target::REQUEST, $requestid);
        $decision = permission_service::require_access($userid, action::REQUEST_EDIT, $target);
        $request = self::get($requestid);
        if ((int) $request->lockversion !== $seen) {
            throw new validation_exception(['lockversion' => get_string('sol:error:changed', 'local_syllabus')]);
        }
        return [$request, self::item($requestid), $target, $decision];
    }

    /**
     * Requires the reading of a request received by id.
     *
     * @param int $userid User who reads.
     * @param int $requestid Request.
     * @return target
     * @throws access_denied_exception If the request is missing or the user may not read it.
     */
    public static function require_view(int $userid, int $requestid): target {
        return permission_service::require_access_by_id($userid, action::REQUEST_VIEW, target::REQUEST, $requestid);
    }

    /**
     * A request.
     *
     * @param int $requestid Request.
     * @return \stdClass
     */
    public static function get(int $requestid): \stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $requestid], '*', MUST_EXIST);
    }

    /**
     * The item of a request of one subject (the MVP has no grouped requests).
     *
     * @param int $requestid Request.
     * @return \stdClass
     */
    public static function item(int $requestid): \stdClass {
        global $DB;
        $items = $DB->get_records(self::ITEMS, ['requestid' => $requestid], 'id', '*', 0, 1);
        if (!$items) {
            throw new \coding_exception('Request without item: ' . $requestid);
        }
        return reset($items);
    }

    /**
     * Contexts of use of an item, with their plan, programme, participation and modality.
     *
     * @param int $itemid Item.
     * @return \stdClass[] Keyed by participation id.
     */
    public static function contexts(int $itemid): array {
        global $DB;
        $sql = "SELECT c.participationid, c.id, c.usemodalityid, c.modalitywarning, c.justification, p.id AS planid,
                       p.code AS plancode, p.name AS planname, p.classification, p.verification, p.unitid AS programid,
                       u.code AS programcode, u.name AS programname, u.unittype AS programtype, pa.adoptedrevid,
                       m.name AS modalityname, m.code AS modalitycode
                  FROM {" . self::CONTEXTS . "} c
                  JOIN {local_syllabus_participation} pa ON pa.id = c.participationid
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
             LEFT JOIN {local_syllabus_catalog_item} m ON m.id = c.usemodalityid
                 WHERE c.requestitemid = :itemid
              ORDER BY u.code, p.code";
        return $DB->get_records_sql($sql, ['itemid' => $itemid]);
    }

    /**
     * Participations of a subject that may be a context of use: in the approved revision of a plan that is current or in
     * transition (D-020, RN-SOL-01). A historic plan is left out (CA-SOL-02.2).
     *
     * @param int $subjectid Subject.
     * @return \stdClass[] Keyed by participation id: planid, plancode, planname, classification, verification,
     *                     programid, programcode, programname and programtype.
     */
    public static function admissible_contexts(int $subjectid): array {
        global $DB;
        [$classes, $params] = $DB->get_in_or_equal(plan_service::OPERATIONS[plan_service::OP_REQUEST], SQL_PARAMS_NAMED, 'cl');
        $sql = "SELECT pa.id, p.id AS planid, p.code AS plancode, p.name AS planname, p.classification, p.verification,
                       u.id AS programid, u.code AS programcode, u.name AS programname, u.unittype AS programtype
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_unit} u ON u.id = p.unitid
                 WHERE pa.subjectid = :subjectid AND p.classification {$classes}
                       AND " . participation_service::in_revision_sql('pa', [plan_service::APPROVED]) . "
              ORDER BY u.code, p.code";
        return $DB->get_records_sql($sql, ['subjectid' => $subjectid] + $params);
    }

    /**
     * Warning of D-030: a use with a virtual component in a programme that has no authorised modality with one.
     *
     * Only formal programmes have authorised modalities (D-042): departments and continuing programmes never warn
     * (CA-SOL-04.9). The use is allowed when the programme authorises that very modality, or a virtual one, or a hybrid
     * one with a virtual component (CA-SOL-04.5, 04.6).
     *
     * @param \stdClass $context Admissible context with programid and programtype.
     * @param int $modalityid Modality of use.
     * @return string|null Names of the authorised modalities of the programme when it warns, null otherwise.
     */
    public static function modality_warning(\stdClass $context, int $modalityid): ?string {
        if ($context->programtype !== unit_service::TYPE_PROGRAM) {
            return null;
        }
        $codes = self::modality_codes();
        $virtual = [catalog_service::MODALITY_VIRTUAL, catalog_service::MODALITY_HYBRID];
        if (!in_array($codes[$modalityid] ?? '', $virtual, true)) {
            return null;
        }
        $authorised = [];
        foreach (unit_service::load_offers((int) $context->programid) as $offer) {
            $authorised[] = (int) $offer['modalityid'];
            if (($codes[(int) $offer['modalityid']] ?? '') === catalog_service::MODALITY_HYBRID) {
                $authorised = array_merge($authorised, array_map('intval', $offer['components']));
            }
        }
        $authorised = array_unique($authorised);
        if (in_array($modalityid, $authorised, true)) {
            return null;
        }
        foreach ($authorised as $id) {
            if (($codes[$id] ?? '') === catalog_service::MODALITY_VIRTUAL) {
                return null;
            }
        }
        return self::modality_names($authorised);
    }

    /**
     * Names of some modalities, separated by commas, for the text of the warning.
     *
     * @param int[] $ids Modalities.
     * @return string
     */
    public static function modality_names(array $ids): string {
        global $DB;
        if (!$ids) {
            return '';
        }
        $names = $DB->get_records_list('local_syllabus_catalog_item', 'id', $ids, 'name', 'id, name');
        // Plain text, escaped once where it is shown.
        return implode(', ', array_map(
            fn(\stdClass $item): string => format_string($item->name, true, ['escape' => false]),
            $names
        ));
    }

    /**
     * Approved deliveries on a revision, newest first.
     *
     * @param int $revid Revision.
     * @return \stdClass[] Keyed by id: scope.
     */
    public static function approved_deliveries(int $revid): array {
        global $DB;
        return $DB->get_records(
            delivery_service::TABLE,
            ['syllabusrevid' => $revid, 'status' => delivery_service::APPROVED],
            'id DESC',
            'id, scope'
        );
    }

    /**
     * The active request of a subject and curricular version, if any (D-062 e).
     *
     * @param int $subjectid Subject.
     * @param string $letter Curricular version.
     * @param int $exceptid Request left out.
     * @return \stdClass|null Item with requestid, code and status.
     */
    public static function active_for(int $subjectid, string $letter, int $exceptid = 0): ?\stdClass {
        global $DB;
        [$states, $params] = $DB->get_in_or_equal(self::ACTIVE, SQL_PARAMS_NAMED, 'st');
        $sql = "SELECT i.id, i.requestid, i.code, r.status
                  FROM {" . self::ITEMS . "} i
                  JOIN {" . self::TABLE . "} r ON r.id = i.requestid
                  JOIN {" . syllabus_service::REVISIONS . "} v ON v.id = i.syllabusrevid
                 WHERE i.subjectid = :subjectid AND v.letter = :letter AND r.status {$states} AND r.id <> :exceptid";
        $records = $DB->get_records_sql($sql, ['subjectid' => $subjectid, 'letter' => $letter, 'exceptid' => $exceptid]
            + $params, 0, 1);
        return $records ? reset($records) : null;
    }

    /** @var string State of the exception: granted and waiting for the submission it covers (D-029, D-088 f). */
    public const EXCEPTION_GRANTED = 'granted';

    /** @var string State of the exception: the request was sent using it. */
    public const EXCEPTION_USED = 'used';

    /**
     * State of the manual exception of a request, to show its mark only while it is true (AG-38).
     *
     * An exception serves one submission (D-088 f). From its grant on a draft until the request is sent it is «granted»;
     * the request that was sent using it is «used»; after a return and a correction the exception no longer holds and
     * nothing is marked, even if the record still keeps the data of the last one.
     *
     * @param \stdClass $request Request with status and exceptionby.
     * @return string EXCEPTION_GRANTED, EXCEPTION_USED or an empty string.
     */
    public static function exception_state(\stdClass $request): string {
        global $DB;
        if (!(int) $request->exceptionby) {
            return '';
        }
        $last = $DB->get_records_select(
            'local_syllabus_history',
            "entitytype = :entity AND entityid = :id AND action IN ('request_exception', 'request_send', 'request_resend')",
            ['entity' => self::ENTITY, 'id' => $request->id],
            'id DESC',
            'id, action',
            0,
            1
        );
        $last = reset($last);
        if (!$last) {
            return '';
        }
        if ($last->action === 'request_exception') {
            return in_array($request->status, [self::DRAFT, self::RETURNED], true) ? self::EXCEPTION_GRANTED : '';
        }
        return in_array($request->status, [self::SENT, self::ADMITTED, self::CANCELLED], true) ? self::EXCEPTION_USED : '';
    }

    /**
     * Requests of a subject, newest first, with their item and code.
     *
     * @param int $subjectid Subject.
     * @return \stdClass[] Keyed by request id.
     */
    public static function for_subject(int $subjectid): array {
        global $DB;
        $sql = "SELECT r.id, r.status, r.interventiontype, r.timesent, r.timecreated, r.exceptionby, i.id AS itemid,
                       i.code, i.syllabusrevid
                  FROM {" . self::TABLE . "} r
                  JOIN {" . self::ITEMS . "} i ON i.requestid = r.id
                 WHERE i.subjectid = :subjectid
              ORDER BY r.id DESC";
        return $DB->get_records_sql($sql, ['subjectid' => $subjectid], 0, 200);
    }

    /**
     * Code of the project in CREA for a subject and version (D-062): 10401B, then 10401B-2, 10401B-3…
     *
     * Called under the lock: the unique index on the code guards against any race left.
     *
     * @param string $subjectcode Code of the subject.
     * @param string $letter Curricular version.
     * @param int $exceptitemid Item left out (when the letter of a draft changes).
     * @return string
     */
    public static function next_code(string $subjectcode, string $letter, int $exceptitemid = 0): string {
        global $DB;
        $base = $subjectcode . $letter;
        $like = $DB->sql_like('code', ':pattern', false, false);
        $taken = $DB->get_fieldset_select(
            self::ITEMS,
            'code',
            "(code = :base OR {$like}) AND id <> :exceptid",
            ['base' => $base, 'pattern' => $DB->sql_like_escape($base) . '-%', 'exceptid' => $exceptitemid]
        );
        if (!$taken) {
            return $base;
        }
        $highest = 1;
        foreach ($taken as $code) {
            $suffix = substr((string) $code, strlen($base) + 1);
            if ($code === $base) {
                continue;
            }
            if (ctype_digit($suffix)) {
                $highest = max($highest, (int) $suffix);
            }
        }
        return $base . '-' . ($highest + 1);
    }

    /**
     * Writes the fields of a request, raises its version and, if it was returned, brings it back to draft.
     *
     * @param \stdClass $request Request.
     * @param int $userid User who acts.
     * @param array $fields Further fields.
     * @return array The change of state for the history, from and to, when the state changes; empty otherwise
     *     (Codex S11-S12 H7).
     */
    public static function touch(\stdClass $request, int $userid, array $fields = []): array {
        global $DB;
        if ($request->status === self::RETURNED && !isset($fields['status'])) {
            $fields['status'] = self::DRAFT;
        }
        $DB->update_record(self::TABLE, (object) ($fields + [
            'id' => $request->id,
            'lockversion' => (int) $request->lockversion + 1,
            'timemodified' => institutional_clock::now(),
            'usermodified' => $userid,
        ]));
        if (!isset($fields['status']) || $fields['status'] === $request->status) {
            return [];
        }
        return ['from' => (string) $request->status, 'to' => (string) $fields['status']];
    }

    /**
     * Codes of the modalities of the catalogue, keyed by id.
     *
     * @return array<int, string>
     */
    private static function modality_codes(): array {
        global $DB;
        return array_map('strval', $DB->get_records_menu(
            'local_syllabus_catalog_item',
            ['catalogtype' => catalog_service::TYPE_MODALITY],
            '',
            'id, code'
        ));
    }

    /**
     * Values of the form, validated on the server.
     *
     * @param array $data Values received.
     * @param string $type Type of intervention.
     * @param int $revid Revision fixed, for the affected topics.
     * @return array{0: array, 1: array} Fields of the request and of the item present in the data.
     * @throws validation_exception If a value is rejected.
     */
    private static function clean(array $data, string $type, int $revid): array {
        $request = [];
        $item = [];
        $errors = [];
        foreach (['description', 'population', 'requirements'] as $field) {
            if (array_key_exists($field, $data)) {
                $request[$field] = self::text($data[$field], $field, self::MAX_TEXT, $errors);
            }
        }
        if (array_key_exists('duration', $data)) {
            $request['duration'] = self::text($data['duration'], 'duration', self::MAX_DURATION, $errors);
        }
        if (array_key_exists('desireddate', $data)) {
            $date = (int) $data['desireddate'];
            if ($date < 0) {
                $errors['desireddate'] = get_string('sol:error:date', 'local_syllabus');
            }
            $request['desireddate'] = max(0, $date);
        }
        foreach (['scope', 'nonewinputsjust', 'material', 'adaptations'] as $field) {
            if (array_key_exists($field, $data)) {
                $item[$field] = self::text($data[$field], $field, self::MAX_TEXT, $errors);
            }
        }
        foreach (['disciplinary', 'nonewinputs'] as $field) {
            if (array_key_exists($field, $data)) {
                $item[$field] = empty($data[$field]) ? 0 : 1;
            }
        }
        if (array_key_exists('topics', $data)) {
            $keys = array_values(array_unique(array_map('strval', (array) $data['topics'])));
            $finals = array_map(fn(\stdClass $topic): string => $topic->logicalkey, delivery_service::final_topics($revid));
            if (array_diff($keys, $finals)) {
                // Only final topics of the fixed revision: anything else is a forged key.
                $errors['topics'] = get_string('sol:error:topics', 'local_syllabus');
            }
            $item['topics'] = $keys ? json_encode($keys) : null;
        }
        if (!in_array($type, self::NEEDS_TOPICS, true)) {
            // Only a partial update or a didactic support declares a disciplinary change of some topics.
            if (isset($item['disciplinary'])) {
                $item['disciplinary'] = 0;
            }
        }
        validation_exception::throw_if($errors);
        return [$request, $item];
    }

    /**
     * A text received, trimmed and bounded; null when empty.
     *
     * @param mixed $value Value.
     * @param string $field Field.
     * @param int $max Longest text.
     * @param array $errors Errors, by reference.
     * @return string|null
     */
    private static function text(mixed $value, string $field, int $max, array &$errors): ?string {
        $text = trim((string) $value);
        if (\core_text::strlen($text) > $max) {
            $errors[$field] = get_string('maximumchars', '', $max);
        }
        return $text === '' ? null : $text;
    }
}
