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
 * Registers a study plan in draft or edits its header before approval (HU-PLA-01).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\plan_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$unitid = optional_param('unitid', 0, PARAM_INT);
$title = get_string($id ? 'plan:edit' : 'plan:new', 'local_syllabus');
$url = page::setup('/plan_edit.php', $id ? ['id' => $id] : ['unitid' => $unitid], $title);
$plan = null;
if ($id) {
    $target = page::require_by_id(action::PLAN_EDIT, target::PLAN, $id);
    $plan = plan_service::get($id);
    $unitid = $target->unitid;
} else {
    try {
        $target = target::new_plan($unitid);
    } catch (access_denied_exception $e) {
        page::require_unit_action(action::PLAN_EDIT, $unitid);
        throw $e;
    }
    page::require_action(action::PLAN_EDIT, $target);
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = $plan
    ? new \core\url('/local/syllabus/plan.php', ['id' => $id])
    : new \core\url('/local/syllabus/plans.php', ['unitid' => $unitid]);
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add(get_string('plans', 'local_syllabus'), new \core\url('/local/syllabus/plans.php', ['unitid' => $unitid]));
$PAGE->navbar->add($title);
if ($plan && (int) $plan->currentrevid) {
    redirect($back, get_string('error:planapproved', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}

$form = new plan_form($url, ['unitid' => $unitid, 'plan' => $plan]);
if ($plan) {
    $form->set_data((array) $plan);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($plan) {
            plan_service::update((int) $USER->id, $id, (array) $data);
        } else {
            $id = plan_service::create((int) $USER->id, $unitid, (array) $data);
        }
        redirect(
            new \core\url('/local/syllabus/plan.php', ['id' => $id]),
            get_string('changessaved'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
