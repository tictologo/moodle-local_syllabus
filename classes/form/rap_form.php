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

use local_syllabus\local\referent\rap_service;

/**
 * Registration of a RAP or of the text of its draft revision (HU-PRO-10).
 *
 * The code is asked only when the RAP is registered: it is its stable identity.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class rap_form extends \moodleform {
    /**
     * Fields of the RAP.
     */
    protected function definition() {
        $mform = $this->_form;
        foreach (['unitid', 'revid'] as $name) {
            $mform->addElement('hidden', $name, $this->_customdata[$name]);
            $mform->setType($name, PARAM_INT);
        }
        if (empty($this->_customdata['revid'])) {
            $mform->addElement('text', 'code', get_string('rap:code', 'local_syllabus'), ['size' => 20]);
            $mform->setType('code', PARAM_TEXT);
            $mform->addRule('code', null, 'required', null, 'client');
            $mform->addHelpButton('code', 'rap:code', 'local_syllabus');
        } else {
            $mform->addElement('static', 'codestatic', get_string('rap:code', 'local_syllabus'), s($this->_customdata['code']));
        }
        $mform->addElement('textarea', 'description', get_string('rap:text', 'local_syllabus'), ['rows' => 4, 'cols' => 70]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addRule('description', null, 'required', null, 'client');

        $mform->addElement('text', 'sourcedoc', get_string('rap:sourcedoc', 'local_syllabus'), ['size' => 60]);
        $mform->setType('sourcedoc', PARAM_TEXT);
        $mform->addRule('sourcedoc', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('sourcedoc', 'rap:sourcedoc', 'local_syllabus');

        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Same validation as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $code = empty($this->_customdata['revid']) ? (string) ($data['code'] ?? '') : null;
        return parent::validation($data, $files) + rap_service::validate(
            (int) $this->_customdata['unitid'],
            $code,
            (string) ($data['description'] ?? ''),
            (string) ($data['sourcedoc'] ?? '')
        );
    }
}
