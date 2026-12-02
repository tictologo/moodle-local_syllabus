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
 * Creates a grouped request to CREA with several subjects of one unit (HU-SOL-05).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\request_group_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\request_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$title = get_string('sol:group:new', 'local_syllabus');
$url = page::setup('/request_group.php', ['unitid' => $unitid], $title);
page::require_action(action::REQUEST_CREATE, target::new_request_of_unit($unitid));
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/requests.php', ['unitid' => $unitid]);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, new \core\url('/local/syllabus/unit.php', ['id' => $unitid]));
$PAGE->navbar->add(get_string('sol:unitlist', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

$subjects = request_service::groupable($unitid);
$form = new request_group_form($url, ['unitid' => $unitid, 'subjects' => $subjects]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $id = request_service::create_grouped(
            (int) $USER->id,
            array_map('intval', (array) $data->subjectids),
            (string) $data->interventiontype,
            $form->values($data)
        );
        redirect(
            new \core\url('/local/syllabus/request.php', ['id' => $id]),
            get_string('sol:saved', 'local_syllabus'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name . ' · ' . $title));
echo html_writer::div(s(get_string('sol:group:intro', 'local_syllabus')), 'mb-3');
if (count($subjects) < 2) {
    // Without two eligible subjects there is nothing to group: the notice and the way back, no form (AG-52).
    echo $OUTPUT->notification(get_string('sol:group:fewsubjects', 'local_syllabus'), 'info', false);
    echo $OUTPUT->single_button($back, get_string('back'), 'get');
} else {
    $form->display();
}
echo $OUTPUT->footer();
