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

namespace local_syllabus\admin;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(setting_numberlist::class)]
/**
 * Tests of the setting of reminder days and alert months (HU-GEN-07).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\admin\setting_numberlist
 */
final class setting_numberlist_test extends \advanced_testcase {
    /**
     * Loads the admin library.
     */
    public static function setUpBeforeClass(): void {
        global $CFG;
        parent::setUpBeforeClass();
        require_once($CFG->libdir . '/adminlib.php');
    }

    /**
     * Builds the setting of the reminder days.
     *
     * @return setting_numberlist
     */
    private function setting(): setting_numberlist {
        return new setting_numberlist('local_syllabus/reminderdays', 'Reminders', '', '7,1');
    }

    /**
     * Positive whole numbers without repetitions are saved.
     *
     * Criterios: CA-GEN-07.1
     */
    public function test_valid_lists_are_saved(): void {
        $this->resetAfterTest();
        $this->assertSame([7, 1], setting_numberlist::parse('7,1'));
        $this->assertSame([18, 13], setting_numberlist::parse('18, 13'));
        $this->assertSame('', $this->setting()->write_setting('14,7,1'));
        $this->assertSame('14,7,1', get_config('local_syllabus', 'reminderdays'));
    }

    /**
     * Negative numbers, zero, repetitions, text and empty lists are not saved.
     *
     * Criterios: CA-GEN-07.5
     */
    public function test_invalid_lists_are_rejected(): void {
        $this->resetAfterTest();
        set_config('reminderdays', '7,1', 'local_syllabus');
        $error = get_string('error:numberlist', 'local_syllabus');
        foreach (['7,-1', '0', '7,7', 'a', '', '7,,1', '1.5'] as $value) {
            $this->assertNull(setting_numberlist::parse($value), $value);
            $this->assertSame($error, $this->setting()->write_setting($value), $value);
        }
        $this->assertSame('7,1', get_config('local_syllabus', 'reminderdays'));
    }

    /**
     * A curriculum manager or an academic lead without moodle/site:config cannot reach the settings.
     *
     * Criterios: CA-GEN-07.4
     */
    public function test_settings_need_site_configuration(): void {
        global $DB;
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $manager = $generator->create_user();
        $generator->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $manager->id);
        $lead = $generator->create_user();

        foreach ([$manager, $lead] as $user) {
            $this->setUser($user);
            $this->assertFalse(has_capability('moodle/site:config', \core\context\system::instance()));
            $this->assertNull(admin_get_root(true, true)->locate('local_syllabus'));
        }

        $this->setAdminUser();
        $this->assertNotNull(admin_get_root(true, true)->locate('local_syllabus'));
    }
}
