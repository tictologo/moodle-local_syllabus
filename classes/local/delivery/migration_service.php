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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\workflow\hasher;

/**
 * A delivery that continues another one: a new delivery from an approved one, the confirmation of the correspondence
 * with a formal correction and the assistant of migration to another curricular version (HU-INS-11 to HU-INS-13).
 *
 * Nothing changes by itself when the syllabus changes (D-013): the origin keeps its content, its state and its link to
 * the exact revision, and every new delivery starts as a draft without the approval nor the rubric of the origin
 * (RN-INS-48). Topics correspond by their logical key (ADR-004): coincident when the key, the text, the parent, the
 * position and the related objectives are the same; affected when the key stays but any of those changed; new when the
 * key did not exist in the origin; deleted when it is not in the current revision (QN-INS-5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class migration_service {
    /** @var string Topic with the same key and the same text, parent, position and objectives. */
    public const COINCIDENT = 'coincident';

    /** @var string Topic with the same key and something changed. */
    public const AFFECTED = 'affected';

    /** @var string Topic whose key the origin did not have. */
    public const NEW = 'new';

    /** @var string Topic of the origin that the current revision no longer has. */
    public const DELETED = 'deleted';

    /** @var string[] Classes in the order they are shown. */
    public const CLASSES = [self::COINCIDENT, self::AFFECTED, self::NEW, self::DELETED];

    /** @var int Longest observation of a confirmation of correspondence. */
    public const MAX_NOTE = 2000;

    /**
     * Creates a draft from an approved delivery on the same current revision, copying texts, resources, files and
     * sources (HU-INS-11). The origin stays approved and unchanged; it is superseded only when the new one is approved.
     *
     * @param int $userid Academic lead of the owner unit with authority.
     * @param int $originid Approved delivery.
     * @param array $seen What the page showed: torevid (current revision) and lockversion of the origin.
     * @return int New delivery.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not start deliveries of the subject.
     * @throws validation_exception If the origin is not approved, is on a revision that is no longer current, already
     *                              has a delivery in progress derived from it or changed after the page was shown.
     */
    public static function derive(int $userid, int $originid, array $seen): int {
        global $DB;
        $origin = self::origin($userid, $originid, action::DELIVERY_START);
        return code_generator::with_lock(function () use ($DB, $userid, $origin, $seen): int {
            $target = permission_service::require_access_by_id(
                $userid,
                action::DELIVERY_START,
                target::SUBJECT,
                (int) $origin->subjectid
            );
            $decision = permission_service::require_access($userid, action::DELIVERY_START, $target);
            $origin = delivery_service::get((int) $origin->id);
            // A correspondence confirmed after the page was opened is not copied unseen (Codex S9-S10, 5).
            self::require_seen($origin, $seen);
            if ($origin->status !== delivery_service::APPROVED) {
                // Only an approved delivery is modified through a new one (CA-INS-11.4).
                throw new validation_exception(['status' => get_string('ins:error:derivestate', 'local_syllabus')]);
            }
            if ((int) $origin->syllabusrevid !== (int) $origin->currentrevid) {
                // Another revision rules now: the correspondence or the assistant of migration applies (HU-INS-11 step 3).
                throw new validation_exception(['status' => get_string('ins:error:derivecurrent', 'local_syllabus')]);
            }
            self::require_no_derived((int) $origin->id, (int) $origin->syllabusrevid);
            $topics = $DB->get_records(delivery_service::TOPICS, ['deliveryid' => $origin->id], 'id');
            $topicids = array_map(fn(\stdClass $row): int => (int) $row->topicid, $topics);
            $overlap = delivery_service::in_progress_overlap((int) $origin->syllabusrevid, $topicids);
            if ($overlap) {
                throw new validation_exception(['scope' => get_string('ins:error:duplicate', 'local_syllabus', $overlap)]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $newid = self::insert_delivery($origin, (int) $origin->syllabusrevid, (string) $origin->scope, $userid, $now);
            $map = [];
            foreach ($topics as $row) {
                // Same revision, same topic: the content and its state come as they are (CA-INS-11.1).
                $map[(int) $row->id] = self::copy_topic($row, $newid, (int) $row->topicid, $row->status, 0, $userid, $now);
            }
            self::copy_resources((int) $origin->id, $newid, $map, $userid, $now);
            self::copy_sources($map, null);
            recorder::record(
                delivery_service::ENTITY,
                $newid,
                $target->unitid,
                'delivery_derive',
                $userid,
                $decision->capacity,
                ['originid' => (int) $origin->id, 'topics' => count($map)] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $newid;
        });
    }

    /**
     * Preview of the assistant of migration: how each topic of the origin corresponds to the current revision, without
     * writing anything (CA-INS-13.1).
     *
     * @param int $userid Academic lead, or inputs collaborator with a current assignment.
     * @param int $originid Delivery on an earlier curricular version, in any state.
     * @return array Keyed by class (CLASSES): lists of key, number, title, origintopic (delivery topic of the origin, 0
     *               for a new topic) and topicid (final topic of the current revision, 0 for a deleted one).
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not migrate it.
     * @throws validation_exception If the origin is on the current curricular version.
     */
    public static function preview(int $userid, int $originid): array {
        $origin = self::origin($userid, $originid, action::DELIVERY_MIGRATE);
        $target = permission_service::require_access_by_id($userid, action::DELIVERY_MIGRATE, target::DELIVERY, $originid);
        permission_service::require_access($userid, action::DELIVERY_MIGRATE, $target);
        self::require_other_version($origin);
        return self::classify($origin);
    }

    /**
     * Runs the assistant: a new draft on the current revision with the developments and resources of the coincident
     * and affected topics, the affected and new ones marked for review, and nothing marked developed (CA-INS-13.2).
     * All or nothing (CA-INS-13.5); the origin does not change (CA-INS-13.3).
     *
     * @param int $userid Academic lead, or inputs collaborator with a current assignment.
     * @param int $originid Delivery on an earlier curricular version.
     * @param array $seen What the preview showed: torevid (current revision) and lockversion of the origin.
     * @return int New delivery.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not migrate it.
     * @throws validation_exception If the origin is on the current curricular version, a migrated delivery from it is in
     *                              progress, a topic is taken by another delivery in progress, or the syllabus or the
     *                              origin changed after the preview.
     */
    public static function migrate(int $userid, int $originid, array $seen): int {
        global $DB;
        $origin = self::origin($userid, $originid, action::DELIVERY_MIGRATE);
        $newid = code_generator::with_lock(function () use ($DB, $userid, $origin, $seen): int {
            $target = permission_service::require_access_by_id(
                $userid,
                action::DELIVERY_MIGRATE,
                target::DELIVERY,
                (int) $origin->id
            );
            $decision = permission_service::require_access($userid, action::DELIVERY_MIGRATE, $target);
            $origin = delivery_service::get((int) $origin->id);
            self::require_seen($origin, $seen);
            self::require_other_version($origin);
            $current = (int) $origin->currentrevid;
            self::require_no_derived((int) $origin->id, $current);
            $classes = self::classify($origin);
            $carried = array_merge($classes[self::COINCIDENT], $classes[self::AFFECTED], $classes[self::NEW]);
            $finals = delivery_service::final_topics($current);
            $scope = (string) $origin->scope;
            if (!$carried) {
                // No correspondence at all: a delivery without content on the whole current revision (HU-INS-13 E1).
                $scope = delivery_service::FULL;
                foreach ($finals as $final) {
                    $carried[] = ['key' => $final->logicalkey, 'number' => $final->number, 'title' => $final->title,
                        'origintopic' => 0, 'topicid' => (int) $final->id, 'class' => self::NEW];
                }
            } else if (count($carried) === count($finals)) {
                $scope = delivery_service::FULL;
            }
            $overlap = delivery_service::in_progress_overlap($current, array_column($carried, 'topicid'));
            if ($overlap) {
                throw new validation_exception(['scope' => get_string('ins:error:duplicate', 'local_syllabus', $overlap)]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $newid = self::insert_delivery($origin, $current, $scope, $userid, $now);
            $rows = $DB->get_records(delivery_service::TOPICS, ['deliveryid' => $origin->id]);
            $map = [];
            foreach ($carried as $entry) {
                $review = $entry['class'] === self::COINCIDENT ? 0 : 1;
                if (!$entry['origintopic']) {
                    self::copy_topic(
                        null,
                        $newid,
                        (int) $entry['topicid'],
                        delivery_service::TOPIC_PENDING,
                        $review,
                        $userid,
                        $now
                    );
                    continue;
                }
                $row = $rows[$entry['origintopic']];
                // Nothing arrives developed: the collaborator or the lead confirms it again (QN-INS-5).
                $status = $row->status === delivery_service::TOPIC_PENDING ? delivery_service::TOPIC_PENDING
                    : delivery_service::TOPIC_INPROGRESS;
                $map[(int) $row->id] = self::copy_topic($row, $newid, (int) $entry['topicid'], $status, $review, $userid, $now);
            }
            self::copy_resources((int) $origin->id, $newid, $map, $userid, $now);
            self::copy_sources($map, self::key_map((int) $origin->syllabusrevid, $current, item_service::SOURCE));
            $summary = [];
            foreach ($classes as $class => $entries) {
                $summary[$class] = array_map(fn(array $entry): string => $entry['number'] . ' ' . $entry['title'], $entries);
            }
            $revision = syllabus_service::get_revision($current);
            $details = [
                'originid' => (int) $origin->id,
                'from' => $origin->code . $origin->letter . ' r' . (int) $origin->revnum,
                'to' => syllabus_service::label($revision, (string) $revision->code),
                'classes' => $summary,
            ];
            recorder::record(
                delivery_service::ENTITY,
                $newid,
                $target->unitid,
                'delivery_migrate',
                $userid,
                $decision->capacity,
                $details + $decision->history_details()
            );
            $transaction->allow_commit();
            return $newid;
        });
        try {
            // After the commit, without the content of the inputs (CA-INS-15.1); the new delivery comes from no state. A
            // failure of an observer does not undo it, and the user must not see an error that invites to migrate again.
            $record = (new delivery_target())->load($newid);
            $record->status = '';
            \local_syllabus\event\delivery_migrated::create_from_delivery($record, 0, $userid)->trigger();
        } catch (\Throwable $e) {
            debugging('Delivery ' . $newid . ' migrated; its event failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
        return $newid;
    }

    /**
     * Links a delivery to the formal correction that rules now, in the same curricular version, keeping the previous
     * link in the history (HU-INS-12 alternative flow, CA-INS-12.5).
     *
     * @param int $userid Academic lead of the owner unit with authority.
     * @param int $deliveryid Delivery in draft or approved.
     * @param string $note Observation, optional.
     * @param array $seen What the confirmation showed: torevid (current revision) and lockversion of the delivery.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not confirm it.
     * @throws validation_exception If the current revision is of another curricular version, a topic or a source used by
     *                              the delivery is not in it, a full delivery would not cover a new topic, a topic is
     *                              taken by another delivery in progress, or the syllabus or the delivery changed after
     *                              the confirmation was shown.
     */
    public static function relink(int $userid, int $deliveryid, string $note, array $seen): void {
        global $DB;
        $delivery = self::origin($userid, $deliveryid, action::DELIVERY_RELINK);
        code_generator::with_lock(function () use ($DB, $userid, $delivery, $note, $seen): void {
            $target = permission_service::require_access_by_id(
                $userid,
                action::DELIVERY_RELINK,
                target::DELIVERY,
                (int) $delivery->id
            );
            $decision = permission_service::require_access($userid, action::DELIVERY_RELINK, $target);
            $delivery = delivery_service::get((int) $delivery->id);
            self::require_seen($delivery, $seen);
            $current = (int) $delivery->currentrevid;
            $revision = $current ? syllabus_service::get_revision($current) : null;
            if (!$revision || $current === (int) $delivery->syllabusrevid || $revision->letter !== $delivery->letter) {
                // Only between revisions of the same curricular version; another version uses the assistant (CA-INS-12.7).
                throw new validation_exception(['revision' => get_string('ins:error:relinkversion', 'local_syllabus')]);
            }
            $note = trim($note);
            if (\core_text::strlen($note) > self::MAX_NOTE) {
                throw new validation_exception(['note' => get_string('ins:error:toolong', 'local_syllabus', self::MAX_NOTE)]);
            }
            $topics = self::key_map((int) $delivery->syllabusrevid, $current, item_service::TOPIC);
            $finals = delivery_service::final_topics($current);
            $rows = $DB->get_records(delivery_service::TOPICS, ['deliveryid' => $delivery->id], 'id', 'id, topicid, lockversion');
            $missing = [];
            foreach ($rows as $row) {
                $newtopic = $topics[(int) $row->topicid] ?? 0;
                if (!$newtopic || !isset($finals[$newtopic])) {
                    $missing[] = '#' . (int) $row->topicid;
                }
            }
            if ($missing) {
                throw new validation_exception(['revision' => get_string('ins:error:relinkmissing', 'local_syllabus')]);
            }
            if ($delivery->scope === delivery_service::FULL) {
                // A full delivery stays full: a topic that the correction adds needs the assistant (CA-INS-12.7).
                $covered = array_map(fn(\stdClass $row): int => $topics[(int) $row->topicid], $rows);
                $uncovered = array_diff_key($finals, array_flip($covered));
                if ($uncovered) {
                    $names = implode('; ', array_map(
                        fn(\stdClass $final): string => $final->number . ' ' . $final->title,
                        $uncovered
                    ));
                    throw new validation_exception(['scope' => get_string('ins:error:relinkscope', 'local_syllabus', $names)]);
                }
            }
            $sources = self::key_map((int) $delivery->syllabusrevid, $current, item_service::SOURCE);
            $lost = self::unmapped_sources(array_keys($rows), $sources);
            if ($lost) {
                // The approved content never loses a use of a source in silence (D-087 e).
                throw new validation_exception(['revision' => get_string('ins:error:relinksources', 'local_syllabus', $lost)]);
            }
            if ($delivery->status === delivery_service::DRAFT) {
                $newtopics = array_map(fn(\stdClass $row): int => $topics[(int) $row->topicid], $rows);
                $overlap = delivery_service::in_progress_overlap($current, $newtopics, (int) $delivery->id);
                if ($overlap) {
                    throw new validation_exception(['scope' => get_string('ins:error:duplicate', 'local_syllabus', $overlap)]);
                }
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            foreach ($rows as $row) {
                // A new version of the topic: an editor opened before the correspondence is refused (Codex S9-S10, 5).
                $DB->update_record(delivery_service::TOPICS, (object) ['id' => $row->id,
                    'topicid' => $topics[(int) $row->topicid], 'lockversion' => (int) $row->lockversion + 1]);
            }
            self::relink_sources(array_keys($rows), $sources);
            $oldhash = $delivery->contenthash;
            $update = (object) [
                'id' => (int) $delivery->id,
                'syllabusrevid' => $current,
                'lockversion' => (int) $delivery->lockversion + 1,
                'timemodified' => $now,
                'usermodified' => $userid,
            ];
            $DB->update_record(delivery_service::TABLE, $update);
            // The revision of the delivery is read by the permission kept for display (BD-04).
            permission_service::forget_display();
            if ($delivery->status === delivery_service::APPROVED) {
                // The approved content is the same; its fingerprint now names the new revision. Both stay in the history.
                $update->contenthash = hasher::hash(delivery_service::content((int) $delivery->id));
                $DB->set_field(delivery_service::TABLE, 'contenthash', $update->contenthash, ['id' => $delivery->id]);
            }
            $details = [
                'from' => $delivery->code . $delivery->letter . ' r' . (int) $delivery->revnum,
                'fromrevid' => (int) $delivery->syllabusrevid,
                'to' => syllabus_service::label($revision, (string) $revision->code),
                'torevid' => $current,
                'note' => $note === '' ? null : $note,
            ];
            recorder::record(
                delivery_service::ENTITY,
                (int) $delivery->id,
                $target->unitid,
                'delivery_relink',
                $userid,
                $decision->capacity,
                $details + $decision->history_details(),
                $oldhash,
                $update->contenthash ?? $oldhash
            );
            $transaction->allow_commit();
        });
    }

    /**
     * What the delivery page offers about the revision: nothing, the confirmation of correspondence (same curricular
     * version) or the assistant of migration (another one).
     *
     * @param \stdClass $delivery Delivery as delivery_service::get() returns it.
     * @return string '', 'relink' or 'migrate'.
     */
    public static function offer(\stdClass $delivery): string {
        global $DB;
        $current = (int) $delivery->currentrevid;
        if (!$current || $current === (int) $delivery->syllabusrevid) {
            return '';
        }
        $letter = $DB->get_field(syllabus_service::REVISIONS, 'letter', ['id' => $current]);
        return $letter === $delivery->letter ? 'relink' : 'migrate';
    }

    /**
     * Loads a delivery for an operation, denying a missing id like a forbidden one.
     *
     * @param int $userid User.
     * @param int $deliveryid Delivery.
     * @param string $action Action recorded on a denial.
     * @return \stdClass
     */
    private static function origin(int $userid, int $deliveryid, string $action): \stdClass {
        global $DB;
        if (!$DB->record_exists(delivery_service::TABLE, ['id' => $deliveryid])) {
            permission_service::deny_not_found($userid, $action, delivery_service::ENTITY, $deliveryid);
        }
        return delivery_service::get($deliveryid);
    }

    /**
     * Requires that the current revision and the delivery are those that the user saw when confirming (HU-APR-10).
     *
     * @param \stdClass $delivery Delivery, read inside the lock.
     * @param array $seen torevid and lockversion.
     * @throws validation_exception If either changed.
     */
    private static function require_seen(\stdClass $delivery, array $seen): void {
        if (
            (int) ($seen['torevid'] ?? -1) !== (int) $delivery->currentrevid
            || (int) ($seen['lockversion'] ?? -1) !== (int) $delivery->lockversion
        ) {
            throw new validation_exception(['status' => get_string('ins:error:stale', 'local_syllabus')]);
        }
    }

    /**
     * Requires an origin on an earlier curricular version than the current one (CA-INS-13.9).
     *
     * @param \stdClass $origin Delivery.
     * @throws validation_exception Otherwise.
     */
    private static function require_other_version(\stdClass $origin): void {
        if (self::offer($origin) !== 'migrate') {
            throw new validation_exception(['revision' => get_string('ins:error:migratesame', 'local_syllabus')]);
        }
    }

    /**
     * Rejects a second delivery in progress derived from the same origin on the same revision (QN-INS-7, CA-INS-13.6).
     *
     * @param int $originid Origin.
     * @param int $revid Revision of the new delivery.
     * @throws validation_exception If one exists.
     */
    private static function require_no_derived(int $originid, int $revid): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(delivery_service::IN_PROGRESS, SQL_PARAMS_NAMED);
        $existing = $DB->get_records_select(
            delivery_service::TABLE,
            "originid = :originid AND syllabusrevid = :revid AND status {$insql}",
            ['originid' => $originid, 'revid' => $revid] + $params,
            'id',
            'id',
            0,
            1
        );
        if ($existing) {
            $other = (int) reset($existing)->id;
            throw new validation_exception(['origin' => get_string('ins:error:derived', 'local_syllabus', $other)]);
        }
    }

    /**
     * Classifies the topics of an origin against the current revision of its syllabus.
     *
     * @param \stdClass $origin Delivery as delivery_service::get() returns it.
     * @return array See preview().
     */
    private static function classify(\stdClass $origin): array {
        global $DB;
        $current = (int) $origin->currentrevid;
        $before = self::signatures((int) $origin->syllabusrevid);
        $after = self::signatures($current);
        $oldfinals = delivery_service::final_topics((int) $origin->syllabusrevid);
        $newfinals = delivery_service::final_topics($current);
        $newbykey = [];
        foreach ($newfinals as $final) {
            $newbykey[$final->logicalkey] = $final;
        }
        $classes = array_fill_keys(self::CLASSES, []);
        $seen = [];
        $rows = $DB->get_records(delivery_service::TOPICS, ['deliveryid' => $origin->id], 'id', 'id, topicid');
        foreach ($rows as $row) {
            $old = $oldfinals[(int) $row->topicid] ?? null;
            if (!$old) {
                continue;
            }
            $seen[$old->logicalkey] = true;
            $new = $newbykey[$old->logicalkey] ?? null;
            if (!$new) {
                $classes[self::DELETED][] = self::entry($old, (int) $row->id, 0, self::DELETED);
                continue;
            }
            $class = $before[$old->logicalkey] === $after[$old->logicalkey] ? self::COINCIDENT : self::AFFECTED;
            $classes[$class][] = self::entry($new, (int) $row->id, (int) $new->id, $class);
        }
        if ($origin->scope === delivery_service::FULL) {
            // A full delivery takes every final topic of the current revision: the ones it did not have come as new.
            foreach ($newfinals as $final) {
                if (!isset($seen[$final->logicalkey])) {
                    $classes[self::NEW][] = self::entry($final, 0, (int) $final->id, self::NEW);
                }
            }
        }
        return $classes;
    }

    /**
     * Entry of the classification.
     *
     * @param \stdClass $final Final topic with logicalkey, number and title.
     * @param int $origintopic Topic of the origin delivery, 0 if none.
     * @param int $topicid Final topic of the current revision, 0 if none.
     * @param string $class Class.
     * @return array
     */
    private static function entry(\stdClass $final, int $origintopic, int $topicid, string $class): array {
        return ['key' => $final->logicalkey, 'number' => $final->number, 'title' => $final->title,
            'origintopic' => $origintopic, 'topicid' => $topicid, 'class' => $class];
    }

    /**
     * Comparable signature of every topic of a revision: text, parent key, position and keys of its objectives.
     *
     * @param int $revid Revision.
     * @return array<string, string> Keyed by logical key.
     */
    private static function signatures(int $revid): array {
        global $DB;
        $items = $DB->get_records(item_service::TABLE, ['revid' => $revid], '', 'id, kind, logicalkey, parentid, sortorder, title');
        $objectives = [];
        $relations = $DB->get_records(
            item_service::RELATIONS,
            ['revid' => $revid, 'kind' => item_service::REL_TOPIC_OBJECTIVE],
            '',
            'id, fromitemid, toitemid'
        );
        foreach ($relations as $rel) {
            $objectives[(int) $rel->fromitemid][] = $items[(int) $rel->toitemid]->logicalkey ?? '';
        }
        $signatures = [];
        foreach ($items as $item) {
            if ($item->kind !== item_service::TOPIC) {
                continue;
            }
            $keys = $objectives[(int) $item->id] ?? [];
            sort($keys);
            $signatures[$item->logicalkey] = hasher::canonical([
                'title' => trim((string) $item->title),
                'parent' => (int) $item->parentid ? ($items[(int) $item->parentid]->logicalkey ?? '') : '',
                'sortorder' => (int) $item->sortorder,
                'objectives' => $keys,
            ]);
        }
        return $signatures;
    }

    /**
     * Correspondence of the items of one kind between two revisions, by logical key.
     *
     * @param int $fromrevid Revision of origin.
     * @param int $torevid Revision of destination.
     * @param string $kind Kind of item.
     * @return array<int, int> Item of origin => item of destination, only the keys present in both.
     */
    private static function key_map(int $fromrevid, int $torevid, string $kind): array {
        global $DB;
        $to = $DB->get_records_menu(item_service::TABLE, ['revid' => $torevid, 'kind' => $kind], '', 'logicalkey, id');
        $map = [];
        $from = $DB->get_records_menu(item_service::TABLE, ['revid' => $fromrevid, 'kind' => $kind], '', 'id, logicalkey');
        foreach ($from as $id => $key) {
            if (isset($to[$key])) {
                $map[(int) $id] = (int) $to[$key];
            }
        }
        return $map;
    }

    /**
     * Inserts the new draft delivery.
     *
     * @param \stdClass $origin Origin.
     * @param int $revid Revision of the new delivery.
     * @param string $scope Scope.
     * @param int $userid User.
     * @param int $now Instant.
     * @return int
     */
    private static function insert_delivery(\stdClass $origin, int $revid, string $scope, int $userid, int $now): int {
        global $DB;
        return (int) $DB->insert_record(delivery_service::TABLE, (object) [
            'subjectid' => (int) $origin->subjectid,
            'syllabusrevid' => $revid,
            'scope' => $scope,
            'status' => delivery_service::DRAFT,
            'originid' => (int) $origin->id,
            'lockversion' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
    }

    /**
     * Copies a topic of a delivery, with the images of its development, or creates an empty one.
     *
     * @param \stdClass|null $row Topic of the origin, or null for an empty topic.
     * @param int $deliveryid New delivery.
     * @param int $topicid Final topic of the revision of the new delivery.
     * @param string $status Status of the copy.
     * @param int $review 1 to mark it for review.
     * @param int $userid User.
     * @param int $now Instant.
     * @return int New topic of the delivery.
     */
    private static function copy_topic(
        ?\stdClass $row,
        int $deliveryid,
        int $topicid,
        string $status,
        int $review,
        int $userid,
        int $now
    ): int {
        global $DB;
        $record = (object) [
            'deliveryid' => $deliveryid,
            'topicid' => $topicid,
            'status' => $status,
            'needsreview' => $review,
            'textformat' => $row ? (int) $row->textformat : FORMAT_HTML,
            'lockversion' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ];
        foreach (delivery_service::TOPIC_FIELDS as $field) {
            $record->$field = $row ? $row->$field : null;
        }
        $id = (int) $DB->insert_record(delivery_service::TOPICS, $record);
        if ($row) {
            self::copy_files(delivery_service::DEVAREA, (int) $row->id, $id);
        }
        return $id;
    }

    /**
     * Copies the resources of the origin linked to the copied topics, or to none, with their files.
     *
     * @param int $originid Origin.
     * @param int $deliveryid New delivery.
     * @param array $map Topic of the origin => topic of the new delivery.
     * @param int $userid User.
     * @param int $now Instant.
     */
    private static function copy_resources(int $originid, int $deliveryid, array $map, int $userid, int $now): void {
        global $DB;
        foreach (resource_service::for_delivery($originid) as $resource) {
            $topics = array_values(array_filter(array_map(fn(int $dtid): int => $map[$dtid] ?? 0, $resource->topics)));
            if ($resource->topics && !$topics) {
                // Every topic of the resource stays behind (deleted): so does the resource, in the origin.
                continue;
            }
            $copy = clone $resource;
            unset($copy->id, $copy->topics, $copy->typename);
            $copy->deliveryid = $deliveryid;
            $copy->timecreated = $now;
            $copy->timemodified = $now;
            $copy->usermodified = $userid;
            $newid = (int) $DB->insert_record(resource_service::TABLE, $copy);
            $links = [];
            foreach ($topics as $dtid) {
                $links[] = (object) ['resourceid' => $newid, 'deliverytopicid' => $dtid];
            }
            if ($links) {
                $DB->insert_records(resource_service::TOPICS, $links);
            }
            self::copy_files(resource_service::FILEAREA, (int) $resource->id, $newid);
        }
    }

    /**
     * Copies the sources used or not pertinent of the copied topics, mapping each source by its key.
     *
     * @param array $map Topic of the origin => topic of the new delivery.
     * @param array|null $sources Source of the origin => source of the new revision; null for the same one.
     */
    private static function copy_sources(array $map, ?array $sources): void {
        global $DB;
        if (!$map) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($map), SQL_PARAMS_NAMED);
        $rows = [];
        foreach ($DB->get_records_select(source_service::TABLE, "deliverytopicid {$insql}", $params) as $use) {
            $sourceid = $sources === null ? (int) $use->sourceid : ($sources[(int) $use->sourceid] ?? 0);
            if (!$sourceid) {
                continue;
            }
            $rows[] = (object) ['deliverytopicid' => $map[(int) $use->deliverytopicid], 'sourceid' => $sourceid,
                'notpertinent' => (int) $use->notpertinent, 'note' => $use->note];
        }
        if ($rows) {
            $DB->insert_records(source_service::TABLE, $rows);
        }
    }

    /**
     * Sources used by some topics that have no item with the same key in the new revision.
     *
     * @param int[] $deliverytopicids Topics of the delivery.
     * @param array $sources Source of the old revision => source of the new one.
     * @return string Their names, separated by semicolons; empty when every one has its correspondence.
     */
    private static function unmapped_sources(array $deliverytopicids, array $sources): string {
        global $DB;
        if (!$deliverytopicids) {
            return '';
        }
        [$insql, $params] = $DB->get_in_or_equal($deliverytopicids, SQL_PARAMS_NAMED);
        $sql = "SELECT DISTINCT su.sourceid
                  FROM {" . source_service::TABLE . "} su
                 WHERE su.deliverytopicid {$insql}";
        $lost = array_diff(array_map('intval', $DB->get_fieldset_sql($sql, $params)), array_keys($sources));
        $names = [];
        foreach ($lost ? $DB->get_records_list(item_service::TABLE, 'id', $lost, 'id', 'id, description') : [] as $item) {
            // A source is named by the start of its reference.
            $names[] = shorten_text(strip_tags((string) $item->description), 80);
        }
        return implode('; ', $names);
    }

    /**
     * Moves the sources used by some topics to the items of the new revision, all of them with their correspondence.
     *
     * @param int[] $deliverytopicids Topics of the delivery.
     * @param array $sources Source of the old revision => source of the new one.
     */
    private static function relink_sources(array $deliverytopicids, array $sources): void {
        global $DB;
        if (!$deliverytopicids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($deliverytopicids, SQL_PARAMS_NAMED);
        foreach ($DB->get_records_select(source_service::TABLE, "deliverytopicid {$insql}", $params, '', 'id, sourceid') as $use) {
            $DB->set_field(source_service::TABLE, 'sourceid', $sources[(int) $use->sourceid], ['id' => $use->id]);
        }
    }

    /**
     * Copies the files of an area item to another item of the same area, inside the transaction.
     *
     * @param string $area File area.
     * @param int $fromitemid Item of origin.
     * @param int $toitemid Item of destination.
     */
    private static function copy_files(string $area, int $fromitemid, int $toitemid): void {
        $fs = get_file_storage();
        $contextid = \core\context\system::instance()->id;
        foreach ($fs->get_area_files($contextid, 'local_syllabus', $area, $fromitemid, 'id', false) as $file) {
            $fs->create_file_from_storedfile(['itemid' => $toitemid], $file);
        }
    }
}
