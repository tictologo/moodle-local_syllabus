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
 * Event syllabus_revision_created: a working revision of a syllabus was created (HU-CAR-01, HU-CAR-17).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_syllabus_rev. The other data carries the syllabus, the
 * subject, its code, the owner unit, the curricular version (letter) and the revision, so that consumers such as
 * Virtualización (D-004) do not read the tables.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_revision_created extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_syllabus_rev';
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:syllabus_revision_created', 'local_syllabus');
    }

    /**
     * Description of the event for the logs (not translated, as in core).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' created the revision {$this->other['letter']} r{$this->other['revnum']} "
            . "of the syllabus of the subject with id '{$this->other['subjectid']}'.";
    }

    /**
     * Page of the revision.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/syllabus.php', ['id' => $this->objectid]);
    }

    /**
     * Mapping of the object for backup and restore: syllabi are not restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_syllabus_rev', 'restore' => \core\event\base::NOT_MAPPED];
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
        foreach (['syllabusid', 'subjectid', 'unitid', 'code', 'letter', 'revnum'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }
}
