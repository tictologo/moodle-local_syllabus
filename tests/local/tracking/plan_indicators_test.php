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

use local_syllabus\hook\project_status_requested;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\plan\participation_service;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(plan_indicators::class)]
/**
 * Tests of the preparation and the virtualisation of the subjects of a plan and of its indicators (HU-PLA-14; S13).
 *
 * The plan PADM of 101 takes its own 10106 and the common 10401; the historic plan PADM-H takes 10401 too.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\plan_indicators
 */
final class plan_indicators_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /** @var int Programme 101. */
    private int $adm;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
        $this->adm = (int) $this->pilot['units']['adm']->id;
        $this->add_to_plan($this->planid, '10106', 2);
    }

    /**
     * Adds a subject to the approved revision of a plan.
     *
     * @param int $planid Plan.
     * @param string $code Subject code.
     * @param int $level Level.
     * @return int Participation.
     */
    private function add_to_plan(int $planid, string $code, int $level): int {
        global $DB;
        $plan = $DB->get_record('local_syllabus_plan', ['id' => $planid], '*', MUST_EXIST);
        $subject = $this->pilot['subjects'][$code];
        $participation = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $planid,
            'subjectid' => $subject->id, 'adoptedrevid' => 0, 'timecreated' => time()]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $plan->currentrevid,
            'participationid' => $participation, 'planlevel' => $level, 'mandatory' => 1]);
        return $participation;
    }

    /**
     * Indicators of a plan.
     *
     * @param int $planid Plan.
     * @return \stdClass
     */
    private function indicators(int $planid): \stdClass {
        global $DB;
        $plan = $DB->get_record('local_syllabus_plan', ['id' => $planid], '*', MUST_EXIST);
        $entries = participation_service::entries((int) $plan->currentrevid, (int) $plan->unitid);
        return plan_indicators::for_entries($plan, $entries);
    }

    /**
     * Preparation and virtualisation are two independent indicators of each subject.
     *
     * Criterios: CA-PLA-14.1
     */
    public function test_two_separate_indicators(): void {
        $item = $this->request_item('10106', 'admitted', ['context' => $this->add_to_plan($this->planid, '10402', 3)]);
        $this->simulate($item, 'mediation', 40);
        $result = $this->indicators($this->planid);

        $row = $result->rows[(int) $this->pilot['subjects']['10106']->id];
        $this->assertTrue($row->hascurrent);
        $this->assertSame(tracking_service::STAGE_PROCESS, $row->stage);
        $this->assertSame('mediation', $row->status->state);
        // A subject without project: the preparation is shown and the virtualisation is «no project», not «not available».
        $other = $result->rows[(int) $this->pilot['subjects']['10402']->id];
        $this->assertTrue($other->hascurrent);
        $this->assertNull($other->item);
        $this->assertSame(tracking_service::STAGE_NONE, $other->stage);
    }

    /**
     * 10401 has two projects and two curricular versions and counts once in the denominator and once as virtualised.
     *
     * Criterios: CA-PLA-14.2
     */
    public function test_unique_subjects_count_once(): void {
        global $DB;
        $first = $this->request_item('10401', 'admitted', ['code' => '10401A', 'context' => $this->participationid]);
        $this->simulate($first, 'delivered', 100);
        $DB->set_field('local_syllabus_request_item', 'admissibility', 'closed', ['id' => $first]);
        $b = $this->revision('10401', 'B', 1, 'current');
        $this->set_current('10401', $b);
        $second = $this->request_item('10401', 'admitted', ['code' => '10401B', 'context' => $this->participationid]);
        $this->simulate($second, 'delivered', 100);

        $result = $this->indicators($this->planid);
        $this->assertSame(2, $result->unique, 'The two subjects of the plan: 10401 counts once.');
        $this->assertSame(1, $result->virtualised);
        $this->assertSame(2, $result->syllabi);
        // The latest project is the one shown.
        $this->assertSame($second, (int) $result->rows[(int) $this->pilot['subjects']['10401']->id]->item->id);
    }

    /**
     * Each plan has its own count: a common subject counts only in the plans that are a context of use of its project;
     * an own subject counts in its plan. The Código SUI never groups nor counts.
     *
     * Criterios: CA-PLA-14.3, CA-PLA-14.8
     */
    public function test_each_plan_has_its_own_count(): void {
        global $DB;
        $historic = $this->plan_with_subject('PADM-H', $this->adm, '10401', 'historic');
        $item = $this->request_item('10401', 'admitted', ['context' => $this->participationid]);
        $this->simulate($item, 'delivered', 100);
        $own = $this->request_item('10106', 'admitted');
        $this->simulate($own, 'delivered', 100);

        $current = $this->indicators($this->planid);
        $old = $this->indicators($historic['plan']);
        $this->assertSame(2, $current->virtualised, '10401 is a context of PADM and 10106 is its own.');
        $this->assertSame(0, $old->virtualised, 'PADM-H is not a context of use of the project of 10401.');
        $this->assertSame(1, $old->unique);
        // The state is still shown, read only, in the plan that is not a context.
        $this->assertSame('delivered', $old->rows[(int) $this->pilot['subjects']['10401']->id]->status->state);

        // Two subjects with the same Código SUI are two subjects.
        $DB->set_field('local_syllabus_subject', 'institutionalcode', 'CBA 401', ['id' => $this->pilot['subjects']['10106']->id]);
        $this->assertSame(2, $this->indicators($this->planid)->unique);
    }

    /**
     * Without an answer of the provider the virtualisation is «not available» and never «not virtualised», and the
     * preparation keeps working.
     *
     * Criterios: CA-PLA-14.5
     */
    public function test_provider_without_answer(): void {
        $item = $this->request_item('10401', 'admitted', ['context' => $this->participationid]);
        $this->simulate($item, 'delivered', 100);
        $this->redirectHook(project_status_requested::class, static function (): void {
            throw new \RuntimeException('Virtualización no responde');
        });
        $result = $this->indicators($this->planid);
        $row = $result->rows[(int) $this->pilot['subjects']['10401']->id];
        $this->assertNull($row->status);
        $this->assertSame(tracking_service::STAGE_UNAVAILABLE, $row->stage);
        $this->assertTrue($row->hascurrent, 'The preparation does not depend on the provider.');
        $this->assertSame(1, $result->unavailable);
        $this->assertSame(0, $result->virtualised);
        $this->assertDebuggingCalled();
    }

    /**
     * Preparation: a current syllabus and an approved delivery on it.
     *
     * Criterios: CA-PLA-14.1
     */
    public function test_preparation_of_the_subject(): void {
        global $DB;
        $subjectid = (int) $this->pilot['subjects']['10401']->id;
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $this->assertFalse($this->indicators($this->planid)->rows[$subjectid]->hasinputs);
        $DB->set_field('local_syllabus_delivery', 'status', 'approved', ['id' => $this->pilot['deliveries']['10401']->id]);
        $result = $this->indicators($this->planid);
        $this->assertTrue($result->rows[$subjectid]->hasinputs);
        $this->assertSame(1, $result->deliveries);
        $this->assertSame($revid, (int) $DB->get_field('local_syllabus_delivery', 'syllabusrevid', ['subjectid' => $subjectid]));
    }

    /**
     * The plan has no action to assign priority nor to reserve a turn of virtualisation, and the plan is read by scope.
     *
     * Criterios: CA-PLA-14.6, CA-PLA-14.7
     */
    public function test_no_priority_and_scope(): void {
        foreach (action::all() as $name) {
            $this->assertDoesNotMatchRegularExpression('/priority|turn|queue/', $name);
        }
        $plan = target::plan($this->planid);
        // A supervisor of another unit is denied, CREA reception reads the plan (D-002).
        $this->assertFalse(permission_service::check($this->marta, action::PLAN_VIEW, $plan)->allowed);
        $this->assertTrue(permission_service::check($this->crea, action::PLAN_VIEW, $plan)->allowed);
        $this->assertTrue(permission_service::check($this->laura, action::PLAN_VIEW, $plan)->allowed);
    }
}
