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
 * every decision checks the permission again on the server. Filters by type and text (AG-31.3) and a selection for the
 * grouped approval of the records that need no act nor acknowledgement (HU-APR-08, D-059).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\workflow\plan_revision_target;
use local_syllabus\local\workflow\syllabus_revision_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = optional_param('unitid', 0, PARAM_INT);
$type = optional_param('type', '', PARAM_ALPHA);
$query = trim(optional_param('q', '', PARAM_TEXT));
$types = [plan_revision_target::TYPE, syllabus_revision_target::TYPE, delivery_target::TYPE];
if (!in_array($type, $types, true)) {
    $type = '';
}
$title = get_string('nav:approvals', 'local_syllabus');
$params = array_filter(['unitid' => $unitid, 'type' => $type, 'q' => $query]);
page::setup('/approvals.php', $params, $title);
$PAGE->navbar->add($title);
try {
    $rows = decision_service::inbox((int) $USER->id);
} catch (access_denied_exception $e) {
    // Supervisors, collaborators and anyone without a lead assignment get the generic denial (CA-APR-01.4).
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$total = count($rows);
// Filters by unit, type and text of the record (AG-31.3): only a view of the inbox, never a permission.
$needle = core_text::strtolower($query);
$rows = array_values(array_filter($rows, function ($row) use ($unitid, $type, $needle): bool {
    if ($unitid && $row->unitid !== $unitid) {
        return false;
    }
    if ($type !== '' && $row->type !== $type) {
        return false;
    }
    return $needle === '' || core_text::strpos(core_text::strtolower($row->label . ' ' . $row->unitcode), $needle) !== false;
}));

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if (!$total) {
    echo $OUTPUT->notification(get_string('approvals:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}

// Plain GET form: it works without JavaScript and keeps the filters in the address.
$options = html_writer::tag('option', get_string('approvals:alltypes', 'local_syllabus'), ['value' => '']);
foreach ($types as $option) {
    $attributes = ['value' => $option] + ($option === $type ? ['selected' => 'selected'] : []);
    $options .= html_writer::tag('option', s(get_string('approvals:type' . $option, 'local_syllabus')), $attributes);
}
$filters = html_writer::label(get_string('approvals:type', 'local_syllabus'), 'sy-approvals-type', true, ['class' => 'me-2 mr-2'])
    . html_writer::tag('select', $options, ['name' => 'type', 'id' => 'sy-approvals-type',
        'class' => 'custom-select form-select me-3 mr-3 w-auto'])
    . html_writer::label(get_string('approvals:search', 'local_syllabus'), 'sy-approvals-q', true, ['class' => 'me-2 mr-2'])
    . html_writer::empty_tag('input', ['type' => 'search', 'name' => 'q', 'id' => 'sy-approvals-q', 'value' => $query,
        'class' => 'form-control me-3 mr-3 w-auto'])
    . ($unitid ? html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'unitid', 'value' => $unitid]) : '')
    . html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('approvals:filter', 'local_syllabus'),
        'class' => 'btn btn-secondary']);
echo html_writer::tag('form', $filters, [
    'method' => 'get',
    'action' => (new \core\url('/local/syllabus/approvals.php'))->out(false),
    'class' => 'form-inline d-flex flex-wrap align-items-center mb-3',
    'role' => 'search',
    'aria-label' => get_string('approvals:filters', 'local_syllabus'),
]);
if (!$rows) {
    echo $OUTPUT->notification(get_string('approvals:nomatch', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}

$batchable = array_filter($rows, fn($row) => $row->batchable);
// Group approval covers deliveries only: plans and syllabi need the act of the committee and are decided one by one
// (D-095, D-102, RC-008).
if (array_filter($rows, fn($row) => $row->type !== delivery_target::TYPE)) {
    echo $OUTPUT->notification(get_string('approvals:batchscope', 'local_syllabus'), 'info', false);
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
if ($batchable) {
    array_unshift($table->head, get_string('approvals:select', 'local_syllabus'));
}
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
    $cells = [
        s(get_string('approvals:type' . $row->type, 'local_syllabus')),
        $record . ' · ' . s($row->unitcode),
        (int) $row->revnum,
        isset($authors[$row->authorid]) ? s(fullname($authors[$row->authorid])) : '—',
        s(institutional_clock::format($row->timesubmitted, 'Y-m-d H:i')),
        page::badge(
            (int) $row->warnings ? get_string('approvals:warningcount', 'local_syllabus', (int) $row->warnings)
                : get_string('approvals:nowarnings', 'local_syllabus'),
            (int) $row->warnings ? 'warning' : 'success'
        ),
        $actions,
    ];
    if ($batchable) {
        // Records with warnings, an act, a formal correction or of the decider's own authorship are decided one by one
        // (D-059 a): they get no checkbox.
        array_unshift($cells, $row->batchable ? html_writer::checkbox(
            'keys[]',
            decision_service::batch_key($row->type, $row->id),
            false,
            get_string('approvals:selectrecord', 'local_syllabus', s($row->label)),
            ['id' => 'sy-batch-' . $row->type . '-' . (int) $row->id],
            ['class' => 'sr-only visually-hidden']
        ) : '');
    }
    $table->data[] = $cells;
}
if (!$batchable) {
    echo html_writer::table($table);
    echo $OUTPUT->footer();
    exit;
}
// The selection goes to a confirmation page that lists each record; nothing is approved here (CA-APR-08.2).
echo html_writer::start_tag('form', [
    'method' => 'post',
    'action' => (new \core\url('/local/syllabus/approvals_batch.php'))->out(false),
]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::table($table);
echo html_writer::tag('p', get_string('approvals:batchhint', 'local_syllabus'), ['class' => 'text-muted']);
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('approvals:batchreview', 'local_syllabus'),
    'class' => 'btn btn-primary']);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
