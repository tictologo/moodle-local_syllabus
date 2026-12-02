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
 * Compares two revisions of a syllabus by section and lists the developments of inputs they affect (HU-CAR-13).
 *
 * The page only reads: nothing changes automatically (D-013, D-014).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\revision_diff;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$other = optional_param('other', 0, PARAM_INT);
$title = get_string('syl:diff', 'local_syllabus');
$url = page::setup('/syllabus_compare.php', ['id' => $id] + ($other ? ['other' => $other] : []), $title);
page::require_by_id(action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $id);
$revision = syllabus_service::get_revision($id);
$label = syllabus_service::label($revision, (string) $revision->code);
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $id]);
page::add_subject_crumbs((int) $revision->unitid);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

// The other revisions of the same syllabus that the user reads; by default, the one before.
$choices = [];
foreach ($DB->get_records(syllabus_service::REVISIONS, ['syllabusid' => $revision->syllabusid], 'id DESC') as $candidate) {
    $readable = permission_service::check((int) $USER->id, action::SYLLABUS_VIEW, target::syllabus_revision((int) $candidate->id));
    if ((int) $candidate->id === $id || !$readable->allowed) {
        continue;
    }
    $choices[(int) $candidate->id] = syllabus_service::label($candidate, (string) $revision->code) . ' · '
        . get_string('syl:status:' . $candidate->status, 'local_syllabus');
}
if (!$other && $choices) {
    $earlier = array_filter(array_keys($choices), fn(int $candidate): bool => $candidate < $id);
    $other = $earlier ? max($earlier) : (int) array_key_first($choices);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $revision->subjectname . ' · ' . $title));
if (!$choices) {
    echo $OUTPUT->notification(get_string('syl:diffnone', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
$select = new \core\output\single_select(
    new \core\url('/local/syllabus/syllabus_compare.php', ['id' => $id]),
    'other',
    $choices,
    $other,
    null
);
$select->set_label(get_string('syl:diffwith', 'local_syllabus', $label));
echo html_writer::div($OUTPUT->render($select), 'mb-3');

try {
    $diff = revision_diff::compare((int) $USER->id, $id, $other);
} catch (access_denied_exception $e) {
    // A revision the user does not read is denied like a missing one (CA-CAR-13.5).
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
} catch (validation_exception $e) {
    echo $OUTPUT->notification(implode(' ', $e->errors), 'error');
    echo $OUTPUT->footer();
    exit;
}
echo html_writer::tag('p', s(get_string('syl:diffbetween', 'local_syllabus', (object) [
    'base' => $diff->baselabel,
    'other' => $diff->otherlabel,
])), ['class' => 'text-muted']);
echo $OUTPUT->notification(get_string('syl:diffnochange', 'local_syllabus'), 'info', false);
if ($diff->identical) {
    echo html_writer::div(get_string('syl:diffidentical', 'local_syllabus'), 'sy-vacio mb-3');
}

$sections = syllabus_service::sections();
$sectionname = fn(int $section): string => isset($sections[$section])
    ? get_string('syl:section:' . $sections[$section], 'local_syllabus') : '—';
$badges = [
    revision_diff::ADDED => 'success',
    revision_diff::REMOVED => 'danger',
    revision_diff::MOVED => 'info',
    revision_diff::CHANGED => 'warning',
];

if ($diff->fields || $diff->items) {
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = get_string('syl:diffchanges', 'local_syllabus');
    $table->head = [
        get_string('syl:diffsection', 'local_syllabus'),
        get_string('syl:diffcomponent', 'local_syllabus'),
        get_string('syl:diffchange', 'local_syllabus'),
    ];
    foreach ($diff->fields as $field) {
        $table->data[] = [
            s($sectionname($field['section'])),
            s(get_string('syl:difffield:' . $field['field'], 'local_syllabus')),
            page::badge(get_string('syl:diff:' . revision_diff::CHANGED, 'local_syllabus'), $badges[revision_diff::CHANGED]),
        ];
    }
    foreach ($diff->items as $item) {
        $component = html_writer::span(s(get_string('syl:diffkind:' . $item['kind'], 'local_syllabus')), 'small text-muted')
            . ' ' . s($item['title']);
        if ($item['previous'] !== '') {
            $previous = get_string('syl:diffprevious', 'local_syllabus', $item['previous']);
            $component .= html_writer::div(s($previous), 'small text-muted');
        }
        $change = page::badge(get_string('syl:diff:' . $item['change'], 'local_syllabus'), $badges[$item['change']]);
        if ($item['structural']) {
            $change .= ' ' . page::badge(get_string('syl:diffstructural', 'local_syllabus'), 'secondary');
        }
        $table->data[] = [s($sectionname($item['section'])), $component, $change];
    }
    echo html_writer::table($table);
}
if ($diff->relations['added'] || $diff->relations['removed']) {
    echo html_writer::tag('p', s(get_string('syl:diffrelations', 'local_syllabus', (object) $diff->relations)));
}
if ($diff->affected) {
    // Developments delivered for the earlier revision that need confirmation or update (RN-CAR-41, D-013).
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = get_string('syl:diffaffected', 'local_syllabus', $diff->baselabel);
    $table->head = [
        get_string('syl:diffkind:topic', 'local_syllabus'),
        get_string('syl:diffchange', 'local_syllabus'),
        get_string('syl:diffdeliveries', 'local_syllabus'),
    ];
    foreach ($diff->affected as $affected) {
        $table->data[] = [
            s($affected['topic']),
            page::badge(get_string('syl:diff:' . $affected['change'], 'local_syllabus'), $badges[$affected['change']]),
            s(implode('; ', $affected['deliveries'])),
        ];
    }
    echo html_writer::table($table);
}
// A secondary button, like «Back» on the other pages (AG-58).
echo html_writer::div(html_writer::link($back, get_string('back'), ['class' => 'btn btn-secondary']), 'mt-3');
echo $OUTPUT->footer();
