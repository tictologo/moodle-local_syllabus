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
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\workflow_target;

/**
 * Notifications of the approval events N1 to N4 (HU-APR-12, HU-GEN-06, RN-APR-18).
 *
 * Recipients are resolved at the instant of sending: N1 (submitted) and N3 (withdrawn) go to the academic authority of
 * the owner unit, the current substitute instead of the principal (D-015); N2 (result) goes to the author with the
 * observations when returned; N4 goes to the deanery and the academic lead of the unit (D-025, Q-35). The user who
 * acted is never notified of their own decision, and the dispatcher drops inactive accounts.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class approval_notifier {
    /**
     * Sends the notifications of a decision.
     *
     * @param workflow_target $adapter Adapter of the record.
     * @param \stdClass $record Record as it was before the decision.
     * @param \stdClass $decision Decision row.
     * @return int Messages handed to the Messaging API.
     */
    public static function notify(workflow_target $adapter, \stdClass $record, \stdClass $decision): int {
        $actorid = (int) $decision->actorid;
        $unitid = (int) $decision->unitid;
        $author = decision_service::author($adapter, (int) $record->id);
        $a = (object) [
            'record' => $adapter->label($record),
            'actor' => fullname(\core_user::get_user($actorid)),
            'reason' => (string) $decision->reason,
        ];
        $url = $adapter->url($record);
        $sends = [];
        switch ($decision->action) {
            case decision_service::SUBMIT:
                foreach (assignment_service::current_authorities($unitid) as $userid) {
                    $sends[] = [dispatcher::PROVIDER_SUBMITTED, $userid, 'notify:submitted'];
                }
                break;
            case decision_service::WITHDRAW:
                foreach (assignment_service::current_authorities($unitid) as $userid) {
                    $sends[] = [dispatcher::PROVIDER_WITHDRAWN, $userid, 'notify:withdrawn'];
                }
                // Withdrawn by the academic lead: the author learns why (CA-APR-12.3).
                $sends[] = [dispatcher::PROVIDER_WITHDRAWN, $author, 'notify:withdrawn'];
                break;
            case decision_service::SENDBACK:
                $sends[] = [dispatcher::PROVIDER_RESULT, $author, 'notify:returned'];
                break;
            case decision_service::APPROVE:
                $sends[] = [dispatcher::PROVIDER_RESULT, $author, 'notify:approved'];
                break;
            case decision_service::APPROVEWARN:
                $sends[] = [dispatcher::PROVIDER_RESULT, $author, 'notify:approved'];
                $recipients = array_merge(
                    assignment_service::current_users($unitid, policy::ROLE_DEANERY),
                    assignment_service::current_authorities($unitid)
                );
                foreach ($recipients as $userid) {
                    $sends[] = [dispatcher::PROVIDER_WARNINGS, $userid, 'notify:approvalwarnings'];
                }
                break;
        }
        $sent = 0;
        $done = [];
        foreach ($sends as [$provider, $userid, $key]) {
            $userid = (int) $userid;
            if ($userid <= 0 || $userid === $actorid || isset($done[$provider . '-' . $userid])) {
                continue;
            }
            $done[$provider . '-' . $userid] = true;
            if (dispatcher::send($provider, $userid, $key . ':subject', $key . ':body', $a, $url)) {
                $sent++;
            }
        }
        return $sent;
    }
}
