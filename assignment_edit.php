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
 * New assignment of the academic team (HU-EQU-01, 02, 04, 05, 09, 10).
 *
 * kind: responsible, supervisor, substitute, deanery (curriculum manager), team or reviewer of a delivery (academic
 * lead with authority, HU-EQU-05).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\assignment_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$kind = required_param('kind', PARAM_ALPHA);
if (!in_array($kind, ['responsible', 'supervisor', 'substitute', 'deanery', 'team', 'reviewer'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$team = $kind === 'team';
$reviewer = $kind === 'reviewer';
$deliveryid = $reviewer ? required_param('deliveryid', PARAM_INT) : 0;

$title = get_string('assignment:add' . $kind, 'local_syllabus');
$params = ['unitid' => $unitid, 'kind' => $kind] + ($reviewer ? ['deliveryid' => $deliveryid] : []);
$url = page::setup('/assignment_edit.php', $params, $title);
$manageteam = $team || $reviewer;
page::require_unit_action($manageteam ? action::ASSIGNMENT_MANAGE_TEAM : action::ASSIGNMENT_MANAGE_INSTITUTIONAL, $unitid);
if ($reviewer) {
    // The delivery must be of a subject owned by this very unit (HU-EQU-05 E1): any other id is told as missing.
    $sql = "SELECT d.id FROM {local_syllabus_delivery} d JOIN {local_syllabus_subject} s ON s.id = d.subjectid
             WHERE d.id = :id AND s.unitid = :unitid";
    if (!$DB->record_exists_sql($sql, ['id' => $deliveryid, 'unitid' => $unitid])) {
        // Recorded like any missing record, with the unit it was tried under (Codex S9-S10, H6).
        try {
            \local_syllabus\local\access\permission_service::deny_not_found(
                (int) $USER->id,
                action::ASSIGNMENT_MANAGE_TEAM,
                'delivery',
                $deliveryid,
                ['unitid' => $unitid]
            );
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = $reviewer ? new \core\url('/local/syllabus/delivery.php', ['id' => $deliveryid])
    : new \core\url('/local/syllabus/team.php', ['unitid' => $unitid]);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
if ($reviewer) {
    // The reviewer is added from the delivery, not from the team page: the crumb says so (AG-42).
    $PAGE->navbar->add(s(delivery_target::label_of(delivery_service::get($deliveryid))), $back);
} else {
    $PAGE->navbar->add(get_string('team', 'local_syllabus'), $back);
}
$PAGE->navbar->add($title);

// Candidates found on the server from the search, plus the people already chosen so the choice is kept.
$search = optional_param('search', '', PARAM_TEXT);
// The list is multiple for team, supervisors and deanery, and single for the lead, substitute and reviewer.
$chosen = in_array($kind, ['team', 'supervisor', 'deanery'], true)
    ? optional_param_array('userids', [], PARAM_INT)
    : array_filter([optional_param('userids', 0, PARAM_INT)]);
try {
    $candidates = assignment_service::candidates((int) $USER->id, $search, $chosen);
} catch (validation_exception $e) {
    // An oversized list is refused before any query; the form starts again empty.
    \core\notification::error(reset($e->errors));
    $candidates = assignment_service::candidates((int) $USER->id, $search);
}
$subjects = [];
if ($team) {
    $owned = $DB->get_records('local_syllabus_subject', ['unitid' => $unitid, 'status' => 1], 'code', 'id, code, name');
    foreach ($owned as $subject) {
        $subjects[(int) $subject->id] = $subject->code . ' · ' . $subject->name;
    }
}
$principal = '';
if ($kind === 'responsible' || $kind === 'substitute') {
    $current = assignment_service::current_principal($unitid);
    $principal = $current ? fullname(\core_user::get_user((int) $current->userid)) : '';
}

$form = new assignment_form($url, [
    'kind' => $kind,
    'unitid' => $unitid,
    'actorid' => (int) $USER->id,
    'candidates' => $candidates,
    'subjects' => $subjects,
    'deliveryid' => $deliveryid,
    'principal' => $principal,
]);
if (!$form->is_submitted() && $search !== '') {
    // The criterion of a search that came in the address fills the box again (AG-33, AG-42).
    $form->set_data(['search' => $search]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $values = assignment_form::to_service($data);
        if ($team) {
            $ids = assignment_service::assign_team((int) $USER->id, $unitid, $values);
        } else if ($reviewer) {
            $ids = [assignment_service::assign_reviewer((int) $USER->id, $deliveryid, $values)];
        } else {
            $ids = assignment_service::assign_institutional((int) $USER->id, $unitid, assignment_form::role($kind), $values);
        }
        redirect(
            $back,
            get_string('assignment:created', 'local_syllabus', count($ids)),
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
echo $OUTPUT->heading(s($title . ' · ' . $unit->code . ' ' . $unit->name));
if (!$candidates) {
    $several = $team || in_array($kind, ['supervisor', 'deanery'], true);
    $searchhint = $several ? 'assignment:searchfirst' : 'assignment:searchfirstone';
    echo $OUTPUT->notification(get_string($searchhint, 'local_syllabus'), 'info', false);
}
$form->display();
echo $OUTPUT->footer();
