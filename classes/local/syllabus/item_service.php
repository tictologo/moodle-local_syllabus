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

namespace local_syllabus\local\syllabus;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\decision;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;

/**
 * Components of a working revision of a syllabus and their relations (HU-CAR-03 to 06, HU-CAR-17, HU-EVA-03).
 *
 * Each component (objective, competence, topic, source, strategy and selected RAI or RAP) is a row of
 * local_syllabus_syllabus_item with its own id and a logical key stable between revisions (ADR-004). Relations only join
 * components of the same revision; references to a RAI or RAP keep the id of its approved revision (RN-CAR-30). The
 * syllabus never creates, edits or renames a learning outcome: it selects authorised ones (RN-CAR-13, C-14). An
 * evaluation strategy comes from the institutional catalogue and relates to objectives (and optionally topics), never
 * to a RAP directly (D-040). A component with active relations is not deleted: they are withdrawn first (RN-CAR-29).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class item_service {
    /** @var string Table of components. */
    public const TABLE = 'local_syllabus_syllabus_item';

    /** @var string Table of relations. */
    public const RELATIONS = 'local_syllabus_syllabus_rel';

    /** @var string Objective, essential or transversal (D-050), with its cognitive level (D-049). */
    public const OBJECTIVE = 'objective';

    /** @var string Competence with its institutional typology. */
    public const COMPETENCE = 'competence';

    /** @var string Topic or subtopic of the thematic structure. */
    public const TOPIC = 'topic';

    /** @var string Bibliographic source, basic or complementary. */
    public const SOURCE = 'source';

    /** @var string Evaluation strategy of the catalogue. */
    public const STRATEGY = 'strategy';

    /** @var string RAI or RAP selected by reference. */
    public const OUTCOME = 'outcome';

    /** @var string[] Kinds of component. */
    public const KINDS = [self::OBJECTIVE, self::COMPETENCE, self::TOPIC, self::SOURCE, self::STRATEGY, self::OUTCOME];

    /** @var string Relation topic → objective. */
    public const REL_TOPIC_OBJECTIVE = 'topic_objective';

    /** @var string Relation strategy → objective. */
    public const REL_STRATEGY_OBJECTIVE = 'strategy_objective';

    /** @var string Relation strategy → topic (optional, CA-EVA-03.3). */
    public const REL_STRATEGY_TOPIC = 'strategy_topic';

    /** @var string Relation source → topic, with its locators. */
    public const REL_SOURCE_TOPIC = 'source_topic';

    /** @var string Relation component → revision of a RAI or RAP; also the reference of a selected outcome. */
    public const REL_ITEM_OUTCOME = 'item_outcome';

    /** @var string Link of a component to objectives. */
    public const LINK_OBJECTIVES = 'objectives';

    /** @var string Link of a component to topics. */
    public const LINK_TOPICS = 'topics';

    /** @var string Link of a component to the outcomes selected in the revision. */
    public const LINK_OUTCOMES = 'outcomes';

    /**
     * Links that each kind of component may set, with the relation they write (D-040: no strategy → RAP).
     *
     * @var array<string, array<string, string>>
     */
    public const LINKS = [
        self::OBJECTIVE => [self::LINK_OUTCOMES => self::REL_ITEM_OUTCOME],
        self::COMPETENCE => [self::LINK_OUTCOMES => self::REL_ITEM_OUTCOME],
        self::TOPIC => [self::LINK_OBJECTIVES => self::REL_TOPIC_OBJECTIVE, self::LINK_OUTCOMES => self::REL_ITEM_OUTCOME],
        self::STRATEGY => [self::LINK_OBJECTIVES => self::REL_STRATEGY_OBJECTIVE, self::LINK_TOPICS => self::REL_STRATEGY_TOPIC],
    ];

    /** @var string[] The six cognitive levels of Bloom, in their order (D-049, CA-CAR-03.7). */
    public const COGNITIVE_LEVELS = ['remember', 'understand', 'apply', 'analyze', 'evaluate', 'create'];

    /** @var string Type of objective: essential. */
    public const ESSENTIAL = 'essential';

    /** @var string Type of objective: transversal. */
    public const TRANSVERSAL = 'transversal';

    /** @var string Classification of a source: basic. */
    public const BASIC = 'basic';

    /** @var string Classification of a source: complementary. */
    public const COMPLEMENTARY = 'complementary';

    /** @var int Longest short text, in characters (field title). */
    public const MAX_TITLE = 1333;

    /** @var int Longest locator of a source in a topic. */
    public const MAX_LOCATOR = 255;

    /** @var int Most components of one kind in a revision (bounded input). */
    public const MAX_PER_KIND = 300;

    /** @var int Deepest thematic structure. */
    public const MAX_DEPTH = 6;

    /**
     * Adds a component to a working revision.
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $revid Working revision.
     * @param string $kind One of KINDS.
     * @param array $data Fields of the kind: title; objectivetype and cognitivelevel (objective); catalogitemid
     *                    (competence, strategy); parentid (topic); description, classification and url (source);
     *                    outcomerevid (outcome).
     * @return int Id of the component.
     * @throws access_denied_exception If the revision is missing, is not a draft or the user may not edit it.
     * @throws validation_exception If the data is rejected.
     */
    public static function add(int $userid, int $revid, string $kind, array $data): int {
        if (!in_array($kind, self::KINDS, true)) {
            throw new \coding_exception('Unknown kind of component: ' . $kind);
        }
        return code_generator::with_lock(fn(): int => self::add_locked($userid, $revid, $kind, $data));
    }

    /**
     * Body of add() for a caller that already holds the lock.
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $revid Working revision.
     * @param string $kind One of KINDS.
     * @param array $data See add().
     * @return int Id of the component.
     */
    private static function add_locked(int $userid, int $revid, string $kind, array $data): int {
        global $DB;
        $decision = syllabus_service::require_edit($userid, $revid);
        $revision = syllabus_service::get_revision($revid);
        if ($DB->count_records(self::TABLE, ['revid' => $revid, 'kind' => $kind]) >= self::MAX_PER_KIND) {
            throw new validation_exception(
                ['title' => get_string('error:syllabustoomany', 'local_syllabus', self::MAX_PER_KIND)]
            );
        }
        $fields = self::clean($revision, $kind, $data, null);
        $outcomerevid = 0;
        if ($kind === self::OUTCOME) {
            $outcomerevid = (int) $fields['outcomerevid'];
            unset($fields['outcomerevid']);
        }
        $parentid = (int) ($fields['parentid'] ?? 0);
        $fields += [
            'revid' => $revid,
            'kind' => $kind,
            'logicalkey' => \core\uuid::generate(),
            'parentid' => 0,
            'sortorder' => self::next_sortorder($revid, $kind, $parentid),
            'essential' => 0,
            'catalogitemid' => 0,
            'timecreated' => \local_syllabus\local\time\institutional_clock::now(),
        ];
        $transaction = $DB->start_delegated_transaction();
        $itemid = (int) $DB->insert_record(self::TABLE, (object) $fields);
        if ($outcomerevid) {
            self::insert_relation($revid, self::REL_ITEM_OUTCOME, $itemid, 0, $outcomerevid);
        }
        syllabus_service::touch($revid, $userid);
        self::record($revision, 'syllabus_item_add', $userid, $decision, [
            'kind' => $kind,
            'itemid' => $itemid,
            'logicalkey' => $fields['logicalkey'],
        ] + ($outcomerevid ? ['outcomerevid' => $outcomerevid] : []));
        $transaction->allow_commit();
        return $itemid;
    }

    /**
     * Changes a component of a working revision; its kind, logical key and place in the tree do not change here.
     *
     * A selected outcome is not edited: it is withdrawn and another one selected (RN-CAR-13).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component.
     * @param array $data See add().
     * @throws access_denied_exception If the component is missing or its revision may not be edited.
     * @throws validation_exception If the data is rejected.
     */
    public static function update(int $userid, int $itemid, array $data): void {
        code_generator::with_lock(fn() => self::update_locked($userid, $itemid, $data));
    }

    /**
     * Body of update() for a caller that already holds the lock.
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component.
     * @param array $data See add().
     */
    private static function update_locked(int $userid, int $itemid, array $data): void {
        global $DB;
        [$item, $revision, $decision] = self::require_item($userid, $itemid);
        if ($item->kind === self::OUTCOME) {
            throw new validation_exception(['outcomerevid' => get_string('error:syllabusoutcomefixed', 'local_syllabus')]);
        }
        $fields = self::clean($revision, $item->kind, $data, $item);
        unset($fields['parentid']);
        $changed = [];
        foreach ($fields as $field => $value) {
            if ((string) $item->$field !== (string) $value || ($item->$field === null) !== ($value === null)) {
                $changed[] = $field;
            }
        }
        if (!$changed) {
            return;
        }
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record(self::TABLE, (object) (['id' => $itemid] + $fields));
        syllabus_service::touch((int) $revision->id, $userid);
        self::record($revision, 'syllabus_item_update', $userid, $decision, [
            'kind' => $item->kind,
            'itemid' => $itemid,
            'fields' => $changed,
        ]);
        $transaction->allow_commit();
    }

    /**
     * Deletes a component without active relations (RN-CAR-29, CA-CAR-05.6, CA-CAR-06.7).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component.
     * @throws access_denied_exception If the component is missing or its revision may not be edited.
     * @throws validation_exception If it has active relations, which the message lists.
     */
    public static function delete(int $userid, int $itemid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $itemid): void {
            [$item, $revision, $decision] = self::require_item($userid, $itemid);
            $related = self::active_relations($item);
            if ($related) {
                throw new validation_exception([
                    'itemid' => get_string('error:syllabusrelated', 'local_syllabus', implode('; ', $related)),
                ]);
            }
            $transaction = $DB->start_delegated_transaction();
            // Only the own reference of a selected outcome can remain: it goes with the component.
            $DB->delete_records(self::RELATIONS, ['fromitemid' => $itemid]);
            $DB->delete_records(self::TABLE, ['id' => $itemid]);
            syllabus_service::touch((int) $revision->id, $userid);
            self::record($revision, 'syllabus_item_delete', $userid, $decision, [
                'kind' => $item->kind,
                'itemid' => $itemid,
                'logicalkey' => $item->logicalkey,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Sets the links of a component to objectives, topics or selected outcomes, replacing the previous ones.
     *
     * Every target belongs to the same revision (RN-CAR-30, CA-CAR-17.1, CA-EVA-03.5); an outcome must be selected
     * in it (CA-CAR-04.2). A strategy has no link to a RAP (D-040, CA-EVA-03.4).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component of origin.
     * @param string $link One of the LINK_ constants allowed for its kind.
     * @param int[] $targetids Ids of the target components, or of the RAI or RAP revisions for LINK_OUTCOMES.
     * @throws access_denied_exception If the component is missing or its revision may not be edited.
     * @throws validation_exception If the link is not allowed or a target is rejected.
     */
    public static function set_links(int $userid, int $itemid, string $link, array $targetids): void {
        code_generator::with_lock(fn() => self::set_links_locked($userid, $itemid, $link, $targetids));
    }

    /**
     * Saves a component and every group of its links as one edit: one lock and one transaction, so a request is
     * applied whole or not at all, and no submission or other edit can come in between (review of S5 to S7,
     * finding 2).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $revid Working revision, for a new component.
     * @param int $itemid Component to change, or 0 to add one of $kind.
     * @param string $kind One of KINDS, for a new component.
     * @param array $data See add().
     * @param array $links Target ids by LINK_ constant; every link allowed for the kind is replaced.
     * @return int Id of the component.
     * @throws access_denied_exception If the revision or component is missing or may not be edited.
     * @throws validation_exception If the data or a target is rejected; nothing is saved then.
     */
    public static function save(int $userid, int $revid, int $itemid, string $kind, array $data, array $links): int {
        global $DB;
        if (!$itemid && !in_array($kind, self::KINDS, true)) {
            throw new \coding_exception('Unknown kind of component: ' . $kind);
        }
        return code_generator::with_lock(function () use ($DB, $userid, $revid, $itemid, $kind, $data, $links): int {
            // Authorise before the transaction, so that a denial stays in the history and is not rolled back with the
            // edit (review of S7 and S8, finding 7). The lock keeps the permission valid until the commit.
            if ($itemid) {
                self::require_item($userid, $itemid);
            } else {
                syllabus_service::require_edit($userid, $revid);
            }
            $transaction = $DB->start_delegated_transaction();
            try {
                if ($itemid) {
                    self::update_locked($userid, $itemid, $data);
                } else {
                    $itemid = self::add_locked($userid, $revid, $kind, $data);
                }
                $kind = (string) $DB->get_field(self::TABLE, 'kind', ['id' => $itemid], MUST_EXIST);
                foreach (array_keys(self::LINKS[$kind] ?? []) as $link) {
                    $targets = $links[$link] ?? [];
                    self::set_links_locked($userid, $itemid, $link, is_array($targets) ? $targets : []);
                }
            } catch (\Throwable $e) {
                // Undo every part already written; rollback() throws $e again.
                $transaction->rollback($e);
            }
            $transaction->allow_commit();
            return $itemid;
        });
    }

    /**
     * Body of set_links() for a caller that already holds the lock.
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component of origin.
     * @param string $link One of the LINK_ constants allowed for its kind.
     * @param int[] $targetids See set_links().
     */
    private static function set_links_locked(int $userid, int $itemid, string $link, array $targetids): void {
        global $DB;
        [$item, $revision, $decision] = self::require_item($userid, $itemid);
        $relkind = self::LINKS[$item->kind][$link] ?? null;
        if ($relkind === null) {
            throw new validation_exception([$link => get_string('error:syllabuslink', 'local_syllabus')]);
        }
        $targetids = array_values(array_unique(array_map('intval', $targetids)));
        $outcomes = $link === self::LINK_OUTCOMES;
        if ($outcomes) {
            $allowed = self::selected_outcomes((int) $revision->id);
        } else {
            $kind = $link === self::LINK_OBJECTIVES ? self::OBJECTIVE : self::TOPIC;
            $allowed = $DB->get_records_menu(self::TABLE, ['revid' => $revision->id, 'kind' => $kind], '', 'id, logicalkey');
        }
        foreach ($targetids as $targetid) {
            if (!isset($allowed[$targetid])) {
                // Another revision, another kind or an outcome not selected here (CA-CAR-17.1, CA-CAR-04.2).
                throw new validation_exception([$link => get_string('error:syllabuslinktarget', 'local_syllabus')]);
            }
        }
        $field = $outcomes ? 'outcomerevid' : 'toitemid';
        $current = $DB->get_records_menu(self::RELATIONS, ['fromitemid' => $itemid, 'kind' => $relkind], '', 'id, ' . $field);
        $current = array_map('intval', $current);
        $added = array_values(array_diff($targetids, $current));
        $removed = array_values(array_diff($current, $targetids));
        if (!$added && !$removed) {
            return;
        }
        $transaction = $DB->start_delegated_transaction();
        foreach ($current as $relid => $targetid) {
            if (in_array($targetid, $removed, true)) {
                $DB->delete_records(self::RELATIONS, ['id' => $relid]);
            }
        }
        foreach ($added as $targetid) {
            self::insert_relation((int) $revision->id, $relkind, $itemid, $outcomes ? 0 : $targetid, $outcomes ? $targetid : 0);
        }
        syllabus_service::touch((int) $revision->id, $userid);
        self::record($revision, 'syllabus_links', $userid, $decision, [
            'itemid' => $itemid,
            'relation' => $relkind,
            'added' => $added,
            'removed' => $removed,
        ]);
        $transaction->allow_commit();
    }

    /**
     * Associates a source with a topic of the same revision, with optional locators, or changes its locators
     * (RN-CAR-27, RN-CAR-28, CA-CAR-06.5).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $sourceid Source.
     * @param int $topicid Topic of the same revision.
     * @param array $locators chapters, pages, parts and notes; each optional.
     * @return int Id of the relation.
     * @throws access_denied_exception If the source is missing or its revision may not be edited.
     * @throws validation_exception If the topic is not of the revision or a locator is too long.
     */
    public static function link_source(int $userid, int $sourceid, int $topicid, array $locators): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $sourceid, $topicid, $locators): int {
            [$item, $revision, $decision] = self::require_item($userid, $sourceid);
            if ($item->kind !== self::SOURCE) {
                throw new validation_exception(['topicid' => get_string('error:syllabuslink', 'local_syllabus')]);
            }
            if (!$DB->record_exists(self::TABLE, ['id' => $topicid, 'revid' => $revision->id, 'kind' => self::TOPIC])) {
                throw new validation_exception(['topicid' => get_string('error:syllabuslinktarget', 'local_syllabus')]);
            }
            $values = [];
            $errors = [];
            foreach (['chapters', 'pages', 'parts'] as $field) {
                $value = trim((string) ($locators[$field] ?? ''));
                if (\core_text::strlen($value) > self::MAX_LOCATOR) {
                    $errors[$field] = get_string('maximumchars', '', self::MAX_LOCATOR);
                }
                $values[$field] = $value === '' ? null : $value;
            }
            $notes = trim((string) ($locators['notes'] ?? ''));
            if (\core_text::strlen($notes) > syllabus_service::MAX_TEXT) {
                $errors['notes'] = get_string('maximumchars', '', syllabus_service::MAX_TEXT);
            }
            $values['notes'] = $notes === '' ? null : $notes;
            validation_exception::throw_if($errors);

            $existing = $DB->get_record(self::RELATIONS, [
                'fromitemid' => $sourceid,
                'toitemid' => $topicid,
                'outcomerevid' => 0,
                'kind' => self::REL_SOURCE_TOPIC,
            ]);
            $transaction = $DB->start_delegated_transaction();
            if ($existing) {
                $relid = (int) $existing->id;
                $DB->update_record(self::RELATIONS, (object) (['id' => $relid] + $values));
            } else {
                $relid = self::insert_relation((int) $revision->id, self::REL_SOURCE_TOPIC, $sourceid, $topicid, 0, $values);
            }
            syllabus_service::touch((int) $revision->id, $userid);
            self::record($revision, 'syllabus_links', $userid, $decision, [
                'itemid' => $sourceid,
                'relation' => self::REL_SOURCE_TOPIC,
                ($existing ? 'changed' : 'added') => [$topicid],
            ]);
            $transaction->allow_commit();
            return $relid;
        });
    }

    /**
     * Withdraws the association of a source with a topic.
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $relid Relation source → topic.
     * @throws access_denied_exception If the relation is missing or its revision may not be edited.
     */
    public static function unlink_source(int $userid, int $relid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $relid): void {
            $rel = $DB->get_record(self::RELATIONS, ['id' => $relid, 'kind' => self::REL_SOURCE_TOPIC]);
            if (!$rel) {
                \local_syllabus\local\access\permission_service::deny_not_found(
                    $userid,
                    \local_syllabus\local\access\action::SYLLABUS_EDIT,
                    'syllabus_rel',
                    $relid
                );
            }
            [, $revision, $decision] = self::require_item($userid, (int) $rel->fromitemid);
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(self::RELATIONS, ['id' => $relid]);
            syllabus_service::touch((int) $revision->id, $userid);
            self::record($revision, 'syllabus_links', $userid, $decision, [
                'itemid' => (int) $rel->fromitemid,
                'relation' => self::REL_SOURCE_TOPIC,
                'removed' => [(int) $rel->toitemid],
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Moves a topic under another topic of the same revision, or to the root, at the end of its new siblings.
     *
     * A topic never goes under itself or one of its descendants (RN-CAR-18, CA-CAR-05.2).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $topicid Topic.
     * @param int $parentid New parent topic; 0 for the root.
     * @throws access_denied_exception If the topic is missing or its revision may not be edited.
     * @throws validation_exception If the move would create a cycle or the parent is not a topic of the revision.
     */
    public static function move_topic(int $userid, int $topicid, int $parentid): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $topicid, $parentid): void {
            [$item, $revision, $decision] = self::require_item($userid, $topicid);
            if ($item->kind !== self::TOPIC) {
                throw new validation_exception(['parentid' => get_string('error:syllabuslink', 'local_syllabus')]);
            }
            if ((int) $item->parentid === $parentid) {
                return;
            }
            self::check_parent((int) $revision->id, $parentid, $topicid);
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $topicid,
                'parentid' => $parentid,
                'sortorder' => self::next_sortorder((int) $revision->id, self::TOPIC, $parentid),
            ]);
            syllabus_service::touch((int) $revision->id, $userid);
            self::record($revision, 'syllabus_item_move', $userid, $decision, [
                'itemid' => $topicid,
                'from' => (int) $item->parentid,
                'to' => $parentid,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Moves a component one place up or down among its siblings (same kind and parent).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $itemid Component.
     * @param bool $up True to move it up.
     * @throws access_denied_exception If the component is missing or its revision may not be edited.
     */
    public static function reorder(int $userid, int $itemid, bool $up): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $itemid, $up): void {
            [$item, $revision, $decision] = self::require_item($userid, $itemid);
            $siblings = array_values($DB->get_records(
                self::TABLE,
                ['revid' => $revision->id, 'kind' => $item->kind, 'parentid' => $item->parentid],
                'sortorder, id',
                'id, sortorder'
            ));
            $position = array_search($itemid, array_map(fn($s) => (int) $s->id, $siblings), true);
            $other = $up ? $position - 1 : $position + 1;
            if ($position === false || !isset($siblings[$other])) {
                return;
            }
            [$siblings[$position], $siblings[$other]] = [$siblings[$other], $siblings[$position]];
            $transaction = $DB->start_delegated_transaction();
            foreach ($siblings as $index => $sibling) {
                if ((int) $sibling->sortorder !== $index + 1) {
                    $DB->set_field(self::TABLE, 'sortorder', $index + 1, ['id' => $sibling->id]);
                }
            }
            syllabus_service::touch((int) $revision->id, $userid);
            self::record($revision, 'syllabus_item_move', $userid, $decision, ['itemid' => $itemid, 'up' => $up]);
            $transaction->allow_commit();
        });
    }

    /**
     * Components of a revision, ordered for display: by kind, then the tree order of topics.
     *
     * @param int $revid Revision, already authorised for reading.
     * @param string|null $kind Only this kind.
     * @return \stdClass[] Keyed by id.
     */
    public static function items(int $revid, ?string $kind = null): array {
        global $DB;
        $conditions = ['revid' => $revid] + ($kind ? ['kind' => $kind] : []);
        return $DB->get_records(self::TABLE, $conditions, 'kind, parentid, sortorder, id');
    }

    /**
     * Relations of a revision.
     *
     * @param int $revid Revision, already authorised for reading.
     * @param string|null $kind Only this kind.
     * @return \stdClass[] Keyed by id.
     */
    public static function relations(int $revid, ?string $kind = null): array {
        global $DB;
        $conditions = ['revid' => $revid] + ($kind ? ['kind' => $kind] : []);
        return $DB->get_records(self::RELATIONS, $conditions, 'id');
    }

    /**
     * Topics of a revision in the order of the tree (depth first), with their depth and whether they are final.
     *
     * @param int $revid Revision, already authorised for reading.
     * @return \stdClass[] Topics with depth and final, in order.
     */
    public static function topic_tree(int $revid): array {
        $topics = self::items($revid, self::TOPIC);
        $children = [];
        foreach ($topics as $topic) {
            $children[(int) $topic->parentid][] = $topic;
        }
        $ordered = [];
        $walk = function (int $parentid, int $depth) use (&$walk, &$ordered, $children): void {
            foreach ($children[$parentid] ?? [] as $topic) {
                $topic->depth = $depth;
                $topic->final = empty($children[(int) $topic->id]);
                $ordered[(int) $topic->id] = $topic;
                $walk((int) $topic->id, $depth + 1);
            }
        };
        $walk(0, 0);
        return $ordered;
    }

    /**
     * Outcomes selected in a revision: revision of the RAI or RAP keyed by id, with its code, kind and text.
     *
     * @param int $revid Revision.
     * @return array<int, \stdClass> Keyed by the id of the outcome revision; each with itemid, kind, code, revnum and
     *                               description.
     */
    public static function selected_outcomes(int $revid): array {
        global $DB;
        $sql = "SELECT r.outcomerevid AS id, r.fromitemid AS itemid, o.kind, o.code, orv.revnum, orv.description
                  FROM {local_syllabus_syllabus_rel} r
                  JOIN {local_syllabus_syllabus_item} i ON i.id = r.fromitemid AND i.kind = :outcome
                  JOIN {local_syllabus_outcome_rev} orv ON orv.id = r.outcomerevid
                  JOIN {local_syllabus_outcome} o ON o.id = orv.outcomeid
                 WHERE r.revid = :revid AND r.kind = :kind
              ORDER BY o.kind, o.code";
        return $DB->get_records_sql($sql, ['outcome' => self::OUTCOME, 'revid' => $revid, 'kind' => self::REL_ITEM_OUTCOME]);
    }

    /**
     * RAI and RAP that the revision may select now: verified RAI of the catalogue and approved RAP of the owner
     * programme; a department or a continuing programme has no RAP to offer (D-042, CA-CAR-04.9).
     *
     * @param \stdClass $revision Revision with unitid and unittype.
     * @return array<int, string> Labels keyed by the id of the outcome revision.
     */
    public static function selectable_outcomes(\stdClass $revision): array {
        $options = catalog_service::selectable_rai();
        if ($revision->unittype === unit_service::TYPE_PROGRAM) {
            $options += rap_service::selectable((int) $revision->unitid);
        }
        return $options;
    }

    /**
     * Requires the edition of the revision of a component received by id.
     *
     * @param int $userid User who acts.
     * @param int $itemid Component.
     * @return array{0: \stdClass, 1: \stdClass, 2: decision} Component, revision and allowed decision.
     * @throws access_denied_exception If the component is missing or its revision may not be edited.
     */
    private static function require_item(int $userid, int $itemid): array {
        global $DB;
        $item = $DB->get_record(self::TABLE, ['id' => $itemid]);
        if (!$item) {
            \local_syllabus\local\access\permission_service::deny_not_found(
                $userid,
                \local_syllabus\local\access\action::SYLLABUS_EDIT,
                'syllabus_item',
                $itemid
            );
        }
        $decision = syllabus_service::require_edit($userid, (int) $item->revid);
        return [$item, syllabus_service::get_revision((int) $item->revid), $decision];
    }

    /**
     * Fields of a component taken from the data received, validated on the server.
     *
     * @param \stdClass $revision Revision with its unit.
     * @param string $kind Kind.
     * @param array $data Data received.
     * @param \stdClass|null $item Component being edited.
     * @return array<string, mixed>
     * @throws validation_exception If the data is rejected.
     */
    private static function clean(\stdClass $revision, string $kind, array $data, ?\stdClass $item): array {
        global $DB;
        $errors = [];
        $fields = [];
        if ($kind === self::STRATEGY && (array_key_exists('outcomerevid', $data) || array_key_exists('raprevid', $data))) {
            // A strategy never points to a RAP: coverage is derived through the objectives (D-040, CA-EVA-03.4).
            throw new validation_exception(['outcomerevid' => get_string('error:syllabusstrategyrap', 'local_syllabus')]);
        }
        if (in_array($kind, [self::OBJECTIVE, self::COMPETENCE, self::TOPIC], true)) {
            $fields['title'] = self::clean_text($data['title'] ?? '', self::MAX_TITLE, 'title', $errors, true);
        }
        switch ($kind) {
            case self::OBJECTIVE:
                $type = (string) ($data['objectivetype'] ?? '');
                if (!in_array($type, [self::ESSENTIAL, self::TRANSVERSAL], true)) {
                    // Essential or transversal is never inferred (CA-CAR-03.1).
                    $errors['objectivetype'] = get_string('error:syllabusobjectivetype', 'local_syllabus');
                }
                $fields['essential'] = $type === self::ESSENTIAL ? 1 : 0;
                $level = trim((string) ($data['cognitivelevel'] ?? ''));
                if ($level !== '' && !in_array($level, self::COGNITIVE_LEVELS, true)) {
                    // Only the six levels of the controlled list; empty is admitted in a draft (CA-CAR-03.7, 03.8).
                    $errors['cognitivelevel'] = get_string('error:syllabuslevel', 'local_syllabus');
                }
                $fields['cognitivelevel'] = $level === '' ? null : $level;
                break;
            case self::COMPETENCE:
            case self::STRATEGY:
                $type = $kind === self::COMPETENCE ? catalog_service::TYPE_COMPETENCETYPE : catalog_service::TYPE_EVALSTRATEGY;
                $catalogitemid = (int) ($data['catalogitemid'] ?? 0);
                $kept = $item && (int) $item->catalogitemid === $catalogitemid;
                if (!$kept && !catalog_service::is_selectable($catalogitemid, $type)) {
                    // Only an active and verified element of the catalogue, never free text (CA-CAR-03.4, CA-EVA-03.2).
                    $errors['catalogitemid'] = get_string('error:catalogitem', 'local_syllabus');
                }
                if ($kind === self::STRATEGY && !isset($errors['catalogitemid'])) {
                    $select = 'revid = :revid AND kind = :kind AND catalogitemid = :catalogitemid AND id <> :id';
                    $params = [
                        'revid' => $revision->id,
                        'kind' => $kind,
                        'catalogitemid' => $catalogitemid,
                        'id' => $item->id ?? 0,
                    ];
                    if ($DB->record_exists_select(self::TABLE, $select, $params)) {
                        $errors['catalogitemid'] = get_string('error:syllabusduplicate', 'local_syllabus');
                    }
                    $fields['description'] = self::clean_text(
                        $data['description'] ?? '',
                        syllabus_service::MAX_TEXT,
                        'description',
                        $errors,
                        false
                    );
                }
                $fields['catalogitemid'] = $catalogitemid;
                break;
            case self::TOPIC:
                if (!$item) {
                    $fields['parentid'] = (int) ($data['parentid'] ?? 0);
                    try {
                        self::check_parent((int) $revision->id, $fields['parentid'], 0);
                    } catch (validation_exception $e) {
                        $errors += $e->errors;
                    }
                }
                break;
            case self::SOURCE:
                $fields['description'] = self::clean_text(
                    $data['description'] ?? '',
                    syllabus_service::MAX_TEXT,
                    'description',
                    $errors,
                    true
                );
                $classification = (string) ($data['classification'] ?? '');
                if (!in_array($classification, [self::BASIC, self::COMPLEMENTARY], true)) {
                    // A source without its classification is not saved (CA-CAR-06.4).
                    $errors['classification'] = get_string('error:syllabussourcetype', 'local_syllabus');
                }
                $fields['essential'] = $classification === self::BASIC ? 1 : 0;
                $url = trim((string) ($data['url'] ?? ''));
                if ($url !== '' && (\core_text::strlen($url) > self::MAX_TITLE || clean_param($url, PARAM_URL) !== $url)) {
                    $errors['url'] = get_string('error:syllabusurl', 'local_syllabus');
                }
                $fields['url'] = $url === '' ? null : $url;
                break;
            case self::OUTCOME:
                $outcomerevid = (int) ($data['outcomerevid'] ?? 0);
                if (!array_key_exists($outcomerevid, self::selectable_outcomes($revision))) {
                    // Only authorised referents of the programme or the catalogue (CA-CAR-04.2, D-042).
                    $errors['outcomerevid'] = get_string('error:syllabusoutcome', 'local_syllabus');
                } else if (array_key_exists($outcomerevid, self::selected_outcomes((int) $revision->id))) {
                    $errors['outcomerevid'] = get_string('error:syllabusduplicate', 'local_syllabus');
                }
                $fields['outcomerevid'] = $outcomerevid;
                break;
        }
        validation_exception::throw_if($errors);
        return $fields;
    }

    /**
     * A text received, trimmed and bounded.
     *
     * @param mixed $value Value received.
     * @param int $max Longest length.
     * @param string $field Field.
     * @param array $errors Errors, by reference.
     * @param bool $required Whether it may not be empty.
     * @return string|null
     */
    private static function clean_text(mixed $value, int $max, string $field, array &$errors, bool $required): ?string {
        $text = trim((string) $value);
        if ($required && $text === '') {
            $errors[$field] = get_string('required');
        } else if (\core_text::strlen($text) > $max) {
            $errors[$field] = get_string('maximumchars', '', $max);
        }
        return $text === '' ? null : $text;
    }

    /**
     * Checks a parent of a topic: a topic of the same revision that is not the topic itself nor one of its descendants.
     *
     * @param int $revid Revision.
     * @param int $parentid Parent; 0 for the root.
     * @param int $topicid Topic that moves; 0 for a new one.
     * @throws validation_exception If the parent is rejected.
     */
    private static function check_parent(int $revid, int $parentid, int $topicid): void {
        global $DB;
        if (!$parentid) {
            return;
        }
        $topics = $DB->get_records_menu(self::TABLE, ['revid' => $revid, 'kind' => self::TOPIC], '', 'id, parentid');
        if (!isset($topics[$parentid])) {
            throw new validation_exception(['parentid' => get_string('error:syllabuslinktarget', 'local_syllabus')]);
        }
        $depth = 1;
        for ($node = $parentid; $node; $node = (int) ($topics[$node] ?? 0)) {
            if ($node === $topicid || $depth > count($topics)) {
                // The topic would hang from itself (CA-CAR-05.2).
                throw new validation_exception(['parentid' => get_string('error:syllabuscycle', 'local_syllabus')]);
            }
            $depth++;
        }
        if ($depth > self::MAX_DEPTH) {
            throw new validation_exception(['parentid' => get_string('error:syllabusdepth', 'local_syllabus', self::MAX_DEPTH)]);
        }
    }

    /**
     * Labels of the active relations of a component, which prevent deleting it (RN-CAR-29).
     *
     * @param \stdClass $item Component.
     * @return string[]
     */
    private static function active_relations(\stdClass $item): array {
        global $DB;
        $itemid = (int) $item->id;
        $others = [];
        $select = 'toitemid = :to OR (fromitemid = :from AND kind <> :own)';
        $params = ['to' => $itemid, 'from' => $itemid, 'own' => $item->kind === self::OUTCOME ? self::REL_ITEM_OUTCOME : ''];
        foreach ($DB->get_records_select(self::RELATIONS, $select, $params) as $rel) {
            $others[] = (int) $rel->fromitemid === $itemid ? (int) $rel->toitemid : (int) $rel->fromitemid;
        }
        if ($item->kind === self::TOPIC) {
            $others = array_merge($others, array_keys($DB->get_records(self::TABLE, ['parentid' => $itemid], '', 'id')));
        }
        if ($item->kind === self::OUTCOME) {
            $own = $DB->get_field(self::RELATIONS, 'outcomerevid', ['fromitemid' => $itemid, 'kind' => self::REL_ITEM_OUTCOME]);
            $select = 'revid = :revid AND kind = :kind AND outcomerevid = :outcomerevid AND fromitemid <> :itemid';
            $params = [
                'revid' => $item->revid,
                'kind' => self::REL_ITEM_OUTCOME,
                'outcomerevid' => (int) $own,
                'itemid' => $itemid,
            ];
            foreach ($DB->get_records_select(self::RELATIONS, $select, $params) as $rel) {
                $others[] = (int) $rel->fromitemid;
            }
        }
        $others = array_values(array_unique(array_filter($others)));
        if (!$others) {
            return [];
        }
        $labels = [];
        $fields = 'id, kind, title, description, catalogitemid';
        foreach ($DB->get_records_list(self::TABLE, 'id', $others, 'kind, sortorder', $fields) as $other) {
            $name = $other->kind === self::STRATEGY
                ? validator::strategy_name($other)
                : (string) ($other->title ?? $other->description);
            $labels[] = get_string('syl:kind:' . $other->kind, 'local_syllabus') . ' «' . shorten_text($name, 60) . '»';
        }
        return $labels;
    }

    /**
     * Next place among the siblings of a component.
     *
     * @param int $revid Revision.
     * @param string $kind Kind.
     * @param int $parentid Parent (topics).
     * @return int
     */
    private static function next_sortorder(int $revid, string $kind, int $parentid): int {
        global $DB;
        $params = ['revid' => $revid, 'kind' => $kind, 'parentid' => $parentid];
        return (int) $DB->get_field(self::TABLE, 'COALESCE(MAX(sortorder), 0)', $params) + 1;
    }

    /**
     * Inserts a relation.
     *
     * @param int $revid Revision.
     * @param string $kind Kind of relation.
     * @param int $fromitemid Component of origin.
     * @param int $toitemid Component of destination; 0 for an outcome.
     * @param int $outcomerevid Revision of the RAI or RAP; 0 if none.
     * @param array $extra Locators of a source in a topic.
     * @return int
     */
    private static function insert_relation(
        int $revid,
        string $kind,
        int $fromitemid,
        int $toitemid,
        int $outcomerevid,
        array $extra = []
    ): int {
        global $DB;
        return (int) $DB->insert_record(self::RELATIONS, (object) ([
            'revid' => $revid,
            'kind' => $kind,
            'fromitemid' => $fromitemid,
            'toitemid' => $toitemid,
            'outcomerevid' => $outcomerevid,
        ] + $extra));
    }

    /**
     * Writes an entry of the history of the revision.
     *
     * @param \stdClass $revision Revision.
     * @param string $action Action.
     * @param int $userid Author.
     * @param decision $decision Allowed decision.
     * @param array $details Details.
     */
    private static function record(\stdClass $revision, string $action, int $userid, decision $decision, array $details): void {
        recorder::record(
            syllabus_service::ENTITY,
            (int) $revision->id,
            (int) $revision->unitid,
            $action,
            $userid,
            $decision->capacity,
            $details + $decision->history_details()
        );
    }
}
