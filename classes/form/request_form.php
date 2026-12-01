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
 * Fields of a request to CREA (HU-SOL-01, 03): type of intervention on creation, and the fields that the academic lead
 * writes. The identification comes from the records and is shown, never edited (CA-SOL-01.1, RN-SOL-24).
 *
 * Custom data: subjectid, requestid (0 to create), type (fixed once created), identification (label => value, already
 * escaped), topics (logical key => «number title») and lockversion.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $data = $this->_customdata;
        $mform->addElement('hidden', 'subjectid', $data['subjectid']);
        $mform->setType('subjectid', PARAM_INT);
        $mform->addElement('hidden', 'id', $data['requestid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'lockversion', $data['lockversion']);
        $mform->setType('lockversion', PARAM_INT);

        $mform->addElement('header', 'identificationhdr', get_string('sol:identification', 'local_syllabus'));
        foreach ($data['identification'] as $label => $value) {
            $mform->addElement('static', 'id_' . md5($label), s($label), $value);
        }

        $mform->addElement('header', 'requesthdr', get_string('sol:title', 'local_syllabus'));
        if (!$data['requestid']) {
            $types = [];
            foreach (\local_syllabus\local\request\request_service::TYPES as $type) {
                $types[$type] = get_string('sol:type:' . $type, 'local_syllabus');
            }
            $mform->addElement('select', 'interventiontype', get_string('sol:type', 'local_syllabus'), $types);
            $mform->setType('interventiontype', PARAM_ALPHA);
        } else {
            $mform->addElement(
                'static',
                'typelabel',
                get_string('sol:type', 'local_syllabus'),
                s(get_string('sol:type:' . $data['type'], 'local_syllabus'))
            );
            $mform->addElement('hidden', 'interventiontype', $data['type']);
            $mform->setType('interventiontype', PARAM_ALPHA);
        }
        foreach (['description' => 6, 'scope' => 4] as $field => $rows) {
            $mform->addElement('textarea', $field, get_string('sol:field:' . $field, 'local_syllabus'), ['rows' => $rows]);
            $mform->setType($field, PARAM_TEXT);
        }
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

        $mform->addElement('header', 'inputshdr', get_string('sol:check:inputs', 'local_syllabus'));
        $mform->addElement('advcheckbox', 'disciplinary', get_string('sol:field:disciplinary', 'local_syllabus'));
        $mform->hideIf('disciplinary', 'interventiontype', 'in', ['full', 'redesign', 'technical', 'reuse']);
        if ($data['topics']) {
            $mform->addElement(
                'autocomplete',
                'topics',
                get_string('sol:field:topics', 'local_syllabus'),
                $data['topics'],
                ['multiple' => true]
            );
            $mform->setType('topics', PARAM_ALPHANUMEXT);
            $mform->hideIf('topics', 'disciplinary', 'notchecked');
        }
        $mform->addElement('advcheckbox', 'nonewinputs', get_string('sol:field:nonewinputs', 'local_syllabus'));
        $mform->hideIf('nonewinputs', 'interventiontype', 'in', ['full', 'redesign']);
        $mform->addElement(
            'textarea',
            'nonewinputsjust',
            get_string('sol:field:nonewinputsjust', 'local_syllabus'),
            ['rows' => 3]
        );
        $mform->setType('nonewinputsjust', PARAM_TEXT);
        $mform->hideIf('nonewinputsjust', 'nonewinputs', 'notchecked');
        $mform->addElement('textarea', 'material', get_string('sol:field:material', 'local_syllabus'), ['rows' => 3]);
        $mform->setType('material', PARAM_TEXT);
        $mform->hideIf('material', 'interventiontype', 'in', ['full', 'redesign']);
        $mform->addElement('textarea', 'adaptations', get_string('sol:field:adaptations', 'local_syllabus'), ['rows' => 3]);
        $mform->setType('adaptations', PARAM_TEXT);
        $mform->hideIf('adaptations', 'interventiontype', 'neq', 'reuse');

        $this->add_action_buttons(true, get_string(
            $data['requestid'] ? 'savechanges' : 'sol:create',
            $data['requestid'] ? 'moodle' : 'local_syllabus'
        ));
    }

    /**
     * Values for the service, keyed by its field names.
     *
     * @param \stdClass $data Submitted data.
     * @return array
     */
    public function values(\stdClass $data): array {
        $values = [];
        foreach (
            array_merge(
                \local_syllabus\local\request\request_service::REQUEST_FIELDS,
                \local_syllabus\local\request\request_service::ITEM_FIELDS
            ) as $field
        ) {
            if (property_exists($data, $field)) {
                $values[$field] = $data->$field;
            }
        }
        $values['desireddate'] = (int) ($data->desireddate ?? 0);
        if (!property_exists($data, 'topics')) {
            $values['topics'] = [];
        }
        return $values;
    }
}
