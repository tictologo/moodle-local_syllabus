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

use local_syllabus\local\subject\subject_request_service;

/**
 * Request of a programme to a department for a new subject (HU-PLA-10).
 *
 * Custom data: unit (requesting programme), departments and origins (labels keyed by id).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subject_request_form extends \moodleform {
    /**
     * Fields of the request.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'unitid', (int) $this->_customdata['unit']->id);
        $mform->setType('unitid', PARAM_INT);
        $departments = ['' => get_string('choosedots')] + $this->_customdata['departments'];
        $mform->addElement('select', 'depunitid', get_string('subjectrequest:department', 'local_syllabus'), $departments);
        $mform->addRule('depunitid', null, 'required', null, 'client');
        $mform->addElement(
            'autocomplete',
            'originsubjectid',
            get_string('subjectrequest:origin', 'local_syllabus'),
            [0 => get_string('subjectrequest:noorigin', 'local_syllabus')] + $this->_customdata['origins']
        );
        $mform->setType('originsubjectid', PARAM_INT);
        $mform->addHelpButton('originsubjectid', 'subjectrequest:origin', 'local_syllabus');
        $mform->addElement('textarea', 'reason', get_string('subjectrequest:reason', 'local_syllabus'), [
            'rows' => 3,
            'cols' => 60,
        ]);
        $mform->setType('reason', PARAM_TEXT);
        $mform->addRule('reason', null, 'required', null, 'client');
        $numbers = ['credits' => 'subject:credits', 'hoursdirect' => 'subject:hoursdirect', 'hoursindep' => 'subject:hoursindep'];
        foreach ($numbers as $field => $label) {
            $mform->addElement('text', $field, get_string($label, 'local_syllabus'), ['size' => 5]);
            $mform->setType($field, PARAM_RAW_TRIMMED);
        }
        $mform->addElement('textarea', 'purposes', get_string('subjectrequest:purposes', 'local_syllabus'), [
            'rows' => 3,
            'cols' => 60,
        ]);
        $mform->setType('purposes', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('subjectrequest:send', 'local_syllabus'));
    }

    /**
     * Same validation as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = [];
        foreach (['credits', 'hoursdirect', 'hoursindep'] as $field) {
            if (($data[$field] ?? '') !== '' && !ctype_digit((string) $data[$field])) {
                $errors[$field] = get_string('err_numeric', 'form');
            }
        }
        return $errors + parent::validation($data, $files) + subject_request_service::validate($this->_customdata['unit'], $data);
    }
}
