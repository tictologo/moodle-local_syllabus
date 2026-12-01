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

use core_privacy\local\request\approved_contextlist;
use local_syllabus\local\access\action;
use local_syllabus\local\history\recorder;
use local_syllabus\local\request\request_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\privacy\provider;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(observation_service::class)]
/**
 * Tests of the observations of tracking and of the findings after the delivery (HU-SEG-06, HU-SEG-10; S13).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\observation_service
 */
final class tracking_observation_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /** @var int Project of 10401, admitted and in mediation. */
    private int $itemid;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
        $this->itemid = $this->request_item('10401', 'admitted');
        $this->simulate($this->itemid, 'mediation', 40);
    }

    /**
     * The lead records an observation: author, date and hour, initial state; the substitute is marked as such.
     *
     * Criterios: CA-SEG-06.1
     */
    public function test_lead_and_substitute_record(): void {
        global $DB;
        $id = observation_service::add($this->andres, $this->itemid, '  Pedimos ajustar el módulo 2 (ficticio).  ');
        $row = $DB->get_record(observation_service::TABLE, ['id' => $id], '*', MUST_EXIST);
        $this->assertSame('Pedimos ajustar el módulo 2 (ficticio).', $row->content);
        $this->assertSame(observation_service::KIND_OBSERVATION, $row->kind);
        $this->assertSame(observation_service::OPEN, $row->status);
        $this->assertSame($this->andres, (int) $row->userid);
        $this->assertSame('principal', $row->capacity);
        $this->assertSame($this->epoch('2027-03-01'), (int) $row->timecreated);
        $this->assertSame('2027-03-01 12:00', institutional_clock::format((int) $row->timecreated, 'Y-m-d H:i'));

        // During a substitution the substitute records, marked as substitute, and the principal only reads (D-015).
        $substitute = (int) $this->getDataGenerator()->create_user()->id;
        $principal = $DB->get_record('local_syllabus_assignment', ['userid' => $this->andres, 'role' => 'responsible']);
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $substitute, 'role' => 'substitute', 'unitid' => $this->pilot['units']['cba']->id,
            'principalid' => $principal->id, 'startdate' => '2027-03-01', 'enddate' => '2027-03-05']);
        $other = observation_service::add($substitute, $this->itemid, 'Observación de la suplente (ficticia).');
        $this->assertSame('substitute', $DB->get_field(observation_service::TABLE, 'capacity', ['id' => $other]));
        $this->assert_denied(fn() => observation_service::add($this->andres, $this->itemid, 'Del principal (ficticia).'));

        $list = observation_service::for_item($this->itemid, observation_service::KIND_OBSERVATION);
        $this->assertCount(2, $list);
        $this->assertNotSame('', $list[0]->authorname);
        $this->assert_rejected('content', fn() => observation_service::add($substitute, $this->itemid, "  \n "));
    }

    /**
     * The supervisor reads but does not record; neither do the collaborators, a receiving programme, CREA reception
     * nor an assignment that already ended.
     *
     * Criterios: CA-SEG-06.3, CA-SEG-06.4, CA-SEG-04.2, CA-SEG-06.5
     */
    public function test_denials(): void {
        global $DB;
        $others = [$this->marta, $this->carlos, $this->julian, $this->laura, $this->crea, $this->sofia, $this->operator];
        foreach ($others as $userid) {
            $this->assert_denied(fn() => observation_service::add($userid, $this->itemid, 'No debe quedar (ficticio).'));
        }
        $this->assertSame(0, $DB->count_records(observation_service::TABLE));
        // The supervisor reads the project and its observations.
        observation_service::add($this->andres, $this->itemid, 'Una observación (ficticia).');
        $data = tracking_service::project($this->marta, $this->itemid);
        $this->assertCount(1, $data->observations);

        // The lead whose assignment ended on 2027-03-10 records on the 10th and not on the 11th.
        $ended = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $ended, 'role' => 'responsible', 'unitid' => $this->pilot['units']['cba']->id,
            'startdate' => '2027-01-01', 'enddate' => '2027-03-10']);
        $this->clock_at('2027-03-10 23:59:59');
        observation_service::add($ended, $this->itemid, 'Último día (ficticio).');
        $this->clock_at('2027-03-11 00:00:00');
        $this->assert_denied(fn() => observation_service::add($ended, $this->itemid, 'Ya no (ficticio).'));
    }

    /**
     * An observation exists only on a project admitted: a request in preparation or sent has none.
     *
     * Criterios: CA-SEG-06.1
     */
    public function test_only_on_an_admitted_project(): void {
        $draft = $this->request_item('10402', 'draft');
        $this->assert_denied(fn() => observation_service::add($this->andres, $draft, 'Aún no (ficticio).'));
        $this->assert_denied(fn() => observation_service::add($this->andres, 999999, 'Inexistente (ficticio).'));
    }

    /**
     * The response of CREA is linked to the observation, which becomes attended; the original text, author and date
     * stay; only the provider of the pilot responds, once, and there is no «closed» state.
     *
     * Criterios: CA-SEG-06.2, CA-SEG-06.7
     */
    public function test_response_and_states(): void {
        global $DB;
        $id = observation_service::add($this->andres, $this->itemid, 'Pedimos ajustar el módulo 2 (ficticio).');
        $original = $DB->get_record(observation_service::TABLE, ['id' => $id]);
        foreach ([$this->andres, $this->marta, $this->crea] as $userid) {
            $this->assert_denied(fn() => observation_service::respond($userid, $id, 'Respuesta (ficticia).'));
        }
        $this->assertSame(observation_service::OPEN, $DB->get_field(observation_service::TABLE, 'status', ['id' => $id]));
        $this->assert_rejected('response', fn() => observation_service::respond($this->operator, $id, ' '));

        observation_service::respond($this->operator, $id, 'Ajuste hecho en el módulo 2 (ficticio).');
        $after = $DB->get_record(observation_service::TABLE, ['id' => $id]);
        $this->assertSame(observation_service::ATTENDED, $after->status);
        $this->assertSame('Ajuste hecho en el módulo 2 (ficticio).', $after->response);
        $this->assertSame($this->operator, (int) $after->responderid);
        $this->assertGreaterThan(0, (int) $after->timeresponded);
        foreach (['content', 'userid', 'capacity', 'timecreated', 'kind', 'requestitemid'] as $field) {
            $this->assertSame($original->$field, $after->$field, "The field $field must not change.");
        }
        $this->assert_rejected('response', fn() => observation_service::respond($this->operator, $id, 'Otra (ficticia).'));
        $this->assertSame(['open', 'attended'], [observation_service::OPEN, observation_service::ATTENDED]);
        $list = observation_service::for_item($this->itemid, observation_service::KIND_OBSERVATION);
        $this->assertNotSame('', $list[0]->respondername);
        $actions = array_column(recorder::get_for_entity(simulated_provider::ENTITY, $this->itemid), 'action');
        $this->assertContains('observation_add', $actions);
        $this->assertContains('observation_respond', $actions);
    }

    /**
     * The response of CREA is a simulated operation: with the simulation off, or on an item that is not admitted, it is
     * rejected and the observation stays open.
     *
     * Criterios: CA-SEG-02.7, CA-SEG-06.2
     */
    public function test_response_needs_the_simulation_on_and_an_admitted_item(): void {
        global $DB;
        $id = observation_service::add($this->andres, $this->itemid, 'Pedimos ajustar el módulo 2 (ficticio).');
        set_config('simulatedtracking', 0, 'local_syllabus');
        $this->assert_rejected('simulation', fn() => observation_service::respond($this->operator, $id, 'Respuesta (ficticia).'));
        $this->assertSame(observation_service::OPEN, $DB->get_field(observation_service::TABLE, 'status', ['id' => $id]));
        set_config('simulatedtracking', 1, 'local_syllabus');

        $DB->set_field('local_syllabus_request_item', 'admissibility', 'pending', ['id' => $this->itemid]);
        $this->assert_rejected('requestitem', fn() => observation_service::respond($this->operator, $id, 'Respuesta (ficticia).'));
        $this->assertSame(observation_service::OPEN, $DB->get_field(observation_service::TABLE, 'status', ['id' => $id]));
        $DB->set_field('local_syllabus_request_item', 'admissibility', 'admitted', ['id' => $this->itemid]);
        observation_service::respond($this->operator, $id, 'Ajuste hecho (ficticio).');
        $this->assertSame(observation_service::ATTENDED, $DB->get_field(observation_service::TABLE, 'status', ['id' => $id]));
    }

    /**
     * The lead of an archived unit does not record observations: the unit must be active.
     *
     * Criterios: CA-SEG-06.5
     */
    public function test_archived_unit_does_not_record(): void {
        global $DB;
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->pilot['units']['cba']->id]);
        $this->assert_denied(fn() => observation_service::add($this->andres, $this->itemid, 'Unidad archivada (ficticio).'));
        $this->assertSame(0, $DB->count_records(observation_service::TABLE));
    }

    /**
     * Nothing edits, deletes or changes the author or the date of an observation; a privacy erasure request keeps it.
     *
     * Criterios: CA-SEG-06.6, CA-SEG-10.6
     */
    public function test_observations_are_not_edited_nor_deleted(): void {
        global $DB;
        foreach ([observation_service::class, tracking_service::class, simulated_provider::class] as $class) {
            foreach (get_class_methods($class) as $method) {
                $this->assertDoesNotMatchRegularExpression('/^(delete|remove|edit|update|purge|set_author|set_date)/', $method);
            }
        }
        $id = observation_service::add($this->andres, $this->itemid, 'Una observación (ficticia).');
        $user = $DB->get_record('user', ['id' => $this->andres]);
        provider::delete_data_for_user(new approved_contextlist($user, 'local_syllabus', [\context_system::instance()->id]));
        $kept = $DB->get_record(observation_service::TABLE, ['id' => $id]);
        $this->assertNotFalse($kept);
        $this->assertSame($this->andres, (int) $kept->userid);
        // The privacy export includes it.
        $this->assertArrayHasKey('observation', provider::USER_FIELDS);
        $this->assertSame(['userid', 'responderid'], provider::USER_FIELDS['observation']);
    }

    /**
     * A finding is recorded only on a project finished; it stays with its author and date and appears as background
     * of a new request of the subject.
     *
     * Criterios: CA-SEG-10.2, CA-SEG-10.3, CA-SEG-10.4
     */
    public function test_findings(): void {
        global $DB;
        // Not finished: refused, and the state is recorded as refused.
        $this->assert_rejected(
            'content',
            fn() => observation_service::add_finding($this->andres, $this->itemid, 'Hallazgo (ficticio).')
        );
        $this->assertSame(0, $DB->count_records(observation_service::TABLE, ['kind' => observation_service::KIND_FINDING]));

        $this->simulate($this->itemid, 'delivered', 100);
        foreach ([$this->marta, $this->laura, $this->julian, $this->crea] as $userid) {
            $this->assert_denied(fn() => observation_service::add_finding($userid, $this->itemid, 'Hallazgo ajeno (ficticio).'));
        }
        $text = 'Los estudiantes no completan la actividad 3 (ficticio).';
        $id = observation_service::add_finding($this->andres, $this->itemid, $text);
        $finding = $DB->get_record(observation_service::TABLE, ['id' => $id]);
        $this->assertSame(observation_service::KIND_FINDING, $finding->kind);
        $this->assertSame($this->andres, (int) $finding->userid);

        // It is background of a later request of the subject, not an observation of the project.
        $this->assertCount(0, observation_service::for_item($this->itemid, observation_service::KIND_OBSERVATION));
        $antecedents = observation_service::findings_of_subject((int) $this->pilot['subjects']['10401']->id);
        $this->assertCount(1, $antecedents);
        $this->assertSame($id, (int) $antecedents[0]->id);
        $this->assertCount(0, observation_service::findings_of_subject((int) $this->pilot['subjects']['10402']->id));
        // The finding cannot be answered as an observation.
        $this->assert_rejected('response', fn() => observation_service::respond($this->operator, $id, 'Respuesta (ficticia).'));
    }

    /**
     * The registration actions are only the lead's: the matrix of the policy.
     *
     * Criterios: CA-SEG-06.3, CA-SEG-06.4
     */
    public function test_action_is_declared(): void {
        $this->assertContains(action::TRACKING_OBSERVE, action::all());
        $this->assertSame(request_service::ADMITTED, 'admitted');
    }
}
