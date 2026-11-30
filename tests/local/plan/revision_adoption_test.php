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
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\notification\revision_notifier;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(participation_service::class)]
#[CoversClass(revision_notifier::class)]
/**
 * Notice of a new current revision of a common subject and its explicit adoption by a receiving plan (HU-PLA-12).
 *
 * Every unit, plan, subject and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\plan\participation_service
 * @covers     \local_syllabus\local\notification\revision_notifier
 */
final class revision_adoption_test extends \advanced_testcase {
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
     * 10401 with a current revision r1, adopted by plan ADM-P2 of 101; then the department approves r2.
     *
     * @return array Participation, first and second revisions and plan.
     */
    private function scenario(): array {
        global $DB;
        $laura = (int) $this->pilot['users']['laura']->id;
        $subjectid = (int) $this->pilot['subjects']['10401']->id;
        $first = (int) $this->pilot['revisions']['10401']->id;
        $syllabusid = (int) $DB->get_field('local_syllabus_syllabus_rev', 'syllabusid', ['id' => $first]);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'current', ['id' => $first]);
        $DB->set_field('local_syllabus_syllabus', 'currentrevid', $first, ['id' => $syllabusid]);
        $planid = plan_service::create($laura, (int) $this->pilot['units']['adm']->id, [
            'code' => 'ADM-P2',
            'name' => 'Plan ADM-P2 (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        $participationid = participation_service::add($laura, $planid, $subjectid, 1, true);
        $this->assertEquals($first, $DB->get_field(participation_service::TABLE, 'adoptedrevid', ['id' => $participationid]));

        $second = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_syllabus_revision([
            'subjectid' => $subjectid, 'revnum' => 2, 'status' => 'current', 'classification' => 'formal',
        ])->id;
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'historic', ['id' => $first]);
        return [$participationid, $first, $second, $planid];
    }

    /**
     * The approval of r2 notifies the lead of the receiving plan and the plan keeps r1 until its lead adopts r2;
     * the adoption is recorded with who, when and the previous revision. The event carries subject and revision.
     *
     * Criterios: CA-PLA-12.1, CA-PLA-12.2, CA-PLA-12.7
     */
    public function test_notice_and_explicit_adoption(): void {
        global $DB;
        [$participationid, $first, $second] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $sink = $this->redirectMessages();
        $event = \local_syllabus\event\syllabus_revision_approved::create_from_revision(
            (new syllabus_revision_target())->load($second),
            0,
            (int) $this->pilot['users']['andres']->id
        );
        $this->assertEquals((int) $this->pilot['subjects']['10401']->id, $event->other['subjectid']);
        $this->assertEquals($second, $event->objectid);
        $event->trigger();
        $messages = array_values(array_filter($sink->get_messages(), fn($m) => (int) $m->useridto === $laura));
        $this->assertCount(1, $messages);
        $this->assertSame(dispatcher::PROVIDER_NEWREVISION, $messages[0]->eventtype);
        $this->assertEquals($first, $DB->get_field(participation_service::TABLE, 'adoptedrevid', ['id' => $participationid]));

        participation_service::adopt($laura, $participationid, $second);
        $participation = $DB->get_record(participation_service::TABLE, ['id' => $participationid]);
        $this->assertEquals($second, $participation->adoptedrevid);
        $this->assertEquals($laura, $participation->adoptedby);
        $this->assertEquals(\local_syllabus\local\time\institutional_clock::now(), $participation->timeadopted);
        $entry = $DB->get_record('local_syllabus_history', ['action' => 'participation_adopt'], '*', MUST_EXIST);
        $details = json_decode($entry->details);
        $this->assertEquals([$first, $second], [$details->from, $details->to]);
        $this->assertSame([], participation_service::behind((int) $this->pilot['subjects']['10401']->id));
    }

    /**
     * Only the current revision is adopted, not twice, never in a historic plan nor by the lead of the department;
     * a plan in transition adopts.
     *
     * Criterios: CA-PLA-12.4, CA-PLA-12.5, CA-PLA-12.6
     */
    public function test_adoption_rules(): void {
        global $DB;
        [$participationid, $first, $second, $planid] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $andres = (int) $this->pilot['users']['andres']->id;
        $this->assert_rejected(fn() => participation_service::adopt($laura, $participationid, $first));
        $this->assert_denied(fn() => participation_service::adopt($andres, $participationid, $second));

        $DB->set_field(plan_service::TABLE, 'classification', plan_service::TRANSITION, ['id' => $planid]);
        participation_service::adopt($laura, $participationid, $second);
        $this->assert_rejected(fn() => participation_service::adopt($laura, $participationid, $second));

        $DB->set_field(plan_service::TABLE, 'classification', plan_service::HISTORIC, ['id' => $planid]);
        $this->assert_denied(fn() => participation_service::adopt($laura, $participationid, $second));
    }

    /**
     * Asserts that a call is rejected by validation.
     *
     * @param callable $call Call.
     */
    private function assert_rejected(callable $call): void {
        try {
            $call();
            $this->fail('Expected a validation_exception');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('revid', $e->errors);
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
}
