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
 * Study plans of a programme (HU-PLA-01, 02).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\plan_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$title = get_string('plans', 'local_syllabus');
$url = page::setup('/plans.php', ['unitid' => $unitid], $title);
try {
    $new = target::new_plan($unitid);
} catch (\local_syllabus\local\access\access_denied_exception $e) {
    page::require_unit_action(action::UNIT_VIEW, $unitid);
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
// Reading the plans needs the same scope as reading one of them.
page::require_action(action::PLAN_VIEW, new target(target::PLAN, 0, $new->unitid, $new->unittype));
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$PAGE->set_title($unit->code . ' · ' . $title);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name . ' · ' . $title));
if (page::can(action::PLAN_EDIT, $new)) {
    echo html_writer::div($OUTPUT->single_button(
        new \core\url('/local/syllabus/plan_edit.php', ['unitid' => $unitid]),
        get_string('plan:new', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ), 'sy-acciones mb-3');
}
$plans = plan_service::unit_plans($unitid);
if (!$plans) {
    echo $OUTPUT->notification(get_string('plan:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->caption = $title;
$table->head = [
    get_string('plan:code', 'local_syllabus'),
    get_string('plan:name', 'local_syllabus'),
    get_string('plan:approval', 'local_syllabus'),
    get_string('plan:classification', 'local_syllabus'),
];
foreach ($plans as $plan) {
    $approved = (int) $plan->currentrevid;
    $table->data[] = [
        html_writer::link(new \core\url('/local/syllabus/plan.php', ['id' => $plan->id]), s($plan->code)),
        s($plan->name),
        $approved ? page::badge(get_string('plan:approved', 'local_syllabus'), 'success')
            : page::badge(get_string('plan:draft', 'local_syllabus')),
        $approved ? s(get_string('plan:' . $plan->classification, 'local_syllabus')) : '—',
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
