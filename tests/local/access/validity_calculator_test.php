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

namespace local_syllabus\local\access;

use local_syllabus\local\time\institutional_clock;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(validity_calculator::class)]
/**
 * Tests of the validity state of assignments (HU-EQU-06).
 *
 * The assignment of Carlos Peña from 2027-02-01 to 2027-03-31 is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\access\validity_calculator
 */
final class validity_calculator_test extends \advanced_testcase {
    /**
     * Assignment from 2027-02-01 to 2027-03-31, as stored by the assignment service.
     *
     * @param int $timerevoked Revocation instant, 0 if not revoked.
     * @return \stdClass
     */
    private function assignment(int $timerevoked = 0): \stdClass {
        return (object) [
            'timestart' => institutional_clock::date_start('2027-02-01'),
            'timeend' => institutional_clock::date_start('2027-03-31'),
            'timerevoked' => $timerevoked,
        ];
    }

    /**
     * Epoch of a Bogota local time (UTC-5, no daylight saving time).
     *
     * @param string $datetime YYYY-MM-DD HH:MM:SS in America/Bogota.
     * @return int
     */
    private function bogota(string $datetime): int {
        return (new \DateTimeImmutable($datetime, new \DateTimeZone('America/Bogota')))->getTimestamp();
    }

    /**
     * One second before the first day the assignment is scheduled and gives no access.
     *
     * Criterios: CA-EQU-06.1, CA-GEN-01.4
     */
    public function test_scheduled_before_the_first_day(): void {
        $state = validity_calculator::state($this->assignment(), $this->bogota('2027-01-31 23:59:59'));
        $this->assertSame(validity_calculator::SCHEDULED, $state);
        $this->assertFalse(validity_calculator::is_active($this->assignment(), $this->bogota('2027-01-31 23:59:59')));
    }

    /**
     * The interval is inclusive: active at 00:00:00 of the first day and at 23:59:59 of the last day.
     *
     * Criterios: CA-EQU-06.2, CA-GEN-01.4
     */
    public function test_active_on_both_inclusive_boundaries(): void {
        $first = $this->bogota('2027-02-01 00:00:00');
        $last = $this->bogota('2027-03-31 23:59:59');
        $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($this->assignment(), $first));
        $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($this->assignment(), $last));
    }

    /**
     * At 00:00:00 of the next day (05:00:00 UTC) it is expired, whatever the zone of PHP or of the user.
     *
     * Criterios: CA-EQU-06.3, CA-GEN-07.2
     */
    public function test_expired_after_the_last_day(): void {
        global $CFG;
        $this->resetAfterTest();
        $CFG->forcetimezone = 'Europe/Madrid';
        $previous = date_default_timezone_get();
        date_default_timezone_set('Asia/Tokyo');
        try {
            $instant = gmmktime(5, 0, 0, 4, 1, 2027);
            $this->assertSame($this->bogota('2027-04-01 00:00:00'), $instant);
            $this->assertSame(validity_calculator::EXPIRED, validity_calculator::state($this->assignment(), $instant));
            $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($this->assignment(), $instant - 1));
        } finally {
            date_default_timezone_set($previous);
        }
    }

    /**
     * A revoked assignment gives no access from the instant of the revocation.
     *
     * Criterios: CA-EQU-06.4
     */
    public function test_revoked_from_the_instant_of_revocation(): void {
        $revoked = $this->bogota('2027-03-10 10:00:00');
        $assignment = $this->assignment($revoked);
        $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($assignment, $revoked - 1));
        $this->assertSame(validity_calculator::REVOKED, validity_calculator::state($assignment, $revoked + 1));
        $this->assertSame(validity_calculator::REVOKED, validity_calculator::state($assignment, $revoked));
    }

    /**
     * An open assignment (timeend = 0) of an academic lead stays active.
     */
    public function test_open_assignment_stays_active(): void {
        $assignment = (object) ['timestart' => institutional_clock::date_start('2026-01-01'), 'timeend' => 0, 'timerevoked' => 0];
        $instant = $this->bogota('2030-12-31 23:59:59');
        $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($assignment, $instant));
    }

    /**
     * Without an explicit instant the state uses the Moodle clock, not cron nor the session.
     *
     * Criterios: CA-EQU-06.2
     */
    public function test_uses_the_frozen_clock(): void {
        $this->resetAfterTest();
        $clock = $this->mock_clock_with_frozen($this->bogota('2027-03-31 23:59:59'));
        $this->assertSame(validity_calculator::ACTIVE, validity_calculator::state($this->assignment()));
        $clock->bump(1);
        $this->assertSame(validity_calculator::EXPIRED, validity_calculator::state($this->assignment()));
    }
}
