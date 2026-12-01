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

namespace local_syllabus\local\assignment;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(assignment_service::class)]
/**
 * One academic supervisor for several units in one operation (HU-PRO-13, D-036, S17).
 *
 * Every record is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\assignment\assignment_service
 */
final class bulk_supervisor_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /** @var \stdClass Person who will supervise. */
    private \stdClass $person;

    /**
     * Creates the pilot and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $start = (new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $this->mock_clock_with_frozen($start);
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $this->person = $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Vargas']);
        $this->redirectMessages();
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
     * Data of a bulk assignment from today, open.
     *
     * @param int[] $unitids Units.
     * @param int $userid Person.
     * @return array
     */
    private function data(array $unitids, int $userid = 0): array {
        return [
            'userids' => [$userid ?: (int) $this->person->id],
            'unitids' => $unitids,
            'timestart' => institutional_clock::now(),
            'timeend' => 0,
        ];
    }

    /**
     * One independent assignment per unit, each in the history.
     *
     * Criterios: CA-PRO-13.1
     */
    public function test_one_assignment_per_unit(): void {
        global $DB;
        $adm = (int) $this->pilot['units']['adm']->id;
        $cba = (int) $this->pilot['units']['cba']->id;
        $result = assignment_service::assign_supervisor_units($this->user('sofia'), $this->data([$adm, $cba]));

        $this->assertSame([$adm, $cba], array_keys($result['created']));
        $this->assertSame([], $result['skipped']);
        foreach ($result['created'] as $unitid => $id) {
            $row = $DB->get_record('local_syllabus_assignment', ['id' => $id], '*', MUST_EXIST);
            $this->assertSame($unitid, (int) $row->unitid);
            $this->assertSame(policy::ROLE_SUPERVISOR, $row->role);
            $this->assertSame((int) $this->person->id, (int) $row->userid);
            $this->assertTrue($DB->record_exists('local_syllabus_history', [
                'entitytype' => 'assignment', 'entityid' => $id, 'action' => 'assignment_create',
            ]));
        }
    }

    /**
     * «Every existing unit» covers the units of the moment, never one created later.
     *
     * Criterios: CA-PRO-13.2
     */
    public function test_every_existing_unit_does_not_reach_a_later_unit(): void {
        $existing = array_map('intval', array_keys(
            $GLOBALS['DB']->get_records('local_syllabus_unit', ['status' => unit_service::ACTIVE], '', 'id')
        ));
        assignment_service::assign_supervisor_units($this->user('sofia'), $this->data($existing));
        $later = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_unit(['code' => '105']);

        $decision = permission_service::check((int) $this->person->id, action::UNIT_VIEW, target::unit((int) $later->id));
        $this->assertFalse($decision->allowed);
        $decision = permission_service::check(
            (int) $this->person->id,
            action::UNIT_VIEW,
            target::unit((int) $this->pilot['units']['adm']->id)
        );
        $this->assertTrue($decision->allowed);
    }

    /**
     * An academic lead or a technical administrator without the grant is denied and nothing is created.
     *
     * Criterios: CA-PRO-13.3
     */
    public function test_without_the_grant_nothing_is_created(): void {
        global $DB;
        $tech = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/syllabus:managecatalogs', CAP_ALLOW, $role, \core\context\system::instance()->id);
        $this->getDataGenerator()->role_assign($role, $tech->id);
        $before = $DB->count_records('local_syllabus_assignment');
        $units = [(int) $this->pilot['units']['adm']->id, (int) $this->pilot['units']['cba']->id];
        foreach ([$this->user('laura'), (int) $tech->id] as $actorid) {
            try {
                assignment_service::assign_supervisor_units($actorid, $this->data($units));
                $this->fail('A user without the grant assigned supervisors');
            } catch (access_denied_exception $e) {
                $this->assertSame($before, $DB->count_records('local_syllabus_assignment'));
            }
        }
        $this->assertTrue($DB->record_exists('local_syllabus_history', [
            'action' => permission_service::HISTORY_DENIED, 'actorid' => $this->user('laura'),
        ]));
        // Only units that do not exist: the grant is still checked first, and nothing is told about them.
        $this->expectException(access_denied_exception::class);
        assignment_service::assign_supervisor_units($this->user('laura'), $this->data([999998, 999999]));
    }

    /**
     * An archived unit is left out with its reason and the rest is assigned.
     *
     * Criterios: CA-PRO-13.4
     */
    public function test_archived_unit_is_left_out(): void {
        $adm = (int) $this->pilot['units']['adm']->id;
        $cba = (int) $this->pilot['units']['cba']->id;
        $GLOBALS['DB']->set_field('local_syllabus_unit', 'status', unit_service::ARCHIVED, ['id' => $cba]);

        $result = assignment_service::assign_supervisor_units($this->user('sofia'), $this->data([$adm, $cba]));

        $this->assertSame([$adm], array_keys($result['created']));
        $this->assertSame([$cba => 'archived'], $result['skipped']);
    }

    /**
     * An inactive person creates nothing; a unit already supervised by the person is left out and reported.
     *
     * Criterios: CA-PRO-13.1
     */
    public function test_suspended_person_and_duplicate_unit(): void {
        global $DB;
        $adm = (int) $this->pilot['units']['adm']->id;
        $cba = (int) $this->pilot['units']['cba']->id;
        $suspended = $this->getDataGenerator()->create_user(['suspended' => 1]);
        $before = $DB->count_records('local_syllabus_assignment');
        try {
            assignment_service::assign_supervisor_units($this->user('sofia'), $this->data([$adm, $cba], (int) $suspended->id));
            $this->fail('A suspended person was assigned');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('userids', $e->errors);
            $this->assertSame($before, $DB->count_records('local_syllabus_assignment'));
        }

        // Marta already supervises 104 since 2026: only 101 is created.
        $data = $this->data([$adm, $cba], $this->user('marta'));
        $result = assignment_service::assign_supervisor_units($this->user('sofia'), $data);
        $this->assertSame([$adm], array_keys($result['created']));
        $this->assertSame([$cba => 'duplicate'], $result['skipped']);
    }

    /**
     * The list of units is required and bounded before any query.
     *
     * Criterios: CA-PRO-13.1
     */
    public function test_units_required_and_bounded(): void {
        try {
            assignment_service::assign_supervisor_units($this->user('sofia'), $this->data([]));
            $this->fail('An empty list was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('unitids', $e->errors);
        }
        try {
            assignment_service::assign_supervisor_units(
                $this->user('sofia'),
                $this->data(range(1, assignment_service::MAX_BULK_UNITS + 1))
            );
            $this->fail('An oversized list was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('unitids', $e->errors);
        }
    }
}
