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
 * Prerequisites and corequisites of a participation in a plan, by exception (HU-PLA-08, D-019).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\requisite_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\plan\requisite_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$participationid = required_param('participationid', PARAM_INT);
$remove = optional_param('remove', 0, PARAM_INT);
$title = get_string('requisite:title', 'local_syllabus');
$url = page::setup('/requisites.php', ['participationid' => $participationid], $title);
try {
    $participation = participation_service::load((int) $USER->id, $participationid, action::PLAN_VIEW);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$target = page::require_by_id(action::PLAN_VIEW, target::PLAN, (int) $participation->planid);
$plan = plan_service::get((int) $participation->planid);
$subject = subject_service::get((int) $participation->subjectid);
$back = new \core\url('/local/syllabus/plan.php', ['id' => $plan->id]);
page::add_plan_crumbs((int) $plan->unitid);
$PAGE->navbar->add($plan->code, $back);
$PAGE->navbar->add($subject->code . ' · ' . $title);

// The buttons are a guide only: the service checks the permission, the classification and the pending revision again.
$revision = plan_service::shown_revision($plan);
$writable = $revision !== null && page::can(action::PLAN_EDIT, $target)
    && plan_service::allows($plan->classification, plan_service::OP_REQUISITE)
    && $revision->status !== plan_service::PENDING;

if ($remove) {
    require_sesskey();
    try {
        requisite_service::remove((int) $USER->id, $remove);
        redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

$form = null;
if ($writable) {
    // Only the other subjects of this revision of the plan (CA-PLA-08.3).
    $options = [];
    foreach (participation_service::entries((int) $revision->id, (int) $plan->unitid) as $entry) {
        if ((int) $entry->participationid !== $participationid) {
            $options[(int) $entry->participationid] = $entry->code . ' · ' . $entry->name;
        }
    }
    $form = new requisite_form($url, ['participationid' => $participationid, 'options' => $options]);
    if ($form->is_cancelled()) {
        redirect($back);
    }
    if ($data = $form->get_data()) {
        try {
            requisite_service::add((int) $USER->id, $participationid, (int) $data->requiredid, (string) $data->kind);
            redirect($url, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (validation_exception $e) {
            \core\notification::error(implode(' ', $e->errors));
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
echo html_writer::tag('p', get_string('requisite:intro', 'local_syllabus'), ['class' => 'text-muted']);
$rows = [];
foreach ($revision ? requisite_service::for_revision((int) $revision->id) : [] as $requisite) {
    $own = (int) $requisite->participationid === $participationid;
    if (!$own && (int) $requisite->requiredid !== $participationid) {
        continue;
    }
    $actions = '';
    if ($writable) {
        $actions = $OUTPUT->single_button(
            new \core\url($url, ['remove' => $requisite->id, 'sesskey' => sesskey()]),
            get_string('requisite:remove', 'local_syllabus'),
            'post'
        );
    }
    $rows[] = [
        $own ? s($subject->code) : s($requisite->code . ' · ' . $requisite->name),
        get_string('requisite:' . $requisite->kind, 'local_syllabus'),
        $own ? s($requisite->requiredcode . ' · ' . $requisite->requiredname) : s($subject->code),
        $actions,
    ];
}
if ($rows) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = get_string('requisite:list', 'local_syllabus');
    $table->head = [
        get_string('requisite:subject', 'local_syllabus'),
        get_string('requisite:kind', 'local_syllabus'),
        get_string('requisite:required', 'local_syllabus'),
        get_string('actions'),
    ];
    $table->data = $rows;
    echo html_writer::table($table);
} else {
    echo html_writer::div(get_string('requisite:none', 'local_syllabus'), 'sy-vacio mb-3');
}
if ($form) {
    echo $OUTPUT->heading(get_string('requisite:add', 'local_syllabus'), 3);
    $form->display();
}
echo html_writer::div(html_writer::link($back, get_string('back')), 'mt-3');
echo $OUTPUT->footer();
