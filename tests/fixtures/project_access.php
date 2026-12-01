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

namespace local_syllabus\fixtures;

/**
 * Fixture: the projects assigned to each user, as Virtualización would answer them (D-035).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_access {
    /** @var array<string, bool> Pairs userid-requestitemid assigned. */
    public static array $assigned = [];

    /** @var callable|null What happens while Virtualización answers, such as a transition of the request. */
    public static $during = null;

    /**
     * Callback of project_access_requested.
     *
     * @param \local_syllabus\hook\project_access_requested $hook Hook.
     */
    public static function answer(\local_syllabus\hook\project_access_requested $hook): void {
        if (self::$during) {
            (self::$during)($hook);
        }
        if (!empty(self::$assigned[$hook->userid . '-' . $hook->requestitemid])) {
            $hook->grant();
        }
    }
}
