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

namespace local_syllabus\event;

/**
 * Base of the events of an assignment (docs/diseno/servicios-y-eventos.md, section 4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_assignment, relateduserid = the person assigned.
 * The other data carries the role and the unit so that the observer of N9 does not need more than one read.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class assignment_base extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = static::CRUD;
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_assignment';
    }

    /**
     * Creates the event from an assignment record.
     *
     * @param \stdClass $assignment Assignment record.
     * @param int $userid User who acted.
     * @return static
     */
    public static function create_from_assignment(\stdClass $assignment, int $userid): static {
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $assignment->id,
            'userid' => $userid,
            'relateduserid' => (int) $assignment->userid,
            'other' => [
                'role' => (string) $assignment->role,
                'unitid' => (int) $assignment->unitid,
                'subjectid' => (int) $assignment->subjectid,
            ],
        ]);
    }

    /**
     * Description of the event for the logs (not translated, as in core).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' " . static::VERB . " the assignment with id '$this->objectid' of role '"
            . ($this->other['role'] ?? '') . "' of the user with id '$this->relateduserid'.";
    }

    /**
     * Team view of the unit.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/team.php', ['unitid' => $this->other['unitid'] ?? 0]);
    }

    /**
     * Mapping of the object for backup and restore: assignments are not restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_assignment', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other data: ids of Syllabus records, not restored.
     *
     * @return array
     */
    public static function get_other_mapping() {
        return [
            'unitid' => \core\event\base::NOT_MAPPED,
            'subjectid' => \core\event\base::NOT_MAPPED,
        ];
    }

    /**
     * Validates the data.
     *
     * @throws \coding_exception If the role, the unit or the person assigned is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->relateduserid) || !isset($this->other['role']) || !isset($this->other['unitid'])) {
            throw new \coding_exception('The relateduserid, role and unitid must be set.');
        }
    }
}
