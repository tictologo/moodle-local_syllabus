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
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\access\validity_calculator;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(assignment_service::class)]
/**
 * Tests of the academic team: assignments, substitutions, vacancy, extensions and revocations
 * (HU-EQU-01, 02, 03, 04, 07, 09, 10, 12).
 *
 * Every person, unit, subject and date comes from the fictitious pilot case (D-005). The clock is frozen on
 * 2027-01-10 12:00:00 America/Bogota unless a test moves it.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\assignment\assignment_service
 */
final class assignment_service_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /** @var \core\clock|\incrementing_clock|\frozen_clock Frozen clock. */
    private $clock;

    /**
     * Creates the pilot and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->clock = $this->mock_clock_with_frozen($this->bogota('2027-01-10 12:00:00'));
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        // Notifications are tested apart; here they only must not get in the way.
        $this->preventResetByRollback();
        $this->redirectMessages();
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
     * 00:00:00 of a date in the institutional time zone.
     *
     * @param string $date YYYY-MM-DD.
     * @return int
     */
    private function day(string $date): int {
        return institutional_clock::date_start($date);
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
     * Creates a fictitious user.
     *
     * @param string $firstname First name.
     * @param string $lastname Last name.
     * @param array $extra Other fields.
     * @return int
     */
    private function person(string $firstname, string $lastname, array $extra = []): int {
        return (int) $this->getDataGenerator()->create_user(['firstname' => $firstname, 'lastname' => $lastname] + $extra)->id;
    }

    /**
     * Asserts that a call is rejected by validation with a message for a field.
     *
     * @param string $field Field expected among the errors.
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
     * Asserts that a call is denied by the permission service.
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
     * Number of assignments of a unit and a role.
     *
     * @param int $unitid Unit.
     * @param string $role Role.
     * @return int
     */
    private function count_of(int $unitid, string $role): int {
        global $DB;
        return $DB->count_records('local_syllabus_assignment', ['unitid' => $unitid, 'role' => $role]);
    }

    /**
     * The curriculum manager assigns the only academic lead of a unit with every field recorded.
     *
     * Criterios: CA-EQU-01.1
     */
    public function test_manager_assigns_the_academic_lead(): void {
        global $DB;
        $unit = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_unit(['code' => '102']);
        $lead = $this->person('Laura', 'Gómez');
        [$id] = assignment_service::assign_institutional($this->user('sofia'), (int) $unit->id, policy::ROLE_RESPONSIBLE, [
            'userids' => [$lead],
            'timestart' => $this->day('2027-01-15'),
            'timeend' => 0,
        ]);

        $record = $DB->get_record('local_syllabus_assignment', ['id' => $id]);
        $this->assertSame($lead, (int) $record->userid);
        $this->assertSame(policy::ROLE_RESPONSIBLE, $record->role);
        $this->assertSame((int) $unit->id, (int) $record->unitid);
        $this->assertSame($this->day('2027-01-15'), (int) $record->timestart);
        $this->assertSame(0, (int) $record->timeend);
        $this->assertSame($this->user('sofia'), (int) $record->createdby);
        $this->assertSame(institutional_clock::now(), (int) $record->timecreated);
        $this->assertSame(validity_calculator::SCHEDULED, validity_calculator::state($record));
        $this->assertSame(1, $this->count((int) $unit->id, policy::ROLE_RESPONSIBLE));

        $entries = recorder::get_for_entity(assignment_service::ENTITY, $id);
        $this->assertCount(1, $entries);
        $entry = reset($entries);
        $this->assertSame('assignment_create', $entry->action);
        $this->assertSame('manager', $entry->capacity);
    }

    /**
     * Never two principals at the same instant: an overlapping one is rejected unless the current one is closed
     * in the same operation.
     *
     * Criterios: CA-EQU-01.2
     */
    public function test_two_principals_never_overlap(): void {
        global $DB;
        $adm = $this->unit('adm');
        $new = $this->person('Mónica', 'Arango');
        $data = ['userids' => [$new], 'timestart' => $this->day('2027-02-01'), 'timeend' => 0];

        $this->assert_rejected('userids', fn() => assignment_service::assign_institutional(
            $this->user('sofia'),
            $adm,
            policy::ROLE_RESPONSIBLE,
            $data
        ));
        $this->assertSame(1, $this->count_of($adm, policy::ROLE_RESPONSIBLE));

        [$id] = assignment_service::assign_institutional($this->user('sofia'), $adm, policy::ROLE_RESPONSIBLE, $data + [
            'replace' => true,
        ]);
        $laura = $DB->get_record('local_syllabus_assignment', ['id' => $this->pilot['assignments']['laura']->id]);
        $this->assertSame($this->day('2027-01-31'), (int) $laura->timeend);

        // At every boundary there is exactly one active principal.
        $new = $DB->get_record('local_syllabus_assignment', ['id' => $id]);
        foreach (['2027-01-31 23:59:59' => 'laura', '2027-02-01 00:00:00' => 'new'] as $instant => $who) {
            $now = $this->bogota($instant);
            $this->assertSame($who === 'laura', validity_calculator::is_active($laura, $now), $instant);
            $this->assertSame($who === 'new', validity_calculator::is_active($new, $now), $instant);
        }
        $entries = recorder::get_for_entity(assignment_service::ENTITY, (int) $laura->id);
        $this->assertSame('assignment_replace', reset($entries)->action);
    }

    /**
     * Neither an academic lead without the capability nor anyone else assigns institutional roles; nobody assigns
     * themselves.
     *
     * Criterios: CA-EQU-01.4, CA-EQU-02.3, CA-EQU-09.6
     */
    public function test_only_the_manager_assigns_institutional_roles(): void {
        $laura = $this->user('laura');
        foreach ([policy::ROLE_RESPONSIBLE, policy::ROLE_SUPERVISOR, policy::ROLE_SUBSTITUTE] as $role) {
            foreach (['adm', 'cba'] as $unit) {
                $this->assert_denied(fn() => assignment_service::assign_institutional($laura, $this->unit($unit), $role, [
                    'userids' => [$laura],
                    'timestart' => $this->day('2027-02-01'),
                    'timeend' => $this->day('2027-02-15'),
                ]));
            }
        }
        $this->assertSame(0, $this->count_of($this->unit('adm'), policy::ROLE_SUBSTITUTE));
        $this->assertSame(0, $this->count_of($this->unit('adm'), policy::ROLE_SUPERVISOR));
        $denials = array_filter(
            recorder::get_for_unit($this->unit('adm')),
            fn($entry) => $entry->action === permission_service::HISTORY_DENIED
        );
        $this->assertNotEmpty($denials);

        // The curriculum manager does not assign themselves either (RN-EQU-28).
        $this->assert_rejected('userids', fn() => assignment_service::assign_institutional(
            $this->user('sofia'),
            $this->unit('adm'),
            policy::ROLE_SUPERVISOR,
            ['userids' => [$this->user('sofia')], 'timestart' => $this->day('2027-02-01')]
        ));
    }

    /**
     * Suspended or deleted users are not assigned; a Moodle role in the category grants nothing.
     *
     * Criterios: CA-EQU-01.5, CA-EQU-01.3
     */
    public function test_inactive_users_are_rejected_and_moodle_roles_grant_nothing(): void {
        global $DB;
        $suspended = $this->person('Pedro', 'Suárez', ['suspended' => 1]);
        $deleted = $this->person('Diana', 'Lopera');
        delete_user($DB->get_record('user', ['id' => $deleted]));
        foreach ([$suspended, $deleted] as $userid) {
            $this->assert_rejected('userids', fn() => assignment_service::assign_institutional(
                $this->user('sofia'),
                $this->unit('adm'),
                policy::ROLE_SUPERVISOR,
                ['userids' => [$userid], 'timestart' => $this->day('2027-02-01')]
            ));
        }
        $this->assertArrayNotHasKey($suspended, assignment_service::candidates($this->user('sofia'), 'Pedro'));

        // An editing teacher of a course appears as a candidate, but cannot approve without an assignment.
        $teacher = $this->person('Ernesto', 'Profesor');
        $course = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($teacher, $course->id, 'editingteacher');
        $this->assertArrayHasKey($teacher, assignment_service::candidates($this->user('sofia'), 'Ernesto'));
        $pending = $this->pilot['revisions']['10106'];
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'pending', ['id' => $pending->id]);
        $target = target::syllabus_revision((int) $pending->id);
        $this->assertFalse(permission_service::check($teacher, action::SYLLABUS_DECIDE, $target)->allowed);
    }

    /**
     * Several supervisors per unit, one person in several units, open end; a duplicate is rejected.
     *
     * Criterios: CA-EQU-02.1, CA-EQU-02.2
     */
    public function test_supervisors(): void {
        global $DB;
        $marta = $this->user('marta');
        $other = $this->person('Óscar', 'Henao');
        $manager = $this->user('sofia');
        $start = $this->day('2027-01-10');
        assignment_service::assign_institutional($manager, $this->unit('adm'), policy::ROLE_SUPERVISOR, [
            'userids' => [$marta, $other],
            'timestart' => $start,
        ]);
        // Marta was already supervisor of 104 in the pilot: three independent assignments in total.
        $this->assertSame(2, $this->count_of($this->unit('adm'), policy::ROLE_SUPERVISOR));
        $this->assertSame(1, $this->count_of($this->unit('cba'), policy::ROLE_SUPERVISOR));
        $this->assertSame(3, $DB->count_records('local_syllabus_assignment', ['role' => policy::ROLE_SUPERVISOR]));

        $record = $DB->get_record('local_syllabus_assignment', ['unitid' => $this->unit('adm'), 'userid' => $marta]);
        $this->assertSame(0, (int) $record->timeend);
        $this->assertTrue(validity_calculator::is_active($record, $this->bogota('2040-12-31 23:59:59')));

        $this->assert_rejected('userids', fn() => assignment_service::assign_institutional(
            $manager,
            $this->unit('adm'),
            policy::ROLE_SUPERVISOR,
            ['userids' => [$marta], 'timestart' => $this->day('2027-03-01')]
        ));
    }

    /**
     * The supervisor reads the unit but every write service denies them.
     *
     * Criterios: CA-EQU-03.2
     */
    public function test_supervisor_cannot_assign(): void {
        $marta = $this->user('marta');
        $cba = $this->unit('cba');
        $this->assertTrue(permission_service::check($marta, action::UNIT_VIEW, target::unit($cba))->allowed);
        $this->assertFalse(permission_service::check($marta, action::TEAM_VIEW, target::unit($cba))->allowed);
        $this->assert_denied(fn() => assignment_service::assign_team($marta, $cba, [
            'userids' => [$this->person('Rosa', 'Mejía')],
            'subjectids' => [$this->subject('10402')],
            'components' => ['syllabus'],
            'timestart' => $this->day('2027-02-01'),
            'timeend' => $this->day('2027-02-28'),
        ]));
        $this->assert_denied(fn() => assignment_service::revoke(
            $marta,
            (int) $this->pilot['assignments']['carlos']->id,
            'Prueba'
        ));
    }

    /**
     * The academic lead assigns collaborators of syllabi and inputs: one assignment per component, cumulative.
     *
     * Criterios: CA-EQU-04.1, CA-EQU-04.3
     */
    public function test_lead_assigns_collaborators(): void {
        global $DB;
        $rosa = $this->person('Rosa', 'Mejía');
        $ids = assignment_service::assign_team($this->user('andres'), $this->unit('cba'), [
            'userids' => [$rosa],
            'subjectids' => [$this->subject('10402')],
            'components' => ['syllabus', 'inputs'],
            'timestart' => $this->day('2027-02-01'),
            'timeend' => $this->day('2027-03-31'),
        ]);
        $this->assertCount(2, $ids);
        $roles = $DB->get_fieldset_select('local_syllabus_assignment', 'role', 'userid = ?', [$rosa]);
        $this->assertEqualsCanonicalizing([policy::ROLE_SYLLABUSCOLLAB, policy::ROLE_INPUTCOLLAB], $roles);

        // On 2027-02-10 Rosa edits the syllabus of 10402 and nothing of 10401.
        $this->clock->set_to($this->bogota('2027-02-10 09:00:00'));
        $own = target::syllabus_revision((int) $this->pilot['revisions']['10402']->id);
        $other = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $this->assertTrue(permission_service::check($rosa, action::SYLLABUS_EDIT, $own)->allowed);
        $this->assertFalse(permission_service::check($rosa, action::SYLLABUS_EDIT, $other)->allowed);
        $this->assertFalse(permission_service::check($rosa, action::SYLLABUS_VIEW, $other)->allowed);
        $this->assertFalse(permission_service::check($rosa, action::SYLLABUS_DECIDE, $own)->allowed);
    }

    /**
     * A batch with one invalid row creates nothing and names the row.
     *
     * Criterios: CA-EQU-04.6
     */
    public function test_batch_is_all_or_nothing(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $subjects = [$this->subject('10401'), $this->subject('10402')];
        for ($i = 0; $i < 3; $i++) {
            $subjects[] = (int) $generator->create_subject(['unitid' => $this->unit('cba')])->id;
        }
        $subjects[4] = $this->subject('10106');
        $before = $DB->count_records('local_syllabus_assignment');
        try {
            assignment_service::assign_team($this->user('andres'), $this->unit('cba'), [
                'userids' => [$this->person('Rosa', 'Mejía'), $this->person('Iván', 'Gil')],
                'subjectids' => $subjects,
                'components' => ['inputs'],
                'timestart' => $this->day('2027-02-01'),
                'timeend' => $this->day('2027-03-31'),
            ]);
            $this->fail('The batch should be rejected');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('#' . $subjects[4], $e->errors['subjectids']);
            $this->assertStringNotContainsString('10106', $e->errors['subjectids']);
        }
        $this->assertSame($before, $DB->count_records('local_syllabus_assignment'));
    }

    /**
     * The lead of a programme cannot assign collaborators of a common subject of a department; collaborators assign
     * nobody; collaborators always have a final date.
     *
     * Criterios: CA-EQU-04.7, CA-EQU-04.8, CA-EQU-04.9
     */
    public function test_team_assignment_rules(): void {
        $data = [
            'userids' => [$this->person('Rosa', 'Mejía')],
            'subjectids' => [$this->subject('10401')],
            'components' => ['syllabus'],
            'timestart' => $this->day('2027-02-01'),
            'timeend' => $this->day('2027-03-31'),
        ];
        // Laura leads 101; 10401 belongs to 104 even if a plan of 101 includes it (D-012).
        $laura = $this->user('laura');
        $this->assert_rejected('subjectids', fn() => assignment_service::assign_team($laura, $this->unit('adm'), $data));
        $this->assert_denied(fn() => assignment_service::assign_team($this->user('laura'), $this->unit('cba'), $data));

        // Carlos, a collaborator, cannot assign himself nor others, even when active.
        $this->clock->set_to($this->bogota('2027-02-10 09:00:00'));
        foreach ([$this->user('carlos'), $data['userids'][0]] as $userid) {
            $this->assert_denied(fn() => assignment_service::assign_team(
                $this->user('carlos'),
                $this->unit('cba'),
                ['userids' => [$userid]] + $data
            ));
        }

        $this->assert_rejected('timeend', fn() => assignment_service::assign_team(
            $this->user('andres'),
            $this->unit('cba'),
            ['timeend' => 0] + $data
        ));
    }

    /**
     * Extending keeps the previous date in the history and gives access on the new days; nobody but the grantor
     * changes an assignment; a revoked one is not extended.
     *
     * Criterios: CA-EQU-07.1, CA-EQU-07.6, CA-EQU-07.7
     */
    public function test_extend_and_revoke(): void {
        $carlos = (int) $this->pilot['assignments']['carlos']->id;
        $andres = $this->user('andres');
        $this->clock->set_to($this->bogota('2027-03-20 10:00:00'));

        foreach (['marta', 'carlos', 'julian', 'sofia'] as $name) {
            $this->assert_denied(fn() => assignment_service::extend($this->user($name), $carlos, $this->day('2027-04-30')));
            $this->assert_denied(fn() => assignment_service::revoke($this->user($name), $carlos, 'Sin motivo'));
        }

        assignment_service::extend($andres, $carlos, $this->day('2027-04-30'));
        $entries = recorder::get_for_entity(assignment_service::ENTITY, $carlos);
        $entry = reset($entries);
        $this->assertSame('assignment_extend', $entry->action);
        $this->assertSame($andres, (int) $entry->actorid);
        $details = (array) $entry->details;
        $this->assertSame($this->day('2027-03-31'), $details['oldend']);
        $this->assertSame($this->day('2027-04-30'), $details['newend']);

        $this->clock->set_to($this->bogota('2027-04-15 10:00:00'));
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $this->assertTrue(permission_service::check($this->user('carlos'), action::SYLLABUS_EDIT, $target)->allowed);

        // Shortening needs a reason (E2); a date in the past is rejected.
        $this->assert_rejected('reason', fn() => assignment_service::extend($andres, $carlos, $this->day('2027-04-20')));
        $this->assert_rejected('timeend', fn() => assignment_service::extend($andres, $carlos, $this->day('2027-04-01'), 'Cierre'));

        $this->assert_rejected('reason', fn() => assignment_service::revoke($andres, $carlos, ' '));
        assignment_service::revoke($andres, $carlos, 'Cambio de equipo (ficticio)');
        $this->assertFalse(permission_service::check($this->user('carlos'), action::SYLLABUS_EDIT, $target)->allowed);
        $this->assert_rejected('timeend', fn() => assignment_service::extend($andres, $carlos, $this->day('2027-05-31')));
        $this->assert_rejected('reason', fn() => assignment_service::revoke($andres, $carlos, 'Otra vez'));
    }

    /**
     * An expired collaborator edits again only after an extension.
     *
     * Criterios: CA-EQU-07.5
     */
    public function test_expired_collaborator_needs_an_extension(): void {
        $this->clock->set_to($this->bogota('2027-04-05 08:00:00'));
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $carlos = $this->user('carlos');
        $this->assertSame(
            decision::REASON_EXPIRED,
            permission_service::check($carlos, action::SYLLABUS_EDIT, $target)->reason
        );
        $assignment = (int) $this->pilot['assignments']['carlos']->id;
        assignment_service::extend($this->user('andres'), $assignment, $this->day('2027-04-30'));
        $this->assertTrue(permission_service::check($carlos, action::SYLLABUS_EDIT, $target)->allowed);
    }

    /**
     * A substitution displaces the principal only inside its days, returns the authority by itself and needs a final
     * date; two substitutions do not overlap.
     *
     * Criterios: CA-EQU-09.1, CA-EQU-09.2, CA-EQU-09.3, CA-EQU-09.5
     */
    public function test_substitution(): void {
        global $DB;
        $manager = $this->user('sofia');
        $adm = $this->unit('adm');
        $andres = $this->user('andres');
        $laura = $this->user('laura');
        $substitute = fn(array $data): array => assignment_service::assign_institutional(
            $manager,
            $adm,
            policy::ROLE_SUBSTITUTE,
            $data
        );

        $this->assert_rejected('timeend', fn() => $substitute([
            'userids' => [$andres],
            'timestart' => $this->day('2027-02-01'),
        ]));
        $this->assert_rejected('userids', fn() => $substitute([
            'userids' => [$laura],
            'timestart' => $this->day('2027-02-01'),
            'timeend' => $this->day('2027-02-15'),
        ]));
        [$id] = assignment_service::assign_institutional($manager, $adm, policy::ROLE_SUBSTITUTE, [
            'userids' => [$andres],
            'timestart' => $this->day('2027-02-01'),
            'timeend' => $this->day('2027-02-15'),
        ]);
        $record = $DB->get_record('local_syllabus_assignment', ['id' => $id]);
        $this->assertSame((int) $this->pilot['assignments']['laura']->id, (int) $record->principalid);
        $this->assert_rejected('userids', fn() => $substitute([
            'userids' => [$this->person('Elena', 'Castro')],
            'timestart' => $this->day('2027-02-10'),
            'timeend' => $this->day('2027-02-20'),
        ]));

        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'pending', ['id' => $this->pilot['revisions']['10106']->id]);
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10106']->id);
        $expect = [
            '2027-01-31 23:59:59' => [true, false],
            '2027-02-01 00:00:00' => [false, true],
            '2027-02-15 23:59:59' => [false, true],
            '2027-02-16 00:00:00' => [true, false],
        ];
        foreach ($expect as $instant => [$lauradecides, $andresdecides]) {
            $this->clock->set_to($this->bogota($instant));
            $decide = fn(int $userid): bool => permission_service::check($userid, action::SYLLABUS_DECIDE, $target)->allowed;
            $this->assertSame($lauradecides, $decide($laura), $instant);
            $this->assertSame($andresdecides, $decide($andres), $instant);
            $this->assertTrue(permission_service::check($laura, action::SYLLABUS_VIEW, $target)->allowed, $instant);
        }
    }

    /**
     * During the substitution the principal does not manage the team either; the substitute does (Q-50). The manager
     * ends the substitution early with a reason and the authority returns at once.
     *
     * Criterios: CA-EQU-09.2
     */
    public function test_substitute_manages_the_team_and_ends_early(): void {
        $manager = $this->user('sofia');
        $cba = $this->unit('cba');
        $elena = $this->person('Elena', 'Castro');
        [$id] = assignment_service::assign_institutional($manager, $cba, policy::ROLE_SUBSTITUTE, [
            'userids' => [$elena],
            'timestart' => $this->day('2027-01-10'),
            'timeend' => $this->day('2027-01-31'),
        ]);
        $team = target::unit($cba);
        $this->assertFalse(permission_service::check($this->user('andres'), action::ASSIGNMENT_MANAGE_TEAM, $team)->allowed);
        $this->assertTrue(permission_service::check($elena, action::ASSIGNMENT_MANAGE_TEAM, $team)->allowed);

        $this->clock->set_to($this->bogota('2027-01-12 10:00:00'));
        assignment_service::revoke($manager, $id, 'Regreso anticipado (ficticio)');
        $this->clock->set_to($this->bogota('2027-01-12 10:00:01'));
        $this->assertTrue(permission_service::check($this->user('andres'), action::ASSIGNMENT_MANAGE_TEAM, $team)->allowed);
        $this->assertFalse(permission_service::check($elena, action::ASSIGNMENT_MANAGE_TEAM, $team)->allowed);
    }

    /**
     * When the lead ends without replacement the unit is vacant: the team sees the alert, collaborators keep their
     * own dates, the deanery without an assignment does not approve, and registering a lead ends the vacancy.
     *
     * Criterios: CA-EQU-10.1, CA-EQU-10.3, CA-EQU-10.5
     */
    public function test_vacancy(): void {
        global $DB;
        $cba = $this->unit('cba');
        $manager = $this->user('sofia');
        $andres = (int) $this->pilot['assignments']['andres']->id;
        assignment_service::extend($manager, $andres, $this->day('2027-05-31'), 'Fin del periodo (ficticio)');
        $this->assertFalse(assignment_service::is_vacant($cba));

        $this->clock->set_to($this->bogota('2027-06-01 00:00:00'));
        $this->assertTrue(assignment_service::is_vacant($cba));
        $this->assertArrayHasKey($cba, assignment_service::vacant_units_of($this->user('julian')));
        $this->assertArrayHasKey($cba, assignment_service::vacant_units_of($this->user('marta')));
        $this->assertArrayNotHasKey($cba, assignment_service::vacant_units_of($this->user('laura')));

        // Julián (inputs, until 2027-06-30) keeps editing; on 2027-07-01 he does not.
        $delivery = target::delivery((int) $this->pilot['deliveries']['10401']->id);
        $this->assertTrue(permission_service::check($this->user('julian'), action::DELIVERY_EDIT, $delivery)->allowed);
        $this->clock->set_to($this->bogota('2027-07-01 00:00:00'));
        $this->assertFalse(permission_service::check($this->user('julian'), action::DELIVERY_EDIT, $delivery)->allowed);

        // A deanery assignment alone does not approve; as academic lead it does.
        $dean = $this->person('Beatriz', 'Decana');
        assignment_service::assign_institutional($manager, $cba, policy::ROLE_DEANERY, [
            'userids' => [$dean],
            'timestart' => $this->day('2027-07-01'),
        ]);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'pending', ['id' => $this->pilot['revisions']['10402']->id]);
        $pending = target::syllabus_revision((int) $this->pilot['revisions']['10402']->id);
        $this->assertFalse(permission_service::check($dean, action::SYLLABUS_DECIDE, $pending)->allowed);
        $this->assertTrue(assignment_service::is_vacant($cba));

        assignment_service::assign_institutional($manager, $cba, policy::ROLE_RESPONSIBLE, [
            'userids' => [$dean],
            'timestart' => $this->day('2027-07-01'),
        ]);
        $this->assertFalse(assignment_service::is_vacant($cba));
        $this->assertTrue(permission_service::check($dean, action::SYLLABUS_DECIDE, $pending)->allowed);
        // The decisions of the previous lead stay in the history.
        $this->assertNotEmpty(recorder::get_for_entity(assignment_service::ENTITY, $andres));
    }

    /**
     * The team view is for the academic lead and the curriculum manager, and lists every member with its state.
     *
     * Criterios: CA-EQU-12.1, CA-EQU-12.4
     */
    public function test_team_view(): void {
        $cba = target::unit($this->unit('cba'));
        $this->assertTrue(permission_service::check($this->user('andres'), action::TEAM_VIEW, $cba)->allowed);
        $this->assertTrue(permission_service::check($this->user('sofia'), action::TEAM_VIEW, $cba)->allowed);
        foreach (['marta', 'carlos', 'julian', 'laura'] as $name) {
            $this->assertFalse(permission_service::check($this->user($name), action::TEAM_VIEW, $cba)->allowed, $name);
        }
        $rows = assignment_service::unit_team($this->unit('cba'));
        $this->assertCount(4, $rows);
        $states = [];
        foreach ($rows as $row) {
            $states[$row->fullname] = $row->state;
        }
        $this->assertSame(validity_calculator::ACTIVE, $states['Andrés Ruiz']);
        $this->assertSame(validity_calculator::SCHEDULED, $states['Carlos Peña']);
        $this->assertSame([$this->unit('cba')], array_keys(assignment_service::led_units($this->user('andres'))));
    }

    /**
     * Closing test of S3: a collaborator with a deadline loses access when it expires and sees it in «My work».
     *
     * Criterios: CA-EQU-04.1, CA-EQU-06.3, CA-EQU-08.1
     */
    public function test_closing_collaborator_with_deadline(): void {
        $rosa = $this->person('Rosa', 'Mejía');
        [$id] = assignment_service::assign_team($this->user('andres'), $this->unit('cba'), [
            'userids' => [$rosa],
            'subjectids' => [$this->subject('10402')],
            'components' => ['syllabus'],
            'timestart' => $this->day('2027-01-10'),
            'timeend' => $this->day('2027-01-31'),
        ]);
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10402']->id);
        $this->assertTrue(permission_service::check($rosa, action::SYLLABUS_EDIT, $target)->allowed);
        $work = assignment_service::user_work($rosa);
        $this->assertSame(validity_calculator::ACTIVE, $work[$id]->state);

        $this->clock->set_to($this->bogota('2027-02-01 00:00:00'));
        $this->assert_denied(fn() => permission_service::require_access($rosa, action::SYLLABUS_EDIT, $target));
        $work = assignment_service::user_work($rosa);
        $this->assertSame(validity_calculator::EXPIRED, $work[$id]->state);
        $this->assertSame('10402', $work[$id]->subjectcode);
    }

    /**
     * Assignments are written only in active units; an archived unit is read only.
     *
     * Partial coverage of RN-PRO-11 for the team.
     */
    public function test_archived_unit_is_read_only(): void {
        global $DB;
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->unit('adm')]);
        $sofia = $this->user('sofia');
        $this->assert_denied(fn() => assignment_service::assign_institutional($sofia, $this->unit('adm'), policy::ROLE_SUPERVISOR, [
            'userids' => [$this->user('marta')],
            'timestart' => $this->day('2027-02-01'),
        ]));
        $this->assertTrue(permission_service::check($sofia, action::TEAM_VIEW, target::unit($this->unit('adm')))->allowed);
    }
}
