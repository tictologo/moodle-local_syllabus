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
 * Operational indicators of the requests, by unit within the scope of the user (HU-SEG-13, QN-SEG-3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\tracking\indicators;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = optional_param('unitid', 0, PARAM_INT);
// A bounded period: the history of years is not loaded at once (Codex S16-S19, H10).
$months = optional_param('months', indicators::DEFAULT_PERIOD, PARAM_INT);
if (!in_array($months, indicators::PERIODS, true)) {
    $months = indicators::DEFAULT_PERIOD;
}
$title = get_string('ind:title', 'local_syllabus');
$url = page::setup('/indicators.php', array_filter(['unitid' => $unitid, 'months' => $months]), $title);
$userid = (int) $USER->id;

// The units of the user, or every unit for CREA reception and the curriculum manager (CA-SEG-13.4).
$readable = indicators::readable_units($userid);
if ($readable === []) {
    try {
        permission_service::deny_without_scope($userid, action::INDICATORS_VIEW, 'unit');
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
if ($unitid) {
    // One unit: it must exist and be readable, or the generic denial.
    page::require_unit_action(action::INDICATORS_VIEW, $unitid);
    $scope = [$unitid];
} else {
    $scope = $readable === null ? null : array_keys($readable);
}
// Within a unit, the crumbs lead back to it when the user reads it (AG-58).
if ($unitid && page::can(action::UNIT_VIEW, target::unit($unitid))) {
    $PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
    $code = $DB->get_field('local_syllabus_unit', 'code', ['id' => $unitid]);
    $PAGE->navbar->add(s($code), new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
}
$PAGE->navbar->add($title);
$data = indicators::compute($scope, indicators::since($months));

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::div(s(get_string('ind:intro', 'local_syllabus')), 'sy-intro mb-3');

// Filter by unit within the scope (HU-SEG-13, step 3).
$options = [0 => get_string('ind:allunits', 'local_syllabus')];
$units = $readable ?? $DB->get_records('local_syllabus_unit', null, 'code ASC', 'id, code, name');
foreach ($units as $unit) {
    $options[(int) $unit->id] = $unit->code . ' · ' . $unit->name;
}
$select = new single_select(
    new \core\url('/local/syllabus/indicators.php', ['months' => $months]),
    'unitid',
    $options,
    $unitid,
    null
);
$select->set_label(get_string('ind:unit', 'local_syllabus'));
$periods = [];
foreach (indicators::PERIODS as $period) {
    $periods[$period] = get_string('ind:months', 'local_syllabus', $period);
}
$period = new single_select(
    new \core\url('/local/syllabus/indicators.php', array_filter(['unitid' => $unitid])),
    'months',
    $periods,
    $months,
    null
);
$period->set_label(get_string('ind:period', 'local_syllabus'));
echo html_writer::div($OUTPUT->render($select) . ' ' . $OUTPUT->render($period), 'mb-3');

$days = function (\stdClass $stats): string {
    if (!$stats->count) {
        return get_string('ind:nodata', 'local_syllabus');
    }
    // Decimals in the format of the language of the user.
    $a = clone $stats;
    $a->average = format_float((float) $stats->average, 1);
    $a->median = format_float((float) $stats->median, 1);
    // One measurement in singular (AG-57).
    return get_string((int) $stats->count === 1 ? 'ind:daysone' : 'ind:days', 'local_syllabus', $a);
};
$rate = function (int $part, int $total): string {
    return $total ? $part . ' / ' . $total . ' (' . format_float(100 * $part / $total, 0) . ' %)' : '0 / 0';
};
$unavailable = page::badge(get_string('track:unavailable', 'local_syllabus'), 'secondary') . ' '
    . s(get_string('ind:provider', 'local_syllabus'));

// The five indicators that Syllabus measures, as cards above the table of those the provider does not report yet (RE-012).
$returns = $data->deliveryreturns;
$cards = [
    'ind:preparation' => $days($data->preparation),
    'ind:admissibility' => $days($data->admissibility),
    'ind:requestreturns' => $rate($data->returned, $data->decisions),
    'ind:criticalreturns' => $rate($returns->critical, $returns->total),
    'ind:otherreturns' => $rate($returns->noncritical + $returns->none, $returns->total),
];
$html = '';
foreach ($cards as $key => $value) {
    $html .= html_writer::div(
        html_writer::div(s($value), 'sy-kpi-valor h4 mb-1')
        . html_writer::div(s(get_string($key, 'local_syllabus')), 'sy-kpi-nombre small text-muted'),
        'sy-kpi card card-body'
    );
}
echo html_writer::div($html, 'sy-kpis mb-4');

$table = new html_table();
$table->head = [get_string('ind:indicator', 'local_syllabus'), get_string('ind:value', 'local_syllabus')];
$table->attributes['class'] = 'generaltable sy-tabla';
$table->data = [
    [s(get_string('ind:queue', 'local_syllabus')), $unavailable],
    [s(get_string('ind:production', 'local_syllabus')), $unavailable],
];
echo html_writer::table($table);
echo $OUTPUT->notification(get_string('ind:notice', 'local_syllabus'), 'info', false);
echo $OUTPUT->footer();
