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

namespace local_syllabus\local\plan;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\plan_revision_target;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(requisite_service::class)]
/**
 * Prerequisites and corequisites between subjects of the same plan, by exception (HU-PLA-08, D-019, QN-PLA-3).
 *
 * Every unit, plan, subject and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\plan\requisite_service
 */
final class requisite_service_test extends \advanced_testcase {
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
    }

    /**
     * Id of a pilot user.
     *
     * @param string $name Short name.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * A plan of the programme 101 with 10106, 10401 and 10402 in its working revision.
     *
     * @param string $code Code of the plan.
     * @return array{0: int, 1: array<string, int>} Plan and participations by subject code.
     */
    private function plan(string $code): array {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, (int) $this->pilot['units']['adm']->id, [
            'code' => $code,
            'name' => 'Plan ' . $code . ' (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        $participations = [];
        foreach (['10106' => 3, '10401' => 1, '10402' => 2] as $subject => $level) {
            $participations[$subject] = participation_service::add(
                $laura,
                $planid,
                (int) $this->pilot['subjects'][$subject]->id,
                $level,
                true
            );
        }
        return [$planid, $participations];
    }

    /**
     * Approves the working revision of a plan with a fictitious act.
     *
     * @param int $planid Plan.
     * @return int Decision.
     */
    private function approve(int $planid): int {
        global $DB;
        $laura = $this->user('laura');
        $revid = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        decision_service::submit($laura, plan_revision_target::TYPE, $revid);
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($laura)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n% acta ficticia\n");
        $revision = $DB->get_record(plan_service::REVISIONS, ['id' => $revid]);
        return decision_service::approve($laura, plan_revision_target::TYPE, $revid, [
            'contenthash' => $revision->contenthash,
            'lockversion' => (int) $revision->lockversion,
        ], ['actdraftitemid' => $draftid, 'selfapproval' => true]);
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
     * A prerequisite stays in the revision of its plan only; another plan with the same subjects has none. It is
     * listed with both codes and recorded in the history.
     *
     * Criterios: CA-PLA-08.1
     */
    public function test_requisite_belongs_to_its_plan(): void {
        global $DB;
        [$p2, $in2] = $this->plan('ADM-P2');
        [$p1] = $this->plan('ADM-P1');
        $id = requisite_service::add($this->user('laura'), $in2['10402'], $in2['10401'], requisite_service::PRE);

        $revision = plan_service::shown_revision(plan_service::get($p2));
        $rows = array_values(requisite_service::for_revision((int) $revision->id));
        $this->assertCount(1, $rows);
        $this->assertEquals($id, $rows[0]->id);
        $this->assertSame(['10402', '10401', 'pre'], [$rows[0]->code, $rows[0]->requiredcode, $rows[0]->kind]);
        $other = plan_service::shown_revision(plan_service::get($p1));
        $this->assertSame([], requisite_service::for_revision((int) $other->id));
        $this->assertTrue($DB->record_exists('local_syllabus_history', [
            'entitytype' => participation_service::ENTITY,
            'entityid' => $in2['10402'],
            'action' => 'requisite_add',
        ]));
    }

    /**
     * A plan without requisites is approved without error nor warning; one with requisites carries them to the
     * approved revision and a new working revision starts with them (QN-PLA-2).
     *
     * Criterios: CA-PLA-08.2
     */
    public function test_requisites_are_optional_and_follow_the_approved_revision(): void {
        global $DB;
        [$planid, $in] = $this->plan('ADM-P2');
        $this->assertGreaterThan(0, $this->approve($planid));
        $approved = (int) plan_service::get($planid)->currentrevid;
        $this->assertSame([], requisite_service::for_revision($approved));

        // The lead records a corequisite: it goes to a new working revision; the approved one keeps none.
        requisite_service::add($this->user('laura'), $in['10106'], $in['10402'], requisite_service::CO);
        $working = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        $this->assertNotEquals($approved, $working);
        $this->assertCount(1, requisite_service::for_revision($working));
        $this->assertSame([], requisite_service::for_revision($approved));
        $content = (new plan_revision_target())->content((new plan_revision_target())->load($working));
        $this->assertSame([['subject' => '10106', 'required' => '10402', 'kind' => 'co']], $content['requisites']);

        // Approved, the next working revision starts with the same requisite.
        $this->approve($planid);
        $this->assertSame($working, (int) plan_service::get($planid)->currentrevid);
        $laura = $this->user('laura');
        participation_service::update($laura, $in['10401'], 2, true);
        $next = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        $this->assertNotEquals($working, $next);
        $copied = array_values(requisite_service::for_revision($next));
        $this->assertCount(1, $copied);
        $this->assertSame('co', $copied[0]->kind);

        // Removing it from the working revision keeps it in the approved one.
        requisite_service::remove($laura, (int) $copied[0]->id);
        $this->assertSame([], requisite_service::for_revision($next));
        $this->assertCount(1, requisite_service::for_revision($working));
        $this->assertEquals(1, $DB->count_records(requisite_service::TABLE, ['planrevid' => $working]));
    }

    /**
     * Only subjects of the same revision of the plan are accepted: one of another plan or a missing one is rejected.
     *
     * Criterios: CA-PLA-08.3
     */
    public function test_only_subjects_of_the_plan(): void {
        [, $in2] = $this->plan('ADM-P2');
        [, $in1] = $this->plan('ADM-P1');
        $laura = $this->user('laura');
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in2['10402'], $in1['10401'], 'pre'));
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in2['10402'], 999999, 'pre'));
        $this->assert_rejected('kind', fn() => requisite_service::add($laura, $in2['10402'], $in2['10401'], 'post'));
    }

    /**
     * A subject never requires itself, the reverse prerequisite and any longer cycle are rejected, and a pair of
     * subjects is related once.
     *
     * Criterios: CA-PLA-08.4
     */
    public function test_cycles_and_self_requisites_are_rejected(): void {
        [, $in] = $this->plan('ADM-P2');
        $laura = $this->user('laura');
        requisite_service::add($laura, $in['10402'], $in['10401'], requisite_service::PRE);
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in['10401'], $in['10402'], 'pre'));
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in['10401'], $in['10401'], 'pre'));
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in['10401'], $in['10402'], 'co'));
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in['10402'], $in['10401'], 'co'));
        // 10106 requires 10402, which requires 10401: 10401 cannot require 10106.
        requisite_service::add($laura, $in['10106'], $in['10402'], requisite_service::PRE);
        try {
            requisite_service::add($laura, $in['10401'], $in['10106'], requisite_service::PRE);
            $this->fail('A cycle of three prerequisites was accepted');
        } catch (validation_exception $e) {
            $this->assertSame(get_string('error:requisitecycle', 'local_syllabus'), $e->errors['requiredid']);
        }
        // A corequisite does not close a cycle of prerequisites.
        $this->assertGreaterThan(0, requisite_service::add($laura, $in['10401'], $in['10106'], requisite_service::CO));
    }

    /**
     * A plan in transition or historic takes no requisites; a pending revision is fixed.
     *
     * Criterios: CA-PLA-08.5
     */
    public function test_state_of_the_plan(): void {
        global $DB;
        [$planid, $in] = $this->plan('ADM-P1');
        $laura = $this->user('laura');
        $id = requisite_service::add($laura, $in['10402'], $in['10401'], requisite_service::PRE);
        $this->approve($planid);

        $DB->set_field(plan_service::TABLE, 'classification', plan_service::TRANSITION, ['id' => $planid]);
        $this->assert_rejected('requiredid', fn() => requisite_service::add($laura, $in['10106'], $in['10401'], 'pre'));
        $this->assert_rejected('requiredid', fn() => requisite_service::remove($laura, $id));

        $DB->set_field(plan_service::TABLE, 'classification', plan_service::HISTORIC, ['id' => $planid]);
        $calls = [
            fn() => requisite_service::add($laura, $in['10106'], $in['10401'], 'pre'),
            fn() => requisite_service::remove($laura, $id),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('A historic plan took a change of requisites');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertEquals(1, $DB->count_records(requisite_service::TABLE));
    }

    /**
     * The academic lead of another unit is denied by scope, without trace of the plan; the supervisor only reads.
     *
     * Criterios: CA-PLA-08.6
     */
    public function test_scope_of_the_lead(): void {
        global $DB;
        [, $in] = $this->plan('ADM-P2');
        foreach (['andres', 'marta'] as $name) {
            try {
                requisite_service::add($this->user($name), $in['10402'], $in['10401'], requisite_service::PRE);
                $this->fail($name . ' recorded a requisite in a plan of 101');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertEquals(0, $DB->count_records(requisite_service::TABLE));
    }

    /**
     * A participation that requires or is required by another is removed only after its requisites (E4).
     *
     * Criterios: CA-PLA-08.4
     */
    public function test_participation_with_requisites_is_not_removed(): void {
        [, $in] = $this->plan('ADM-P2');
        $laura = $this->user('laura');
        $id = requisite_service::add($laura, $in['10402'], $in['10401'], requisite_service::PRE);
        $this->assert_rejected('subjectid', fn() => participation_service::remove($laura, $in['10401']));
        $this->assert_rejected('subjectid', fn() => participation_service::remove($laura, $in['10402']));
        requisite_service::remove($laura, $id);
        participation_service::remove($laura, $in['10401']);
        $this->assertFalse(requisite_service::involves(
            (int) plan_service::shown_revision(plan_service::get((int) $this->plan_of($in['10402'])))->id,
            $in['10401']
        ));
    }

    /**
     * Plan of a participation.
     *
     * @param int $participationid Participation.
     * @return int
     */
    private function plan_of(int $participationid): int {
        global $DB;
        return (int) $DB->get_field(participation_service::TABLE, 'planid', ['id' => $participationid]);
    }
}
