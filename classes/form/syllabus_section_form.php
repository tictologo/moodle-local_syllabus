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
 * Fields of single value of one section of a working revision (HU-CAR-02, 03, 06; HU-EVA-01).
 *
 * Section 1 asks only the breakdown of direct accompaniment of a virtual subject (D-058): credits and hours are shown
 * read only, from the identity (CA-CAR-02.1). Section 8 has the horizon of evaluation only: no activities, dates,
 * instruments, evidence, weights or percentages (CA-EVA-01.2).
 *
 * Custom data: revid, section, identification (for section 1).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_section_form extends \moodleform {
    /**
     * Fields of the section.
     */
    protected function definition() {
        $mform = $this->_form;
        $section = (int) $this->_customdata['section'];
        $mform->addElement('hidden', 'id', (int) $this->_customdata['revid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'section', $section);
        $mform->setType('section', PARAM_INT);
        $textarea = ['rows' => 8, 'cols' => 80];
        switch ($section) {
            case 1:
                $identification = $this->_customdata['identification'];
                $mform->addElement(
                    'static',
                    'hoursdirectstatic',
                    get_string('syl:hoursdirect', 'local_syllabus'),
                    (int) $identification->hoursdirect
                );
                foreach (['hourssync', 'hoursasync'] as $field) {
                    $mform->addElement('text', $field, get_string('syl:' . $field, 'local_syllabus'), ['size' => 5]);
                    $mform->setType($field, PARAM_RAW_TRIMMED);
                }
                break;
            case 2:
                $mform->addElement('textarea', 'justification', get_string('syl:justification', 'local_syllabus'), $textarea);
                $mform->setType('justification', PARAM_TEXT);
                $mform->addHelpButton('justification', 'syl:justification', 'local_syllabus');
                break;
            case 7:
                $mform->addElement('textarea', 'methodology', get_string('syl:methodology', 'local_syllabus'), $textarea);
                $mform->setType('methodology', PARAM_TEXT);
                $mform->addElement(
                    'textarea',
                    'specialconditions',
                    get_string('syl:specialconditions', 'local_syllabus'),
                    $textarea
                );
                $mform->setType('specialconditions', PARAM_TEXT);
                $mform->addHelpButton('specialconditions', 'syl:specialconditions', 'local_syllabus');
                $mform->addElement('advcheckbox', 'nospecialcond', get_string('syl:nospecialcond', 'local_syllabus'));
                break;
            case 8:
                $mform->addElement('textarea', 'evalhorizon', get_string('syl:evalhorizon', 'local_syllabus'), $textarea);
                $mform->setType('evalhorizon', PARAM_TEXT);
                $mform->addHelpButton('evalhorizon', 'syl:evalhorizon', 'local_syllabus');
                break;
            default:
                throw new \coding_exception('The section has no fields of single value: ' . $section);
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}
