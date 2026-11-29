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
 * Records a new revision of the curricular referents of a programme (HU-PRO-09).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\referent_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\referent\referent_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$title = get_string('referent:new', 'local_syllabus');
$url = page::setup('/referent_edit.php', ['unitid' => $unitid], $title);
page::require_unit_action(action::REFERENT_EDIT, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/referents.php', ['unitid' => $unitid]);
$PAGE->navbar->add($unit->code . ' · ' . get_string('referents', 'local_syllabus'), $back);
$PAGE->navbar->add($title);

$form = new referent_form($url, ['unitid' => $unitid]);
$current = referent_service::current($unitid);
if ($current) {
    // The new revision starts from the latest one; the previous revisions stay as they were (RN-PRO-16).
    $form->set_data([
        'graduateprofile' => $current->graduateprofile,
        'purpose' => $current->purpose,
        'curriculardoc' => $current->curriculardoc,
        'docdate' => $current->docdate,
        'provenance' => $current->provenance,
        'applicability' => $current->applicability,
    ]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        referent_service::record((int) $USER->id, $unitid, (array) $data);
        redirect($back, get_string('referent:saved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
