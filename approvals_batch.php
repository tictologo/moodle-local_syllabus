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
 * Grouped approval: confirmation that lists each record, then the result of each one (HU-APR-08, D-059, RN-APR-17).
 *
 * Only the records listed and visible in the confirmation are approved, with the fingerprint shown (CA-APR-08.2,
 * 08.3): the confirmation is recorded on the server and consumed once (Codex S16-S19, H1). Everything is checked again
 * on the server, record by record, under its lock.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$title = get_string('approvals:batchtitle', 'local_syllabus');
page::setup('/approvals_batch.php', [], $title);
$back = new \core\url('/local/syllabus/approvals.php');
$PAGE->navbar->add(get_string('nav:approvals', 'local_syllabus'), $back);
$PAGE->navbar->add($title);
if (!data_submitted()) {
    redirect($back);
}
require_sesskey();
try {
    // The inbox requires a lead assignment; anyone else gets the generic denial (CA-APR-01.4). A light check: the
    // inbox itself is not built again (Codex S16-S19, H9).
    decision_service::require_inbox((int) $USER->id);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}

// Reason of a record left out, as a sentence.
$reasontext = fn(string $reason): string => get_string('approvals:batchreason:' . $reason, 'local_syllabus');

// Each listed record travels as «type:id:fingerprint:version», one flat value per record.
$items = optional_param_array('items', [], PARAM_RAW_TRIMMED);
if (optional_param('confirm', 0, PARAM_BOOL) && $items) {
    $list = [];
    foreach ($items as $item) {
        $parts = explode(':', (string) $item);
        $list[] = [
            'type' => clean_param($parts[0] ?? '', PARAM_ALPHA),
            'id' => clean_param($parts[1] ?? 0, PARAM_INT),
            'contenthash' => clean_param($parts[2] ?? '', PARAM_ALPHANUM),
            'lockversion' => clean_param($parts[3] ?? -1, PARAM_INT),
        ];
    }
    try {
        $token = optional_param('token', '', PARAM_ALPHANUM);
        $result = decision_service::approve_batch((int) $USER->id, $token, $list);
    } catch (validation_exception $e) {
        redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
    }
    // Names read again from the server, never from the form.
    $labels = decision_service::batch_labels((int) $USER->id, array_merge(
        array_keys($result['approved']),
        array_keys($result['excluded'])
    ));
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    // Every record listed ends approved or left out with its reason: none halfway (CA-APR-08.7).
    $approved = '';
    foreach (array_keys($result['approved']) as $key) {
        $approved .= html_writer::tag('li', s($labels[$key] ?? $key));
    }
    $excluded = '';
    foreach ($result['excluded'] as $key => $reason) {
        $excluded .= html_writer::tag('li', s(($labels[$key] ?? $key) . ' · ' . $reasontext($reason)));
    }
    echo $OUTPUT->notification(
        get_string('approvals:batchdone', 'local_syllabus', (object) [
            'approved' => count($result['approved']),
            'excluded' => count($result['excluded']),
        ]),
        $result['excluded'] ? 'warning' : 'success',
        false
    );
    if ($approved) {
        echo $OUTPUT->heading(get_string('approvals:batchapproved', 'local_syllabus'), 3);
        echo html_writer::tag('ul', $approved);
    }
    if ($excluded) {
        echo $OUTPUT->heading(get_string('approvals:batchexcluded', 'local_syllabus'), 3);
        echo html_writer::tag('ul', $excluded);
    }
    echo $OUTPUT->single_button($back, get_string('approvals:batchback', 'local_syllabus'), 'get');
    echo $OUTPUT->footer();
    exit;
}

$keys = optional_param_array('keys', [], PARAM_RAW);
try {
    $preview = decision_service::batch_preview((int) $USER->id, array_map('strval', $keys));
} catch (validation_exception $e) {
    redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
if ($preview['excluded']) {
    $excluded = '';
    foreach ($preview['excluded'] as $entry) {
        $excluded .= html_writer::tag('li', s($entry['label'] . ' · ' . $reasontext($entry['reason'])));
    }
    echo $OUTPUT->notification(get_string('approvals:batchleftout', 'local_syllabus'), 'warning', false);
    echo html_writer::tag('ul', $excluded);
}
if (!$preview['included']) {
    echo $OUTPUT->notification(get_string('approvals:batchempty', 'local_syllabus'), 'info', false);
    echo $OUTPUT->single_button($back, get_string('approvals:batchback', 'local_syllabus'), 'get');
    echo $OUTPUT->footer();
    exit;
}

$authors = $DB->get_records_list('user', 'id', array_unique(array_filter(array_column($preview['included'], 'authorid'))));
$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->caption = get_string('approvals:batchcaption', 'local_syllabus');
$table->head = [
    get_string('approvals:type', 'local_syllabus'),
    get_string('approvals:record', 'local_syllabus'),
    get_string('plan:revision', 'local_syllabus'),
    get_string('approvals:author', 'local_syllabus'),
    get_string('approvals:warnings', 'local_syllabus'),
    get_string('approvals:batchact', 'local_syllabus'),
];
$hidden = '';
$deliveries = false;
foreach ($preview['included'] as $row) {
    $deliveries = $deliveries || $row->type === delivery_target::TYPE;
    $table->data[] = [
        s(get_string('approvals:type' . $row->type, 'local_syllabus')),
        html_writer::link($row->url, s($row->label)) . ' · ' . s($row->unitcode),
        (int) $row->revnum,
        isset($authors[$row->authorid]) ? s(fullname($authors[$row->authorid])) : '—',
        get_string('approvals:batchnowarnings', 'local_syllabus'),
        get_string('no'),
    ];
    // What the decider sees is what is sent: type, id, fingerprint and version of each listed record.
    $hidden .= html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'items[]',
        'value' => $row->type . ':' . (int) $row->id . ':' . $row->contenthash . ':' . (int) $row->lockversion]);
}
echo html_writer::start_tag('form', ['method' => 'post', 'action' => $PAGE->url->out(false)]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'confirm', 'value' => 1]);
echo html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'token', 'value' => $preview['token']]);
echo $hidden;
echo html_writer::table($table);
if ($deliveries) {
    // The rubric of each delivery is recorded with the five criteria in sufficient (D-027, D-095 a): said before confirming.
    echo $OUTPUT->notification(get_string('approvals:batchrubric', 'local_syllabus'), 'info', false);
}
echo html_writer::tag('p', get_string('approvals:batchconfirmtext', 'local_syllabus', count($preview['included'])));
echo html_writer::empty_tag('input', ['type' => 'submit', 'value' => get_string('approvals:batchconfirm', 'local_syllabus'),
    'class' => 'btn btn-primary me-2 mr-2']);
echo html_writer::link($back, get_string('cancel'), ['class' => 'btn btn-secondary']);
echo html_writer::end_tag('form');
echo $OUTPUT->footer();
