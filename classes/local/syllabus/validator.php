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
use local_syllabus\local\subject\dedication;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\unit\unit_service;

/**
 * Structural validations of a syllabus revision (HU-CAR-07; CA-CAR-02.3, 03.2, 03.3, 03.8, 04.5, 05.3, 05.4, 06.1,
 * 06.2, 06.4, 06.6; CA-EVA-01.3, 04.1, 04.2).
 *
 * The results are computed on the exact content of the revision and grouped as blocking errors, warnings and
 * recommendations, each with its section and element (CA-CAR-07.5). The classification follows the RN that fix it and
 * the proposal of QN-CAR-1 approved by D-043: everything blocking except a RAP without contribution and a final topic
 * without source, which are warnings. A draft is always saved: the results only block submitting and approving (S8).
 * There is no qualitative validation with AI and no content leaves for external services (RN-CAR-49, CA-CAR-07.6);
 * nor any check of percentages or weights, which Syllabus does not store (RN-CAR-25, CA-CAR-07.4).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class validator {
    /** @var string Blocking error: the revision is saved but neither submitted nor approved. */
    public const BLOCKING = 'blocking';

    /** @var string Warning: it does not block; an approval with warnings asks for acknowledgement (S8). */
    public const WARNING = 'warning';

    /** @var string Recommendation. */
    public const RECOMMENDATION = 'recommendation';

    /** @var string[] Severities in the order they are shown. */
    public const SEVERITIES = [self::BLOCKING, self::WARNING, self::RECOMMENDATION];

    /**
     * Validates a revision for a user who may read it (CA-CAR-07.7).
     *
     * @param int $userid User who asks.
     * @param int $revid Revision.
     * @return \stdClass[] Findings: severity, section, code, itemid and message.
     * @throws access_denied_exception If the user may not read the revision: nothing is returned.
     */
    public static function validate(int $userid, int $revid): array {
        syllabus_service::require_view($userid, $revid);
        return self::findings($revid);
    }

    /**
     * Findings of a revision, without checking the permission: for services that already authorised the operation.
     *
     * @param int $revid Revision.
     * @return \stdClass[] Ordered by severity and section.
     */
    public static function findings(int $revid): array {
        $revision = syllabus_service::get_revision($revid);
        $subject = subject_service::get((int) $revision->subjectid);
        $items = item_service::items($revid);
        $relations = item_service::relations($revid);
        $bykind = array_fill_keys(item_service::KINDS, []);
        foreach ($items as $item) {
            $bykind[$item->kind][(int) $item->id] = $item;
        }
        $from = [];
        $to = [];
        $outcomeuse = [];
        foreach ($relations as $rel) {
            $from[$rel->kind][(int) $rel->fromitemid][] = $rel;
            if ((int) $rel->toitemid) {
                $to[$rel->kind][(int) $rel->toitemid][] = $rel;
            }
            if ($rel->kind === item_service::REL_ITEM_OUTCOME && !isset($bykind[item_service::OUTCOME][(int) $rel->fromitemid])) {
                $kind = $items[(int) $rel->fromitemid]->kind ?? '';
                if ($kind === item_service::OBJECTIVE || $kind === item_service::COMPETENCE) {
                    $outcomeuse[(int) $rel->outcomerevid] = true;
                }
            }
        }
        $findings = [];
        $add = function (string $severity, int $section, string $code, int $itemid = 0, string $label = '') use (&$findings): void {
            $findings[] = (object) [
                'severity' => $severity,
                'section' => $section,
                'code' => $code,
                'itemid' => $itemid,
                'message' => get_string('validation:' . $code, 'local_syllabus', $label),
            ];
        };
        $name = fn(\stdClass $item): string => shorten_text((string) ($item->title ?? $item->description), 80);

        // 1 · Identification: the dedication of the identity (D-021) and the breakdown of a virtual subject (D-058).
        if (!dedication::subject_is_consistent($subject)) {
            $add(self::BLOCKING, 1, 'dedication', 0, dedication::message(
                (int) $subject->credits,
                (int) $subject->hoursdirect,
                (int) $subject->hoursindep
            ));
        }
        $identification = syllabus_service::identification($revid);
        $hourssync = $identification->hourssync;
        $hoursasync = $identification->hoursasync;
        if ($identification->virtual && !dedication::breakdown_is_complete($identification->hoursdirect, $hourssync, $hoursasync)) {
            $add(self::BLOCKING, 1, 'breakdown', 0, (string) $identification->hoursdirect);
        }

        // 2 · Justification (RN-CAR-09).
        if (self::blank($revision->justification)) {
            $add(self::BLOCKING, 2, 'justification');
        }

        // 3 · Objectives: at least one essential (RN-CAR-11) and each with its cognitive level (RN-CAR-58).
        $objectives = $bykind[item_service::OBJECTIVE];
        if (!array_filter($objectives, fn(\stdClass $o): bool => (int) $o->essential === 1)) {
            $add(self::BLOCKING, 3, 'noessential');
        }
        foreach ($objectives as $id => $objective) {
            if ($objective->cognitivelevel === null || $objective->cognitivelevel === '') {
                $add(self::BLOCKING, 3, 'nolevel', $id, $name($objective));
            }
        }

        // 5 · A selected RAP without objective or competence that contributes to it: a warning (RN-CAR-14, QN-CAR-1).
        // Only a formal programme has RAP (D-042); the outcomes of a department or continuing programme are RAI.
        if ($revision->unittype === unit_service::TYPE_PROGRAM) {
            foreach (item_service::selected_outcomes($revid) as $outcomerevid => $outcome) {
                if ($outcome->kind === 'rap' && empty($outcomeuse[$outcomerevid])) {
                    $add(self::WARNING, 5, 'rapunused', (int) $outcome->itemid, $outcome->code);
                }
            }
        }

        // 6 · Thematic structure: each final topic with an objective (RN-CAR-19) and each essential objective with a
        // final topic that supports it (RN-CAR-20).
        $tree = item_service::topic_tree($revid);
        $supported = [];
        foreach ($tree as $id => $topic) {
            if (!$topic->final) {
                continue;
            }
            $links = $from[item_service::REL_TOPIC_OBJECTIVE][$id] ?? [];
            if (!$links) {
                $add(self::BLOCKING, 6, 'topicnoobjective', $id, $name($topic));
            }
            foreach ($links as $rel) {
                $supported[(int) $rel->toitemid] = true;
            }
        }
        foreach ($objectives as $id => $objective) {
            if ((int) $objective->essential === 1 && empty($supported[$id])) {
                $add(self::BLOCKING, 6, 'objectivenotopic', $id, $name($objective));
            }
        }

        // 7 · Methodology (RN-CAR-22) and special conditions described or declared absent (RN-CAR-54).
        if (self::blank($revision->methodology)) {
            $add(self::BLOCKING, 7, 'methodology');
        }
        if (self::blank($revision->specialconditions) && !(int) $revision->nospecialcond) {
            $add(self::BLOCKING, 7, 'specialconditions');
        }

        // 8 · Evaluation: horizon (RN-EVA-01), each objective with a strategy and each strategy with an objective
        // (RN-CAR-24, RN-EVA-03). No percentages are checked (RN-CAR-25).
        if (self::blank($revision->evalhorizon)) {
            $add(self::BLOCKING, 8, 'evalhorizon');
        }
        $covered = [];
        foreach ($bykind[item_service::STRATEGY] as $id => $strategy) {
            $links = $from[item_service::REL_STRATEGY_OBJECTIVE][$id] ?? [];
            if (!$links) {
                $add(self::BLOCKING, 8, 'strategynoobjective', $id, self::strategy_name($strategy));
            }
            foreach ($links as $rel) {
                $covered[(int) $rel->toitemid] = true;
            }
        }
        foreach ($objectives as $id => $objective) {
            if (empty($covered[$id])) {
                $add(self::BLOCKING, 8, 'objectivenostrategy', $id, $name($objective));
            }
        }

        // 9 · Bibliography: at least one source (RN-CAR-26); each source supports a topic (blocking) and each final
        // topic has a source (warning) (RN-CAR-47).
        $sources = $bykind[item_service::SOURCE];
        if (!$sources) {
            $add(self::BLOCKING, 9, 'nosources');
        }
        foreach ($sources as $id => $source) {
            if (empty($from[item_service::REL_SOURCE_TOPIC][$id])) {
                $add(self::BLOCKING, 9, 'sourcenotopic', $id, $name($source));
            }
        }
        foreach ($tree as $id => $topic) {
            if ($topic->final && empty($to[item_service::REL_SOURCE_TOPIC][$id])) {
                $add(self::WARNING, 9, 'topicnosource', $id, $name($topic));
            }
        }

        $order = array_flip(self::SEVERITIES);
        usort(
            $findings,
            fn(\stdClass $a, \stdClass $b): int => [$order[$a->severity], $a->section] <=> [$order[$b->severity], $b->section]
        );
        return $findings;
    }

    /**
     * Whether some finding blocks.
     *
     * @param \stdClass[] $findings Findings.
     * @return bool
     */
    public static function has_blocking(array $findings): bool {
        foreach ($findings as $finding) {
            if ($finding->severity === self::BLOCKING) {
                return true;
            }
        }
        return false;
    }

    /**
     * Text with the count of blocking errors and warnings, in singular or plural as the count asks (AG-25).
     *
     * @param \stdClass[] $findings Findings.
     * @return string Plain text, to escape when printed.
     */
    public static function summary(array $findings): string {
        $counts = array_count_values(array_map(fn(\stdClass $f): string => $f->severity, $findings));
        $blocking = (int) ($counts[self::BLOCKING] ?? 0);
        $warning = (int) ($counts[self::WARNING] ?? 0);
        return get_string('validation:summary', 'local_syllabus', (object) [
            'blocking' => get_string('validation:blocking:' . ($blocking === 1 ? 'one' : 'other'), 'local_syllabus', $blocking),
            'warning' => get_string('validation:warning:' . ($warning === 1 ? 'one' : 'other'), 'local_syllabus', $warning),
        ]);
    }

    /**
     * Name of a strategy: the element of the catalogue it references, kept even if retired (CA-EVA-02.5).
     *
     * @param \stdClass $strategy Strategy.
     * @return string
     */
    public static function strategy_name(\stdClass $strategy): string {
        global $DB;
        $item = $DB->get_record('local_syllabus_catalog_item', ['id' => $strategy->catalogitemid], 'code, name');
        return $item ? $item->code . ' · ' . $item->name : '';
    }

    /**
     * Names of the strategies of a set of components, in one query (review of S7 and S8, finding 9).
     *
     * @param \stdClass[] $items Components; only the strategies are named.
     * @return array<int, string> «code · name» keyed by component id.
     */
    public static function strategy_names(array $items): array {
        global $DB;
        $strategies = array_filter($items, fn(\stdClass $item): bool => $item->kind === item_service::STRATEGY);
        if (!$strategies) {
            return [];
        }
        $catalog = $DB->get_records_list(
            'local_syllabus_catalog_item',
            'id',
            array_unique(array_map(fn(\stdClass $item): int => (int) $item->catalogitemid, $strategies)),
            '',
            'id, code, name'
        );
        $names = [];
        foreach ($strategies as $item) {
            $entry = $catalog[(int) $item->catalogitemid] ?? null;
            $names[(int) $item->id] = $entry ? $entry->code . ' · ' . $entry->name : '';
        }
        return $names;
    }

    /**
     * Whether a text is empty.
     *
     * @param string|null $text Text.
     * @return bool
     */
    private static function blank(?string $text): bool {
        return $text === null || trim($text) === '';
    }
}
