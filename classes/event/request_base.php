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
 * Base of the public events of a request to CREA (docs/diseno/servicios-y-eventos.md section 4, contrato section 4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_request. The other data carries what the contract names for
 * every public event: requestitemid, unitid, subjectcode and apiversion, plus the code of the project, the type of
 * intervention and the states, so that consumers (Virtualización, D-004) never read the tables.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class request_base extends \core\event\base {
    /** @var string Verb of the description. */
    protected const VERB = '';

    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_request';
    }

    /**
     * Creates the event from a request and its item, as they are after the change.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item with subjectid and code.
     * @param int $userid User who acted.
     * @param array $extra Further data of the event, such as timereceived of the admission (contrato section 4).
     * @return static
     */
    public static function create_from_item(\stdClass $request, \stdClass $item, int $userid, array $extra = []): static {
        global $DB;
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $request->id,
            'userid' => $userid,
            'other' => [
                'requestitemid' => (int) $item->id,
                'unitid' => (int) $request->unitid,
                'subjectcode' => (string) $DB->get_field('local_syllabus_subject', 'code', ['id' => $item->subjectid]),
                'requestcode' => (string) $item->code,
                'interventiontype' => (string) $request->interventiontype,
                'status' => (string) $request->status,
                'exception' => (int) $request->exceptionby > 0,
                'apiversion' => \local_syllabus\api\version::CURRENT,
            ] + $extra,
        ]);
    }

    /**
     * Description of the event.
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' " . static::VERB . " the request with id '$this->objectid' "
            . "(item '{$this->other['requestitemid']}', code '{$this->other['requestcode']}').";
    }

    /**
     * URL of the request.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/request.php', ['id' => $this->objectid]);
    }

    /**
     * Mapping of the object for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_request', 'restore' => \core\event\base::NOT_MAPPED];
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
        foreach (['requestitemid', 'unitid', 'subjectcode', 'requestcode', 'apiversion'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }
}
