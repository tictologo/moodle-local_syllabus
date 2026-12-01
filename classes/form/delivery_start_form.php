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
 * Start of a delivery of inputs on the current revision: full or partial scope with its final topics (HU-INS-01).
 *
 * Custom data: subjectid, revid (the current revision), revision (its label) and topics (id => «number title»).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_start_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'subjectid', $this->_customdata['subjectid']);
        $mform->setType('subjectid', PARAM_INT);
        $mform->addElement('hidden', 'revid', $this->_customdata['revid']);
        $mform->setType('revid', PARAM_INT);
        $mform->addElement('static', 'revision', get_string('ins:revision', 'local_syllabus'), s($this->_customdata['revision']));
        $scopes = [];
        foreach (['full', 'partial'] as $scope) {
            $scopes[] = $mform->createElement(
                'radio',
                'scope',
                '',
                get_string('ins:scopechoice:' . $scope, 'local_syllabus'),
                $scope
            );
        }
        $mform->addGroup($scopes, 'scopegroup', get_string('ins:scope', 'local_syllabus'), ' ', false);
        $mform->setDefault('scope', 'full');
        $mform->setType('scope', PARAM_ALPHA);
        $checks = [];
        foreach ($this->_customdata['topics'] as $topicid => $label) {
            $checks[] = $mform->createElement('advcheckbox', 'topics[' . $topicid . ']', '', s($label), ['group' => 1], [0, 1]);
        }
        $mform->addGroup(
            $checks,
            'topicsgroup',
            get_string('ins:scope:topics', 'local_syllabus'),
            \html_writer::empty_tag('br'),
            false
        );
        $mform->hideIf('topicsgroup', 'scope', 'neq', 'partial');
        $mform->addElement('static', 'scopenote', '', s(get_string('ins:scopefullnote', 'local_syllabus')));
        $mform->hideIf('scopenote', 'scope', 'neq', 'partial');
        $mform->addElement('static', 'structure', '', s(get_string('ins:structurenote', 'local_syllabus')));
        $this->add_action_buttons(true, get_string('ins:start', 'local_syllabus'));
    }

    /**
     * Topics chosen, as ids.
     *
     * @param \stdClass $data Submitted data.
     * @return int[]
     */
    public function chosen_topics(\stdClass $data): array {
        return array_map('intval', array_keys(array_filter((array) ($data->topics ?? []))));
    }
}
