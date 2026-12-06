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
 * Programmes and departments: list of units (HU-PRO-01, 02, 16; HU-PRO-12 completes the scope in S4).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\unit\registration;
use local_syllabus\local\unit\unit_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$title = get_string('units', 'local_syllabus');
page::setup('/units.php', [], $title);
$PAGE->navbar->add($title);

// One query for the units and one for their registrations; the permission is checked per unit in memory
// of the records already loaded (HU-PRO-12 adds the listing by scope in S4).
$visible = unit_service::visible_units((int) $USER->id);
if (
    !$visible && !\local_syllabus\local\assignment\assignment_service::has_any((int) $USER->id)
    && !page::can(action::UNIT_CREATE, target::new_unit(unit_service::TYPE_PROGRAM))
    && !is_siteadmin() && !has_capability('local/syllabus:viewall', \core\context\system::instance(), null, false)
) {
    // Nothing to read and no role in Syllabus: the generic denial, as in the other pages (N9, H-01 of the visual pass).
    try {
        \local_syllabus\local\access\permission_service::deny_without_scope((int) $USER->id, action::UNIT_VIEW, 'unit');
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
$registrations = [];
if ($visible) {
    [$insql, $params] = $DB->get_in_or_equal(array_keys($visible));
    foreach ($DB->get_records_select('local_syllabus_registration', "unitid $insql", $params, 'expirydate ASC, id ASC') as $reg) {
        $registrations[$reg->unitid] = $reg;
    }
}
$places = $DB->get_records_menu('local_syllabus_catalog_item', ['catalogtype' => 'place'], '', 'id, name');

echo $OUTPUT->header();
echo $OUTPUT->heading($title);

if (page::can(action::UNIT_CREATE, target::new_unit(unit_service::TYPE_PROGRAM))) {
    $buttons = '';
    foreach (unit_service::TYPES as $type) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/unit_edit.php', ['type' => $type]),
            get_string('unit:new' . $type, 'local_syllabus'),
            'get',
            ['type' => $type === unit_service::TYPE_PROGRAM ? \core\output\single_button::BUTTON_PRIMARY
                : \core\output\single_button::BUTTON_SECONDARY]
        );
    }
    // One supervisor for several concrete units (HU-PRO-13): the same grant of the curriculum manager.
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/supervisors.php'),
        get_string('supervisors:title', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_SECONDARY]
    );
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

if (!$visible) {
    echo $OUTPUT->notification(get_string('units:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}

// Whoever reads through the institutional reading alone (D-083) is told so, discreetly (RF-002).
if (
    (is_siteadmin() || has_capability('local/syllabus:viewall', \core\context\system::instance(), null, false))
    && !\local_syllabus\local\assignment\assignment_service::has_any((int) $USER->id)
) {
    echo html_writer::div(s(get_string('units:readonlyinst', 'local_syllabus')), 'sy-solo-lectura small text-muted mb-2');
}

// Filters of the list (RA technical 1): only a view of the units the user can already read.
$query = trim(optional_param('q', '', PARAM_TEXT));
$typefilter = optional_param('type', '', PARAM_ALPHA);
$typefilter = in_array($typefilter, unit_service::TYPES, true) ? $typefilter : '';
$types = ['' => get_string('units:alltypes', 'local_syllabus')];
foreach (unit_service::TYPES as $type) {
    $types[$type] = get_string('unittype:' . $type, 'local_syllabus');
}
echo page::filter_bar('/units.php', [], $query, get_string('units:search', 'local_syllabus'), [
    'type' => ['label' => get_string('unit:type', 'local_syllabus'), 'options' => $types, 'value' => $typefilter],
]);
$needle = core_text::strtolower($query);
$visible = array_filter($visible, function (\stdClass $unit) use ($needle, $typefilter): bool {
    if ($typefilter !== '' && $unit->unittype !== $typefilter) {
        return false;
    }
    return $needle === '' || core_text::strpos(core_text::strtolower($unit->code . ' ' . $unit->name), $needle) !== false;
});
if (!$visible) {
    echo $OUTPUT->notification(get_string('units:nomatch', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}

$table = new html_table();
$table->head = [
    get_string('unit:code', 'local_syllabus'),
    get_string('unit:name', 'local_syllabus'),
    get_string('unit:type', 'local_syllabus'),
    get_string('unit:adminplace', 'local_syllabus'),
    get_string('registration', 'local_syllabus'),
    get_string('unit:status', 'local_syllabus'),
];
$table->attributes['class'] = 'generaltable sy-tabla';
foreach ($visible as $unit) {
    $type = get_string('unittype:' . $unit->unittype, 'local_syllabus');
    if ($unit->unittype === unit_service::TYPE_CONTINUING) {
        // Identified visibly, so that it is never taken for a programme with qualified registration (CA-PRO-16.3).
        $type = page::badge(get_string('unittype:continuingbadge', 'local_syllabus'), 'info');
    }
    $place = $unit->unittype === unit_service::TYPE_DEPARTMENT
        ? get_string('unit:centralcampus', 'local_syllabus')
        : page::text_or_dash($places[$unit->adminplaceid] ?? null);
    // A dash where nothing applies or nothing is recorded (AG-57).
    $reg = '—';
    if ($unit->unittype === unit_service::TYPE_PROGRAM) {
        $reg = isset($registrations[$unit->id])
            ? get_string('registration:' . registration::validity($registrations[$unit->id]), 'local_syllabus')
            : get_string('registration:none', 'local_syllabus');
    }
    $status = (int) $unit->status === unit_service::ACTIVE
        ? page::badge(get_string('unit:active', 'local_syllabus'), 'success')
        : page::badge(get_string('unit:archived', 'local_syllabus'));
    $table->data[] = [
        s($unit->code),
        html_writer::link(new \core\url('/local/syllabus/unit.php', ['id' => $unit->id]), s($unit->name)),
        $type,
        $place,
        $reg,
        $status,
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
