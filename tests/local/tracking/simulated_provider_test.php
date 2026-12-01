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

namespace local_syllabus\local\tracking;

use local_syllabus\api\dto\project_status;
use local_syllabus\hook\project_status_requested;
use local_syllabus\local\access\action;
use local_syllabus\local\history\recorder;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(simulated_provider::class)]
/**
 * Tests of the simulated provider of project states: contract, origin, history, permissions, novelties and the absence
 * of any final acceptance (HU-SEG-02, HU-SEG-07, HU-SEG-11; S13).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\simulated_provider
 */
final class simulated_provider_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
    }

    /**
     * The contract covers the six states, the percentage from 0 to 100 and the queue position; the simulated provider
     * answers always with the origin «simulated» and rejects what is outside the contract.
     *
     * Criterios: CA-SEG-02.1, CA-SEG-02.3
     */
    public function test_contract_and_origin(): void {
        $this->assertSame(['waiting', 'started', 'mediation', 'publication', 'validation', 'delivered'], project_status::STATES);
        $itemid = $this->request_item('10401', 'admitted');
        foreach ([...project_status::STATES] as $index => $state) {
            $this->simulate($itemid, $state, $index * 20, ['queueposition' => $index]);
            $status = tracking_service::statuses([$itemid])[$itemid];
            $this->assertSame($state, $status->state);
            $this->assertSame($index * 20, $status->progress);
            $this->assertSame(project_status::ORIGIN_SIMULATED, $status->origin);
        }
        $this->assert_rejected('state', fn() => $this->simulate($itemid, 'finished', 10));
        $this->assert_rejected('progress', fn() => $this->simulate($itemid, 'started', 101));
        $this->assert_rejected('progress', fn() => $this->simulate($itemid, 'started', -1));
        $this->assert_rejected('queueposition', fn() => $this->simulate($itemid, 'waiting', 0, ['queueposition' => -3]));
        // Nothing of the rejected attempts was stored.
        $this->assertSame('delivered', tracking_service::statuses([$itemid])[$itemid]->state);
    }

    /**
     * A different implementation of the contract is used by Tracking without changes in screens or services.
     *
     * Criterios: CA-SEG-02.2
     */
    public function test_another_provider_is_used_unchanged(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'waiting', 0);
        $this->redirectHook(project_status_requested::class, static function (project_status_requested $hook): void {
            foreach ($hook->get_requestitemids() as $id) {
                $hook->set_status($id, new project_status('publication', 80, project_status::ORIGIN_REAL));
            }
        });
        $row = null;
        foreach (tracking_service::unit_rows($this->andres, (int) $this->pilot['units']['cba']->id) as $candidate) {
            $row = $candidate->code === '10401' ? $candidate : $row;
        }
        $this->assertSame('publication', $row->status->state);
        $this->assertSame(project_status::ORIGIN_REAL, $row->status->origin);
        $this->assertSame(tracking_service::STAGE_PROCESS, $row->stage);
        // A real state is not labelled as simulated.
        $this->assertStringNotContainsString(
            get_string('track:simulated', 'local_syllabus'),
            \local_syllabus\output\tracking_presenter::state($row->status)
        );
    }

    /**
     * Neither the lead, the supervisor nor CREA reception changes the state, the percentage or the novelties; the
     * operator of the pilot does.
     *
     * Criterios: CA-SEG-02.4, CA-SEG-07.7
     */
    public function test_the_unit_does_not_feed_states(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'started', 10);
        foreach ([$this->andres, $this->marta, $this->crea, $this->laura, $this->julian] as $userid) {
            $this->assert_denied(
                fn() => simulated_provider::set_state($userid, $itemid, ['state' => 'delivered', 'progress' => 100])
            );
            $this->assert_denied(fn() => simulated_provider::add_novelty($userid, $itemid, ['elementtype' => 'topic',
                'reason' => 'Bloqueo (ficticio)', 'blocking' => true]));
            $this->assert_denied(fn() => simulated_provider::resolve_novelty($userid, $itemid, 'N1'));
        }
        $status = tracking_service::statuses([$itemid])[$itemid];
        $this->assertSame('started', $status->state);
        $this->assertFalse($status->is_blocked());
    }

    /**
     * A state is registered only for an item admitted by CREA reception.
     *
     * Criterios: CA-SEG-02.5
     */
    public function test_only_admitted_items(): void {
        global $DB;
        foreach (['draft', 'sent', 'returned'] as $status) {
            $itemid = $this->request_item('10106', $status, ['suffix' => substr($status, 0, 1)]);
            $this->assert_rejected('requestitem', fn() => $this->simulate($itemid, 'started', 10));
            $this->assert_rejected('requestitem', fn() => simulated_provider::add_novelty($this->operator, $itemid, [
                'elementtype' => 'topic', 'reason' => 'Bloqueo (ficticio)']));
            $this->assertFalse($DB->record_exists(simulated_provider::TABLE, ['requestitemid' => $itemid]));
        }
        $this->assert_denied(fn() => $this->simulate(999999, 'started', 10));
        // A state stored for an item that CREA reception later closed is no longer answered.
        $admitted = $this->request_item('10401', 'admitted');
        $this->simulate($admitted, 'started', 10);
        $DB->set_field('local_syllabus_request_item', 'admissibility', 'closed', ['id' => $admitted]);
        $this->assertSame([], tracking_service::statuses([$admitted]));
    }

    /**
     * Every change keeps the previous and the new state, the origin and the date in the history of the project.
     *
     * Criterios: CA-SEG-02.6
     */
    public function test_history_of_changes(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'waiting', 0);
        $this->simulate($itemid, 'mediation', 40);
        $entries = array_values(array_filter(
            recorder::get_for_entity(simulated_provider::ENTITY, $itemid),
            fn(\stdClass $entry): bool => $entry->action === 'sim_state_set'
        ));
        $this->assertCount(2, $entries);
        $this->assertNull($entries[0]->details['from']);
        $this->assertSame('waiting', $entries[1]->details['from']);
        $this->assertSame('mediation', $entries[1]->details['to']);
        $this->assertSame('simulated', $entries[1]->details['origin']);
        $this->assertSame($this->operator, (int) $entries[1]->actorid);
        $this->assertSame($this->epoch('2027-03-01'), (int) $entries[1]->timecreated);
    }

    /**
     * With the simulated provider off, only a real provider is asked: a simulated answer is ignored, nothing simulated
     * becomes real and the operator cannot feed states.
     *
     * Criterios: CA-SEG-02.7, CA-SEG-02.8
     */
    public function test_simulation_off(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        $this->assertCount(1, tracking_service::statuses([$itemid]));

        set_config('simulatedtracking', 0, 'local_syllabus');
        $this->assertFalse(simulated_provider::enabled());
        $this->assertSame([], tracking_service::statuses([$itemid]), 'An admitted item with no real project is not available.');
        $this->assert_rejected('simulation', fn() => $this->simulate($itemid, 'delivered', 100));
        // A hook that still answers with the simulated origin is ignored.
        $this->redirectHook(project_status_requested::class, static function (project_status_requested $hook): void {
            $answer = new project_status('delivered', 100, project_status::ORIGIN_SIMULATED);
            $hook->set_status($hook->get_requestitemids()[0], $answer);
        });
        $this->assertSame([], tracking_service::statuses([$itemid]));
        // The records of the pilot are kept as background.
        $this->assertTrue($GLOBALS['DB']->record_exists(simulated_provider::TABLE, ['requestitemid' => $itemid]));
    }

    /**
     * Several novelties: the blocking one blocks while it is active, the informative one never does; the field of
     * compatibility returns the oldest active blocking one, with a deterministic tie-break.
     *
     * Criterios: CA-SEG-07.1, CA-SEG-07.6, CA-SEG-07.8, CA-SEG-07.9
     */
    public function test_novelties(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $info = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'resource',
            'elementkey' => 'recurso-1', 'reason' => 'Decisión de mediación sin cambio curricular (ficticio)',
            'responsible' => 'Equipo de mediación (ficticio)', 'blocking' => false]);
        $status = tracking_service::statuses([$itemid])[$itemid];
        $this->assertFalse($status->is_blocked(), 'An informative novelty does not block (CA-SEG-07.6).');
        $this->assertSame($info, $status->get_representative_novelty()->id);

        $block = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic',
            'elementkey' => 'funciones-lineales', 'syllabusrevid' => $revid, 'reason' => 'Cambio en Funciones lineales (ficticio)',
            'responsible' => 'Andrés Ruiz (ficticio)', 'blocking' => true]);
        $status = tracking_service::statuses([$itemid])[$itemid];
        $this->assertTrue($status->is_blocked());
        $this->assertCount(2, $status->novelties);
        $blocking = array_values(array_filter($status->novelties, fn($novelty): bool => $novelty->id === $block))[0];
        $this->assertSame('topic', $blocking->elementtype);
        $this->assertSame('funciones-lineales', $blocking->elementkey);
        $this->assertSame($revid, $blocking->syllabusrevid);
        $this->assertSame('Cambio en Funciones lineales (ficticio)', $blocking->reason);
        $this->assertSame('Andrés Ruiz (ficticio)', $blocking->responsible);
        $this->assertTrue($blocking->blocking);
        $this->assertTrue($blocking->is_active());
        // The blocking one represents the project although the informative one is older.
        $this->assertSame($block, $status->get_representative_novelty()->id);

        // Resolving the blocking one unblocks the project while the informative one stays active.
        simulated_provider::resolve_novelty($this->operator, $itemid, $block);
        $status = tracking_service::statuses([$itemid])[$itemid];
        $this->assertFalse($status->is_blocked());
        $this->assertSame($info, $status->get_representative_novelty()->id);
        $this->assert_rejected('novelty', fn() => simulated_provider::resolve_novelty($this->operator, $itemid, $block));
        $this->assert_rejected('elementtype', fn() => simulated_provider::add_novelty($this->operator, $itemid, [
            'elementtype' => '', 'reason' => 'Sin elemento']));
    }

    /**
     * A novelty names a revision of the syllabus of the subject of the project, and no other.
     *
     * Criterios: CA-SEG-07.1
     */
    public function test_novelty_revision_belongs_to_the_subject(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        $other = (int) $this->pilot['revisions']['10402']->id;
        $this->assert_rejected('syllabusrevid', fn() => simulated_provider::add_novelty($this->operator, $itemid, [
            'elementtype' => 'topic', 'syllabusrevid' => $other, 'reason' => 'Otra asignatura (ficticio)']));
        $this->assert_rejected('syllabusrevid', fn() => simulated_provider::add_novelty($this->operator, $itemid, [
            'elementtype' => 'topic', 'syllabusrevid' => 999999, 'reason' => 'Inexistente (ficticio)']));
        $this->assertCount(0, tracking_service::statuses([$itemid])[$itemid]->novelties);
        $own = (int) $this->pilot['revisions']['10401']->id;
        simulated_provider::add_novelty($this->operator, $itemid, [
            'elementtype' => 'topic', 'syllabusrevid' => $own, 'reason' => 'Propia (ficticio)']);
        $this->assertCount(1, tracking_service::statuses([$itemid])[$itemid]->novelties);
    }

    /**
     * A project delivered in the simulation changes nothing of the Moodle courses and creates no acceptance.
     *
     * Criterios: CA-SEG-11.2
     */
    public function test_courses_are_not_touched(): void {
        global $DB;
        $course = $this->getDataGenerator()->create_course(['visible' => 0, 'startdate' => $this->epoch('2027-03-15')]);
        $student = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->enrol_user($student->id, $course->id);
        $before = [
            $DB->get_record('course', ['id' => $course->id], 'id, visible, startdate, enddate, timemodified'),
            $DB->count_records('user_enrolments'),
            $DB->count_records('course'),
        ];
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'delivered', 100);
        $after = [
            $DB->get_record('course', ['id' => $course->id], 'id, visible, startdate, enddate, timemodified'),
            $DB->count_records('user_enrolments'),
            $DB->count_records('course'),
        ];
        $this->assertEquals($before, $after);
        $this->assertNull(tracking_service::statuses([$itemid])[$itemid]->finalacceptance);
    }

    /**
     * The MVP has no operation of final acceptance nor of opening a course: no action, capability nor field.
     *
     * Criterios: CA-SEG-11.1
     */
    public function test_no_final_acceptance(): void {
        global $CFG;
        foreach (action::all() as $name) {
            $this->assertDoesNotMatchRegularExpression('/accept|open_course|opencourse|publish/', $name);
        }
        $capabilities = [];
        require($CFG->dirroot . '/local/syllabus/db/access.php');
        $this->assertNotEmpty($capabilities);
        foreach (array_keys($capabilities) as $capability) {
            $this->assertDoesNotMatchRegularExpression('/accept|opencourse/', $capability);
        }
        foreach (get_class_methods(simulated_provider::class) as $method) {
            $this->assertDoesNotMatchRegularExpression('/accept/', $method);
        }
        foreach (get_class_methods(tracking_service::class) as $method) {
            $this->assertDoesNotMatchRegularExpression('/accept/', $method);
        }
        // The project of the contract has the field, always empty in the MVP.
        $this->assertNull((new project_status('delivered', 100, project_status::ORIGIN_SIMULATED))->finalacceptance);
    }

    /**
     * The simulated provider adopts on behalf of Virtualización only with adoptpackage besides the permission to simulate;
     * in the same transaction it resolves the blocking novelties that the adoption attends (named on an earlier revision)
     * with the reference to the revision adopted; one on the revision adopted itself, or without revision and without a
     * new delivery, keeps blocking, and the informative one stays active (D-092 b). The earlier version stays unchanged
     * and an altered version is never adopted from.
     *
     * Criterios: CA-SEG-07.3, CA-SEG-07.4, CA-SEG-08.3, CA-SEG-08.5
     */
    public function test_simulated_adoption_resolves_the_blocks(): void {
        global $DB;
        // The adoption refuses an open transaction, so the test runs without the one that resets the database.
        $this->preventResetByRollback();
        $itemid = $this->request_item('10401', 'admitted');
        $requestid = (int) $DB->get_field('local_syllabus_request_item', 'requestid', ['id' => $itemid]);
        \local_syllabus\local\request\package_builder::store($requestid, $this->operator);
        $this->simulate($itemid, 'mediation', 40);
        $info = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'resource',
            'elementkey' => 'recurso-1', 'reason' => 'Decisión de mediación sin cambio curricular (ficticio)',
            'blocking' => false]);
        $old = (int) $this->pilot['revisions']['10401']->id;
        $block = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic',
            'elementkey' => 'funciones-lineales', 'syllabusrevid' => $old, 'reason' => 'Cambio en Funciones lineales (ficticio)',
            'blocking' => true]);
        $unnamed = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'resource',
            'elementkey' => 'recurso-2', 'reason' => 'Recurso por rehacer (ficticio)', 'blocking' => true]);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'historic', ['id' => $old]);
        $new = $this->revision('10401', 'A', 3, 'current');
        $this->set_current('10401', $new);
        $same = simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic',
            'elementkey' => 'funciones-cuadraticas', 'syllabusrevid' => $new, 'reason' => 'Cambio sobre r3 (ficticio)',
            'blocking' => true]);
        $this->assertTrue(
            tracking_service::statuses([$itemid])[$itemid]->is_blocked(),
            'An approved revision alone changes neither the package nor the block (CA-SEG-08.3).'
        );

        // Simulating is not adopting: the operator without adoptpackage is denied and nothing changes.
        $this->assert_denied(fn() => simulated_provider::adopt($this->operator, $itemid, $new, null, 'Sin la capability'));
        $this->assertSame(1, $DB->count_records('local_syllabus_package', ['requestitemid' => $itemid]));

        $adopter = $this->user_with(['local/syllabus:simulatetracking', 'local/syllabus:adoptpackage']);
        $version = simulated_provider::adopt($adopter, $itemid, $new, null, 'Adopta la revisión r3 (ficticio)');
        $this->assertSame(2, $version);
        $stored = json_decode((string) $DB->get_field(simulated_provider::TABLE, 'novelties', ['requestitemid' => $itemid]), true);
        $byid = array_column($stored, null, 'id');
        $this->assertSame('resolved', $byid[$block]['status'], 'The revision adopted is later than the one named.');
        $this->assertSame($new, (int) $byid[$block]['resolvedrevid']);
        $this->assertNotSame('resolved', $byid[$same]['status'], 'A novelty on the revision adopted is not attended.');
        $this->assertNotSame('resolved', $byid[$unnamed]['status'], 'Without revision, only a new delivery attends it.');
        $this->assertNotSame('resolved', $byid[$info]['status'], 'The informative novelty stays active (D-053).');
        $this->assertTrue(tracking_service::statuses([$itemid])[$itemid]->is_blocked(), 'The other blocks keep blocking.');
        $entries = recorder::get_for_entity(simulated_provider::ENTITY, $itemid);
        $resolve = array_values(array_filter($entries, fn($entry): bool => $entry->action === 'sim_novelty_resolve'));
        $this->assertCount(1, $resolve);
        $detail = (array) $resolve[0]->details;
        $this->assertSame($block, $detail['novelty']);
        $this->assertSame(2, $detail['packageversion']);
        $this->assertSame($new, $detail['syllabusrevid']);

        // An altered version is never carried into a new fingerprint: the adoption is refused and the refusal recorded.
        $DB->set_field('local_syllabus_package', 'contenthash', str_repeat('0', 64), ['requestitemid' => $itemid,
            'version' => 2]);
        $this->assert_rejected('package', fn() => simulated_provider::adopt($adopter, $itemid, $old, null, 'Vuelve (ficticio)'));
        $this->assertSame(2, $DB->count_records('local_syllabus_package', ['requestitemid' => $itemid]));
        $this->assertTrue($DB->record_exists_select('local_syllabus_history', "action = 'package_altered' AND "
            . $DB->sql_like('details', ':channel'), ['channel' => '%"channel":"adopt"%']));
    }

    /**
     * While the project is blocked, the academic lead assigns an inputs collaborator for a while to attend the novelty:
     * the assignment follows the rules of the EQU block (dates required, subject of the unit) and gives no access to the
     * tracking of the unit nor to the project.
     *
     * Criterios: CA-SEG-07.5
     */
    public function test_temporary_collaborator_for_a_block(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic',
            'elementkey' => 'funciones-lineales', 'reason' => 'Cambio en Funciones lineales (ficticio)', 'blocking' => true]);
        $rosa = (int) $this->getDataGenerator()->create_user(['firstname' => 'Rosa', 'lastname' => 'Mejía'])->id;
        $unitid = (int) $this->pilot['units']['cba']->id;
        $data = [
            'userids' => [$rosa],
            'subjectids' => [(int) $this->pilot['subjects']['10401']->id],
            'components' => ['inputs'],
            'timestart' => \local_syllabus\local\time\institutional_clock::date_start('2027-03-01'),
        ];
        // An assignment of the EQU block always has its final date.
        $this->assert_rejected('timeend', fn() => \local_syllabus\local\assignment\assignment_service::assign_team(
            $this->andres,
            $unitid,
            $data
        ));
        $data['timeend'] = \local_syllabus\local\time\institutional_clock::date_start('2027-03-31');
        [$assignmentid] = \local_syllabus\local\assignment\assignment_service::assign_team($this->andres, $unitid, $data);
        $this->assertGreaterThan(0, $assignmentid);
        // A second overlapping assignment of the same person, subject and component is rejected (CA-EQU-04.6).
        $this->assert_rejected('userids', fn() => \local_syllabus\local\assignment\assignment_service::assign_team(
            $this->andres,
            $unitid,
            $data
        ));
        $this->assert_denied(fn() => tracking_service::project($rosa, $itemid));
        $this->assert_denied(fn() => tracking_service::unit_rows($rosa, $unitid));
        $this->assertTrue(tracking_service::statuses([$itemid])[$itemid]->is_blocked(), 'The assignment does not lift the block.');
    }
}
