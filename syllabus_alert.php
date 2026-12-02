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
 * Record that the current revision of a syllabus needs an update, with a reason (RN-CAR-41, CA-CAR-13.4).
 *
 * The revision stays current and nothing else changes; the service checks the permission and the state again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\update_alert;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('updatealert:add', 'local_syllabus');
$url = page::setup('/syllabus_alert.php', ['id' => $id], $title);
page::require_by_id(action::SYLLABUS_ALERT, target::SYLLABUS_REVISION, $id);
$revision = syllabus_service::get_revision($id);
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $id]);
if (!update_alert::writable((int) $revision->subjectid)) {
    // An archived unit or subject only reads: the form is not offered (Codex S16-S19, H8).
    redirect($back, get_string('updatealert:error:archived', 'local_syllabus'), null, \core\output\notification::NOTIFY_ERROR);
}
page::add_subject_crumbs((int) $revision->unitid);
$PAGE->navbar->add(s($revision->code), $back);
$PAGE->navbar->add($title);

$form = new note_form($url, [
    'hidden' => ['id' => $id],
    'message' => html_writer::tag('p', s(get_string('updatealert:help', 'local_syllabus'))),
    'label' => get_string('updatealert:reason', 'local_syllabus'),
    'required' => true,
    'submit' => $title,
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        update_alert::add((int) $USER->id, $id, (string) $data->note);
        redirect($back, get_string('updatealert:saved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s(syllabus_service::label($revision, $revision->code) . ' · ' . $revision->subjectname));
$form->display();
echo $OUTPUT->footer();
