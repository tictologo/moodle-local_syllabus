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
 * Inbox of approvals: what is pending in the units where the user is academic lead or substitute (HU-APR-01).
 *
 * The principal displaced by a current substitute sees the list without decisions (D-015). The buttons are a guide:
 * every decision checks the permission again on the server.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = optional_param('unitid', 0, PARAM_INT);
$title = get_string('nav:approvals', 'local_syllabus');
page::setup('/approvals.php', $unitid ? ['unitid' => $unitid] : [], $title);
$PAGE->navbar->add($title);
try {
    $rows = decision_service::inbox((int) $USER->id);
} catch (access_denied_exception $e) {
    // Supervisors, collaborators and anyone without a lead assignment get the generic denial (CA-APR-01.4).
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
if ($unitid) {
    $rows = array_values(array_filter($rows, fn($row) => $row->unitid === $unitid));
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (!$rows) {
    echo $OUTPUT->notification(get_string('approvals:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->caption = get_string('approvals:caption', 'local_syllabus');
$table->head = [
    get_string('approvals:type', 'local_syllabus'),
    get_string('approvals:record', 'local_syllabus'),
    get_string('plan:revision', 'local_syllabus'),
    get_string('approvals:author', 'local_syllabus'),
    get_string('approvals:submitted', 'local_syllabus'),
    get_string('approvals:warnings', 'local_syllabus'),
    get_string('actions'),
];
$authors = $DB->get_records_list('user', 'id', array_unique(array_filter(array_column($rows, 'authorid'))));
foreach ($rows as $row) {
    $record = s($row->label);
    if ($row->capacity === 'substitute') {
        $record .= ' ' . page::badge(get_string('approvals:assubstitute', 'local_syllabus'), 'info');
    }
    $actions = '';
    $review = get_string('approvals:review', 'local_syllabus', $row->label);
    $actions .= html_writer::link($row->url, $OUTPUT->pix_icon('i/revisar', '', 'local_syllabus'), [
        'class' => 'sy-acc sy-acc-azul',
        'title' => $review,
        'aria-label' => $review,
    ]);
    if ($row->candecide) {
        $withdraw = get_string('approvals:withdraw', 'local_syllabus', $row->label);
        $url = new \core\url('/local/syllabus/decision.php', ['type' => $row->type, 'id' => $row->id, 'do' => 'withdraw']);
        $actions .= html_writer::link($url, $OUTPUT->pix_icon('i/retirar', '', 'local_syllabus'), [
            'class' => 'sy-acc sy-acc-rojo',
            'title' => $withdraw,
            'aria-label' => $withdraw,
        ]);
    }
    $table->data[] = [
        s(get_string('approvals:type' . $row->type, 'local_syllabus')),
        $record . ' · ' . s($row->unitcode),
        (int) $row->revnum,
        isset($authors[$row->authorid]) ? s(fullname($authors[$row->authorid])) : '—',
        s(institutional_clock::format($row->timesubmitted, 'Y-m-d H:i')),
        (int) $row->warnings,
        $actions,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
