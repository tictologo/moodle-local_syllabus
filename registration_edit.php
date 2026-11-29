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
 * Record or correct the qualified registration of a programme (HU-PRO-06).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\registration_form;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);

$url = page::setup('/registration_edit.php', ['unitid' => $unitid, 'id' => $id], get_string('registration', 'local_syllabus'));
$target = page::require_unit_action(action::UNIT_MANAGE, $unitid);
if ($target->unittype !== unit_service::TYPE_PROGRAM) {
    throw new \moodle_exception('error:programonly', 'local_syllabus');
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/unit.php', ['id' => $unitid, 'tab' => 'registration']);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, $back);
$PAGE->navbar->add(get_string('registration', 'local_syllabus'));

$form = new registration_form($url);
$data = ['unitid' => $unitid, 'id' => $id];
if ($id) {
    $record = $DB->get_record('local_syllabus_registration', ['id' => $id, 'unitid' => $unitid]);
    if (!$record) {
        permission_service::deny_not_found((int) $USER->id, action::UNIT_MANAGE, 'registration', $id, ['unitid' => $unitid]);
    }
    $data += (array) $record;
}
$form->set_data($data);

if ($form->is_cancelled()) {
    redirect($back);
}
if ($submitted = $form->get_data()) {
    try {
        unit_service::save_registration((int) $USER->id, $unitid, (array) $submitted, $id);
        redirect($back, get_string('registration:saved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name));
$form->display();
echo $OUTPUT->footer();
