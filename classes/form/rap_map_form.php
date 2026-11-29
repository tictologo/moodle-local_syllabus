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
 * Correspondence of a RAP with verified RAI (HU-PRO-11).
 *
 * The selector lists only active RAI with a verified current revision (CA-PRO-11.2); the service checks it again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rap_map_form extends \moodleform {
    /**
     * Fields of the correspondence.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'revid', $this->_customdata['revid']);
        $mform->setType('revid', PARAM_INT);

        $options = $this->_customdata['rai'];
        if (!$options) {
            $mform->addElement('static', 'norai', '', get_string('rap:noraiselectable', 'local_syllabus'));
        }
        $mform->addElement(
            'select',
            'rai',
            get_string('rap:rai', 'local_syllabus'),
            $options,
            ['multiple' => 'multiple', 'size' => 8]
        );
        $mform->setType('rai', PARAM_INT);
        $mform->addRule('rai', null, 'required', null, 'client');

        $mform->addElement('text', 'sourcedoc', get_string('rap:sourcedoc', 'local_syllabus'), ['size' => 60]);
        $mform->setType('sourcedoc', PARAM_TEXT);
        $mform->addRule('sourcedoc', null, 'required', null, 'client');
        $mform->addRule('sourcedoc', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $this->add_action_buttons(true, get_string('rap:mapsubmit', 'local_syllabus'));
    }

    /**
     * Required fields.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['rai'])) {
            $errors['rai'] = get_string('required');
        }
        if (trim((string) ($data['sourcedoc'] ?? '')) === '') {
            $errors['sourcedoc'] = get_string('required');
        }
        return $errors;
    }
}
