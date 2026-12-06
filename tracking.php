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
 * Tracking of the subjects of a unit: request and project of each one, and the common subjects that the plans of a
 * programme take, in reading only (HU-SEG-01, 03, 04, 11; HU-GEN permission). Every state is labelled as simulated or
 * shown as not available (D-003).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\tracking\simulated_provider;
use local_syllabus\local\tracking\tracking_service;
use local_syllabus\output\page;
use local_syllabus\output\tracking_presenter;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = optional_param('unitid', 0, PARAM_INT);
$title = get_string('nav:tracking', 'local_syllabus');
if (!$unitid) {
    // Without a unit: the only one the user can follow, or the list of them, never a missing-parameter error (H-07).
    page::setup('/tracking.php', [], $title);
    $choices = array_filter(
        \local_syllabus\local\unit\unit_service::visible_units((int) $USER->id),
        fn(\stdClass $unit): bool => page::can(action::TRACKING_VIEW, target::unit((int) $unit->id))
    );
    if (!$choices) {
        try {
            \local_syllabus\local\access\permission_service::deny_without_scope((int) $USER->id, action::TRACKING_VIEW, 'unit');
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
    if (count($choices) === 1) {
        redirect(new \core\url('/local/syllabus/tracking.php', ['unitid' => (int) reset($choices)->id]));
    }
    $PAGE->navbar->add($title);
    echo $OUTPUT->header();
    echo $OUTPUT->heading($title);
    $links = '';
    foreach ($choices as $choice) {
        $links .= html_writer::tag('li', html_writer::link(
            new \core\url('/local/syllabus/tracking.php', ['unitid' => (int) $choice->id]),
            s($choice->code . ' · ' . $choice->name)
        ));
    }
    echo html_writer::tag('p', s(get_string('track:chooseunit', 'local_syllabus')));
    echo html_writer::tag('ul', $links);
    echo $OUTPUT->footer();
    exit;
}
page::setup('/tracking.php', ['unitid' => $unitid], $title);
page::require_unit_action(action::TRACKING_VIEW, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name, unittype', MUST_EXIST);
$PAGE->navbar->add(s($unit->code), new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add($title);
$userid = (int) $USER->id;

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name . ' · ' . $title));
echo html_writer::div(s(get_string('track:intro', 'local_syllabus')), 'sy-intro mb-3');
// Only the simulated provider makes every state simulated; otherwise each state carries the origin it reports.
$notice = simulated_provider::enabled() ? 'track:notice' : 'track:notice:provider';
echo $OUTPUT->notification(get_string($notice, 'local_syllabus'), 'info', false);

$rows = tracking_service::unit_rows($userid, $unitid);
// Search and filter by stage: only a view of the rows already authorised, never a permission (RE-010).
$query = trim(optional_param('q', '', PARAM_TEXT));
$stagefilter = optional_param('stage', '', PARAM_ALPHA);
$stages = ['' => get_string('track:allstages', 'local_syllabus')];
foreach (
    [
        tracking_service::STAGE_NONE, tracking_service::STAGE_PREPARATION, tracking_service::STAGE_RECEIVED,
        tracking_service::STAGE_QUEUE, tracking_service::STAGE_PROCESS, tracking_service::STAGE_DELIVERED,
        tracking_service::STAGE_CLOSED, tracking_service::STAGE_UNAVAILABLE,
    ] as $stage
) {
    $stages[$stage] = get_string('track:stage:' . $stage, 'local_syllabus');
}
$stagefilter = isset($stages[$stagefilter]) ? $stagefilter : '';
echo page::filter_bar('/tracking.php', ['unitid' => $unitid], $query, get_string('track:search', 'local_syllabus'), [
    'stage' => ['label' => get_string('track:stage', 'local_syllabus'), 'options' => $stages, 'value' => $stagefilter],
]);
$needle = core_text::strtolower($query);
$rows = array_values(array_filter($rows, function (\stdClass $row) use ($needle, $stagefilter): bool {
    if ($stagefilter !== '' && $row->stage !== $stagefilter) {
        return false;
    }
    return $needle === '' || core_text::strpos(core_text::strtolower($row->code . ' ' . $row->name), $needle) !== false;
}));
$received = [];
if (page::can(action::TRACKING_VIEW_RECEIVED, target::unit($unitid)) && $unit->unittype === 'program') {
    $received = tracking_service::received_rows($userid, $unitid);
}

// One row of the table of the owner unit: the cells for a row of tracking_service.
$ownrow = function (stdClass $row) use ($unitid): array {
    $item = $row->item;
    $status = $row->status;
    $asked = in_array($row->stage, [tracking_service::STAGE_QUEUE, tracking_service::STAGE_PROCESS,
        tracking_service::STAGE_DELIVERED, tracking_service::STAGE_UNAVAILABLE], true);
    $stage = tracking_presenter::stage($row->stage, $status) . ' ' . tracking_presenter::blocked($status);
    $action = '';
    if ($item && tracking_service::is_project($item)) {
        $action = page::row_action(
            new \core\url('/local/syllabus/tracking_project.php', ['id' => $item->id]),
            'i/abrir',
            get_string('track:open', 'local_syllabus', $item->code)
        );
    } else if ($item) {
        $action = page::row_action(
            new \core\url('/local/syllabus/request.php', ['id' => $item->requestid]),
            'i/abrir',
            get_string('sol:open', 'local_syllabus', $item->code)
        );
    }
    if ($asked && !$status) {
        // CREA reports nothing yet: one compact cell instead of «Not available» in four columns (RE-010, RE-011).
        $cell = new html_table_cell(tracking_presenter::unavailable());
        $cell->colspan = 4;
        return [
            s($row->code),
            s($row->name),
            $item ? s($item->code) : '—',
            $stage,
            $cell,
            $item ? s(syllabus_service::label($item, (string) $row->code)) : '—',
            $action,
        ];
    }
    return [
        s($row->code),
        s($row->name),
        $item ? s($item->code) : '—',
        $stage,
        $asked ? tracking_presenter::state($status) : '—',
        $asked ? tracking_presenter::progress($status) : '—',
        $asked ? ($status && $status->queueposition
            ? (int) $status->queueposition . ' ' . tracking_presenter::origin($status) : tracking_presenter::unavailable()) : '—',
        $asked ? ($status && $status->timecommitted
            ? s(tracking_presenter::date($status->timecommitted)) . ' ' . tracking_presenter::origin($status) . ' '
                . tracking_presenter::flag($status, (int) $item->desireddate)
            : tracking_presenter::unavailable()) : '—',
        $item ? s(syllabus_service::label($item, (string) $row->code)) : '—',
        $action,
    ];
};

$table = new html_table();
$table->caption = get_string('track:own', 'local_syllabus');
$table->attributes['class'] = 'generaltable sy-tabla';
$table->head = [
    get_string('subject:code', 'local_syllabus'),
    get_string('subject:name', 'local_syllabus'),
    get_string('track:project', 'local_syllabus'),
    get_string('track:stage', 'local_syllabus'),
    get_string('track:state', 'local_syllabus'),
    get_string('track:progress', 'local_syllabus'),
    get_string('track:queue', 'local_syllabus'),
    get_string('track:committed', 'local_syllabus'),
    get_string('sol:revision', 'local_syllabus'),
    get_string('actions'),
];
foreach ($rows as $row) {
    $table->data[] = $ownrow($row);
}
if ($rows) {
    echo html_writer::table($table);
} else {
    echo $OUTPUT->notification(get_string('track:nosubjects', 'local_syllabus'), 'info', false);
}

if ($unit->unittype === 'program') {
    // Common subjects that the plans of the programme take: only state, percentage and block, no actions (D-012).
    echo $OUTPUT->heading(get_string('track:received', 'local_syllabus'), 3);
    if (!$received) {
        echo html_writer::div(get_string('track:receivednone', 'local_syllabus'), 'sy-vacio mb-3');
    } else {
        $common = new html_table();
        $common->caption = get_string('track:received', 'local_syllabus');
        // The heading above already shows it: the caption stays for screen readers only (AG-55).
        $common->captionhide = true;
        $common->attributes['class'] = 'generaltable sy-tabla';
        $common->head = [
            get_string('subject:code', 'local_syllabus'),
            get_string('subject:name', 'local_syllabus'),
            get_string('participation:owner', 'local_syllabus'),
            get_string('track:stage', 'local_syllabus'),
            get_string('track:state', 'local_syllabus'),
            get_string('track:progress', 'local_syllabus'),
            get_string('actions'),
        ];
        foreach ($received as $row) {
            $asked = in_array($row->stage, [tracking_service::STAGE_QUEUE, tracking_service::STAGE_PROCESS,
                tracking_service::STAGE_DELIVERED, tracking_service::STAGE_UNAVAILABLE], true);
            $action = $row->item ? page::row_action(
                new \core\url('/local/syllabus/tracking_project.php', ['id' => $row->item->id, 'unitid' => $unitid]),
                'i/abrir',
                get_string('track:open', 'local_syllabus', $row->code)
            ) : '';
            $common->data[] = [
                s($row->code),
                s($row->name),
                s($row->unitcode),
                tracking_presenter::stage($row->stage, $row->status) . ' ' . tracking_presenter::blocked($row->status),
                $asked ? tracking_presenter::state($row->status) : '—',
                $asked ? tracking_presenter::progress($row->status) : '—',
                $action,
            ];
        }
        echo html_writer::table($common);
    }
}
echo $OUTPUT->footer();
