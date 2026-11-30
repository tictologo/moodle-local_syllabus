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
 * Approval of a pending record: act in PDF, acknowledgement of each warning and confirmation of self-approval
 * (HU-APR-03, 04, 05). The server checks everything again; the form only collects the decision.
 *
 * Custom data: hidden (name => value), summary (HTML already escaped), warnings (key => text), act (bool),
 * self (bool), formal (bool), rubric (bool: a delivery, HU-INS-08) and maxbytes.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class approve_form extends \moodleform {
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
        $mform->addElement('html', $this->_customdata['summary']);
        if (!empty($this->_customdata['rubric'])) {
            // A delivery is approved with the five criteria in sufficient (D-027).
            $this->add_rubric($mform, []);
        }

        $warnings = $this->_customdata['warnings'];
        if ($warnings) {
            $mform->addElement('header', 'warningshdr', get_string('approve:warnings', 'local_syllabus'));
            $index = 0;
            foreach ($warnings as $key => $text) {
                // The keys travel back as values: the server compares them with the current warnings (CA-APR-10.5).
                $reviewed = get_string('approve:reviewed', 'local_syllabus');
                $mform->addElement('advcheckbox', 'ack' . $index, s($text), $reviewed, [], ['', $key]);
                $mform->setType('ack' . $index, PARAM_ALPHANUMEXT);
                $index++;
            }
        }
        if ($this->_customdata['act']) {
            $mform->addElement('filemanager', 'act', get_string('approve:act', 'local_syllabus'), null, [
                'subdirs' => 0,
                'maxfiles' => 1,
                'maxbytes' => $this->_customdata['maxbytes'],
                'accepted_types' => ['.pdf'],
            ]);
            $mform->addHelpButton('act', 'approve:act', 'local_syllabus');
            $mform->addRule('act', null, 'required', null, 'client');
        }
        if (!empty($this->_customdata['formal'])) {
            $confirm = get_string('approve:formalconfirm', 'local_syllabus');
            $mform->addElement('advcheckbox', 'formalconfirm', get_string('syl:class:formal', 'local_syllabus'), $confirm);
        }
        if ($this->_customdata['self']) {
            $confirm = get_string('approve:selfconfirm', 'local_syllabus');
            $mform->addElement('advcheckbox', 'selfapproval', get_string('approve:self', 'local_syllabus'), $confirm);
        }
        $mform->addElement('textarea', 'note', get_string('approve:note', 'local_syllabus'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('note', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('approve:submit', 'local_syllabus'));
    }

    /**
     * Keys of the warnings marked as reviewed.
     *
     * @param \stdClass $data Submitted data.
     * @return string[]
     */
    public function acknowledged(\stdClass $data): array {
        $keys = [];
        $count = count($this->_customdata['warnings']);
        for ($index = 0; $index < $count; $index++) {
            $value = (string) ($data->{'ack' . $index} ?? '');
            if ($value !== '') {
                $keys[] = $value;
            }
        }
        return $keys;
    }
}
