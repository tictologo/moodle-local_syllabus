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
 * Event approval_with_warnings: a record was approved acknowledging its warnings (D-025, N4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_decision: the object is the decision, which keeps the text and
 * the acknowledgement of each warning. The other data names the record and its owner unit.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approval_with_warnings extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_decision';
    }

    /**
     * Creates the event from a decision row.
     *
     * @param \stdClass $decision Decision.
     * @return static
     */
    public static function create_from_decision(\stdClass $decision): static {
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $decision->id,
            'userid' => (int) $decision->actorid,
            'other' => [
                'targettype' => (string) $decision->targettype,
                'targetid' => (int) $decision->targetid,
                'unitid' => (int) $decision->unitid,
            ],
        ]);
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:approval_with_warnings', 'local_syllabus');
    }

    /**
     * Description of the event for the logs (not translated, as in core).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' approved the record '{$this->other['targettype']}' with id "
            . "'{$this->other['targetid']}' acknowledging its warnings (decision '$this->objectid').";
    }

    /**
     * Mapping of the object for backup and restore: decisions are not restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_decision', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other data: not restored.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * Validates the data.
     *
     * @throws \coding_exception If a key is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['targettype', 'targetid', 'unitid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }
}
