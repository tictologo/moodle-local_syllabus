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
 * Base of the events of a revision of a study plan (docs/diseno/servicios-y-eventos.md, section 4; CA-APR-12.4).
 *
 * System context, LEVEL_OTHER, objecttable local_syllabus_plan_rev. The other data carries the plan, the number of the
 * revision, the decision and the owner unit, so that consumers (Virtualización, D-004) do not read the tables.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class plan_revision_base extends \core\event\base {
    /** @var string Kind of change. */
    protected const CRUD = 'u';

    /**
     * Initialises the event data.
     */
    protected function init() {
        $this->data['crud'] = static::CRUD;
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'local_syllabus_plan_rev';
    }

    /**
     * Creates the event from a revision loaded by the decision engine.
     *
     * @param \stdClass $revision Revision with planid, revnum, unitid and code.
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
                'planid' => (int) $revision->planid,
                'revnum' => (int) $revision->revnum,
                'decisionid' => $decisionid,
                'unitid' => (int) $revision->unitid,
                'code' => (string) $revision->code,
            ],
        ]);
    }

    /**
     * Description of the event for the logs (not translated, as in core).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '$this->userid' " . static::VERB . " the revision {$this->other['revnum']} of the study plan "
            . "with id '{$this->other['planid']}' (decision '{$this->other['decisionid']}').";
    }

    /**
     * Page of the plan.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/plan.php', ['id' => $this->other['planid']]);
    }

    /**
     * Mapping of the object for backup and restore: plans are not restored.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'local_syllabus_plan_rev', 'restore' => \core\event\base::NOT_MAPPED];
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
        foreach (['planid', 'revnum', 'decisionid', 'unitid'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The {$key} must be set in other.");
            }
        }
    }
}
