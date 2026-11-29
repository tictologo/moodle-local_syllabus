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

use local_syllabus\local\plan\participation_service;

/**
 * Participation of a subject in a plan: subject, level and character (HU-PLA-07, 09).
 *
 * Custom data: plan, participation (being edited or null), subjects (labels of the offerable subjects, own first and
 * then the common subjects of departments), subjectlabel (label of the edited one).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class participation_form extends \moodleform {
    /**
     * Fields of the participation.
     */
    protected function definition() {
        $mform = $this->_form;
        $plan = $this->_customdata['plan'];
        $participation = $this->_customdata['participation'];
        $mform->addElement('hidden', 'planid', (int) $plan->id);
        $mform->setType('planid', PARAM_INT);
        $mform->addElement('hidden', 'id', $participation ? (int) $participation->id : 0);
        $mform->setType('id', PARAM_INT);
        if ($participation) {
            $label = get_string('participation:subject', 'local_syllabus');
            $mform->addElement('static', 'subjectstatic', $label, s($this->_customdata['subjectlabel']));
        } else {
            $subjects = ['' => get_string('choosedots')] + $this->_customdata['subjects'];
            $mform->addElement('select', 'subjectid', get_string('participation:subject', 'local_syllabus'), $subjects);
            $mform->addRule('subjectid', null, 'required', null, 'client');
            $mform->addHelpButton('subjectid', 'participation:subject', 'local_syllabus');
        }
        $levels = [];
        for ($level = 1; $level <= (int) $plan->levels; $level++) {
            $levels[$level] = $level;
        }
        $mform->addElement('select', 'planlevel', get_string('participation:level', 'local_syllabus'), $levels);
        $mform->addElement('select', 'mandatory', get_string('participation:character', 'local_syllabus'), [
            1 => get_string('participation:mandatory', 'local_syllabus'),
            0 => get_string('participation:elective', 'local_syllabus'),
        ]);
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
        $participation = $this->_customdata['participation'];
        $subjectid = $participation ? (int) $participation->subjectid : (int) ($data['subjectid'] ?? 0);
        return parent::validation($data, $files) + participation_service::validate(
            $this->_customdata['plan'],
            $subjectid,
            (int) ($data['planlevel'] ?? 0),
            !$participation
        );
    }
}
