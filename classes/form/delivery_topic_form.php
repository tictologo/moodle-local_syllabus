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
 * Editor of a final topic in three sections: thematic development, context and application (HU-INS-03). The resources,
 * the third section, have their own page.
 *
 * Custom data: id (topic of the delivery), lockversion (version loaded) and editoroptions (of the disciplinary
 * development, with images). Nothing is required to save a partial advance (CA-INS-03.2); the minimums are checked when
 * the topic is marked as developed (CA-INS-06.2).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_topic_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'lockversion', $this->_customdata['lockversion']);
        $mform->setType('lockversion', PARAM_INT);
        $plain = ['maxfiles' => 0, 'context' => \core\context\system::instance()];
        $required = ' ' . get_string('ins:requiredtodevelop', 'local_syllabus');

        $mform->addElement('header', 'devheader', get_string('ins:section:development', 'local_syllabus'));
        $mform->setExpanded('devheader');
        $mform->addElement(
            'editor',
            'development_editor',
            get_string('ins:field:development', 'local_syllabus') . $required,
            ['rows' => 12],
            $this->_customdata['editoroptions']
        );
        $mform->setType('development_editor', PARAM_RAW);

        // Optional section (D-102): only the guiding question is required to mark the topic as developed.
        $mform->addElement('header', 'ctxheader', get_string('ins:section:context', 'local_syllabus'));
        $mform->setExpanded('ctxheader');
        $mform->addElement('editor', 'guidingquestion_editor', get_string('ins:field:guidingquestion', 'local_syllabus')
            . $required, ['rows' => 3], $plain);
        $mform->setType('guidingquestion_editor', PARAM_RAW);
        $mform->addElement(
            'editor',
            'contextualization_editor',
            get_string('ins:field:contextualization', 'local_syllabus'),
            ['rows' => 4],
            $plain
        );
        $mform->setType('contextualization_editor', PARAM_RAW);
        $mform->addElement('editor', 'example_editor', get_string('ins:field:example', 'local_syllabus'), ['rows' => 4], $plain);
        $mform->setType('example_editor', PARAM_RAW);
        $mform->addElement('static', 'applicationnote', '', s(get_string('ins:applicationnote', 'local_syllabus')));
        $mform->addElement(
            'editor',
            'application_editor',
            get_string('ins:field:application', 'local_syllabus'),
            ['rows' => 4],
            $plain
        );
        $mform->setType('application_editor', PARAM_RAW);

        $mform->addElement('header', 'resheader', get_string('ins:section:resources', 'local_syllabus'));
        $mform->setExpanded('resheader');
        $mform->addElement(
            'editor',
            'suggestedres_editor',
            get_string('ins:field:suggestedres', 'local_syllabus'),
            ['rows' => 4],
            $plain
        );
        $mform->setType('suggestedres_editor', PARAM_RAW);
        $mform->addHelpButton('suggestedres_editor', 'ins:field:suggestedres', 'local_syllabus');

        $this->add_action_buttons(true, get_string('ins:savetopic', 'local_syllabus'));
    }
}
