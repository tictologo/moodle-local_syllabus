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

namespace local_syllabus\local\delivery;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Comments of the disciplinary review of a delivery (HU-INS-10, D-028, RN-INS-46).
 *
 * The disciplinary reviewer, during its assignment on the delivery, comments on the whole delivery or on one of its
 * topics, while the delivery is a draft or pending; the academic lead may comment too. The comments support the
 * valuation and never decide. They are read by the academic lead, the supervisor and the reviewers; the collaborator
 * reads them only through the observations of a return (QN-INS-9). They stay when the assignment ends (CA-INS-10.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class comment_service {
    /** @var string Table of the comments. */
    public const TABLE = 'local_syllabus_comment';

    /** @var string Target type of a comment on the whole delivery. */
    public const ON_DELIVERY = 'delivery';

    /** @var string Target type of a comment on a topic of the delivery. */
    public const ON_TOPIC = 'deliverytopic';

    /** @var int Longest comment. */
    public const MAX_TEXT = 10000;

    /** @var int Most comments listed for a delivery. */
    public const MAX_LIST = 500;

    /** @var string[] Capacities that read the comments (QN-INS-9). */
    private const READERS = ['principal', 'substitute', 'supervisor', 'reviewer'];

    /**
     * Adds a comment on a delivery or on one of its topics.
     *
     * @param int $userid Disciplinary reviewer with a current assignment on the delivery, or the academic lead.
     * @param int $deliveryid Delivery.
     * @param int $deliverytopicid Topic of the delivery, or 0 for a general comment.
     * @param string $content Text.
     * @return int Comment id.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not comment on it.
     * @throws validation_exception If the text is empty or too long, or the topic is not of the delivery.
     */
    public static function add(int $userid, int $deliveryid, int $deliverytopicid, string $content): int {
        global $DB;
        // Under the lock of decisions and assignments, the permission is checked at the instant of the write: a decision,
        // an archive or the end of the assignment in between refuses it (review of Codex S9-S10, finding 3).
        return code_generator::with_lock(function () use ($DB, $userid, $deliveryid, $deliverytopicid, $content): int {
            return self::write($DB, $userid, $deliveryid, $deliverytopicid, $content);
        });
    }

    /**
     * Writes a comment, under the lock.
     *
     * @param \moodle_database $DB Database.
     * @param int $userid User.
     * @param int $deliveryid Delivery.
     * @param int $deliverytopicid Topic of the delivery, or 0.
     * @param string $content Text.
     * @return int Comment id.
     */
    private static function write(\moodle_database $DB, int $userid, int $deliveryid, int $deliverytopicid, string $content): int {
        $target = permission_service::require_access_by_id($userid, action::DELIVERY_COMMENT, target::DELIVERY, $deliveryid);
        $decision = permission_service::require_access($userid, action::DELIVERY_COMMENT, $target);
        $content = trim($content);
        if ($content === '') {
            throw new validation_exception(['content' => get_string('required')]);
        }
        if (\core_text::strlen($content) > self::MAX_TEXT) {
            throw new validation_exception(['content' => get_string('ins:error:toolong', 'local_syllabus', self::MAX_TEXT)]);
        }
        if (
            $deliverytopicid && !$DB->record_exists(delivery_service::TOPICS, ['id' => $deliverytopicid,
                'deliveryid' => $deliveryid])
        ) {
            throw new validation_exception(['topic' => get_string('ins:error:notfinal', 'local_syllabus')]);
        }
        $transaction = $DB->start_delegated_transaction();
        $id = (int) $DB->insert_record(self::TABLE, (object) [
            'targettype' => $deliverytopicid ? self::ON_TOPIC : self::ON_DELIVERY,
            'targetid' => $deliverytopicid ?: $deliveryid,
            'userid' => $userid,
            'content' => $content,
            'private' => 0,
            'timecreated' => institutional_clock::now(),
        ]);
        // The history keeps who, when and where; the text stays in the comment.
        recorder::record(
            delivery_service::ENTITY,
            $deliveryid,
            $target->unitid,
            'delivery_comment',
            $userid,
            $decision->capacity,
            ['commentid' => $id, 'deliverytopicid' => $deliverytopicid] + $decision->history_details()
        );
        $transaction->allow_commit();
        return $id;
    }

    /**
     * Whether a user reads the comments of a delivery: the academic lead, the supervisor and the reviewers.
     *
     * @param int $userid User.
     * @param int $deliveryid Delivery.
     * @return bool
     */
    public static function can_read(int $userid, int $deliveryid): bool {
        $target = target::delivery($deliveryid);
        $decision = permission_service::check($userid, action::DELIVERY_VIEW, $target);
        if (!$decision->allowed || !in_array($decision->capacity, self::READERS, true)) {
            return false;
        }
        // A current inputs collaborator of the subject never reads them, whatever other assignment it holds (QN-INS-9).
        $collabs = assignment_service::current_users($target->unitid, policy::ROLE_INPUTCOLLAB, $target->subjectid);
        return !in_array($userid, $collabs, true);
    }

    /**
     * Whether a user may comment on a delivery now.
     *
     * @param int $userid User.
     * @param int $deliveryid Delivery.
     * @return bool
     */
    public static function can_comment(int $userid, int $deliveryid): bool {
        $target = target::delivery($deliveryid);
        return permission_service::check($userid, action::DELIVERY_COMMENT, $target)->allowed;
    }

    /**
     * The newest comments of a delivery (up to MAX_LIST), oldest first, for a user who reads them; nothing for anyone else.
     *
     * @param int $userid User, already allowed to read the delivery.
     * @param int $deliveryid Delivery.
     * @return \stdClass[] id, deliverytopicid (0 for general), userid, content and timecreated.
     */
    public static function for_delivery(int $userid, int $deliveryid): array {
        global $DB;
        if (!self::can_read($userid, $deliveryid)) {
            return [];
        }
        $sql = "SELECT c.id, c.targettype, c.targetid, c.userid, c.content, c.timecreated
                  FROM {" . self::TABLE . "} c
             LEFT JOIN {" . delivery_service::TOPICS . "} t ON c.targettype = :ontopic AND t.id = c.targetid
                 WHERE (c.targettype = :ondelivery AND c.targetid = :deliveryid)
                    OR (c.targettype = :ontopic2 AND t.deliveryid = :deliveryid2)
              ORDER BY c.timecreated DESC, c.id DESC";
        $rows = $DB->get_records_sql($sql, [
            'ontopic' => self::ON_TOPIC,
            'ondelivery' => self::ON_DELIVERY,
            'deliveryid' => $deliveryid,
            'ontopic2' => self::ON_TOPIC,
            'deliveryid2' => $deliveryid,
        ], 0, self::MAX_LIST);
        foreach ($rows as $row) {
            $row->deliverytopicid = $row->targettype === self::ON_TOPIC ? (int) $row->targetid : 0;
        }
        // The newest ones when there are more than the limit, shown oldest first.
        return array_reverse(array_values($rows));
    }
}
