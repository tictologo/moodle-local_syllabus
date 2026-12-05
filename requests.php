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
 * Requests to CREA of a subject, with the progress of their checklist (HU-SOL-01, CA-SOL-01.9, D-062); without a
 * subject, the list of a unit or the inbox of CREA reception (requests_list.php, S17).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\checklist;
use local_syllabus\local\request\request_inbox;
use local_syllabus\local\request\request_service;
use local_syllabus\output\request_state;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = optional_param('subjectid', 0, PARAM_INT);
if (!$subjectid) {
    // Without a subject: the requests of a unit (AG-48) or the inbox of the institutional readers (AG-45).
    $unitid = optional_param('unitid', 0, PARAM_INT);
    $status = optional_param('status', '', PARAM_ALPHA);
    if (!in_array($status, request_inbox::STATES, true)) {
        $status = '';
    }
    $everyunit = request_inbox::reads_every_unit((int) $USER->id);
    if (!$unitid && $everyunit && !optional_param('all', 0, PARAM_BOOL) && $status === '') {
        // The inbox of reception opens on what waits for it: the sent requests (AG-45).
        $status = request_service::SENT;
    }
    $title = get_string($unitid ? 'sol:unitlist' : 'sol:inbox', 'local_syllabus');
    $params = array_filter(['unitid' => $unitid, 'status' => $status]);
    $url = page::setup('/requests.php', $params, $title);
    $unit = null;
    if ($unitid) {
        // The unit exists and the user reads its requests, or the generic denial.
        page::require_unit_action(action::UNIT_VIEW, $unitid);
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
        $PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
        $PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
    }
    $PAGE->navbar->add($title);
    $readable = request_inbox::readable_units((int) $USER->id, $unitid);
    if ($readable === []) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    $rows = request_inbox::list((int) $USER->id, $unitid, $status);

    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($unit ? $title . ' · ' . $unit->code . ' ' . $unit->name : $title));
    if ($unit && page::can(action::REQUEST_CREATE, target::new_request_of_unit($unitid))) {
        // Several subjects of the unit in one request to CREA (HU-SOL-05).
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/request_group.php', ['unitid' => $unitid]),
            get_string('sol:group:new', 'local_syllabus'),
            'get'
        ), 'sy-acciones mb-3');
    }
    // Filter by state: links, so it works without JavaScript and keeps the address.
    $tabs = ['' => get_string('sol:allstates', 'local_syllabus')];
    foreach (request_inbox::STATES as $state) {
        $tabs[$state] = get_string('sol:status:' . $state, 'local_syllabus');
    }
    $links = [];
    foreach ($tabs as $state => $label) {
        $target = new \core\url('/local/syllabus/requests.php', array_filter(['unitid' => $unitid, 'status' => $state])
            + ($state === '' && !$unitid ? ['all' => 1] : []));
        $links[] = $state === $status
            ? html_writer::tag('strong', s($label), ['aria-current' => 'page'])
            : html_writer::link($target, s($label));
    }
    echo html_writer::tag('nav', implode(' · ', $links), [
        'class' => 'mb-3',
        'aria-label' => get_string('sol:filterstate', 'local_syllabus'),
    ]);
    if (!$rows) {
        echo $OUTPUT->notification(get_string('sol:noneunit', 'local_syllabus'), 'info', false);
        echo $OUTPUT->footer();
        exit;
    }
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = $title;
    $table->head = [
        get_string('sol:code', 'local_syllabus'),
        get_string('sol:subjects', 'local_syllabus'),
        get_string('sol:unit', 'local_syllabus'),
        get_string('sol:type', 'local_syllabus'),
        get_string('status'),
        get_string('sol:timesent', 'local_syllabus'),
        get_string('actions'),
    ];
    foreach ($rows as $request) {
        $codes = implode(', ', array_map(fn($item) => $item->code, $request->items));
        $subjects = implode(', ', array_map(
            fn($item) => $item->subjectcode . ' · ' . format_string($item->subjectname, true, ['escape' => false]),
            $request->items
        ));
        $variant = in_array($request->status, [request_service::SENT, request_service::ADMITTED], true) ? 'success'
            : ($request->status === request_service::CANCELLED ? 'secondary' : 'warning');
        $state = page::badge(get_string('sol:status:' . $request->status, 'local_syllabus'), $variant)
            . request_state::exception_mark($request);
        if ((int) $request->grouped) {
            $state .= ' ' . page::badge(get_string('sol:groupedbadge', 'local_syllabus'), 'info');
        }
        $table->data[] = [
            s($codes),
            s($subjects),
            s($request->unitcode),
            s(get_string('sol:type:' . $request->interventiontype, 'local_syllabus')),
            $state,
            (int) $request->timesent ? s(institutional_clock::format((int) $request->timesent, 'Y-m-d H:i')) : '—',
            page::row_action(
                new \core\url('/local/syllabus/request.php', ['id' => $request->id]),
                'i/abrir',
                get_string('sol:open', 'local_syllabus', $codes)
            ),
        ];
    }
    echo html_writer::table($table);
    if (count($rows) >= request_inbox::MAX_ROWS) {
        echo $OUTPUT->notification(get_string('sol:listbounded', 'local_syllabus', request_inbox::MAX_ROWS), 'info', false);
    }
    echo $OUTPUT->footer();
    exit;
}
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
            // A request already sent is opened, not «resumed» (AG-38).
            get_string(in_array($active->status, [request_service::DRAFT, request_service::RETURNED], true)
                ? 'sol:resume' : 'sol:open', 'local_syllabus', $active->code),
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
        [$met, $total, $percent] = checklist::progress(checklist::evaluate((int) $request->id, (int) $request->itemid));
        $progress = page::progress_bar($met, $total, $percent);
    }
    $table->data[] = [
        s($request->code) . ((int) $request->grouped
            ? ' ' . page::badge(get_string('sol:groupedbadge', 'local_syllabus'), 'info') : ''),
        s(get_string('sol:type:' . $request->interventiontype, 'local_syllabus')),
        page::badge(get_string('sol:status:' . $request->status, 'local_syllabus'), $variant)
            . request_state::exception_mark($request),
        $progress,
        page::row_action(
            new \core\url('/local/syllabus/request.php', ['id' => $request->id, 'itemid' => $request->itemid]),
            'i/abrir',
            get_string('sol:open', 'local_syllabus', $request->code)
        ),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
