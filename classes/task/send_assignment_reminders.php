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

namespace local_syllabus\task;

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\notification\assignment_notifier;
use local_syllabus\local\time\institutional_clock;

/**
 * Daily reminders of the first and last day of each assignment (HU-EQU-11, D-036).
 *
 * The offsets come from the setting local_syllabus/reminderdays (by default 7 and 1). Each reminder is written
 * to local_syllabus_reminder before it is sent, under its unique key, so running the task twice on the same day
 * sends nothing new (CA-EQU-11.1). Extending an assignment deletes its end reminders, so they are calculated
 * again with the new date. The reminder never replaces the revocation (CA-EQU-11.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_assignment_reminders extends \core\task\scheduled_task {
    /** @var int Most reminders of each kind and offset sent in one run (bounded work; the rest wait for the next run). */
    private const MAX_PER_OFFSET = 1000;

    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:sendassignmentreminders', 'local_syllabus');
    }

    /**
     * Sends the reminders due today.
     */
    public function execute() {
        $sent = 0;
        foreach (self::offsets() as $days) {
            $sent += self::send_for($days, assignment_service::REMINDER_END, 'timeend', 'endsoon');
            $sent += self::send_for($days, assignment_service::REMINDER_START, 'timestart', 'startsoon');
        }
        mtrace('Syllabus assignment reminders sent: ' . $sent);
    }

    /**
     * Offsets in days from the setting, valid and without repetitions.
     *
     * @return int[]
     */
    public static function offsets(): array {
        $days = [];
        foreach (explode(',', (string) get_config('local_syllabus', 'reminderdays')) as $value) {
            $value = trim($value);
            if ($value !== '' && ctype_digit($value) && (int) $value > 0 && (int) $value <= 365) {
                $days[(int) $value] = (int) $value;
            }
        }
        return array_values($days);
    }

    /**
     * Sends the reminders of one kind for the assignments whose date falls the given days after today.
     *
     * @param int $days Offset.
     * @param string $kind Reminder kind (assignmentend or assignmentstart).
     * @param string $field Date field: timeend or timestart.
     * @param string $message Kind of notification.
     * @return int Reminders sent.
     */
    private static function send_for(int $days, string $kind, string $field, string $message): int {
        global $DB;
        $now = institutional_clock::now();
        $day = (new \DateTimeImmutable('@' . $now))->setTimezone(institutional_clock::timezone())
            ->setTime(0, 0, 0)->modify('+' . $days . ' days');
        $from = $day->getTimestamp();
        $to = $day->modify('+1 day')->getTimestamp() - 1;

        $sql = "SELECT a.id, a.userid
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
             LEFT JOIN {local_syllabus_reminder} r
                       ON r.kind = :kind AND r.itemid = a.id AND r.userid = a.userid AND r.offsetdays = :days
                 WHERE a.timerevoked = 0 AND u.status = 1 AND a.{$field} >= :from AND a.{$field} <= :to AND r.id IS NULL";
        $params = ['kind' => $kind, 'days' => $days, 'from' => $from, 'to' => $to];
        $sent = 0;
        foreach ($DB->get_records_sql($sql, $params, 0, self::MAX_PER_OFFSET) as $assignment) {
            $DB->insert_record('local_syllabus_reminder', (object) [
                'kind' => $kind,
                'itemid' => $assignment->id,
                'userid' => $assignment->userid,
                'offsetdays' => $days,
                'timesent' => $now,
            ]);
            if (assignment_notifier::notify((int) $assignment->id, $message, $days)) {
                $sent++;
            }
        }
        return $sent;
    }
}
