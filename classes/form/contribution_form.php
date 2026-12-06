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
 * RAP of the receiving programme each objective of the adopted revision contributes to (HU-PLA-11).
 *
 * Custom data: participationid, objectives (id => label, already plain text) and raps (revision id => label of an
 * approved RAP of the programme). The server checks again every RAP and objective (CA-PLA-11.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class contribution_form extends \moodleform {
    /**
     * Defines the fields: for each objective, one visible checkbox per approved RAP of the programme (RC-005).
     *
     * The state of each stored contribution (proposed or confirmed) goes beside its checkbox, so the objectives are not
     * listed twice.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'participationid', $this->_customdata['participationid']);
        $mform->setType('participationid', PARAM_INT);
        $states = $this->_customdata['states'] ?? [];
        $number = 0;
        foreach ($this->_customdata['objectives'] as $id => $label) {
            $number++;
            $name = 'obj' . (int) $id;
            $mform->addElement('header', $name . 'header', get_string(
                'contribution:objective',
                'local_syllabus',
                ['number' => $number, 'title' => s($label)]
            ));
            $mform->setExpanded($name . 'header', true);
            if (!$this->_customdata['raps']) {
                $mform->addElement('static', $name . 'none', '', get_string('contribution:norap', 'local_syllabus'));
            }
            foreach ($this->_customdata['raps'] as $raprevid => $raplabel) {
                $state = $states[(int) $id][(int) $raprevid] ?? '';
                $mform->addElement(
                    'advcheckbox',
                    $name . '[' . (int) $raprevid . ']',
                    '',
                    $raplabel . ($state !== '' ? ' · ' . $state : ''),
                    ['group' => 1, 'class' => 'sy-casilla-rap'],
                    [0, 1]
                );
                $mform->setType($name . '[' . (int) $raprevid . ']', PARAM_INT);
            }
        }
        $this->add_action_buttons(true, get_string('contribution:save', 'local_syllabus'));
    }
}
