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

namespace local_syllabus\local\time;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(institutional_clock::class)]
/**
 * Tests of the institutional clock (HU-GEN-07, D-036).
 *
 * Dates are fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\time\institutional_clock
 */
final class institutional_clock_test extends \advanced_testcase {
    /**
     * A new installation uses America/Bogota and reminders at 7 and 1 days.
     *
     * Criterios: CA-GEN-07.1
     */
    public function test_defaults_of_a_new_installation(): void {
        $this->assertSame('America/Bogota', get_config('local_syllabus', 'timezone'));
        $this->assertSame('7,1', get_config('local_syllabus', 'reminderdays'));
        $this->assertSame('America/Bogota', institutional_clock::timezone()->getName());
        $this->assertSame(get_string('timezone:bogota', 'local_syllabus'), institutional_clock::label());
        $this->assertSame('Colombia time (America/Bogota)', institutional_clock::label());
    }

    /**
     * Whole days in America/Bogota (UTC-5) whatever the time zone of PHP, of the site and of the user.
     *
     * Criterios: CA-GEN-07.2, CA-EQU-06.3
     */
    public function test_day_boundaries_ignore_other_time_zones(): void {
        global $CFG, $USER;
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user(['timezone' => 'Europe/Madrid']));
        $CFG->timezone = 'Asia/Tokyo';
        $CFG->forcetimezone = 'Europe/Madrid';
        $previous = date_default_timezone_get();
        date_default_timezone_set('Pacific/Auckland');
        try {
            $start = institutional_clock::date_start('2027-03-15');
            $this->assertSame(gmmktime(5, 0, 0, 3, 15, 2027), $start);
            $this->assertSame($start, institutional_clock::day_start($start + 3600));
            // 23:59:59 of 2027-03-15 in Bogota is 05:59:59 of 2027-03-16 in Madrid.
            $end = institutional_clock::day_end($start);
            $this->assertSame(gmmktime(4, 59, 59, 3, 16, 2027), $end);
            $this->assertSame('2027-03-16 05:59:59', userdate($end, '%Y-%m-%d %H:%M:%S', 'Europe/Madrid', false));
            $this->assertSame('2027-03-15 23:59:59', institutional_clock::format($end));
            $this->assertSame('Europe/Madrid', $USER->timezone);
        } finally {
            date_default_timezone_set($previous);
        }
    }

    /**
     * The current time comes from the Moodle clock, so a frozen clock drives every check.
     */
    public function test_now_uses_the_moodle_clock(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen(gmmktime(12, 0, 0, 2, 1, 2027));
        $this->assertSame(gmmktime(12, 0, 0, 2, 1, 2027), institutional_clock::now());
        $clock->bump(5);
        $this->assertSame(gmmktime(12, 0, 5, 2, 1, 2027), institutional_clock::now());
    }

    /**
     * Changing the institutional zone changes the calculation, and the change stays in the config log.
     *
     * Criterios: CA-EQU-06.5
     */
    public function test_configured_zone_is_used_and_logged(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/adminlib.php');
        $this->resetAfterTest();
        $this->setAdminUser();

        $setting = new \admin_setting_configselect(
            'local_syllabus/timezone',
            'timezone',
            '',
            'America/Bogota',
            \core_date::get_list_of_timezones(null, false)
        );
        $this->assertSame('', $setting->write_setting('Europe/Madrid'));

        $this->assertSame('Europe/Madrid', institutional_clock::timezone()->getName());
        // Madrid is UTC+1 in March before the change to summer time.
        $this->assertSame(gmmktime(23, 0, 0, 3, 14, 2027), institutional_clock::date_start('2027-03-15'));
        $this->assertSame('institutional time (Europe/Madrid)', institutional_clock::label());
        $conditions = ['plugin' => 'local_syllabus', 'name' => 'timezone'];
        $logs = $DB->get_records('config_log', $conditions, 'id DESC', 'id, value, oldvalue');
        $last = reset($logs);
        $this->assertSame('Europe/Madrid', $last->value);
        $this->assertSame('America/Bogota', $last->oldvalue);
    }

    /**
     * An invalid setting falls back to America/Bogota, with a developer warning.
     */
    public function test_invalid_zone_falls_back_to_bogota(): void {
        $this->resetAfterTest();
        set_config('timezone', 'Mars/Olympus', 'local_syllabus');
        $this->assertSame('America/Bogota', institutional_clock::timezone()->getName());
        $this->assertDebuggingCalled();
    }

    /**
     * Malformed dates are rejected.
     */
    public function test_invalid_date_is_rejected(): void {
        $this->expectException(\coding_exception::class);
        institutional_clock::date_start('2027-02-30');
    }
}
