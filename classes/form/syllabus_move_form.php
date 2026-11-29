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
 * New parent of a topic (RN-CAR-18): the service rejects the topic itself and its descendants.
 *
 * Custom data: itemid and parents (labels keyed by id, 0 for the root).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_move_form extends \moodleform {
    /**
     * Field of the parent.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'do', 'move');
        $mform->setType('do', PARAM_ALPHA);
        $mform->addElement('hidden', 'itemid', (int) $this->_customdata['itemid']);
        $mform->setType('itemid', PARAM_INT);
        $mform->addElement('select', 'parentid', get_string('syl:parent', 'local_syllabus'), $this->_customdata['parents']);
        $mform->setType('parentid', PARAM_INT);
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}
