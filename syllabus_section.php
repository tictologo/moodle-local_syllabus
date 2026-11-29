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
 * Fields of single value of one section of a working revision (HU-CAR-02, 03, 06; HU-EVA-01).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\syllabus_section_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$section = required_param('section', PARAM_INT);
if (!isset(syllabus_service::SECTION_FIELDS[$section])) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$key = syllabus_service::sections()[$section];
$title = get_string('syl:section:' . $key, 'local_syllabus');
$url = page::setup('/syllabus_section.php', ['id' => $id, 'section' => $section], $title);
page::require_by_id(action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, $id);
$revision = syllabus_service::get_revision($id);
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $id, 'section' => $section]);
$label = syllabus_service::label($revision, $revision->code);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

$form = new syllabus_section_form($url, [
    'revid' => $id,
    'section' => $section,
    'identification' => $section === 1 ? syllabus_service::identification($id) : null,
]);
$values = [];
foreach (syllabus_service::SECTION_FIELDS[$section] as $field) {
    $values[$field] = $revision->$field;
}
$form->set_data($values);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $received = [];
    foreach (syllabus_service::SECTION_FIELDS[$section] as $field) {
        $received[$field] = $data->$field ?? null;
    }
    try {
        syllabus_service::save_section((int) $USER->id, $id, $section, $received);
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $section . '. ' . $title));
$form->display();
echo $OUTPUT->footer();
