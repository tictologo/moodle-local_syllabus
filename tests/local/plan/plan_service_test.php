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
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(plan_service::class)]
#[CoversClass(participation_service::class)]
/**
 * Tests of study plans, their classification and the participations of own and common subjects
 * (HU-PLA-01, 02, 07, 09, 16).
 *
 * Every unit, plan, subject and person is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\plan\plan_service
 * @covers     \local_syllabus\local\plan\participation_service
 */
final class plan_service_test extends \advanced_testcase {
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
     * Id of a pilot subject.
     *
     * @param string $code 10106, 10401 or 10402.
     * @return int
     */
    private function subject(string $code): int {
        return (int) $this->pilot['subjects'][$code]->id;
    }

    /**
     * Data of a plan of 10 semesters.
     *
     * @param string $code Code.
     * @param array $override Fields to change.
     * @return array
     */
    private function data(string $code, array $override = []): array {
        return $override + [
            'code' => $code,
            'name' => 'Plan ' . $code . ' (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ];
    }

    /**
     * Marks the working revision of a plan as approved, as S6 will do.
     *
     * @param int $planid Plan.
     */
    private function approve(int $planid): void {
        global $DB;
        $revision = plan_service::shown_revision(plan_service::get($planid));
        $DB->set_field(plan_service::REVISIONS, 'status', plan_service::APPROVED, ['id' => $revision->id]);
        $DB->set_field(plan_service::TABLE, 'currentrevid', $revision->id, ['id' => $planid]);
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
     * The academic lead registers a second plan in draft.
     *
     * Criterios: CA-PLA-01.1, CA-PLA-01.6
     */
    public function test_lead_registers_plans_in_draft(): void {
        $laura = $this->user('laura');
        plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $id = plan_service::create($laura, $this->unit('adm'), $this->data('adm-p2'));
        $this->assertCount(2, plan_service::unit_plans($this->unit('adm')));
        $plan = plan_service::get($id);
        $this->assertSame('ADM-P2', $plan->code);
        $this->assertEquals(0, $plan->currentrevid);
        $this->assertSame(plan_service::DRAFT, plan_service::shown_revision($plan)->status);
        // There is no import of existing plans (D-039).
        $this->assertFalse(method_exists(plan_service::class, 'import'));
    }

    /**
     * A repeated code in the same programme is rejected; in another programme it is admitted.
     *
     * Criterios: CA-PLA-01.2
     */
    public function test_plan_code_is_unique_in_the_programme(): void {
        $laura = $this->user('laura');
        plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $this->assert_rejected('code', fn() => plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1')));
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $other = $generator->create_unit(['code' => '105', 'unittype' => 'program']);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $other->id,
            'startdate' => '2026-01-01']);
        $this->assertGreaterThan(0, plan_service::create($lead, (int) $other->id, $this->data('ADM-P1')));
    }

    /**
     * Without name, act or structure the plan is rejected with the field.
     *
     * Criterios: CA-PLA-01.3
     */
    public function test_plan_fields_are_required(): void {
        $laura = $this->user('laura');
        foreach (['name', 'actref', 'structureid'] as $field) {
            $this->assert_rejected($field, fn() => plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P9', [
                $field => '',
            ])));
        }
        // A structure outside the authorised catalogue (HU-PLA-01 E3).
        $this->assert_rejected('structureid', fn() => plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P9', [
            'structureid' => (int) $this->cat['modality']['virtual']->id,
        ])));
    }

    /**
     * A department has no plans, and only the academic lead registers them.
     *
     * Criterios: CA-PLA-01.4, CA-PLA-01.5, CA-PLA-16.3, CA-PRO-02.2
     */
    public function test_departments_and_other_roles_cannot_register_plans(): void {
        global $DB;
        $this->assert_denied(fn() => plan_service::create($this->user('andres'), $this->unit('cba'), $this->data('CBA-P1')));
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $roles = [policy::ROLE_SYLLABUSCOLLAB, policy::ROLE_INPUTCOLLAB, policy::ROLE_SUPERVISOR];
        foreach ($roles as $role) {
            $userid = (int) $this->getDataGenerator()->create_user()->id;
            $generator->create_assignment(['userid' => $userid, 'role' => $role, 'unitid' => $this->unit('adm'),
                'subjectid' => $role === policy::ROLE_SUPERVISOR ? 0 : $this->subject('10106'), 'startdate' => '2026-01-01',
                'enddate' => '2027-12-31']);
            $this->assert_denied(fn() => plan_service::create($userid, $this->unit('adm'), $this->data('ADM-P1')));
        }
        $this->assert_denied(fn() => plan_service::create($this->user('sofia'), $this->unit('adm'), $this->data('ADM-P1')));
        $this->assertSame(0, $DB->count_records(plan_service::TABLE));
    }

    /**
     * An archived programme keeps its plans readable and takes no new plan, participation or subject.
     *
     * Criterios: CA-PRO-05.3
     */
    public function test_archived_programme_takes_no_plans_or_subjects(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $archived = \local_syllabus\local\unit\unit_service::ARCHIVED;
        $DB->set_field('local_syllabus_unit', 'status', $archived, ['id' => $this->unit('adm')]);

        $this->assert_denied(fn() => plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2')));
        $this->assert_denied(fn() => participation_service::add($laura, $planid, $this->subject('10106'), 1, true));
        $subject = [
            'name' => 'Gerencia de proyectos (ficticia)',
            'institutionalcode' => 'PSM 033',
            'coursetypeid' => (int) $this->cat['coursetype']['regular']->id,
            'credits' => 3,
            'hoursdirect' => 48,
            'hoursindep' => 96,
        ];
        $this->assert_denied(fn() => subject_service::create($laura, $this->unit('adm'), $subject));
        $this->assertTrue(permission_service::check($laura, action::PLAN_VIEW, target::plan($planid))->allowed);
        $this->assertSame(1, $DB->count_records(plan_service::TABLE));
    }

    /**
     * Cases of the table of D-020.
     *
     * @return array
     */
    public static function operations_provider(): array {
        return [
            'current, new participation' => ['current', plan_service::OP_PARTICIPATION, true],
            'transition, new participation' => ['transition', plan_service::OP_PARTICIPATION, false],
            'historic, new participation' => ['historic', plan_service::OP_PARTICIPATION, false],
            'current, adoption' => ['current', plan_service::OP_ADOPT, true],
            'transition, adoption' => ['transition', plan_service::OP_ADOPT, true],
            'historic, adoption' => ['historic', plan_service::OP_ADOPT, false],
            'transition, request' => ['transition', plan_service::OP_REQUEST, true],
            'historic, request' => ['historic', plan_service::OP_REQUEST, false],
            'transition, contribution' => ['transition', plan_service::OP_CONTRIBUTION, true],
            'transition, requisite' => ['transition', plan_service::OP_REQUISITE, false],
        ];
    }

    /**
     * Operations allowed by each classification.
     *
     * Criterios: CA-PLA-02.1, CA-PLA-02.2
     *
     * @dataProvider operations_provider
     * @param string $classification Classification.
     * @param string $operation Operation.
     * @param bool $allowed Expected.
     */
    #[DataProvider('operations_provider')]
    public function test_operations_by_classification(string $classification, string $operation, bool $allowed): void {
        $this->assertSame($allowed, plan_service::allows($classification, $operation));
    }

    /**
     * An approved plan moves forward with a reason recorded in the history; it never goes back, and a historic plan is
     * read only but still readable.
     *
     * Criterios: CA-PLA-02.1, CA-PLA-02.2, CA-PLA-02.3, CA-PLA-02.4, CA-PLA-07.5
     */
    public function test_classification_moves_forward_only(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        participation_service::add($laura, $planid, $this->subject('10106'), 1, true);
        $this->assert_rejected('classification', fn() => plan_service::classify($laura, $planid, 'transition', 'Nuevo plan'));
        $this->approve($planid);

        $this->assert_rejected('reason', fn() => plan_service::classify($laura, $planid, 'transition', ''));
        plan_service::classify($laura, $planid, 'transition', 'Entra el plan ADM-P2 (ficticio)');
        $entry = $DB->get_record('local_syllabus_history', ['entityid' => $planid, 'action' => 'plan_classify']);
        $details = json_decode($entry->details);
        $this->assertSame(['current', 'transition'], [$details->from, $details->to]);
        $this->assertSame('Entra el plan ADM-P2 (ficticio)', $details->reason);
        $this->assertEquals($laura, $entry->actorid);
        // In transition there are no new participations (CA-PLA-02.1, CA-PLA-07.5).
        $this->assert_rejected('subjectid', fn() => participation_service::add($laura, $planid, $this->subject('10401'), 1, true));

        $this->assert_rejected('classification', fn() => plan_service::classify($laura, $planid, 'current', 'Volver'));
        plan_service::classify($laura, $planid, 'historic', 'Cierre ficticio');
        // A historic plan takes no write at all and stays readable (CA-PLA-02.2, CA-PLA-02.4).
        $this->assert_denied(fn() => plan_service::classify($laura, $planid, 'current', 'Volver'));
        $this->assert_denied(fn() => participation_service::add($laura, $planid, $this->subject('10401'), 1, true));
        $this->assertTrue(permission_service::check($laura, action::PLAN_VIEW, target::plan($planid))->allowed);
        $this->assertTrue(permission_service::check($this->user('sofia'), action::PLAN_VIEW, target::plan($planid))->allowed);
    }

    /**
     * The supervisor and the curriculum manager without a lead assignment cannot classify a plan.
     *
     * Criterios: CA-PLA-02.5
     */
    public function test_only_the_lead_classifies(): void {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $this->approve($planid);
        $supervisor = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $supervisor, 'role' => policy::ROLE_SUPERVISOR, 'unitid' => $this->unit('adm'),
            'startdate' => '2026-01-01', 'enddate' => '2027-12-31',
        ]);
        foreach ([$supervisor, $this->user('sofia')] as $userid) {
            $this->assert_denied(fn() => plan_service::classify($userid, $planid, 'transition', 'Intento ficticio'));
        }
        $this->assertSame('current', plan_service::get($planid)->classification);
    }

    /**
     * A participation records plan, subject, level, character and adopted revision; the identity does not change.
     *
     * Criterios: CA-PLA-07.1, CA-PLA-07.2
     */
    public function test_participation_keeps_its_own_level_and_character(): void {
        global $DB;
        $laura = $this->user('laura');
        $p1 = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $p2 = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $subjectid = $this->subject('10106');
        $before = $DB->get_record('local_syllabus_subject', ['id' => $subjectid]);
        $current = $this->getDataGenerator()->get_plugin_generator('local_syllabus')
            ->create_syllabus_revision(['subjectid' => $subjectid, 'status' => 'current', 'letter' => 'B']);
        participation_service::add($laura, $p1, $subjectid, 3, true);
        $id = participation_service::add($laura, $p2, $subjectid, 5, false);

        $participation = $DB->get_record('local_syllabus_participation', ['id' => $id]);
        $this->assertEquals($current->id, $participation->adoptedrevid);
        $shown = plan_service::shown_revision(plan_service::get($p2));
        $entries = participation_service::entries((int) $shown->id, $this->unit('adm'));
        $this->assertCount(1, $entries);
        $this->assertEquals(5, $entries[0]->planlevel);
        $this->assertEquals(0, $entries[0]->mandatory);
        $first = participation_service::entries((int) plan_service::shown_revision(plan_service::get($p1))->id, $this->unit('adm'));
        $this->assertEquals(1, $first[0]->mandatory);
        $this->assertEquals($before, $DB->get_record('local_syllabus_subject', ['id' => $subjectid]));
        // One identity, two participations (CA-PLA-05.5).
        $this->assertCount(2, subject_service::receiving_plans($subjectid));
    }

    /**
     * The same subject twice in a plan, or a level outside the structure, is rejected.
     *
     * Criterios: CA-PLA-07.3, CA-PLA-07.4
     */
    public function test_duplicate_and_level_are_rejected(): void {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        participation_service::add($laura, $planid, $this->subject('10106'), 5, true);
        $this->assert_rejected('subjectid', fn() => participation_service::add($laura, $planid, $this->subject('10106'), 6, true));
        $this->assert_rejected('planlevel', fn() => participation_service::add($laura, $planid, $this->subject('10401'), 11, true));
    }

    /**
     * Neither the supervisor nor an inputs collaborator writes participations.
     *
     * Criterios: CA-PLA-07.6, CA-PLA-16.3
     */
    public function test_other_roles_do_not_write_participations(): void {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $id = participation_service::add($laura, $planid, $this->subject('10106'), 5, true);
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $people = [];
        foreach ([policy::ROLE_SUPERVISOR, policy::ROLE_INPUTCOLLAB, policy::ROLE_SYLLABUSCOLLAB] as $role) {
            $userid = (int) $this->getDataGenerator()->create_user()->id;
            $generator->create_assignment(['userid' => $userid, 'role' => $role, 'unitid' => $this->unit('adm'),
                'subjectid' => $role === policy::ROLE_SUPERVISOR ? 0 : $this->subject('10106'), 'startdate' => '2026-01-01',
                'enddate' => '2027-12-31']);
            $people[] = $userid;
        }
        $people[] = $this->user('sofia');
        $people[] = $this->user('andres');
        foreach ($people as $userid) {
            $this->assert_denied(fn() => participation_service::add($userid, $planid, $this->subject('10401'), 1, true));
            $this->assert_denied(fn() => participation_service::update($userid, $id, 2, false));
            $this->assert_denied(fn() => participation_service::remove($userid, $id));
        }
    }

    /**
     * A common subject is taken by reference: same identity and owner, no new subject.
     *
     * Criterios: CA-PLA-09.1, CA-PLA-09.3, CA-PLA-09.4
     */
    public function test_common_subject_is_taken_by_reference(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $before = $DB->count_records('local_syllabus_subject');
        $math = $this->subject('10401');
        participation_service::add($laura, $planid, $math, 1, true);
        $this->assertSame($before, $DB->count_records('local_syllabus_subject'));
        $shown = plan_service::shown_revision(plan_service::get($planid));
        $entries = participation_service::entries((int) $shown->id, $this->unit('adm'));
        $this->assertSame('10401', $entries[0]->code);
        $this->assertEquals($this->unit('cba'), $entries[0]->subjectunitid);
        $this->assertTrue($entries[0]->common);
        // The programme never edits the identity of the common subject (D-001, D-012).
        $this->assert_denied(fn() => subject_service::update($laura, $math, [
            'name' => 'Cambio', 'institutionalcode' => 'CBA 401',
            'coursetypeid' => (int) $this->cat['coursetype']['regular']->id,
            'credits' => 3, 'hoursdirect' => 48, 'hoursindep' => 96,
        ]));
        $this->assertFalse(permission_service::check($laura, action::SUBJECT_MANAGE, target::subject($math))->allowed);
        // The department sees the receiving plans.
        $receiving = subject_service::receiving_plans($math);
        $this->assertSame('ADM-P2', $receiving[0]->plancode);
        $this->assertTrue(permission_service::check($this->user('andres'), action::SUBJECT_VIEW, target::subject($math))->allowed);
    }

    /**
     * A subject of another programme, an archived one or a missing id cannot be taken.
     *
     * Criterios: CA-PLA-15.2, CA-PLA-09.5
     */
    public function test_only_own_or_common_active_subjects_are_taken(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $otherprogramme = $generator->create_unit(['code' => '106', 'unittype' => 'program']);
        $foreign = (int) $generator->create_subject(['unitid' => $otherprogramme->id])->id;
        $archived = (int) $generator->create_subject(['unitid' => $this->unit('cba'), 'status' => 0])->id;
        foreach ([$foreign, $archived, 987654] as $subjectid) {
            $this->assert_rejected('subjectid', fn() => participation_service::add($laura, $planid, $subjectid, 1, true));
        }
        $offer = subject_service::offerable($this->unit('adm'));
        $this->assertArrayHasKey($this->subject('10106'), $offer);
        $this->assertArrayHasKey($this->subject('10401'), $offer);
        $this->assertArrayNotHasKey($foreign, $offer);
        $this->assertArrayNotHasKey($archived, $offer);
        $this->assertSame(0, $DB->count_records('local_syllabus_participation'));
    }

    /**
     * A subject in a current plan is removed from it before archiving; a removed draft participation disappears.
     *
     * Criterios: CA-PLA-15.2
     */
    public function test_archive_needs_the_current_plans_released(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $subjectid = $this->subject('10106');
        $id = participation_service::add($laura, $planid, $subjectid, 5, true);
        $this->assert_rejected('reason', fn() => subject_service::archive($laura, $subjectid, 'Reforma ficticia'));
        participation_service::remove($laura, $id);
        $this->assertFalse($DB->record_exists('local_syllabus_participation', ['id' => $id]));
        subject_service::archive($laura, $subjectid, 'Reforma ficticia');
        $this->assertEquals(0, subject_service::get($subjectid)->status);
    }

    /**
     * Changing an approved plan opens a working revision; the approved one keeps its structure (QN-PLA-2).
     *
     * Criterios: CA-PLA-07.1
     */
    public function test_approved_structure_changes_in_a_new_revision(): void {
        global $DB;
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P1'));
        $id = participation_service::add($laura, $planid, $this->subject('10106'), 3, true);
        $this->approve($planid);
        $approved = (int) plan_service::get($planid)->currentrevid;

        participation_service::update($laura, $id, 4, false);
        $working = plan_service::shown_revision(plan_service::get($planid));
        $this->assertNotEquals($approved, (int) $working->id);
        $this->assertSame(2, (int) $working->revnum);
        $level = fn(int $revid) => $DB->get_field(
            'local_syllabus_plan_entry',
            'planlevel',
            ['planrevid' => $revid, 'participationid' => $id]
        );
        $this->assertEquals(3, $level((int) $approved));
        $this->assertEquals(4, $level((int) $working->id));
        // Removing it from the working revision keeps the participation of the approved one.
        participation_service::remove($laura, $id);
        $this->assertTrue($DB->record_exists('local_syllabus_participation', ['id' => $id]));
        // The header of an approved plan does not change outside a revision.
        $this->assert_rejected('code', fn() => plan_service::update($laura, $planid, $this->data('ADM-P1', ['name' => 'Otro'])));
    }

    /**
     * During a substitution the principal reads the plan but does not edit it; the substitute does.
     *
     * Criterios: CA-PLA-16.3, CA-EQU-09.2
     */
    public function test_principal_only_reads_the_plan_during_a_substitution(): void {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), $this->data('ADM-P2'));
        $substitute = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $substitute, 'role' => policy::ROLE_SUBSTITUTE, 'unitid' => $this->unit('adm'),
            'startdate' => '2027-01-10', 'enddate' => '2027-01-31',
        ]);
        $this->assert_denied(fn() => participation_service::add($laura, $planid, $this->subject('10106'), 1, true));
        $this->assertTrue(permission_service::check($laura, action::PLAN_VIEW, target::plan($planid))->allowed);
        $this->assertGreaterThan(0, participation_service::add($substitute, $planid, $this->subject('10106'), 1, true));
    }

    /**
     * A missing plan or participation is denied and recorded like any other id.
     *
     * Criterios: CA-PLA-16.6, CA-GEN-02.4
     */
    public function test_missing_ids_are_denied_and_recorded(): void {
        global $DB;
        $laura = $this->user('laura');
        $this->assert_denied(fn() => participation_service::add($laura, 987654, $this->subject('10106'), 1, true));
        $this->assert_denied(fn() => participation_service::remove($laura, 987654));
        $this->assert_denied(fn() => plan_service::create($laura, 987654, $this->data('ADM-P1')));
        $denials = $DB->get_records(
            'local_syllabus_history',
            ['actorid' => $laura, 'action' => permission_service::HISTORY_DENIED]
        );
        $this->assertCount(3, $denials);
        foreach ($denials as $denial) {
            $this->assertSame('notfound', json_decode($denial->details)->reason);
        }
    }
}
