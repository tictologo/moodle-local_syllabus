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

use local_syllabus\local\unit\category_link;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Link of a unit with a Moodle category for a purpose (HU-PRO-14).
 *
 * Custom data: categories (id => path).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class unit_category_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'unitid');
        $mform->setType('unitid', PARAM_INT);
        $purposes = [];
        foreach (category_link::PURPOSES as $purpose) {
            $purposes[$purpose] = get_string('unitcat:purpose:' . $purpose, 'local_syllabus');
        }
        $mform->addElement('select', 'purpose', get_string('unitcat:purpose', 'local_syllabus'), $purposes);
        $mform->setType('purpose', PARAM_ALPHA);
        $mform->addElement('select', 'categoryid', get_string('category'), $this->_customdata['categories']);
        $mform->setType('categoryid', PARAM_INT);
        $mform->addElement('static', 'unitcatnote', '', get_string('unitcat:note', 'local_syllabus'));
        $this->add_action_buttons(true, get_string('unitcat:save', 'local_syllabus'));
    }
}
