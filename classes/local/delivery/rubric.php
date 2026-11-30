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

use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;

/**
 * Rubric of sufficiency of a delivery of academic inputs (HU-INS-08, HU-INS-09, D-027, RN-INS-44, RN-INS-45).
 *
 * Five criteria, the first two critical, each valued sufficient, partial or insufficient, without any average or total
 * (CA-INS-08.1). A delivery is approved only with the five in sufficient; a critical criterion that is not sufficient
 * names the affected topics and is the principal cause of the return. The rubric is written with the decision that it
 * supports and never alone: a rubric without the explicit approval leaves the delivery pending (RN-INS-46).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rubric {
    /** @var string Table of the ratings. */
    public const TABLE = 'local_syllabus_rubric_rating';

    /** @var string[] Criteria in the order of RN-INS-44. */
    public const CRITERIA = ['coverage', 'rigor', 'coherence', 'intention', 'grounding'];

    /** @var string[] Critical criteria: coverage and sufficiency, rigor and pertinence (D-027). */
    public const CRITICAL = ['coverage', 'rigor'];

    /** @var int Rating: sufficient. */
    public const SUFFICIENT = 2;

    /** @var int Rating: partial. */
    public const PARTIAL = 1;

    /** @var int Rating: insufficient. */
    public const INSUFFICIENT = 0;

    /** @var string Principal cause of a return whose criteria are all sufficient (CA-INS-09.6). */
    public const CAUSE_NONE = 'none';

    /** @var int Longest observation of a criterion. */
    public const MAX_NOTES = 10000;

    /**
     * Checks a rubric for an operation and returns it normalised.
     *
     * @param array $input Keyed by criterion: rating (0, 1 or 2), notes and topics (ids of topics of the delivery).
     * @param int $deliveryid Delivery decided.
     * @param string $operation decision_service::APPROVE or decision_service::SENDBACK.
     * @return array Keyed by criterion, in the order of CRITERIA: rating, notes (string or null) and topics (int[]).
     * @throws validation_exception If a criterion lacks its rating, an approval has a criterion that is not sufficient
     *                              or a critical criterion returned names no topic of the delivery.
     */
    public static function normalise(array $input, int $deliveryid, string $operation): array {
        global $DB;
        $own = array_map('intval', $DB->get_fieldset_select(
            delivery_service::TOPICS,
            'id',
            'deliveryid = :id',
            ['id' => $deliveryid]
        ));
        $rubric = [];
        $errors = [];
        foreach (self::CRITERIA as $criterion) {
            $entry = (array) ($input[$criterion] ?? []);
            $rating = $entry['rating'] ?? null;
            if (!is_numeric($rating) || !in_array((int) $rating, [self::SUFFICIENT, self::PARTIAL, self::INSUFFICIENT], true)) {
                $errors['rubric_' . $criterion] = get_string('ins:error:rubricmissing', 'local_syllabus');
                continue;
            }
            $rating = (int) $rating;
            $notes = trim((string) ($entry['notes'] ?? ''));
            if (\core_text::strlen($notes) > self::MAX_NOTES) {
                $errors['rubric_' . $criterion] = get_string('ins:error:toolong', 'local_syllabus', self::MAX_NOTES);
                continue;
            }
            $topics = [];
            if (in_array($criterion, self::CRITICAL, true) && $rating !== self::SUFFICIENT) {
                $topics = array_values(array_unique(array_map('intval', (array) ($entry['topics'] ?? []))));
                sort($topics);
                if ($operation === decision_service::SENDBACK && !$topics) {
                    // A critical criterion that is not sufficient names the affected topics (D-027, CA-INS-09.1).
                    $errors['rubric_' . $criterion] = get_string('ins:error:rubrictopics', 'local_syllabus');
                    continue;
                }
                if (array_diff($topics, $own)) {
                    // Only topics of the scope of this very delivery: anything else is a forged id.
                    $errors['rubric_' . $criterion] = get_string('ins:error:rubrictopics', 'local_syllabus');
                    continue;
                }
            }
            $rubric[$criterion] = ['rating' => $rating, 'notes' => $notes === '' ? null : $notes, 'topics' => $topics];
        }
        validation_exception::throw_if($errors);
        if ($operation === decision_service::APPROVE) {
            $short = array_filter($rubric, fn(array $entry): bool => $entry['rating'] !== self::SUFFICIENT);
            if ($short) {
                // Only the five criteria in sufficient approve a delivery (D-027, CA-INS-08.3).
                throw new validation_exception(['rubric' => get_string('ins:error:rubricapprove', 'local_syllabus')]);
            }
        }
        return $rubric;
    }

    /**
     * Principal cause of a return: the first critical criterion that is not sufficient, otherwise the first other
     * criterion that is not sufficient, otherwise none (D-027, CA-INS-09.2 and 09.3).
     *
     * @param array $rubric Normalised rubric, or ratings keyed by criterion.
     * @return string A criterion or CAUSE_NONE.
     */
    public static function principal_cause(array $rubric): string {
        $rating = fn(string $criterion): int => (int) (is_array($rubric[$criterion] ?? null)
            ? $rubric[$criterion]['rating'] : ($rubric[$criterion] ?? self::SUFFICIENT));
        foreach (self::CRITICAL as $criterion) {
            if ($rating($criterion) !== self::SUFFICIENT) {
                return $criterion;
            }
        }
        foreach (self::CRITERIA as $criterion) {
            if ($rating($criterion) !== self::SUFFICIENT) {
                return $criterion;
            }
        }
        return self::CAUSE_NONE;
    }

    /**
     * Writes the ratings of a decision, inside its transaction.
     *
     * @param int $decisionid Decision.
     * @param array $rubric Normalised rubric.
     */
    public static function save(int $decisionid, array $rubric): void {
        global $DB;
        $rows = [];
        foreach ($rubric as $criterion => $entry) {
            $rows[] = (object) [
                'decisionid' => $decisionid,
                'criterion' => $criterion,
                'rating' => (int) $entry['rating'],
                'topics' => $entry['topics'] ? json_encode(array_values($entry['topics'])) : null,
                'notes' => $entry['notes'],
            ];
        }
        $DB->insert_records(self::TABLE, $rows);
    }

    /**
     * Summary of a rubric for the history: ratings, affected topics and principal cause, never the observations.
     *
     * @param array $rubric Normalised rubric.
     * @return array
     */
    public static function summary(array $rubric): array {
        $summary = ['cause' => self::principal_cause($rubric)];
        foreach ($rubric as $criterion => $entry) {
            $summary[$criterion] = (int) $entry['rating'];
            if ($entry['topics']) {
                $summary[$criterion . '_topics'] = array_values($entry['topics']);
            }
        }
        return $summary;
    }

    /**
     * Ratings of some decisions.
     *
     * @param int[] $decisionids Decisions.
     * @return array Keyed by decision, then by criterion: rating, notes and topics (int[]).
     */
    public static function of_decisions(array $decisionids): array {
        global $DB;
        if (!$decisionids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_values($decisionids), SQL_PARAMS_NAMED);
        $rows = $DB->get_records_select(self::TABLE, "decisionid {$insql}", $params, 'id');
        $result = [];
        foreach ($rows as $row) {
            $result[(int) $row->decisionid][$row->criterion] = [
                'rating' => (int) $row->rating,
                'notes' => $row->notes,
                'topics' => $row->topics ? array_map('intval', (array) json_decode($row->topics, true)) : [],
            ];
        }
        return $result;
    }

    /**
     * The last return of a delivery that is a draft again, with its rubric, to show it to who corrects it (CA-INS-09.5).
     *
     * @param int $deliveryid Delivery.
     * @return \stdClass|null Decision with a rubric property, or null if the last decision is not a return.
     */
    public static function last_return(int $deliveryid): ?\stdClass {
        global $DB;
        $rows = $DB->get_records(
            decision_service::TABLE,
            ['targettype' => delivery_target::TYPE, 'targetid' => $deliveryid],
            'id DESC',
            'id, action, actorid, capacity, reason, timecreated',
            0,
            1
        );
        $last = $rows ? reset($rows) : null;
        if (!$last || $last->action !== decision_service::SENDBACK) {
            return null;
        }
        $last->rubric = self::of_decisions([(int) $last->id])[(int) $last->id] ?? [];
        return $last;
    }

    /**
     * Returns of the deliveries of a unit by principal cause: each critical criterion apart, the other criteria
     * together, and the returns without insufficiency (CA-INS-09.4).
     *
     * @param int $unitid Owner unit, already authorised.
     * @return array<string, int> Keys coverage, rigor, noncritical and none.
     */
    public static function indicators(int $unitid): array {
        global $DB;
        $counts = ['coverage' => 0, 'rigor' => 0, 'noncritical' => 0, 'none' => 0];
        $sql = "SELECT r.id, r.decisionid, r.criterion, r.rating
                  FROM {" . self::TABLE . "} r
                  JOIN {" . decision_service::TABLE . "} d ON d.id = r.decisionid
                 WHERE d.unitid = :unitid AND d.targettype = :type AND d.action = :action";
        $ratings = [];
        $rs = $DB->get_recordset_sql($sql, [
            'unitid' => $unitid,
            'type' => delivery_target::TYPE,
            'action' => decision_service::SENDBACK,
        ]);
        foreach ($rs as $row) {
            $ratings[(int) $row->decisionid][$row->criterion] = (int) $row->rating;
        }
        $rs->close();
        foreach ($ratings as $rubric) {
            $cause = self::principal_cause($rubric);
            $key = in_array($cause, self::CRITICAL, true) || $cause === self::CAUSE_NONE ? $cause : 'noncritical';
            $counts[$key]++;
        }
        return $counts;
    }
}
