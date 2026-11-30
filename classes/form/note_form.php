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
 * Confirmation with a text: reason of an archive or reactivation, or observation of a return.
 *
 * Custom data: message (HTML already escaped), label, required (bool), submit (label of the button),
 * hidden (fields to keep, name => value) and, optionally, choices (value => label of a required choice) and rubric
 * (topics of a delivery, id => label, to return it with the rubric of sufficiency, HU-INS-09).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class note_form extends \moodleform {
    use rubric_elements;

    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach ($this->_customdata['hidden'] as $name => $value) {
            $mform->addElement('hidden', $name, $value);
            $mform->setType($name, is_int($value) ? PARAM_INT : PARAM_ALPHANUMEXT);
        }
        $mform->addElement('html', $this->_customdata['message']);
        if (!empty($this->_customdata['choices'])) {
            $label = $this->_customdata['choiceslabel'] ?? get_string('choose');
            $mform->addElement('select', 'choice', $label, $this->_customdata['choices']);
            $mform->setType('choice', PARAM_ALPHANUMEXT);
        }
        if (!empty($this->_customdata['rubric'])) {
            // The return of a delivery carries its rubric and the affected topics (HU-INS-09).
            $this->add_rubric($this->_form, $this->_customdata['rubric']);
        }
        if (!empty($this->_customdata['label'])) {
            $mform->addElement('textarea', 'note', $this->_customdata['label'], ['rows' => 3, 'cols' => 60]);
            $mform->setType('note', PARAM_TEXT);
            if (!empty($this->_customdata['required'])) {
                $mform->addRule('note', null, 'required', null, 'client');
            }
        }
        $this->add_action_buttons(true, $this->_customdata['submit']);
    }

    /**
     * A required text cannot be blank.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!empty($this->_customdata['required']) && trim((string) ($data['note'] ?? '')) === '') {
            $errors['note'] = get_string('required');
        }
        return $errors;
    }
}
