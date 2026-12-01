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

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\request\request_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Observations of tracking and findings after the delivery (HU-SEG-06, HU-SEG-10; RN-SEG-10, 11, 23; D-038, D-065).
 *
 * Only the academic lead of the owner unit, or the current substitute, writes them (never the supervisor, a collaborator
 * or a receiving programme). An observation has two states, open and attended: the response of CREA, registered by the
 * provider, is linked to it and the original text never changes. There is no operation to edit or delete an observation
 * or a finding, nor to change its author or date, and the privacy provider does not delete them (D-038).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class observation_service {
    /** @var string Table. */
    public const TABLE = 'local_syllabus_observation';

    /** @var string Observation on a project (RN-SEG-11). */
    public const KIND_OBSERVATION = 'observation';

    /** @var string Finding after the delivery of a finished project (RN-SEG-23). */
    public const KIND_FINDING = 'finding';

    /** @var string Observation waiting for the response of CREA. */
    public const OPEN = 'open';

    /** @var string Observation with the response of CREA; there is no "closed" state (D-065). */
    public const ATTENDED = 'attended';

    /**
     * Records an observation on a project admitted (CA-SEG-06.1).
     *
     * @param int $userid Academic lead of the owner unit or current substitute.
     * @param int $itemid Item admitted.
     * @param string $content Text, required.
     * @return int Id of the observation.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not, or the item is not admitted.
     * @throws validation_exception If the text is empty or too long.
     */
    public static function add(int $userid, int $itemid, string $content): int {
        return self::write($userid, $itemid, $content, self::KIND_OBSERVATION);
    }

    /**
     * Records a finding on a project that is finished, to be used as background of a later request (CA-SEG-10.2, 10.3).
     *
     * @param int $userid Academic lead of the owner unit or current substitute.
     * @param int $itemid Item admitted whose project the provider reports delivered.
     * @param string $content Text, required.
     * @return int Id of the finding.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not.
     * @throws validation_exception If the project is not finished or the text is empty or too long.
     */
    public static function add_finding(int $userid, int $itemid, string $content): int {
        return self::write($userid, $itemid, $content, self::KIND_FINDING);
    }

    /**
     * Registers the response of CREA to an open observation, as the provider does (CA-SEG-06.2, 06.7).
     *
     * @param int $userid User with the capability of the simulated provider.
     * @param int $observationid Observation.
     * @param string $response Response, required.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not.
     * @throws validation_exception If the response is empty or the observation is not open.
     */
    public static function respond(int $userid, int $observationid, string $response): void {
        global $DB;
        $observation = $DB->get_record(self::TABLE, ['id' => $observationid]);
        if (!$observation) {
            permission_service::deny_not_found($userid, action::TRACKING_SIMULATE, 'observation', $observationid);
        }
        // The same guards as every operation of the simulated provider: simulation on and item admitted (CA-SEG-02.7).
        $item = simulated_provider::item($userid, (int) $observation->requestitemid);
        $response = self::text($response, 'response');
        code_generator::with_lock(function () use ($DB, $userid, $observation, $item, $response): void {
            $fresh = $DB->get_record(self::TABLE, ['id' => $observation->id], '*', MUST_EXIST);
            if ($fresh->kind !== self::KIND_OBSERVATION || $fresh->status !== self::OPEN) {
                throw new validation_exception(['response' => get_string('track:error:notopen', 'local_syllabus')]);
            }
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            // Only the response fields change: the text, the author and the date of the observation stay as written.
            $DB->update_record(self::TABLE, (object) [
                'id' => $fresh->id,
                'status' => self::ATTENDED,
                'response' => $response,
                'responderid' => $userid,
                'timeresponded' => $now,
            ]);
            $unitid = (int) $item->unitid;
            recorder::record(simulated_provider::ENTITY, (int) $item->id, $unitid, 'observation_respond', $userid, 'operator', [
                'code' => (string) $item->code,
                'observation' => (int) $fresh->id,
                'from' => self::OPEN,
                'to' => self::ATTENDED,
                'origin' => 'simulated',
            ]);
            $transaction->allow_commit();
        });
        // The author learns that the observation was attended (HU-SEG-06, step 3); a failure never undoes the response.
        try {
            dispatcher::send(
                dispatcher::PROVIDER_ATTENDED,
                (int) $observation->userid,
                'notify:observationattended:subject',
                'notify:observationattended:body',
                (object) ['code' => (string) $item->code],
                new \core\url('/local/syllabus/tracking_project.php', ['id' => $item->id])
            );
        } catch (\Throwable $e) {
            debugging('Syllabus observation notice not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
        }
    }

    /**
     * Observations or findings of an item, oldest first, with the name of their author and responder.
     *
     * The caller has already required the reading of the tracking of the owner unit.
     *
     * @param int $itemid Item.
     * @param string $kind KIND_OBSERVATION or KIND_FINDING.
     * @return \stdClass[]
     */
    public static function for_item(int $itemid, string $kind): array {
        global $DB;
        $sql = "SELECT o.*
                  FROM {" . self::TABLE . "} o
                 WHERE o.requestitemid = :itemid AND o.kind = :kind
              ORDER BY o.timecreated, o.id";
        $rows = $DB->get_records_sql($sql, ['itemid' => $itemid, 'kind' => $kind]);
        $userids = array_unique(array_merge(
            array_map(fn($row): int => (int) $row->userid, $rows),
            array_filter(array_map(fn($row): int => (int) $row->responderid, $rows))
        ));
        $fields = 'id,' . implode(',', \core_user\fields::get_name_fields());
        $users = $userids ? $DB->get_records_list('user', 'id', $userids, '', $fields) : [];
        foreach ($rows as $row) {
            $row->authorname = isset($users[$row->userid]) ? fullname($users[$row->userid]) : '';
            $row->respondername = isset($users[$row->responderid]) ? fullname($users[$row->responderid]) : '';
        }
        return array_values($rows);
    }

    /**
     * Findings recorded on the projects of a subject, as background of a new request of update or redesign (RN-SEG-23,
     * CA-SEG-10.2). The caller has already required the reading of the request.
     *
     * @param int $subjectid Subject.
     * @return \stdClass[] Findings with the code of their project, oldest first.
     */
    public static function findings_of_subject(int $subjectid): array {
        global $DB;
        $sql = "SELECT o.id, o.content, o.timecreated, o.userid, i.code
                  FROM {" . self::TABLE . "} o
                  JOIN {local_syllabus_request_item} i ON i.id = o.requestitemid
                 WHERE i.subjectid = :subjectid AND o.kind = :kind
              ORDER BY o.timecreated, o.id";
        return array_values($DB->get_records_sql($sql, ['subjectid' => $subjectid, 'kind' => self::KIND_FINDING]));
    }

    /**
     * Writes an observation or a finding under the common lock, with the permission evaluated inside it.
     *
     * @param int $userid Author.
     * @param int $itemid Item.
     * @param string $content Text.
     * @param string $kind Kind.
     * @return int Id.
     */
    private static function write(int $userid, int $itemid, string $content, string $kind): int {
        global $DB;
        $item = $DB->get_record_sql(
            "SELECT i.id, i.code, i.requestid, r.unitid
               FROM {local_syllabus_request_item} i
               JOIN {local_syllabus_request} r ON r.id = i.requestid
              WHERE i.id = :id",
            ['id' => $itemid]
        );
        if (!$item) {
            permission_service::deny_not_found($userid, action::TRACKING_OBSERVE, simulated_provider::ENTITY, $itemid);
        }
        $content = self::text($content, 'content');
        return code_generator::with_lock(function () use ($DB, $userid, $item, $content, $kind): int {
            $requestid = (int) $item->requestid;
            $target = permission_service::require_access_by_id($userid, action::TRACKING_OBSERVE, target::REQUEST, $requestid);
            $decision = permission_service::check($userid, action::TRACKING_OBSERVE, $target);
            // Only on an active unit and subject, like every other write of the academic lead (S13).
            $active = $DB->record_exists_sql(
                "SELECT 1
                   FROM {local_syllabus_request_item} i
                   JOIN {local_syllabus_subject} s ON s.id = i.subjectid AND s.status = 1
                   JOIN {local_syllabus_unit} u ON u.id = s.unitid AND u.status = 1
                  WHERE i.id = :id",
                ['id' => $item->id]
            );
            if (!$active) {
                permission_service::record_state_refusal($userid, action::TRACKING_OBSERVE, $target);
                throw new access_denied_exception();
            }
            if ($kind === self::KIND_FINDING) {
                $status = tracking_service::statuses([(int) $item->id])[(int) $item->id] ?? null;
                if (!$status || $status->state !== 'delivered') {
                    permission_service::record_state_refusal($userid, action::TRACKING_OBSERVE, $target);
                    throw new validation_exception(['content' => get_string('track:error:notfinished', 'local_syllabus')]);
                }
            }
            $transaction = $DB->start_delegated_transaction();
            $id = (int) $DB->insert_record(self::TABLE, (object) [
                'requestitemid' => $item->id,
                'kind' => $kind,
                'userid' => $userid,
                'capacity' => $decision->capacity,
                'content' => $content,
                'status' => self::OPEN,
                'responderid' => 0,
                'timeresponded' => 0,
                'timecreated' => institutional_clock::now(),
            ]);
            recorder::record(
                simulated_provider::ENTITY,
                (int) $item->id,
                (int) $item->unitid,
                $kind === self::KIND_FINDING ? 'finding_add' : 'observation_add',
                $userid,
                $decision->capacity,
                ['code' => (string) $item->code, 'observation' => $id] + $decision->history_details()
            );
            $transaction->allow_commit();
            return $id;
        });
    }

    /**
     * Cleans the text of an observation, a finding or a response.
     *
     * @param string $text Text.
     * @param string $field Field of the form that gets the error.
     * @return string
     * @throws validation_exception If it is empty or too long.
     */
    private static function text(string $text, string $field): string {
        $text = trim($text);
        if ($text === '') {
            throw new validation_exception([$field => get_string('track:error:empty', 'local_syllabus')]);
        }
        if (\core_text::strlen($text) > request_service::MAX_TEXT) {
            throw new validation_exception([$field => get_string('maximumchars', '', request_service::MAX_TEXT)]);
        }
        return $text;
    }
}
