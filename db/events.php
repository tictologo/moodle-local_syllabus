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
 * Observers of local_syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [];
// N9 to the person assigned (HU-EQU-11). The services trigger the events after the commit.
foreach (['assignment_created', 'assignment_updated', 'assignment_revoked'] as $eventname) {
    $observers[] = [
        'eventname' => '\\local_syllabus\\event\\' . $eventname,
        'callback' => '\\local_syllabus\\local\\notification\\assignment_notifier::observe',
    ];
}
// N5: a new current revision of a syllabus, to the receiving plans (HU-PLA-12).
$observers[] = [
    'eventname' => '\\local_syllabus\\event\\syllabus_revision_approved',
    'callback' => '\\local_syllabus\\local\\notification\\revision_notifier::observe',
];
