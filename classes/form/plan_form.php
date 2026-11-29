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

use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\plan\plan_service;

/**
 * Header of a study plan: code, name, act or document and structure (HU-PLA-01).
 *
 * There is no import of existing plans in the MVP (D-039, CA-PLA-01.6). Custom data: unitid, plan (or null).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class plan_form extends \moodleform {
    /**
     * Fields of the header.
     */
    protected function definition() {
        $mform = $this->_form;
        $plan = $this->_customdata['plan'];
        $mform->addElement('hidden', 'unitid', (int) $this->_customdata['unitid']);
        $mform->setType('unitid', PARAM_INT);
        $mform->addElement('hidden', 'id', $plan ? (int) $plan->id : 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'code', get_string('plan:code', 'local_syllabus'), ['size' => 20]);
        $mform->setType('code', PARAM_TEXT);
        $mform->addRule('code', null, 'required', null, 'client');
        $mform->addElement('text', 'name', get_string('plan:name', 'local_syllabus'), ['size' => 60]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');
        $mform->addElement('text', 'actref', get_string('plan:actref', 'local_syllabus'), ['size' => 60]);
        $mform->setType('actref', PARAM_TEXT);
        $mform->addRule('actref', null, 'required', null, 'client');
        $mform->addHelpButton('actref', 'plan:actref', 'local_syllabus');

        $keep = $plan ? [(int) $plan->structureid] : [];
        $structures = ['' => get_string('choosedots')] + catalog_service::selectable(catalog_service::TYPE_PLANSTRUCTURE, $keep);
        $mform->addElement('select', 'structureid', get_string('plan:structure', 'local_syllabus'), $structures);
        $mform->addRule('structureid', null, 'required', null, 'client');
        $mform->addElement('text', 'levels', get_string('plan:levels', 'local_syllabus'), ['size' => 4]);
        $mform->setType('levels', PARAM_INT);
        $mform->addRule('levels', null, 'required', null, 'client');
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Same validation as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array
     */
    public function validation($data, $files) {
        return parent::validation($data, $files) + plan_service::validate(
            (int) $this->_customdata['unitid'],
            $data,
            $this->_customdata['plan']
        );
    }
}
