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

use local_syllabus\local\delivery\delivery_service;

/**
 * Preparation and virtualisation of each subject of a plan, apart, and the indicators of the plan (HU-PLA-14, D-022).
 *
 * The two indicators are independent: preparation (current syllabus, approved inputs) comes from Syllabus and
 * virtualisation from the provider of states (simulated in the MVP). A provider that does not answer leaves the
 * virtualisation "not available", never "not virtualised", and never stops the preparation. A subject counts as
 * virtualised when its project reaches "delivered" (QN-PLA-12, contract 6); a common subject counts only in the plans
 * that are a context of use of the project, and appears once however many projects or curricular versions it has
 * (CA-PLA-14.2, 14.3). The Código SUI is never used to group or to count (CA-PLA-14.8).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plan_indicators {
    /**
     * Indicators of a plan.
     *
     * @param \stdClass $plan Plan, already authorised, with unitid.
     * @param \stdClass[] $entries Entries of the shown revision (participationid and subjectid).
     * @return \stdClass rows (keyed by subject: hascurrent, hasinputs, item, status, stage, counted), unique, syllabi,
     *     deliveries, virtualised and unavailable (items of the plan whose state is not available).
     */
    public static function for_entries(\stdClass $plan, array $entries): \stdClass {
        global $DB;
        $subjects = [];
        $participations = [];
        foreach ($entries as $entry) {
            $subjects[(int) $entry->subjectid] = true;
            $participations[(int) $entry->subjectid][(int) $entry->participationid] = (int) $entry->participationid;
        }
        $subjectids = array_keys($subjects);
        $result = (object) ['rows' => [], 'unique' => count($subjectids), 'syllabi' => 0, 'deliveries' => 0,
            'virtualised' => 0, 'unavailable' => 0];
        if (!$subjectids) {
            return $result;
        }
        [$insql, $params] = $DB->get_in_or_equal($subjectids, SQL_PARAMS_NAMED);
        $current = $DB->get_records_select('local_syllabus_syllabus', "subjectid {$insql}", $params, '', 'subjectid, currentrevid');
        $approved = [];
        $deliveries = $DB->get_records_select(
            delivery_service::TABLE,
            "status = :status AND subjectid {$insql}",
            ['status' => delivery_service::APPROVED] + $params,
            '',
            'id, subjectid, syllabusrevid'
        );
        foreach ($deliveries as $delivery) {
            $approved[(int) $delivery->subjectid][(int) $delivery->syllabusrevid] = true;
        }
        // The latest project (item admitted) of each subject; its contexts of use decide where it counts.
        // With the revision the project uses (HU-SEG-09: revision used, CA-SEG-09.1).
        $sql = "SELECT i.id, i.subjectid, i.admissibility, r.status AS requeststatus, s.code AS subjectcode, v.letter, v.revnum
                  FROM {local_syllabus_request_item} i
                  JOIN {local_syllabus_request} r ON r.id = i.requestid
                  JOIN {local_syllabus_subject} s ON s.id = i.subjectid
             LEFT JOIN {local_syllabus_syllabus_rev} v ON v.id = i.syllabusrevid
                 WHERE i.admissibility = :admitted AND i.subjectid {$insql}
              ORDER BY i.id";
        $items = [];
        foreach ($DB->get_records_sql($sql, ['admitted' => 'admitted'] + $params) as $item) {
            $items[(int) $item->subjectid] = $item;
        }
        $contexts = [];
        if ($items) {
            [$itemsql, $itemparams] = $DB->get_in_or_equal(array_keys(array_column($items, null, 'id')), SQL_PARAMS_NAMED);
            $rows = $DB->get_records_select(
                'local_syllabus_request_context',
                "requestitemid {$itemsql}",
                $itemparams,
                '',
                'id, requestitemid, participationid'
            );
            foreach ($rows as $context) {
                $contexts[(int) $context->requestitemid][(int) $context->participationid] = true;
            }
        }
        $statuses = tracking_service::statuses(array_map(fn($item): int => (int) $item->id, $items));
        $units = $DB->get_records_list('local_syllabus_subject', 'id', $subjectids, '', 'id, unitid');
        foreach ($subjectids as $subjectid) {
            $currentrevid = (int) ($current[$subjectid]->currentrevid ?? 0);
            $item = $items[$subjectid] ?? null;
            $status = $item ? ($statuses[(int) $item->id] ?? null) : null;
            $own = (int) $units[$subjectid]->unitid === (int) $plan->unitid;
            $incontext = false;
            if ($item) {
                $incontext = $own || array_intersect_key($contexts[(int) $item->id] ?? [], $participations[$subjectid]);
            }
            $row = (object) [
                'hascurrent' => $currentrevid > 0,
                'hasinputs' => $currentrevid > 0 && isset($approved[$subjectid][$currentrevid]),
                'item' => $item,
                'status' => $status,
                'stage' => tracking_service::stage($item, $status),
                'counted' => $status !== null && $status->state === 'delivered' && $incontext,
            ];
            $result->rows[$subjectid] = $row;
            $result->syllabi += $row->hascurrent ? 1 : 0;
            $result->deliveries += $row->hasinputs ? 1 : 0;
            $result->virtualised += $row->counted ? 1 : 0;
            $result->unavailable += $item && !$status ? 1 : 0;
        }
        return $result;
    }
}
