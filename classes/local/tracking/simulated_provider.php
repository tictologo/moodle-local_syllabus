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

use local_syllabus\api\dto\novelty;
use local_syllabus\api\dto\project_status;
use local_syllabus\hook\project_status_requested;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Simulated provider of project states for the pilot (contract 1.2.0, section 6; D-003, D-054, Q-52).
 *
 * It answers the hook project_status_requested from local_syllabus_sim_state while the setting simulatedtracking is on,
 * and every answer carries the origin "simulated". Only a user with local/syllabus:simulatetracking changes a state,
 * the percentage, the queue position, the dates or the novelties: the unit never feeds states (RN-SEG-12). A state is
 * registered only for an item admitted by CREA reception (RN-SOL-17), and every change keeps the previous and the new
 * state in the history (CA-SEG-02.6). Nothing here touches a course of Moodle (CA-SEG-11.2).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class simulated_provider {
    /** @var string Table of the simulated states. */
    public const TABLE = 'local_syllabus_sim_state';

    /** @var string Entity of the history entries of a project. */
    public const ENTITY = 'request_item';

    /** @var string Capacity recorded for the operator of the simulation. */
    private const CAPACITY = 'operator';

    /**
     * Whether the simulated provider is active; an unset setting counts as on, as in the pilot (settings.php).
     *
     * @return bool
     */
    public static function enabled(): bool {
        $value = get_config('local_syllabus', 'simulatedtracking');
        return $value === false || $value === null || (int) $value === 1;
    }

    /**
     * Hook callback: answers the items admitted that have a simulated state.
     *
     * @param project_status_requested $hook The hook.
     */
    public static function answer(project_status_requested $hook): void {
        global $DB;
        $ids = $hook->get_requestitemids();
        if (!self::enabled() || !$ids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $sql = "SELECT s.*
                  FROM {" . self::TABLE . "} s
                  JOIN {local_syllabus_request_item} i ON i.id = s.requestitemid
                 WHERE i.admissibility = :admitted AND s.requestitemid {$insql}";
        foreach ($DB->get_records_sql($sql, ['admitted' => 'admitted'] + $params) as $row) {
            $hook->set_status((int) $row->requestitemid, self::to_status($row));
        }
    }

    /**
     * Converts a stored row into the DTO of the contract, always with the origin simulated.
     *
     * @param \stdClass $row Row of local_syllabus_sim_state.
     * @return project_status
     */
    public static function to_status(\stdClass $row): project_status {
        $novelties = [];
        foreach (self::novelties_of($row) as $data) {
            $novelties[] = new novelty(
                (string) $data['id'],
                (string) $data['elementtype'],
                (string) $data['reason'],
                (string) $data['status'],
                !empty($data['blocking']),
                (int) $data['timecreated'],
                isset($data['elementkey']) && $data['elementkey'] !== '' ? (string) $data['elementkey'] : null,
                isset($data['syllabusrevid']) && $data['syllabusrevid'] ? (int) $data['syllabusrevid'] : null,
                isset($data['responsible']) && $data['responsible'] !== '' ? (string) $data['responsible'] : null
            );
        }
        $date = static fn(mixed $value): ?int => (int) $value > 0 ? (int) $value : null;
        return new project_status(
            (string) $row->state,
            (int) $row->progress,
            project_status::ORIGIN_SIMULATED,
            $novelties,
            $date($row->queueposition),
            $date($row->timeaccepted),
            $date($row->timestarted),
            $date($row->timecommitted)
        );
    }

    /**
     * Registers the state of an admitted project (CA-SEG-02.3, 02.5, 02.6).
     *
     * @param int $userid Operator of the simulation.
     * @param int $requestitemid Item admitted.
     * @param array $data state, progress, queueposition, timeaccepted, timestarted and timecommitted.
     * @throws \local_syllabus\local\access\access_denied_exception If the user may not simulate.
     * @throws validation_exception If the item is not admitted, the simulation is off or a value is outside the contract.
     */
    public static function set_state(int $userid, int $requestitemid, array $data): void {
        global $DB;
        $item = self::item($userid, $requestitemid);
        $errors = [];
        $state = (string) ($data['state'] ?? '');
        if (!in_array($state, project_status::STATES, true)) {
            $errors['state'] = get_string('track:error:state', 'local_syllabus');
        }
        $progress = $data['progress'] ?? 0;
        if (!is_numeric($progress) || (int) $progress != $progress || $progress < 0 || $progress > 100) {
            $errors['progress'] = get_string('track:error:progress', 'local_syllabus');
        }
        $queue = $data['queueposition'] ?? 0;
        if (!is_numeric($queue) || (int) $queue != $queue || $queue < 0 || $queue > 99999) {
            $errors['queueposition'] = get_string('track:error:queue', 'local_syllabus');
        }
        $dates = [];
        foreach (['timeaccepted', 'timestarted', 'timecommitted'] as $field) {
            $value = $data[$field] ?? 0;
            if (!is_numeric($value) || $value < 0) {
                $errors[$field] = get_string('track:error:date', 'local_syllabus');
            }
            $dates[$field] = (int) $value;
        }
        validation_exception::throw_if($errors);

        code_generator::with_lock(function () use ($DB, $userid, $item, $state, $progress, $queue, $dates): void {
            $row = self::row((int) $item->id);
            $from = $row->state ?? null;
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $values = ['state' => $state, 'progress' => (int) $progress, 'queueposition' => (int) $queue,
                'timemodified' => $now, 'usermodified' => $userid] + $dates;
            if ($row) {
                $DB->update_record(self::TABLE, (object) ($values + ['id' => $row->id]));
            } else {
                $DB->insert_record(self::TABLE, (object) ($values + ['requestitemid' => $item->id, 'blocked' => 0,
                    'novelties' => null, 'timecreated' => $now]));
            }
            recorder::record(self::ENTITY, (int) $item->id, (int) $item->unitid, 'sim_state_set', $userid, self::CAPACITY, [
                'code' => (string) $item->code,
                'from' => $from,
                'to' => $state,
                'progress' => (int) $progress,
                'origin' => project_status::ORIGIN_SIMULATED,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Registers a novelty of the project (D-033, D-053). Only the provider does; a blocking one blocks the project.
     *
     * @param int $userid Operator of the simulation.
     * @param int $requestitemid Item admitted.
     * @param array $data elementtype, elementkey, syllabusrevid, reason, responsible and blocking.
     * @return string Identity of the novelty.
     * @throws validation_exception If the item is not admitted or the element or the reason are empty.
     */
    public static function add_novelty(int $userid, int $requestitemid, array $data): string {
        global $DB;
        $item = self::item($userid, $requestitemid);
        $type = trim((string) ($data['elementtype'] ?? ''));
        $reason = trim((string) ($data['reason'] ?? ''));
        $errors = [];
        if ($type === '' || \core_text::strlen($type) > 40) {
            $errors['elementtype'] = get_string('track:error:novelty', 'local_syllabus');
        }
        if ($reason === '' || \core_text::strlen($reason) > 2000) {
            $errors['reason'] = get_string('track:error:novelty', 'local_syllabus');
        }
        $revid = (int) ($data['syllabusrevid'] ?? 0);
        $belongs = !$revid || $DB->record_exists_sql(
            "SELECT 1
               FROM {" . syllabus_service::REVISIONS . "} v
               JOIN {local_syllabus_syllabus} y ON y.id = v.syllabusid
              WHERE v.id = :revid AND y.subjectid = :subjectid",
            ['revid' => $revid, 'subjectid' => $item->subjectid]
        );
        if (!$belongs) {
            // The revision must be one of the syllabus of the subject of the project.
            $errors['syllabusrevid'] = get_string('track:error:revision', 'local_syllabus');
        }
        validation_exception::throw_if($errors);

        $noveltyid = code_generator::with_lock(function () use ($DB, $userid, $item, $type, $reason, $revid, $data): string {
            $row = self::row((int) $item->id);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            if (!$row) {
                $id = $DB->insert_record(self::TABLE, (object) ['requestitemid' => $item->id, 'state' => 'waiting',
                    'progress' => 0, 'queueposition' => 0, 'blocked' => 0, 'novelties' => null, 'timecreated' => $now,
                    'timemodified' => $now, 'usermodified' => $userid]);
                $row = $DB->get_record(self::TABLE, ['id' => $id], '*', MUST_EXIST);
            }
            $list = self::novelties_of($row);
            $id = 'N' . (count($list) + 1);
            $list[] = [
                'id' => $id,
                'elementtype' => $type,
                'elementkey' => trim((string) ($data['elementkey'] ?? '')),
                'syllabusrevid' => $revid,
                'reason' => $reason,
                'responsible' => trim((string) ($data['responsible'] ?? '')),
                'status' => 'open',
                'blocking' => !empty($data['blocking']),
                'timecreated' => $now,
            ];
            self::save_novelties($row, $list, $userid);
            recorder::record(self::ENTITY, (int) $item->id, (int) $item->unitid, 'sim_novelty_add', $userid, self::CAPACITY, [
                'code' => (string) $item->code,
                'novelty' => $id,
                'blocking' => !empty($data['blocking']),
                'origin' => project_status::ORIGIN_SIMULATED,
            ]);
            $transaction->allow_commit();
            return $id;
        });
        if (!empty($data['blocking'])) {
            self::notify_blocked($item);
        }
        return $noveltyid;
    }

    /**
     * N10: tells the academic lead of the owner unit (or the current substitute) that the project is blocked by an academic
     * novelty, which is resolved by the normal flow of review (D-033, HU-SEG-07). A failure never undoes the novelty.
     *
     * @param \stdClass $item Item admitted (id, unitid, code).
     */
    private static function notify_blocked(\stdClass $item): void {
        $url = new \core\url('/local/syllabus/tracking_project.php', ['id' => $item->id]);
        foreach (assignment_service::current_authorities((int) $item->unitid) as $userid) {
            try {
                dispatcher::send(
                    dispatcher::PROVIDER_BLOCKED,
                    $userid,
                    'notify:trackingblocked:subject',
                    'notify:trackingblocked:body',
                    (object) ['code' => (string) $item->code],
                    $url
                );
            } catch (\Throwable $e) {
                debugging('Syllabus block notice not sent: ' . $e->getMessage(), DEBUG_DEVELOPER);
            }
        }
    }

    /**
     * Resolves a novelty, as the provider does once the new revision or delivery is approved and adopted (RN-SEG-21).
     * The unit has no such operation (CA-SEG-07.3).
     *
     * @param int $userid Operator of the simulation.
     * @param int $requestitemid Item admitted.
     * @param string $noveltyid Identity of the novelty.
     * @param int $syllabusrevid Revision that resolves it, 0 if none.
     * @throws validation_exception If the novelty does not exist or is already resolved.
     */
    public static function resolve_novelty(int $userid, int $requestitemid, string $noveltyid, int $syllabusrevid = 0): void {
        global $DB;
        $item = self::item($userid, $requestitemid);
        code_generator::with_lock(function () use ($DB, $userid, $item, $noveltyid, $syllabusrevid): void {
            $row = self::row((int) $item->id);
            $list = $row ? self::novelties_of($row) : [];
            $found = false;
            foreach ($list as &$entry) {
                if ($entry['id'] === $noveltyid && $entry['status'] !== novelty::STATUS_RESOLVED) {
                    $entry['status'] = novelty::STATUS_RESOLVED;
                    $entry['resolvedrevid'] = $syllabusrevid ?: null;
                    $found = true;
                }
            }
            unset($entry);
            if (!$found) {
                throw new validation_exception(['novelty' => get_string('track:error:nonovelty', 'local_syllabus')]);
            }
            $transaction = $DB->start_delegated_transaction();
            self::save_novelties($row, $list, $userid);
            recorder::record(self::ENTITY, (int) $item->id, (int) $item->unitid, 'sim_novelty_resolve', $userid, self::CAPACITY, [
                'code' => (string) $item->code,
                'novelty' => $noveltyid,
                'syllabusrevid' => $syllabusrevid ?: null,
                'origin' => project_status::ORIGIN_SIMULATED,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Registers, as the simulated provider, the explicit adoption of an updated package (HU-SEG-08, CA-SEG-08.5).
     *
     * The operator of the simulation acts on behalf of Virtualización through the public API: the adoption needs, besides
     * the permission to simulate, the capability local/syllabus:adoptpackage of the operator, without doanything, and it
     * stays marked as simulated. In the same lock and transaction, the blocking novelties that the adoption attends are
     * resolved with the reference to the revision adopted (CA-SEG-07.3, CA-SEG-07.4, D-092 b): one that names a revision,
     * when the revision adopted is later than it; one that names none, when the adoption brings a new delivery. The
     * others keep blocking, and a novelty that does not block stays as it was (D-053).
     *
     * @param int $userid Operator of the simulation.
     * @param int $requestitemid Item admitted.
     * @param int $syllabusrevid Approved revision adopted.
     * @param int|null $deliveryid Approved delivery adopted, or null to keep the inputs.
     * @param string $reason Why.
     * @return int Number of the new version of the package.
     * @throws \local_syllabus\local\access\access_denied_exception If the operator may not simulate or adopt.
     * @throws validation_exception If the adoption is not valid.
     */
    public static function adopt(int $userid, int $requestitemid, int $syllabusrevid, ?int $deliveryid, string $reason): int {
        global $DB;
        $item = self::item($userid, $requestitemid);
        // The blocks are resolved inside the lock and the transaction of the adoption: both commit or neither does.
        $resolve = function (
            \stdClass $adopted,
            \stdClass $revision,
            \stdClass $package
        ) use (
            $DB,
            $userid,
            $item,
            $deliveryid
        ): void {
            $row = self::row((int) $item->id);
            if (!$row) {
                return;
            }
            $list = self::novelties_of($row);
            $named = array_filter(array_map(fn(array $entry): int => (int) ($entry['syllabusrevid'] ?? 0), $list));
            $revisions = $named ? $DB->get_records_list(
                syllabus_service::REVISIONS,
                'id',
                array_values(array_unique($named)),
                '',
                'id, letter, revnum'
            ) : [];
            $resolved = [];
            foreach ($list as &$entry) {
                if (empty($entry['blocking']) || $entry['status'] === novelty::STATUS_RESOLVED) {
                    continue;
                }
                $named = (int) ($entry['syllabusrevid'] ?? 0);
                $attended = $named
                    ? isset($revisions[$named]) && self::is_later($revision, $revisions[$named])
                    : $deliveryid !== null;
                if ($attended) {
                    $entry['status'] = novelty::STATUS_RESOLVED;
                    $entry['resolvedrevid'] = (int) $revision->id;
                    $resolved[] = $entry['id'];
                }
            }
            unset($entry);
            if (!$resolved) {
                return;
            }
            self::save_novelties($row, $list, $userid);
            foreach ($resolved as $noveltyid) {
                recorder::record(
                    self::ENTITY,
                    (int) $item->id,
                    (int) $item->unitid,
                    'sim_novelty_resolve',
                    $userid,
                    self::CAPACITY,
                    [
                        'code' => (string) $item->code,
                        'novelty' => $noveltyid,
                        'syllabusrevid' => (int) $revision->id,
                        'packageversion' => (int) $package->version,
                        'origin' => project_status::ORIGIN_SIMULATED,
                    ]
                );
            }
        };
        $version = \local_syllabus\local\request\adoption::adopt(
            (int) $item->id,
            $syllabusrevid,
            $deliveryid,
            $reason,
            $userid,
            \local_syllabus\local\request\adoption::ORIGIN_SIMULATED,
            $resolve
        );
        return $version;
    }

    /**
     * Whether a revision comes after another of the same syllabus: a later curricular version, or the same one with a
     * higher revision number.
     *
     * @param \stdClass $revision Revision with letter and revnum.
     * @param \stdClass $than Revision with letter and revnum.
     * @return bool
     */
    private static function is_later(\stdClass $revision, \stdClass $than): bool {
        return syllabus_service::compare_revisions($revision, $than) > 0;
    }

    /**
     * Stored novelties of a row.
     *
     * @param \stdClass $row Row of local_syllabus_sim_state.
     * @return array[]
     */
    private static function novelties_of(\stdClass $row): array {
        $list = $row->novelties === null || $row->novelties === '' ? [] : json_decode($row->novelties, true);
        return is_array($list) ? $list : [];
    }

    /**
     * Saves the novelties and the blocked flag, which is always derived from them so it cannot contradict them.
     *
     * @param \stdClass $row Row of local_syllabus_sim_state.
     * @param array[] $list Novelties.
     * @param int $userid Operator.
     */
    private static function save_novelties(\stdClass $row, array $list, int $userid): void {
        global $DB;
        $blocked = 0;
        foreach ($list as $entry) {
            if (!empty($entry['blocking']) && $entry['status'] !== novelty::STATUS_RESOLVED) {
                $blocked = 1;
            }
        }
        $DB->update_record(self::TABLE, (object) [
            'id' => $row->id,
            'novelties' => json_encode($list, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            'blocked' => $blocked,
            'timemodified' => institutional_clock::now(),
            'usermodified' => $userid,
        ]);
    }

    /**
     * The simulated row of an item, if any.
     *
     * @param int $itemid Item.
     * @return \stdClass|null
     */
    private static function row(int $itemid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['requestitemid' => $itemid]) ?: null;
    }

    /**
     * Requires the permission to simulate on the request of the item, and an item admitted while the simulation is on.
     *
     * @param int $userid User.
     * @param int $requestitemid Item received.
     * @return \stdClass Item with code, subjectid and unitid of the owner unit.
     * @throws \local_syllabus\local\access\access_denied_exception If the item is missing or the user may not simulate.
     * @throws validation_exception If the item is not admitted or the simulation is off.
     */
    public static function item(int $userid, int $requestitemid): \stdClass {
        global $DB;
        $item = $DB->get_record_sql(
            "SELECT i.id, i.code, i.admissibility, i.requestid, i.subjectid, r.unitid
               FROM {local_syllabus_request_item} i
               JOIN {local_syllabus_request} r ON r.id = i.requestid
              WHERE i.id = :id",
            ['id' => $requestitemid]
        );
        if (!$item) {
            permission_service::deny_not_found($userid, action::TRACKING_SIMULATE, self::ENTITY, $requestitemid);
        }
        permission_service::require_access_by_id($userid, action::TRACKING_SIMULATE, target::REQUEST, (int) $item->requestid);
        if (!self::enabled()) {
            throw new validation_exception(['simulation' => get_string('track:error:simulationoff', 'local_syllabus')]);
        }
        if ($item->admissibility !== 'admitted') {
            // RN-SOL-17: no project, simulated or not, exists for an item that CREA reception has not admitted.
            permission_service::record_state_refusal($userid, action::TRACKING_SIMULATE, target::request((int) $item->requestid));
            throw new validation_exception(['requestitem' => get_string('track:error:notadmitted', 'local_syllabus')]);
        }
        return $item;
    }
}
