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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\unit\unit_service;

/**
 * Summary of the curricular alignment of a revision and the derived coverage strategy → RAP (HU-CAR-15, HU-EVA-05).
 *
 * Every figure is computed on the relations stored in the revision, read only: nothing is created or changed
 * (CA-EVA-05.3), so a change of a relation shows in the next reading. The RAP of a programme apply only to a
 * programme; a department or a continuing programme gets «no aplica» (D-042, D-047, CA-EVA-05.7).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class alignment {
    /**
     * Summary of a revision, for a user who may read it.
     *
     * @param int $userid User who reads.
     * @param int $revid Revision.
     * @return array See compute().
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not read it (CA-EVA-05.6).
     */
    public static function for_user(int $userid, int $revid): array {
        permission_service::require_access_by_id($userid, action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $revid);
        return self::compute($revid);
    }

    /**
     * Strategies of a revision with their objectives and topics, for the approver to judge their pertinence
     * (CA-EVA-04.4); the caller has checked the reading.
     *
     * @param int $revid Revision.
     * @return array List of [strategy label, objective labels, topic labels].
     */
    public static function strategies(int $revid): array {
        global $DB;
        $items = $DB->get_records(item_service::TABLE, ['revid' => $revid], 'kind, sortorder, id');
        $relations = $DB->get_records_select(
            item_service::RELATIONS,
            'revid = :revid AND kind IN (:objective, :topic)',
            ['revid' => $revid, 'objective' => item_service::REL_STRATEGY_OBJECTIVE, 'topic' => item_service::REL_STRATEGY_TOPIC],
            'id'
        );
        $linked = [];
        foreach ($relations as $rel) {
            $target = $items[(int) $rel->toitemid] ?? null;
            if ($target) {
                $linked[(int) $rel->fromitemid][$rel->kind][] = shorten_text((string) $target->title, 80);
            }
        }
        $names = validator::strategy_names($items);
        $out = [];
        foreach ($items as $item) {
            if ($item->kind === item_service::STRATEGY) {
                $out[] = [
                    $names[(int) $item->id],
                    $linked[(int) $item->id][item_service::REL_STRATEGY_OBJECTIVE] ?? [],
                    $linked[(int) $item->id][item_service::REL_STRATEGY_TOPIC] ?? [],
                ];
            }
        }
        return $out;
    }

    /**
     * Summary of a revision; the caller has checked the reading.
     *
     * @param int $revid Revision.
     * @return array Keys: applies (RAP of a programme apply), pairs (relation => list of [from, to] labels),
     *               notopic and norap (labels of objectives without topic or without RAP), coverage (RAP code =>
     *               strategy labels) and uncovered (codes of selected RAP with no derived strategy).
     */
    public static function compute(int $revid): array {
        global $DB;
        $revision = syllabus_service::get_revision($revid);
        $applies = $revision->unittype === unit_service::TYPE_PROGRAM;

        $items = $DB->get_records(item_service::TABLE, ['revid' => $revid], 'kind, sortorder, id');
        $relations = $DB->get_records(item_service::RELATIONS, ['revid' => $revid], 'id');
        $outcomes = [];
        foreach (item_service::selected_outcomes($revid) as $outcome) {
            $outcomes[(int) $outcome->id] = $outcome;
        }
        $names = validator::strategy_names($items);
        $label = function (int $itemid) use ($items, $names): string {
            $item = $items[$itemid] ?? null;
            if (!$item) {
                return '';
            }
            if ($item->kind === item_service::STRATEGY) {
                return $names[$itemid];
            }
            return shorten_text((string) $item->title, 80);
        };

        $pairs = ['objective_topic' => [], 'objective_rap' => [], 'competence_rap' => [], 'strategy_objective' => []];
        $objectiverap = [];
        $withtopic = [];
        $strategies = [];
        foreach ($relations as $rel) {
            $from = $items[(int) $rel->fromitemid] ?? null;
            if (!$from) {
                continue;
            }
            if ($rel->kind === item_service::REL_TOPIC_OBJECTIVE) {
                $pairs['objective_topic'][] = [$label((int) $rel->toitemid), $label((int) $from->id)];
                $withtopic[(int) $rel->toitemid] = true;
            } else if ($rel->kind === item_service::REL_STRATEGY_OBJECTIVE) {
                $pairs['strategy_objective'][] = [$label((int) $from->id), $label((int) $rel->toitemid)];
                $strategies[(int) $rel->toitemid][] = $label((int) $from->id);
            } else if ($rel->kind === item_service::REL_ITEM_OUTCOME && $applies) {
                $outcome = $outcomes[(int) $rel->outcomerevid] ?? null;
                if (!$outcome || $outcome->kind !== rap_service::KIND) {
                    continue;
                }
                if ($from->kind === item_service::OBJECTIVE) {
                    $pairs['objective_rap'][] = [$label((int) $from->id), $outcome->code];
                    $objectiverap[(int) $from->id][] = $outcome->code;
                } else if ($from->kind === item_service::COMPETENCE) {
                    $pairs['competence_rap'][] = [$label((int) $from->id), $outcome->code];
                }
            }
        }

        $notopic = [];
        $norap = [];
        foreach ($items as $item) {
            if ($item->kind !== item_service::OBJECTIVE) {
                continue;
            }
            if (empty($withtopic[(int) $item->id])) {
                $notopic[] = $label((int) $item->id);
            }
            if ($applies && empty($objectiverap[(int) $item->id])) {
                $norap[] = $label((int) $item->id);
            }
        }

        // Derived coverage: strategy → objective → RAP, never stored (RN-EVA-04, D-040).
        $coverage = [];
        $uncovered = [];
        if ($applies) {
            foreach ($outcomes as $outcome) {
                if ($outcome->kind === rap_service::KIND) {
                    $coverage[$outcome->code] = [];
                }
            }
            foreach ($objectiverap as $objectiveid => $codes) {
                foreach ($codes as $code) {
                    foreach ($strategies[$objectiveid] ?? [] as $strategy) {
                        $coverage[$code][$strategy] = $strategy;
                    }
                }
            }
            foreach ($coverage as $code => $names) {
                $coverage[$code] = array_values($names);
                if (!$names) {
                    $uncovered[] = (string) $code;
                }
            }
        }
        return [
            'applies' => $applies,
            'pairs' => $pairs,
            'notopic' => $notopic,
            'norap' => $norap,
            'coverage' => $coverage,
            'uncovered' => $uncovered,
        ];
    }
}
