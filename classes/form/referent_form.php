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

use local_syllabus\local\referent\referent_service;

/**
 * New revision of the curricular referents of a programme (HU-PRO-09).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class referent_form extends \moodleform {
    /**
     * Fields of the revision.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'unitid', $this->_customdata['unitid']);
        $mform->setType('unitid', PARAM_INT);

        $mform->addElement(
            'textarea',
            'graduateprofile',
            get_string('referent:graduateprofile', 'local_syllabus'),
            ['rows' => 5, 'cols' => 70]
        );
        $mform->setType('graduateprofile', PARAM_TEXT);
        $mform->addRule('graduateprofile', null, 'required', null, 'client');

        $mform->addElement('textarea', 'purpose', get_string('referent:purpose', 'local_syllabus'), ['rows' => 4, 'cols' => 70]);
        $mform->setType('purpose', PARAM_TEXT);
        $mform->addRule('purpose', null, 'required', null, 'client');

        $mform->addElement('text', 'curriculardoc', get_string('referent:curriculardoc', 'local_syllabus'), ['size' => 60]);
        $mform->setType('curriculardoc', PARAM_TEXT);
        $mform->addRule('curriculardoc', null, 'required', null, 'client');
        $mform->addRule('curriculardoc', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');

        $mform->addElement(
            'date_selector',
            'docdate',
            get_string('referent:docdate', 'local_syllabus'),
            ['timezone' => \local_syllabus\local\time\institutional_clock::timezone()->getName()]
        );

        $mform->addElement('text', 'provenance', get_string('referent:provenance', 'local_syllabus'), ['size' => 60]);
        $mform->setType('provenance', PARAM_TEXT);
        $mform->addRule('provenance', null, 'required', null, 'client');
        $mform->addRule('provenance', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('provenance', 'referent:provenance', 'local_syllabus');

        $mform->addElement('text', 'applicability', get_string('referent:applicability', 'local_syllabus'), ['size' => 60]);
        $mform->setType('applicability', PARAM_TEXT);
        $mform->addRule('applicability', get_string('maximumchars', '', 255), 'maxlength', 255, 'client');
        $mform->addHelpButton('applicability', 'referent:applicability', 'local_syllabus');

        $this->add_action_buttons(true, get_string('referent:save', 'local_syllabus'));
    }

    /**
     * Same validation as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + referent_service::validate($data);
    }
}
