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

    /**
     * Creates the fictitious pilot case: units 101 and 104, their subjects, the pilot_ users and their assignments.
     *
     * @Given /^the Syllabus pilot case exists$/
     */
    public function the_syllabus_pilot_case_exists(): void {
        $pilot = \testing_util::get_data_generator()->get_plugin_generator('local_syllabus')->create_pilot();
        // The login step of Behat uses the username as password.
        foreach ($pilot['users'] as $user) {
            update_internal_user_password($user, $user->username);
        }
    }

    /**
     * Creates assignments with dates relative to today in the institutional time zone.
     *
     * Columns: user (username), role, unit (code), subject (code, optional), start and end (days from today, for
     * example -30 or 10; end empty for an open assignment).
     *
     * @Given /^the following Syllabus assignments exist:$/
     * @param \Behat\Gherkin\Node\TableNode $table Assignments.
     */
    public function the_following_syllabus_assignments_exist(\Behat\Gherkin\Node\TableNode $table): void {
        global $DB;
        $generator = \testing_util::get_data_generator()->get_plugin_generator('local_syllabus');
        $clock = \local_syllabus\local\time\institutional_clock::class;
        $day = function (string $offset) use ($clock): int {
            $today = (new \DateTimeImmutable('@' . $clock::now()))->setTimezone($clock::timezone())->setTime(0, 0, 0);
            return $today->modify(((int) $offset >= 0 ? '+' : '') . (int) $offset . ' days')->getTimestamp();
        };
        foreach ($table->getHash() as $row) {
            $code = trim($row['subject'] ?? '');
            $subject = $code === '' ? 0 : $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
            $generator->create_assignment([
                'userid' => $DB->get_field('user', 'id', ['username' => $row['user']], MUST_EXIST),
                'role' => $row['role'],
                'unitid' => $DB->get_field('local_syllabus_unit', 'id', ['code' => $row['unit']], MUST_EXIST),
                'subjectid' => $subject,
                'timestart' => $day($row['start']),
                'timeend' => trim($row['end'] ?? '') === '' ? 0 : $day($row['end']),
            ]);
        }
    }
}
