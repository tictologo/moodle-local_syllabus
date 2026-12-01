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

require_once($CFG->libdir . '/formslib.php');

use local_syllabus\local\request\request_service;

/**
 * Grouped request to CREA: subjects of one unit, the type and the common fields (HU-SOL-05).
 *
 * Custom data: unitid, subjects (labels keyed by id). The fields of each subject (scope, inputs, contexts, revision)
 * are completed afterwards, subject by subject.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_group_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $data = $this->_customdata;
        $mform->addElement('hidden', 'unitid', $data['unitid']);
        $mform->setType('unitid', PARAM_INT);

        // A plain multiple list: it works without JavaScript and with the keyboard.
        $subjects = $mform->addElement(
            'select',
            'subjectids',
            get_string('sol:subjects', 'local_syllabus'),
            $data['subjects'],
            ['size' => min(10, max(2, count($data['subjects'])))]
        );
        $subjects->setMultiple(true);
        $mform->setType('subjectids', PARAM_INT);
        $mform->addHelpButton('subjectids', 'sol:group:subjects', 'local_syllabus');

        $types = [];
        foreach (request_service::TYPES as $type) {
            $types[$type] = get_string('sol:type:' . $type, 'local_syllabus');
        }
        $mform->addElement('select', 'interventiontype', get_string('sol:type', 'local_syllabus'), $types);
        $mform->setType('interventiontype', PARAM_ALPHA);
        $mform->addElement('textarea', 'description', get_string('sol:field:description', 'local_syllabus'), ['rows' => 6]);
        $mform->setType('description', PARAM_TEXT);
        $mform->addElement('text', 'duration', get_string('sol:field:duration', 'local_syllabus'), ['maxlength' => 100]);
        $mform->setType('duration', PARAM_TEXT);
        $mform->addElement('textarea', 'population', get_string('sol:field:population', 'local_syllabus'), ['rows' => 3]);
        $mform->setType('population', PARAM_TEXT);
        $mform->addElement('textarea', 'requirements', get_string('sol:field:requirements', 'local_syllabus'), ['rows' => 3]);
        $mform->setType('requirements', PARAM_TEXT);
        $mform->addElement(
            'date_selector',
            'desireddate',
            get_string('sol:field:desireddate', 'local_syllabus'),
            ['optional' => true, 'timezone' => \local_syllabus\local\time\institutional_clock::timezone()->getName()]
        );
        $mform->addElement('static', 'desirednote', '', s(get_string('sol:desireddate:note', 'local_syllabus')));
        $this->add_action_buttons(true, get_string('sol:create', 'local_syllabus'));
    }

    /**
     * At least two subjects, all of them offered.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $chosen = array_intersect(
            array_map('intval', (array) ($data['subjectids'] ?? [])),
            array_keys($this->_customdata['subjects'])
        );
        if (count($chosen) < 2) {
            $errors['subjectids'] = get_string('sol:error:grouptwo', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Values of the common fields for the service, keyed by its field names.
     *
     * @param \stdClass $data Submitted data.
     * @return array
     */
    public function values(\stdClass $data): array {
        $values = [];
        foreach (request_service::REQUEST_FIELDS as $field) {
            if (property_exists($data, $field)) {
                $values[$field] = $data->$field;
            }
        }
        $values['desireddate'] = (int) ($data->desireddate ?? 0);
        return $values;
    }
}
