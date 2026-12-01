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
 * Classifies an approved plan with a reason, removes a participation from its working revision, or records the
 * institutional verification of an approved plan (HU-PLA-02, 04, 07).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
$participationid = optional_param('participationid', 0, PARAM_INT);
$revid = optional_param('revid', 0, PARAM_INT);
if (!in_array($do, ['classify', 'remove', 'verify', 'adopt'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$params = ['id' => $id, 'do' => $do] + ($participationid ? ['participationid' => $participationid] : [])
    + ($revid ? ['revid' => $revid] : []);
$url = page::setup('/plan_action.php', $params, get_string('plans', 'local_syllabus'));
page::require_by_id($do === 'verify' ? action::PLAN_VERIFY : action::PLAN_EDIT, target::PLAN, $id);
$plan = plan_service::get($id);
$back = new \core\url('/local/syllabus/plan.php', ['id' => $id]);
$titles = [
    'classify' => 'plan:classify',
    'remove' => 'participation:remove',
    'verify' => 'plan:verify',
    'adopt' => 'plan:adopt',
];
$title = get_string($titles[$do], 'local_syllabus');
$PAGE->set_title($plan->code . ' · ' . $title);
page::add_plan_crumbs((int) $plan->unitid);
$PAGE->navbar->add($plan->code, $back);
$PAGE->navbar->add($title);

$custom = [
    'hidden' => $params,
    'submit' => $title,
];
if ($do === 'classify') {
    $position = array_search($plan->classification, plan_service::CLASSIFICATIONS, true);
    $next = array_slice(plan_service::CLASSIFICATIONS, $position + 1);
    if (!$next) {
        redirect($back, get_string('error:planclassification', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
    }
    $custom += [
        'message' => html_writer::tag('p', get_string('plan:classifyconfirm', 'local_syllabus', s($plan->code))),
        'label' => get_string('plan:reason', 'local_syllabus'),
        'required' => true,
        'choiceslabel' => get_string('plan:classification', 'local_syllabus'),
        'choices' => array_combine($next, array_map(fn($c) => get_string('plan:' . $c, 'local_syllabus'), $next)),
    ];
} else if ($do === 'verify') {
    $custom += [
        'message' => html_writer::tag('p', get_string('plan:verifyconfirm', 'local_syllabus', s($plan->code))),
        'label' => get_string('plan:verificationnote', 'local_syllabus'),
        'required' => false,
        'choiceslabel' => get_string('plan:verification', 'local_syllabus'),
        'choices' => [
            plan_service::VERIFIED => get_string('plan:verification' . plan_service::VERIFIED, 'local_syllabus'),
            plan_service::OBSERVED => get_string('plan:verification' . plan_service::OBSERVED, 'local_syllabus'),
        ],
    ];
} else if ($do === 'adopt') {
    // The confirmation names the revision, read from the participation of this very plan so that no other id is shown.
    $named = $DB->get_record_sql(
        "SELECT s.code, r.letter, r.revnum
           FROM {local_syllabus_participation} pa
           JOIN {local_syllabus_subject} s ON s.id = pa.subjectid
           JOIN {" . syllabus_service::TABLE . "} y ON y.subjectid = s.id
           JOIN {" . syllabus_service::REVISIONS . "} r ON r.syllabusid = y.id
          WHERE pa.id = :participationid AND pa.planid = :planid AND r.id = :revid",
        ['participationid' => $participationid, 'planid' => $id, 'revid' => $revid]
    );
    $custom += [
        'message' => html_writer::tag('p', $named
            ? s(get_string('plan:adoptconfirmrev', 'local_syllabus', syllabus_service::label($named, (string) $named->code)))
            : get_string('plan:adoptconfirm', 'local_syllabus')),
        'label' => '',
        'required' => false,
    ];
} else {
    $custom += [
        'message' => html_writer::tag('p', get_string('participation:removeconfirm', 'local_syllabus')),
        'label' => '',
        'required' => false,
    ];
}
$form = new note_form($url, $custom);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($do === 'classify') {
            plan_service::classify((int) $USER->id, $id, (string) $data->choice, (string) $data->note);
        } else if ($do === 'verify') {
            plan_service::verify((int) $USER->id, $id, (int) $data->choice, (string) $data->note);
        } else if ($do === 'adopt') {
            participation_service::adopt((int) $USER->id, $participationid, $revid);
        } else {
            participation_service::remove((int) $USER->id, $participationid);
        }
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($plan->code . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
