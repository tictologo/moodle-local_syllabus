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
 * Editor of a syllabus revision: the 12 sections in four groups (HU-CAR-01 to 06, HU-EVA-01, 03).
 *
 * Opened by revision (id) or by subject (subjectid), which shows the working revision or the current one. Without a
 * syllabus, the academic lead of the owner unit may create it from scratch (CA-CAR-01.1). The buttons are a guide only:
 * every operation checks the permission and the state again (CA-CAR-16.1).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\update_alert;
use local_syllabus\local\syllabus\validator;
use local_syllabus\output\page;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\syllabus_revision_target;
use local_syllabus\output\syllabus_view;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$subjectid = optional_param('subjectid', 0, PARAM_INT);
$section = optional_param('section', 1, PARAM_INT);
$title = get_string('syllabus', 'local_syllabus');

// Breadcrumbs of a syllabus: see page::add_subject_crumbs (AG-13).
if (!$id) {
    // By subject: the revision shown, or the creation of the syllabus.
    $url = page::setup('/syllabus.php', ['subjectid' => $subjectid], $title);
    $subjecttarget = page::require_by_id(action::SUBJECT_VIEW, target::SUBJECT, $subjectid);
    $revision = syllabus_service::shown_revision($subjectid);
    if ($revision) {
        redirect(new \core\url('/local/syllabus/syllabus.php', ['id' => $revision->id]));
    }
    $subject = subject_service::get($subjectid);
    page::add_subject_crumbs((int) $subject->unitid);
    $PAGE->navbar->add(s($subject->code));
    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
    echo $OUTPUT->notification(get_string('syl:none', 'local_syllabus'), 'info', false);
    if (page::can(action::SYLLABUS_CREATE, $subjecttarget)) {
        $create = $OUTPUT->single_button(
            new \core\url('/local/syllabus/syllabus_action.php', ['do' => 'create', 'subjectid' => $subjectid]),
            get_string('syl:create', 'local_syllabus'),
            'post',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        );
        if (page::can(action::SYLLABUS_COPY, $subjecttarget)) {
            // Or from an approved syllabus that the user reads (HU-CAR-14).
            $create .= $OUTPUT->single_button(
                new \core\url('/local/syllabus/syllabus_copy.php', ['subjectid' => $subjectid]),
                get_string('syl:copytitle', 'local_syllabus'),
                'get'
            );
        }
        echo html_writer::div($create, 'sy-acciones mb-3');
    }
    echo $OUTPUT->footer();
    exit;
}

$sections = syllabus_service::sections();
if (!isset($sections[$section])) {
    $section = 1;
}
$url = page::setup('/syllabus.php', ['id' => $id, 'section' => $section], $title);
$target = page::require_by_id(action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $id);
$revision = syllabus_service::get_revision($id);
$label = syllabus_service::label($revision, $revision->code);
$canedit = page::can(action::SYLLABUS_EDIT, $target);
$PAGE->set_title($label . ' · ' . $revision->subjectname);
page::add_subject_crumbs((int) $revision->unitid);
$PAGE->navbar->add($label);

$view = new syllabus_view($id, $canedit);
echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $revision->subjectname));
$status = page::badge(
    get_string('syl:status:' . $revision->status, 'local_syllabus'),
    $revision->status === syllabus_service::CURRENT ? 'success' : 'secondary'
);
$findings = $revision->status === syllabus_service::DRAFT ? validator::findings($id) : [];
$summary = '';
if ($findings) {
    $summary = ' · ' . html_writer::link(
        new \core\url('/local/syllabus/syllabus.php', ['id' => $id, 'section' => 10]),
        s(validator::summary($findings))
    );
}
// The pill is the badge alone: wrapping the line in another pill would draw two outlines (AG-22).
echo html_writer::tag('p', $status . $summary, ['class' => 'sy-estado-linea']);

// Decisions on the revision (HU-CAR-08 to HU-CAR-10) and a new revision on the current one (HU-CAR-12). The buttons are a
// guide only: decision.php and the services check the permission and the state again.
$decisionurl = fn(string $do): \core\url => new \core\url(
    '/local/syllabus/decision.php',
    ['type' => syllabus_revision_target::TYPE, 'id' => $id, 'do' => $do]
);
$buttons = '';
// One primary button per screen (D-041, AG-27): to submit, to approve or, when nothing is pending, a new revision.
$primary = \core\output\single_button::BUTTON_PRIMARY;
$secondary = \core\output\single_button::BUTTON_SECONDARY;
$hasprimary = false;
if ($revision->status === syllabus_service::DRAFT && page::can(action::SYLLABUS_SUBMIT, $target)) {
    $hasprimary = true;
    $buttons .= $OUTPUT->single_button(
        $decisionurl('submit'),
        get_string('decision:submit', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
if (decision_service::can_withdraw((int) $USER->id, syllabus_revision_target::TYPE, $id)) {
    $buttons .= $OUTPUT->single_button($decisionurl('withdraw'), get_string('decision:withdraw', 'local_syllabus'), 'get');
}
if ($revision->status === syllabus_service::PENDING && page::can(action::SYLLABUS_DECIDE, $target)) {
    $hasprimary = true;
    $buttons .= $OUTPUT->single_button(
        $decisionurl('approve'),
        get_string('decision:approve', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
    $buttons .= $OUTPUT->single_button($decisionurl('return'), get_string('decision:return', 'local_syllabus'), 'get');
}
$subjecttarget = target::subject((int) $revision->subjectid);
$working = syllabus_service::working_revision((int) $revision->syllabusid);
if (!$working && (int) $revision->currentrevid && page::can(action::SYLLABUS_CREATE, $subjecttarget)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/syllabus_revise.php', ['subjectid' => (int) $revision->subjectid]),
        get_string('syl:revise', 'local_syllabus'),
        'get',
        ['type' => $hasprimary ? $secondary : $primary]
    );
}
$reopened = $revision->status === syllabus_service::DRAFT && (int) $revision->baserevid;
if ($reopened && page::can(action::SYLLABUS_CREATE, $subjecttarget)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/syllabus_revise.php', ['revid' => $id]),
        get_string('syl:reclassify', 'local_syllabus'),
        'get'
    );
}
if ($DB->count_records(syllabus_service::REVISIONS, ['syllabusid' => $revision->syllabusid]) > 1) {
    // Compare two revisions, with their effects on inputs (HU-CAR-13).
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/syllabus_compare.php', ['id' => $id]),
        get_string('syl:diff', 'local_syllabus'),
        'get'
    );
}
$copiedfrom = (int) $DB->get_field(syllabus_service::TABLE, 'copiedfromrevid', ['id' => $revision->syllabusid]);
if ($copiedfrom && page::can(action::SYLLABUS_VIEW, target::syllabus_revision($copiedfrom))) {
    // The origin of a duplicated syllabus stays visible (CA-CAR-14.1) to whoever may read it: it names another unit.
    $source = syllabus_service::get_revision($copiedfrom);
    echo html_writer::tag('p', s(get_string('syl:copiedfrom', 'local_syllabus', syllabus_service::label(
        $source,
        (string) $source->code
    ))), ['class' => 'sy-clasificacion']);
}
if ($revision->classification !== 'initial') {
    echo html_writer::tag('p', s(get_string('syl:classof', 'local_syllabus', (object) [
        'classification' => get_string('syl:class:' . $revision->classification, 'local_syllabus'),
        'reason' => (string) $revision->reason,
    ])), ['class' => 'sy-clasificacion']);
}
// The academic lead records that the current revision needs an update; it stays current (RN-CAR-41, CA-CAR-13.4).
if (
    $revision->status === syllabus_service::CURRENT && page::can(action::SYLLABUS_ALERT, $target)
    && update_alert::writable((int) $revision->subjectid)
) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/syllabus_alert.php', ['id' => $id]),
        get_string('updatealert:add', 'local_syllabus'),
        'get'
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}
$alerts = update_alert::for_revision($id);
if ($alerts) {
    $items = '';
    foreach ($alerts as $alert) {
        $items .= html_writer::tag('li', s(get_string('updatealert:entry', 'local_syllabus', (object) [
            'reason' => $alert->reason,
            'author' => $alert->author,
            'date' => institutional_clock::format((int) $alert->timecreated, 'Y-m-d H:i'),
        ])));
    }
    $current = $revision->status === syllabus_service::CURRENT;
    echo $OUTPUT->notification(
        html_writer::tag('strong', s(get_string($current ? 'updatealert:current' : 'updatealert:past', 'local_syllabus')))
            . html_writer::tag('ul', $items, ['class' => 'mb-0']),
        $current ? 'warning' : 'info',
        false
    );
}
if ($revision->status === syllabus_service::DRAFT && !$canedit) {
    echo $OUTPUT->notification(get_string('syl:readonly', 'local_syllabus'), 'info', false);
}

echo html_writer::start_div('row');
echo html_writer::div($view->navigation($section), 'col-md-3 mb-3');
echo html_writer::div($view->section($section), 'col-md-9');
echo html_writer::end_div();

// Decisions on the revisions of the syllabus that this user may read, with the act of each approval (CA-CAR-10.5,
// CA-CAR-08.3, CA-CAR-09.1). A revision the user may not open does not show its decisions either (review of S7 and S8,
// finding 3). The decisions and the acts are loaded in batches, the newest first and bounded.
$revisions = $DB->get_records(syllabus_service::REVISIONS, ['syllabusid' => $revision->syllabusid], 'id', 'id, letter, revnum');
$readable = [];
foreach ($revisions as $syllabusrev) {
    if ((int) $syllabusrev->id === $id || page::can(action::SYLLABUS_VIEW, target::syllabus_revision((int) $syllabusrev->id))) {
        $readable[(int) $syllabusrev->id] = $syllabusrev;
    }
}
$decisions = decision_service::decisions_of(syllabus_revision_target::TYPE, array_keys($readable), syllabus_view::MAX_HISTORY);
foreach ($decisions as $decision) {
    $decision->label = syllabus_service::label($readable[(int) $decision->targetid], $revision->code);
}
$acts = decision_service::act_files(array_keys($decisions));
if ($decisions) {
    $actors = $DB->get_records_list('user', 'id', array_unique(array_column($decisions, 'actorid')));
    $history = new html_table();
    $history->attributes['class'] = 'generaltable sy-tabla';
    $history->caption = get_string('decision:history', 'local_syllabus');
    $history->head = [
        get_string('decision:when', 'local_syllabus'),
        get_string('syl:historyrevision', 'local_syllabus'),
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
        $action = s(get_string('decision:action' . $decision->action, 'local_syllabus'));
        if ($decision->classification !== null && $decision->classification !== '') {
            $action .= ' · ' . s(get_string('syl:class:' . $decision->classification, 'local_syllabus'));
        }
        $file = $acts[(int) $decision->id] ?? null;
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
            s($decision->label),
            $action,
            $actor,
            $decision->reason === null ? '' : s($decision->reason),
            $act,
        ];
    }
    echo html_writer::table($history);
}
echo $OUTPUT->footer();
