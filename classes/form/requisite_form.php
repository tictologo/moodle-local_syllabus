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

use local_syllabus\local\plan\requisite_service;

/**
 * Prerequisite or corequisite of a participation, chosen with a searchable selector (HU-PLA-08, D-019).
 *
 * Custom data: participationid and options (labels of the other participations of the same revision of the plan, keyed
 * by participation id). The selector lists only subjects of this plan (CA-PLA-08.3); the service checks it again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class requisite_form extends \moodleform {
    /**
     * Fields of the requisite.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'participationid', (int) $this->_customdata['participationid']);
        $mform->setType('participationid', PARAM_INT);
        $mform->addElement('select', 'kind', get_string('requisite:kind', 'local_syllabus'), [
            requisite_service::PRE => get_string('requisite:pre', 'local_syllabus'),
            requisite_service::CO => get_string('requisite:co', 'local_syllabus'),
        ]);
        $mform->addElement(
            'autocomplete',
            'requiredid',
            get_string('requisite:required', 'local_syllabus'),
            ['' => ''] + $this->_customdata['options'],
            ['noselectionstring' => get_string('requisite:search', 'local_syllabus')]
        );
        $mform->setType('requiredid', PARAM_INT);
        $mform->addRule('requiredid', null, 'required', null, 'client');
        $mform->addHelpButton('requiredid', 'requisite:required', 'local_syllabus');
        $this->add_action_buttons(true, get_string('requisite:add', 'local_syllabus'));
    }

    /**
     * A subject must be chosen; the service validates the rest (CA-PLA-08.3, 08.4).
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!(int) ($data['requiredid'] ?? 0)) {
            $errors['requiredid'] = get_string('required');
        }
        return $errors;
    }
}
