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
 * A project of virtualisation: its stage, state and dates as the provider reports them, the comparison of revisions, the
 * novelties, the observations, the projects of the subject and their findings (HU-SEG-01, 03, 05, 06, 07, 10, 11). A
 * receiving programme reads only the state, the percentage and the block (HU-SEG-04, RN-SEG-24).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\api\dto\project_status;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\request\request_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\tracking\observation_service;
use local_syllabus\local\tracking\revision_comparison;
use local_syllabus\local\tracking\simulated_provider;
use local_syllabus\local\tracking\tracking_service;
use local_syllabus\output\page;
use local_syllabus\output\tracking_presenter;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$viewerunitid = optional_param('unitid', 0, PARAM_INT);
$title = get_string('nav:tracking', 'local_syllabus');
$params = ['id' => $id] + ($viewerunitid ? ['unitid' => $viewerunitid] : []);
page::setup('/tracking_project.php', $params, $title);
try {
    $data = tracking_service::project((int) $USER->id, $id, $viewerunitid);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$item = $data->item;
if ($data->owner && !tracking_service::is_project($item)) {
    // An item that CREA reception has not admitted is not a project: the owner goes to the request (RN-SOL-17).
    redirect(new \core\url('/local/syllabus/request.php', ['id' => $item->requestid]));
}
$status = $data->status;
$origin = $status ? ' ' . tracking_presenter::origin($status) : '';
$backunit = $viewerunitid ?: (int) $item->unitid;
$PAGE->navbar->add($title, new \core\url('/local/syllabus/tracking.php', ['unitid' => $backunit]));
$PAGE->navbar->add(s($item->code));
$PAGE->set_title($item->code . ' · ' . $title);

$when = fn(?int $time): string => $time ? userdate(
    $time,
    get_string('strftimedatetimeshort', 'langconfig'),
    institutional_clock::timezone()->getName()
) : '—';

echo $OUTPUT->header();
echo $OUTPUT->heading(s($item->code . ' · ' . $item->subjectname));
echo html_writer::div(
    tracking_presenter::stage($data->stage, $status) . ' ' . tracking_presenter::blocked($status),
    'mb-3'
);

if (!$data->owner) {
    // A receiving programme: unit that owns the subject, state, percentage and block; nothing else (D-012, D-065).
    echo $OUTPUT->notification(get_string('track:readonly', 'local_syllabus'), 'info', false);
    $rows = [
        get_string('participation:owner', 'local_syllabus') => s($item->unitcode . ' · ' . $item->unitname),
        get_string('track:state', 'local_syllabus') => tracking_presenter::state($status),
        get_string('track:progress', 'local_syllabus') => tracking_presenter::progress($status),
    ];
    $list = '';
    foreach ($rows as $label => $value) {
        $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3'])
            . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
    }
    echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);
    echo $OUTPUT->footer();
    exit;
}

$target = target::request((int) $item->requestid);
$canobserve = page::can(action::TRACKING_OBSERVE, $target);
$cansimulate = page::can(action::TRACKING_SIMULATE, $target) && simulated_provider::enabled()
    && $item->admissibility === 'admitted';
$request = request_service::get((int) $item->requestid);
$finished = $status && $status->state === 'delivered';
$action = fn(string $do, array $extra = []): \core\url => new \core\url(
    '/local/syllabus/tracking_action.php',
    ['id' => $id, 'do' => $do] + $extra
);

$buttons = '';
if ($canobserve) {
    $buttons .= $OUTPUT->single_button($action('observe'), get_string('track:observe', 'local_syllabus'), 'get');
    if ($finished) {
        $buttons .= $OUTPUT->single_button($action('finding'), get_string('track:finding', 'local_syllabus'), 'get');
    }
}
if ($cansimulate) {
    $buttons .= $OUTPUT->single_button($action('simulate'), get_string('track:simulate', 'local_syllabus'), 'get');
    $buttons .= $OUTPUT->single_button($action('novelty'), get_string('track:novelty:add', 'local_syllabus'), 'get');
    // The adoption also needs the capability of Virtualización, without doanything (CA-SEG-08.4, 08.5).
    if (has_capability(\local_syllabus\local\request\adoption::CAPABILITY, \core\context\system::instance(), null, false)) {
        $buttons .= $OUTPUT->single_button($action('adopt'), get_string('track:adopt', 'local_syllabus'), 'get');
    }
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

// Summary: what the provider reports and what Syllabus knows; the rest is "not available" (CA-SEG-01.3, 03.2, 03.3).
$entries = recorder::get_for_entity(request_service::ENTITY, (int) $item->requestid);
$admission = array_filter($entries, fn(stdClass $entry): bool => $entry->action === 'request_admit');
$admission = $admission ? end($admission) : null;
$revision = $data->revisions['project'];
$contexts = [];
foreach ($data->contexts as $context) {
    $contexts[] = s($context->programcode . ' · ' . $context->plancode . ' · ' . $context->planname);
}
$rows = [
    get_string('track:state', 'local_syllabus') => tracking_presenter::state($status),
    get_string('track:phase', 'local_syllabus') => tracking_presenter::unavailable(),
    get_string('track:progress', 'local_syllabus') => tracking_presenter::progress($status),
    get_string('track:queue', 'local_syllabus') => $status && $status->queueposition
        ? (int) $status->queueposition . $origin : tracking_presenter::unavailable(),
    get_string('track:responsible', 'local_syllabus') => tracking_presenter::unavailable(),
    get_string('sol:date:received', 'local_syllabus') => s($when((int) $request->timereceived)),
    get_string('sol:date:admitted', 'local_syllabus') => $admission ? s($when((int) $admission->timecreated)) : '—',
    get_string('track:accepted', 'local_syllabus') => tracking_presenter::reported_date($status ? $status->timeaccepted : null)
        . ($status && $status->timeaccepted ? $origin : ''),
    get_string('sol:date:production', 'local_syllabus') => tracking_presenter::reported_date($status ? $status->timestarted : null)
        . ($status && $status->timestarted ? $origin : ''),
    get_string('sol:date:committed', 'local_syllabus') => ($status && $status->timecommitted
        ? s(tracking_presenter::date($status->timecommitted)) . $origin : tracking_presenter::unavailable())
        . ' ' . tracking_presenter::flag($status, (int) $item->desireddate),
    get_string('sol:field:desireddate', 'local_syllabus') => s(tracking_presenter::date((int) $item->desireddate)),
    get_string('track:package', 'local_syllabus') => '',
    get_string('track:context', 'local_syllabus') => $contexts ? implode('<br>', $contexts) : '—',
    get_string('sol:revision', 'local_syllabus') => s(syllabus_service::label($revision, (string) $item->subjectcode)),
];
if ((int) $item->nonewinputs) {
    $rows[get_string('sol:field:nonewinputsjust', 'local_syllabus')] = $item->nonewinputsjust === null ? '—'
        : format_text($item->nonewinputsjust, FORMAT_PLAIN);
}
$versions = \local_syllabus\local\request\package_builder::versions((int) $item->id);
$links = [];
if (page::can(action::PACKAGE_VIEW, $target)) {
    foreach ($versions as $version) {
        $links[] = html_writer::link(
            new \core\url('/local/syllabus/package.php', ['id' => $version->id]),
            s(get_string('sol:package:version', 'local_syllabus', (int) $version->version))
        );
    }
}
$rows[get_string('track:package', 'local_syllabus')] = $links ? implode(' · ', $links) : '—';
$list = '';
foreach ($rows as $label => $value) {
    $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3']) . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
}
echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);

// Novelties: shown to the owner unit; they are resolved only by the provider, never from here (CA-SEG-07.3).
echo $OUTPUT->heading(get_string('track:novelties', 'local_syllabus'), 3);
$novelties = $status ? $status->novelties : [];
if (!$novelties) {
    echo html_writer::div(get_string('track:novelties:none', 'local_syllabus'), 'sy-vacio mb-3');
} else {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->head = [
        get_string('track:novelty:element', 'local_syllabus'),
        get_string('track:novelty:reason', 'local_syllabus'),
        get_string('track:responsible', 'local_syllabus'),
        get_string('status'),
        get_string('track:novelty:kind', 'local_syllabus'),
        get_string('sol:revision', 'local_syllabus'),
    ];
    if ($cansimulate) {
        $table->head[] = get_string('actions');
    }
    foreach ($novelties as $novelty) {
        $rev = $novelty->syllabusrevid
            ? $DB->get_record('local_syllabus_syllabus_rev', ['id' => $novelty->syllabusrevid], 'id, letter, revnum') : null;
        $row = [
            s($novelty->elementtype . ($novelty->elementkey ? ' · ' . $novelty->elementkey : '')),
            s($novelty->reason),
            $novelty->responsible ? s($novelty->responsible) : tracking_presenter::unavailable(),
            s(get_string($novelty->is_active() ? 'track:novelty:active' : 'track:novelty:resolved', 'local_syllabus')),
            page::badge(get_string($novelty->blocking ? 'track:novelty:blocking' : 'track:novelty:informative', 'local_syllabus')
                . ' · ' . tracking_presenter::origin_text($status), $novelty->blocking ? 'warning' : 'info'),
            $rev ? s(syllabus_service::label($rev, (string) $item->subjectcode)) : '—',
        ];
        if ($cansimulate) {
            $row[] = $novelty->is_active() ? html_writer::link(
                $action('resolve', ['nov' => $novelty->id]),
                s(get_string('track:novelty:resolve', 'local_syllabus'))
            ) : '';
        }
        $table->data[] = $row;
    }
    echo html_writer::table($table);
    echo html_writer::div(s(get_string('track:novelty:flow', 'local_syllabus')), 'small text-muted mb-3');
}

// Revisions: the one of the project, the ones the plans adopted and the current one (HU-SEG-05).
echo $OUTPUT->heading(get_string('track:revisions', 'local_syllabus'), 3);
$diff = function (?string $difference): string {
    if ($difference === null) {
        return '—';
    }
    return s(get_string('track:diff:' . $difference, 'local_syllabus'));
};
$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->head = [get_string('track:revision:which', 'local_syllabus'), get_string('sol:revision', 'local_syllabus'),
    get_string('track:revision:difference', 'local_syllabus')];
$code = (string) $item->subjectcode;
$table->data[] = [s(get_string('track:revision:project', 'local_syllabus')), s(syllabus_service::label($revision, $code)), '—'];
foreach ($data->revisions['adopted'] as $plancode => $entry) {
    $table->data[] = [
        s(get_string('track:revision:adopted', 'local_syllabus', $plancode)),
        $entry['revision'] ? s(syllabus_service::label($entry['revision'], $code)) : '—',
        $diff($entry['diff']),
    ];
}
$current = $data->revisions['current'];
$table->data[] = [
    s(get_string('track:revision:current', 'local_syllabus')),
    $current ? s(syllabus_service::label($current, $code)) : '—',
    $diff($data->revisions['currentdiff']),
];
echo html_writer::table($table);

// Observations of tracking (HU-SEG-06): original text kept; the response of CREA is linked to it.
echo $OUTPUT->heading(get_string('track:observations', 'local_syllabus'), 3);
if (!$data->observations) {
    echo html_writer::div(get_string('track:observations:none', 'local_syllabus'), 'sy-vacio mb-3');
}
$items = '';
foreach ($data->observations as $observation) {
    $by = s($observation->authorname) . ($observation->capacity === 'substitute'
        ? ' (' . s(get_string('sol:assubstitute', 'local_syllabus')) . ')' : '');
    $text = html_writer::div(format_text($observation->content, FORMAT_PLAIN), 'sy-observacion-texto');
    $text .= html_writer::div(
        $when((int) $observation->timecreated) . ' · ' . $by . ' · '
        . page::badge(
            get_string('track:observation:' . $observation->status, 'local_syllabus'),
            $observation->status === 'open' ? 'warning' : 'success'
        ),
        'small text-muted'
    );
    if ($observation->status === observation_service::ATTENDED) {
        // Only the simulated provider registers a response, so the origin recorded with it is always simulated.
        $text .= html_writer::div(
            s(get_string('track:response', 'local_syllabus')) . ': ' . format_text($observation->response, FORMAT_PLAIN)
            . html_writer::div(
                s($observation->respondername) . ' · ' . $when((int) $observation->timeresponded) . ' · '
                . page::badge(get_string('track:simulated', 'local_syllabus'), 'info'),
                'small text-muted'
            ),
            'sy-observacion-respuesta'
        );
    } else if ($cansimulate) {
        $text .= html_writer::link(
            $action('respond', ['obs' => $observation->id]),
            s(get_string('track:respond', 'local_syllabus'))
        );
    }
    $items .= html_writer::tag('li', $text, ['class' => 'list-group-item', 'data-observation' => $observation->id]);
}
if ($items) {
    echo html_writer::tag('ul', $items, ['class' => 'list-group mb-3 sy-observaciones']);
}

// Projects of the subject and findings after the delivery (HU-SEG-10, RN-SEG-17, RN-SEG-23).
echo $OUTPUT->heading(get_string('track:projects', 'local_syllabus'), 3);
$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->head = [get_string('track:project', 'local_syllabus'), get_string('sol:revision', 'local_syllabus'),
    get_string('track:stage', 'local_syllabus'), get_string('sol:date:received', 'local_syllabus'),
    get_string('track:package', 'local_syllabus')];
foreach ($data->projects as $project) {
    $packages = [];
    foreach ($project->versions as $version) {
        $packages[] = s(get_string('sol:package:version', 'local_syllabus', (int) $version->version));
    }
    $table->data[] = [
        (int) $project->id === (int) $item->id
            ? s($project->code) . ' ' . page::badge(get_string('track:thisproject', 'local_syllabus'), 'info')
            : html_writer::link(new \core\url('/local/syllabus/tracking_project.php', ['id' => $project->id]), s($project->code)),
        s(syllabus_service::label($project, $code)),
        tracking_presenter::stage($project->stage, $project->status),
        s($when((int) $project->timereceived)),
        $packages ? implode(' · ', $packages) : '—',
    ];
}
echo html_writer::table($table);

echo $OUTPUT->heading(get_string('track:findings', 'local_syllabus'), 3);
if (!$data->findings) {
    echo html_writer::div(get_string('track:findings:none', 'local_syllabus'), 'sy-vacio mb-3');
}
$items = '';
foreach ($data->findings as $finding) {
    $items .= html_writer::tag('li', html_writer::div(format_text($finding->content, FORMAT_PLAIN))
        . html_writer::div($when((int) $finding->timecreated) . ' · ' . s($finding->authorname), 'small text-muted'), [
            'class' => 'list-group-item', 'data-finding' => $finding->id]);
}
if ($items) {
    echo html_writer::tag('ul', $items, ['class' => 'list-group mb-3 sy-hallazgos']);
}

// History of the project: every simulated change keeps the previous and the new state and its origin (CA-SEG-02.6).
echo $OUTPUT->heading(get_string('track:history', 'local_syllabus'), 3);
$items = '';
foreach (array_reverse($data->history) as $entry) {
    $details = (array) $entry->details;
    $text = $when((int) $entry->timecreated) . ' · ' . s(get_string('track:history:' . $entry->action, 'local_syllabus'));
    if (isset($details['to']) && $entry->action === 'sim_state_set') {
        $from = isset($details['from']) ? get_string('track:state:' . $details['from'], 'local_syllabus') . ' → ' : '';
        $text .= ' · ' . s($from . get_string('track:state:' . $details['to'], 'local_syllabus'));
    }
    // The origin recorded with the change; the entries of the simulation are all simulated.
    $text .= ' · ' . s(($details['origin'] ?? project_status::ORIGIN_SIMULATED) === project_status::ORIGIN_SIMULATED
        ? get_string('track:simulated', 'local_syllabus') : get_string('track:origin:real', 'local_syllabus'));
    $items .= html_writer::tag('li', $text);
}
if ($items === '') {
    echo html_writer::div(s(get_string('track:history:none', 'local_syllabus')), 'sy-vacio mb-3');
} else {
    echo html_writer::tag('ul', $items, ['class' => 'sy-historial']);
}
echo $OUTPUT->footer();
