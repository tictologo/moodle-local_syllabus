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
use local_syllabus\local\unit\unit_service;

/**
 * Form of a unit: programme, department or continuing programme (HU-PRO-01, 02, 04, 16).
 *
 * The form shows only the fields of the chosen type (D-042, D-055); the service validates again on the
 * server whatever arrives. There is no editable level: it derives from the type of programme (D-037).
 *
 * Custom data: type (unit type), unit (record being edited or null), cancode (manual code allowed),
 * keep (catalogue ids already referenced by field, offered even if archived).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class unit_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $type = $this->_customdata['type'];
        $unit = $this->_customdata['unit'];
        $keep = $this->_customdata['keep'] ?? [];
        $choose = [0 => get_string('choosedots')];

        $mform->addElement('hidden', 'type', $type);
        $mform->setType('type', PARAM_ALPHA);
        $mform->addElement('hidden', 'id', $unit->id ?? 0);
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('unit:name', 'local_syllabus'), ['size' => 60, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);
        $mform->addRule('name', null, 'required', null, 'client');

        if ($type === unit_service::TYPE_PROGRAM) {
            $mform->addElement('text', 'snies', get_string('unit:snies', 'local_syllabus'), ['size' => 20, 'maxlength' => 20]);
            $mform->setType('snies', PARAM_ALPHANUM);
            $mform->addRule('snies', null, 'required', null, 'client');
            if ($unit) {
                $mform->addElement('text', 'reason', get_string('unit:sniesreason', 'local_syllabus'), ['size' => 60]);
                $mform->setType('reason', PARAM_TEXT);
                $mform->addHelpButton('reason', 'unit:sniesreason', 'local_syllabus');
            }
        }

        $mform->addElement(
            'select',
            'academicunitid',
            get_string('unit:academicunit', 'local_syllabus'),
            $choose + catalog_service::selectable(catalog_service::TYPE_ACADEMICUNIT, $keep['academicunitid'] ?? [])
        );
        $mform->addRule('academicunitid', null, 'required', null, 'client');

        if ($type === unit_service::TYPE_PROGRAM) {
            $mform->addElement(
                'select',
                'programtypeid',
                get_string('unit:programtype', 'local_syllabus'),
                $choose + catalog_service::selectable(catalog_service::TYPE_PROGRAMTYPE, $keep['programtypeid'] ?? [])
            );
            $mform->addRule('programtypeid', null, 'required', null, 'client');
            $mform->addHelpButton('programtypeid', 'unit:programtype', 'local_syllabus');
        }
        if ($type === unit_service::TYPE_CONTINUING) {
            $mform->addElement(
                'select',
                'continuingcategoryid',
                get_string('unit:continuingcategory', 'local_syllabus'),
                $choose + catalog_service::selectable(catalog_service::TYPE_CONTINUINGCATEGORY, $keep['continuingcategoryid'] ?? [])
            );
        }
        if ($type !== unit_service::TYPE_DEPARTMENT) {
            $mform->addElement(
                'select',
                'adminplaceid',
                get_string('unit:adminplace', 'local_syllabus'),
                $choose + catalog_service::selectable(catalog_service::TYPE_PLACE, $keep['adminplaceid'] ?? [])
            );
            $mform->addRule('adminplaceid', null, 'required', null, 'client');
            $mform->addHelpButton('adminplaceid', 'unit:adminplace', 'local_syllabus');
        } else {
            $mform->addElement(
                'static',
                'centralcampus',
                get_string('unit:adminplace', 'local_syllabus'),
                get_string('unit:centralcampus', 'local_syllabus')
            );
        }
        if ($type === unit_service::TYPE_CONTINUING) {
            $mform->addElement('textarea', 'description', get_string('description'), ['rows' => 4, 'cols' => 60]);
            $mform->setType('description', PARAM_TEXT);
        }

        if ($type === unit_service::TYPE_PROGRAM) {
            $this->define_offers($keep);
        }

        if ($unit) {
            $mform->addElement('static', 'codeinfo', get_string('unit:code', 'local_syllabus'), s($unit->code));
        } else if (!empty($this->_customdata['cancode'])) {
            $mform->addElement('text', 'code', get_string('unit:manualcode', 'local_syllabus'), ['size' => 3, 'maxlength' => 3]);
            $mform->setType('code', PARAM_ALPHANUM);
            $mform->addHelpButton('code', 'unit:manualcode', 'local_syllabus');
        } else {
            $mform->addElement(
                'static',
                'codeinfo',
                get_string('unit:code', 'local_syllabus'),
                get_string('unit:codeautomatic', 'local_syllabus')
            );
        }

        $this->add_action_buttons(true, $unit ? get_string('savechanges') : get_string('unit:create', 'local_syllabus'));
    }

    /**
     * Repeated offers: modality, place of development and, for a hybrid modality, the modalities it combines.
     *
     * @param array $keep Catalogue ids already referenced, by field (unit_service::referenced_items()).
     */
    private function define_offers(array $keep): void {
        $mform = $this->_form;
        $modalities = catalog_service::selectable(catalog_service::TYPE_MODALITY, $keep['offermodality'] ?? []);
        $places = [0 => get_string('unit:noplace', 'local_syllabus')]
            + catalog_service::selectable(catalog_service::TYPE_PLACE, $keep['offerplace'] ?? []);
        $hybridid = self::hybrid_id();

        $mform->addElement('header', 'offersheader', get_string('unit:offers', 'local_syllabus'));
        $mform->addElement('static', 'offers', '', get_string('unit:offers_help', 'local_syllabus'));

        $elements = [
            $mform->createElement(
                'select',
                'offermodality',
                get_string('unit:modality', 'local_syllabus'),
                [0 => get_string('choosedots')] + $modalities
            ),
            $mform->createElement('select', 'offerplace', get_string('unit:place', 'local_syllabus'), $places),
            $mform->createElement(
                'select',
                'offercomponents',
                get_string('unit:components', 'local_syllabus'),
                $modalities,
                ['multiple' => 'multiple', 'size' => 3]
            ),
        ];
        $options = [
            'offermodality' => ['type' => PARAM_INT],
            'offerplace' => ['type' => PARAM_INT],
            'offercomponents' => ['type' => PARAM_INT, 'hideif' => ['offermodality', 'neq', $hybridid]],
        ];
        // Moodle builds as many rows as the request says before checking the form: the number is bounded first.
        foreach (['_POST', '_GET'] as $source) {
            if (isset($GLOBALS[$source]['offercount']) && (int) $GLOBALS[$source]['offercount'] > unit_service::MAX_OFFERS) {
                $GLOBALS[$source]['offercount'] = unit_service::MAX_OFFERS;
            }
        }
        $count = max(2, min(unit_service::MAX_OFFERS, count($this->_customdata['offers'] ?? []) + 1));
        $this->repeat_elements(
            $elements,
            $count,
            $options,
            'offercount',
            'offeradd',
            1,
            get_string('unit:addoffer', 'local_syllabus'),
            true
        );
    }

    /**
     * Offers as the service expects them, from the repeated fields.
     *
     * @param \stdClass $data Submitted data.
     * @return array<int, array{modalityid: int, placeid: int, components: int[]}>
     */
    public static function offers_from(\stdClass $data): array {
        $hybridid = self::hybrid_id();
        $offers = [];
        foreach ((array) ($data->offermodality ?? []) as $i => $modalityid) {
            if ((int) $modalityid === 0) {
                continue;
            }
            // Components hidden by a change of modality are not sent: only the hybrid one records them.
            $components = (int) $modalityid === $hybridid ? (array) ($data->offercomponents[$i] ?? []) : [];
            $offers[] = [
                'modalityid' => (int) $modalityid,
                'placeid' => (int) ($data->offerplace[$i] ?? 0),
                'components' => array_map('intval', $components),
            ];
        }
        return $offers;
    }

    /**
     * Id of the hybrid modality, 0 if the catalogue does not have it.
     *
     * @return int
     */
    private static function hybrid_id(): int {
        foreach (catalog_service::list_items(catalog_service::TYPE_MODALITY) as $item) {
            if ($item->code === catalog_service::MODALITY_HYBRID) {
                return (int) $item->id;
            }
        }
        return 0;
    }

    /**
     * Repeated fields from the offers of a programme, to fill the form.
     *
     * @param array $offers Offers from unit_service::load_offers().
     * @return array
     */
    public static function offers_to(array $offers): array {
        $data = ['offermodality' => [], 'offerplace' => [], 'offercomponents' => []];
        foreach (array_values($offers) as $i => $offer) {
            $data['offermodality'][$i] = $offer['modalityid'];
            $data['offerplace'][$i] = $offer['placeid'];
            $data['offercomponents'][$i] = $offer['components'];
        }
        return $data;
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
        $fields = $data;
        if ($this->_customdata['type'] === unit_service::TYPE_PROGRAM) {
            $fields['offers'] = self::offers_from((object) $data);
        }
        foreach (unit_service::validate($this->_customdata['type'], $fields, $this->_customdata['unit']) as $field => $message) {
            $errors[$field] = $message;
        }
        return $errors;
    }
}
