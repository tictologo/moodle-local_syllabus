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
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\subject\dedication;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$url = page::setup('/plan.php', ['id' => $id], get_string('plans', 'local_syllabus'));
$target = page::require_by_id(action::PLAN_VIEW, target::PLAN, $id);
$plan = plan_service::get($id);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $plan->unitid], 'id, code, name', MUST_EXIST);
$PAGE->set_title($plan->code . ' · ' . $plan->name);
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unit->id]));
$PAGE->navbar->add(get_string('plans', 'local_syllabus'), new \core\url('/local/syllabus/plans.php', ['unitid' => $unit->id]));
$PAGE->navbar->add($plan->code);

$canedit = page::can(action::PLAN_EDIT, $target);
$approved = (int) $plan->currentrevid;
$revision = plan_service::shown_revision($plan);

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
$list = '';
foreach ($rows as $label => $value) {
    $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3']) . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
}
echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);

$buttons = '';
if ($canedit && plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/participation_edit.php', ['planid' => $id]),
        get_string('participation:add', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
if ($canedit && !$approved) {
    $buttons .= $OUTPUT->single_button(new \core\url('/local/syllabus/plan_edit.php', ['id' => $id]), get_string('edit'), 'get');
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

$entries = $revision ? participation_service::entries((int) $revision->id, (int) $unit->id) : [];
if (!$entries) {
    echo $OUTPUT->notification(get_string('participation:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->caption = get_string('plan:structuretitle', 'local_syllabus');
$table->head = [
    get_string('participation:level', 'local_syllabus'),
    get_string('subject:code', 'local_syllabus'),
    get_string('subject:name', 'local_syllabus'),
    get_string('subject:credits', 'local_syllabus'),
    get_string('participation:character', 'local_syllabus'),
    get_string('participation:owner', 'local_syllabus'),
    get_string('actions'),
];
$writable = $canedit && plan_service::allows($plan->classification, plan_service::OP_PARTICIPATION);
foreach ($entries as $entry) {
    $name = s($entry->name);
    if ($entry->credits !== null && !dedication::subject_is_consistent($entry)) {
        $name .= ' ' . page::badge(get_string('subject:inconsistent', 'local_syllabus'), 'warning');
    }
    $owner = $entry->common ? page::badge(get_string('subject:common', 'local_syllabus') . ' · ' . $entry->subjectunitcode, 'info')
        : s($entry->subjectunitcode);
    $actions = '';
    if ($writable) {
        $actions .= html_writer::link(
            new \core\url('/local/syllabus/participation_edit.php', ['id' => $entry->participationid]),
            get_string('edit'),
            ['class' => 'me-2 mr-2']
        );
        $actions .= html_writer::link(
            new \core\url(
                '/local/syllabus/plan_action.php',
                ['id' => $id, 'do' => 'remove', 'participationid' => $entry->participationid]
            ),
            get_string('participation:remove', 'local_syllabus')
        );
    }
    $table->data[] = [
        (int) $entry->planlevel,
        s($entry->code),
        $name,
        $entry->credits === null ? '—' : (int) $entry->credits,
        get_string($entry->mandatory ? 'participation:mandatory' : 'participation:elective', 'local_syllabus'),
        $owner,
        $actions,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
