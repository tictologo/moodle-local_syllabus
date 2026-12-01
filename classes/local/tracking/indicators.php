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

namespace local_syllabus\local\tracking;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\rubric;
use local_syllabus\local\request\request_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;

/**
 * Operational indicators of the requests (HU-SEG-13, QN-SEG-3, V-17; D-027, D-031).
 *
 * Syllabus computes only what depends on its own data, from the history: the time of preparation (creation of the
 * request to its first sending) and the time of admissibility (each sending to the decision of CREA reception that
 * follows it), in calendar days of the institutional time zone (CA-SEG-13.1); the returns of CREA reception over its
 * decisions; and the returns of deliveries of inputs by principal cause, with the insufficiency in a critical criterion
 * of the rubric apart from the other returns (D-027, CA-SEG-13.2). The wait in the queue and the time of production are
 * of Virtualización (D-031): Syllabus never computes them and shows them as not available (CA-SEG-13.3). Indicators
 * measure the process, never the quality of a course.
 *
 * The academic lead and the supervisor read their units; whoever holds local/syllabus:viewindicators (CREA reception,
 * the curriculum manager) reads every unit (CA-SEG-13.4).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class indicators {
    /** @var string[] Actions of the history that send a request to CREA. */
    private const SENDS = ['request_send', 'request_resend'];

    /** @var string[] Actions of the history that decide the admissibility of a request. */
    private const DECISIONS = ['request_admit', 'request_return'];

    /**
     * Whether the user reads the indicators of every unit.
     *
     * @param int $userid User.
     * @return bool
     */
    public static function reads_every_unit(int $userid): bool {
        return permission_service::check_for_display($userid, action::INDICATORS_VIEW, new target(target::UNIT, 0, 0, ''))->allowed;
    }

    /**
     * Units whose indicators the user reads.
     *
     * @param int $userid User.
     * @return \stdClass[]|null Units (id, code, name) keyed by id, or null for every unit.
     */
    public static function readable_units(int $userid): ?array {
        return self::reads_every_unit($userid) ? null : self::scan($userid, false);
    }

    /**
     * Whether the user reads the indicators of some unit; it stops at the first one (entry of the home page).
     *
     * @param int $userid User.
     * @return bool
     */
    public static function reads_some_unit(int $userid): bool {
        return self::reads_every_unit($userid) || self::scan($userid, true) !== [];
    }

    /**
     * Visible units whose indicators the user reads, each checked by the permission service.
     *
     * @param int $userid User.
     * @param bool $first Stop at the first readable unit.
     * @return \stdClass[] Units keyed by id.
     */
    private static function scan(int $userid, bool $first): array {
        $readable = [];
        foreach (unit_service::visible_units($userid) as $unit) {
            $status = (int) $unit->status === unit_service::ACTIVE ? target::STATUS_ACTIVE : target::STATUS_ARCHIVED;
            $probe = new target(target::UNIT, (int) $unit->id, (int) $unit->id, (string) $unit->unittype, 0, 0, $status);
            if (permission_service::check_for_display($userid, action::INDICATORS_VIEW, $probe)->allowed) {
                $readable[(int) $unit->id] = $unit;
                if ($first) {
                    break;
                }
            }
        }
        return $readable;
    }

    /**
     * Calendar days between two instants, in the institutional time zone.
     *
     * @param int $from Earlier instant.
     * @param int $to Later instant.
     * @return int
     */
    public static function days(int $from, int $to): int {
        $zone = institutional_clock::timezone();
        $a = (new \DateTimeImmutable('@' . $from))->setTimezone($zone)->setTime(0, 0, 0);
        $b = (new \DateTimeImmutable('@' . $to))->setTimezone($zone)->setTime(0, 0, 0);
        return (int) $a->diff($b)->format('%r%a');
    }

    /**
     * Indicators of some units.
     *
     * @param int[]|null $unitids Units, already authorised; null for every unit.
     * @return \stdClass preparation and admissibility (count, average, median, min, max in days), requests (with a
     *     first sending), decisions, admitted, returned, deliveryreturns (critical, noncritical, none, total),
     *     queue and production (always null: not available).
     */
    public static function compute(?array $unitids): \stdClass {
        global $DB;
        $result = (object) [
            'requests' => 0,
            'preparation' => self::stats([]),
            'admissibility' => self::stats([]),
            'decisions' => 0,
            'admitted' => 0,
            'returned' => 0,
            'deliveryreturns' => (object) ['critical' => 0, 'noncritical' => 0, 'none' => 0, 'total' => 0],
            'queue' => null,
            'production' => null,
        ];
        if ($unitids === []) {
            return $result;
        }
        $where = '';
        $params = ['entity' => request_service::ENTITY];
        if ($unitids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($unitids, SQL_PARAMS_NAMED, 'u');
            $where = " AND h.unitid {$insql}";
            $params += $inparams;
        }
        [$actsql, $actparams] = $DB->get_in_or_equal(array_merge(self::SENDS, self::DECISIONS), SQL_PARAMS_NAMED, 'a');
        $sql = "SELECT h.id, h.entityid, h.action, h.timecreated, r.timecreated AS requestcreated
                  FROM {local_syllabus_history} h
                  JOIN {" . request_service::TABLE . "} r ON r.id = h.entityid
                 WHERE h.entitytype = :entity AND h.action {$actsql}{$where}
              ORDER BY h.entityid, h.timecreated, h.id";
        $preparation = [];
        $admissibility = [];
        $lastsend = [];
        $rs = $DB->get_recordset_sql($sql, $params + $actparams);
        foreach ($rs as $row) {
            $requestid = (int) $row->entityid;
            if (in_array($row->action, self::SENDS, true)) {
                if (!isset($preparation[$requestid])) {
                    // Preparation: creation of the request to its first sending (CA-SEG-13.1).
                    $preparation[$requestid] = self::days((int) $row->requestcreated, (int) $row->timecreated);
                }
                $lastsend[$requestid] = (int) $row->timecreated;
                continue;
            }
            if (!isset($lastsend[$requestid])) {
                continue;
            }
            // Admissibility: the sending to the decision of CREA reception that follows it.
            $admissibility[] = self::days($lastsend[$requestid], (int) $row->timecreated);
            unset($lastsend[$requestid]);
            $result->decisions++;
            $result->{$row->action === 'request_admit' ? 'admitted' : 'returned'}++;
        }
        $rs->close();
        $result->requests = count($preparation);
        $result->preparation = self::stats(array_values($preparation));
        $result->admissibility = self::stats($admissibility);
        $result->deliveryreturns = self::delivery_returns($unitids);
        return $result;
    }

    /**
     * Returns of deliveries of inputs by principal cause (D-027, CA-SEG-13.2, CA-INS-09.4).
     *
     * @param int[]|null $unitids Units; null for every unit.
     * @return \stdClass critical, noncritical, none and total.
     */
    private static function delivery_returns(?array $unitids): \stdClass {
        global $DB;
        $where = '';
        $params = ['type' => delivery_target::TYPE, 'action' => decision_service::SENDBACK];
        if ($unitids !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($unitids, SQL_PARAMS_NAMED, 'u');
            $where = " AND d.unitid {$insql}";
            $params += $inparams;
        }
        $sql = "SELECT r.id, r.decisionid, r.criterion, r.rating
                  FROM {" . rubric::TABLE . "} r
                  JOIN {" . decision_service::TABLE . "} d ON d.id = r.decisionid
                 WHERE d.targettype = :type AND d.action = :action{$where}";
        $ratings = [];
        $rs = $DB->get_recordset_sql($sql, $params);
        foreach ($rs as $row) {
            $ratings[(int) $row->decisionid][$row->criterion] = (int) $row->rating;
        }
        $rs->close();
        $counts = (object) ['critical' => 0, 'noncritical' => 0, 'none' => 0, 'total' => count($ratings)];
        foreach ($ratings as $ratingsofdecision) {
            $cause = rubric::principal_cause($ratingsofdecision);
            if (in_array($cause, rubric::CRITICAL, true)) {
                $counts->critical++;
            } else if ($cause === rubric::CAUSE_NONE) {
                $counts->none++;
            } else {
                $counts->noncritical++;
            }
        }
        return $counts;
    }

    /**
     * Summary of a list of durations in days.
     *
     * @param int[] $days Durations.
     * @return \stdClass count, average (one decimal), median, min and max; null values without data.
     */
    private static function stats(array $days): \stdClass {
        if (!$days) {
            return (object) ['count' => 0, 'average' => null, 'median' => null, 'min' => null, 'max' => null];
        }
        sort($days);
        $count = count($days);
        $middle = intdiv($count, 2);
        $median = $count % 2 ? $days[$middle] : ($days[$middle - 1] + $days[$middle]) / 2;
        return (object) [
            'count' => $count,
            'average' => round(array_sum($days) / $count, 1),
            'median' => $median,
            'min' => $days[0],
            'max' => $days[$count - 1],
        ];
    }
}
