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
 * Home page of Syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

require_login(null, false);
// Guests see no data of Syllabus: they must log in with an account (CA-GEN-01.2).
if (isguestuser()) {
    redirect(get_login_url());
}

$context = \core\context\system::instance();
// Without doanything: site administrators gain no access they were not granted (ADR-003, T-02).
require_capability('local/syllabus:view', $context, null, false);

$url = new \core\url('/local/syllabus/index.php');
$title = get_string('pluginname', 'local_syllabus');

$PAGE->set_context($context);
$PAGE->set_url($url);
$PAGE->set_pagelayout('standard');
$PAGE->set_title($title);
$PAGE->set_heading($title);
$PAGE->add_body_class('local-syllabus');

$output = $PAGE->get_renderer('local_syllabus');

echo $output->header();
echo $output->render(new \local_syllabus\output\home());
echo $output->footer();
