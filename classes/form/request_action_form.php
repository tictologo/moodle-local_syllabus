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

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Confirmation of an operation on a request: the submission with its explicit confirmation (CA-SOL-06.7), or the
 * cancellation and the exception with their reason (D-062 e, D-029).
 *
 * Custom data: requestid, do (send, cancel or exception), lockversion and summary (HTML already escaped).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_action_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $do = $this->_customdata['do'];
        $mform->addElement('hidden', 'id', $this->_customdata['requestid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'do', $do);
        $mform->setType('do', PARAM_ALPHA);
        $mform->addElement('hidden', 'lockversion', $this->_customdata['lockversion']);
        $mform->setType('lockversion', PARAM_INT);
        if ($this->_customdata['summary'] !== '') {
            $mform->addElement('static', 'summary', '', $this->_customdata['summary']);
        }
        if ($do === 'send') {
            $mform->addElement('advcheckbox', 'confirm', '', get_string('sol:send:confirm', 'local_syllabus'));
            $mform->addRule('confirm', get_string('sol:error:confirm', 'local_syllabus'), 'required', null, 'client');
            $label = get_string('sol:send', 'local_syllabus');
        } else {
            $mform->addElement('textarea', 'reason', get_string('sol:' . $do . ':reason', 'local_syllabus'), ['rows' => 3]);
            $mform->setType('reason', PARAM_TEXT);
            $mform->addRule('reason', null, 'required', null, 'client');
            $label = get_string('sol:' . $do, 'local_syllabus');
        }
        $this->add_action_buttons(true, $label);
    }
}
