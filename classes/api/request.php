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

namespace local_syllabus\api;

use local_syllabus\api\dto\request_detail;
use local_syllabus\api\dto\request_summary;
use local_syllabus\local\access\action;
use local_syllabus\local\request\package_builder;
use local_syllabus\local\request\request_service;

/**
 * Public API of requests for the Virtualization plugin (servicios-y-eventos.md section 2, HU-SOL-10, HU-GEN-08).
 *
 * Returns immutable data objects, never database records. Syllabus keeps no project nor association item-project: the
 * integration key is requestitemid (D-048) and only admitted items are served for projects (CA-SOL-10.6).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request {
    /** @var int Most items of one call to get_admitted or get_admissions; the consumer pages with its cursor. */
    public const MAX_ADMITTED = 500;

    /**
     * Admitted items received since a time, ordered by complete reception (D-031, D-054).
     *
     * Idempotent: the reconciliation of Virtualización calls it again with the same result.
     *
     * @param int $since Lower bound of timereceived, inclusive; 0 for all.
     * @param int $userid Service user with local/syllabus:readadmitted (D-052).
     * @param int $afterid Cursor within the same time: with since equal to the last timereceived served, only items with
     *                     a greater id; 0 serves every item of that time, so many items received at once never block it.
     * @return request_summary[]
     * @throws \local_syllabus\local\access\access_denied_exception If the user lacks the capability.
     */
    public static function get_admitted(int $since, int $userid, int $afterid = 0): array {
        global $DB;
        access::require_readadmitted($userid);
        $sql = "SELECT i.id, i.requestid, i.code, r.unitid, s.code AS subjectcode, r.interventiontype, r.timereceived,
                       i.admissionseq,
                       (SELECT MAX(p.version) FROM {" . package_builder::TABLE . "} p WHERE p.requestitemid = i.id) AS version
                  FROM {" . request_service::ITEMS . "} i
                  JOIN {" . request_service::TABLE . "} r ON r.id = i.requestid
                  JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                 WHERE r.status = :status AND i.admissibility = :admitted
                       AND (r.timereceived > :since OR (r.timereceived = :since2 AND i.id > :afterid))
              ORDER BY r.timereceived, i.id";
        $rows = $DB->get_records_sql($sql, ['status' => request_service::ADMITTED, 'admitted' => 'admitted',
            'since' => $since, 'since2' => $since, 'afterid' => $afterid], 0, self::MAX_ADMITTED);
        return array_values(array_map(fn(\stdClass $row): request_summary => self::summary($row), $rows));
    }

    /**
     * Admitted items after a technical cursor of admission, in the order they were admitted (contract 1.3.0, D-091 b).
     *
     * The incremental reconciliation of Virtualización: every admission takes a number that only grows, under the common
     * lock and in the transaction of the admission, so an item admitted late never lands behind a cursor already kept,
     * even when its submission is older (Codex S11-S12 H1). The queue keeps its order by timereceived (D-031): the cursor
     * orders nothing but the synchronisation. An item closed after its admission leaves the list (D-090 c).
     *
     * @param int $after Last admissioncursor served; 0 for all.
     * @param int $userid Service user with local/syllabus:readadmitted (D-052).
     * @return request_summary[] Up to MAX_ADMITTED items, by admissioncursor.
     * @throws \local_syllabus\local\access\access_denied_exception If the user lacks the capability.
     */
    public static function get_admissions(int $after, int $userid): array {
        global $DB;
        access::require_readadmitted($userid);
        $sql = "SELECT i.id, i.requestid, i.code, r.unitid, s.code AS subjectcode, r.interventiontype, r.timereceived,
                       i.admissionseq, (SELECT MAX(p.version) FROM {" . package_builder::TABLE . "} p
                                         WHERE p.requestitemid = i.id) AS version
                  FROM {" . request_service::ITEMS . "} i
                  JOIN {" . request_service::TABLE . "} r ON r.id = i.requestid
                  JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                 WHERE r.status = :status AND i.admissibility = :admitted AND i.admissionseq > :after
              ORDER BY i.admissionseq";
        $rows = $DB->get_records_sql($sql, ['status' => request_service::ADMITTED, 'admitted' => 'admitted',
            'after' => $after], 0, self::MAX_ADMITTED);
        return array_values(array_map(fn(\stdClass $row): request_summary => self::summary($row), $rows));
    }

    /**
     * A request item with its request, contexts and admissibility (HU-SOL-10).
     *
     * @param int $requestitemid Item.
     * @param int $userid User on whose behalf the consumer reads.
     * @return request_detail
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not read it (CA-SOL-11.7).
     */
    public static function get(int $requestitemid, int $userid): request_detail {
        global $DB;
        // The item and its request as read after the authorisation, a coherent view (Codex S11-S12 H4).
        $item = access::require_item($userid, $requestitemid, action::REQUEST_VIEW);
        $request = $item->request;
        $versions = package_builder::versions((int) $item->id);
        $latest = reset($versions);
        $summary = self::summary((object) [
            'id' => $item->id,
            'requestid' => $request->id,
            'code' => $item->code,
            'unitid' => $request->unitid,
            'subjectcode' => $DB->get_field('local_syllabus_subject', 'code', ['id' => $item->subjectid]),
            'interventiontype' => $request->interventiontype,
            'timereceived' => $request->timereceived,
            'admissionseq' => $item->admissionseq,
            'version' => $latest ? $latest->version : 0,
        ]);
        $contexts = [];
        foreach (request_service::contexts((int) $item->id) as $context) {
            $contexts[] = [
                'participationid' => (int) $context->participationid,
                'planid' => (int) $context->planid,
                'plancode' => (string) $context->plancode,
                'programcode' => (string) $context->programcode,
                'modality' => (string) $context->modalitycode,
                'modalitywarning' => (bool) $context->modalitywarning,
            ];
        }
        return new request_detail(
            $summary,
            (string) $request->status,
            (string) $item->admissibility,
            $item->admissreason === null ? null : (string) $item->admissreason,
            (int) $request->timecreated,
            (int) $request->timesent,
            (int) $request->desireddate,
            (int) $item->syllabusrevid,
            (int) $item->deliveryid,
            $contexts
        );
    }

    /**
     * Summary of a row.
     *
     * @param \stdClass $row id, requestid, code, unitid, subjectcode, interventiontype, timereceived, admissionseq and
     *     version.
     * @return request_summary
     */
    private static function summary(\stdClass $row): request_summary {
        return new request_summary(
            (int) $row->id,
            (int) $row->requestid,
            (string) $row->code,
            (int) $row->unitid,
            (string) $row->subjectcode,
            (string) $row->interventiontype,
            (int) $row->timereceived,
            (int) $row->version,
            (int) $row->admissionseq
        );
    }
}
