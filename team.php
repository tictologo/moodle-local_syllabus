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
 * Academic team of a unit: members, subjects, components, dates and state, with the actions of each grantor (HU-EQU-12).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\output\page;
use local_syllabus\output\team_table;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);

$title = get_string('team', 'local_syllabus');
page::setup('/team.php', ['unitid' => $unitid], $title);
$target = page::require_unit_action(action::TEAM_VIEW, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name, status', MUST_EXIST);
$PAGE->set_title($title . ' · ' . $unit->code);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($title . ' · ' . $unit->code . ' ' . $unit->name));
if (assignment_service::is_vacant($unitid)) {
    echo $OUTPUT->notification(get_string('vacancy:alert', 'local_syllabus', s($unit->code . ' ' . $unit->name)), 'warning', false);
}

// Buttons of each grantor; every operation checks the permission again.
$buttons = '';
if (page::can(action::ASSIGNMENT_MANAGE_INSTITUTIONAL, $target)) {
    foreach (['responsible', 'supervisor', 'substitute', 'deanery'] as $kind) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/assignment_edit.php', ['unitid' => $unitid, 'kind' => $kind]),
            get_string('assignment:add' . $kind, 'local_syllabus'),
            'get'
        );
    }
}
if (page::can(action::ASSIGNMENT_MANAGE_TEAM, $target)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/assignment_edit.php', ['unitid' => $unitid, 'kind' => 'team']),
        get_string('assignment:addteam', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

$rows = assignment_service::unit_team($unitid);
$query = '';
if (!$rows) {
    echo html_writer::tag('p', get_string('team:empty', 'local_syllabus'));
} else {
    // Search by person, role or course (RA technical 2): only a view of the rows the user can already read.
    $query = trim(optional_param('q', '', PARAM_TEXT));
    echo page::filter_bar('/team.php', ['unitid' => $unitid], $query, get_string('team:search', 'local_syllabus'));
    $needle = core_text::strtolower($query);
    if ($needle !== '') {
        $rows = array_filter($rows, function (\stdClass $row) use ($needle): bool {
            $text = $row->fullname . ' ' . get_string('role:' . $row->role, 'local_syllabus') . ' '
                . ($row->subjectcode ?? '') . ' ' . ($row->subjectname ?? '');
            return core_text::strpos(core_text::strtolower($text), $needle) !== false;
        });
    }
}
if ($rows) {
    $canmanage = [
        action::ASSIGNMENT_MANAGE_INSTITUTIONAL => page::can(action::ASSIGNMENT_MANAGE_INSTITUTIONAL, $target),
        action::ASSIGNMENT_MANAGE_TEAM => page::can(action::ASSIGNMENT_MANAGE_TEAM, $target),
    ];
    echo team_table::render($rows, true, fn(\stdClass $row): bool => $canmanage[assignment_service::manage_action($row->role)]);
} else if (!empty($query)) {
    echo $OUTPUT->notification(get_string('team:nomatch', 'local_syllabus'), 'info', false);
}
echo $OUTPUT->footer();
