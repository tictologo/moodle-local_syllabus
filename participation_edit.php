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
 * Adds a subject of the programme or a common subject to a plan, or changes its level and character (HU-PLA-07, 09).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\participation_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$planid = optional_param('planid', 0, PARAM_INT);
$title = get_string($id ? 'participation:edit' : 'participation:add', 'local_syllabus');
$url = page::setup('/participation_edit.php', $id ? ['id' => $id] : ['planid' => $planid], $title);
$participation = null;
if ($id) {
    $participation = $DB->get_record(participation_service::TABLE, ['id' => $id]);
    if (!$participation) {
        try {
            permission_service::deny_not_found((int) $USER->id, action::PLAN_EDIT, participation_service::ENTITY, $id);
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
    $planid = (int) $participation->planid;
}
page::require_by_id(action::PLAN_EDIT, target::PLAN, $planid);
$plan = plan_service::get($planid);
$back = new \core\url('/local/syllabus/plan.php', ['id' => $planid]);
$PAGE->navbar->add(get_string('plans', 'local_syllabus'), new \core\url('/local/syllabus/plans.php', ['unitid' => $plan->unitid]));
$PAGE->navbar->add($plan->code, $back);
$PAGE->navbar->add($title);

$subjectlabel = '';
$custom = ['plan' => $plan, 'participation' => $participation, 'subjects' => [], 'subjectlabel' => ''];
if ($participation) {
    $subject = subject_service::get((int) $participation->subjectid);
    $custom['subjectlabel'] = $subject->code . ' · ' . $subject->name;
} else {
    // Own subjects and common subjects of departments, active only; those already in the plan are left out.
    $taken = $DB->get_fieldset_select(participation_service::TABLE, 'subjectid', 'planid = ?', [$planid]);
    $custom['subjects'] = array_diff_key(subject_service::offerable((int) $plan->unitid), array_flip($taken));
}
$form = new participation_form($url, $custom);
if ($participation) {
    $revision = plan_service::shown_revision($plan);
    $entry = $DB->get_record(participation_service::ENTRIES, ['planrevid' => $revision->id, 'participationid' => $id]);
    if ($entry) {
        $form->set_data(['planlevel' => $entry->planlevel, 'mandatory' => $entry->mandatory]);
    }
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($participation) {
            participation_service::update((int) $USER->id, $id, (int) $data->planlevel, (bool) $data->mandatory);
        } else {
            participation_service::add(
                (int) $USER->id,
                $planid,
                (int) $data->subjectid,
                (int) $data->planlevel,
                (bool) $data->mandatory
            );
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
