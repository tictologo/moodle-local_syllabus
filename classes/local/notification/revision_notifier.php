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

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\plan\participation_service;

/**
 * N5: a new current revision of a syllabus, to the academic leads of the receiving plans that adopted an earlier one
 * (HU-PLA-12, D-012). The plan keeps its adopted revision until its lead adopts the new one.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class revision_notifier {
    /**
     * Observer of syllabus_revision_approved.
     *
     * @param \local_syllabus\event\syllabus_revision_approved $event Event.
     */
    public static function observe(\local_syllabus\event\syllabus_revision_approved $event): void {
        self::notify(
            (int) $event->other['subjectid'],
            (string) $event->other['code'],
            (string) $event->other['letter'],
            (int) $event->other['revnum']
        );
    }

    /**
     * Sends N5 once per lead and plan.
     *
     * @param int $subjectid Subject.
     * @param string $code Code of the subject.
     * @param string $letter Curricular version of the new revision.
     * @param int $revnum Revision number.
     * @return int Messages sent.
     */
    public static function notify(int $subjectid, string $code, string $letter, int $revnum): int {
        global $DB;
        $sent = 0;
        $done = [];
        foreach (participation_service::behind($subjectid) as $participation) {
            $plan = $DB->get_record('local_syllabus_plan', ['id' => $participation->planid], 'id, code, name');
            $a = (object) ['record' => $code . $letter . ' r' . $revnum, 'plan' => $plan->code . ' · ' . $plan->name];
            $url = new \core\url('/local/syllabus/plan.php', ['id' => $plan->id]);
            foreach (assignment_service::current_authorities((int) $participation->unitid) as $userid) {
                $key = $plan->id . '-' . $userid;
                if (isset($done[$key])) {
                    continue;
                }
                $done[$key] = true;
                if (
                    dispatcher::send(
                        dispatcher::PROVIDER_NEWREVISION,
                        (int) $userid,
                        'notify:newrevision:subject',
                        'notify:newrevision:body',
                        $a,
                        $url
                    )
                ) {
                    $sent++;
                }
            }
        }
        return $sent;
    }
}
