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
 * Academic inputs of a subject: its deliveries with their revision, scope, state and progress, and the start of a new
 * one on the current revision (HU-INS-01, HU-INS-06).
 *
 * Only whoever reads the deliveries of this very subject enters: an inputs collaborator of another subject or the lead
 * of a receiving programme is denied (CA-INS-02.3, CA-INS-01.6). Each row opens a delivery that checks again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = required_param('subjectid', PARAM_INT);
$title = get_string('ins:title', 'local_syllabus');
$url = page::setup('/deliveries.php', ['subjectid' => $subjectid], $title);
try {
    $listtarget = target::subject_deliveries($subjectid);
} catch (access_denied_exception $e) {
    try {
        permission_service::deny_not_found((int) $USER->id, action::DELIVERY_VIEW, target::SUBJECT, $subjectid);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
page::require_action(action::DELIVERY_VIEW, $listtarget);
$subject = subject_service::get($subjectid);
$subjecttarget = target::subject($subjectid);
$PAGE->set_title($subject->code . ' · ' . $title);
if (page::can(action::UNIT_VIEW, target::unit((int) $subject->unitid))) {
    $PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
    $PAGE->navbar->add(
        get_string('subjects', 'local_syllabus'),
        new \core\url('/local/syllabus/subjects.php', ['unitid' => $subject->unitid])
    );
} else {
    $PAGE->navbar->add(get_string('mywork', 'local_syllabus'), new \core\url('/local/syllabus/mywork.php'));
}
$PAGE->navbar->add(s($subject->code) . ' · ' . $title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));

$syllabus = syllabus_service::for_subject($subjectid);
$currentrevid = $syllabus ? (int) $syllabus->currentrevid : 0;
if (page::can(action::DELIVERY_START, $subjecttarget)) {
    if ($currentrevid) {
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/delivery_start.php', ['subjectid' => $subjectid]),
            get_string('ins:start', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ), 'sy-acciones mb-3');
    } else {
        // Without a current revision there is nothing to deliver for (CA-INS-01.3).
        echo $OUTPUT->notification(get_string('ins:error:nocurrent', 'local_syllabus'), 'info', false);
    }
}

// One page of deliveries at a time: the permission is read per row, so the page bounds the cost (Codex S9-S10, H8).
$perpage = 50;
$pagenum = optional_param('page', 0, PARAM_INT);
$count = $DB->count_records(delivery_service::TABLE, ['subjectid' => $subjectid]);
$rows = [];
foreach (delivery_service::for_subject($subjectid, $pagenum * $perpage, $perpage) as $delivery) {
    if (!page::can(action::DELIVERY_VIEW, target::delivery((int) $delivery->id))) {
        continue;
    }
    $label = s($subject->code . $delivery->letter . ' r' . (int) $delivery->revnum);
    if ((int) $delivery->syllabusrevid !== (int) $delivery->currentrevid) {
        $label .= ' ' . page::badge(get_string('ins:revnotcurrent', 'local_syllabus'), 'warning');
    }
    $progress = get_string('ins:progress', 'local_syllabus', (object) [
        'developed' => (int) $delivery->developed,
        'total' => (int) $delivery->total,
        'percent' => delivery_service::percent((int) $delivery->developed, (int) $delivery->total),
    ]);
    $rows[] = [
        $label,
        s(get_string('ins:scope:' . $delivery->scope, 'local_syllabus')),
        page::badge(
            get_string('ins:status:' . $delivery->status, 'local_syllabus'),
            $delivery->status === delivery_service::APPROVED ? 'success' : 'secondary'
        ),
        s($progress),
        s(institutional_clock::format((int) $delivery->timemodified, 'Y-m-d H:i')),
        page::row_action(
            new \core\url('/local/syllabus/delivery.php', ['id' => $delivery->id]),
            'i/abrir',
            get_string('ins:open', 'local_syllabus') . ' · ' . strip_tags($label)
        ),
    ];
}
if (!$rows) {
    echo html_writer::div(get_string('ins:none', 'local_syllabus'), 'sy-vacio');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->head = [
        get_string('ins:revision', 'local_syllabus'),
        get_string('ins:scope', 'local_syllabus'),
        get_string('ins:status', 'local_syllabus'),
        get_string('ins:elaboration', 'local_syllabus'),
        get_string('ins:modified', 'local_syllabus'),
        get_string('actions'),
    ];
    $table->data = $rows;
    echo html_writer::table($table);
    echo $OUTPUT->paging_bar($count, $pagenum, $perpage, $url);
}
// Returns of the unit by principal cause, for who leads or supervises it (CA-INS-09.4).
$reader = \local_syllabus\local\access\permission_service::check((int) $USER->id, action::DELIVERY_VIEW, $listtarget);
if ($reader->allowed && in_array($reader->capacity, ['principal', 'substitute', 'supervisor'], true)) {
    $counts = \local_syllabus\local\delivery\rubric::indicators((int) $subject->unitid);
    $indicators = new html_table();
    $indicators->attributes['class'] = 'generaltable sy-tabla';
    $indicators->caption = get_string('ins:indicators', 'local_syllabus');
    $indicators->head = [get_string('ins:indicators:cause', 'local_syllabus'), get_string('total')];
    $indicators->data = [
        [s(get_string('ins:criterion:coverage', 'local_syllabus')), $counts['coverage']],
        [s(get_string('ins:criterion:rigor', 'local_syllabus')), $counts['rigor']],
        [s(get_string('ins:indicators:noncritical', 'local_syllabus')), $counts['noncritical']],
        [s(get_string('ins:indicators:none', 'local_syllabus')), $counts['none']],
    ];
    echo html_writer::table($indicators);
}
echo $OUTPUT->footer();
