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

/**
 * Form of a catalogue element, for the technical administrator (HU-PRO-07).
 *
 * Custom data: type (catalogue type, rai included), item (record being edited or null).
 * For a RAI the code is fixed once created and the text always produces a new revision (CA-PRO-07.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class catalog_item_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $type = $this->_customdata['type'];
        $item = $this->_customdata['item'];
        $rai = $type === catalog_service::TYPE_RAI;

        $mform->addElement('hidden', 'type', $type);
        $mform->setType('type', PARAM_ALPHA);
        $mform->addElement('hidden', 'id', $item->id ?? 0);
        $mform->setType('id', PARAM_INT);

        if ($rai && $item) {
            $mform->addElement('static', 'codeinfo', get_string('catalog:code', 'local_syllabus'), s($item->code));
            $mform->addElement('static', 'revisioninfo', '', get_string('catalog:newrevision', 'local_syllabus'));
        } else {
            $mform->addElement('text', 'code', get_string('catalog:code', 'local_syllabus'), ['size' => 30, 'maxlength' => 30]);
            $mform->setType('code', PARAM_RAW_TRIMMED);
            $mform->addRule('code', null, 'required', null, 'client');
            $mform->addHelpButton('code', 'catalog:code', 'local_syllabus');
        }
        if (!$rai) {
            $mform->addElement('text', 'name', get_string('catalog:name', 'local_syllabus'), ['size' => 60, 'maxlength' => 255]);
            $mform->setType('name', PARAM_TEXT);
            $mform->addRule('name', null, 'required', null, 'client');
        }
        $label = $rai ? get_string('catalog:raitext', 'local_syllabus') : get_string('description');
        $mform->addElement('textarea', 'description', $label, ['rows' => 4, 'cols' => 60]);
        $mform->setType('description', PARAM_TEXT);
        if ($rai) {
            $mform->addRule('description', null, 'required', null, 'client');
        }
        if ($type === catalog_service::TYPE_PROGRAMTYPE) {
            $mform->addElement('select', 'derivedlevel', get_string('catalog:derivedlevel', 'local_syllabus'), [
                'undergrad' => get_string('level:undergrad', 'local_syllabus'),
                'postgrad' => get_string('level:postgrad', 'local_syllabus'),
            ]);
        }
        $sourcelabel = get_string('catalog:sourcedoc', 'local_syllabus');
        $mform->addElement('text', 'sourcedoc', $sourcelabel, ['size' => 60, 'maxlength' => 255]);
        $mform->setType('sourcedoc', PARAM_TEXT);
        $mform->addHelpButton('sourcedoc', 'catalog:sourcedoc', 'local_syllabus');
        if ($rai) {
            $mform->addRule('sourcedoc', null, 'required', null, 'client');
        }

        $this->add_action_buttons(true, $item ? get_string('savechanges') : get_string('add'));
    }

    /**
     * Server validation: the same rules as the service.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $type = $this->_customdata['type'];
        if ($type !== catalog_service::TYPE_RAI) {
            $errors += catalog_service::validate_item($type, $data, (int) ($this->_customdata['item']->id ?? 0));
        }
        return $errors;
    }
}
