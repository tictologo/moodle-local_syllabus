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
 * A request to CREA: identification, fields, contexts of use with their warnings, checklist, packages and history
 * (HU-SOL-01 to 04, 06 to 08); a grouped request shows its subjects and one of them at a time (HU-SOL-05).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\request\checklist;
use local_syllabus\local\request\package_builder;
use local_syllabus\local\request\request_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\tracking\observation_service;
use local_syllabus\local\request\submission;
use local_syllabus\output\page;
use local_syllabus\output\request_state;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$itemid = optional_param('itemid', 0, PARAM_INT);
$title = get_string('sol:title', 'local_syllabus');
$url = page::setup('/request.php', array_filter(['id' => $id, 'itemid' => $itemid]), $title);
$target = page::require_by_id(action::REQUEST_VIEW, target::REQUEST, $id);
$request = request_service::get($id);
$grouped = (int) $request->grouped === 1;
$allitems = request_service::items($id);
try {
    // The subject shown: the one asked for, which must belong to the request, or the first (HU-SOL-05).
    $item = request_service::item($id, $itemid);
} catch (\local_syllabus\local\access\access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$itemid = (int) $item->id;
$itemparams = $grouped ? ['id' => $id, 'itemid' => $itemid] : ['id' => $id];
$subject = subject_service::get((int) $item->subjectid);
$revision = syllabus_service::get_revision((int) $item->syllabusrevid);
if ($grouped) {
    $PAGE->navbar->add(
        get_string('sol:unitlist', 'local_syllabus'),
        new \core\url('/local/syllabus/requests.php', ['unitid' => $request->unitid])
    );
} else {
    $PAGE->navbar->add(
        s($subject->code) . ' · ' . $title,
        new \core\url('/local/syllabus/requests.php', ['subjectid' => $subject->id])
    );
}
$PAGE->navbar->add(s($item->code));
$PAGE->set_title($item->code . ' · ' . $title);

$userid = (int) $USER->id;
$canedit = page::can(action::REQUEST_EDIT, $target);
$cansend = page::can(action::REQUEST_SEND, $target);
$cancancel = page::can(action::REQUEST_CANCEL, $target);
$canexception = page::can(action::REQUEST_EXCEPTION, $target);
$canpackage = page::can(action::PACKAGE_VIEW, $target);
$candecide = page::can(action::REQUEST_DECIDE, $target);
$sent = $request->status === request_service::SENT;
$preparing = in_array($request->status, [request_service::DRAFT, request_service::RETURNED], true);
// The checklist while the request is prepared: what blocks the submission and what the exception covers (AG-38, AG-39).
// A grouped request is sent only with the list of every subject complete and has no exception (D-095 c).
$lists = $preparing ? checklist::evaluate_items($id) : [];
$criteria = $lists[$itemid] ?? [];
$unmet = $criteria ? checklist::unmet($criteria) : [];
if ($grouped) {
    $stillunmet = [];
    foreach ($lists as $listid => $list) {
        foreach (checklist::unmet($list) as $key) {
            $stillunmet[] = $listid . ':' . $key;
        }
    }
} else {
    $stillunmet = $criteria ? submission::uncovered($request, $criteria) : [];
}
$exceptionstate = request_service::exception_state($request);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($item->code . ' · ' . $subject->name));
if ($grouped) {
    echo html_writer::div(s(get_string('sol:group:of', 'local_syllabus', request_service::codes($allitems))), 'mb-2');
}
$variant = $preparing ? 'warning' : ($request->status === request_service::CANCELLED ? 'secondary' : 'success');
echo html_writer::div(
    page::badge(get_string('sol:status:' . $request->status, 'local_syllabus'), $variant)
    . request_state::exception_mark($request),
    'mb-3'
);

$archived = $candecide && $sent && \local_syllabus\local\request\reception::archived($request);
if ($archived) {
    echo $OUTPUT->notification(get_string('sol:archivedreturn', 'local_syllabus'), 'warning', false);
}
$buttons = '';
$actions = [
    [$canedit, '/local/syllabus/request_edit.php', $itemparams, 'sol:edit'],
    [$canedit, '/local/syllabus/request_contexts.php', $itemparams, 'sol:contexts:edit'],
    [$canedit, '/local/syllabus/request_revision.php', $itemparams, 'sol:revision:change'],
    [$cansend, '/local/syllabus/request_action.php', ['id' => $id, 'do' => 'send'], 'sol:send'],
    // The exception is offered while some criterion is unmet and not covered yet (HU-SOL-07).
    [
        $canexception && $stillunmet && !$grouped,
        '/local/syllabus/request_action.php',
        ['id' => $id, 'do' => 'exception'],
        'sol:exception',
    ],
    [$cancancel, '/local/syllabus/request_action.php', ['id' => $id, 'do' => 'cancel'], 'sol:cancel'],
    // CREA reception decides a sent request and closes an admitted one (HU-SOL-09, D-069).
    // A request of an archived unit or subject is only returned (D-096 a).
    [$candecide && $sent && !$archived, '/local/syllabus/request_action.php', ['id' => $id, 'do' => 'admit'], 'sol:admit'],
    [$candecide && $sent, '/local/syllabus/request_action.php', ['id' => $id, 'do' => 'return'], 'sol:return'],
    [$candecide && !$sent, '/local/syllabus/request_action.php', ['id' => $id, 'do' => 'close'], 'sol:close'],
];
foreach ($actions as [$allowed, $path, $params, $key]) {
    if ($allowed) {
        $primary = in_array($key, ['sol:send', 'sol:admit'], true);
        $type = $primary ? \core\output\single_button::BUTTON_PRIMARY : \core\output\single_button::BUTTON_SECONDARY;
        $button = new \core\output\single_button(new \core\url($path, $params), get_string($key, 'local_syllabus'), 'get', $type);
        // Sending is blocked in the page while criteria remain unmet and uncovered; the server checks it again (AG-39).
        $button->disabled = $key === 'sol:send' && $stillunmet;
        $buttons .= $OUTPUT->render($button);
    }
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

if ($target->status === target::STATUS_ITEM_ARCHIVED && $cancancel) {
    // The way out of a request trapped by an archived subject (Codex S16-S19, H4).
    echo $OUTPUT->notification(get_string('sol:itemarchived', 'local_syllabus'), 'warning', false);
}

// Subjects of a grouped request: each with its list, the one shown marked; removed only while never sent (HU-SOL-05).
if ($grouped) {
    echo $OUTPUT->heading(get_string('sol:subjects', 'local_syllabus'), 3);
    $removable = $canedit && !(int) $request->timesent && count($allitems) > 1;
    // With an archived subject the request is read only: its owner may still take that subject out (Codex S16-S19, H4).
    $itemarchived = $target->status === target::STATUS_ITEM_ARCHIVED && $cancancel && !(int) $request->timesent
        && count($allitems) > 1;
    $subjectstatus = $DB->get_records_list('local_syllabus_subject', 'id', array_map(
        fn(\stdClass $row): int => (int) $row->subjectid,
        $allitems
    ), '', 'id, status');
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla sy-items';
    $table->head = [get_string('sol:code', 'local_syllabus'), get_string('subject:name', 'local_syllabus'),
        get_string('sol:checklist', 'local_syllabus'), get_string('actions')];
    $names = $DB->get_records_list('local_syllabus_subject', 'id', array_map(
        fn(\stdClass $row): int => (int) $row->subjectid,
        $allitems
    ), '', 'id, name');
    foreach ($allitems as $row) {
        $progress = '—';
        if (isset($lists[(int) $row->id])) {
            [$met, $total, $percent] = checklist::progress($lists[(int) $row->id]);
            $progress = page::progress_bar($met, $total, $percent);
        }
        $actions = page::row_action(
            new \core\url('/local/syllabus/request.php', ['id' => $id, 'itemid' => $row->id]),
            'i/abrir',
            get_string('sol:open', 'local_syllabus', $row->code)
        );
        $archivedrow = (int) ($subjectstatus[(int) $row->subjectid]->status ?? 1) !== 1;
        if ($removable || ($itemarchived && $archivedrow)) {
            $actions .= html_writer::start_tag('form', ['method' => 'post', 'class' => 'd-inline',
                'action' => (new \core\url('/local/syllabus/request_items.php'))->out(false)])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $id])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'do', 'value' => 'remove'])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'itemid', 'value' => $row->id])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'lockversion',
                    'value' => (int) $request->lockversion])
                . html_writer::tag('button', s(get_string('sol:group:remove', 'local_syllabus')), [
                    'type' => 'submit', 'class' => 'btn btn-sm btn-outline-secondary',
                    'aria-label' => get_string('sol:group:removeitem', 'local_syllabus', $row->code)])
                . html_writer::end_tag('form');
        }
        $label = s($row->code);
        $table->data[] = [
            (int) $row->id === $itemid ? html_writer::tag('strong', $label, ['aria-current' => 'true']) : $label,
            s(format_string($names[(int) $row->subjectid]->name ?? '', true, ['escape' => false])),
            $progress,
            $actions,
        ];
    }
    echo html_writer::table($table);
    if ($canedit && !(int) $request->timesent && count($allitems) < request_service::MAX_ITEMS) {
        $offered = request_service::groupable((int) $request->unitid, $id);
        if ($offered) {
            $label = get_string('sol:group:add', 'local_syllabus');
            $select = html_writer::label($label, 'sy-additem', true, ['class' => 'me-2 mr-2'])
                . html_writer::select($offered, 'subjectid', '', ['' => 'choosedots'], ['id' => 'sy-additem',
                    'class' => 'custom-select form-select w-auto me-2 mr-2', 'required' => 'required']);
            echo html_writer::tag('form', html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey',
                    'value' => sesskey()])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'id', 'value' => $id])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'do', 'value' => 'add'])
                . html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'lockversion',
                    'value' => (int) $request->lockversion])
                . $select
                . html_writer::tag('button', s(get_string('add')), ['type' => 'submit', 'class' => 'btn btn-secondary']), [
                'method' => 'post',
                'class' => 'form-inline d-flex align-items-center mb-3',
                'action' => (new \core\url('/local/syllabus/request_items.php'))->out(false),
            ]);
        }
    }
    echo $OUTPUT->heading(s($item->code . ' · ' . $subject->name), 3);
}

// Identification and fields of the request.
$ident = syllabus_service::identification((int) $revision->id);
$rows = [
    get_string('sol:type', 'local_syllabus') => s(get_string('sol:type:' . $request->interventiontype, 'local_syllabus')),
    get_string('sol:ownerunit', 'local_syllabus') => s($ident->unit->code . ' · ' . $ident->unit->name),
    get_string('subject:credits', 'local_syllabus') => $ident->credits === null ? '—' : (int) $ident->credits,
    get_string('subject:hours', 'local_syllabus') => (int) $ident->hoursdirect . ' + ' . (int) $ident->hoursindep . ' = '
        . (int) $ident->total,
    get_string('sol:revision', 'local_syllabus') => s(syllabus_service::label($revision, (string) $subject->code)),
];
if ($item->noncurrentreason) {
    $rows[get_string('sol:revision:reason', 'local_syllabus')] = s($item->noncurrentreason);
}
foreach (
    ['description' => $request->description, 'scope' => $item->scope, 'duration' => $request->duration,
        'population' => $request->population, 'requirements' => $request->requirements] as $field => $value
) {
    $rows[get_string('sol:field:' . $field, 'local_syllabus')] = $value === null || $value === '' ? '—'
        : format_text($value, FORMAT_PLAIN);
}
$rows[get_string('sol:field:desireddate', 'local_syllabus')] = (int) $request->desireddate
    ? userdate((int) $request->desireddate, get_string('strftimedate', 'langconfig'), institutional_clock::timezone()->getName())
        . ' · ' . s(get_string('sol:desireddate:note', 'local_syllabus'))
    : '—';
if ((int) $item->nonewinputs) {
    $rows[get_string('sol:field:nonewinputsjust', 'local_syllabus')] = $item->nonewinputsjust === null ? '—'
        : format_text($item->nonewinputsjust, FORMAT_PLAIN);
}
if ($item->material !== null) {
    $rows[get_string('sol:field:material', 'local_syllabus')] = format_text($item->material, FORMAT_PLAIN);
}
if ($item->adaptations !== null) {
    $rows[get_string('sol:field:adaptations', 'local_syllabus')] = format_text($item->adaptations, FORMAT_PLAIN);
}
if ($exceptionstate) {
    $markkey = $exceptionstate === request_service::EXCEPTION_USED ? 'sol:exception:mark' : 'sol:exception:grantedmark';
    $rows[get_string($markkey, 'local_syllabus')] = s($request->exceptionreason);
}
if ($item->admissibility === 'returned' && $item->admissreason !== null) {
    $rows[get_string('sol:return:reason', 'local_syllabus')] = format_text($item->admissreason, FORMAT_PLAIN);
}
// The dates are shown apart: preparation, submission, complete reception and admission; production and the committed
// delivery belong to Virtualización and are never inferred here (RN-SOL-28, RN-GEN-13, CA-SOL-10.7, CA-GEN-08.7).
$when = fn(int $time): string => $time ? userdate(
    $time,
    get_string('strftimedatetimeshort', 'langconfig'),
    institutional_clock::timezone()->getName()
) : '—';
$entries = recorder::get_for_entity(request_service::ENTITY, $id);
$admission = array_filter(
    $entries,
    fn(\stdClass $entry): bool => $entry->action === 'request_admit'
);
$admission = $admission ? end($admission) : null;
$rows[get_string('sol:date:preparation', 'local_syllabus')] = $when((int) $request->timecreated);
$rows[get_string('sol:date:sent', 'local_syllabus')] = $when((int) $request->timesent);
$rows[get_string('sol:date:received', 'local_syllabus')] = $when((int) $request->timereceived);
$rows[get_string('sol:date:admitted', 'local_syllabus')] = $admission ? $when((int) $admission->timecreated) : '—';
$rows[get_string('sol:date:production', 'local_syllabus')] = s(get_string('sol:date:notavailable', 'local_syllabus'));
$rows[get_string('sol:date:committed', 'local_syllabus')] = s(get_string('sol:date:notavailable', 'local_syllabus'));
$list = '';
foreach ($rows as $label => $value) {
    $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3']) . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
}
echo html_writer::tag('dl', $list, ['class' => 'row']);

// Contexts of use with the modality warning (D-030).
echo $OUTPUT->heading(get_string('sol:contexts', 'local_syllabus'), 3);
$contexts = request_service::contexts((int) $item->id);
if (!$contexts) {
    echo $OUTPUT->notification(get_string('sol:check:nocontexts', 'local_syllabus'), 'info', false);
} else {
    $table = new html_table();
    $table->head = [get_string('sol:context:plan', 'local_syllabus'), get_string('sol:context:use', 'local_syllabus'),
        get_string('sol:context:justification', 'local_syllabus')];
    foreach ($contexts as $context) {
        $use = $context->modalityname === null ? '—' : format_string($context->modalityname);
        $authorised = (int) $context->usemodalityid
            ? request_service::modality_warning($context, (int) $context->usemodalityid) : null;
        if ($authorised !== null) {
            $use .= html_writer::div(
                s(request_service::modality_warning_text((string) $context->programname, $authorised)),
                'sy-aviso small'
            );
        }
        $table->data[] = [
            s($context->programcode . ' · ' . $context->plancode . ' · ' . $context->planname),
            $use,
            $context->justification === null ? '—' : format_text($context->justification, FORMAT_PLAIN),
        ];
    }
    echo html_writer::table($table);
}

// Checklist: the same computation as the submission (RN-SOL-11).
if ($preparing) {
    echo $OUTPUT->heading(get_string('sol:checklist', 'local_syllabus'), 3);
    [$met, $total, $percent] = checklist::progress($criteria);
    echo html_writer::div(page::progress_bar($met, $total, $percent), 'mb-2');
    if ($cansend && $stillunmet && $grouped) {
        echo $OUTPUT->notification(get_string('sol:group:blocked', 'local_syllabus'), 'info', false);
    } else if ($cansend && $stillunmet) {
        echo $OUTPUT->notification(s(get_string('sol:send:blocked', 'local_syllabus', implode('; ', array_map(
            fn(string $key): string => $criteria[$key]->label,
            $stillunmet
        )))), 'info', false);
    }
    $items = '';
    // The curriculum manager and whoever reads the deliveries see the names of the resources; any other reader of the
    // request sees each criterion with its resources counted (Codex S16-S19 H3, D-099 b).
    $readsdeliveries = checklist::reads_resources((int) $USER->id, (int) $subject->id);
    foreach (checklist::for_reader($criteria, $readsdeliveries) as $criterion) {
        $state = $criterion->met ? page::badge(get_string('sol:met', 'local_syllabus'), 'success')
            : page::badge(get_string('sol:unmet', 'local_syllabus'), 'warning');
        if ($criterion->met && $criterion->pendingcrea) {
            $state .= ' ' . page::badge(get_string('sol:pendingcrea', 'local_syllabus'), 'info');
        }
        $detail = $criterion->detail !== '' ? html_writer::div(s($criterion->detail), 'small text-muted') : '';
        if (!$criterion->met && $readsdeliveries && in_array($criterion->key, [checklist::INPUTS, checklist::RESOURCES], true)) {
            // Straight to the inputs of the course that fix it (RE-004); the page checks the permission again.
            $detail .= html_writer::div(html_writer::link(
                new \core\url('/local/syllabus/deliveries.php', ['subjectid' => (int) $subject->id]),
                s(get_string('sol:check:gotoinputs', 'local_syllabus'))
            ), 'small');
        }
        $items .= html_writer::tag('li', $state . ' ' . s($criterion->label) . $detail, ['class' => 'list-group-item',
            'data-criterion' => $criterion->key]);
    }
    echo html_writer::tag('ul', $items, ['class' => 'list-group mb-3 sy-checklist']);
}

// Findings recorded after the delivery of earlier projects of the subject: background of an update or a redesign
// (HU-SEG-10, RN-SEG-23, CA-SEG-10.2). Only for who reads the tracking: the curriculum manager reads requests, not
// findings (D-095 b).
if ($preparing && page::can(action::TRACKING_VIEW, $target)) {
    $findings = observation_service::findings_of_subject((int) $subject->id);
    if ($findings) {
        echo $OUTPUT->heading(get_string('track:background', 'local_syllabus'), 3);
        $list = '';
        foreach ($findings as $finding) {
            $list .= html_writer::tag('li', s($finding->code) . ' · ' . format_text($finding->content, FORMAT_PLAIN), [
                'class' => 'list-group-item', 'data-finding' => $finding->id]);
        }
        echo html_writer::tag('ul', $list, ['class' => 'list-group mb-3 sy-antecedentes']);
    }
}

// Versions of the academic package.
if ($canpackage) {
    $versions = package_builder::versions((int) $item->id);
    if ($versions) {
        echo $OUTPUT->heading(get_string('sol:package', 'local_syllabus'), 3);
        $links = '';
        foreach ($versions as $version) {
            $links .= html_writer::tag('li', html_writer::link(
                new \core\url('/local/syllabus/package.php', ['id' => $version->id]),
                s(get_string('sol:package:version', 'local_syllabus', (int) $version->version))
            ) . ' · ' . userdate(
                (int) $version->timecreated,
                get_string('strftimedatetimeshort', 'langconfig'),
                institutional_clock::timezone()->getName()
            ));
        }
        echo html_writer::tag('ul', $links);
    }
}

// History of the request.
echo $OUTPUT->heading(get_string('sol:history', 'local_syllabus'), 3);
// Each entry shows the previous and new state and its reason or observation, when it has them (CA-SOL-12.1).
$detail = function (\stdClass $entry): string {
    $details = (array) $entry->details;
    $text = '';
    if (isset($details['to'])) {
        $from = isset($details['from']) ? get_string('sol:status:' . $details['from'], 'local_syllabus') . ' → ' : '';
        $text .= ' · ' . s($from . get_string('sol:status:' . $details['to'], 'local_syllabus'));
    }
    $reason = $details['reason'] ?? ($details['note'] ?? null);
    if (is_string($reason) && $reason !== '' && $entry->action !== 'access_denied') {
        $text .= ' · ' . s($reason);
    }
    return $text;
};
$items = '';
foreach (array_reverse($entries) as $entry) {
    $actor = core_user::get_user((int) $entry->actorid, 'id, firstname, lastname, firstnamephonetic, lastnamephonetic, '
        . 'middlename, alternatename');
    $as = $entry->capacity === 'substitute' ? ' (' . get_string('sol:assubstitute', 'local_syllabus') . ')' : '';
    $items .= html_writer::tag('li', userdate(
        (int) $entry->timecreated,
        get_string('strftimedatetimeshort', 'langconfig'),
        institutional_clock::timezone()->getName()
    ) . ' · ' . s(get_string('sol:history:' . $entry->action, 'local_syllabus'))
        . ' · ' . s($actor ? fullname($actor) : '') . s($as) . $detail($entry));
}
echo html_writer::tag('ul', $items, ['class' => 'sy-historial']);
echo $OUTPUT->footer();
