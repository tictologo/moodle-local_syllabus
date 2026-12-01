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
 * Revision of the syllabus fixed by a request: the current one, or a historic one with an approved delivery and a
 * reason (HU-SOL-02, D-014).
 *
 * Custom data: requestid, lockversion, revisions (id => label, already escaped) and currentid (the current revision, 0 if none).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_revision_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $this->_customdata['requestid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'lockversion', $this->_customdata['lockversion']);
        $mform->setType('lockversion', PARAM_INT);
        $mform->addElement(
            'select',
            'syllabusrevid',
            get_string('sol:revision', 'local_syllabus'),
            $this->_customdata['revisions']
        );
        $mform->setType('syllabusrevid', PARAM_INT);
        $mform->addElement('textarea', 'reason', get_string('sol:revision:reason', 'local_syllabus'), ['rows' => 3]);
        $mform->setType('reason', PARAM_TEXT);
        if (!empty($this->_customdata['currentid'])) {
            // The reason is only for a revision that is not the current one (AG-46).
            $mform->hideIf('reason', 'syllabusrevid', 'eq', (int) $this->_customdata['currentid']);
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}
