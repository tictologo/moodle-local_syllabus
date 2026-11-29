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
 * Curricular referents and RAP of a formal programme (HU-PRO-09, HU-PRO-10, HU-PRO-11).
 *
 * Every role of the programme reads them from the header (RN-PRO-18, CA-PRO-09.4); only the academic lead records them.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\referent\referent_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$tab = optional_param('tab', 'referents', PARAM_ALPHA);
$tab = $tab === 'rap' ? 'rap' : 'referents';

$title = get_string('referents', 'local_syllabus');
$url = page::setup('/referents.php', ['unitid' => $unitid, 'tab' => $tab], $title);
$target = page::require_unit_action(action::REFERENT_VIEW, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name, status', MUST_EXIST);
$PAGE->set_title($unit->code . ' · ' . $title);
$PAGE->navbar->add($unit->code . ' · ' . $unit->name, page::can(action::UNIT_VIEW, $target)
    ? new \core\url('/local/syllabus/unit.php', ['id' => $unitid]) : null);
$PAGE->navbar->add($title);

$userdate = fn(int $time): string => $time ? userdate(
    $time,
    get_string('strftimedate', 'langconfig'),
    \local_syllabus\local\time\institutional_clock::timezone()->getName()
) : '—';
$author = function (int $userid): string {
    global $DB;
    $fields = implode(',', \core_user\fields::get_name_fields()) . ', id';
    $user = $userid ? $DB->get_record('user', ['id' => $userid], $fields) : null;
    return $user ? s(fullname($user)) : '—';
};

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name));
echo $OUTPUT->render(new \core\output\tabtree([
    new \core\output\tabobject('referents', new \core\url($url, ['tab' => 'referents']), get_string('referents', 'local_syllabus')),
    new \core\output\tabobject('rap', new \core\url($url, ['tab' => 'rap']), get_string('rap:plural', 'local_syllabus')),
], $tab));

if ($tab === 'referents') {
    if (page::can(action::REFERENT_EDIT, $target)) {
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/referent_edit.php', ['unitid' => $unitid]),
            get_string('referent:new', 'local_syllabus'),
            'get',
            ['type' => \core\output\single_button::BUTTON_PRIMARY]
        ), 'sy-acciones mb-3');
    }
    $revisions = referent_service::revisions($unitid);
    if (!$revisions) {
        echo $OUTPUT->notification(get_string('referent:none', 'local_syllabus'), 'info', false);
        echo $OUTPUT->footer();
        exit;
    }
    $current = $revisions[0];
    echo $OUTPUT->heading(get_string('referent:revision', 'local_syllabus', $current->revnum), 3);
    $rows = [
        'graduateprofile' => format_text($current->graduateprofile, FORMAT_PLAIN),
        'purpose' => format_text($current->purpose, FORMAT_PLAIN),
        'curriculardoc' => s($current->curriculardoc),
        'docdate' => $userdate((int) $current->docdate),
        'provenance' => s($current->provenance),
        'applicability' => $current->applicability === null ? '—' : s($current->applicability),
    ];
    $list = '';
    foreach ($rows as $field => $value) {
        $list .= html_writer::tag('dt', get_string('referent:' . $field, 'local_syllabus'), ['class' => 'col-sm-3']);
        $list .= html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
    }
    echo html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);

    $table = new html_table();
    $table->caption = get_string('referent:revisions', 'local_syllabus');
    $table->head = [
        get_string('referent:revnum', 'local_syllabus'),
        get_string('referent:curriculardoc', 'local_syllabus'),
        get_string('referent:recorded', 'local_syllabus'),
        get_string('referent:author', 'local_syllabus'),
    ];
    foreach ($revisions as $revision) {
        $table->data[] = [
            (int) $revision->revnum,
            s($revision->curriculardoc),
            $userdate((int) $revision->timecreated),
            $author((int) $revision->usermodified),
        ];
    }
    echo html_writer::table($table);
    echo $OUTPUT->footer();
    exit;
}

if (page::can(action::OUTCOME_EDIT, target::new_outcome($unitid))) {
    echo html_writer::div($OUTPUT->single_button(
        new \core\url('/local/syllabus/rap_edit.php', ['unitid' => $unitid]),
        get_string('rap:new', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ), 'sy-acciones mb-3');
}
$raps = rap_service::list($unitid);
if (!$raps) {
    echo $OUTPUT->notification(get_string('rap:none', 'local_syllabus'), 'info', false);
    echo $OUTPUT->footer();
    exit;
}
$table = new html_table();
$table->head = [
    get_string('rap:code', 'local_syllabus'),
    get_string('rap:text', 'local_syllabus'),
    get_string('rap:current', 'local_syllabus'),
    get_string('rap:latest', 'local_syllabus'),
];
foreach ($raps as $rap) {
    $current = (int) $rap->currentrevid;
    $table->data[] = [
        html_writer::link(new \core\url('/local/syllabus/rap.php', ['id' => $rap->revid]), s($rap->code)),
        s(shorten_text($rap->description, 120)),
        $current ? get_string('rap:revnum', 'local_syllabus', $current === (int) $rap->revid ? $rap->revnum : $rap->revnum - 1)
            : '—',
        get_string('rap:revnum', 'local_syllabus', $rap->revnum) . ' ' .
            page::badge(
                get_string('rap:status:' . $rap->revstatus, 'local_syllabus'),
                $rap->revstatus === rap_service::APPROVED ? 'success' : 'secondary'
            ),
    ];
}
echo html_writer::table($table);
echo $OUTPUT->footer();
