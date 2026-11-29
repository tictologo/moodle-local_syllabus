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

namespace local_syllabus\event;

/**
 * Event unit_reactivated: Unit reactivated.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class unit_reactivated extends unit_base {
    /** @var string Kind of change. */
    protected const CRUD = 'u';

    /** @var string Verb of the description. */
    protected const VERB = 'reactivated';

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:unit_reactivated', 'local_syllabus');
    }

    /**
     * Record of the unit.
     *
     * @return \core\url
     */
    public function get_url() {
        return new \core\url('/local/syllabus/unit.php', ['id' => $this->objectid]);
    }
}
