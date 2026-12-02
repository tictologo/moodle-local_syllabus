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

use local_syllabus\local\time\institutional_clock;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * One academic supervisor for several concrete units (HU-PRO-13, D-036).
 *
 * Only active units are offered (CA-PRO-13.4); «every existing unit» marks the units of the moment, never the future
 * ones (CA-PRO-13.2). The service validates again whatever is sent.
 *
 * Custom data: candidates (labels by user id) and units (labels of the active units by id).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class supervisor_bulk_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;

        // Registered before the button exists, so the search skips the client validation (AG-33).
        $mform->registerNoSubmitButton('dosearch');
        $search = [
            $mform->createElement('text', 'search', get_string('assignment:search', 'local_syllabus'), [
                'size' => 30,
                'aria-label' => get_string('assignment:search', 'local_syllabus'),
            ]),
            $mform->createElement('submit', 'dosearch', get_string('search')),
        ];
        $mform->addGroup($search, 'searchgroup', get_string('assignment:search', 'local_syllabus'), ' ', false);
        $mform->setType('search', PARAM_TEXT);
        $mform->addHelpButton('searchgroup', 'assignment:search', 'local_syllabus');

        $mform->addElement(
            'select',
            'userids',
            get_string('assignment:person', 'local_syllabus'),
            $this->_customdata['candidates']
        );
        $mform->setType('userids', PARAM_INT);
        $mform->addRule('userids', null, 'required', null, 'client');

        $units = $mform->addElement(
            'select',
            'unitids',
            get_string('supervisors:units', 'local_syllabus'),
            $this->_customdata['units'],
            // As tall as the units offered, up to ten (AG-53).
            ['size' => min(10, max(2, count($this->_customdata['units'])))]
        );
        $units->setMultiple(true);
        $mform->setType('unitids', PARAM_INT);
        $mform->addHelpButton('unitids', 'supervisors:units', 'local_syllabus');
        $mform->addElement('advcheckbox', 'allunits', '', get_string('supervisors:allunits', 'local_syllabus'));
        // The box «Every existing unit» replaces the list, so the list is off while it is checked (AG-53).
        $mform->disabledIf('unitids', 'allunits', 'checked');

        // Dates in the institutional time zone (D-036, CA-EQU-06.3); a supervisor may have an open end.
        $timezone = institutional_clock::timezone()->getName();
        $mform->addElement(
            'date_selector',
            'timestart',
            get_string('assignment:timestart', 'local_syllabus'),
            ['timezone' => $timezone]
        );
        $mform->addElement(
            'date_selector',
            'timeend',
            get_string('assignment:timeend', 'local_syllabus'),
            ['timezone' => $timezone, 'optional' => true]
        );
        $mform->addElement('static', 'timezonenote', '', s(get_string(
            'assignment:timezonenote',
            'local_syllabus',
            institutional_clock::label()
        )));
        $this->add_action_buttons(true, get_string('assignment:confirm', 'local_syllabus'));
    }

    /**
     * Requires some unit, by the list or by «every existing unit».
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (empty($data['allunits']) && empty($data['unitids'])) {
            $errors['unitids'] = get_string('supervisors:error:units', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Data of the form as the service expects it: «every existing unit» becomes the units offered now.
     *
     * @param \stdClass $data Submitted data.
     * @param int[] $offered Ids of the active units offered.
     * @return array
     */
    public static function to_service(\stdClass $data, array $offered): array {
        return [
            'userids' => array_filter([(int) ($data->userids ?? 0)]),
            'unitids' => !empty($data->allunits) ? array_values($offered) : array_map('intval', (array) ($data->unitids ?? [])),
            'timestart' => (int) ($data->timestart ?? 0),
            'timeend' => (int) ($data->timeend ?? 0),
        ];
    }
}
