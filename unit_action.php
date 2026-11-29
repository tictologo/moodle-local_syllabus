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
 * Archive, reactivate or delete a unit, with confirmation (HU-PRO-05).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\action;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
if (!in_array($do, ['archive', 'reactivate', 'delete'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}

$url = page::setup('/unit_action.php', ['id' => $id, 'do' => $do], get_string('units', 'local_syllabus'));
$target = page::unit_target($id);
page::require_action($do === 'reactivate' ? action::UNIT_REACTIVATE : action::UNIT_MANAGE, $target);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $id], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/unit.php', ['id' => $id]);
$title = get_string('unit:' . $do, 'local_syllabus') . ' · ' . $unit->code;
$PAGE->set_title($title);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, $back);
$PAGE->navbar->add(get_string('unit:' . $do, 'local_syllabus'));

$dependencies = $do === 'delete' ? unit_service::dependencies($id) : [];
if ($dependencies) {
    // With dependencies the unit cannot be deleted: list them and offer to archive (CA-PRO-05.2).
    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($title));
    $names = array_map(fn(string $key): string => get_string('dependency:' . $key, 'local_syllabus'), $dependencies);
    echo $OUTPUT->notification(get_string('error:unithasdependencies', 'local_syllabus', implode(', ', $names)), 'warning', false);
    echo html_writer::div(
        $OUTPUT->single_button(
            new \core\url($url, ['do' => 'archive']),
            get_string('unit:archiveinstead', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ) .
        $OUTPUT->single_button($back, get_string('cancel'), 'get'),
        'sy-acciones'
    );
    echo $OUTPUT->footer();
    exit;
}

$label = $unit->code . ' · ' . $unit->name;
$form = new note_form($url, [
    'hidden' => ['id' => $id, 'do' => $do],
    'message' => html_writer::tag('p', get_string('unit:' . $do . 'confirm', 'local_syllabus', s($label))),
    'label' => $do === 'delete' ? '' : get_string('unit:reason', 'local_syllabus'),
    'required' => $do === 'reactivate',
    'submit' => get_string('unit:' . $do, 'local_syllabus'),
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($do === 'archive') {
            unit_service::archive((int) $USER->id, $id, (string) ($data->note ?? ''));
        } else if ($do === 'reactivate') {
            unit_service::reactivate((int) $USER->id, $id, (string) $data->note);
        } else {
            unit_service::delete((int) $USER->id, $id);
            redirect(
                new \core\url('/local/syllabus/units.php'),
                get_string('unit:deleted', 'local_syllabus', $unit->code),
                null,
                \core\output\notification::NOTIFY_SUCCESS
            );
        }
        redirect($back, get_string('unit:' . $do . 'done', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($title));
$form->display();
echo $OUTPUT->footer();
