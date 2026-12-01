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
 * Source of the syllabus of a subject created from another one (HU-CAR-14).
 *
 * Custom data: subjectid and sources (labels of the approved revisions that the user reads, keyed by revision id).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_copy_form extends \moodleform {
    /**
     * Fields of the copy.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'subjectid', (int) $this->_customdata['subjectid']);
        $mform->setType('subjectid', PARAM_INT);
        $mform->addElement('html', \html_writer::tag('p', get_string('syl:copyintro', 'local_syllabus')));
        $mform->addElement(
            'autocomplete',
            'sourcerevid',
            get_string('syl:copysource', 'local_syllabus'),
            ['' => ''] + $this->_customdata['sources'],
            ['noselectionstring' => get_string('syl:copysearch', 'local_syllabus')]
        );
        $mform->setType('sourcerevid', PARAM_INT);
        $mform->addRule('sourcerevid', null, 'required', null, 'client');
        $mform->addHelpButton('sourcerevid', 'syl:copysource', 'local_syllabus');
        $this->add_action_buttons(true, get_string('syl:copy', 'local_syllabus'));
    }

    /**
     * A source must be chosen; the service checks the reading and the state.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        if (!(int) ($data['sourcerevid'] ?? 0)) {
            $errors['sourcerevid'] = get_string('required');
        }
        return $errors;
    }
}
