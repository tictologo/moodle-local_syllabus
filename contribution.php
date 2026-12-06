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
 * Contribution of a subject to the RAP of a receiving plan: the objectives of the adopted revision, read only, and
 * the RAP of the programme each one contributes to; the academic lead of the plan relates and confirms them
 * (HU-PLA-11, RN-PLA-22). The syllabus of the owner is never changed here.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\contribution_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\contribution_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$participationid = required_param('participationid', PARAM_INT);
$title = get_string('contribution:title', 'local_syllabus');
$url = page::setup('/contribution.php', ['participationid' => $participationid], $title);
try {
    $data = contribution_service::for_participation((int) $USER->id, $participationid);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$participation = $data['participation'];
$planid = (int) $participation->planid;
$plan = plan_service::get($planid);
$subject = $DB->get_record('local_syllabus_subject', ['id' => $participation->subjectid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/plan.php', ['id' => $planid]);
page::add_plan_crumbs((int) $plan->unitid);
$PAGE->navbar->add($plan->code, $back);
$PAGE->navbar->add($title);
$PAGE->set_title($plan->code . ' · ' . $subject->code . ' · ' . $title);

// Only the lead of the receiving plan, in a plan that takes contributions and with an adopted revision (CA-PLA-11.4).
$plantarget = page::require_by_id(action::PLAN_VIEW, target::PLAN, $planid);
$canedit = $data['revision'] && page::can(action::PLAN_EDIT, $plantarget)
    && plan_service::allows($plan->classification, plan_service::OP_CONTRIBUTION);
$raps = $canedit ? rap_service::selectable((int) $plan->unitid) : [];
$labels = [];
foreach ($data['objectives'] as $id => $objective) {
    $labels[$id] = shorten_text((string) $objective->title, 120);
}

$form = null;
if ($canedit && $data['objectives']) {
    $states = [];
    foreach ($data['objectives'] as $id => $objective) {
        foreach ($objective->raps as $raprevid => $status) {
            $states[(int) $id][(int) $raprevid] = get_string(
                $status === contribution_service::CONFIRMED ? 'contribution:confirmed_state' : 'contribution:proposed',
                'local_syllabus'
            );
        }
    }
    $form = new contribution_form($url, [
        'participationid' => $participationid,
        'objectives' => $labels,
        'raps' => $raps,
        'states' => $states,
    ]);
    $defaults = ['participationid' => $participationid];
    foreach ($data['objectives'] as $id => $objective) {
        $defaults['obj' . $id] = array_fill_keys(array_keys($objective->raps), 1);
    }
    $form->set_data($defaults);
    if ($form->is_cancelled()) {
        redirect($back);
    }
    if ($submitted = $form->get_data()) {
        try {
            $changes = [];
            foreach ($data['objectives'] as $id => $objective) {
                $chosen = array_map('intval', array_keys(array_filter((array) ($submitted->{'obj' . $id} ?? []))));
                $before = array_keys($objective->raps);
                sort($chosen);
                sort($before);
                if ($chosen !== $before) {
                    // Only what changed goes back to «proposed» (Q-40).
                    $changes[(int) $id] = $chosen;
                }
            }
            // The whole form in one operation: saved whole or not at all (review of S7 and S8, finding 4).
            contribution_service::relate_all((int) $USER->id, $participationid, $changes);
            redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (validation_exception $e) {
            \core\notification::error(implode(' ', $e->errors));
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
}
if ($canedit && optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
    try {
        $count = contribution_service::confirm((int) $USER->id, $participationid, required_param('token', PARAM_ALPHANUM));
        $message = get_string('contribution:confirmed', 'local_syllabus', $count);
        redirect($url, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
echo html_writer::tag('p', get_string('contribution:intro', 'local_syllabus', s($plan->code)), ['class' => 'sy-intro']);
if (!$data['revision']) {
    // Without an adopted revision there is no contribution until the plan adopts one (E2).
    echo $OUTPUT->notification(get_string('error:contributionnorevision', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
echo html_writer::tag('p', get_string(
    'contribution:revision',
    'local_syllabus',
    s(syllabus_service::label($data['revision'], $subject->code))
));
if (!$data['objectives']) {
    echo html_writer::div(get_string('contribution:noobjectives', 'local_syllabus'), 'sy-vacio');
    echo $OUTPUT->footer();
    exit;
}

// What is stored now, read only, with its state.
$codes = $DB->get_records_sql(
    "SELECT r.id, o.code FROM {local_syllabus_outcome_rev} r JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
      WHERE r.id IN (SELECT raprevid FROM {" . contribution_service::TABLE . "} WHERE participationid = :p)",
    ['p' => $participationid]
);
$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
$table->head = [get_string('contribution:objectivecol', 'local_syllabus'), get_string('rap:plural', 'local_syllabus')];
$number = 0;
foreach ($data['objectives'] as $id => $objective) {
    $number++;
    $cells = [];
    foreach ($objective->raps as $raprevid => $status) {
        $confirmed = $status === contribution_service::CONFIRMED;
        $state = get_string($confirmed ? 'contribution:confirmed_state' : 'contribution:proposed', 'local_syllabus');
        $cells[] = page::badge(($codes[$raprevid]->code ?? '?') . ' · ' . $state, $confirmed ? 'success' : 'warning');
    }
    $table->data[] = [$number . '. ' . s($labels[$id]), $cells ? implode(' ', $cells) : '—'];
}
if (!$form) {
    echo html_writer::table($table);
}

if ($form) {
    if ($data['pending']) {
        echo html_writer::div($OUTPUT->single_button(
            new \core\url($url, [
                'confirm' => 1,
                'sesskey' => sesskey(),
                'token' => contribution_service::proposed_token($participationid, (int) $participation->adoptedrevid),
            ]),
            get_string('contribution:confirm', 'local_syllabus', $data['pending']),
            'post',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ), 'sy-acciones mb-3');
    }
    echo $OUTPUT->heading(get_string('contribution:edit', 'local_syllabus'), 3);
    $form->display();
}
echo $OUTPUT->footer();
