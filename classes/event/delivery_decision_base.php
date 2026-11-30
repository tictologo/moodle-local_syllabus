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
 * Base of the decision events of a delivery of academic inputs (docs/diseno/servicios-y-eventos.md, section 4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_delivery. The other data carries the subject, its code, the
 * exact revision of the syllabus, the scope, the decision, the owner unit, the states before and after and the version of
 * the contract, so that consumers (Virtualización, D-004) do not read the tables. Never the content of the inputs
 * (CA-INS-15.1).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class delivery_decision_base extends \core\event\base {
    /** @var string State after the transition, set by each event. */
    protected const TO = '';

    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_delivery';
    }

    /**
     * Creates the event from a delivery loaded by the decision engine.
     *
     * @param \stdClass $delivery Delivery with subjectid, code, syllabusrevid, letter, revnum, scope, unitid and status
     *                            before the transition.
     * @param int $decisionid Decision row.
     * @param int $userid User who acted.
     * @return static
     */
    public static function create_from_delivery(\stdClass $delivery, int $decisionid, int $userid): static {
        return static::create([
            'context' => \core\context\system::instance(),
            'objectid' => (int) $delivery->id,
            'userid' => $userid,
            'other' => [
                'subjectid' => (int) $delivery->subjectid,
                'code' => (string) $delivery->code,
                // The key that the contract names for every public event (contrato-virtualizacion.md section 4).
                'subjectcode' => (string) $delivery->code,
                'syllabusrevid' => (int) $delivery->syllabusrevid,
                'letter' => (string) $delivery->letter,
                'revnum' => (int) $delivery->revnum,
                'scope' => (string) $delivery->scope,
                'decisionid' => $decisionid,
                'unitid' => (int) $delivery->unitid,
                'from' => (string) $delivery->status,
                'to' => static::TO,
                'apiversion' => \local_syllabus\api\version::CURRENT,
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
        return "The user with id '$this->userid' " . static::VERB . " the delivery with id '$this->objectid' of the "
            . "syllabus revision '{$label}' (decision '{$this->other['decisionid']}').";
    }

    /**
     * URL of the delivery.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/delivery.php', ['id' => $this->objectid]);
    }

    /**
     * Mapping of the object for backup and restore.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_delivery', 'restore' => \core\event\base::NOT_MAPPED];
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
        foreach (['subjectid', 'code', 'syllabusrevid', 'letter', 'revnum', 'scope', 'decisionid', 'unitid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }
}
