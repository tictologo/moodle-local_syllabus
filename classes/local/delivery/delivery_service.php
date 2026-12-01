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

namespace local_syllabus\local\delivery;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Deliveries of academic inputs: start, development of the final topics and their state (HU-INS-01 to 03, 06, 14).
 *
 * A delivery is tied to the exact revision of the syllabus that was current when it started (D-014) and to its scope:
 * every final topic (full) or some of them (partial). It holds one row per final topic of the scope; a topic outside
 * the scope has no row and so cannot be written (CA-INS-03.9). The structure of topics belongs to the syllabus: a
 * delivery never creates, renames, moves or deletes topics (D-024, CA-INS-01.5).
 *
 * Every write runs under the lock of the editor (code_generator::with_lock, not reentrant), with the permission
 * evaluated at that instant: the decision engine of the submission uses the same lock, so a submission never
 * interleaves with a change of the content (ADR-005).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delivery_service {
    /** @var string Table of the deliveries. */
    public const TABLE = 'local_syllabus_delivery';

    /** @var string Table of the development of each final topic of a delivery. */
    public const TOPICS = 'local_syllabus_delivery_topic';

    /** @var string Entity type of a delivery in the history. */
    public const ENTITY = 'delivery';

    /** @var string Entity type of a topic of a delivery in the history. */
    public const ENTITY_TOPIC = 'delivery_topic';

    /** @var string File area of the images of the disciplinary development (ADR-007, item id = delivery_topic). */
    public const DEVAREA = 'topicdev';

    /** @var int Format of the fingerprint of a new submission (2: with the images of the topics, Codex S9-S10). */
    public const HASH_FORMAT = 2;

    /** @var string Scope: every final topic of the revision. */
    public const FULL = 'full';

    /** @var string Scope: some final topics of the revision (P-09, QN-INS-1). */
    public const PARTIAL = 'partial';

    /** @var string State of a delivery being written. */
    public const DRAFT = 'draft';

    /** @var string State of a delivery submitted for review. */
    public const PENDING = 'pending';

    /** @var string State of an approved delivery. */
    public const APPROVED = 'approved';

    /** @var string State of a delivery replaced by another one. */
    public const SUPERSEDED = 'superseded';

    /** @var string[] States of a delivery in progress: one per scope and revision (Q-48). */
    public const IN_PROGRESS = [self::DRAFT, self::PENDING];

    /** @var string State of a topic not yet written. */
    public const TOPIC_PENDING = 'pending';

    /** @var string State of a topic with content. */
    public const TOPIC_INPROGRESS = 'inprogress';

    /** @var string State of a topic that meets the minimums (Q-49). */
    public const TOPIC_DEVELOPED = 'developed';

    /** @var string[] Text fields of a topic, each stored apart with the format of Moodle (CA-INS-03.3). */
    public const TOPIC_FIELDS = ['guidingquestion', 'development', 'contextualization', 'example', 'application', 'absencejustif'];

    /** @var int Longest text of a field, in characters, so that a request cannot fill the database. */
    public const MAX_TEXT = 100000;

    /** @var int Most images in the disciplinary development. */
    public const MAX_DEVFILES = 20;

    /**
     * Options of the editor of the disciplinary development: images only, in the area topicdev.
     *
     * @return array
     */
    public static function editor_options(): array {
        global $CFG;
        return [
            'maxfiles' => self::MAX_DEVFILES,
            'maxbytes' => (int) $CFG->maxbytes,
            'subdirs' => 0,
            'accepted_types' => ['web_image'],
            'context' => \core\context\system::instance(),
        ];
    }

    /**
     * Final topics of a revision, in the order of the tree, with their number (1.1, 1.2, 2.1…).
     *
     * @param int $revid Revision of the syllabus, already authorised.
     * @return array<int, \stdClass> Topics keyed by id, with number, title and logicalkey.
     */
    public static function final_topics(int $revid): array {
        $numbers = [];
        $counters = [];
        $finals = [];
        foreach (item_service::topic_tree($revid) as $topic) {
            $depth = (int) $topic->depth;
            $counters = array_slice($counters, 0, $depth + 1);
            $counters[$depth] = ($counters[$depth] ?? 0) + 1;
            $numbers[(int) $topic->id] = implode('.', $counters);
            if ($topic->final) {
                $finals[(int) $topic->id] = (object) [
                    'id' => (int) $topic->id,
                    'number' => $numbers[(int) $topic->id],
                    'title' => (string) $topic->title,
                    'logicalkey' => (string) $topic->logicalkey,
                ];
            }
        }
        return $finals;
    }

    /**
     * Starts a delivery on the current revision of the syllabus of a subject (HU-INS-01).
     *
     * Only the academic lead of the owner unit, with the authority at the instant, starts it (QN-INS-7, D-001, D-078).
     * The revision sent by the page must be the current one: a historic one is refused (D-014, CA-INS-01.2). A delivery
     * in progress on the same revision that shares any final topic blocks a second one (Q-48, CA-INS-01 E2).
     *
     * @param int $userid Academic lead.
     * @param int $subjectid Subject.
     * @param int $revid Revision the user saw as current.
     * @param string $scope full or partial.
     * @param int[] $topicids Final topics of a partial scope; ignored for a full one.
     * @return int Delivery.
     * @throws access_denied_exception If the subject is missing or the user may not start a delivery.
     * @throws validation_exception If the revision is not current, the scope is wrong or a delivery is in progress.
     */
    public static function start(int $userid, int $subjectid, int $revid, string $scope, array $topicids = []): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $subjectid, $revid, $scope, $topicids): int {
            $target = permission_service::require_access_by_id($userid, action::DELIVERY_START, target::SUBJECT, $subjectid);
            $decision = permission_service::require_access($userid, action::DELIVERY_START, $target);
            $syllabus = syllabus_service::for_subject($subjectid);
            $current = $syllabus ? (int) $syllabus->currentrevid : 0;
            if (!$current) {
                // Without a current revision there is nothing to deliver for (CA-INS-01.3).
                throw new validation_exception(['revid' => get_string('ins:error:nocurrent', 'local_syllabus')]);
            }
            if ($revid !== $current) {
                throw new validation_exception(['revid' => get_string('ins:error:notcurrent', 'local_syllabus')]);
            }
            $finals = self::final_topics($current);
            if (!$finals) {
                throw new validation_exception(['scope' => get_string('ins:error:notopics', 'local_syllabus')]);
            }
            if ($scope === self::FULL) {
                $chosen = array_keys($finals);
            } else if ($scope === self::PARTIAL) {
                $chosen = array_values(array_unique(array_map('intval', $topicids)));
                if (!$chosen) {
                    throw new validation_exception(['topics' => get_string('ins:error:partialempty', 'local_syllabus')]);
                }
                if (array_diff($chosen, array_keys($finals))) {
                    // Only final topics of this very revision (CA-INS-01.4): anything else is a forged id.
                    throw new validation_exception(['topics' => get_string('ins:error:notfinal', 'local_syllabus')]);
                }
                if (count($chosen) === count($finals)) {
                    // Every final topic is the full scope: never presented as partial.
                    $scope = self::FULL;
                }
            } else {
                throw new validation_exception(['scope' => get_string('ins:error:scope', 'local_syllabus')]);
            }
            $overlap = self::in_progress_overlap($current, $chosen);
            if ($overlap) {
                throw new validation_exception(['scope' => get_string('ins:error:duplicate', 'local_syllabus', $overlap)]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $deliveryid = (int) $DB->insert_record(self::TABLE, (object) [
                'subjectid' => $subjectid,
                'syllabusrevid' => $current,
                'scope' => $scope,
                'status' => self::DRAFT,
                'originid' => 0,
                'lockversion' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            $rows = [];
            foreach ($chosen as $topicid) {
                $rows[] = (object) [
                    'deliveryid' => $deliveryid,
                    'topicid' => $topicid,
                    'status' => self::TOPIC_PENDING,
                    'textformat' => FORMAT_HTML,
                    'lockversion' => 0,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'usermodified' => $userid,
                ];
            }
            $DB->insert_records(self::TOPICS, $rows);
            $revision = syllabus_service::get_revision($current);
            recorder::record(self::ENTITY, $deliveryid, $target->unitid, 'delivery_start', $userid, $decision->capacity, [
                'subjectid' => $subjectid,
                'revision' => syllabus_service::label($revision, (string) $revision->code),
                'scope' => $scope,
                'topics' => array_map(fn(int $id): string => $finals[$id]->number, $chosen),
            ] + $decision->history_details());
            $transaction->allow_commit();
            return $deliveryid;
        });
    }

    /**
     * Numbers of the final topics that a delivery in progress on the revision already covers.
     *
     * @param int $revid Revision.
     * @param int[] $topicids Topics asked for.
     * @param int $exceptid Delivery left out of the check, 0 for none.
     * @return string Numbers separated by commas; empty when none overlaps.
     */
    public static function in_progress_overlap(int $revid, array $topicids, int $exceptid = 0): string {
        global $DB;
        [$states, $params] = $DB->get_in_or_equal(self::IN_PROGRESS, SQL_PARAMS_NAMED, 'st');
        [$topics, $tparams] = $DB->get_in_or_equal($topicids, SQL_PARAMS_NAMED, 'tp');
        $sql = "SELECT DISTINCT t.topicid
                  FROM {" . self::TOPICS . "} t
                  JOIN {" . self::TABLE . "} d ON d.id = t.deliveryid
                 WHERE d.syllabusrevid = :revid AND d.status {$states} AND t.topicid {$topics} AND d.id <> :exceptid";
        $taken = $DB->get_fieldset_sql($sql, ['revid' => $revid, 'exceptid' => $exceptid] + $params + $tparams);
        if (!$taken) {
            return '';
        }
        $finals = self::final_topics($revid);
        $numbers = array_map(fn($id): string => $finals[(int) $id]->number ?? (string) $id, $taken);
        sort($numbers, SORT_NATURAL);
        return implode(', ', $numbers);
    }

    /**
     * A delivery with its subject, owner unit and syllabus revision.
     *
     * @param int $deliveryid Delivery, already authorised.
     * @return \stdClass Delivery fields plus code, subjectname, unitid, unittype, letter, revnum, revstatus, syllabusid
     *                   and currentrevid.
     */
    public static function get(int $deliveryid): \stdClass {
        global $DB;
        $sql = "SELECT d.*, s.code, s.name AS subjectname, s.unitid, u.unittype, r.letter, r.revnum, r.status AS revstatus,
                       r.syllabusid, y.currentrevid
                  FROM {" . self::TABLE . "} d
                  JOIN {local_syllabus_subject} s ON s.id = d.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                  JOIN {local_syllabus_syllabus_rev} r ON r.id = d.syllabusrevid
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                 WHERE d.id = :id";
        return $DB->get_record_sql($sql, ['id' => $deliveryid], MUST_EXIST);
    }

    /**
     * Deliveries of a subject, newest first, with their revision and progress.
     *
     * @param int $subjectid Subject, already authorised.
     * @param int $from Offset of the page (Codex S9-S10, H8).
     * @param int $num Deliveries of the page, 0 for all.
     * @return \stdClass[] Deliveries with letter, revnum, currentrevid, developed and total.
     */
    public static function for_subject(int $subjectid, int $from = 0, int $num = 0): array {
        global $DB;
        $sql = "SELECT d.id, d.syllabusrevid, d.scope, d.status, d.timecreated, d.timemodified, r.letter, r.revnum,
                       y.currentrevid,
                       (SELECT COUNT(1) FROM {" . self::TOPICS . "} t WHERE t.deliveryid = d.id) AS total,
                       (SELECT COUNT(1) FROM {" . self::TOPICS . "} t
                         WHERE t.deliveryid = d.id AND t.status = :developed) AS developed
                  FROM {" . self::TABLE . "} d
                  JOIN {local_syllabus_syllabus_rev} r ON r.id = d.syllabusrevid
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                 WHERE d.subjectid = :subjectid
              ORDER BY d.timecreated DESC, d.id DESC";
        return array_values($DB->get_records_sql(
            $sql,
            ['subjectid' => $subjectid, 'developed' => self::TOPIC_DEVELOPED],
            $from,
            $num
        ));
    }

    /**
     * Topics of a delivery in the order of the tree, with their number and title; without the long texts (BD-03).
     *
     * @param int $deliveryid Delivery, already authorised.
     * @param int $revid Revision of the delivery.
     * @return array<int, \stdClass> Rows of delivery_topic keyed by id, with number and title.
     */
    public static function topics(int $deliveryid, int $revid): array {
        global $DB;
        $rows = $DB->get_records(
            self::TOPICS,
            ['deliveryid' => $deliveryid],
            '',
            'id, topicid, status, needsreview, lockversion, timemodified'
        );
        $bytopic = [];
        foreach ($rows as $row) {
            $bytopic[(int) $row->topicid] = $row;
        }
        $ordered = [];
        foreach (self::final_topics($revid) as $topicid => $topic) {
            if (isset($bytopic[$topicid])) {
                $row = $bytopic[$topicid];
                $row->number = $topic->number;
                $row->title = $topic->title;
                $ordered[(int) $row->id] = $row;
            }
        }
        return $ordered;
    }

    /**
     * Progress of the elaboration over the real scope: developed topics and total (CA-INS-06.5).
     *
     * @param int $deliveryid Delivery.
     * @return array{developed: int, total: int, percent: int}
     */
    public static function progress(int $deliveryid): array {
        global $DB;
        $total = $DB->count_records(self::TOPICS, ['deliveryid' => $deliveryid]);
        $developed = $DB->count_records(self::TOPICS, ['deliveryid' => $deliveryid, 'status' => self::TOPIC_DEVELOPED]);
        return ['developed' => $developed, 'total' => $total, 'percent' => self::percent($developed, $total)];
    }

    /**
     * Rounded percentage, 0 when there is nothing to count.
     *
     * @param int $part Part.
     * @param int $total Total.
     * @return int
     */
    public static function percent(int $part, int $total): int {
        return $total > 0 ? (int) round(100 * $part / $total) : 0;
    }

    /**
     * Loads a topic of a delivery received by id, or denies it as not found (CA-GEN-02.4).
     *
     * @param int $userid User who acts.
     * @param int $deliverytopicid Topic of the delivery.
     * @param string $action Attempted action, for the trace.
     * @return \stdClass The row, with every field.
     * @throws access_denied_exception If it does not exist.
     */
    public static function load_topic(int $userid, int $deliverytopicid, string $action): \stdClass {
        global $DB;
        $row = $DB->get_record(self::TOPICS, ['id' => $deliverytopicid]);
        if (!$row) {
            permission_service::deny_not_found($userid, $action, self::ENTITY_TOPIC, $deliverytopicid);
        }
        return $row;
    }

    /**
     * Requires the edition of a delivery: the inputs collaborator of the subject, or the academic lead when the subject
     * has no current inputs collaborator (D-060), always on a draft (RN-APR-10, CA-INS-03.8).
     *
     * @param int $userid User who acts.
     * @param int $deliveryid Delivery.
     * @return array{0: target, 1: decision}
     * @throws access_denied_exception If the delivery is missing, is not a draft or the user may not edit it.
     */
    public static function require_edit(int $userid, int $deliveryid): array {
        $target = permission_service::require_access_by_id($userid, action::DELIVERY_EDIT, target::DELIVERY, $deliveryid);
        $decision = permission_service::require_access($userid, action::DELIVERY_EDIT, $target);
        if ($target->status !== self::DRAFT) {
            // The matrix already allows drafts only: this guards any caller that skips it.
            throw new access_denied_exception();
        }
        return [$target, $decision];
    }

    /**
     * Requires the reading of a delivery received by id.
     *
     * @param int $userid User who acts.
     * @param int $deliveryid Delivery.
     * @return target
     * @throws access_denied_exception If the delivery is missing or the user may not read it (CA-INS-14).
     */
    public static function require_view(int $userid, int $deliveryid): target {
        return permission_service::require_access_by_id($userid, action::DELIVERY_VIEW, target::DELIVERY, $deliveryid);
    }

    /**
     * The File API moves the draft area of the session user: a draft is accepted only from that same user.
     *
     * @param int $userid User the service acts for.
     * @throws \coding_exception If the draft would belong to another user than the one authorised.
     */
    public static function require_own_draft(int $userid): void {
        global $USER;
        if ((int) $USER->id !== $userid) {
            throw new \coding_exception('A draft area is saved only for the session user.');
        }
    }

    /**
     * Whether every file of a draft area of the user is a raster image (no SVG, no HTML, no other type).
     *
     * @param int $userid User.
     * @param int $draftitemid Draft area.
     * @return bool
     */
    public static function draft_only_images(int $userid, int $draftitemid): bool {
        $context = \core\context\user::instance($userid);
        $files = get_file_storage()->get_area_files($context->id, 'user', 'draft', $draftitemid, 'id', false);
        foreach ($files as $file) {
            $mimetype = (string) $file->get_mimetype();
            if (!file_mimetype_in_typegroup($mimetype, 'web_image') || $mimetype === 'image/svg+xml') {
                return false;
            }
        }
        return true;
    }

    /**
     * Saves the development of a final topic, partial or complete (HU-INS-03, CA-INS-03.2, 03.7).
     *
     * The six texts are kept apart with the format of Moodle (CA-INS-03.3); nothing is required to save. The version
     * seen must be the stored one: a stale save is refused and the first one kept (CA-INS-03.7). The first save with
     * some content moves the topic to in progress; any change of a developed topic moves it back (CA-INS-06.1, 06.4).
     * The images of the disciplinary development go from the draft area of the user to the area topicdev.
     *
     * @param int $userid Inputs collaborator, or academic lead without one.
     * @param int $deliverytopicid Topic of the delivery.
     * @param array $data Texts keyed by TOPIC_FIELDS; optional textformat and developmentdraft (draft item id).
     * @param int $seen Version of the topic the user loaded.
     * @return bool Whether something changed.
     * @throws access_denied_exception If the topic is missing or the user may not edit the delivery.
     * @throws validation_exception If a text is too long, a file of the draft is not an image or the version is stale.
     */
    public static function save_topic(int $userid, int $deliverytopicid, array $data, int $seen): bool {
        global $DB;
        $row = self::load_topic($userid, $deliverytopicid, action::DELIVERY_EDIT);
        return code_generator::with_lock(function () use ($DB, $userid, $deliverytopicid, $row, $data, $seen): bool {
            [$target, $decision] = self::require_edit($userid, (int) $row->deliveryid);
            $row = $DB->get_record(self::TOPICS, ['id' => $deliverytopicid], '*', MUST_EXIST);
            if ((int) $row->lockversion !== $seen) {
                throw new validation_exception(['lockversion' => get_string('ins:error:stale', 'local_syllabus')]);
            }
            $values = [];
            $errors = [];
            foreach (self::TOPIC_FIELDS as $field) {
                if (!array_key_exists($field, $data)) {
                    continue;
                }
                $text = trim((string) $data[$field]);
                if (\core_text::strlen($text) > self::MAX_TEXT) {
                    $errors[$field] = get_string('ins:error:toolong', 'local_syllabus', self::MAX_TEXT);
                    continue;
                }
                $values[$field] = $text === '' ? null : $text;
            }
            $draft = (int) ($data['developmentdraft'] ?? 0);
            if ($draft) {
                self::require_own_draft($userid);
                if (!self::draft_only_images($userid, $draft)) {
                    // The link picker of the editor accepts any file: only raster images reach the area topicdev.
                    $errors['development'] = get_string('ins:error:imagesonly', 'local_syllabus');
                }
            }
            validation_exception::throw_if($errors);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $imagesbefore = self::image_manifests((int) $row->deliveryid, $deliverytopicid);
            if ($draft) {
                // The editor sends the images by draft links: they become @@PLUGINFILE@@ links of the area topicdev
                // before comparing, so that an unchanged text is not taken as a change.
                $saved = file_save_draft_area_files(
                    $draft,
                    \core\context\system::instance()->id,
                    'local_syllabus',
                    self::DEVAREA,
                    $deliverytopicid,
                    self::editor_options(),
                    (string) ($values['development'] ?? $row->development)
                );
                $saved = trim((string) $saved);
                $values['development'] = $saved === '' ? null : $saved;
            }
            $changed = [];
            foreach ($values as $field => $value) {
                if ((string) $row->$field !== (string) $value) {
                    $changed[] = $field;
                }
            }
            // An image replaced or removed with the same text is an edit too (review of Codex S9-S10, finding 1).
            if ($draft && $imagesbefore !== self::image_manifests((int) $row->deliveryid, $deliverytopicid)) {
                $changed[] = 'images';
            }
            if (!$changed) {
                $transaction->allow_commit();
                return false;
            }
            $merged = array_merge((array) $row, $values);
            $status = self::has_content((object) $merged) || $row->status !== self::TOPIC_PENDING
                ? self::TOPIC_INPROGRESS : self::TOPIC_PENDING;
            $DB->update_record(self::TOPICS, (object) ([
                'id' => $deliverytopicid,
                'status' => $status,
                'textformat' => FORMAT_HTML,
                'lockversion' => (int) $row->lockversion + 1,
                'timemodified' => $now,
                'usermodified' => $userid,
            ] + $values));
            self::touch((int) $row->deliveryid, $userid);
            recorder::record(
                self::ENTITY,
                (int) $row->deliveryid,
                $target->unitid,
                'delivery_topic_save',
                $userid,
                $decision->capacity,
                [
                    'deliverytopicid' => $deliverytopicid,
                    'fields' => $changed,
                    'from' => $row->status,
                    'to' => $status,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
            return true;
        });
    }

    /**
     * Marks a topic as developed when it meets the minimums (HU-INS-06, CA-INS-06.2, 06.3).
     *
     * @param int $userid Inputs collaborator, or academic lead without one.
     * @param int $deliverytopicid Topic of the delivery.
     * @throws access_denied_exception If the topic is missing or the user may not edit the delivery (CA-INS-06.7).
     * @throws validation_exception Listing the minimums that are missing.
     */
    public static function mark_developed(int $userid, int $deliverytopicid): void {
        global $DB;
        $row = self::load_topic($userid, $deliverytopicid, action::DELIVERY_EDIT);
        code_generator::with_lock(function () use ($DB, $userid, $deliverytopicid, $row): void {
            [$target, $decision] = self::require_edit($userid, (int) $row->deliveryid);
            $row = $DB->get_record(self::TOPICS, ['id' => $deliverytopicid], '*', MUST_EXIST);
            if ($row->status === self::TOPIC_DEVELOPED) {
                return;
            }
            $missing = self::missing_minimums($row);
            if ($missing) {
                $names = array_map(fn(string $m): string => get_string('ins:min:' . $m, 'local_syllabus'), $missing);
                throw new validation_exception(['minimums' => get_string(
                    'ins:error:minimums',
                    'local_syllabus',
                    implode('; ', $names)
                )]);
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TOPICS, (object) [
                'id' => $deliverytopicid,
                'status' => self::TOPIC_DEVELOPED,
                'lockversion' => (int) $row->lockversion + 1,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            self::touch((int) $row->deliveryid, $userid);
            recorder::record(
                self::ENTITY,
                (int) $row->deliveryid,
                $target->unitid,
                'delivery_topic_developed',
                $userid,
                $decision->capacity,
                ['deliverytopicid' => $deliverytopicid] + $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Minimums of a developed topic that are missing: guiding question, disciplinary development, and an example or an
     * application or the justification of their absence (Q-49, CA-INS-06.2). No length is required (RN-INS-19).
     *
     * @param \stdClass $row Topic of the delivery with its texts.
     * @return string[] Keys among guidingquestion, development and example.
     */
    public static function missing_minimums(\stdClass $row): array {
        $missing = [];
        if (!self::filled($row->guidingquestion ?? null)) {
            $missing[] = 'guidingquestion';
        }
        if (!self::filled($row->development ?? null)) {
            $missing[] = 'development';
        }
        $applied = self::filled($row->example ?? null) || self::filled($row->application ?? null);
        if (!$applied && !self::filled($row->absencejustif ?? null)) {
            $missing[] = 'example';
        }
        return $missing;
    }

    /**
     * Whether a topic has any content.
     *
     * @param \stdClass $row Topic with its texts.
     * @return bool
     */
    private static function has_content(\stdClass $row): bool {
        foreach (self::TOPIC_FIELDS as $field) {
            if (self::filled($row->$field ?? null)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Whether a text of the editor says something: an empty paragraph or spaces are not content; an image is.
     *
     * @param string|null $text Text in HTML.
     * @return bool
     */
    public static function filled(?string $text): bool {
        if ($text === null) {
            return false;
        }
        $plain = trim(str_replace("\xc2\xa0", ' ', html_entity_decode(strip_tags($text, '<img>'), ENT_QUOTES, 'UTF-8')));
        return $plain !== '';
    }

    /**
     * Moves developed topics back to in progress after a change of their resources or sources (CA-INS-06.4).
     *
     * Call it inside the transaction of the change.
     *
     * @param int[] $deliverytopicids Topics touched.
     * @param int $userid Author of the change.
     */
    public static function reopen(array $deliverytopicids, int $userid): void {
        global $DB;
        if (!$deliverytopicids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values(array_unique($deliverytopicids)), SQL_PARAMS_NAMED);
        $DB->execute(
            "UPDATE {" . self::TOPICS . "}
                SET status = :inprogress, lockversion = lockversion + 1, timemodified = :now, usermodified = :userid
              WHERE status = :developed AND id {$insql}",
            ['inprogress' => self::TOPIC_INPROGRESS, 'developed' => self::TOPIC_DEVELOPED,
                'now' => institutional_clock::now(), 'userid' => $userid] + $params
        );
    }

    /**
     * Records a change of a delivery: modification time, author and optimistic version.
     *
     * Call it inside the transaction of the change; the decision engine compares the version the decider saw.
     *
     * @param int $deliveryid Delivery.
     * @param int $userid Author of the change.
     */
    public static function touch(int $deliveryid, int $userid): void {
        global $DB;
        $DB->execute(
            'UPDATE {' . self::TABLE . '} SET lockversion = lockversion + 1, timemodified = :now, usermodified = :userid
              WHERE id = :id',
            ['now' => institutional_clock::now(), 'userid' => $userid, 'id' => $deliveryid]
        );
    }

    /**
     * Topics of the delivery that are not developed, by number, for the blocker of the submission (CA-INS-07.2).
     *
     * @param \stdClass $delivery Delivery with syllabusrevid.
     * @return string[] «number title» of each topic still pending or in progress.
     */
    public static function undeveloped(\stdClass $delivery): array {
        $list = [];
        foreach (self::topics((int) $delivery->id, (int) $delivery->syllabusrevid) as $topic) {
            if ($topic->status !== self::TOPIC_DEVELOPED) {
                $list[] = $topic->number . ' ' . $topic->title;
            }
        }
        return $list;
    }

    /**
     * Canonical content of a delivery, by logical keys, for the fingerprint of the submission (ADR-005).
     *
     * Format 2 adds the manifest of the images of each topic (path, name and hash of the content), so that replacing or
     * removing an image with the same text changes the fingerprint (review of Codex S9-S10, finding 1). A draft is read
     * in the current format; a submitted delivery in the format it was submitted with, unless one is given.
     *
     * @param int $deliveryid Delivery.
     * @param int|null $format Format to use, or null for the one of the delivery.
     * @return array
     */
    public static function content(int $deliveryid, ?int $format = null): array {
        global $DB;
        $delivery = $DB->get_record(self::TABLE, ['id' => $deliveryid], 'id, syllabusrevid, scope, status, hashformat', MUST_EXIST);
        $format ??= $delivery->status === self::DRAFT ? self::HASH_FORMAT : (int) $delivery->hashformat;
        $images = $format >= 2 ? self::image_manifests($deliveryid) : [];
        $keys = $DB->get_records_menu(
            item_service::TABLE,
            ['revid' => $delivery->syllabusrevid],
            '',
            'id, logicalkey'
        );
        $topics = [];
        foreach ($DB->get_records(self::TOPICS, ['deliveryid' => $deliveryid]) as $row) {
            $entry = ['status' => $row->status];
            foreach (self::TOPIC_FIELDS as $field) {
                $entry[$field] = (string) $row->$field;
            }
            if ($format >= 2) {
                $entry['images'] = $images[(int) $row->id] ?? [];
            }
            $topics[$keys[$row->topicid] ?? (string) $row->topicid] = $entry;
        }
        ksort($topics);
        return [
            'revision' => (int) $delivery->syllabusrevid,
            'scope' => $delivery->scope,
            'topics' => $topics,
            'resources' => resource_service::content($deliveryid, $keys),
            'sources' => source_service::content($deliveryid, $keys),
        ];
    }

    /**
     * Manifest of the images of one topic of a delivery, or of all of them: path and name to the hash of the content.
     *
     * @param int $deliveryid Delivery.
     * @param int|null $deliverytopicid Only this topic, or null for every topic of the delivery.
     * @return array Keyed by topic of the delivery: «path/name» => content hash, sorted.
     */
    public static function image_manifests(int $deliveryid, ?int $deliverytopicid = null): array {
        global $DB;
        $params = ['component' => 'local_syllabus', 'filearea' => self::DEVAREA, 'deliveryid' => $deliveryid,
            'contextid' => \core\context\system::instance()->id];
        $only = '';
        if ($deliverytopicid !== null) {
            $only = ' AND t.id = :topicid';
            $params['topicid'] = $deliverytopicid;
        }
        $sql = "SELECT f.id, f.itemid, f.filepath, f.filename, f.contenthash
                  FROM {files} f
                  JOIN {" . self::TOPICS . "} t ON t.id = f.itemid
                 WHERE f.component = :component AND f.filearea = :filearea AND f.contextid = :contextid
                       AND f.filename <> '.' AND t.deliveryid = :deliveryid{$only}";
        $manifests = [];
        foreach ($DB->get_records_sql($sql, $params) as $file) {
            $manifests[(int) $file->itemid][$file->filepath . $file->filename] = (string) $file->contenthash;
        }
        foreach ($manifests as &$manifest) {
            ksort($manifest);
        }
        return $manifests;
    }

    /**
     * Reference of a file fixed in the package: where it lives and the fingerprint of its bytes (Codex S11-S12 H3).
     *
     * @param \stored_file $file File of a resource or an image of a development.
     * @return array area, itemid, filepath, filename, contenthash, filesize and mimetype.
     */
    public static function pinned(\stored_file $file): array {
        return [
            'area' => $file->get_filearea(),
            'itemid' => (int) $file->get_itemid(),
            'filepath' => $file->get_filepath(),
            'filename' => $file->get_filename(),
            'contenthash' => $file->get_contenthash(),
            'filesize' => (int) $file->get_filesize(),
            'mimetype' => (string) $file->get_mimetype(),
        ];
    }

    /**
     * The images of the developments of a delivery, fixed with their fingerprints, in one query.
     *
     * @param int $deliveryid Delivery.
     * @return array Keyed by topic of the delivery: list of pinned() references, sorted by path and name.
     */
    private static function pinned_images(int $deliveryid): array {
        global $DB;
        $sql = "SELECT f.*
                  FROM {files} f
                  JOIN {" . self::TOPICS . "} t ON t.id = f.itemid
                 WHERE f.component = :component AND f.filearea = :filearea AND f.contextid = :contextid
                       AND f.filename <> '.' AND t.deliveryid = :deliveryid
              ORDER BY f.itemid, f.filepath, f.filename";
        $params = ['component' => 'local_syllabus', 'filearea' => self::DEVAREA, 'deliveryid' => $deliveryid,
            'contextid' => \core\context\system::instance()->id];
        $fs = get_file_storage();
        $images = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $images[(int) $row->itemid][] = self::pinned($fs->get_file_instance($row));
        }
        return $images;
    }

    /**
     * Inputs block of the academic package: an approved delivery with the exact revision, the scope, the developments
     * of its topics and its resources with their condition of use and authorship (HU-INS-15, contrato-virtualizacion.md
     * section 4). For the public API of the package (S11), which checks package_view first: never the tables.
     *
     * The block keeps the provenance of a formal correction (Codex S9-S10, H2; D-087, D-089): approved carries the
     * revision and fingerprint that the decision approved, corrections lists each confirmation of correspondence after
     * it (revisions, fingerprints, who and when) and syllabusrevid and contenthash are the effective ones. A consumer
     * never attributes the original approval to the content relinked. A delivery replaced later is still read for a
     * reference fixed before (HU-INS-11) when $fixed is true; a request being sent asks only approved ones.
     *
     * @param int $deliveryid Delivery.
     * @param bool $fixed Whether a reference fixed before is read, so a replaced delivery is admitted too.
     * @return array deliveryid, syllabusrevid, contenthash, code, letter, revnum, scope, partial, approved (decision id,
     *               actor, capacity, time, syllabusrevid and contenthash approved), corrections, topics (logical key,
     *               number, title, the six texts and the images fixed) and resources (name, authorship, use condition,
     *               pending verification, url, file name, the file fixed and logical keys of the topics).
     * @throws validation_exception If the delivery is not approved (CA-INS-15.4).
     */
    public static function package(int $deliveryid, bool $fixed = false): array {
        global $DB;
        $delivery = self::get($deliveryid);
        $readable = $fixed ? [self::APPROVED, self::SUPERSEDED] : [self::APPROVED];
        if (!in_array($delivery->status, $readable, true)) {
            throw new validation_exception(['status' => get_string('ins:error:notapproved', 'local_syllabus')]);
        }
        $approval = $DB->get_records_select(
            \local_syllabus\local\workflow\decision_service::TABLE,
            "targettype = 'delivery' AND targetid = :id AND action IN ('approve', 'approvewarn')",
            ['id' => $deliveryid],
            'id DESC',
            'id, actorid, capacity, contenthash, timecreated',
            0,
            1
        );
        $approval = $approval ? reset($approval) : null;
        $corrections = [];
        $approvedrev = (int) $delivery->syllabusrevid;
        // The corrections are the relinks after the approval in the sequence of the history, not by the second: a relink
        // of the draft in the same second as the approval is not a correction of it (Codex S11-S12, residual of H2 of
        // S9-S10). Without the entry of the approval in the history, the time of the decision is the bound.
        $approvalentry = $DB->get_records_select(
            'local_syllabus_history',
            "entitytype = :entity AND entityid = :id AND action IN ('decision_approve', 'decision_approvewarn')",
            ['entity' => self::ENTITY, 'id' => $deliveryid],
            'id DESC',
            'id',
            0,
            1
        );
        $approvalentry = $approvalentry ? reset($approvalentry) : null;
        [$bound, $boundparams] = $approvalentry ? ['id > :after', ['after' => (int) $approvalentry->id]]
            : ['timecreated >= :since', ['since' => $approval ? (int) $approval->timecreated : 0]];
        $relinks = $DB->get_records_select(
            'local_syllabus_history',
            "entitytype = :entity AND entityid = :id AND action = 'delivery_relink' AND {$bound}",
            ['entity' => self::ENTITY, 'id' => $deliveryid] + $boundparams,
            'id ASC',
            'id, actorid, capacity, oldhash, newhash, details, timecreated'
        );
        foreach ($relinks as $relink) {
            $details = (array) json_decode((string) $relink->details, true);
            if (!$corrections) {
                $approvedrev = (int) ($details['fromrevid'] ?? $approvedrev);
            }
            $corrections[] = [
                'fromrevid' => (int) ($details['fromrevid'] ?? 0),
                'from' => (string) ($details['from'] ?? ''),
                'torevid' => (int) ($details['torevid'] ?? 0),
                'to' => (string) ($details['to'] ?? ''),
                'oldhash' => (string) $relink->oldhash,
                'newhash' => (string) $relink->newhash,
                'actorid' => (int) $relink->actorid,
                'capacity' => (string) $relink->capacity,
                'time' => (int) $relink->timecreated,
            ];
        }
        $finals = self::final_topics((int) $delivery->syllabusrevid);
        $images = self::pinned_images($deliveryid);
        $topics = [];
        $keys = [];
        foreach ($DB->get_records(self::TOPICS, ['deliveryid' => $deliveryid], 'id') as $row) {
            $final = $finals[(int) $row->topicid] ?? null;
            $keys[(int) $row->id] = $final ? $final->logicalkey : '';
            $entry = ['logicalkey' => $final->logicalkey ?? '', 'number' => $final->number ?? '', 'title' => $final->title ?? ''];
            foreach (self::TOPIC_FIELDS as $field) {
                $entry[$field] = $row->$field;
            }
            // The images of the development, fixed with their fingerprint: the texts refer to them by @@PLUGINFILE@@ and
            // name, and the package serves them only while the bytes match (Codex S11-S12 H3, D-091).
            $entry['images'] = $images[(int) $row->id] ?? [];
            $topics[] = $entry;
        }
        usort($topics, fn(array $a, array $b): int => strnatcmp($a['number'], $b['number']));
        $resources = [];
        $list = resource_service::for_delivery($deliveryid);
        $files = resource_service::files(array_keys($list));
        foreach ($list as $resource) {
            $file = $files[(int) $resource->id] ?? null;
            $resources[] = [
                'name' => (string) $resource->name,
                'authorship' => (string) $resource->authorship,
                'usecondition' => (string) $resource->usecondition,
                // Explicit, so that the checklist of the request treats it (D-029, CA-INS-15.3).
                'pendingverification' => $resource->usecondition === resource_service::PENDING,
                'url' => $resource->url,
                'filename' => $file ? $file->get_filename() : null,
                // The file fixed with its fingerprint, for the download through the package (Codex S11-S12 H3).
                'file' => $file ? self::pinned($file) : null,
                'topics' => array_values(array_map(fn(int $dtid): string => $keys[$dtid] ?? '', $resource->topics)),
            ];
        }
        return [
            'deliveryid' => (int) $delivery->id,
            'syllabusrevid' => (int) $delivery->syllabusrevid,
            'contenthash' => (string) $delivery->contenthash,
            'status' => (string) $delivery->status,
            'code' => (string) $delivery->code,
            'letter' => (string) $delivery->letter,
            'revnum' => (int) $delivery->revnum,
            'scope' => (string) $delivery->scope,
            'partial' => $delivery->scope === self::PARTIAL,
            'approved' => $approval ? ['decisionid' => (int) $approval->id, 'actorid' => (int) $approval->actorid,
                'capacity' => (string) $approval->capacity, 'time' => (int) $approval->timecreated,
                'syllabusrevid' => $approvedrev, 'contenthash' => (string) $approval->contenthash] : null,
            'corrections' => $corrections,
            'topics' => $topics,
            'resources' => $resources,
        ];
    }
}
