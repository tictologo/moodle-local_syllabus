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

namespace local_syllabus\local\syllabus;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Alert that the current revision of a syllabus needs an update (RN-CAR-41, QN-CAR-4, CA-CAR-13.4; S18).
 *
 * The academic lead of the owner unit (or the current substitute) records it with a reason. The alert changes
 * nothing: the revision stays current, receiving plans and projects keep the revision they reference, and nothing
 * blocks a request (RN-CAR-42, D-013, D-014). It is shown with its reason, author and date while the revision is
 * current; once another revision becomes current, it stays as part of the record of the old one. An alert is never
 * edited nor deleted, like the rest of the history (D-038).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class update_alert {
    /** @var string Table. */
    public const TABLE = 'local_syllabus_update_alert';

    /** @var int Longest reason. */
    public const MAX_REASON = 2000;

    /**
     * Whether an alert may be recorded on the syllabus of a subject: the subject and its unit are active. An archived
     * unit or subject only reads (CA-PRO-05.3): its current revision keeps its state for reading. The same condition
     * governs the button, the entry to the form and the operation (Codex S16-S19, H8).
     *
     * @param int $subjectid Subject.
     * @return bool
     */
    public static function writable(int $subjectid): bool {
        global $DB;
        return $DB->record_exists_sql(
            "SELECT 1
               FROM {local_syllabus_subject} s
               JOIN {local_syllabus_unit} u ON u.id = s.unitid
              WHERE s.id = :subjectid AND s.status = :subjectactive AND u.status = :unitactive",
            ['subjectid' => $subjectid, 'subjectactive' => \local_syllabus\local\subject\subject_service::ACTIVE,
                'unitactive' => \local_syllabus\local\unit\unit_service::ACTIVE]
        );
    }

    /**
     * Records the alert on the current revision of a syllabus.
     *
     * @param int $userid Academic lead of the owner unit or current substitute.
     * @param int $revisionid Current revision.
     * @param string $reason Reason, required.
     * @return int Id of the alert.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not, or the revision is not current.
     * @throws validation_exception If the reason is empty or too long, or the unit or the subject are archived.
     */
    public static function add(int $userid, int $revisionid, string $reason): int {
        global $DB;
        $reason = trim($reason);
        if ($reason === '') {
            throw new validation_exception(['reason' => get_string('required')]);
        }
        if (\core_text::strlen($reason) > self::MAX_REASON) {
            throw new validation_exception(['reason' => get_string('maximumchars', '', self::MAX_REASON)]);
        }
        return code_generator::with_lock(function () use ($DB, $userid, $revisionid, $reason): int {
            $target = permission_service::require_access_by_id(
                $userid,
                action::SYLLABUS_ALERT,
                target::SYLLABUS_REVISION,
                $revisionid
            );
            $decision = permission_service::check($userid, action::SYLLABUS_ALERT, $target);
            if (!self::writable($target->subjectid)) {
                permission_service::record_state_refusal($userid, action::SYLLABUS_ALERT, $target);
                throw new validation_exception(['reason' => get_string('updatealert:error:archived', 'local_syllabus')]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $id = (int) $DB->insert_record(self::TABLE, (object) [
                'syllabusrevid' => $revisionid,
                'unitid' => $target->unitid,
                'reason' => $reason,
                'userid' => $userid,
                'capacity' => $decision->capacity,
                'timecreated' => $now,
            ]);
            recorder::record(
                target::SYLLABUS_REVISION,
                $revisionid,
                $target->unitid,
                'syllabus_updatealert',
                $userid,
                $decision->capacity,
                ['alert' => $id, 'reason' => $reason] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $id;
        });
    }

    /**
     * Alerts of a revision, oldest first, with the name of their author.
     *
     * The caller has already required the reading of the revision.
     *
     * @param int $revisionid Revision.
     * @return \stdClass[] id, reason, userid, capacity, timecreated and author.
     */
    public static function for_revision(int $revisionid): array {
        global $DB;
        $fields = \core_user\fields::for_name()->get_sql('u', false, '', '', false)->selects;
        $rows = $DB->get_records_sql(
            "SELECT a.id, a.reason, a.userid, a.capacity, a.timecreated, {$fields}
               FROM {" . self::TABLE . "} a
               JOIN {user} u ON u.id = a.userid
              WHERE a.syllabusrevid = :revid
           ORDER BY a.timecreated, a.id",
            ['revid' => $revisionid]
        );
        foreach ($rows as $row) {
            $row->author = fullname($row);
        }
        return array_values($rows);
    }
}
