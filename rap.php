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
 * A RAP of a programme: its revisions and its correspondences with RAI (HU-PRO-10, HU-PRO-11).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\referent\rap_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('rap:plural', 'local_syllabus');
$url = page::setup('/rap.php', ['id' => $id], $title);
$revision = rap_service::get_revision($id);
try {
    if (!$revision) {
        permission_service::deny_not_found((int) $USER->id, action::REFERENT_VIEW, target::OUTCOME_REVISION, $id);
    }
    $unittarget = permission_service::require_access_by_id(
        (int) $USER->id,
        action::REFERENT_VIEW,
        target::UNIT,
        (int) $revision->unitid
    );
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $revision->unitid], 'id, code, name', MUST_EXIST);
$listurl = new \core\url('/local/syllabus/referents.php', ['unitid' => $unit->id, 'tab' => 'rap']);
$PAGE->set_title($revision->code . ' · ' . $unit->code);
$PAGE->navbar->add($unit->code . ' · ' . $title, $listurl);
$PAGE->navbar->add($revision->code);

$revisions = rap_service::revisions((int) $revision->outcomeid);
$currentid = (int) $revision->currentrevid;
$draft = null;
foreach ($revisions as $rev) {
    if ($rev->status === rap_service::DRAFT) {
        $draft = $rev;
    }
}
$tz = \local_syllabus\local\time\institutional_clock::timezone()->getName();
$names = [];
$userids = array_unique(array_map(fn($r) => (int) $r->usermodified, $revisions));
if ($userids) {
    $fields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
    foreach ($DB->get_records_list('user', 'id', $userids, '', $fields) as $user) {
        $names[$user->id] = fullname($user);
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($revision->code . ' · ' . $unit->code . ' ' . $unit->name));

$buttons = '';
if ($draft) {
    $drafttarget = target::outcome_revision((int) $draft->id);
    if (page::can(action::OUTCOME_EDIT, $drafttarget)) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/rap_edit.php', ['revid' => $draft->id]),
            get_string('rap:edit', 'local_syllabus'),
            'get'
        );
    }
    if (page::can(action::OUTCOME_APPROVE, $drafttarget)) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/rap_action.php', ['revid' => $draft->id, 'do' => 'approve']),
            get_string('rap:approve', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        );
    }
} else if ($currentid) {
    $currenttarget = target::outcome_revision($currentid);
    if (page::can(action::OUTCOME_EDIT, $currenttarget)) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/rap_action.php', ['revid' => $currentid, 'do' => 'revise']),
            get_string('rap:revise', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        );
    }
}
if ($currentid && page::can(action::OUTCOME_APPROVE, target::outcome_revision($currentid))) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/rap_map.php', ['revid' => $currentid]),
        get_string('rap:map', 'local_syllabus'),
        'get'
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

$table = new html_table();
$table->caption = get_string('rap:revisions', 'local_syllabus');
$table->head = [
    get_string('referent:revnum', 'local_syllabus'),
    get_string('rap:state', 'local_syllabus'),
    get_string('rap:text', 'local_syllabus'),
    get_string('rap:sourcedoc', 'local_syllabus'),
    get_string('referent:author', 'local_syllabus'),
    get_string('lastmodified'),
];
foreach ($revisions as $rev) {
    $table->data[] = [
        (int) $rev->revnum,
        page::badge(
            get_string('rap:status:' . $rev->status, 'local_syllabus'),
            $rev->status === rap_service::APPROVED ? 'success' : 'secondary'
        ),
        format_text($rev->description, FORMAT_PLAIN),
        $rev->sourcedoc === null ? '—' : s($rev->sourcedoc),
        s($names[$rev->usermodified] ?? '—'),
        userdate((int) $rev->timemodified, get_string('strftimedatetimeshort', 'langconfig'), $tz),
    ];
}
echo html_writer::table($table);

echo $OUTPUT->heading(get_string('rap:mappings', 'local_syllabus'), 3);
$mappings = $currentid ? rap_service::mappings($currentid) : [];
if (!$mappings) {
    echo $OUTPUT->notification(get_string('rap:nomappings', 'local_syllabus'), 'info', false);
} else {
    $table = new html_table();
    $table->caption = get_string('rap:mappings', 'local_syllabus');
    $table->head = [
        get_string('rap:rai', 'local_syllabus'),
        get_string('referent:revnum', 'local_syllabus'),
        get_string('rap:text', 'local_syllabus'),
        get_string('rap:sourcedoc', 'local_syllabus'),
    ];
    foreach ($mappings as $mapping) {
        $code = s($mapping->code);
        if ($mapping->later) {
            // The correspondence keeps the revision it was approved with (CA-PRO-11.3).
            $code .= ' ' . page::badge(get_string('rap:railater', 'local_syllabus'), 'warning');
        }
        // A correspondence recorded before 0.4.0 has no evidence and is attributed to nobody.
        $legacy = $mapping->sourcedoc === null && !(int) $mapping->usermodified;
        $source = $legacy ? get_string('rap:legacylink', 'local_syllabus') : s($mapping->sourcedoc);
        $table->data[] = [$code, (int) $mapping->revnum, s(shorten_text($mapping->description, 160)), $source];
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
