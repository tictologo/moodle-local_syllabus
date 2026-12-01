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
 * One academic supervisor for several units in one operation (HU-PRO-13, D-036).
 *
 * Only the curriculum manager opens it; the service checks the permission on every unit again under the lock.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\supervisor_bulk_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$title = get_string('supervisors:title', 'local_syllabus');
$url = page::setup('/supervisors.php', [], $title);
// The institutional assignments and the units are the curriculum manager's: the same grant opens both (capabilities.md).
page::require_action(action::UNIT_CREATE, target::new_unit(unit_service::TYPE_PROGRAM));
$back = new \core\url('/local/syllabus/units.php');
$PAGE->navbar->add(get_string('units', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

// Only active units are offered (CA-PRO-13.4); the archived ones are read only.
$units = [];
foreach ($DB->get_records('local_syllabus_unit', ['status' => unit_service::ACTIVE], 'code', 'id, code, name') as $unit) {
    $units[(int) $unit->id] = $unit->code . ' · ' . $unit->name;
}
$search = optional_param('search', '', PARAM_TEXT);
$chosen = array_filter([optional_param('userids', 0, PARAM_INT)]);
$candidates = assignment_service::candidates((int) $USER->id, $search, $chosen);

$form = new supervisor_bulk_form($url, ['candidates' => $candidates, 'units' => $units]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $result = assignment_service::assign_supervisor_units(
            (int) $USER->id,
            supervisor_bulk_form::to_service($data, array_keys($units))
        );
        $names = $DB->get_records_menu('local_syllabus_unit', null, '', 'id, code');
        $lines = [];
        foreach ($result['skipped'] as $unitid => $reason) {
            $lines[] = get_string('supervisors:skipped' . $reason, 'local_syllabus', s($names[$unitid] ?? (string) $unitid));
        }
        $message = get_string('assignment:created', 'local_syllabus', count($result['created']));
        if ($lines) {
            $message .= ' ' . implode(' ', $lines);
        }
        $type = $lines ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS;
        redirect($back, $message, null, $type);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string('supervisors:intro', 'local_syllabus'));
if (!$candidates) {
    echo $OUTPUT->notification(get_string('assignment:searchfirstone', 'local_syllabus'), 'info', false);
}
$form->display();
echo $OUTPUT->footer();
