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

namespace local_syllabus\local\subject;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\policy;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(subject_service::class)]
#[CoversClass(dedication::class)]
/**
 * Tests of the identity of subjects: code, SUI code, 48 hours per credit and archive (HU-PLA-05, 06, 15, 16).
 *
 * Every unit, subject and person is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\subject\subject_service
 * @covers     \local_syllabus\local\subject\dedication
 */
final class subject_service_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /**
     * Creates the pilot with its catalogues and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->preventResetByRollback();
        $this->redirectMessages();
    }

    /**
     * Id of a pilot user.
     *
     * @param string $name laura, andres, marta, carlos, julian or sofia.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * Id of a pilot unit.
     *
     * @param string $name adm (101) or cba (104).
     * @return int
     */
    private function unit(string $name): int {
        return (int) $this->pilot['units'][$name]->id;
    }

    /**
     * Data of Gestión de proyectos (fictitious): 3 credits, 48 + 96 hours, regular.
     *
     * @param array $override Fields to change.
     * @return array
     */
    private function data(array $override = []): array {
        return $override + [
            'name' => 'Gestión de proyectos (ficticia)',
            'institutionalcode' => 'PSM 033',
            'coursetypeid' => (int) $this->cat['coursetype']['regular']->id,
            'credits' => 3,
            'hoursdirect' => 48,
            'hoursindep' => 96,
        ];
    }

    /**
     * A new programme 102 with an academic lead, to start its sequence from 01.
     *
     * @return array{0: int, 1: int} Unit id and lead id.
     */
    private function new_programme(): array {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $unit = $generator->create_unit(['code' => '102', 'unittype' => 'program', 'lastsubjectseq' => 5]);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment([
            'userid' => $lead,
            'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $unit->id,
            'startdate' => '2026-01-01',
        ]);
        return [(int) $unit->id, $lead];
    }

    /**
     * Asserts that a call is rejected by validation with a message for a field.
     *
     * @param string $field Field.
     * @param callable $call Call.
     */
    private function assert_rejected(string $field, callable $call): void {
        try {
            $call();
            $this->fail('Expected a validation_exception on ' . $field);
        } catch (validation_exception $e) {
            $this->assertArrayHasKey($field, $e->errors, implode(' | ', $e->errors));
        }
    }

    /**
     * Asserts that a call is denied.
     *
     * @param callable $call Call.
     */
    private function assert_denied(callable $call): void {
        try {
            $call();
            $this->fail('Expected an access_denied_exception');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
    }

    /**
     * The next code of the unit is given and the subject has no level nor character of its own.
     *
     * Criterios: CA-PLA-05.1, CA-PLA-05.9
     */
    public function test_subject_gets_the_next_code_of_its_unit(): void {
        global $DB;
        [$unitid, $lead] = $this->new_programme();
        $id = subject_service::create($lead, $unitid, $this->data());
        $subject = subject_service::get($id);
        $this->assertSame('10206', $subject->code);
        $this->assertSame('PSM 033', $subject->institutionalcode);
        $this->assertObjectNotHasProperty('planlevel', $subject);
        $this->assertObjectNotHasProperty('mandatory', $subject);
        $this->assertEquals(6, $DB->get_field('local_syllabus_unit', 'lastsubjectseq', ['id' => $unitid]));
        $this->assertSame('10207', subject_service::get(subject_service::create($lead, $unitid, $this->data()))->code);
    }

    /**
     * Without course type, with an unknown one, or without SUI code, the subject is rejected.
     *
     * Criterios: CA-PLA-05.2, CA-PLA-05.9
     */
    public function test_course_type_and_sui_code_are_required(): void {
        [$unitid, $lead] = $this->new_programme();
        $this->assert_rejected('coursetypeid', fn() => subject_service::create($lead, $unitid, $this->data(['coursetypeid' => 0])));
        $modality = (int) $this->cat['modality']['virtual']->id;
        $this->assert_rejected('coursetypeid', fn() => subject_service::create($lead, $unitid, $this->data([
            'coursetypeid' => $modality,
        ])));
        $this->assert_rejected('institutionalcode', fn() => subject_service::create($lead, $unitid, $this->data([
            'institutionalcode' => '  ',
        ])));
    }

    /**
     * Two creations of the same unit get different consecutive codes.
     *
     * Criterios: CA-PLA-05.3
     */
    public function test_concurrent_creations_get_distinct_codes(): void {
        global $CFG;
        [$unitid, $lead] = $this->new_programme();
        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        $first = 0;
        \local_syllabus\tests\waiting_lock_factory::$whilewaiting = function () use (&$first, $lead, $unitid): void {
            $first = subject_service::create($lead, $unitid, $this->data(['name' => 'Primera (ficticia)']));
        };
        try {
            $second = subject_service::create($lead, $unitid, $this->data(['name' => 'Segunda (ficticia)']));
        } finally {
            $CFG->lock_factory = $previous;
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = null;
        }
        $this->assertSame('10206', subject_service::get($first)->code);
        $this->assertSame('10207', subject_service::get($second)->code);
    }

    /**
     * A unit that used its 99 codes cannot create another subject, and no six-digit code is generated.
     *
     * Criterios: CA-PLA-05.4
     */
    public function test_exhausted_unit_blocks_creation(): void {
        global $DB;
        $DB->set_field('local_syllabus_unit', 'lastsubjectseq', 99, ['id' => $this->unit('cba')]);
        $before = $DB->count_records('local_syllabus_subject');
        $this->assert_rejected('name', fn() => subject_service::create($this->user('andres'), $this->unit('cba'), $this->data()));
        $this->assertSame($before, $DB->count_records('local_syllabus_subject'));
        $this->assertFalse($DB->record_exists('local_syllabus_subject', ['code' => '104100']));
    }

    /**
     * Credits and hours of a subject with an approved syllabus do not change: there are no variants.
     *
     * Criterios: CA-PLA-05.6, CA-PLA-06.5
     */
    public function test_dedication_is_locked_by_an_approved_syllabus(): void {
        [$unitid, $lead] = $this->new_programme();
        $id = subject_service::create($lead, $unitid, $this->data());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_syllabus_revision(['subjectid' => $id, 'status' => 'current']);
        $changed = $this->data(['credits' => 4, 'hoursindep' => 144]);
        $this->assert_rejected('credits', fn() => subject_service::update($lead, $id, $changed));
        // The name and the SUI code still change (CA-PLA-05.10).
        subject_service::update($lead, $id, $this->data(['name' => 'Gestión de proyectos II (ficticia)']));
        $this->assertSame('Gestión de proyectos II (ficticia)', subject_service::get($id)->name);
        $this->assertEquals(3, subject_service::get($id)->credits);
    }

    /**
     * Identity of a subject is managed only by the lead of its owner unit, never by a collaborator.
     *
     * Criterios: CA-PLA-05.7, CA-PLA-05.8, CA-PLA-15.5, CA-PLA-16.3
     */
    public function test_only_the_owner_unit_manages_its_subjects(): void {
        $laura = $this->user('laura');
        $carlos = $this->user('carlos');
        $math = (int) $this->pilot['subjects']['10401']->id;
        $this->assert_denied(fn() => subject_service::create($laura, $this->unit('cba'), $this->data()));
        $this->assert_denied(fn() => subject_service::create($carlos, $this->unit('cba'), $this->data()));
        $this->assert_denied(fn() => subject_service::update($carlos, $math, $this->data()));
        $this->assert_denied(fn() => subject_service::archive($laura, $math, 'Intento ficticio'));
        foreach (['marta', 'julian', 'sofia'] as $name) {
            $this->assert_denied(fn() => subject_service::create($this->user($name), $this->unit('cba'), $this->data()));
            $this->assert_denied(fn() => subject_service::archive($this->user($name), $math, 'Intento ficticio'));
        }
    }

    /**
     * A change of SUI code keeps the code, creates no revision and is recorded with its author; empty is rejected.
     *
     * Criterios: CA-PLA-05.10, CA-PLA-05.11
     */
    public function test_sui_code_change_is_recorded_and_normalised(): void {
        global $DB;
        [$unitid, $lead] = $this->new_programme();
        $id = subject_service::create($lead, $unitid, $this->data());
        subject_service::update($lead, $id, $this->data(['institutionalcode' => 'psm033']));
        $this->assertSame('PSM 033', subject_service::get($id)->institutionalcode);
        subject_service::update($lead, $id, $this->data(['institutionalcode' => 'adm  081']));
        $subject = subject_service::get($id);
        $this->assertSame('ADM 081', $subject->institutionalcode);
        $this->assertSame('10206', $subject->code);
        $this->assertFalse($DB->record_exists('local_syllabus_syllabus', ['subjectid' => $id]));
        $entry = $DB->get_record(
            'local_syllabus_history',
            ['entityid' => $id, 'entitytype' => 'subject', 'action' => 'subject_update']
        );
        $this->assertEquals($lead, $entry->actorid);
        $this->assertSame('ADM 081', json_decode($entry->details)->changes->institutionalcode->new);
        $blank = $this->data(['institutionalcode' => '']);
        $this->assert_rejected('institutionalcode', fn() => subject_service::update($lead, $id, $blank));
    }

    /**
     * A SUI code with another format, or repeated in the unit, saves with a visible warning.
     *
     * Criterios: CA-PLA-05.11
     */
    public function test_sui_format_and_repetition_only_warn(): void {
        [$unitid, $lead] = $this->new_programme();
        $first = subject_service::create($lead, $unitid, $this->data());
        $this->assertSame([], subject_service::warnings(subject_service::get($first)));
        $odd = subject_service::create($lead, $unitid, $this->data(['institutionalcode' => 'PS 33']));
        $this->assertCount(1, subject_service::warnings(subject_service::get($odd)));
        $repeated = subject_service::create($lead, $unitid, $this->data());
        $warnings = subject_service::warnings(subject_service::get($repeated));
        $this->assertSame([get_string('subject:suirepeated', 'local_syllabus')], $warnings);
    }

    /**
     * Cases of the 48 hours per credit rule.
     *
     * @return array
     */
    public static function dedication_provider(): array {
        return [
            '3 credits, 48 + 96' => [3, 48, 96, true],
            '3 credits, 72 + 72 (no ratio imposed)' => [3, 72, 72, true],
            '3 credits, 48 + 80' => [3, 48, 80, false],
            '3 credits, 140 hours' => [3, 48, 92, false],
            '2 credits, 32 + 64' => [2, 32, 64, true],
            'no credits (continuing programme)' => [null, 0, 0, true],
        ];
    }

    /**
     * Credits × 48 against the sum of hours, without a 2:1 ratio and without exceptions.
     *
     * Criterios: CA-PLA-06.1, CA-PLA-06.2, CA-PLA-06.3
     *
     * @dataProvider dedication_provider
     * @param int|null $credits Credits.
     * @param int $direct Direct accompaniment.
     * @param int $indep Independent work.
     * @param bool $expected Whether it is consistent.
     */
    #[DataProvider('dedication_provider')]
    public function test_dedication_rule(?int $credits, int $direct, int $indep, bool $expected): void {
        $this->assertSame($expected, dedication::is_consistent($credits, $direct, $indep));
    }

    /**
     * Closing test of S5: a subject of 3 credits with 140 hours is saved with the inconsistency visible and cannot be
     * confirmed; with 144 hours it passes (D-021).
     *
     * Criterios: CA-PLA-06.1, CA-PLA-06.3, CA-PLA-06.4
     */
    public function test_closing_140_hours_are_rejected_and_144_accepted(): void {
        [$unitid, $lead] = $this->new_programme();
        // An unknown parameter that tries to skip the rule changes nothing (CA-PLA-06.4).
        $id = subject_service::create($lead, $unitid, $this->data(['hoursindep' => 92, 'skipdedication' => 1, 'noaplica' => 1]));
        $subject = subject_service::get($id);
        $this->assertEquals(140, $subject->hoursdirect + $subject->hoursindep);
        $this->assertSame([dedication::message(3, 48, 92)], subject_service::warnings($subject));
        $this->assert_rejected('credits', fn() => subject_service::require_consistent($subject));

        subject_service::update($lead, $id, $this->data(['hoursindep' => 96]));
        $subject = subject_service::get($id);
        $this->assertSame([], subject_service::warnings($subject));
        subject_service::require_consistent($subject);
        $this->assertTrue(dedication::subject_is_consistent($subject));
    }

    /**
     * The breakdown of a virtual subject must add up to the direct accompaniment and does not change the rule.
     *
     * Criterios: CA-PLA-06.6, CA-PLA-06.8, CA-PLA-06.10
     */
    public function test_virtual_breakdown_counts_as_direct_accompaniment(): void {
        $this->assertTrue(dedication::breakdown_is_complete(48, 20, 28));
        $this->assertFalse(dedication::breakdown_is_complete(48, 20, 20));
        $this->assertFalse(dedication::breakdown_is_complete(48, 48, null));
        $this->assertTrue(dedication::is_consistent(3, 20 + 28, 96));
    }

    /**
     * A distribution that departs from the reference ratio of the programme warns without blocking.
     *
     * Criterios: CA-PLA-06.8
     */
    public function test_reference_ratio_only_warns(): void {
        global $DB;
        [$unitid, $lead] = $this->new_programme();
        $DB->update_record('local_syllabus_unit', (object) ['id' => $unitid, 'ratiodirect' => 1, 'ratioindep' => 2]);
        $kept = subject_service::create($lead, $unitid, $this->data());
        $this->assertSame([], subject_service::warnings(subject_service::get($kept)));
        $other = subject_service::create($lead, $unitid, $this->data([
            'hoursdirect' => 72,
            'hoursindep' => 72,
            'institutionalcode' => 'PSM 034',
        ]));
        $this->assertCount(1, subject_service::warnings(subject_service::get($other)));
    }

    /**
     * A continuing programme without credits registers the total hours.
     *
     * Criterios: CA-PLA-01.7
     */
    public function test_continuing_programme_without_credits(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $unit = $generator->create_unit(['code' => '301', 'unittype' => 'continuing', 'usescredits' => 0]);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $unit->id,
            'startdate' => '2026-01-01']);
        $this->assert_rejected('totalhours', fn() => subject_service::create($lead, (int) $unit->id, $this->data()));
        $id = subject_service::create($lead, (int) $unit->id, $this->data(['credits' => null, 'totalhours' => 40]));
        $subject = subject_service::get($id);
        $this->assertNull($subject->credits);
        $this->assertEquals(40, $subject->totalhours);
        $this->assertSame([], subject_service::warnings($subject));
    }

    /**
     * With an approved syllabus a subject is only archived; archived, it is not offered and keeps its code.
     *
     * Criterios: CA-PLA-15.1, CA-PLA-15.2, CA-PLA-15.4
     */
    public function test_subject_with_history_is_archived_not_deleted(): void {
        global $DB;
        [$unitid, $lead] = $this->new_programme();
        $id = subject_service::create($lead, $unitid, $this->data());
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')
            ->create_syllabus_revision(['subjectid' => $id, 'status' => 'current']);
        $this->assert_rejected('subjectid', fn() => subject_service::delete($lead, $id));
        $this->assert_rejected('reason', fn() => subject_service::archive($lead, $id, ' '));
        subject_service::archive($lead, $id, 'Reforma curricular ficticia');
        $this->assertEquals(subject_service::ARCHIVED, subject_service::get($id)->status);
        $this->assertArrayNotHasKey($id, subject_service::offerable($unitid));
        $this->assertTrue($DB->record_exists('local_syllabus_syllabus', ['subjectid' => $id]));
        // The sequence goes on: 10206 is not reused.
        $this->assertSame('10207', subject_service::get(subject_service::create($lead, $unitid, $this->data()))->code);
        // An archived subject is read only.
        $this->assert_denied(fn() => subject_service::update($lead, $id, $this->data()));
    }

    /**
     * A subject without anything associated is deleted, the event is kept and its code is not reused.
     *
     * Criterios: CA-PLA-15.3, CA-PLA-15.4
     */
    public function test_subject_without_history_is_deleted(): void {
        global $DB;
        [$unitid, $lead] = $this->new_programme();
        $id = subject_service::create($lead, $unitid, $this->data());
        subject_service::delete($lead, $id);
        $this->assertFalse($DB->record_exists('local_syllabus_subject', ['id' => $id]));
        $this->assertTrue($DB->record_exists('local_syllabus_history', ['entityid' => $id, 'action' => 'subject_delete']));
        $this->assertSame('10207', subject_service::get(subject_service::create($lead, $unitid, $this->data()))->code);
    }

    /**
     * The academic lead may act until 23:59:59 of the final day and not from 00:00:00 of the next day; a suspended
     * user never acts.
     *
     * Criterios: CA-PLA-16.1, CA-PLA-16.2
     */
    public function test_expiry_and_suspension_deny_writes(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $unit = $generator->create_unit(['code' => '103', 'unittype' => 'program']);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $unit->id,
            'startdate' => '2026-01-01', 'enddate' => '2027-01-10']);
        $this->mock_clock_with_frozen(institutional_clock::date_start('2027-01-10') + DAYSECS - 1);
        $id = subject_service::create($lead, (int) $unit->id, $this->data());
        $this->mock_clock_with_frozen(institutional_clock::date_start('2027-01-11'));
        $this->assert_denied(fn() => subject_service::update($lead, $id, $this->data(['name' => 'Tarde (ficticia)'])));

        $andres = $this->user('andres');
        $DB->set_field('user', 'suspended', 1, ['id' => $andres]);
        $this->assert_denied(fn() => subject_service::create($andres, $this->unit('cba'), $this->data()));
    }
}
