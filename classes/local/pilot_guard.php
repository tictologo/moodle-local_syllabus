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

namespace local_syllabus\local;

/**
 * Locks of the script that loads the fictitious pilot (cli/seed_pilot.php) so it never runs on a real site (review of
 * S7 and S8, finding 6).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class pilot_guard {
    /**
     * Why the pilot may not be loaded, or null when every lock is open.
     *
     * @param mixed $allow Value of $CFG->local_syllabus_allowpilot: only the boolean true opens it.
     * @param string $confirm Value of --confirm.
     * @param string $shortname Short name of the site.
     * @return string|null notallowed or noconfirm; null when it may run.
     */
    public static function refusal(mixed $allow, string $confirm, string $shortname): ?string {
        if ($allow !== true) {
            return 'notallowed';
        }
        if ($confirm === '' || $confirm !== $shortname) {
            return 'noconfirm';
        }
        return null;
    }
}
