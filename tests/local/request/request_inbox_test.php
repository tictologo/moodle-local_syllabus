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

namespace local_syllabus\local\request;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(request_inbox::class)]
/**
 * Lists of requests across subjects: of a unit (AG-48) and the inbox of the institutional readers (AG-45, D-095 b).
 *
 * The rows are written directly: what is tested is who reads which list, not how requests are prepared. Every record
 * is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\request\request_inbox
 */
final class request_inbox_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /**
     * Creates the pilot and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Id of a pilot user.
     *
     * @param string $name Pilot name.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * A user with some capabilities at system level.
     *
     * @param string[] $capabilities Capabilities.
     * @return int
     */
    private function user_with(array $capabilities): int {
        $user = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        }
        $this->getDataGenerator()->role_assign($role, $user->id);
        return (int) $user->id;
    }

    /**
     * A request of one subject written directly.
     *
     * @param string $code Pilot subject.
     * @param string $status State.
     * @param int $timesent Instant it was sent, 0 if never.
     * @return int
     */
    private function request(string $code, string $status, int $timesent = 0): int {
        global $DB;
        $subject = $this->pilot['subjects'][$code];
        $now = \local_syllabus\local\time\institutional_clock::now();
        $id = (int) $DB->insert_record(request_service::TABLE, (object) [
            'unitid' => $subject->unitid, 'interventiontype' => request_service::TYPE_FULL, 'grouped' => 0,
            'status' => $status, 'timesent' => $timesent, 'timereceived' => 0, 'exceptionby' => 0, 'lockversion' => 0,
            'timecreated' => $now, 'timemodified' => $now, 'usermodified' => $this->user('andres'),
        ]);
        $DB->insert_record(request_service::ITEMS, (object) [
            'requestid' => $id, 'subjectid' => $subject->id, 'code' => $code . 'A', 'syllabusrevid' => 0, 'deliveryid' => 0,
            'admissibility' => 'pending', 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => $this->user('andres'),
        ]);
        return $id;
    }

    /**
     * CREA reception and the curriculum manager read every unit and open on the sent requests, oldest first; the lead
     * and the supervisor read their unit; the lead of another unit, a collaborator and a teacher read none.
     *
     * Criterios: CA-SOL-11.1, CA-SOL-03.9
     */
    public function test_who_reads_which_list(): void {
        $late = $this->request('10401', request_service::SENT, 2000);
        $early = $this->request('10402', request_service::SENT, 1000);
        $draft = $this->request('10106', request_service::DRAFT);
        $crea = $this->user_with(['local/syllabus:view', 'local/syllabus:receive']);

        foreach ([$crea, $this->user('sofia')] as $reader) {
            $this->assertTrue(request_inbox::reads_every_unit($reader));
            $this->assertNull(request_inbox::readable_units($reader));
            $this->assertSame([$early, $late], array_map(
                fn($row) => (int) $row->id,
                request_inbox::list($reader, 0, request_service::SENT)
            ));
            $this->assertCount(3, request_inbox::list($reader));
        }

        $cba = (int) $this->pilot['units']['cba']->id;
        foreach (['andres', 'marta'] as $name) {
            $this->assertFalse(request_inbox::reads_every_unit($this->user($name)));
            $this->assertSame([$cba], request_inbox::readable_units($this->user($name)));
            $ids = array_map(fn($row) => (int) $row->id, request_inbox::list($this->user($name)));
            sort($ids);
            $this->assertSame([$late, $early], $ids);
        }
        // Laura reads 101 and only 101: never the requests of 104, not even by its id.
        $this->assertSame([$draft], array_map(fn($row) => (int) $row->id, request_inbox::list($this->user('laura'))));
        $this->assertSame([], request_inbox::list($this->user('laura'), $cba));
        $teacher = (int) $this->getDataGenerator()->create_user()->id;
        foreach ([$this->user('julian'), $teacher] as $userid) {
            $this->assertSame([], request_inbox::readable_units($userid));
            $this->assertSame([], request_inbox::list($userid));
        }
        $row = request_inbox::list($this->user('andres'), $cba, request_service::SENT)[0];
        $this->assertSame('10402A', $row->items[0]->code);
    }

    /**
     * The list costs the same reads with 5 or 200 requests: one query for the requests, one for their items and one
     * evaluation of the permission per unit, never one per row, for the academic lead and for CREA reception, which reads
     * every unit (S17, measured in S19 for the production review).
     *
     * Criterios: ninguno (medición de rendimiento de listas grandes, D-098)
     */
    public function test_list_reads_do_not_grow_with_rows(): void {
        global $DB;
        $laura = $this->user('laura');
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->setUser($laura);
        for ($i = 0; $i < 5; $i++) {
            $this->bulk($i);
        }
        $start = $DB->perf_get_reads();
        $this->assertCount(5, request_inbox::list($laura));
        $few = $DB->perf_get_reads() - $start;
        for ($i = 5; $i < 200; $i++) {
            $this->bulk($i);
        }
        \local_syllabus\local\access\permission_service::forget_display();
        $start = $DB->perf_get_reads();
        $this->assertCount(200, request_inbox::list($laura));
        $this->assertLessThanOrEqual($few, $DB->perf_get_reads() - $start);

        $this->setUser($crea);
        $start = $DB->perf_get_reads();
        $this->assertCount(200, request_inbox::list($crea));
        $this->assertLessThanOrEqual($few, $DB->perf_get_reads() - $start);
    }

    /**
     * A sent request of 10106 written directly, with its own project code.
     *
     * @param int $n Number of the request, for its code and its date of submission.
     */
    private function bulk(int $n): void {
        global $DB;
        $subject = $this->pilot['subjects']['10106'];
        $now = \local_syllabus\local\time\institutional_clock::now();
        $id = (int) $DB->insert_record(request_service::TABLE, (object) [
            'unitid' => $subject->unitid, 'interventiontype' => request_service::TYPE_FULL, 'grouped' => 0,
            'status' => request_service::SENT, 'timesent' => 1800000000 + $n, 'timereceived' => 0, 'exceptionby' => 0,
            'lockversion' => 0, 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
        $DB->insert_record(request_service::ITEMS, (object) [
            'requestid' => $id, 'subjectid' => $subject->id, 'code' => '10106A-' . $n, 'syllabusrevid' => 0,
            'deliveryid' => 0, 'admissibility' => 'pending', 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
    }
}
