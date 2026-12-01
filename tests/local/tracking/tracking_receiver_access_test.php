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

use local_syllabus\local\access\action;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(tracking_service::class)]
/**
 * Tests of the reading of the common subjects by the receiving programme (HU-SEG-04, CA-SEG-07.2; S13).
 *
 * 10401 belongs to the department 104 and is taken by the plan PADM of the programme 101; 10402, also of 104, is taken
 * by no plan of 101 (D-012, RN-SEG-24).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\tracking_service
 */
final class tracking_receiver_access_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /** @var int Programme 101. */
    private int $adm;

    /** @var int Project of 10401 in mediation at 40 %. */
    private int $itemid;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
        $this->adm = (int) $this->pilot['units']['adm']->id;
        $this->itemid = $this->request_item('10401', 'admitted', ['context' => $this->participationid]);
        $this->simulate($this->itemid, 'mediation', 40);
    }

    /**
     * The responsible of the programme sees the common subject its plan takes, with the owner unit, state, percentage
     * and the label «Simulated»; the one no plan takes does not appear.
     *
     * Criterios: CA-SEG-04.1, CA-SEG-04.3
     */
    public function test_common_subjects_in_reading(): void {
        $this->request_item('10402', 'admitted');
        $rows = tracking_service::received_rows($this->laura, $this->adm);
        $this->assertSame(['10401'], array_column($rows, 'code'));
        $this->assertSame('104', $rows[0]->unitcode);
        $this->assertSame(tracking_service::STAGE_PROCESS, $rows[0]->stage);
        $this->assertSame('mediation', $rows[0]->status->state);
        $this->assertSame(40, $rows[0]->status->progress);
        $html = \local_syllabus\output\tracking_presenter::state($rows[0]->status)
            . \local_syllabus\output\tracking_presenter::progress($rows[0]->status);
        $this->assertStringContainsString(get_string('track:simulated', 'local_syllabus'), $html);

        // The supervisor of the programme reads the same (RN-SEG-24); its own subjects are the owner's list.
        $this->assertSame(['10401'], array_column(tracking_service::received_rows($this->marta_of_adm(), $this->adm), 'code'));
        $own = array_column(tracking_service::unit_rows($this->laura, $this->adm), 'code');
        $this->assertSame(['10106'], $own);
    }

    /**
     * Supervisor of the programme 101, created for the test.
     *
     * @return int User.
     */
    private function marta_of_adm(): int {
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $user->id, 'role' => 'supervisor', 'unitid' => $this->adm, 'startdate' => '2026-01-01']);
        return (int) $user->id;
    }

    /**
     * The page of the project of a common subject has only the reading of the receiver; a subject that no plan of the
     * programme takes is denied by direct address, and so is a draft of the owner.
     *
     * Criterios: CA-SEG-04.3, CA-SEG-04.4, CA-SEG-07.2
     */
    public function test_project_of_a_common_subject(): void {
        simulated_provider::add_novelty($this->operator, $this->itemid, ['elementtype' => 'topic',
            'reason' => 'Detalle que el receptor no ve (ficticio)', 'blocking' => true]);
        $data = tracking_service::project($this->laura, $this->itemid, $this->adm);
        $this->assertFalse($data->owner);
        $this->assertTrue($data->status->is_blocked(), 'The receiver sees that the project is blocked.');
        foreach (['revisions', 'contexts', 'projects', 'observations', 'findings', 'history'] as $detail) {
            $this->assertObjectNotHasProperty($detail, $data);
        }

        $other = $this->request_item('10402', 'admitted');
        $this->simulate($other, 'started', 10);
        $this->assert_denied(fn() => tracking_service::project($this->laura, $other, $this->adm));
        // By the address of the owner unit, 101 is not the owner: denied.
        $this->assert_denied(fn() => tracking_service::project($this->laura, $this->itemid));
        // A draft of the owner is never read by a receiver.
        $draft = $this->request_item('10401', 'draft', ['suffix' => 'd']);
        $this->assert_denied(fn() => tracking_service::project($this->laura, $draft, $this->adm));
        // The draft does not replace the project in the list of the receiver.
        $row = tracking_service::received_rows($this->laura, $this->adm)[0];
        $this->assertSame($this->itemid, (int) $row->item->id);
    }

    /**
     * The receiver does not observe, edit the request, change the state or create a block.
     *
     * Criterios: CA-SEG-04.2
     */
    public function test_receiver_has_no_actions(): void {
        $this->assert_denied(fn() => observation_service::add($this->laura, $this->itemid, 'Intento (ficticio).'));
        $this->assert_denied(
            fn() => simulated_provider::set_state($this->laura, $this->itemid, ['state' => 'delivered', 'progress' => 100])
        );
        $this->assert_denied(fn() => simulated_provider::add_novelty($this->laura, $this->itemid, ['elementtype' => 'topic',
            'reason' => 'Intento (ficticio)', 'blocking' => true]));
        $requestid = (int) $GLOBALS['DB']->get_field('local_syllabus_request_item', 'requestid', ['id' => $this->itemid]);
        $this->assert_denied(fn() => \local_syllabus\local\request\request_service::update(
            $this->laura,
            $requestid,
            ['description' => 'Cambio (ficticio)'],
            0
        ));
        $this->assertSame('mediation', tracking_service::statuses([$this->itemid])[$this->itemid]->state);
    }

    /**
     * The collaborators, CREA reception and the supervisor of another unit do not read through the receiver route.
     *
     * Criterios: CA-SEG-04.3, CA-SEG-01.5
     */
    public function test_receiver_route_scope(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $this->assert_denied(fn() => tracking_service::received_rows($this->julian, $this->adm));
        $this->assert_denied(fn() => tracking_service::received_rows($this->crea, $this->adm));
        $this->assert_denied(fn() => tracking_service::received_rows($this->marta, $this->adm));
        $this->assert_denied(fn() => tracking_service::project($this->marta, $this->itemid, $this->adm));
        $this->assert_denied(fn() => tracking_service::received_rows($this->laura, $cba));
        // The owner unit's own supervisor keeps reading (not through the receiver route).
        $this->assertSame($this->itemid, (int) tracking_service::project($this->marta, $this->itemid)->item->id);
        $this->assertContains(action::TRACKING_VIEW_RECEIVED, action::all());
    }
}
