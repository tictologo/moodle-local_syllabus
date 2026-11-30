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
 * A complementary resource of a delivery: required fields, file or link, condition of use and topics (HU-INS-04).
 *
 * Custom data: deliveryid, id (0 to create), types (catalogue id => name), topics (delivery topic id => «number title»)
 * and fileoptions. The service checks every field again; the form only helps.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_resource_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'deliveryid', $this->_customdata['deliveryid']);
        $mform->setType('deliveryid', PARAM_INT);
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('ins:res:name', 'local_syllabus'), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement(
            'select',
            'typeid',
            get_string('ins:res:type', 'local_syllabus'),
            ['' => get_string('choosedots')] + $this->_customdata['types']
        );
        $mform->setType('typeid', PARAM_INT);
        $mform->addRule('typeid', null, 'required', null, 'client');
        $mform->addElement(
            'filemanager',
            'file',
            get_string('ins:res:file', 'local_syllabus'),
            null,
            $this->_customdata['fileoptions']
        );
        $mform->addElement('text', 'url', get_string('ins:res:url', 'local_syllabus'), ['size' => 60, 'maxlength' => 1333]);
        $mform->setType('url', PARAM_RAW_TRIMMED);
        $mform->addElement('static', 'fileorurl', '', s(get_string('ins:res:fileorurl', 'local_syllabus')));
        $mform->addElement(
            'text',
            'authorship',
            get_string('ins:res:authorship', 'local_syllabus'),
            ['size' => 60, 'maxlength' => 255]
        );
        $mform->setType('authorship', PARAM_TEXT);
        $mform->addRule('authorship', null, 'required', null, 'client');
        $conditions = ['' => get_string('choosedots')];
        foreach (\local_syllabus\local\delivery\resource_service::CONDITIONS as $condition) {
            $conditions[$condition] = get_string('ins:cond:' . $condition, 'local_syllabus');
        }
        $mform->addElement('select', 'usecondition', get_string('ins:res:usecondition', 'local_syllabus'), $conditions);
        $mform->setType('usecondition', PARAM_ALPHA);
        $mform->addRule('usecondition', null, 'required', null, 'client');
        $mform->addElement('static', 'licencenote', '', s(get_string('ins:res:licencenote', 'local_syllabus')));
        $mform->addElement('textarea', 'intention', get_string('ins:res:intention', 'local_syllabus'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('intention', PARAM_TEXT);
        $mform->addRule('intention', null, 'required', null, 'client');
        $mform->addElement('textarea', 'guidance', get_string('ins:res:guidance', 'local_syllabus'), ['rows' => 3, 'cols' => 60]);
        $mform->setType('guidance', PARAM_TEXT);
        $checks = [];
        foreach ($this->_customdata['topics'] as $id => $label) {
            $checks[] = $mform->createElement('advcheckbox', 'topics[' . $id . ']', '', s($label), ['group' => 1], [0, 1]);
        }
        $mform->addGroup(
            $checks,
            'topicsgroup',
            get_string('ins:res:topics', 'local_syllabus'),
            \html_writer::empty_tag('br'),
            false
        );
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Topics chosen, as ids of delivery_topic.
     *
     * @param \stdClass $data Submitted data.
     * @return int[]
     */
    public function chosen_topics(\stdClass $data): array {
        return array_map('intval', array_keys(array_filter((array) ($data->topics ?? []))));
    }
}
