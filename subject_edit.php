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
 * Creates a subject in its owner unit or edits its identity (HU-PLA-05, 06).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\subject_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$unitid = optional_param('unitid', 0, PARAM_INT);
$title = get_string($id ? 'subject:edit' : 'subject:new', 'local_syllabus');
$url = page::setup('/subject_edit.php', $id ? ['id' => $id] : ['unitid' => $unitid], $title);
$subject = null;
if ($id) {
    $target = page::require_by_id(action::SUBJECT_MANAGE, target::SUBJECT, $id);
    $subject = subject_service::get($id);
    $unitid = $target->unitid;
} else {
    page::require_unit_action(action::SUBJECT_CREATE, $unitid);
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name, usescredits', MUST_EXIST);
$back = new \core\url('/local/syllabus/subjects.php', ['unitid' => $unitid]);
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add(get_string('subjects', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

$form = new subject_form($url, ['unit' => $unit, 'subject' => $subject]);
if ($subject) {
    $form->set_data((array) $subject);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($subject) {
            subject_service::update((int) $USER->id, $id, (array) $data);
        } else {
            $id = subject_service::create((int) $USER->id, $unitid, (array) $data);
        }
        // Inconsistent dedication, SUI format or a repeated SUI code warn without blocking (D-021, D-069).
        foreach (subject_service::warnings(subject_service::get($id)) as $warning) {
            \core\notification::warning($warning);
        }
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $title));
echo $OUTPUT->notification(get_string('subject:dedicationhelp', 'local_syllabus'), 'info', false);
$form->display();
echo $OUTPUT->footer();
