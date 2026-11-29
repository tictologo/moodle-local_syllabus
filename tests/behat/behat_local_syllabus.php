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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps of Syllabus that prepare fictitious scenarios (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_syllabus extends behat_base {
    /**
     * Loads the catalogues of the pilot (installed defaults, fictitious faculties and categories) already verified.
     *
     * @Given /^the Syllabus pilot catalogues are verified$/
     */
    public function the_syllabus_pilot_catalogues_are_verified(): void {
        \testing_util::get_data_generator()->get_plugin_generator('local_syllabus')->create_pilot_catalogs();
    }
}
