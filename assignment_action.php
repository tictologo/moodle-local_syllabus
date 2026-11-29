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
 * Extend, shorten or revoke an assignment, keeping the history (HU-EQU-07).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\assignment_change_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
if (!in_array($do, ['extend', 'revoke'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}

$title = get_string('assignment:' . $do, 'local_syllabus');
$url = page::setup('/assignment_action.php', ['id' => $id, 'do' => $do], $title);
try {
    [$assignment] = assignment_service::require_manage((int) $USER->id, $id);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $assignment->unitid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/team.php', ['unitid' => $unit->id]);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unit->id]));
$PAGE->navbar->add(get_string('team', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

$person = \core_user::get_user((int) $assignment->userid);
$subject = (int) $assignment->subjectid > 0
    ? $DB->get_record('local_syllabus_subject', ['id' => $assignment->subjectid], 'code, name')
    : null;
$a = (object) [
    'person' => $person ? fullname($person) : '—',
    'role' => get_string('role:' . $assignment->role, 'local_syllabus'),
    'scope' => $subject ? $subject->code . ' ' . $subject->name : $unit->code . ' ' . $unit->name,
    'start' => institutional_clock::format((int) $assignment->timestart, 'Y-m-d'),
    'end' => (int) $assignment->timeend === 0
        ? get_string('assignment:open', 'local_syllabus')
        : institutional_clock::format((int) $assignment->timeend, 'Y-m-d'),
];
$form = new assignment_change_form($url, [
    'do' => $do,
    'assignment' => $assignment,
    'summary' => html_writer::tag('p', s(get_string('assignment:summary', 'local_syllabus', $a))),
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($do === 'extend') {
            assignment_service::extend((int) $USER->id, $id, (int) ($data->timeend ?? 0), (string) ($data->reason ?? ''));
        } else {
            assignment_service::revoke((int) $USER->id, $id, (string) $data->reason);
        }
        redirect(
            $back,
            get_string('assignment:' . $do . 'done', 'local_syllabus'),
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
echo $OUTPUT->heading(s($title));
$form->display();
echo $OUTPUT->footer();
