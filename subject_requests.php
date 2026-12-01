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
 * Requests for a new subject that a programme sent to a department or that a department received (HU-PLA-10, D-011).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\form\subject_request_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_request_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$new = optional_param('new', 0, PARAM_BOOL);
$reject = optional_param('reject', 0, PARAM_INT);
$title = get_string('subjectrequests', 'local_syllabus');
$params = ['unitid' => $unitid] + ($new ? ['new' => 1] : []) + ($reject ? ['reject' => $reject] : []);
$url = page::setup('/subject_requests.php', $params, $title);
$unittarget = page::require_unit_action(action::UNIT_VIEW, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name, unittype', MUST_EXIST);
$back = new \core\url('/local/syllabus/subject_requests.php', ['unitid' => $unitid]);
page::add_subject_crumbs($unitid);
$PAGE->navbar->add($title, $back);

// The buttons are a guide only: the service checks the permission and the state again.
$newtarget = new target(subject_request_service::ENTITY, 0, $unitid, $unittarget->unittype, 0, 0, $unittarget->status);
$cancreate = page::can(action::SUBJECTREQUEST_CREATE, $newtarget);

$form = null;
if ($new && $cancreate) {
    $form = new subject_request_form($url, [
        'unit' => $unit,
        'departments' => subject_request_service::departments(),
        'origins' => subject_request_service::origins(),
    ]);
    if ($form->is_cancelled()) {
        redirect($back);
    }
    if ($data = $form->get_data()) {
        try {
            subject_request_service::create((int) $USER->id, $unitid, (array) $data);
            redirect($back, get_string('subjectrequest:sent', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (validation_exception $e) {
            \core\notification::error(implode(' ', $e->errors));
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
} else if ($reject) {
    // The form is offered only for a request of this department that the user may attend; the service checks again.
    $request = $DB->get_record(subject_request_service::TABLE, ['id' => $reject, 'depunitid' => $unitid]);
    if (!$request || !page::can(action::SUBJECTREQUEST_ATTEND, subject_request_service::target($request))) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    $form = new note_form($url, [
        'hidden' => $params,
        'submit' => get_string('subjectrequest:reject', 'local_syllabus'),
        'message' => html_writer::tag('p', get_string('subjectrequest:rejectconfirm', 'local_syllabus')),
        'label' => get_string('subjectrequest:response', 'local_syllabus'),
        'required' => true,
    ]);
    if ($form->is_cancelled()) {
        redirect($back);
    }
    if ($data = $form->get_data()) {
        try {
            subject_request_service::reject((int) $USER->id, $reject, (string) $data->note);
            redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (validation_exception $e) {
            \core\notification::error(implode(' ', $e->errors));
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $title));
if ($form) {
    $form->display();
    echo $OUTPUT->footer();
    exit;
}
echo html_writer::tag('p', get_string('subjectrequest:intro', 'local_syllabus'), ['class' => 'text-muted']);
if ($cancreate) {
    echo html_writer::div($OUTPUT->single_button(
        new \core\url($back, ['new' => 1]),
        get_string('subjectrequest:new', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ), 'sy-acciones mb-3');
}
$requests = subject_request_service::for_unit($unitid);
if (!$requests) {
    echo html_writer::div(get_string('subjectrequest:none', 'local_syllabus'), 'sy-vacio mb-3');
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->caption = $title;
$table->head = [
    get_string('subjectrequest:from', 'local_syllabus'),
    get_string('subjectrequest:department', 'local_syllabus'),
    get_string('subjectrequest:origin', 'local_syllabus'),
    get_string('subjectrequest:desired', 'local_syllabus'),
    get_string('subjectrequest:reason', 'local_syllabus'),
    get_string('subjectrequest:status', 'local_syllabus'),
    get_string('actions'),
];
$variants = [
    subject_request_service::SENT => 'info',
    subject_request_service::ATTENDED => 'success',
    subject_request_service::REJECTED => 'secondary',
];
foreach ($requests as $request) {
    $desired = get_string('subjectrequest:desiredvalues', 'local_syllabus', (object) [
        'credits' => $request->credits ?? '—',
        'hoursdirect' => $request->hoursdirect ?? '—',
        'hoursindep' => $request->hoursindep ?? '—',
    ]);
    if (trim((string) $request->purposes) !== '') {
        $desired .= html_writer::div(s($request->purposes), 'small text-muted');
    }
    $status = page::badge(get_string('subjectrequest:status:' . $request->status, 'local_syllabus'), $variants[$request->status]);
    if ($request->status === subject_request_service::ATTENDED && $request->resultcode !== null) {
        $status .= html_writer::div(s(get_string('subjectrequest:result', 'local_syllabus', $request->resultcode . ' · '
            . $request->resultname)), 'small');
    } else if ($request->status === subject_request_service::REJECTED) {
        $status .= html_writer::div(s($request->response), 'small text-muted');
    }
    $actions = '';
    if (
        (int) $request->depunitid === $unitid
            && page::can(action::SUBJECTREQUEST_ATTEND, subject_request_service::target($request))
    ) {
        $actions .= page::row_action(
            new \core\url('/local/syllabus/subject_edit.php', ['requestid' => $request->id]),
            'i/asignatura',
            get_string('subjectrequest:attend', 'local_syllabus') . ' · ' . $request->requnitcode
        );
        $actions .= page::row_action(
            new \core\url($back, ['reject' => $request->id]),
            'i/devolver',
            get_string('subjectrequest:reject', 'local_syllabus') . ' · ' . $request->requnitcode,
            'rojo'
        );
    }
    $table->data[] = [
        s($request->requnitcode . ' · ' . $request->requnitname),
        s($request->depunitcode . ' · ' . $request->depunitname),
        $request->origincode === null ? '—' : s($request->origincode . ' · ' . $request->originname),
        $desired,
        s($request->reason),
        $status,
        $actions,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
