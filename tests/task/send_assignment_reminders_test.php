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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\time\institutional_clock;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(send_assignment_reminders::class)]
/**
 * Tests of the reminders of the assignments (HU-EQU-11, D-036).
 *
 * The pilot is fictitious (D-005): Carlos Peña collaborates in 10401 from 2027-02-01 to 2027-03-31.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\task\send_assignment_reminders
 */
final class send_assignment_reminders_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var \core\clock|\incrementing_clock|\frozen_clock Frozen clock. */
    private $clock;

    /**
     * Creates the pilot with only the assignment of Carlos ending soon.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->clock = $this->mock_clock_with_frozen($this->bogota('2027-03-24 06:00:00'));
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Epoch of a Bogota local time.
     *
     * @param string $datetime YYYY-MM-DD HH:MM:SS in America/Bogota.
     * @return int
     */
    private function bogota(string $datetime): int {
        return (new \DateTimeImmutable($datetime, new \DateTimeZone('America/Bogota')))->getTimestamp();
    }

    /**
     * Runs the task and returns the messages sent to Carlos about the end of his assignment.
     *
     * @return \stdClass[]
     */
    private function run_for_carlos(): array {
        $sink = $this->redirectMessages();
        ob_start();
        (new send_assignment_reminders())->execute();
        ob_end_clean();
        $carlos = (int) $this->pilot['users']['carlos']->id;
        $messages = array_filter($sink->get_messages(), fn($m) => (int) $m->useridto === $carlos);
        $sink->close();
        return array_values($messages);
    }

    /**
     * Reminders 7 and 1 days before the end, once a day even if the task runs twice.
     *
     * Criterios: CA-EQU-11.1
     */
    public function test_default_reminders_without_duplicates(): void {
        set_config('reminderdays', '7,1', 'local_syllabus');
        $messages = $this->run_for_carlos();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('2027-03-31', $messages[0]->fullmessage);
        $this->assertSame('assignment', $messages[0]->eventtype);
        $this->assertCount(0, $this->run_for_carlos());

        $this->clock->set_to($this->bogota('2027-03-25 06:00:00'));
        $this->assertCount(0, $this->run_for_carlos());
        $this->clock->set_to($this->bogota('2027-03-30 06:00:00'));
        $this->assertCount(1, $this->run_for_carlos());
        $this->assertCount(0, $this->run_for_carlos());
    }

    /**
     * The days come from the setting of the technical administrator.
     *
     * Criterios: CA-EQU-11.2
     */
    public function test_configured_days(): void {
        set_config('reminderdays', '10,3', 'local_syllabus');
        $this->assertSame([10, 3], send_assignment_reminders::offsets());
        $this->assertCount(0, $this->run_for_carlos());
        $this->clock->set_to($this->bogota('2027-03-21 06:00:00'));
        $this->assertCount(1, $this->run_for_carlos());
        $this->clock->set_to($this->bogota('2027-03-28 06:00:00'));
        $this->assertCount(1, $this->run_for_carlos());
    }

    /**
     * A reminder does not replace the revocation: the access ends on the date whatever was read.
     *
     * Criterios: CA-EQU-11.3
     */
    public function test_reminder_does_not_extend_access(): void {
        set_config('reminderdays', '7,1', 'local_syllabus');
        $this->assertCount(1, $this->run_for_carlos());
        $this->clock->set_to($this->bogota('2027-04-01 00:00:00'));
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $carlos = (int) $this->pilot['users']['carlos']->id;
        $this->assertFalse(permission_service::check($carlos, action::SYLLABUS_EDIT, $target)->allowed);
    }

    /**
     * After an extension the reminders are calculated again with the new date (E1).
     *
     * Partial coverage of HU-EQU-11 (exception E1).
     */
    public function test_extension_recalculates_reminders(): void {
        set_config('reminderdays', '7,1', 'local_syllabus');
        $this->assertCount(1, $this->run_for_carlos());
        $sink = $this->redirectMessages();
        assignment_service::extend(
            (int) $this->pilot['users']['andres']->id,
            (int) $this->pilot['assignments']['carlos']->id,
            institutional_clock::date_start('2027-04-23')
        );
        $sink->close();
        $this->clock->set_to($this->bogota('2027-04-16 06:00:00'));
        $messages = $this->run_for_carlos();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('2027-04-23', $messages[0]->fullmessage);
    }

    /**
     * Start reminders reach the person before the first day; revoked or suspended people get nothing.
     *
     * Partial coverage of HU-EQU-11 (start coming soon, active recipients only).
     */
    public function test_start_reminders_and_inactive_recipients(): void {
        global $DB;
        set_config('reminderdays', '7', 'local_syllabus');
        $this->clock->set_to($this->bogota('2027-01-25 06:00:00'));
        $sink = $this->redirectMessages();
        ob_start();
        (new send_assignment_reminders())->execute();
        ob_end_clean();
        $recipients = array_map(fn($m) => (int) $m->useridto, $sink->get_messages());
        $sink->close();
        $this->assertEqualsCanonicalizing(
            [(int) $this->pilot['users']['carlos']->id, (int) $this->pilot['users']['julian']->id],
            $recipients
        );

        $DB->delete_records('local_syllabus_reminder');
        $DB->set_field('user', 'suspended', 1, ['id' => $this->pilot['users']['julian']->id]);
        $DB->set_field('local_syllabus_assignment', 'timerevoked', institutional_clock::now() - 1, [
            'id' => $this->pilot['assignments']['carlos']->id,
        ]);
        $sink = $this->redirectMessages();
        ob_start();
        (new send_assignment_reminders())->execute();
        ob_end_clean();
        $this->assertCount(0, $sink->get_messages());
        $sink->close();
    }
}
