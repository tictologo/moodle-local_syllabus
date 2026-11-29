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
 * Base of the events of a unit (docs/diseno/servicios-y-eventos.md, section 4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_unit. The other data carries the unit code
 * and type so that consumers do not need to read the table, which may no longer hold a deleted unit.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class unit_base extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = static::CRUD;
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_unit';
    }

    /**
     * Creates the event from a unit record.
     *
     * @param \stdClass $unit Unit record.
     * @param int $userid User who acted.
     * @param string[] $fields Fields changed, for unit_updated.
     * @return static
     */
    public static function create_from_unit(\stdClass $unit, int $userid, array $fields = []): static {
        $other = ['code' => (string) $unit->code, 'unittype' => (string) $unit->unittype];
        if ($fields) {
            $other['fields'] = array_values($fields);
        }
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $unit->id,
            'userid' => $userid,
            'other' => $other,
        ]);
    }

    /**
     * Description of the event for the logs (not translated, as in core).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' " . static::VERB . " the unit with id '$this->objectid' and code '"
            . ($this->other['code'] ?? '') . "'.";
    }

    /**
     * Mapping of the object for backup and restore: units are not restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_unit', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other data: no ids.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * Validates the data.
     *
     * @throws \coding_exception If the code is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        if (!isset($this->other['code'])) {
            throw new \coding_exception('The code must be set in other.');
        }
    }
}
