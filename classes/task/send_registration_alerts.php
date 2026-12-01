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

namespace local_syllabus\task;

use local_syllabus\local\unit\registration_alert;

/**
 * Daily alert of the coming end of the recorded validity of the qualified registrations (HU-PRO-15, D-044 c).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class send_registration_alerts extends \core\task\scheduled_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:sendregistrationalerts', 'local_syllabus');
    }

    /**
     * Sends the alerts due today; running it twice on the same day sends nothing new (CA-PRO-15.1).
     */
    public function execute() {
        mtrace('Syllabus registration alerts sent: ' . registration_alert::run());
    }
}
