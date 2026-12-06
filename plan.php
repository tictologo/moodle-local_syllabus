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
 * A study plan: header, classification and structure by level, with own and common subjects (HU-PLA-01, 02, 07, 09).
 *
 * The buttons are only a guide: every operation checks the permission and the classification again (CA-PLA-02.6).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\plan\contribution_service;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\plan\requisite_service;
use local_syllabus\local\subject\dedication;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\tracking\plan_indicators;
use local_syllabus\local\tracking\tracking_service;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\plan_revision_target;
use local_syllabus\output\page;
use local_syllabus\output\tracking_presenter;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$onlyvirtualised = optional_param('virtualised', 0, PARAM_BOOL);
$tab = optional_param('tab', 'courses', PARAM_ALPHA);
$tab = in_array($tab, ['courses', 'matrix', 'approval'], true) ? $tab : 'courses';
$params = ['id' => $id, 'tab' => $tab] + ($onlyvirtualised ? ['virtualised' => 1] : []);
$url = page::setup('/plan.php', $params, get_string('plans', 'local_syllabus'));
$target = page::require_by_id(action::PLAN_VIEW, target::PLAN, $id);
$plan = plan_service::get($id);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $plan->unitid], 'id, code, name', MUST_EXIST);
$PAGE->set_title($plan->code . ' · ' . $plan->name);
page::add_plan_crumbs((int) $unit->id);
$PAGE->navbar->add($plan->code);

$canedit = page::can(action::PLAN_EDIT, $target);
$approved = (int) $plan->currentrevid;
$revision = plan_service::shown_revision($plan);
$pending = $revision && $revision->status === plan_service::PENDING;
$candecide = $pending && page::can(action::PLAN_APPROVE, target::plan_revision((int) $revision->id));
$canverify = $approved && page::can(action::PLAN_VERIFY, $target);
$decisionurl = fn(string $do): \core\url => new \core\url(
    '/local/syllabus/decision.php',
    ['type' => plan_revision_target::TYPE, 'id' => (int) $revision->id, 'do' => $do]
);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($plan->code . ' · ' . $plan->name));
if (assignment_service::is_vacant((int) $unit->id)) {
    // Without academic authority the approval of the plan waits (D-017, CA-PLA-16.5).
    echo $OUTPUT->notification(get_string('vacancy:alert', 'local_syllabus', s($unit->code . ' ' . $unit->name)), 'warning', false);
}
$structure = $DB->get_field('local_syllabus_catalog_item', 'name', ['id' => $plan->structureid]);
$rows = [
    get_string('plan:actref', 'local_syllabus') => s($plan->actref),
    get_string('plan:structure', 'local_syllabus') => s($structure) . ' · ' . (int) $plan->levels,
    get_string('plan:approval', 'local_syllabus') => $approved
        ? page::badge(get_string('plan:approved', 'local_syllabus'), 'success')
        : page::badge(get_string('plan:draft', 'local_syllabus')),
    get_string('plan:classification', 'local_syllabus') => $approved
        ? s(get_string('plan:' . $plan->classification, 'local_syllabus')) : '—',
    get_string('plan:revision', 'local_syllabus') => $revision
        ? (int) $revision->revnum . ' · ' . s(get_string('plan:rev' . $revision->status, 'local_syllabus')) : '—',
];
if ($approved) {
    // Independent of the academic approval (HU-PLA-04).
    $verification = get_string('plan:verification' . (int) $plan->verification, 'local_syllabus');
    $rows[get_string('plan:verification', 'local_syllabus')] = s($verification)
        . ($plan->verificationnote ? ' · ' . s($plan->verificationnote) : '');
}
$list = '';
foreach ($rows as $label => $value) {
    $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3']) . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
}
echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);

$buttons = '';
$writable = $canedit && !$pending && plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION);
if ($writable) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/participation_edit.php', ['planid' => $id]),
        get_string('participation:add', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
if ($canedit && !$approved && !$pending) {
    $buttons .= $OUTPUT->single_button(new \core\url('/local/syllabus/plan_edit.php', ['id' => $id]), get_string('edit'), 'get');
}
if ($canedit && $revision && $revision->status === plan_service::DRAFT) {
    $buttons .= $OUTPUT->single_button($decisionurl('submit'), get_string('decision:submit', 'local_syllabus'), 'get');
}
if ($canedit && $pending) {
    $buttons .= $OUTPUT->single_button($decisionurl('withdraw'), get_string('decision:withdraw', 'local_syllabus'), 'get');
}
if ($candecide) {
    $buttons .= $OUTPUT->single_button(
        $decisionurl('approve'),
        get_string('decision:approve', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
    $buttons .= $OUTPUT->single_button($decisionurl('return'), get_string('decision:return', 'local_syllabus'), 'get');
}
if ($canverify) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/plan_action.php', ['id' => $id, 'do' => 'verify']),
        get_string('plan:verify', 'local_syllabus'),
        'get'
    );
}
if ($canedit && $approved) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/plan_action.php', ['id' => $id, 'do' => 'classify']),
        get_string('plan:classify', 'local_syllabus'),
        'get'
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

if ($pending) {
    // While pending, nothing of the plan changes (RN-APR-10).
    echo $OUTPUT->notification(get_string('plan:pendingnotice', 'local_syllabus'), 'info', false);
}

$entries = $revision ? participation_service::entries((int) $revision->id, (int) $unit->id) : [];
// Tabs of the plan (P-051, RB-008): the courses by level, the articulation matrix and the approval record.
$tabs = [];
foreach (['courses' => 'plan:tab:courses', 'matrix' => 'plan:tab:matrix', 'approval' => 'plan:tab:approval'] as $tabid => $key) {
    $tabs[] = new \core\output\tabobject($tabid, new \core\url($url, ['tab' => $tabid]), get_string($key, 'local_syllabus'));
}
echo page::tabs($tabs, $tab, get_string('plan:tabs', 'local_syllabus'));
if ($tab === 'courses' && !$entries) {
    echo $OUTPUT->notification(get_string('participation:none', 'local_syllabus'), 'info', false);
}
// Preparation and virtualisation of each subject, apart, and the indicators of the plan (HU-PLA-14, D-022). The state of
// virtualisation comes from the provider (simulated in the MVP): without an answer it is "not available", never "not
// virtualised", and the preparation never depends on it (CA-PLA-14.5).
$indicators = plan_indicators::for_entries($plan, $entries);
// The virtualisation is shown only to who reads the tracking: of the own subjects with tracking_view, of the common
// ones with tracking_view_received; whoever only reads the plan does not see it (HU-SEG-04, D-012).
$planunit = target::unit((int) $plan->unitid);
$seeown = page::can(action::TRACKING_VIEW, $planunit);
$seecommon = page::can(action::TRACKING_VIEW_RECEIVED, $planunit);
$showvirtual = $seeown || $seecommon;
$visible = [];
foreach ($entries as $entry) {
    if ($entry->common ? $seecommon : $seeown) {
        $visible[(int) $entry->subjectid] = true;
    }
}
$onlyvirtualised = $onlyvirtualised && $showvirtual;
$coursetypes = $DB->get_records_menu('local_syllabus_catalog_item', ['catalogtype' => 'coursetype'], '', 'id, name');
if ($entries && $tab === 'courses') {
    $total = (int) $indicators->unique;
    $values = [
        'plan:ind:unique' => $total,
        'plan:ind:syllabi' => $indicators->syllabi . ' / ' . $total,
        'plan:ind:deliveries' => $indicators->deliveries . ' / ' . $total,
    ];
    if ($showvirtual) {
        // Only the subjects whose tracking the user may read count, each with the origin its provider reported.
        $counted = 0;
        $unavailable = 0;
        $origins = [];
        foreach ($visible as $subjectid => $unused) {
            $row = $indicators->rows[$subjectid];
            $counted += $row->counted ? 1 : 0;
            $unavailable += $row->item && !$row->status ? 1 : 0;
            if ($row->status) {
                $origins[tracking_presenter::origin_text($row->status)] = true;
            }
        }
        $label = $origins ? implode(' · ', array_keys($origins)) : get_string('track:unavailable', 'local_syllabus');
        $values['plan:ind:virtualised'] = $counted . ' / ' . count($visible) . ' · ' . $label
            . ($unavailable ? ' · ' . get_string('plan:ind:unavailable', 'local_syllabus', $unavailable) : '');
    }
    $list = '';
    foreach ($values as $key => $value) {
        $list .= html_writer::tag('dt', s(get_string($key, 'local_syllabus')), ['class' => 'col-sm-3'])
            . html_writer::tag('dd', s($value), ['class' => 'col-sm-9', 'data-indicator' => $key]);
    }
    echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha sy-indicadores']);
    if ($showvirtual) {
        echo html_writer::div(html_writer::link(
            new \core\url(
                '/local/syllabus/plan.php',
                ['id' => $id, 'tab' => 'courses'] + ($onlyvirtualised ? [] : ['virtualised' => 1])
            ),
            s(get_string($onlyvirtualised ? 'plan:filter:all' : 'plan:filter:virtualised', 'local_syllabus'))
        ), 'mb-3');
    }
}
$head = [
    get_string('subject:code', 'local_syllabus'),
    get_string('subject:institutionalcode', 'local_syllabus'),
    get_string('subject:name', 'local_syllabus'),
    get_string('subject:coursetype', 'local_syllabus'),
    get_string('subject:credits', 'local_syllabus'),
    get_string('participation:character', 'local_syllabus'),
    get_string('participation:owner', 'local_syllabus'),
    get_string('plan:preparation', 'local_syllabus'),
    get_string('actions'),
];
if ($showvirtual) {
    array_splice($head, -1, 0, [get_string('plan:virtualisation', 'local_syllabus')]);
}
// One table per level of the plan: the levels are separate blocks (CA-PLA-14.8).
$tables = [];
// A new current revision of a syllabus is adopted only by explicit decision (HU-PLA-12, D-012).
$canadopt = $canedit && plan_service::allows($plan->classification, plan_service::OP_ADOPT);
$current = $entries ? $DB->get_records_list(
    'local_syllabus_syllabus',
    'subjectid',
    array_map(fn($entry) => (int) $entry->subjectid, $entries),
    '',
    'subjectid, currentrevid'
) : [];
// The current revisions in one query, not one per row (review of S7 and S8, finding 9).
$currentrevs = $current ? $DB->get_records_list(
    syllabus_service::REVISIONS,
    'id',
    array_filter(array_map(fn($row) => (int) $row->currentrevid, $current)),
    '',
    'id, letter, revnum'
) : [];
// The revision each participation adopted, in one query (AG-31).
$adoptedids = array_filter(array_map(fn($entry) => (int) $entry->adoptedrevid, $entries));
$adoptedrevs = $adoptedids ? $DB->get_records_list(syllabus_service::REVISIONS, 'id', $adoptedids, '', 'id, letter, revnum') : [];
// Prerequisites and corequisites of the revision shown, in one query (HU-PLA-08).
$requisites = [];
foreach ($revision ? requisite_service::for_revision((int) $revision->id) : [] as $requisite) {
    $requisites[(int) $requisite->participationid][$requisite->kind][] = $requisite->requiredcode;
}
$canrequisite = $writable && plan_service::allows($plan->classification, plan_service::OP_REQUISITE);
foreach ($entries as $entry) {
    $name = s($entry->name);
    foreach ($requisites[(int) $entry->participationid] ?? [] as $kind => $codes) {
        $name .= html_writer::div(
            s(get_string('requisite:' . $kind . 'list', 'local_syllabus', implode(', ', $codes))),
            'small text-muted'
        );
    }
    if (isset($adoptedrevs[(int) $entry->adoptedrevid])) {
        $name .= html_writer::div(
            s(get_string('plan:adoptedrevision', 'local_syllabus', syllabus_service::label(
                $adoptedrevs[(int) $entry->adoptedrevid],
                (string) $entry->code
            ))),
            'small text-muted'
        );
    }
    $currentrevid = (int) ($current[$entry->subjectid]->currentrevid ?? 0);
    if ($currentrevid && $currentrevid !== (int) $entry->adoptedrevid && isset($currentrevs[$currentrevid])) {
        $label = syllabus_service::label($currentrevs[$currentrevid], $entry->code);
        $name .= ' ' . page::badge(get_string('plan:newrevision', 'local_syllabus', $label), 'info');
        if ($canadopt) {
            $name .= ' ' . page::row_action(
                new \core\url(
                    '/local/syllabus/plan_action.php',
                    ['id' => $id, 'do' => 'adopt', 'participationid' => $entry->participationid, 'revid' => $currentrevid]
                ),
                'i/adoptar',
                get_string('plan:adopt', 'local_syllabus') . ' · ' . $label,
                'lila'
            );
        }
    }
    if ($entry->credits !== null && !dedication::subject_is_consistent($entry)) {
        $name .= ' ' . page::badge(get_string('subject:inconsistent', 'local_syllabus'), 'warning');
    }
    $owner = $entry->common ? page::badge(get_string('subject:common', 'local_syllabus') . ' · ' . $entry->subjectunitcode, 'info')
        : s($entry->subjectunitcode);
    $actions = '';
    if ((int) $entry->adoptedrevid) {
        // Objectives of the adopted revision and their contribution to the RAP of the programme (HU-PLA-11).
        $actions .= page::row_action(
            new \core\url('/local/syllabus/contribution.php', ['participationid' => $entry->participationid]),
            'i/alineacion',
            get_string('contribution:open', 'local_syllabus') . ' · ' . $entry->code
        );
    }
    if ($canrequisite || isset($requisites[(int) $entry->participationid])) {
        $actions .= page::row_action(
            new \core\url('/local/syllabus/requisites.php', ['participationid' => $entry->participationid]),
            'i/requisitos',
            get_string('requisite:title', 'local_syllabus') . ' · ' . $entry->code
        );
    }
    if ($writable) {
        $actions .= page::row_action(
            new \core\url('/local/syllabus/participation_edit.php', ['id' => $entry->participationid]),
            'i/editar',
            get_string('edit') . ' · ' . $entry->code
        );
        $actions .= page::row_action(
            new \core\url(
                '/local/syllabus/plan_action.php',
                ['id' => $id, 'do' => 'remove', 'participationid' => $entry->participationid]
            ),
            'i/retirar',
            get_string('participation:remove', 'local_syllabus') . ' · ' . $entry->code,
            'rojo'
        );
    }
    $indicator = $indicators->rows[(int) $entry->subjectid];
    if ($onlyvirtualised && !($indicator->counted && isset($visible[(int) $entry->subjectid]))) {
        continue;
    }
    $level = (int) $entry->planlevel;
    if (!isset($tables[$level])) {
        $tables[$level] = new html_table();
        $tables[$level]->attributes['class'] = 'generaltable sy-tabla';
        $tables[$level]->caption = get_string('plan:levelblock', 'local_syllabus', $level);
        $tables[$level]->head = $head;
    }
    // Two independent indicators: the preparation of Syllabus and the virtualisation of the provider.
    $preparation = page::badge(
        get_string($indicator->hascurrent ? 'plan:prep:current' : 'plan:prep:nosyllabus', 'local_syllabus'),
        $indicator->hascurrent ? 'success' : 'secondary'
    );
    if ($indicator->hasinputs) {
        $preparation .= ' ' . page::badge(get_string('plan:prep:inputs', 'local_syllabus'), 'success');
    }
    $virtualisation = '';
    if (!$indicator->item) {
        $virtualisation = page::badge(get_string('track:stage:none', 'local_syllabus'), 'secondary');
    } else {
        $virtualisation = tracking_presenter::stage($indicator->stage, $indicator->status);
        if ($indicator->item->letter !== null) {
            // The revision the project uses (HU-SEG-09, CA-SEG-09.1); a reference only, never a transition (D-022).
            $virtualisation .= ' ' . html_writer::span(s(get_string(
                'plan:usedrevision',
                'local_syllabus',
                syllabus_service::label($indicator->item, (string) $indicator->item->subjectcode)
            )), 'small');
        }
        if ($indicator->status) {
            $virtualisation .= ' ' . tracking_presenter::state($indicator->status) . ' · '
                . tracking_presenter::progress($indicator->status) . ' ' . tracking_presenter::blocked($indicator->status);
        } else if ($indicator->stage !== tracking_service::STAGE_UNAVAILABLE) {
            // The stage "unavailable" already says "Not available": it is not repeated.
            $virtualisation .= ' ' . tracking_presenter::unavailable();
        }
    }
    $cells = [
        s($entry->code),
        s($entry->institutionalcode),
        $name,
        isset($coursetypes[(int) $entry->coursetypeid]) ? s($coursetypes[(int) $entry->coursetypeid]) : '—',
        $entry->credits === null ? '—' : (int) $entry->credits,
        get_string($entry->mandatory ? 'participation:mandatory' : 'participation:elective', 'local_syllabus'),
        $owner,
        $preparation,
    ];
    if ($showvirtual) {
        $cells[] = isset($visible[(int) $entry->subjectid]) ? $virtualisation : '—';
    }
    $cells[] = $actions;
    $tables[$level]->data[] = $cells;
}
ksort($tables);
if ($tab !== 'courses') {
    $tables = [];
} else if ($tables) {
    echo $OUTPUT->heading(get_string('plan:structuretitle', 'local_syllabus'), 3);
} else if ($onlyvirtualised) {
    // The filter left nothing: say so instead of an empty page (AG-54).
    echo $OUTPUT->heading(get_string('plan:structuretitle', 'local_syllabus'), 3);
    echo html_writer::div(s(get_string('plan:filter:empty', 'local_syllabus')), 'sy-vacio mb-3');
}
foreach ($tables as $leveltable) {
    echo html_writer::table($leveltable);
}

// Articulation matrix: for each approved RAP of the programme, the subjects with confirmed contributions (CA-PLA-11.2),
// and «Sin contribución» for a RAP that none reaches (D-093 g). The official matrix follows the approved revision of
// the plan; the working revision has its own, apart, only when it has contributions (D-086 c).
foreach ($tab === 'matrix' ? ['contribution:matrix' => false, 'contribution:matrixworking' => true] : [] as $heading => $working) {
    $matrix = contribution_service::articulation((int) $USER->id, $id, $working);
    if ($working && !array_filter($matrix)) {
        continue;
    }
    if (!$matrix) {
        echo $OUTPUT->heading(get_string($heading, 'local_syllabus'), 3);
        echo html_writer::div(get_string('contribution:matrixempty', 'local_syllabus'), 'sy-vacio mb-3');
        continue;
    }
    $articulation = new html_table();
    $articulation->attributes['class'] = 'generaltable sy-tabla sy-matriz';
    // Titled like the other tables of the page, with a caption (AG-31).
    $articulation->caption = get_string($heading, 'local_syllabus');
    $articulation->head = [
        get_string('rap:plural', 'local_syllabus'),
        get_string('contribution:matrixsubjects', 'local_syllabus'),
    ];
    foreach ($matrix as $rapcode => $subjectcodes) {
        $cell = $subjectcodes ? s(implode(', ', $subjectcodes))
            : html_writer::span(get_string('contribution:matrixnone', 'local_syllabus'), 'sy-vacio-celda');
        $articulation->data[] = [s($rapcode), $cell];
    }
    echo html_writer::table($articulation);
}

// Decisions on every revision of the plan, with the act of each approval (HU-APR-11, CA-APR-04.6, CA-PLA-03.4).
$revisions = $DB->get_records(plan_service::REVISIONS, ['planid' => $id], 'revnum', 'id, revnum');
$decisions = [];
foreach ($revisions as $planrev) {
    foreach (decision_service::decisions(plan_revision_target::TYPE, (int) $planrev->id) as $decision) {
        $decision->revnum = (int) $planrev->revnum;
        $decisions[] = $decision;
    }
}
if ($tab === 'approval' && $decisions) {
    $actors = $DB->get_records_list('user', 'id', array_unique(array_column($decisions, 'actorid')));
    $history = new html_table();
    $history->attributes['class'] = 'generaltable sy-tabla';
    $history->caption = get_string('decision:history', 'local_syllabus');
    $history->head = [
        get_string('decision:when', 'local_syllabus'),
        get_string('plan:revision', 'local_syllabus'),
        get_string('decision:action', 'local_syllabus'),
        get_string('decision:actor', 'local_syllabus'),
        get_string('decision:reason', 'local_syllabus'),
        get_string('approve:act', 'local_syllabus'),
    ];
    foreach ($decisions as $decision) {
        $actor = isset($actors[$decision->actorid]) ? s(fullname($actors[$decision->actorid])) : '—';
        $actor .= ' · ' . s(get_string('capacity:' . $decision->capacity, 'local_syllabus'));
        if ((int) $decision->selfapproval) {
            $actor .= ' ' . page::badge(get_string('decision:selfapproval', 'local_syllabus'), 'warning');
        }
        $file = decision_service::act_file((int) $decision->id);
        $act = '—';
        if ($file) {
            $fileurl = \core\url::make_pluginfile_url(
                $file->get_contextid(),
                'local_syllabus',
                decision_service::ACTAREA,
                (int) $decision->id,
                '/',
                $file->get_filename(),
                true
            );
            $act = html_writer::link($fileurl, s($file->get_filename())) . ' · ' . display_size($file->get_filesize());
        }
        $history->data[] = [
            s(institutional_clock::format((int) $decision->timecreated, 'Y-m-d H:i')),
            (int) $decision->revnum,
            s(get_string('decision:action' . $decision->action, 'local_syllabus')),
            $actor,
            page::text_or_dash($decision->reason),
            $act,
        ];
    }
    echo html_writer::table($history);
} else if ($tab === 'approval') {
    echo html_writer::div(s(get_string('plan:tab:approvalempty', 'local_syllabus')), 'sy-vacio sy-vacio-compacto mb-3');
}
echo $OUTPUT->footer();
