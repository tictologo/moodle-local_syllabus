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
 * Event: a version of the academic package of an item was created (HU-SOL-08, contrato section 4).
 *
 * The other data carries the item, the version and the fingerprint of the package, never its content.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class package_version_created extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'c';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_package';
    }

    /**
     * Creates the event from the package stored.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item with subjectid and code.
     * @param \stdClass $package Package row with id, version and contenthash.
     * @param int $userid User who acted.
     * @return static
     */
    public static function create_from_package(\stdClass $request, \stdClass $item, \stdClass $package, int $userid): static {
        global $DB;
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $package->id,
            'userid' => $userid,
            'other' => [
                'requestid' => (int) $request->id,
                'requestitemid' => (int) $item->id,
                'unitid' => (int) $request->unitid,
                'subjectcode' => (string) $DB->get_field('local_syllabus_subject', 'code', ['id' => $item->subjectid]),
                'requestcode' => (string) $item->code,
                'version' => (int) $package->version,
                'contenthash' => (string) $package->contenthash,
                'apiversion' => \local_syllabus\api\version::CURRENT,
            ],
        ]);
    }

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:package_version_created', 'local_syllabus');
    }

    /**
     * Description of the event.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' created the version '{$this->other['version']}' of the academic package "
            . "of the request item '{$this->other['requestitemid']}'.";
    }

    /**
     * URL of the package.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/package.php', ['id' => $this->objectid]);
    }

    /**
     * Mapping of the object for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_package', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of the other data.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }

    /**
     * Validates the other data.
     *
     * @throws \coding_exception If a key is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['requestitemid', 'unitid', 'subjectcode', 'version', 'apiversion'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }
}
