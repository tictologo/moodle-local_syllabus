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
 * Creates the syllabus of a subject from an approved revision of another syllabus (HU-CAR-14, D-026).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\syllabus_copy_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = required_param('subjectid', PARAM_INT);
$title = get_string('syl:copytitle', 'local_syllabus');
$url = page::setup('/syllabus_copy.php', ['subjectid' => $subjectid], $title);
page::require_by_id(action::SYLLABUS_COPY, target::SUBJECT, $subjectid);
$subject = subject_service::get($subjectid);
$back = new \core\url('/local/syllabus/syllabus.php', ['subjectid' => $subjectid]);
page::add_subject_crumbs((int) $subject->unitid);
$PAGE->navbar->add(s($subject->code), $back);
$PAGE->navbar->add($title);
if (syllabus_service::for_subject($subjectid)) {
    redirect($back, get_string('error:syllabusexists', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}

$form = new syllabus_copy_form($url, [
    'subjectid' => $subjectid,
    'sources' => syllabus_service::copy_sources((int) $USER->id, $subjectid),
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $copy = syllabus_service::copy_from((int) $USER->id, $subjectid, (int) $data->sourcerevid);
        $next = new \core\url('/local/syllabus/syllabus.php', ['id' => $copy['revid']]);
        if ($copy['omitted']) {
            // RAI or RAP that the subject cannot select are left out with a notice (QN-CAR-5).
            \core\notification::warning(s(get_string('syl:copyomitted', 'local_syllabus', implode(', ', $copy['omitted']))));
        }
        redirect($next, get_string('syl:copydone', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
