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
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\validation_exception;

/**
 * Comparison of two revisions of the same syllabus, by section, with its effects (HU-CAR-13, RN-CAR-40 to 42).
 *
 * Components are matched by their logical key, stable between revisions of a syllabus: a component of the later
 * revision without match was added, one of the earlier revision without match was removed, one under another parent
 * topic or in another position was moved, and one with another text or classification changed. Added, removed and
 * moved topics, objectives, outcomes and strategies are structural changes. The comparison also lists the topics whose
 * developments of inputs, delivered for the earlier revision, would need confirmation or update (D-013).
 *
 * The comparison only reads: no delivery, adoption of a receiving plan nor package changes its revision (D-013, D-014,
 * CA-CAR-13.2, CA-CAR-13.3), and the user needs the reading of both revisions (CA-CAR-13.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class revision_diff {
    /** @var string Change: only in the later revision. */
    public const ADDED = 'added';

    /** @var string Change: only in the earlier revision. */
    public const REMOVED = 'removed';

    /** @var string Change: another parent or position. */
    public const MOVED = 'moved';

    /** @var string Change: another text or classification. */
    public const CHANGED = 'changed';

    /** @var string[] Kinds whose addition, removal or move is a structural change (RN-CAR-40). */
    public const STRUCTURAL_KINDS = [
        item_service::TOPIC,
        item_service::OBJECTIVE,
        item_service::OUTCOME,
        item_service::STRATEGY,
    ];

    /** @var array<string, int> Section of each kind of component (syllabus_service::GROUPS). */
    public const KIND_SECTIONS = [
        item_service::OBJECTIVE => 3,
        item_service::COMPETENCE => 4,
        item_service::OUTCOME => 5,
        item_service::TOPIC => 6,
        item_service::STRATEGY => 8,
        item_service::SOURCE => 9,
    ];

    /** @var string[] Fields of a component whose difference is a change of content. */
    private const ITEM_FIELDS = ['title', 'description', 'essential', 'cognitivelevel', 'catalogitemid', 'url', 'outcomerevid'];

    /**
     * Compares two revisions of a syllabus that the user reads.
     *
     * @param int $userid User who asks.
     * @param int $revaid One revision.
     * @param int $revbid The other revision; the earlier of both is the base.
     * @return \stdClass base, other (revisions with their labels), fields (section, field), items (section, kind, change,
     *                   structural, title, previous), relations (added, removed counts), affected (topic, change,
     *                   deliveries) and identical (bool).
     * @throws access_denied_exception If the user may not read one of the revisions (CA-CAR-13.5).
     * @throws validation_exception If the revisions are the same or belong to different syllabi.
     */
    public static function compare(int $userid, int $revaid, int $revbid): \stdClass {
        $targeta = syllabus_service::require_view($userid, $revaid);
        syllabus_service::require_view($userid, $revbid);
        $a = syllabus_service::get_revision($revaid);
        $b = syllabus_service::get_revision($revbid);
        if ($revaid === $revbid || (int) $a->syllabusid !== (int) $b->syllabusid) {
            throw new validation_exception(['revid' => get_string('error:syllabusdiffpair', 'local_syllabus')]);
        }
        [$base, $other] = (int) $a->id < (int) $b->id ? [$a, $b] : [$b, $a];

        $result = (object) [
            'base' => $base,
            'other' => $other,
            'baselabel' => syllabus_service::label($base, (string) $base->code),
            'otherlabel' => syllabus_service::label($other, (string) $other->code),
            'fields' => self::fields($base, $other),
            'items' => [],
            'relations' => self::relations((int) $base->id, (int) $other->id),
            'affected' => [],
        ];
        [$result->items, $topics] = self::items((int) $base->id, (int) $other->id);
        $deliveries = target::subject_deliveries((int) $targeta->subjectid);
        if ($topics && permission_service::check($userid, action::DELIVERY_VIEW, $deliveries)->allowed) {
            // Only for whoever reads the inputs of the subject: the collaborator of the syllabus does not (RN-EQU-18).
            $result->affected = self::affected((int) $base->id, $topics);
        }
        $result->identical = !$result->fields && !$result->items && !$result->relations['added']
            && !$result->relations['removed'];
        return $result;
    }

    /**
     * Fields of single value that differ, by section.
     *
     * @param \stdClass $base Earlier revision.
     * @param \stdClass $other Later revision.
     * @return array<int, array{section: int, field: string}>
     */
    private static function fields(\stdClass $base, \stdClass $other): array {
        $changes = [];
        foreach (syllabus_service::SECTION_FIELDS as $section => $fields) {
            foreach ($fields as $field) {
                if (self::normalise($base->$field ?? null) !== self::normalise($other->$field ?? null)) {
                    $changes[] = ['section' => $section, 'field' => $field];
                }
            }
        }
        return $changes;
    }

    /**
     * Components added, removed, moved or changed, matched by logical key, by section and kind.
     *
     * @param int $baseid Earlier revision.
     * @param int $otherid Later revision.
     * @return array{0: array, 1: array<int, string>} Changes, and the topics of the base revision removed or changed,
     *                                                 keyed by item id with their change.
     */
    private static function items(int $baseid, int $otherid): array {
        $before = self::load_items($baseid);
        $after = self::load_items($otherid);
        $rankbefore = self::ranks($before, $after);
        $rankafter = self::ranks($after, $before);
        $changes = [];
        $topics = [];
        foreach ($after as $key => $item) {
            if (!isset($before[$key])) {
                $changes[] = self::change($item, self::ADDED, null);
                continue;
            }
            $old = $before[$key];
            $edited = false;
            foreach (self::ITEM_FIELDS as $field) {
                if (self::normalise($old->$field) !== self::normalise($item->$field)) {
                    $edited = true;
                }
            }
            // Moved means another parent or another place among the siblings kept in both revisions: the sort order
            // itself shifts when a sibling is removed or the list is renumbered (RN-CAR-40).
            $moved = $old->parentkey !== $item->parentkey || $rankbefore[$key] !== $rankafter[$key];
            if ($moved) {
                $changes[] = self::change($item, self::MOVED, $old);
            }
            if ($edited) {
                $changes[] = self::change($item, self::CHANGED, $old);
                if ($item->kind === item_service::TOPIC) {
                    $topics[(int) $old->id] = self::CHANGED;
                }
            }
        }
        foreach ($before as $key => $item) {
            if (!isset($after[$key])) {
                $changes[] = self::change($item, self::REMOVED, null);
                if ($item->kind === item_service::TOPIC) {
                    $topics[(int) $item->id] = self::REMOVED;
                }
            }
        }
        usort($changes, fn(array $x, array $y): int => [$x['section'], $x['change'], $x['title']]
            <=> [$y['section'], $y['change'], $y['title']]);
        return [$changes, $topics];
    }

    /**
     * Place of each component among its siblings (same kind and parent) that exist in both revisions.
     *
     * @param array<string, \stdClass> $items Components of one revision, keyed by logical key.
     * @param array<string, \stdClass> $others Components of the other revision, keyed by logical key.
     * @return array<string, int> Place from 0, keyed by logical key; only the components kept in both.
     */
    private static function ranks(array $items, array $others): array {
        $groups = [];
        foreach ($items as $key => $item) {
            if (isset($others[$key])) {
                $groups[$item->kind . '|' . $item->parentkey][$key] = (int) $item->sortorder;
            }
        }
        $ranks = [];
        foreach ($groups as $group) {
            asort($group);
            $ranks += array_flip(array_keys($group));
        }
        return $ranks;
    }

    /**
     * Relations between components (and with RAI or RAP) added or removed, matched by the logical keys of both ends.
     *
     * @param int $baseid Earlier revision.
     * @param int $otherid Later revision.
     * @return array{added: int, removed: int}
     */
    private static function relations(int $baseid, int $otherid): array {
        $before = self::load_relations($baseid);
        $after = self::load_relations($otherid);
        return [
            'added' => count(array_diff_key($after, $before)),
            'removed' => count(array_diff_key($before, $after)),
        ];
    }

    /**
     * Deliveries for the earlier revision whose developments fall on a topic removed or changed in the later one.
     *
     * @param int $baseid Earlier revision.
     * @param array<int, string> $topics Topics of the base revision removed or changed, keyed by item id.
     * @return array<int, array{topic: string, change: string, deliveries: string[]}>
     */
    private static function affected(int $baseid, array $topics): array {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(array_keys($topics), SQL_PARAMS_NAMED);
        $sql = "SELECT dt.id, dt.topicid, i.title, d.id AS deliveryid, d.scope, d.status
                  FROM {" . delivery_service::TOPICS . "} dt
                  JOIN {" . delivery_service::TABLE . "} d ON d.id = dt.deliveryid
                  JOIN {" . item_service::TABLE . "} i ON i.id = dt.topicid
                 WHERE d.syllabusrevid = :revid AND d.status <> :superseded AND dt.topicid $insql
              ORDER BY i.title, d.id";
        $params += ['revid' => $baseid, 'superseded' => delivery_service::SUPERSEDED];
        $affected = [];
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $topicid = (int) $row->topicid;
            $affected[$topicid] = $affected[$topicid] ?? [
                'topic' => (string) $row->title,
                'change' => $topics[$topicid],
                'deliveries' => [],
            ];
            $affected[$topicid]['deliveries'][] = get_string('syl:diff:delivery', 'local_syllabus', (object) [
                'id' => (int) $row->deliveryid,
                'scope' => get_string('ins:scope:' . $row->scope, 'local_syllabus'),
                'status' => get_string('ins:status:' . $row->status, 'local_syllabus'),
            ]);
        }
        return array_values($affected);
    }

    /**
     * Components of a revision keyed by logical key, with the logical key of their parent topic.
     *
     * @param int $revid Revision.
     * @return array<string, \stdClass>
     */
    private static function load_items(int $revid): array {
        global $DB;
        $sql = "SELECT i.id, i.kind, i.logicalkey, i.sortorder, i.essential, i.cognitivelevel, i.title, i.description,
                       i.catalogitemid, i.url, COALESCE(p.logicalkey, '') AS parentkey, r.outcomerevid, o.code AS outcomecode
                  FROM {" . item_service::TABLE . "} i
             LEFT JOIN {" . item_service::TABLE . "} p ON p.id = i.parentid
             LEFT JOIN {" . item_service::RELATIONS . "} r ON r.fromitemid = i.id AND r.kind = :rel AND i.kind = :outcome
             LEFT JOIN {local_syllabus_outcome_rev} orv ON orv.id = r.outcomerevid
             LEFT JOIN {local_syllabus_outcome} o ON o.id = orv.outcomeid
                 WHERE i.revid = :revid";
        $params = ['revid' => $revid, 'rel' => item_service::REL_ITEM_OUTCOME, 'outcome' => item_service::OUTCOME];
        $items = [];
        foreach ($DB->get_recordset_sql($sql, $params) as $item) {
            $items[$item->logicalkey] = $item;
        }
        return $items;
    }

    /**
     * Relations of a revision keyed by their kind and the logical keys of both ends (or the RAI or RAP fixed).
     *
     * @param int $revid Revision.
     * @return array<string, true>
     */
    private static function load_relations(int $revid): array {
        global $DB;
        $sql = "SELECT r.id, r.kind, f.logicalkey AS fromkey, COALESCE(t.logicalkey, '') AS tokey, r.outcomerevid,
                       r.chapters, r.pages, r.parts
                  FROM {" . item_service::RELATIONS . "} r
                  JOIN {" . item_service::TABLE . "} f ON f.id = r.fromitemid
             LEFT JOIN {" . item_service::TABLE . "} t ON t.id = r.toitemid
                 WHERE r.revid = :revid";
        $relations = [];
        foreach ($DB->get_recordset_sql($sql, ['revid' => $revid]) as $rel) {
            $key = implode('|', [$rel->kind, $rel->fromkey, $rel->tokey, (int) $rel->outcomerevid, (string) $rel->chapters,
                (string) $rel->pages, (string) $rel->parts]);
            $relations[$key] = true;
        }
        return $relations;
    }

    /**
     * One change, ready to show.
     *
     * @param \stdClass $item Component (of the later revision, or of the earlier one if removed).
     * @param string $change Change.
     * @param \stdClass|null $old Component in the earlier revision, if any.
     * @return array{section: int, kind: string, change: string, structural: bool, title: string, previous: string}
     */
    private static function change(\stdClass $item, string $change, ?\stdClass $old): array {
        $structural = in_array($item->kind, self::STRUCTURAL_KINDS, true) && $change !== self::CHANGED;
        return [
            'section' => self::KIND_SECTIONS[$item->kind] ?? 0,
            'kind' => (string) $item->kind,
            'change' => $change,
            'structural' => $structural,
            'title' => self::title($item),
            'previous' => $old && $change === self::CHANGED && self::title($old) !== self::title($item) ? self::title($old) : '',
        ];
    }

    /**
     * Short text that identifies a component.
     *
     * @param \stdClass $item Component.
     * @return string
     */
    private static function title(\stdClass $item): string {
        $text = trim((string) ($item->outcomecode ?? $item->title ?? ''));
        if ($text === '') {
            $text = trim(strip_tags((string) ($item->description ?? '')));
        }
        return \core_text::substr($text, 0, 160);
    }

    /**
     * Value compared: null and empty text are the same, and so are numbers given as text.
     *
     * @param mixed $value Value.
     * @return string|null
     */
    private static function normalise($value): ?string {
        if ($value === null) {
            return null;
        }
        $value = trim((string) $value);
        return $value === '' ? null : $value;
    }
}
