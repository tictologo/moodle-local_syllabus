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

namespace local_syllabus\form;

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\time\institutional_clock;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Extends, shortens or revokes an assignment (HU-EQU-07).
 *
 * Custom data: do (extend or revoke), assignment (record), summary (HTML already escaped).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assignment_change_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $assignment = $this->_customdata['assignment'];
        $mform->addElement('hidden', 'id', $assignment->id);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'do', $this->_customdata['do']);
        $mform->setType('do', PARAM_ALPHA);
        $mform->addElement('html', $this->_customdata['summary']);

        if ($this->_customdata['do'] === 'extend') {
            $open = !in_array($assignment->role, assignment_service::END_REQUIRED, true);
            $mform->addElement('date_selector', 'timeend', get_string('assignment:newend', 'local_syllabus'), [
                'timezone' => institutional_clock::timezone()->getName(),
                'optional' => $open,
            ]);
            if ((int) $assignment->timeend > 0) {
                $mform->setDefault('timeend', (int) $assignment->timeend);
            }
            $mform->addElement(
                'textarea',
                'reason',
                get_string('assignment:shortenreason', 'local_syllabus'),
                ['rows' => 2, 'cols' => 60]
            );
            $submit = get_string('assignment:extend', 'local_syllabus');
        } else {
            $mform->addElement(
                'textarea',
                'reason',
                get_string('assignment:revokereason', 'local_syllabus'),
                ['rows' => 3, 'cols' => 60]
            );
            $mform->addRule('reason', null, 'required', null, 'client');
            $submit = get_string('assignment:revoke', 'local_syllabus');
        }
        $mform->setType('reason', PARAM_TEXT);
        $this->add_action_buttons(true, $submit);
    }

    /**
     * Validates with the domain service, which checks again on saving.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $assignment = $this->_customdata['assignment'];
        $reason = (string) ($data['reason'] ?? '');
        if ($this->_customdata['do'] === 'extend') {
            $found = assignment_service::validate_extend($assignment, (int) ($data['timeend'] ?? 0), $reason);
        } else {
            $found = assignment_service::validate_revoke($assignment, $reason);
        }
        return $errors + $found;
    }
}
