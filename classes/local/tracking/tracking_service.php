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

use local_syllabus\api\dto\project_status;
use local_syllabus\hook\project_status_requested;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\request\request_service;
use local_syllabus\local\syllabus\syllabus_service;

/**
 * Tracking of the projects of virtualisation (HU-SEG-01, 03, 04, 05, 07, 10, 11; HU-PLA-14).
 *
 * Syllabus keeps no project: the item admitted of a request is the project (D-048), and its state, percentage, queue
 * position, dates and novelties are asked of the provider through the hook project_status_requested. What the provider
 * does not answer is "not available"; nothing is inferred and no earlier answer is kept (RN-SEG-18, CA-SEG-03.2). The
 * stage is worked out here from the state of the request and from what the provider reports (D-066). Every read checks
 * the permission of the user on the server: the owner unit by TRACKING_VIEW, a receiving programme by
 * TRACKING_VIEW_RECEIVED over a subject that one of its plans takes (D-012, RN-SEG-24).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tracking_service {
    /** @var string The subject has no request that counts: "without project". */
    public const STAGE_NONE = 'none';

    /** @var string No request, or a draft or returned one: the programme prepares (D-066). */
    public const STAGE_PREPARATION = 'preparation';

    /** @var string Request sent, CREA reception verifies its admissibility. */
    public const STAGE_RECEIVED = 'received';

    /** @var string Request admitted and the provider reports the project waiting. */
    public const STAGE_QUEUE = 'queue';

    /** @var string The provider reports work started. */
    public const STAGE_PROCESS = 'process';

    /** @var string The provider reports delivered; never an academic acceptance (D-003). */
    public const STAGE_DELIVERED = 'delivered';

    /** @var string Request admitted that CREA reception later closed (D-069). */
    public const STAGE_CLOSED = 'closed';

    /** @var string Request admitted without an answer of the provider: nothing is inferred. */
    public const STAGE_UNAVAILABLE = 'unavailable';

    /**
     * Stage of an item (D-066).
     *
     * @param \stdClass|null $item Item with requeststatus and admissibility; null when there is none.
     * @param project_status|null $status What the provider reported, null when it did not answer.
     * @return string One of the STAGE_ constants.
     */
    public static function stage(?\stdClass $item, ?project_status $status): string {
        if (!$item) {
            return self::STAGE_NONE;
        }
        if ($item->admissibility === 'closed') {
            return self::STAGE_CLOSED;
        }
        switch ($item->requeststatus) {
            case request_service::SENT:
                return self::STAGE_RECEIVED;
            case request_service::ADMITTED:
                if (!$status) {
                    return self::STAGE_UNAVAILABLE;
                }
                if ($status->state === 'waiting') {
                    return self::STAGE_QUEUE;
                }
                return $status->state === 'delivered' ? self::STAGE_DELIVERED : self::STAGE_PROCESS;
            case request_service::DRAFT:
            case request_service::RETURNED:
                return self::STAGE_PREPARATION;
            default:
                return self::STAGE_NONE;
        }
    }

    /**
     * Asks the provider for the state of some items admitted, once for all of them.
     *
     * A provider that fails answers nothing: the items are "not available". An answer of the simulated origin is ignored
     * when the simulated provider is off, so a simulated state never passes as real (CA-SEG-02.7).
     *
     * @param int[] $itemids Items; the ones that are not admitted are not asked.
     * @return project_status[] Keyed by item.
     */
    public static function statuses(array $itemids): array {
        global $DB;
        $itemids = array_values(array_unique(array_map('intval', $itemids)));
        if (!$itemids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($itemids, SQL_PARAMS_NAMED);
        $asked = array_keys($DB->get_records_select(
            'local_syllabus_request_item',
            "admissibility = :admitted AND id {$insql}",
            ['admitted' => 'admitted'] + $params,
            '',
            'id'
        ));
        if (!$asked) {
            return [];
        }
        $hook = new project_status_requested($asked);
        try {
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
        } catch (\Throwable $e) {
            debugging('Syllabus tracking provider failed: ' . $e->getMessage(), DEBUG_DEVELOPER);
            return [];
        }
        $answers = [];
        foreach ($hook->get_statuses() as $itemid => $status) {
            if ($status->origin === project_status::ORIGIN_SIMULATED && !simulated_provider::enabled()) {
                continue;
            }
            $answers[(int) $itemid] = $status;
        }
        return $answers;
    }

    /**
     * Rows of Tracking for the subjects of a unit: each one with its request and project, if it has them (HU-SEG-01).
     *
     * @param int $userid User.
     * @param int $unitid Unit.
     * @return \stdClass[] One per active subject, by code.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not read the tracking of the unit.
     */
    public static function unit_rows(int $userid, int $unitid): array {
        global $DB;
        permission_service::require_access_by_id($userid, action::TRACKING_VIEW, target::UNIT, $unitid);
        $sql = "SELECT s.id, s.code, s.name, u.code AS unitcode
                  FROM {local_syllabus_subject} s
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE s.unitid = :unitid AND s.status = 1
              ORDER BY s.code";
        return self::rows($DB->get_records_sql($sql, ['unitid' => $unitid]), true);
    }

    /**
     * Rows of the common subjects that the plans of a receiving programme take, in reading only (HU-SEG-04).
     *
     * @param int $userid User.
     * @param int $unitid Receiving programme.
     * @return \stdClass[] Subjects of other units that a plan of this one takes, by code.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not read what a programme receives.
     */
    public static function received_rows(int $userid, int $unitid): array {
        global $DB;
        permission_service::require_access_by_id($userid, action::TRACKING_VIEW_RECEIVED, target::UNIT, $unitid);
        $sql = "SELECT DISTINCT s.id, s.code, s.name, u.code AS unitcode
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  JOIN {local_syllabus_subject} s ON s.id = pa.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE p.unitid = :unitid AND s.unitid <> :other AND s.status = 1
              ORDER BY s.code";
        return self::rows($DB->get_records_sql($sql, ['unitid' => $unitid, 'other' => $unitid]), false);
    }

    /**
     * Builds the rows of some subjects with one query of items and one question to the provider.
     *
     * @param \stdClass[] $subjects Subjects with id, code, name and unitcode.
     * @param bool $owner True for the owner unit, who also sees the preparation; false for a receiving programme, who
     *     sees only the projects (admitted or closed items).
     * @return \stdClass[]
     */
    private static function rows(array $subjects, bool $owner): array {
        global $DB;
        if (!$subjects) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal(array_keys($subjects), SQL_PARAMS_NAMED);
        $sql = "SELECT i.id, i.subjectid, i.code, i.admissibility, i.syllabusrevid, r.id AS requestid,
                       r.status AS requeststatus, r.desireddate, v.letter, v.revnum
                  FROM {local_syllabus_request_item} i
                  JOIN {local_syllabus_request} r ON r.id = i.requestid
                  JOIN {local_syllabus_syllabus_rev} v ON v.id = i.syllabusrevid
                 WHERE i.subjectid {$insql}
              ORDER BY i.id";
        $latest = [];
        foreach ($DB->get_records_sql($sql, $params) as $item) {
            $isproject = in_array($item->admissibility, ['admitted', 'closed'], true);
            if ($item->requeststatus === request_service::CANCELLED && !$isproject) {
                continue;
            }
            if (!$owner && !$isproject) {
                continue;
            }
            $latest[(int) $item->subjectid] = $item;
        }
        $statuses = self::statuses(array_map(fn($item): int => (int) $item->id, $latest));
        $rows = [];
        foreach ($subjects as $subject) {
            $item = $latest[(int) $subject->id] ?? null;
            $status = $item ? ($statuses[(int) $item->id] ?? null) : null;
            $rows[] = (object) [
                'subjectid' => (int) $subject->id,
                'code' => $subject->code,
                'name' => $subject->name,
                'unitcode' => $subject->unitcode,
                'item' => $item,
                'status' => $status,
                'stage' => self::stage($item, $status),
            ];
        }
        return $rows;
    }

    /**
     * Whether an item is a project of virtualisation: admitted by CREA reception at some time.
     *
     * @param \stdClass $item Item with admissibility.
     * @return bool
     */
    public static function is_project(\stdClass $item): bool {
        return in_array($item->admissibility, ['admitted', 'closed'], true);
    }

    /**
     * Data of the page of a project, for the owner unit or, with a receiving unit, in reading only (HU-SEG-01, 04, 05, 07, 10).
     *
     * @param int $userid User.
     * @param int $itemid Item.
     * @param int $viewerunitid Receiving programme the user reads from; 0 or the owner unit for the owner.
     * @return \stdClass
     * @throws \local_syllabus\local\access\access_denied_exception If the item does not exist or is out of the scope of the user.
     */
    public static function project(int $userid, int $itemid, int $viewerunitid = 0): \stdClass {
        global $DB;
        $sql = "SELECT i.*, r.status AS requeststatus, r.unitid, r.desireddate, r.timesent, r.timereceived,
                       s.code AS subjectcode, s.name AS subjectname, u.code AS unitcode, u.name AS unitname
                  FROM {local_syllabus_request_item} i
                  JOIN {local_syllabus_request} r ON r.id = i.requestid
                  JOIN {local_syllabus_subject} s ON s.id = i.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = r.unitid
                 WHERE i.id = :id";
        $item = $DB->get_record_sql($sql, ['id' => $itemid]);
        if (!$item) {
            permission_service::deny_not_found($userid, action::TRACKING_VIEW, 'request_item', $itemid);
        }
        $owner = $viewerunitid === 0 || $viewerunitid === (int) $item->unitid;
        if ($owner) {
            permission_service::require_access_by_id($userid, action::TRACKING_VIEW, target::REQUEST, (int) $item->requestid);
        } else {
            $unit = permission_service::require_access_by_id($userid, action::TRACKING_VIEW_RECEIVED, target::UNIT, $viewerunitid);
            $takes = $DB->record_exists_sql(
                "SELECT 1
                   FROM {local_syllabus_participation} pa
                   JOIN {local_syllabus_plan} p ON p.id = pa.planid
                  WHERE p.unitid = :unitid AND pa.subjectid = :subjectid",
                ['unitid' => $viewerunitid, 'subjectid' => $item->subjectid]
            );
            // A programme sees only the projects of the common subjects its plans take (CA-SEG-04.3).
            if (!$takes || !self::is_project($item)) {
                permission_service::deny($userid, action::TRACKING_VIEW_RECEIVED, $unit, decision::REASON_SCOPE);
            }
        }
        $status = self::statuses([(int) $item->id])[(int) $item->id] ?? null;
        $data = (object) [
            'item' => $item,
            'owner' => $owner,
            'status' => $status,
            'stage' => self::stage($item, $status),
        ];
        if (!$owner) {
            return $data;
        }
        $data->revisions = self::revisions($item);
        $data->contexts = request_service::contexts((int) $item->id);
        $data->projects = self::projects_of_subject((int) $item->subjectid);
        $data->observations = observation_service::for_item((int) $item->id, observation_service::KIND_OBSERVATION);
        $data->findings = observation_service::for_item((int) $item->id, observation_service::KIND_FINDING);
        $data->history = array_values(array_filter(
            recorder::get_for_entity(simulated_provider::ENTITY, (int) $item->id),
            fn(\stdClass $entry): bool => str_starts_with($entry->action, 'sim_')
        ));
        return $data;
    }

    /**
     * The revision of the project, the one each plan adopted and the current one, with their differences (HU-SEG-05).
     *
     * @param \stdClass $item Item with subjectid and syllabusrevid.
     * @return array See revision_comparison::compare().
     */
    private static function revisions(\stdClass $item): array {
        global $DB;
        // The revision of the project is the one of its latest package: the one sent, or the one adopted later (HU-SEG-08).
        $versions = \local_syllabus\local\request\package_builder::versions((int) $item->id);
        $latest = reset($versions);
        $revid = $latest && (int) $latest->syllabusrevid ? (int) $latest->syllabusrevid : (int) $item->syllabusrevid;
        $project = $DB->get_record('local_syllabus_syllabus_rev', ['id' => $revid], 'id, letter, revnum', MUST_EXIST);
        $syllabus = syllabus_service::for_subject((int) $item->subjectid);
        $current = $syllabus && (int) $syllabus->currentrevid
            ? $DB->get_record('local_syllabus_syllabus_rev', ['id' => $syllabus->currentrevid], 'id, letter, revnum') : null;
        $adopted = [];
        foreach (request_service::contexts((int) $item->id) as $context) {
            $adopted[(string) $context->plancode] = (int) $context->adoptedrevid
                ? $DB->get_record('local_syllabus_syllabus_rev', ['id' => $context->adoptedrevid], 'id, letter, revnum') : null;
        }
        return revision_comparison::compare($project, $current ?: null, $adopted);
    }

    /**
     * Projects of a subject, oldest first: the items that CREA reception admitted, with their revision and package (RN-SEG-03).
     *
     * @param int $subjectid Subject, already authorised.
     * @return \stdClass[]
     */
    public static function projects_of_subject(int $subjectid): array {
        global $DB;
        $sql = "SELECT i.id, i.code, i.admissibility, i.syllabusrevid, r.timereceived, r.status AS requeststatus,
                       v.letter, v.revnum
                  FROM {local_syllabus_request_item} i
                  JOIN {local_syllabus_request} r ON r.id = i.requestid
                  JOIN {local_syllabus_syllabus_rev} v ON v.id = i.syllabusrevid
                 WHERE i.subjectid = :subjectid AND i.admissibility IN ('admitted', 'closed')
              ORDER BY i.id";
        $projects = array_values($DB->get_records_sql($sql, ['subjectid' => $subjectid]));
        $statuses = self::statuses(array_map(fn($project): int => (int) $project->id, $projects));
        foreach ($projects as $project) {
            $project->status = $statuses[(int) $project->id] ?? null;
            $project->stage = self::stage($project, $project->status);
            $project->versions = \local_syllabus\local\request\package_builder::versions((int) $project->id);
        }
        return $projects;
    }

    /**
     * Refuses to lift a block by hand: the block is lifted only when the provider resolves the novelty after the new
     * revision or delivery is approved and adopted (RN-SEG-21, D-033, CA-SEG-07.3). The attempt stays in the history.
     *
     * @param int $userid User who tries.
     * @param int $itemid Item.
     * @throws \local_syllabus\local\access\access_denied_exception Always.
     */
    public static function lift_block(int $userid, int $itemid): never {
        global $DB;
        $item = $DB->get_record('local_syllabus_request_item', ['id' => $itemid], 'id, requestid');
        if (!$item) {
            permission_service::deny_not_found($userid, action::TRACKING_VIEW, 'request_item', $itemid);
        }
        permission_service::deny($userid, action::TRACKING_VIEW, target::request((int) $item->requestid), decision::REASON_ACTION);
    }
}
