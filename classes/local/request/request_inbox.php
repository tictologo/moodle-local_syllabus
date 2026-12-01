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

namespace local_syllabus\local\request;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\unit\unit_service;

/**
 * Lists of requests across subjects: those of a unit (AG-48) and the inbox of CREA reception and of the other
 * institutional readers (AG-45, D-095 b).
 *
 * The permission is evaluated per unit with action::REQUEST_VIEW, whose roles are of the whole unit; the institutional
 * readers (CREA reception, the curriculum manager, the technical administrator with the exception) read every unit.
 * Without order of priority or turn (HU-GEN-09): sent requests are listed by the instant they were sent.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_inbox {
    /** @var int Most requests of one list. */
    public const MAX_ROWS = 200;

    /** @var string[] States a list may be filtered by. */
    public const STATES = [
        request_service::SENT,
        request_service::ADMITTED,
        request_service::RETURNED,
        request_service::DRAFT,
        request_service::CANCELLED,
    ];

    /**
     * Whether the user reads the requests of every unit (institutional grant, not an assignment).
     *
     * @param int $userid User.
     * @return bool
     */
    public static function reads_every_unit(int $userid): bool {
        $probe = new target(target::REQUEST, 0, 0, '', 0, 0, request_service::SENT);
        return permission_service::check_for_display($userid, action::REQUEST_VIEW, $probe)->allowed;
    }

    /**
     * Units whose requests the user reads, among some candidates or among the units of the user.
     *
     * @param int $userid User.
     * @param int $unitid Only this unit, if given.
     * @return int[]|null Unit ids, or null for every unit.
     */
    public static function readable_units(int $userid, int $unitid = 0): ?array {
        global $DB;
        if (self::reads_every_unit($userid)) {
            return $unitid ? [$unitid] : null;
        }
        $units = $unitid
            ? $DB->get_records('local_syllabus_unit', ['id' => $unitid], '', 'id, unittype')
            : unit_service::visible_units($userid);
        $readable = [];
        foreach ($units as $unit) {
            $probe = new target(target::REQUEST, 0, (int) $unit->id, (string) $unit->unittype, 0, 0, request_service::SENT);
            if (permission_service::check_for_display($userid, action::REQUEST_VIEW, $probe)->allowed) {
                $readable[] = (int) $unit->id;
            }
        }
        return $readable;
    }

    /**
     * Requests the user may read, newest activity first except the sent ones, listed oldest first.
     *
     * @param int $userid User.
     * @param int $unitid Only this unit, 0 for every readable unit.
     * @param string $status Only this state, '' for every state.
     * @return \stdClass[] Rows with id, unitid, unitcode, unitname, status, interventiontype, grouped, timesent,
     *                     timereceived, timemodified, exceptionby and items (code, subjectid, subjectcode, subjectname).
     */
    public static function list(int $userid, int $unitid = 0, string $status = ''): array {
        global $DB;
        $units = self::readable_units($userid, $unitid);
        if ($units === []) {
            return [];
        }
        $where = [];
        $params = [];
        if ($units !== null) {
            [$insql, $inparams] = $DB->get_in_or_equal($units, SQL_PARAMS_NAMED, 'u');
            $where[] = "r.unitid {$insql}";
            $params += $inparams;
        }
        if (in_array($status, self::STATES, true)) {
            $where[] = 'r.status = :status';
            $params['status'] = $status;
        }
        $order = $status === request_service::SENT ? 'r.timesent ASC, r.id ASC' : 'r.timemodified DESC, r.id DESC';
        $sql = "SELECT r.id, r.unitid, u.code AS unitcode, u.name AS unitname, r.status, r.interventiontype, r.grouped,
                       r.timesent, r.timereceived, r.timemodified, r.exceptionby
                  FROM {" . request_service::TABLE . "} r
                  JOIN {local_syllabus_unit} u ON u.id = r.unitid"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . "
              ORDER BY {$order}";
        $rows = $DB->get_records_sql($sql, $params, 0, self::MAX_ROWS);
        foreach ($rows as $row) {
            $row->items = [];
        }
        if ($rows) {
            [$insql, $inparams] = $DB->get_in_or_equal(array_keys($rows), SQL_PARAMS_NAMED);
            $items = $DB->get_records_sql(
                "SELECT i.id, i.requestid, i.code, i.subjectid, s.code AS subjectcode, s.name AS subjectname
                   FROM {" . request_service::ITEMS . "} i
                   JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                  WHERE i.requestid {$insql}
               ORDER BY i.id",
                $inparams
            );
            foreach ($items as $item) {
                $rows[$item->requestid]->items[] = $item;
            }
        }
        return array_values($rows);
    }
}
