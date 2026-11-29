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
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use local_syllabus\tests\waiting_lock_factory;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(assignment_service::class)]
/**
 * Tests of the corrections to the security review of S3 and S4 by Codex (29 Nov 2026).
 *
 * The permission is required under the common lock (finding 1), the people selector is bounded and shows only the
 * identity fields the actor may see (finding 2), foreign and missing ids get the same answer (findings 3 and 5).
 * Every record is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\assignment\assignment_service
 */
final class assignment_hardening_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /** @var mixed Lock factory configured before the test. */
    private $previousfactory;

    /**
     * Creates the pilot and freezes the clock.
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        $this->resetAfterTest();
        $start = (new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $this->mock_clock_with_frozen($start);
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $this->preventResetByRollback();
        $this->redirectMessages();
        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $this->previousfactory = $CFG->lock_factory ?? null;
    }

    /**
     * Restores the lock factory.
     */
    protected function tearDown(): void {
        global $CFG;
        $CFG->lock_factory = $this->previousfactory;
        waiting_lock_factory::$whilewaiting = null;
        parent::tearDown();
    }

    /**
     * Runs some work of another process while the next operation waits for the common lock.
     *
     * @param callable $work Work of the other process.
     */
    private function while_waiting(callable $work): void {
        global $CFG;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        waiting_lock_factory::$whilewaiting = $work;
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
     * Registers a substitute of the academic lead from today, as the curriculum manager does.
     *
     * @param string $unit Pilot unit.
     */
    private function substitution(string $unit): void {
        $substitute = (int) $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Suplente'])->id;
        assignment_service::assign_institutional($this->user('sofia'), $this->unit($unit), policy::ROLE_SUBSTITUTE, [
            'userids' => [$substitute],
            'timestart' => institutional_clock::date_start('2027-01-10'),
            'timeend' => institutional_clock::date_start('2027-01-31'),
        ]);
    }

    /**
     * Denials written to the history by a user, newest last.
     *
     * @param int $userid User.
     * @return \stdClass[]
     */
    private function denials(int $userid): array {
        global $DB;
        return array_values($DB->get_records(
            'local_syllabus_history',
            ['actorid' => $userid, 'action' => permission_service::HISTORY_DENIED],
            'id ASC'
        ));
    }

    /**
     * A substitution confirmed while the academic lead waits for the lock takes the management of the team away.
     *
     * Criterios: CA-EQU-09.2, CA-EQU-04.1
     */
    public function test_substitution_during_the_wait_denies_the_team_assignment(): void {
        global $DB;
        $collaborator = (int) $this->getDataGenerator()->create_user(['firstname' => 'Rosa', 'lastname' => 'Colaboradora'])->id;
        $before = $DB->count_records('local_syllabus_assignment');
        $this->while_waiting(fn() => $this->substitution('adm'));
        try {
            assignment_service::assign_team($this->user('laura'), $this->unit('adm'), [
                'userids' => [$collaborator],
                'subjectids' => [(int) $this->pilot['subjects']['10106']->id],
                'components' => [assignment_service::COMPONENT_SYLLABUS],
                'timestart' => institutional_clock::date_start('2027-01-11'),
                'timeend' => institutional_clock::date_start('2027-06-30'),
            ]);
            $this->fail('The principal assigned the team during a substitution');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
        // Only the substitution was written.
        $this->assertSame($before + 1, $DB->count_records('local_syllabus_assignment'));
        $denials = $this->denials($this->user('laura'));
        $this->assertSame('substituted', json_decode(end($denials)->details)->reason);
    }

    /**
     * An archiving confirmed while the curriculum manager waits for the lock leaves the unit read only.
     *
     * Criterios: CA-PRO-05.3, CA-EQU-01.1
     */
    public function test_archiving_during_the_wait_denies_the_institutional_assignment(): void {
        global $DB;
        $supervisor = (int) $this->getDataGenerator()->create_user(['firstname' => 'Hugo', 'lastname' => 'Supervisor'])->id;
        $unitid = $this->unit('adm');
        $this->while_waiting(fn() => $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $unitid]));
        try {
            assignment_service::assign_institutional($this->user('sofia'), $unitid, policy::ROLE_SUPERVISOR, [
                'userids' => [$supervisor],
                'timestart' => institutional_clock::date_start('2027-02-01'),
            ]);
            $this->fail('An archived unit received an assignment');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
        $this->assertFalse($DB->record_exists('local_syllabus_assignment', ['userid' => $supervisor]));
        $denials = $this->denials($this->user('sofia'));
        $this->assertSame('state', json_decode(end($denials)->details)->reason);
    }

    /**
     * A revocation that waited for the lock is denied when a substitution of the grantor started meanwhile.
     *
     * Criterios: CA-EQU-07.1, CA-EQU-09.2
     */
    public function test_substitution_during_the_wait_denies_the_revocation(): void {
        global $DB;
        $assignment = $DB->get_record('local_syllabus_assignment', [
            'userid' => $this->user('carlos'),
            'role' => policy::ROLE_SYLLABUSCOLLAB,
        ], '*', MUST_EXIST);
        $this->while_waiting(fn() => $this->substitution('cba'));
        try {
            assignment_service::revoke($this->user('andres'), (int) $assignment->id, 'Cambio de colaborador (ficticio)');
            $this->fail('The principal revoked during a substitution');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
        $this->assertEquals(0, $DB->get_field('local_syllabus_assignment', 'timerevoked', ['id' => $assignment->id]));
    }

    /**
     * The people kept by the form are bounded before any query and the label shows only the visible identity.
     *
     * Criterios: CA-EQU-01.3, CA-EQU-04.1
     */
    public function test_candidates_are_bounded_and_hide_identity_without_permission(): void {
        $laura = $this->user('laura');
        $ids = range(1, assignment_service::MAX_USERS + 1);
        try {
            assignment_service::candidates($laura, '', $ids);
            $this->fail('An oversized list of people was queried');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('userids', $e->errors);
        }

        $marta = $this->user('marta');
        // The academic lead has no moodle/site:viewuseridentity: name only, and the e-mail is not searched.
        $labels = assignment_service::candidates($laura, '', [$marta]);
        $this->assertStringNotContainsString('@', $labels[$marta]);
        $this->assertSame([], assignment_service::candidates($laura, 'pilot_marta@example.com'));
        $this->assertArrayHasKey($marta, assignment_service::candidates($laura, 'Marta'));

        // The manager role sees the identity fields of showuseridentity (e-mail by default) and searches them.
        $sofia = $this->user('sofia');
        $this->assertStringContainsString('pilot_marta@example.com', assignment_service::candidates($sofia, '', [$marta])[$marta]);
        $this->assertArrayHasKey($marta, assignment_service::candidates($sofia, 'pilot_marta@example.com'));
    }

    /**
     * A subject of another unit and a missing id get exactly the same answer, which names no subject.
     *
     * Criterios: CA-EQU-04.7, CA-GEN-02.4
     */
    public function test_foreign_and_missing_subjects_get_the_same_answer(): void {
        $data = fn(int $subjectid): array => [
            'userids' => [(int) $this->getDataGenerator()->create_user()->id],
            'subjectids' => [$subjectid],
            'components' => [assignment_service::COMPONENT_SYLLABUS],
            'timestart' => institutional_clock::date_start('2027-01-11'),
            'timeend' => institutional_clock::date_start('2027-06-30'),
        ];
        $foreignid = (int) $this->pilot['subjects']['10401']->id;
        $foreign = assignment_service::validate_team($this->user('laura'), $this->unit('adm'), $data($foreignid));
        $missing = assignment_service::validate_team($this->user('laura'), $this->unit('adm'), $data(987654));
        // Only the id sent changes: nothing of the subject of the other unit is told.
        $this->assertSame(str_replace('#' . $foreignid, '#ID', $foreign), str_replace('#987654', '#ID', $missing));
        $this->assertStringNotContainsString('10401', $foreign['subjectids']);
    }

    /**
     * An assignment of a unit the actor has nothing to do with is denied and recorded like a missing one.
     *
     * Criterios: CA-GEN-02.4, CA-EQU-07.1
     */
    public function test_foreign_and_missing_assignments_leave_the_same_trace(): void {
        global $DB;
        $laura = $this->user('laura');
        $foreign = $DB->get_record('local_syllabus_assignment', [
            'userid' => $this->user('carlos'),
            'role' => policy::ROLE_SYLLABUSCOLLAB,
        ], '*', MUST_EXIST);
        foreach ([(int) $foreign->id, 987654] as $assignmentid) {
            try {
                assignment_service::revoke($laura, $assignmentid, 'Intento ficticio');
                $this->fail('A foreign assignment was revoked');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        [$first, $second] = array_slice($this->denials($laura), -2);
        foreach ([$first, $second] as $entry) {
            $this->assertSame('notfound', json_decode($entry->details)->reason);
            $this->assertEquals(0, $entry->unitid);
            $this->assertEquals(0, $entry->entityid);
        }
        $this->assertEquals(0, $DB->get_field('local_syllabus_assignment', 'timerevoked', ['id' => $foreign->id]));
        $attributed = array_filter(
            recorder::get_for_unit($this->unit('cba')),
            fn($entry) => (int) $entry->actorid === $laura && $entry->action === permission_service::HISTORY_DENIED
        );
        $this->assertSame([], $attributed);
    }

    /**
     * During a substitution the principal only reads the programme: referents and RAP need the authority (D-015).
     *
     * Criterios: CA-EQU-09.2, CA-PRO-09.1
     */
    public function test_principal_only_reads_the_programme_during_a_substitution(): void {
        $laura = $this->user('laura');
        $unit = target::unit($this->unit('adm'));
        $actions = [
            action::REFERENT_EDIT,
            action::SUBJECT_CREATE,
        ];
        foreach ($actions as $action) {
            $this->assertTrue(permission_service::check($laura, $action, $unit)->allowed, $action);
        }
        $this->substitution('adm');
        foreach ($actions as $action) {
            $this->assertSame('substituted', permission_service::check($laura, $action, $unit)->reason, $action);
        }
        $view = action::REFERENT_VIEW;
        $this->assertTrue(permission_service::check($laura, $view, $unit)->allowed);
    }
}
