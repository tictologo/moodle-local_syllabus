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
 * Requests to CREA of a subject, with the progress of their checklist (HU-SOL-01, CA-SOL-01.9, D-062).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\checklist;
use local_syllabus\local\request\request_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = required_param('subjectid', PARAM_INT);
$title = get_string('sol:title', 'local_syllabus');
$url = page::setup('/requests.php', ['subjectid' => $subjectid], $title);
$target = page::require_by_id(action::SUBJECT_VIEW, target::SUBJECT, $subjectid);
$subject = subject_service::get($subjectid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $subject->unitid], 'id, code, name', MUST_EXIST);
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/subjects.php', ['unitid' => $unit->id]));
$PAGE->navbar->add(s($subject->code) . ' · ' . $title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
$readable = new target(target::REQUEST, 0, $target->unitid, $target->unittype, $subjectid, 0, request_service::DRAFT);
$canread = page::can(action::REQUEST_VIEW, $readable);
if (page::can(action::REQUEST_CREATE, $target)) {
    $syllabus = syllabus_service::for_subject($subjectid);
    $current = $syllabus && (int) $syllabus->currentrevid ? syllabus_service::get_revision((int) $syllabus->currentrevid) : null;
    $active = $current ? request_service::active_for($subjectid, (string) $current->letter) : null;
    if ($active) {
        // One active request per subject and version: it is resumed, never doubled (CA-SOL-06.13).
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/request.php', ['id' => $active->requestid]),
            get_string('sol:resume', 'local_syllabus', $active->code),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ), 'sy-acciones mb-3');
    } else {
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/request_edit.php', ['subjectid' => $subjectid]),
            get_string('sol:new', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ), 'sy-acciones mb-3');
    }
} else if (!$canread) {
    // A receiving programme reads the subject through its plan but never requests it (D-001, D-012, CA-SOL-01.6).
    echo $OUTPUT->notification(get_string('sol:owner', 'local_syllabus', format_string($unit->name)), 'info', false);
}
$requests = $canread ? request_service::for_subject($subjectid) : [];
if (!$requests) {
    if ($canread) {
        echo $OUTPUT->notification(get_string('sol:none', 'local_syllabus'), 'info', false);
    }
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->caption = $title;
$table->head = [
    get_string('sol:code', 'local_syllabus'),
    get_string('sol:type', 'local_syllabus'),
    get_string('status'),
    get_string('sol:checklist', 'local_syllabus'),
    get_string('actions'),
];
foreach ($requests as $request) {
    $variant = in_array($request->status, [request_service::SENT, request_service::ADMITTED], true) ? 'success'
        : ($request->status === request_service::CANCELLED ? 'secondary' : 'warning');
    $progress = '—';
    if (in_array($request->status, [request_service::DRAFT, request_service::RETURNED], true)) {
        // The value comes from the checklist computed now, the one the submission uses (RN-SOL-11, D-062 f).
        [$met, $total, $percent] = checklist::progress(checklist::evaluate((int) $request->id));
        $text = get_string('sol:progress:value', 'local_syllabus', (object) ['met' => $met, 'total' => $total]);
        $progress = html_writer::div(
            html_writer::div('', 'progress-bar', ['style' => 'width: ' . $percent . '%']),
            'progress sy-progreso',
            ['role' => 'progressbar', 'aria-valuenow' => $percent, 'aria-valuemin' => 0, 'aria-valuemax' => 100,
                'aria-label' => $text]
        ) . html_writer::span($text . ' (' . $percent . ' %)', 'small');
    }
    $table->data[] = [
        s($request->code),
        s(get_string('sol:type:' . $request->interventiontype, 'local_syllabus')),
        page::badge(get_string('sol:status:' . $request->status, 'local_syllabus'), $variant),
        $progress,
        page::row_action(
            new \core\url('/local/syllabus/request.php', ['id' => $request->id]),
            'i/abrir',
            get_string('sol:open', 'local_syllabus', $request->code)
        ),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
