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

namespace local_syllabus\local\notification;

use local_syllabus\local\access\policy;
use local_syllabus\local\time\institutional_clock;

/**
 * Notification N9 to the person assigned: assignment created, changed or revoked, start and end coming soon
 * (HU-EQU-11, RN-EQU-25, Q-36).
 *
 * A notification never replaces the revocation: access ends with the dates whatever was read (CA-EQU-11.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class assignment_notifier {
    /** @var string[] Kinds of message: one subject and one body string each. */
    public const KINDS = ['created', 'updated', 'revoked', 'startsoon', 'endsoon'];

    /**
     * Observer of assignment_created, assignment_updated and assignment_revoked.
     *
     * @param \local_syllabus\event\assignment_base $event Event.
     */
    public static function observe(\local_syllabus\event\assignment_base $event): void {
        $kind = substr($event->eventname, strrpos($event->eventname, '_') + 1);
        self::notify((int) $event->objectid, $kind);
    }

    /**
     * Sends N9 for an assignment.
     *
     * @param int $assignmentid Assignment.
     * @param string $kind One of KINDS.
     * @param int $days Days left, for the reminders.
     * @return bool Whether it was sent.
     */
    public static function notify(int $assignmentid, string $kind, int $days = 0): bool {
        global $DB;
        if (!in_array($kind, self::KINDS, true)) {
            throw new \coding_exception('Unknown kind of assignment notification: ' . $kind);
        }
        $sql = "SELECT a.id, a.userid, a.role, a.unitid, a.timestart, a.timeend, a.revokereason,
                       u.code AS unitcode, u.name AS unitname, s.code AS subjectcode, s.name AS subjectname
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
             LEFT JOIN {local_syllabus_subject} s ON s.id = a.subjectid
                 WHERE a.id = :id";
        $row = $DB->get_record_sql($sql, ['id' => $assignmentid]);
        if (!$row) {
            return false;
        }
        $user = \core_user::get_user((int) $row->userid);
        $lang = $user && $user->lang ? $user->lang : null;
        $strings = get_string_manager();
        $scope = $row->subjectcode !== null
            ? $row->subjectcode . ' ' . $row->subjectname . ' (' . $row->unitcode . ')'
            : $row->unitcode . ' ' . $row->unitname;
        $a = (object) [
            'role' => $strings->get_string('role:' . $row->role, 'local_syllabus', null, $lang),
            'scope' => $scope,
            'start' => institutional_clock::format((int) $row->timestart, 'Y-m-d'),
            'end' => (int) $row->timeend === 0
                ? $strings->get_string('assignment:open', 'local_syllabus', null, $lang)
                : institutional_clock::format((int) $row->timeend, 'Y-m-d'),
            'days' => $days,
            'reason' => (string) $row->revokereason,
            'timezone' => institutional_clock::label(),
        ];
        return dispatcher::send(
            dispatcher::PROVIDER_ASSIGNMENT,
            (int) $row->userid,
            'notification:' . $kind . ':subject',
            'notification:' . $kind . ':body',
            $a,
            new \core\url('/local/syllabus/mywork.php')
        );
    }
}
