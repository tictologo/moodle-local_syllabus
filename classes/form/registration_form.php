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

use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\registration;

/**
 * Form of the qualified registration of a programme, recorded as a reference (HU-PRO-06).
 *
 * Dates are picked in the institutional time zone, whatever the time zone of the user (D-036).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class registration_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $dateoptions = ['timezone' => institutional_clock::timezone()->getName(), 'startyear' => 1990, 'stopyear' => 2060];

        $mform->addElement('hidden', 'unitid');
        $mform->setType('unitid', PARAM_INT);
        $mform->addElement('hidden', 'id', 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('static', 'legend', '', get_string('registration:legend', 'local_syllabus'));
        $label = get_string('registration:resolution', 'local_syllabus');
        $mform->addElement('text', 'resolution', $label, ['size' => 30, 'maxlength' => 100]);
        $mform->setType('resolution', PARAM_TEXT);
        $mform->addRule('resolution', null, 'required', null, 'client');
        $label = get_string('registration:resolutiondate', 'local_syllabus');
        $mform->addElement('date_selector', 'resolutiondate', $label, $dateoptions);
        $mform->addElement('date_selector', 'startdate', get_string('registration:startdate', 'local_syllabus'), $dateoptions);
        $mform->addElement('date_selector', 'expirydate', get_string('registration:expirydate', 'local_syllabus'), $dateoptions);
        $states = [];
        foreach (registration::SNIES_STATES as $state) {
            $states[$state] = get_string('sniesstatus:' . $state, 'local_syllabus');
        }
        $mform->addElement('select', 'sniesstatus', get_string('registration:sniesstatus', 'local_syllabus'), $states);
        $label = get_string('registration:degreetitle', 'local_syllabus');
        $mform->addElement('text', 'degreetitle', $label, ['size' => 60, 'maxlength' => 255]);
        $mform->setType('degreetitle', PARAM_TEXT);
        $mform->addElement('textarea', 'notes', get_string('registration:notes', 'local_syllabus'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('notes', PARAM_TEXT);

        $this->add_action_buttons(true, get_string('registration:save', 'local_syllabus'));
    }

    /**
     * Server validation: the same rules as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        return array_merge(parent::validation($data, $files), registration::validate($data));
    }
}
