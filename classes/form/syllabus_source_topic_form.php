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
 * Association of a source with a topic, with optional chapters, pages, parts and notes (RN-CAR-27, RN-CAR-28).
 *
 * Custom data: sourceid, topics (labels of the topics of the revision) and relid (association being edited, 0 for new).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_source_topic_form extends \moodleform {
    /**
     * Fields of the association.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'sourceid', (int) $this->_customdata['sourceid']);
        $mform->setType('sourceid', PARAM_INT);
        $mform->addElement('hidden', 'relid', (int) $this->_customdata['relid']);
        $mform->setType('relid', PARAM_INT);
        $topics = ['' => get_string('choosedots')] + $this->_customdata['topics'];
        $mform->addElement('select', 'topicid', get_string('syl:kind:topic', 'local_syllabus'), $topics);
        $mform->addRule('topicid', null, 'required', null, 'client');
        if ($this->_customdata['relid']) {
            $mform->freeze('topicid');
        }
        foreach (['chapters', 'pages', 'parts'] as $field) {
            $mform->addElement('text', $field, get_string('syl:' . $field, 'local_syllabus'), ['size' => 40]);
            $mform->setType($field, PARAM_TEXT);
        }
        $mform->addElement('textarea', 'notes', get_string('syl:notes', 'local_syllabus'), ['rows' => 2, 'cols' => 60]);
        $mform->setType('notes', PARAM_TEXT);
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}
