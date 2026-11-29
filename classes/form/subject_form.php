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

use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\subject\subject_service;

/**
 * Identity of a subject: name, SUI code, course type, modality, credits and hours (HU-PLA-05, 06).
 *
 * There is no field to skip the 48 hours per credit (CA-PLA-06.4) nor any field of contracts or teaching loads
 * (CA-PLA-06.9). Custom data: unit (id, usescredits), subject (being edited or null).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class subject_form extends \moodleform {
    /**
     * Fields of the identity.
     */
    protected function definition() {
        $mform = $this->_form;
        $unit = $this->_customdata['unit'];
        $subject = $this->_customdata['subject'];
        $mform->addElement('hidden', 'unitid', (int) $unit->id);
        $mform->setType('unitid', PARAM_INT);
        $mform->addElement('hidden', 'id', $subject ? (int) $subject->id : 0);
        $mform->setType('id', PARAM_INT);
        if ($subject) {
            $mform->addElement('static', 'codestatic', get_string('subject:code', 'local_syllabus'), s($subject->code));
        }

        $mform->addElement('text', 'name', get_string('subject:name', 'local_syllabus'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        $mform->addElement('text', 'institutionalcode', get_string('subject:institutionalcode', 'local_syllabus'), ['size' => 12]);
        $mform->setType('institutionalcode', PARAM_TEXT);
        $mform->addRule('institutionalcode', null, 'required', null, 'client');
        $mform->addHelpButton('institutionalcode', 'subject:institutionalcode', 'local_syllabus');

        $keeptype = $subject ? [(int) $subject->coursetypeid] : [];
        $types = ['' => get_string('choosedots')] + catalog_service::selectable(catalog_service::TYPE_COURSETYPE, $keeptype);
        $mform->addElement('select', 'coursetypeid', get_string('subject:coursetype', 'local_syllabus'), $types);
        $mform->addRule('coursetypeid', null, 'required', null, 'client');

        $keepmodality = $subject ? [(int) $subject->modalityid] : [];
        $modalities = [0 => get_string('subject:nomodality', 'local_syllabus')]
            + catalog_service::selectable(catalog_service::TYPE_MODALITY, $keepmodality);
        $mform->addElement('select', 'modalityid', get_string('subject:modality', 'local_syllabus'), $modalities);

        if ((int) $unit->usescredits) {
            foreach (['credits', 'hoursdirect', 'hoursindep'] as $field) {
                $mform->addElement('text', $field, get_string('subject:' . $field, 'local_syllabus'), ['size' => 5]);
                $mform->setType($field, PARAM_RAW_TRIMMED);
                $mform->addRule($field, null, 'required', null, 'client');
            }
            $mform->addHelpButton('hoursdirect', 'subject:hoursdirect', 'local_syllabus');
        } else {
            $mform->addElement('text', 'totalhours', get_string('subject:totalhours', 'local_syllabus'), ['size' => 5]);
            $mform->setType('totalhours', PARAM_RAW_TRIMMED);
            $mform->addRule('totalhours', null, 'required', null, 'client');
        }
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
        return parent::validation($data, $files) + subject_service::validate(
            $this->_customdata['unit'],
            $data,
            $this->_customdata['subject']
        );
    }
}
