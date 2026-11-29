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
 * «My work»: the assignments of the current user in every unit, current or ended (HU-EQU-12, closing test of S3).
 *
 * Only the user's own assignments are listed. An ended assignment stays here so the user sees that the access
 * ended and when (CA-EQU-06.3, CA-EQU-07.2).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\output\page;
use local_syllabus\output\team_table;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$title = get_string('mywork', 'local_syllabus');
page::setup('/mywork.php', [], $title);
$PAGE->navbar->add($title);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($title));
foreach (assignment_service::vacant_units_of((int) $USER->id) as $unit) {
    echo $OUTPUT->notification(get_string('vacancy:alert', 'local_syllabus', s($unit->code . ' ' . $unit->name)), 'warning', false);
}
$rows = assignment_service::user_work((int) $USER->id);
if (!$rows) {
    echo html_writer::tag('p', get_string('mywork:empty', 'local_syllabus'));
} else {
    $zone = \local_syllabus\local\time\institutional_clock::label();
    echo html_writer::tag('p', s(get_string('mywork:intro', 'local_syllabus', $zone)));
    echo team_table::render($rows, false, null);
}
echo $OUTPUT->footer();
