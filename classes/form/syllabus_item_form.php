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

use local_syllabus\local\syllabus\item_service;

/**
 * A component of a working revision and its links (HU-CAR-03 to 06, HU-EVA-03).
 *
 * The fields depend on the kind. Learning outcomes are only selected from the authorised ones: there is no field to
 * create, edit or rename a RAI, a RAP or a course outcome (CA-CAR-04.1). A strategy comes from the catalogue and links to
 * objectives and, optionally, topics; there is no field to link it to a RAP (D-040, CA-EVA-03.4). Every choice offered is
 * checked again by the service.
 *
 * Custom data: revid, kind, item (being edited or null) and options: catalogue (elements of the catalogue of the kind),
 * outcomes (selectable or selected outcomes), objectives, topics and parents.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class syllabus_item_form extends \moodleform {
    /**
     * Fields of the component.
     */
    protected function definition() {
        $mform = $this->_form;
        $kind = $this->_customdata['kind'];
        $item = $this->_customdata['item'];
        $options = $this->_customdata['options'];
        $mform->addElement('hidden', 'revid', (int) $this->_customdata['revid']);
        $mform->setType('revid', PARAM_INT);
        $mform->addElement('hidden', 'kind', $kind);
        $mform->setType('kind', PARAM_ALPHA);
        $mform->addElement('hidden', 'id', $item ? (int) $item->id : 0);
        $mform->setType('id', PARAM_INT);
        $choose = ['' => get_string('choosedots')];
        $multiple = ['multiple' => true, 'noselectionstring' => get_string('syl:nolinks', 'local_syllabus')];

        if ($kind === item_service::OUTCOME) {
            $mform->addElement(
                'select',
                'outcomerevid',
                get_string('syl:outcome', 'local_syllabus'),
                $choose + $options['outcomes']
            );
            $mform->addRule('outcomerevid', null, 'required', null, 'client');
            $mform->addHelpButton('outcomerevid', 'syl:outcome', 'local_syllabus');
            $this->add_action_buttons(true, get_string('savechanges'));
            return;
        }
        if (in_array($kind, [item_service::OBJECTIVE, item_service::COMPETENCE, item_service::TOPIC], true)) {
            $mform->addElement(
                'textarea',
                'title',
                get_string('syl:title:' . $kind, 'local_syllabus'),
                ['rows' => 3, 'cols' => 80]
            );
            $mform->setType('title', PARAM_TEXT);
            $mform->addRule('title', null, 'required', null, 'client');
        }
        switch ($kind) {
            case item_service::OBJECTIVE:
                $mform->addElement('select', 'objectivetype', get_string('syl:objectivetype', 'local_syllabus'), $choose + [
                    item_service::ESSENTIAL => get_string('syl:essential', 'local_syllabus'),
                    item_service::TRANSVERSAL => get_string('syl:transversal', 'local_syllabus'),
                ]);
                $mform->addRule('objectivetype', null, 'required', null, 'client');
                $levels = [];
                foreach (item_service::COGNITIVE_LEVELS as $level) {
                    $levels[$level] = get_string('syl:level:' . $level, 'local_syllabus');
                }
                $mform->addElement(
                    'select',
                    'cognitivelevel',
                    get_string('syl:cognitivelevel', 'local_syllabus'),
                    $choose + $levels
                );
                $mform->addHelpButton('cognitivelevel', 'syl:cognitivelevel', 'local_syllabus');
                break;
            case item_service::COMPETENCE:
            case item_service::STRATEGY:
                $label = get_string('syl:catalog:' . $kind, 'local_syllabus');
                $mform->addElement('select', 'catalogitemid', $label, $choose + $options['catalogue']);
                $mform->addRule('catalogitemid', null, 'required', null, 'client');
                if ($kind === item_service::STRATEGY) {
                    $mform->addElement(
                        'textarea',
                        'description',
                        get_string('syl:strategynote', 'local_syllabus'),
                        ['rows' => 3, 'cols' => 80]
                    );
                    $mform->setType('description', PARAM_TEXT);
                }
                break;
            case item_service::TOPIC:
                if (!$item) {
                    $mform->addElement('select', 'parentid', get_string('syl:parent', 'local_syllabus'), $options['parents']);
                    $mform->setType('parentid', PARAM_INT);
                }
                break;
            case item_service::SOURCE:
                $mform->addElement(
                    'textarea',
                    'description',
                    get_string('syl:citation', 'local_syllabus'),
                    ['rows' => 3, 'cols' => 80]
                );
                $mform->setType('description', PARAM_TEXT);
                $mform->addRule('description', null, 'required', null, 'client');
                $mform->addElement('select', 'classification', get_string('syl:classification', 'local_syllabus'), $choose + [
                    item_service::BASIC => get_string('syl:basic', 'local_syllabus'),
                    item_service::COMPLEMENTARY => get_string('syl:complementary', 'local_syllabus'),
                ]);
                $mform->addRule('classification', null, 'required', null, 'client');
                $mform->addElement('text', 'url', get_string('syl:url', 'local_syllabus'), ['size' => 60]);
                $mform->setType('url', PARAM_RAW_TRIMMED);
                break;
        }
        foreach (item_service::LINKS[$kind] ?? [] as $link => $relation) {
            $choices = $options[$link] ?? [];
            $mform->addElement(
                'autocomplete',
                'link_' . $link,
                get_string('syl:link:' . $link, 'local_syllabus'),
                $choices,
                $multiple
            );
            $mform->setType('link_' . $link, PARAM_INT);
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }
}
