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

namespace local_syllabus\local\history;

use local_syllabus\local\time\institutional_clock;

/**
 * Immutable history of Syllabus (HU-GEN-04, ADR-010).
 *
 * The only public operations are insertion and consultation: there is no update nor delete, in
 * the interface, in AJAX, in web services nor here (CA-GEN-04.3). The history lives in its own
 * table, so the log retention of Moodle never purges it (CA-GEN-04.5). An entry written inside the
 * transaction of an operation is rolled back with it (CA-GEN-04.7); services trigger their Moodle
 * events after the commit.
 *
 * Reading the history is a protected operation: entry points call the permission service with
 * action::HISTORY_VIEW before calling the getters.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class recorder {
    /** @var string Table of the history. */
    private const TABLE = 'local_syllabus_history';

    /** @var string Columns returned by the getters. */
    private const FIELDS = 'id, entitytype, entityid, unitid, action, actorid, capacity, oldhash, newhash, details, timecreated';

    /**
     * Inserts an entry.
     *
     * @param string $entitytype Entity type (max 20 characters), for example syllabus_rev.
     * @param int $entityid Entity id.
     * @param int $unitid Unit of the scope, 0 if none.
     * @param string $action Action (max 30 characters).
     * @param int $actorid User who acted.
     * @param string|null $capacity Capacity of the actor (max 12 characters), for example substitute (D-015).
     * @param array $details Details stored as JSON: revision, observations, warnings, reason…
     * @param string|null $oldhash Fingerprint before the change.
     * @param string|null $newhash Fingerprint after the change.
     * @return int Id of the entry.
     */
    public static function record(
        string $entitytype,
        int $entityid,
        int $unitid,
        string $action,
        int $actorid,
        ?string $capacity = null,
        array $details = [],
        ?string $oldhash = null,
        ?string $newhash = null
    ): int {
        global $DB;

        $toolong = \core_text::strlen($entitytype) > 20 || \core_text::strlen($action) > 30;
        $toolong = $toolong || ($capacity !== null && \core_text::strlen($capacity) > 12);
        if ($toolong) {
            throw new \coding_exception('History entry fields too long');
        }

        return (int) $DB->insert_record(self::TABLE, (object) [
            'entitytype' => $entitytype,
            'entityid' => $entityid,
            'unitid' => $unitid,
            'action' => $action,
            'actorid' => $actorid,
            'capacity' => $capacity,
            'oldhash' => $oldhash,
            'newhash' => $newhash,
            'details' => $details ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
            'timecreated' => institutional_clock::now(),
        ]);
    }

    /**
     * Entries of one record, oldest first.
     *
     * @param string $entitytype Entity type.
     * @param int $entityid Entity id.
     * @param int $limitfrom Offset.
     * @param int $limitnum Maximum number of entries, 0 for all.
     * @return \stdClass[] Entries with details decoded as an array.
     */
    public static function get_for_entity(string $entitytype, int $entityid, int $limitfrom = 0, int $limitnum = 0): array {
        global $DB;
        $records = $DB->get_records(
            self::TABLE,
            ['entitytype' => $entitytype, 'entityid' => $entityid],
            'timecreated ASC, id ASC',
            self::FIELDS,
            $limitfrom,
            $limitnum
        );
        return array_map(fn(\stdClass $record): \stdClass => self::decode($record), array_values($records));
    }

    /**
     * Entries of one unit, newest first.
     *
     * @param int $unitid Unit.
     * @param int $limitfrom Offset.
     * @param int $limitnum Maximum number of entries, 0 for all.
     * @return \stdClass[] Entries with details decoded as an array.
     */
    public static function get_for_unit(int $unitid, int $limitfrom = 0, int $limitnum = 0): array {
        global $DB;
        $records = $DB->get_records(
            self::TABLE,
            ['unitid' => $unitid],
            'timecreated DESC, id DESC',
            self::FIELDS,
            $limitfrom,
            $limitnum
        );
        return array_map(fn(\stdClass $record): \stdClass => self::decode($record), array_values($records));
    }

    /**
     * Decodes the details of an entry.
     *
     * @param \stdClass $record Entry.
     * @return \stdClass
     */
    private static function decode(\stdClass $record): \stdClass {
        $record->details = $record->details === null ? [] : json_decode($record->details, true);
        return $record;
    }
}
