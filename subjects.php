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
 * Subjects owned by a unit, with their code, SUI code, dedication and state (HU-PLA-05, 06, 15).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\dedication;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\unit\unit_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$title = get_string('subjects', 'local_syllabus');
$url = page::setup('/subjects.php', ['unitid' => $unitid], $title);
$target = page::require_unit_action(action::UNIT_VIEW, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$PAGE->set_title($unit->code . ' · ' . $title);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name . ' · ' . $title));
if (page::can(action::SUBJECT_CREATE, $target)) {
    echo html_writer::div($OUTPUT->single_button(
        new \core\url('/local/syllabus/subject_edit.php', ['unitid' => $unitid]),
        get_string('subject:new', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ), 'sy-acciones mb-3');
}
if (in_array($target->unittype, [unit_service::TYPE_PROGRAM, unit_service::TYPE_DEPARTMENT], true)) {
    // Requests for a new subject: a programme sends them, a department attends them (HU-PLA-10).
    echo html_writer::div(html_writer::link(
        new \core\url('/local/syllabus/subject_requests.php', ['unitid' => $unitid]),
        get_string('subjectrequests', 'local_syllabus')
    ), 'mb-3');
}

$subjects = subject_service::unit_subjects($unitid);
if (!$subjects) {
    echo $OUTPUT->notification(get_string('subject:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->caption = $title;
$table->head = [
    get_string('subject:code', 'local_syllabus'),
    get_string('subject:institutionalcode', 'local_syllabus'),
    get_string('subject:name', 'local_syllabus'),
    get_string('subject:credits', 'local_syllabus'),
    get_string('subject:hours', 'local_syllabus'),
    get_string('status'),
    get_string('actions'),
];
// Subjects that some subject of the unit comes from, in one query: a reading reference only (D-011, CA-PLA-10.2).
$originids = array_filter(array_map(fn($subject) => (int) $subject->originsubjectid, $subjects));
$origins = $originids ? $DB->get_records_list('local_syllabus_subject', 'id', $originids, '', 'id, code') : [];
foreach ($subjects as $subject) {
    $name = s($subject->name);
    if (isset($origins[(int) $subject->originsubjectid])) {
        $name .= html_writer::div(
            s(get_string('subject:origin', 'local_syllabus', $origins[(int) $subject->originsubjectid]->code)),
            'small text-muted'
        );
    }
    $hours = $subject->credits === null ? (int) $subject->totalhours
        : (int) $subject->hoursdirect . ' + ' . (int) $subject->hoursindep;
    $state = (int) $subject->status === subject_service::ACTIVE
        ? page::badge(get_string('subject:active', 'local_syllabus'), 'success')
        : page::badge(get_string('subject:archived', 'local_syllabus'));
    if ($subject->credits !== null && !dedication::subject_is_consistent($subject)) {
        // The inconsistency stays visible until the hours match (CA-PLA-06.3).
        $state .= ' ' . page::badge(get_string('subject:inconsistent', 'local_syllabus'), 'warning');
    }
    // The syllabus belongs to the identity of the subject (RN-CAR-01): its page creates it or opens its revision.
    $actions = page::row_action(
        new \core\url('/local/syllabus/syllabus.php', ['subjectid' => $subject->id]),
        'i/carta',
        get_string('syllabus', 'local_syllabus') . ' · ' . $subject->code
    );
    if (page::can(action::DELIVERY_VIEW, target::subject_deliveries((int) $subject->id))) {
        // Academic inputs of the subject (HU-INS-01): only for whoever reads them, so that no link ends in a denial.
        $actions .= page::row_action(
            new \core\url('/local/syllabus/deliveries.php', ['subjectid' => $subject->id]),
            'i/insumos',
            get_string('ins:title', 'local_syllabus') . ' · ' . $subject->code
        );
    }
    $subjecttarget = target::subject((int) $subject->id);
    $readable = new target(target::REQUEST, 0, $subjecttarget->unitid, $subjecttarget->unittype, (int) $subject->id);
    if (page::can(action::REQUEST_CREATE, $subjecttarget) || page::can(action::REQUEST_VIEW, $readable)) {
        // Requests to CREA of the subject (HU-SOL-01): for whoever prepares or reads them.
        $actions .= page::row_action(
            new \core\url('/local/syllabus/requests.php', ['subjectid' => $subject->id]),
            'i/solicitud',
            get_string('sol:title', 'local_syllabus') . ' · ' . $subject->code
        );
    }
    if (page::can(action::SUBJECT_MANAGE, $subjecttarget)) {
        $links = [
            ['/local/syllabus/subject_edit.php', ['id' => $subject->id], get_string('edit'), 'i/editar', 'azul'],
            [
                '/local/syllabus/subject_action.php',
                ['id' => $subject->id, 'do' => 'archive'],
                get_string('subject:archive', 'local_syllabus'),
                'i/archivar',
                'lila',
            ],
            [
                '/local/syllabus/subject_action.php',
                ['id' => $subject->id, 'do' => 'delete'],
                get_string('delete'),
                'i/borrar',
                'rojo',
            ],
        ];
        foreach ($links as [$path, $params, $label, $icon, $tone]) {
            $actions .= page::row_action(new \core\url($path, $params), $icon, $label . ' · ' . $subject->code, $tone);
        }
    }
    $table->data[] = [
        s($subject->code),
        s($subject->institutionalcode),
        $name,
        $subject->credits === null ? '—' : (int) $subject->credits,
        $hours,
        $state,
        $actions,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
