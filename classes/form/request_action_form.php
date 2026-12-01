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
 * The decisions of CREA reception: admit with the six verifications and, when the request justifies not bringing new
 * inputs, the explicit confirmation (CA-SOL-09.1, 09.4); return and close with their reason (CA-SOL-09.2, 09.9).
 *
 * Custom data: requestid, do (send, cancel, exception, admit, return or close), lockversion, summary (HTML already
 * escaped), fingerprint (of the criteria not met shown with the exception), nonew (whether the request justifies not
 * bringing new inputs) and exception (whether the submission goes by exception).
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
        if ($do === 'exception') {
            // The confirmation carries the fingerprint of what was shown: the value posted, never recomputed (D-088 f).
            $mform->addElement('hidden', 'fingerprint', $this->_customdata['fingerprint'] ?? '');
            $mform->setType('fingerprint', PARAM_ALPHANUM);
        }
        if ($this->_customdata['summary'] !== '') {
            $mform->addElement('static', 'summary', '', $this->_customdata['summary']);
        }
        if ($do === 'send') {
            // A request that goes by exception says so in what the lead confirms (AG-47).
            $mform->addElement('advcheckbox', 'confirm', '', get_string(
                !empty($this->_customdata['exception']) ? 'sol:send:confirmexception' : 'sol:send:confirm',
                'local_syllabus'
            ));
            $mform->addRule('confirm', get_string('sol:error:confirm', 'local_syllabus'), 'required', null, 'client');
            $label = get_string('sol:send', 'local_syllabus');
        } else if ($do === 'admit') {
            foreach (\local_syllabus\local\request\reception::CHECKS as $check) {
                $mform->addElement('advcheckbox', 'check_' . $check, '', get_string('sol:admit:' . $check, 'local_syllabus'));
            }
            if (!empty($this->_customdata['nonew'])) {
                $mform->addElement('advcheckbox', 'confirmnonew', '', get_string('sol:admit:confirmnonew', 'local_syllabus'));
            }
            $mform->addElement('textarea', 'note', get_string('sol:admit:note', 'local_syllabus'), ['rows' => 2]);
            $mform->setType('note', PARAM_TEXT);
            $label = get_string('sol:admit', 'local_syllabus');
        } else {
            $mform->addElement('textarea', 'reason', get_string('sol:' . $do . ':reason', 'local_syllabus'), ['rows' => 3]);
            $mform->setType('reason', PARAM_TEXT);
            $mform->addRule('reason', null, 'required', null, 'client');
            $label = get_string('sol:' . $do, 'local_syllabus');
        }
        $this->add_action_buttons(true, $label);
    }
}
