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

use core\hook\navigation\primary_extend;

/**
 * Callbacks for the core hooks that Syllabus listens to (db/hooks.php).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hook_callbacks {
    /**
     * Adds the Syllabus entry to the primary navigation.
     *
     * Runs on every page, so it only uses the capability check, which Moodle answers from the
     * access data already cached for the request: no query is added to the page.
     *
     * @param primary_extend $hook The hook.
     */
    public static function extend_primary_navigation(primary_extend $hook): void {
        if (during_initial_install() || !isloggedin() || isguestuser()) {
            return;
        }
        // Without doanything: site administrators gain no access they were not granted (T-02).
        if (!has_capability('local/syllabus:view', \core\context\system::instance(), null, false)) {
            return;
        }
        $hook->get_primaryview()->add(
            get_string('pluginname', 'local_syllabus'),
            new \core\url('/local/syllabus/index.php'),
            \navigation_node::TYPE_CUSTOM,
            null,
            'local_syllabus'
        );
    }
}
