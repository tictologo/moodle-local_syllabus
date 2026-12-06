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
 * Submits, withdraws, returns or approves a record (HU-APR-02 to 07): one confirmation page per operation.
 *
 * The page evaluates the permission of the operation before showing the form, and the service evaluates it again, with
 * the state, the fingerprint and the version seen, when the decision is confirmed (HU-APR-10).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\approve_form;
use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$type = required_param('type', PARAM_ALPHA);
$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
$operations = [
    'submit' => decision_service::SUBMIT,
    'withdraw' => decision_service::WITHDRAW,
    'return' => decision_service::SENDBACK,
    'approve' => decision_service::APPROVE,
];
$title = get_string('nav:approvals', 'local_syllabus');
$url = page::setup('/decision.php', ['type' => $type, 'id' => $id, 'do' => $do], $title);
try {
    if (!isset($operations[$do])) {
        throw new access_denied_exception();
    }
    $operation = $operations[$do];
    $adapter = decision_service::adapter($type);
} catch (access_denied_exception | \coding_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$record = $adapter->load($id);
if (!$record) {
    try {
        permission_service::deny_not_found((int) $USER->id, $adapter->entity() . '_' . $operation, $adapter->entity(), $id);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
$back = $adapter->url($record);
[$action, $target] = $adapter->access($record, $operation);
if (permission_service::check((int) $USER->id, $action, $target)->reason === decision::REASON_STATE) {
    // Another decision got there first, or the record moved on: back to it with the reason (HU-APR-10 E1).
    redirect($back, get_string('error:decisionstate', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}
page::require_action($action, $target);

$label = $adapter->label($record);
$title = get_string('decision:' . $do, 'local_syllabus');
$PAGE->set_title($label . ' · ' . $title);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

$hidden = ['type' => $type, 'id' => $id, 'do' => $do];
$seen = ['contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion];
$summary = html_writer::tag('p', s(get_string('decision:' . $do . 'confirm', 'local_syllabus', $label)));
$blockers = $operation === decision_service::SUBMIT || $operation === decision_service::APPROVE ? $adapter->blockers($record) : [];
foreach ($blockers as $blocker) {
    $summary .= $OUTPUT->notification(s($blocker), 'error', false);
}

$isdelivery = $type === delivery_target::TYPE;
$topicmenu = [];
if ($isdelivery) {
    foreach (delivery_service::topics($id, (int) $record->syllabusrevid) as $dtid => $topic) {
        $topicmenu[$dtid] = $topic->number . ' ' . $topic->title;
    }
}
if ($operation === decision_service::APPROVE) {
    $warnings = $adapter->warnings($record);
    $form = new approve_form($url, [
        'hidden' => $hidden + $seen,
        'summary' => $summary,
        'warnings' => $warnings,
        'act' => $adapter->requires_act($record),
        'self' => decision_service::author($adapter, $id) === (int) $USER->id,
        'formal' => decision_service::needs_formal_confirmation($adapter, $record),
        'rubric' => $isdelivery,
        'maxbytes' => (int) $CFG->maxbytes,
    ]);
} else {
    $text = $operation === decision_service::SUBMIT ? '' : get_string('decision:' . $do . 'reason', 'local_syllabus');
    $form = new note_form($url, [
        'hidden' => $hidden + ($operation === decision_service::SENDBACK ? $seen : []),
        'message' => $summary,
        'label' => $text,
        'required' => $text !== '',
        'submit' => $title,
        'rubric' => $isdelivery && $operation === decision_service::SENDBACK ? $topicmenu : [],
    ]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $userid = (int) $USER->id;
    $posted = ['contenthash' => (string) ($data->contenthash ?? ''), 'lockversion' => (int) ($data->lockversion ?? -1)];
    try {
        if ($operation === decision_service::SUBMIT) {
            decision_service::submit($userid, $type, $id);
        } else if ($operation === decision_service::WITHDRAW) {
            decision_service::withdraw($userid, $type, $id, (string) $data->note);
        } else if ($operation === decision_service::SENDBACK) {
            $options = $isdelivery ? ['rubric' => $form->rubric_data($data)] : [];
            decision_service::send_back($userid, $type, $id, (string) $data->note, $posted, $options);
        } else {
            decision_service::approve($userid, $type, $id, $posted, [
                'acknowledged' => $form->acknowledged($data),
                'actdraftitemid' => (int) ($data->act ?? 0),
                'selfapproval' => !empty($data->selfapproval),
                'formalconfirm' => !empty($data->formalconfirm),
                'note' => (string) ($data->note ?? ''),
                'rubric' => $isdelivery ? $form->rubric_data($data) : [],
            ]);
        }
        redirect($back, get_string('decision:' . $do . 'done', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        if (isset($e->errors['status'])) {
            // The record changed or was decided meanwhile: a fresh page shows it as it is now, with its new
            // fingerprint, instead of posting again what the user saw before (HU-APR-10).
            redirect($url, $e->errors['status'], null, \core\output\notification::NOTIFY_ERROR);
        }
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $title));
if ($type === \local_syllabus\local\workflow\syllabus_revision_target::TYPE && $do === 'approve') {
    // The approver judges the pertinence of each strategy with its objectives and topics (CA-EVA-04.4).
    $table = new \html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = get_string('align:strategiesapprove', 'local_syllabus');
    $table->head = [
        get_string('align:strategy', 'local_syllabus'),
        get_string('align:objective', 'local_syllabus'),
        get_string('align:topic', 'local_syllabus'),
    ];
    foreach (\local_syllabus\local\syllabus\alignment::strategies($id) as [$strategy, $objectives, $topics]) {
        $table->data[] = [s($strategy), s(implode('; ', $objectives) ?: '—'), s(implode('; ', $topics) ?: '—')];
    }
    // Framed apart from the form of the act (RC-004).
    echo html_writer::div(html_writer::table($table), 'sy-bloque card card-body mb-3');
}
if ($type === \local_syllabus\local\workflow\syllabus_revision_target::TYPE && $do === 'submit') {
    // Summary of what is submitted (RC-002): the number of components of each kind.
    $counts = $DB->get_records_sql_menu(
        "SELECT kind, COUNT(1) FROM {" . \local_syllabus\local\syllabus\item_service::TABLE
            . "} WHERE revid = :revid GROUP BY kind",
        ['revid' => $id]
    );
    $summary = '';
    $kinds = [
        'objective' => 'objectives',
        'competence' => 'competences',
        'topic' => 'topics',
        'strategy' => 'strategies',
        'source' => 'sources',
    ];
    foreach ($kinds as $kind => $key) {
        $summary .= html_writer::tag(
            'li',
            s(get_string('syl:copypreview:' . $key, 'local_syllabus') . ': ' . (int) ($counts[$kind] ?? 0))
        );
    }
    echo html_writer::div(
        html_writer::tag('p', s(get_string('decision:submitsummary', 'local_syllabus')), ['class' => 'mb-1'])
        . html_writer::tag('ul', $summary, ['class' => 'mb-0']),
        'sy-bloque card card-body mb-3'
    );
}
if ($isdelivery && in_array($operation, [decision_service::APPROVE, decision_service::SENDBACK], true)) {
    // The approval is academic: it does not replace the pedagogical validation of CREA (RN-INS-40, CA-INS-08.7).
    echo $OUTPUT->notification(s(get_string('ins:approvalscope', 'local_syllabus')), 'info', false);
    // The comments of the disciplinary reviewers support the valuation; the decision is only the lead's (CA-INS-10.2).
    echo \local_syllabus\output\delivery_review::comments($id, (int) $USER->id, $topicmenu, false);
}
$form->display();
echo $OUTPUT->footer();
