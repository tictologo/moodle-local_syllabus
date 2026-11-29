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

/**
 * Create or edit a unit (HU-PRO-01, 02, 03, 04, 16).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\unit_form;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$type = optional_param('type', unit_service::TYPE_PROGRAM, PARAM_ALPHA);

$params = $id ? ['id' => $id] : ['type' => $type];
$url = page::setup('/unit_edit.php', $params, get_string('units', 'local_syllabus'));
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));

$unit = null;
$offers = [];
$keep = [];
if ($id) {
    page::require_action(action::UNIT_MANAGE, page::unit_target($id));
    $view = unit_service::describe($id);
    $unit = $view['unit'];
    $type = $unit->unittype;
    $offers = unit_service::load_offers($id);
    foreach (['academicunitid', 'programtypeid', 'adminplaceid', 'continuingcategoryid'] as $field) {
        $keep[] = (int) $unit->$field;
    }
    foreach ($offers as $offer) {
        $keep = array_merge($keep, [$offer['modalityid'], $offer['placeid']], $offer['components']);
    }
    $back = new \core\url('/local/syllabus/unit.php', ['id' => $id]);
} else {
    if (!in_array($type, unit_service::TYPES, true)) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    page::require_action(action::UNIT_CREATE, target::new_unit($type));
    $back = new \core\url('/local/syllabus/units.php');
}
$title = $unit ? get_string('unit:edit', 'local_syllabus', $unit->code) : get_string('unit:new' . $type, 'local_syllabus');
$PAGE->set_title($title);
$PAGE->navbar->add($title);

$form = new unit_form($url, [
    'type' => $type,
    'unit' => $unit,
    'offers' => $offers,
    'keep' => array_values(array_unique(array_filter($keep))),
    'cancode' => !$unit && page::can(action::UNIT_CODE_ASSIGN, target::new_unit($type)),
]);
if ($unit) {
    $form->set_data((array) $unit + unit_form::offers_to($offers));
}

if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $fields = (array) $data;
    unset($fields['id'], $fields['type'], $fields['submitbutton']);
    if ($type === unit_service::TYPE_PROGRAM) {
        $fields['offers'] = unit_form::offers_from($data);
    }
    unset($fields['offermodality'], $fields['offerplace'], $fields['offercomponents'], $fields['offercount']);
    try {
        if ($unit) {
            unit_service::update((int) $USER->id, (int) $unit->id, $fields);
            $unitid = (int) $unit->id;
            $message = get_string('unit:saved', 'local_syllabus');
        } else {
            $unitid = unit_service::create((int) $USER->id, $type, $fields);
            $code = $DB->get_field('local_syllabus_unit', 'code', ['id' => $unitid]);
            $message = get_string('unit:created', 'local_syllabus', $code);
        }
        redirect(
            new \core\url('/local/syllabus/unit.php', ['id' => $unitid]),
            $message,
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        // A rule that changed after the form validated (for example a code taken meanwhile).
        \core\notification::error(implode(' ', $e->errors));
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if ($type === unit_service::TYPE_CONTINUING) {
    echo $OUTPUT->notification(get_string('unit:continuingnotice', 'local_syllabus'), 'info', false);
}
$form->display();
echo $OUTPUT->footer();
