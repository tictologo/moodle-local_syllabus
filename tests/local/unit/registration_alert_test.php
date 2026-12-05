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

namespace local_syllabus\local\unit;

use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\task\send_registration_alerts;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(registration_alert::class)]
#[CoversClass(send_registration_alerts::class)]
/**
 * Tests of the alert of the coming end of the qualified registration (HU-PRO-15, D-044 c; S18).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\registration_alert
 * @covers     \local_syllabus\task\send_registration_alerts
 */
final class registration_alert_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var int Programme 101. */
    private int $unitid;

    /**
     * Pilot with a registration of 101 that ends on 2031-05-31 (fictitious).
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->clock_at('2027-01-10 12:00:00');
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $this->unitid = (int) $this->pilot['units']['adm']->id;
        $this->registration('2031-05-31');
    }

    /**
     * Freezes the clock at a local time of Bogotá.
     *
     * @param string $when Date and time.
     * @return int The instant.
     */
    private function clock_at(string $when): int {
        $time = (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp();
        $this->mock_clock_with_frozen($time);
        return $time;
    }

    /**
     * Records a registration of 101 as the curriculum manager.
     *
     * @param string $expiry End of the validity.
     * @param int $id Registration to correct, 0 for a new one.
     * @return int Id.
     */
    private function registration(string $expiry, int $id = 0): int {
        return unit_service::save_registration((int) $this->pilot['users']['sofia']->id, $this->unitid, [
            'resolution' => 'Resolución 0000 (ficticia)',
            'resolutiondate' => '2024-05-20',
            'startdate' => '2024-06-01',
            'expirydate' => $expiry,
            'sniesstatus' => 'active',
        ], $id);
    }

    /**
     * Runs the task at a moment and returns the messages it sent.
     *
     * @param string $when Local time of Bogotá.
     * @return \stdClass[]
     */
    private function run_at(string $when): array {
        $now = $this->clock_at($when);
        $sink = $this->redirectMessages();
        registration_alert::run($now);
        $messages = $sink->get_messages();
        $sink->close();
        return $messages;
    }

    /**
     * With an offset of 12 months, the task of 2030-05-31 notifies the curriculum manager and the academic lead of the
     * programme, once; the day before, nothing.
     *
     * Criterios: CA-PRO-15.1
     */
    public function test_notice_once_per_offset(): void {
        set_config('registrationalertmonths', '12', 'local_syllabus');
        $this->assertSame([], $this->run_at('2030-05-30 06:15:00'));

        $messages = $this->run_at('2030-05-31 06:15:00');
        $recipients = array_map(fn($m): int => (int) $m->useridto, $messages);
        sort($recipients);
        $expected = [(int) $this->pilot['users']['laura']->id, (int) $this->pilot['users']['sofia']->id];
        sort($expected);
        $this->assertSame($expected, $recipients);
        foreach ($messages as $message) {
            $this->assertSame(dispatcher::PROVIDER_REGISTRATION, $message->eventtype);
            $this->assertStringContainsString('2031-05-31', $message->subject);
        }
        // Once per offset: running the task again, that day or the next, sends nothing.
        $this->assertSame([], $this->run_at('2030-05-31 18:00:00'));
        $this->assertSame([], $this->run_at('2030-06-01 06:15:00'));
        // The task runs the same service.
        $this->clock_at('2030-06-02 06:15:00');
        $this->expectOutputRegex('/Syllabus registration alerts sent: 0/');
        (new send_registration_alerts())->execute();
    }

    /**
     * A notice that the Messaging API did not accept is not marked: a lead suspended on the day of the offset receives it
     * once reactivated, within the offset, and those who already received it do not again (Codex S16-S19, H6).
     *
     * Criterios: CA-PRO-15.1
     */
    public function test_undelivered_notice_is_tried_again(): void {
        global $DB;
        set_config('registrationalertmonths', '12', 'local_syllabus');
        $laura = (int) $this->pilot['users']['laura']->id;
        $sofia = (int) $this->pilot['users']['sofia']->id;
        $DB->set_field('user', 'suspended', 1, ['id' => $laura]);
        $messages = $this->run_at('2030-05-31 06:15:00');
        $this->assertSame([$sofia], array_map(fn($m): int => (int) $m->useridto, $messages));
        $this->assertFalse($DB->record_exists('local_syllabus_reminder', ['kind' => registration_alert::KIND, 'userid' => $laura]));

        $DB->set_field('user', 'suspended', 0, ['id' => $laura]);
        $messages = $this->run_at('2030-06-03 06:15:00');
        $this->assertSame([$laura], array_map(fn($m): int => (int) $m->useridto, $messages));
        $this->assertSame([], $this->run_at('2030-06-04 06:15:00'));
    }

    /**
     * The task reads the programmes in pages and reaches every one, beyond the size of a page (Codex S16-S19, H6).
     *
     * Criterios: CA-PRO-15.1
     */
    public function test_every_programme_is_reached(): void {
        global $DB;
        set_config('registrationalertmonths', '12', 'local_syllabus');
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $expiry = (new \DateTimeImmutable('2031-05-31', new \DateTimeZone('America/Bogota')))->getTimestamp();
        for ($i = 0; $i <= registration_alert::PAGE_SIZE; $i++) {
            $unit = $generator->create_unit(['name' => 'Programa ficticio ' . $i]);
            $DB->insert_record('local_syllabus_registration', (object) [
                'unitid' => $unit->id, 'resolution' => 'Resolución ' . $i . ' (ficticia)', 'resolutiondate' => 0,
                'startdate' => 0, 'expirydate' => $expiry, 'sniesstatus' => 'active',
            ]);
        }
        $this->run_at('2030-05-31 06:15:00');
        // Every programme, the pilot one included, has the notice of the curriculum manager.
        $sofia = (int) $this->pilot['users']['sofia']->id;
        $this->assertSame(
            registration_alert::PAGE_SIZE + 2,
            $DB->count_records('local_syllabus_reminder', ['kind' => registration_alert::KIND, 'userid' => $sofia])
        );
    }

    /**
     * The text says that the alert comes from the data recorded in the system, not from the Ministry, and gives the
     * reference date of the general rule with the warning about accreditation.
     *
     * Criterios: CA-PRO-15.2
     */
    public function test_text_of_the_notice(): void {
        set_config('registrationalertmonths', '12', 'local_syllabus');
        $messages = $this->run_at('2030-05-31 06:15:00');
        $this->assertNotEmpty($messages);
        $body = $messages[0]->fullmessage;
        $this->assertStringContainsString('recorded in the system', $body);
        $this->assertStringContainsString('not on a query to the Ministry', $body);
        $this->assertStringContainsString('no less than 12 months', $body);
        // A reference of the general rule, with its article, and the warning about the special rules of accreditation
        // (D-099 c, Codex S16-S19 H7); never a deadline for every programme.
        $this->assertStringContainsString('reference date 2030-05-31', $body);
        $this->assertStringContainsString('art. 2.5.3.2.3.2.12', $body);
        $this->assertStringContainsString('art. 2.5.3.2.9.3', $body);
        $this->assertStringNotContainsString('2.5.3.2.10.1', $body);
        $this->assertStringNotContainsString('no later than', $body);
        $this->assertStringContainsString('/local/syllabus/unit.php', $body);
    }

    /**
     * An archived programme gets no notice when the offset arrives.
     *
     * Criterios: CA-PRO-15.3
     */
    public function test_archived_programme_gets_nothing(): void {
        global $DB;
        set_config('registrationalertmonths', '12', 'local_syllabus');
        $DB->set_field('local_syllabus_unit', 'status', unit_service::ARCHIVED, ['id' => $this->unitid]);
        $this->assertSame([], $this->run_at('2030-05-31 06:15:00'));
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $this->unitid]);
        $this->assertNull(registration_alert::notice($unit));
    }

    /**
     * Only the technical administrator configures the offsets: a supervisor reaches no settings page.
     *
     * Criterios: CA-PRO-15.4
     */
    public function test_only_the_administrator_configures(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->setAdminUser();
        $this->assertNotNull(admin_get_root(true, false)->locate('local_syllabus'));
        $this->setUser($this->pilot['users']['marta']);
        $this->assertFalse(has_capability('moodle/site:config', \core\context\system::instance()));
        $this->assertNull(admin_get_root(true, false)->locate('local_syllabus'));
    }

    /**
     * By default the offsets are 18 and 13 months (D-044 c); a registration recorded late gets only the nearest one,
     * and the record of the programme shows the notice while the validity lasts.
     *
     * Criterios: CA-PRO-15.1
     */
    public function test_default_offsets_and_nearest(): void {
        global $DB;
        $this->assertSame([18, 13], registration_alert::offsets());
        // On 2029-11-30, 18 months before: the notice of 18.
        $messages = $this->run_at('2029-11-30 06:15:00');
        $this->assertCount(2, $messages);
        $this->assertStringContainsString('reference date 2030-05-31', $messages[0]->fullmessage);
        $this->assertSame(2, $DB->count_records('local_syllabus_reminder', ['kind' => 'registration', 'offsetdays' => 18]));
        // On 2030-04-30, 13 months before: the notice of 13, once.
        $this->assertCount(2, $this->run_at('2030-04-30 06:15:00'));
        $this->assertSame([], $this->run_at('2030-05-01 06:15:00'));

        // A renewal recorded with a later end replaces it, and a correction of the end forgets the notices sent.
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $this->unitid]);
        $notice = registration_alert::notice($unit);
        $this->assertSame(13, $notice->months);
        $id = (int) $notice->registration->id;
        $this->registration('2030-10-31', $id);
        $this->assertSame(0, $DB->count_records('local_syllabus_reminder', ['kind' => 'registration', 'itemid' => $id]));
        // The new end leaves the reference date of the general rule (2029-10-31) behind: the text asks to check what was
        // filed or which rule applies, without declaring the term lost (D-099 c).
        $messages = $this->run_at('2030-05-02 06:15:00');
        $this->assertCount(2, $messages);
        $body = $messages[0]->fullmessage;
        $this->assertStringContainsString('(2029-10-31; Decree 1075 of 2015, art. 2.5.3.2.3.2.12) has passed', $body);
        $this->assertStringContainsString('check whether the renewal was filed', $body);
        $this->assertSame(2, $DB->count_records('local_syllabus_reminder', ['kind' => 'registration', 'itemid' => $id,
            'offsetdays' => 13]));
        $this->assertTrue(registration_alert::texts(registration_alert::current($this->unitid))->late);
        // After the end, no notice.
        $this->clock_at('2030-11-01 00:00:00');
        $this->assertNull(registration_alert::notice($unit));
        $this->assertSame('2030-10-31', institutional_clock::format((int) $DB->get_field(
            'local_syllabus_registration',
            'expirydate',
            ['id' => $id]
        ), 'Y-m-d'));
    }
}
