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
        self::notify_deliveries((int) $event->objectid);
    }

    /**
     * Tells the academic lead and the inputs collaborators of the subject which deliveries stay on an earlier revision
     * when a new one rules, and that the correspondence or the assistant of migration awaits them (CA-INS-12.2). The
     * deliveries themselves do not change (D-013).
     *
     * @param int $revid Revision that has just become current.
     * @return int Messages handed to the Messaging API.
     */
    public static function notify_deliveries(int $revid): int {
        global $DB;
        $sql = "SELECT d.id, d.subjectid, d.scope, r.letter, r.revnum, s.code, s.name AS subjectname, s.unitid,
                       n.letter AS newletter, n.revnum AS newrevnum
                  FROM {local_syllabus_syllabus_rev} n
                  JOIN {local_syllabus_syllabus_rev} r ON r.syllabusid = n.syllabusid AND r.id <> n.id
                  JOIN {local_syllabus_delivery} d ON d.syllabusrevid = r.id
                  JOIN {local_syllabus_subject} s ON s.id = d.subjectid
                 WHERE n.id = :revid AND d.status IN ('draft', 'pending', 'approved')
              ORDER BY d.id";
        $sent = 0;
        $recipients = null;
        foreach ($DB->get_records_sql($sql, ['revid' => $revid], 0, 200) as $delivery) {
            $a = (object) [
                'record' => \local_syllabus\local\workflow\delivery_target::label_of($delivery),
                'from' => $delivery->code . $delivery->letter . ' r' . (int) $delivery->revnum,
                'to' => $delivery->code . $delivery->newletter . ' r' . (int) $delivery->newrevnum,
            ];
            $key = $delivery->letter === $delivery->newletter ? 'notify:deliveryrelink' : 'notify:deliverymigrate';
            $url = new \core\url('/local/syllabus/delivery.php', ['id' => $delivery->id]);
            // Every delivery of a syllabus is of the same subject and unit: the recipients are found once.
            $recipients ??= array_unique(array_merge(
                assignment_service::current_authorities((int) $delivery->unitid),
                assignment_service::current_users((int) $delivery->unitid, policy::ROLE_INPUTCOLLAB, (int) $delivery->subjectid)
            ));
            foreach ($recipients as $userid) {
                $subject = $key . ':subject';
                if (dispatcher::send(dispatcher::PROVIDER_NEWREVISION, (int) $userid, $subject, $key . ':body', $a, $url)) {
                    $sent++;
                }
            }
        }
        return $sent;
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
