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
 * Archives a subject with a reason or deletes one without curricular history (HU-PLA-15).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
if (!in_array($do, ['archive', 'delete'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$url = page::setup('/subject_action.php', ['id' => $id, 'do' => $do], get_string('subjects', 'local_syllabus'));
$target = page::require_by_id(action::SUBJECT_MANAGE, target::SUBJECT, $id);
$subject = subject_service::get($id);
$back = new \core\url('/local/syllabus/subjects.php', ['unitid' => $target->unitid]);
$title = $do === 'archive' ? get_string('subject:archive', 'local_syllabus') : get_string('delete');
$PAGE->set_title($title . ' · ' . $subject->code);
$PAGE->navbar->add(get_string('subjects', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

if ($do === 'delete' && subject_service::has_curricular_history($id)) {
    // With history the subject is only archived (CA-PLA-15.1).
    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name));
    echo $OUTPUT->notification(get_string('error:subjectdeletehistory', 'local_syllabus'), 'warning', false);
    echo html_writer::div(
        $OUTPUT->single_button(new \core\url($url, ['do' => 'archive']), get_string('subject:archive', 'local_syllabus'), 'get', [
            'type' => \core\output\single_button::BUTTON_PRIMARY,
        ]) . $OUTPUT->single_button($back, get_string('cancel'), 'get'),
        'sy-acciones'
    );
    echo $OUTPUT->footer();
    exit;
}

$label = $subject->code . ' · ' . $subject->name;
$form = new note_form($url, [
    'hidden' => ['id' => $id, 'do' => $do],
    'message' => html_writer::tag('p', get_string('subject:' . $do . 'confirm', 'local_syllabus', s($label))),
    'label' => $do === 'archive' ? get_string('subject:reason', 'local_syllabus') : '',
    'required' => $do === 'archive',
    'submit' => $title,
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($do === 'archive') {
            subject_service::archive((int) $USER->id, $id, (string) $data->note);
        } else {
            subject_service::delete((int) $USER->id, $id);
        }
        $done = get_string('subject:' . $do . 'done', 'local_syllabus', s($subject->code));
        redirect($back, $done, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label));
$form->display();
echo $OUTPUT->footer();
