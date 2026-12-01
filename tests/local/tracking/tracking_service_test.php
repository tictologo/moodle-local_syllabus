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
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\history\recorder;
use local_syllabus\output\tracking_presenter;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(tracking_service::class)]
#[CoversClass(tracking_presenter::class)]
/**
 * Tests of the tracking of the subjects of a unit: stages, projects, labels «Simulated» and «Not available»
 * (HU-SEG-01, HU-SEG-03; S13).
 *
 * Every unit, subject and person is fictitious (D-005). Andrés leads 104, owner of 10401 and 10402; Marta supervises it;
 * Laura leads the programme 101, owner of 10106 and receiver of 10401 through its plan PADM.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\tracking_service
 * @covers     \local_syllabus\output\tracking_presenter
 */
final class tracking_service_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
    }

    /**
     * Row of a subject in the list of a unit.
     *
     * @param int $userid User.
     * @param int $unitid Unit.
     * @param string $code Subject code.
     * @return \stdClass
     */
    private function row(int $userid, int $unitid, string $code): \stdClass {
        foreach (tracking_service::unit_rows($userid, $unitid) as $row) {
            if ($row->code === $code) {
                return $row;
            }
        }
        $this->fail("No row for $code");
    }

    /**
     * Each request state and each state of the provider gives its stage; a block is a mark on the stage, not a stage.
     *
     * Criterios: CA-SEG-01.2, CA-SEG-01.9
     */
    public function test_stages(): void {
        $item = fn(string $status, string $admissibility = 'pending'): \stdClass => (object) [
            'requeststatus' => $status, 'admissibility' => $admissibility];
        $answer = fn(string $state): project_status => new project_status($state, 10, project_status::ORIGIN_SIMULATED);

        $this->assertSame(tracking_service::STAGE_NONE, tracking_service::stage(null, null));
        $this->assertSame(tracking_service::STAGE_PREPARATION, tracking_service::stage($item('draft'), null));
        $this->assertSame(tracking_service::STAGE_PREPARATION, tracking_service::stage($item('returned', 'returned'), null));
        $this->assertSame(tracking_service::STAGE_RECEIVED, tracking_service::stage($item('sent'), null));
        $admitted = $item('admitted', 'admitted');
        $this->assertSame(tracking_service::STAGE_QUEUE, tracking_service::stage($admitted, $answer('waiting')));
        foreach (['started', 'mediation', 'publication', 'validation'] as $state) {
            $this->assertSame(tracking_service::STAGE_PROCESS, tracking_service::stage($admitted, $answer($state)));
        }
        $this->assertSame(tracking_service::STAGE_DELIVERED, tracking_service::stage($admitted, $answer('delivered')));
        // Admitted without an answer of the provider: nothing is inferred.
        $this->assertSame(tracking_service::STAGE_UNAVAILABLE, tracking_service::stage($admitted, null));
        $this->assertSame(tracking_service::STAGE_CLOSED, tracking_service::stage($item('cancelled', 'closed'), null));

        // A project blocked in "process" keeps its stage and carries the mark.
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic', 'reason' => 'Revisar (ficticio)',
            'blocking' => true]);
        $row = $this->row($this->andres, (int) $this->pilot['units']['cba']->id, '10401');
        $this->assertSame(tracking_service::STAGE_PROCESS, $row->stage);
        $this->assertTrue($row->status->is_blocked());
        $this->assertStringContainsString(
            get_string('track:blocked:simulated', 'local_syllabus'),
            tracking_presenter::blocked($row->status)
        );
    }

    /**
     * The list shows every active subject of the unit, with and without project, and denies who does not belong.
     *
     * Criterios: CA-SEG-01.1, CA-SEG-01.5, CA-SEG-01.6, CA-SEG-01.7
     */
    public function test_unit_list_and_scope(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $adm = (int) $this->pilot['units']['adm']->id;
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);

        $rows = tracking_service::unit_rows($this->andres, $cba);
        $this->assertSame(['10401', '10402'], array_column($rows, 'code'));
        $project = $this->row($this->andres, $cba, '10401');
        $this->assertSame($itemid, (int) $project->item->id);
        $this->assertSame(tracking_service::STAGE_PROCESS, $project->stage);
        $this->assertSame(40, $project->status->progress);
        $without = $this->row($this->andres, $cba, '10402');
        $this->assertNull($without->item);
        $this->assertSame(tracking_service::STAGE_NONE, $without->stage);

        // The supervisor reads the same; nothing of another unit (CA-SEG-01.5).
        $this->assertCount(2, tracking_service::unit_rows($this->marta, $cba));
        $this->assert_denied(fn() => tracking_service::unit_rows($this->marta, $adm));
        $otheritem = $this->request_item('10106', 'admitted');
        $this->simulate($otheritem, 'started', 5);
        $this->assert_denied(fn() => tracking_service::project($this->marta, $otheritem));
        $this->assertSame($itemid, (int) tracking_service::project($this->marta, $itemid)->item->id);

        // The collaborators of 10401, by service (CA-SEG-01.6): denied; their denials stay in the history.
        foreach ([$this->julian, $this->carlos] as $collaborator) {
            $this->assert_denied(fn() => tracking_service::unit_rows($collaborator, $cba));
            $this->assert_denied(fn() => tracking_service::project($collaborator, $itemid));
        }
        $denials = array_filter(
            recorder::get_for_unit($cba),
            fn(\stdClass $entry): bool => $entry->action === 'access_denied' && $entry->actorid == $this->julian
        );
        $this->assertNotEmpty($denials);
        // A missing project is denied like any other.
        $this->assert_denied(fn() => tracking_service::project($this->andres, 999999));
    }

    /**
     * An assignment that ends on a day reads that whole day and nothing from the next one.
     *
     * Criterios: CA-SEG-01.7
     */
    public function test_supervisor_validity(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $cba = (int) $this->pilot['units']['cba']->id;
        $user = $this->getDataGenerator()->create_user();
        $generator->create_assignment(['userid' => $user->id, 'role' => 'supervisor', 'unitid' => $cba,
            'startdate' => '2026-01-01', 'enddate' => '2026-12-10']);
        $at = fn(string $when) => $this->mock_clock_with_frozen(
            (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $at('2026-12-10 23:59:59');
        $this->assertCount(2, tracking_service::unit_rows((int) $user->id, $cba));
        $at('2026-12-11 00:00:00');
        $this->assert_denied(fn() => tracking_service::unit_rows((int) $user->id, $cba));
    }

    /**
     * The page of a project: dates, state and package as reported; what is not reported is «not available»; the
     * projects of the subject are listed with their package and dates.
     *
     * Criterios: CA-SEG-01.3, CA-SEG-01.4, CA-SEG-10.1
     */
    public function test_project_data_and_history(): void {
        global $DB;
        $reva = (int) $this->pilot['revisions']['10401']->id;
        $first = $this->request_item('10401', 'admitted', ['revid' => $reva, 'code' => '10401A']);
        $this->simulate($first, 'delivered', 100, ['timecommitted' => $this->epoch('2027-02-20')]);
        $requestid = $DB->get_field('local_syllabus_request_item', 'requestid', ['id' => $first]);
        $DB->set_field('local_syllabus_request', 'status', 'cancelled', ['id' => $requestid]);
        $DB->set_field('local_syllabus_request_item', 'admissibility', 'closed', ['id' => $first]);
        $bid = $this->revision('10401', 'B', 2, 'current');
        $this->set_current('10401', $bid);
        $second = $this->request_item('10401', 'admitted', ['revid' => $bid, 'code' => '10401B',
            'desireddate' => $this->epoch('2027-06-01')]);
        $this->simulate($second, 'mediation', 40, ['queueposition' => 3, 'timestarted' => $this->epoch('2027-02-25')]);

        $data = tracking_service::project($this->andres, $second);
        $this->assertTrue($data->owner);
        $this->assertSame('mediation', $data->status->state);
        $this->assertSame(3, $data->status->queueposition);
        $this->assertNull($data->status->timecommitted, 'A date the provider did not report stays unreported.');
        $this->assertStringContainsString(
            get_string('track:unavailable', 'local_syllabus'),
            tracking_presenter::reported_date($data->status->timecommitted)
        );
        $this->assertSame(['10401A', '10401B'], array_column($data->projects, 'code'));
        $this->assertSame(tracking_service::STAGE_CLOSED, $data->projects[0]->stage);
        $this->assertSame(tracking_service::STAGE_PROCESS, $data->projects[1]->stage);
        $this->assertSame('B', $data->revisions['project']->letter);
        $this->assertNotEmpty($data->history);
    }

    /**
     * A committed delivery within the required date shows a green flag; later, an orange clock with the required date;
     * with a date missing, nothing; neither changes anything else.
     *
     * Criterios: CA-SEG-01.8
     */
    public function test_delivery_flag(): void {
        $required = $this->epoch('2026-12-15');
        $origin = project_status::ORIGIN_SIMULATED;
        $within = new project_status('started', 10, $origin, [], null, null, null, $this->epoch('2026-12-10'));
        $late = new project_status('started', 10, $origin, [], null, null, null, $this->epoch('2026-12-20'));
        $none = new project_status('started', 10, project_status::ORIGIN_SIMULATED);

        $this->assertStringContainsString(
            get_string('track:flag:ok', 'local_syllabus'),
            tracking_presenter::flag($within, $required)
        );
        $late = tracking_presenter::flag($late, $required);
        $this->assertStringContainsString(get_string('track:flag:late', 'local_syllabus'), $late);
        $this->assertStringContainsString(
            get_string('track:flag:required', 'local_syllabus', tracking_presenter::date($required)),
            $late
        );
        $this->assertSame('', tracking_presenter::flag($none, $required));
        $this->assertSame('', tracking_presenter::flag($within, 0));
    }

    /**
     * Every state and percentage of the provider carries the label «Simulated»; without an answer, or with a provider
     * that fails, state, percentage and dates are «Not available» and no earlier answer is kept (CA-16 of the contracts).
     *
     * Criterios: CA-SEG-03.1, CA-SEG-03.2, CA-SEG-03.3, CA-SEG-03.4, CA-SEG-11.3
     */
    public function test_labels_and_not_available(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'delivered', 100);
        $simulated = get_string('track:simulated', 'local_syllabus');
        $unavailable = get_string('track:unavailable', 'local_syllabus');

        $status = $this->row($this->andres, $cba, '10401')->status;
        $this->assertSame(project_status::ORIGIN_SIMULATED, $status->origin);
        $state = tracking_presenter::state($status);
        $this->assertStringContainsString($simulated, $state);
        $this->assertStringContainsString(get_string('track:state:delivered:simulated', 'local_syllabus'), $state);
        $this->assertStringContainsString('no academic acceptance', strip_tags($state));
        $this->assertStringContainsString($simulated, tracking_presenter::progress($status));
        $this->assertStringContainsString($simulated, tracking_presenter::stage(tracking_service::STAGE_DELIVERED, $status));

        // The provider fails: nothing of the last answer is shown as current.
        $this->redirectHook(project_status_requested::class, static function (): void {
            throw new \RuntimeException('Provider down');
        });
        $this->assertSame([], tracking_service::statuses([$itemid]));
        $row = $this->row($this->andres, $cba, '10401');
        $this->assertNull($row->status);
        $this->assertSame(tracking_service::STAGE_UNAVAILABLE, $row->stage);
        $this->assertStringContainsString($unavailable, tracking_presenter::state(null));
        $this->assertStringContainsString($unavailable, tracking_presenter::progress(null));
        $this->assertDebuggingCalledCount(2);
    }

    /**
     * A percentage that the provider did not report is never worked out from the state or from the inputs.
     *
     * Criterios: CA-SEG-03.3
     */
    public function test_progress_is_not_inferred(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->redirectHook(project_status_requested::class, static function (project_status_requested $hook) use ($itemid): void {
            // A provider with no percentage reports 0 only when it has one; here it answers nothing for the item.
            unset($hook);
        });
        $this->assertNull(tracking_service::statuses([$itemid])[$itemid] ?? null);
        $this->assertStringContainsString(
            get_string('track:unavailable', 'local_syllabus'),
            tracking_presenter::progress(tracking_service::statuses([$itemid])[$itemid] ?? null)
        );
    }

    /**
     * Only an item admitted is asked: a draft or a sent request never reaches the provider (RN-SOL-17).
     *
     * Criterios: CA-SEG-02.5
     */
    public function test_only_admitted_items_are_asked(): void {
        $asked = [];
        $this->redirectHook(project_status_requested::class, static function (project_status_requested $hook) use (&$asked): void {
            $asked = $hook->get_requestitemids();
        });
        $draft = $this->request_item('10106', 'draft');
        $admitted = $this->request_item('10401', 'admitted');
        tracking_service::statuses([$draft, $admitted]);
        $this->assertSame([$admitted], $asked);
        $this->assertSame([], tracking_service::statuses([$draft]));
    }

    /**
     * No operation lifts a block by hand: the service refuses and the attempt stays in the history.
     *
     * Criterios: CA-SEG-07.3
     */
    public function test_block_is_not_lifted_by_hand(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic', 'reason' => 'Revisar (ficticio)',
            'blocking' => true]);
        foreach ([$this->andres, $this->marta, $this->crea] as $userid) {
            try {
                tracking_service::lift_block($userid, $itemid);
                $this->fail('A block cannot be lifted by hand.');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertTrue(tracking_service::project($this->andres, $itemid)->status->is_blocked());
    }
}
