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
 * Base of the decision events of a syllabus revision (docs/diseno/servicios-y-eventos.md, section 4; CA-CAR-17.5).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_syllabus_rev. The other data carries the syllabus, the subject,
 * its code, the curricular version, the revision, the decision and the owner unit, so that consumers (Virtualización,
 * D-004) do not read the tables.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class syllabus_decision_base extends \core\event\base {
    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_syllabus_rev';
    }

    /**
     * Creates the event from a revision loaded by the decision engine.
     *
     * @param \stdClass $revision Revision with syllabusid, subjectid, code, letter, revnum and unitid.
     * @param int $decisionid Decision row.
     * @param int $userid User who acted.
     * @return static
     */
    public static function create_from_revision(\stdClass $revision, int $decisionid, int $userid): static {
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $revision->id,
            'userid' => $userid,
            'other' => [
                'syllabusid' => (int) $revision->syllabusid,
                'subjectid' => (int) $revision->subjectid,
                'code' => (string) $revision->code,
                'letter' => (string) $revision->letter,
                'revnum' => (int) $revision->revnum,
                'decisionid' => $decisionid,
                'unitid' => (int) $revision->unitid,
            ],
        ]);
    }

    /**
     * Description of the event.
     *
     * @return string
     */
    public function get_description() {
        $label = $this->other['code'] . $this->other['letter'] . ' r' . $this->other['revnum'];
        return "The user with id '$this->userid' " . static::VERB . " the syllabus revision '{$label}' with id "
            . "'$this->objectid' (decision '{$this->other['decisionid']}').";
    }

    /**
     * URL of the revision.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/syllabus.php', ['id' => $this->objectid]);
    }

    /**
     * Mapping of the object for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_syllabus_rev', 'restore' => \core\event\base::NOT_MAPPED];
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
        foreach (['syllabusid', 'subjectid', 'code', 'letter', 'revnum', 'decisionid', 'unitid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }
}
