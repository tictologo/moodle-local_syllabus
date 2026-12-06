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
use local_syllabus\local\syllabus\item_service;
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

$sources = syllabus_service::copy_sources((int) $USER->id, $subjectid);
$form = new syllabus_copy_form($url, [
    'subjectid' => $subjectid,
    'sources' => $sources,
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

// What each source holds, so that the choice is informed before copying (RC-007). Only the sources the user can read.
if ($sources) {
    $kinds = [
        item_service::OBJECTIVE => 'syl:copypreview:objectives',
        item_service::COMPETENCE => 'syl:copypreview:competences',
        item_service::TOPIC => 'syl:copypreview:topics',
        item_service::STRATEGY => 'syl:copypreview:strategies',
        item_service::SOURCE => 'syl:copypreview:sources',
    ];
    [$insql, $inparams] = $DB->get_in_or_equal(array_keys($sources), SQL_PARAMS_NAMED);
    $counts = [];
    $rows = $DB->get_recordset_sql(
        "SELECT revid, kind, COUNT(1) AS total FROM {" . item_service::TABLE . "}
          WHERE revid $insql GROUP BY revid, kind",
        $inparams
    );
    foreach ($rows as $row) {
        $counts[(int) $row->revid][$row->kind] = (int) $row->total;
    }
    $rows->close();
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->caption = get_string('syl:copypreview', 'local_syllabus');
    $table->head = array_merge([get_string('syl:copysource', 'local_syllabus')], array_map(
        fn($key) => get_string($key, 'local_syllabus'),
        array_values($kinds)
    ));
    foreach ($sources as $revid => $label) {
        $table->data[] = array_merge([s($label)], array_map(
            fn($kind) => $counts[$revid][$kind] ?? 0,
            array_keys($kinds)
        ));
    }
    echo html_writer::table($table);
}
echo $OUTPUT->footer();
