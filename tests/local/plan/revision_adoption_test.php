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
#[CoversClass(contribution_service::class)]
/**
 * Notice of a new current revision of a common subject, its explicit adoption by a receiving plan and the
 * contribution of that plan to its RAP (HU-PLA-11, HU-PLA-12).
 *
 * Every unit, plan, subject and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\plan\participation_service
 * @covers     \local_syllabus\local\notification\revision_notifier
 * @covers     \local_syllabus\local\plan\contribution_service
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
     * The notice says that the plan keeps the revision it adopted only when it adopted one; a plan that adopted none is
     * told that it can adopt the new one, and the text is in the formal register (N5, AG-31).
     *
     * Criterios: CA-PLA-12.1
     */
    public function test_notice_text_depends_on_the_adopted_revision(): void {
        global $DB;
        [$participationid, , $second] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $subjectid = (int) $this->pilot['subjects']['10401']->id;
        $code = 'ADM-P2';

        $sink = $this->redirectMessages();
        revision_notifier::notify($subjectid, '10401', 'A', 2);
        $messages = array_values(array_filter($sink->get_messages(), fn($m) => (int) $m->useridto === $laura));
        $this->assertCount(1, $messages);
        $this->assertStringContainsString(get_string('notify:newrevision:body', 'local_syllabus', (object) [
            'record' => '10401A r2', 'plan' => $code . ' · Plan ADM-P2 (ficticio)']), $messages[0]->fullmessage);
        $sink->close();

        $DB->set_field(participation_service::TABLE, 'adoptedrevid', 0, ['id' => $participationid]);
        $sink = $this->redirectMessages();
        revision_notifier::notify($subjectid, '10401', 'A', 2);
        $messages = array_values(array_filter($sink->get_messages(), fn($m) => (int) $m->useridto === $laura));
        $this->assertCount(1, $messages);
        $this->assertStringContainsString(get_string('notify:newrevision:bodynone', 'local_syllabus', (object) [
            'record' => '10401A r2', 'plan' => $code . ' · Plan ADM-P2 (ficticio)']), $messages[0]->fullmessage);
        $this->assertStringNotContainsString('keeps the revision', $messages[0]->fullmessage);
        $this->assertGreaterThan(0, $second);
    }

    /**
     * The identification of a common syllabus lists the approved plans of the receiving programmes that include it, and
     * not a draft plan of another unit (AG-19).
     *
     * Criterios: CA-PLA-12.1
     */
    public function test_identification_lists_the_plans_that_include_a_common_subject(): void {
        global $DB;
        [, $first, $second, $planid] = $this->scenario();
        $this->assertSame([], \local_syllabus\local\syllabus\syllabus_service::identification($second)->plans);

        // The plan is approved: its revision becomes the current one.
        $revision = (int) $DB->get_field(plan_service::REVISIONS, 'id', ['planid' => $planid]);
        $DB->set_field(plan_service::TABLE, 'currentrevid', $revision, ['id' => $planid]);
        $plans = \local_syllabus\local\syllabus\syllabus_service::identification($second)->plans;
        $this->assertCount(1, $plans);
        $this->assertSame('ADM-P2', reset($plans)->code);
        $this->assertGreaterThan(0, $first);

        // A participation that exists only in a draft (no entry in the current revision) is not listed.
        $DB->delete_records('local_syllabus_plan_entry', ['planrevid' => $revision]);
        $this->assertSame([], \local_syllabus\local\syllabus\syllabus_service::identification($second)->plans);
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
     * The lead of the receiving plan relates an objective of the adopted revision with a RAP of the programme and
     * confirms it; the matrix derives from it. RAP of another unit, the lead of the department, the text of the
     * objective and a historic plan are rejected; a new adoption proposes again what still applies.
     *
     * Criterios: CA-PLA-11.1, CA-PLA-11.2, CA-PLA-11.3, CA-PLA-11.4, CA-PLA-11.5, CA-PLA-11.6
     */
    public function test_contribution_to_the_rap_of_the_receiving_plan(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        [$participationid, $first, $second, $planid] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $andres = (int) $this->pilot['users']['andres']->id;
        $objective = (int) $DB->insert_record(\local_syllabus\local\syllabus\item_service::TABLE, (object) [
            'revid' => $first, 'kind' => 'objective', 'logicalkey' => \core\uuid::generate(), 'title' => 'O1 (ficticio)',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply', 'parentid' => 0, 'sortorder' => 1,
            'essential' => 0, 'catalogitemid' => 0, 'timecreated' => 0,
        ]);
        $rap = (int) $generator->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id)->id;
        $foreign = (int) $generator->create_outcome('rap', 'RAP-9', (int) $this->pilot['units']['cba']->id)->id;

        $relate = fn(int $userid, array $raps) => contribution_service::relate($userid, $participationid, $objective, $raps);
        $this->assert_rejected_on('raprevids', fn() => $relate($laura, [$foreign]));
        $this->assert_denied(fn() => contribution_service::relate($andres, $participationid, $objective, [$rap]));
        contribution_service::relate($laura, $participationid, $objective, [$rap]);
        $this->assertSame([], contribution_service::matrix($laura, $planid, true));
        $this->assertSame(1, contribution_service::confirm($laura, $participationid));
        $this->assertSame(['RAP-3' => ['10401']], contribution_service::matrix($laura, $planid, true));
        // The official matrix follows only the approved revision of the plan (D-086 c).
        $this->assertSame([], contribution_service::matrix($laura, $planid));
        $DB->set_field(plan_service::REVISIONS, 'status', plan_service::APPROVED, ['planid' => $planid]);
        $this->assertSame(['RAP-3' => ['10401']], contribution_service::matrix($laura, $planid));
        $this->assertSame([], contribution_service::matrix($laura, $planid, true));
        $DB->set_field(plan_service::REVISIONS, 'status', plan_service::DRAFT, ['planid' => $planid]);
        $this->assert_denied(fn() => \local_syllabus\local\syllabus\item_service::update($laura, $objective, ['title' => 'Otro']));

        // Adopting r2 proposes again the contribution whose objective is still there; it is not confirmed.
        $DB->insert_record(\local_syllabus\local\syllabus\item_service::TABLE, (object) [
            'revid' => $second, 'kind' => 'objective',
            'logicalkey' => $DB->get_field(\local_syllabus\local\syllabus\item_service::TABLE, 'logicalkey', ['id' => $objective]),
            'title' => 'O1 (ficticio)', 'objectivetype' => 'essential', 'cognitivelevel' => 'apply', 'parentid' => 0,
            'sortorder' => 1, 'essential' => 0, 'catalogitemid' => 0, 'timecreated' => 0,
        ]);
        participation_service::adopt($laura, $participationid, $second);
        $this->assertSame(1, $DB->count_records(contribution_service::TABLE, [
            'participationid' => $participationid, 'syllabusrevid' => $second, 'status' => contribution_service::PROPOSED,
        ]));
        $this->assertSame([], contribution_service::matrix($laura, $planid, true));

        $DB->set_field(plan_service::TABLE, 'classification', plan_service::HISTORIC, ['id' => $planid]);
        $this->assert_denied(fn() => contribution_service::confirm($laura, $participationid));
    }

    /**
     * The page of the contribution reads the objectives of the adopted revision with the state of each relation;
     * a user who may not read the plan is denied.
     *
     * Criterios: CA-PLA-11.1, CA-PLA-11.4
     */
    public function test_reading_of_the_contribution_of_a_participation(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        [$participationid, $first] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $objective = (int) $DB->insert_record(\local_syllabus\local\syllabus\item_service::TABLE, (object) [
            'revid' => $first, 'kind' => 'objective', 'logicalkey' => \core\uuid::generate(), 'title' => 'O1 (ficticio)',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply', 'parentid' => 0, 'sortorder' => 1,
            'essential' => 0, 'catalogitemid' => 0, 'timecreated' => 0,
        ]);
        $rap = (int) $generator->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id)->id;
        contribution_service::relate($laura, $participationid, $objective, [$rap]);

        $data = contribution_service::for_participation($laura, $participationid);
        $this->assertEquals($first, $data['revision']->id);
        $this->assertSame([$rap => contribution_service::PROPOSED], $data['objectives'][$objective]->raps);
        $this->assertSame(1, $data['pending']);
        contribution_service::confirm($laura, $participationid);
        $data = contribution_service::for_participation($laura, $participationid);
        $this->assertSame([$rap => contribution_service::CONFIRMED], $data['objectives'][$objective]->raps);
        $this->assertSame(0, $data['pending']);

        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => contribution_service::for_participation($stranger, $participationid));
        $this->assert_denied(fn() => contribution_service::for_participation($laura, 999999));
    }

    /**
     * Adds an objective to a revision directly, as the other tests of this class do.
     *
     * @param int $revid Revision.
     * @param string $title Title.
     * @return int Objective.
     */
    private function objective(int $revid, string $title): int {
        global $DB;
        return (int) $DB->insert_record(\local_syllabus\local\syllabus\item_service::TABLE, (object) [
            'revid' => $revid, 'kind' => 'objective', 'logicalkey' => \core\uuid::generate(), 'title' => $title,
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply', 'parentid' => 0, 'sortorder' => 1,
            'essential' => 0, 'catalogitemid' => 0, 'timecreated' => 0,
        ]);
    }

    /**
     * The form of the contribution is saved whole or not at all, and the confirmation carries the set reviewed: a set
     * changed meanwhile is not confirmed (review of S7 and S8, finding 4).
     *
     * Criterios: CA-PLA-11.2, CA-PLA-11.4
     */
    public function test_contribution_form_is_atomic_and_confirmation_is_of_what_was_seen(): void {
        global $DB;
        [$participationid, $first] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $one = $this->objective($first, 'O1 (ficticio)');
        $two = $this->objective($first, 'O2 (ficticio)');
        $rap = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')
            ->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id)->id;
        $foreign = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')
            ->create_outcome('rap', 'RAP-9', (int) $this->pilot['units']['cba']->id)->id;

        $this->assert_rejected_on('raprevids', fn() => contribution_service::relate_all(
            $laura,
            $participationid,
            [$one => [$rap], $two => [$foreign]]
        ));
        $this->assertSame(0, $DB->count_records(contribution_service::TABLE, ['participationid' => $participationid]));
        $this->assert_rejected_on('objectiveid', fn() => contribution_service::relate_all(
            $laura,
            $participationid,
            [$one => [$rap], $two + 1000 => [$rap]]
        ));
        $this->assertSame(0, $DB->count_records(contribution_service::TABLE, ['participationid' => $participationid]));

        contribution_service::relate_all($laura, $participationid, [$one => [$rap]]);
        $seen = contribution_service::proposed_token($participationid, $first);
        contribution_service::relate_all($laura, $participationid, [$two => [$rap]]);
        $this->assert_rejected_on('confirm', fn() => contribution_service::confirm($laura, $participationid, $seen));
        $this->assertSame(0, $DB->count_records(contribution_service::TABLE, ['status' => contribution_service::CONFIRMED]));
        $now = contribution_service::proposed_token($participationid, $first);
        $this->assertSame(2, contribution_service::confirm($laura, $participationid, $now));
    }

    /**
     * A participation kept only by a superseded revision of the plan is history: it takes no adoption, no notice and
     * no place in the matrix (review of S7 and S8, finding 5; D-085 i, D-086 c).
     *
     * Criterios: CA-PLA-11.5, CA-PLA-12.1
     */
    public function test_participation_of_a_superseded_plan_revision_is_history(): void {
        global $DB;
        [$participationid, $first, $second, $planid] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $subjectid = (int) $this->pilot['subjects']['10401']->id;
        $objective = $this->objective($first, 'O1 (ficticio)');
        $rap = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')
            ->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id)->id;
        contribution_service::relate($laura, $participationid, $objective, [$rap]);
        contribution_service::confirm($laura, $participationid);
        $this->assertArrayHasKey($participationid, participation_service::behind($subjectid));
        $this->assertNotSame([], contribution_service::matrix($laura, $planid, true));

        $planrevs = $DB->get_fieldset_select(
            participation_service::ENTRIES,
            'planrevid',
            'participationid = ?',
            [$participationid]
        );
        [$insql, $params] = $DB->get_in_or_equal($planrevs);
        $DB->set_field_select('local_syllabus_plan_rev', 'status', 'superseded', "id {$insql}", $params);
        $this->assertFalse(participation_service::is_applicable($participationid));
        $this->assertArrayNotHasKey($participationid, participation_service::behind($subjectid));
        $this->assertSame([], contribution_service::matrix($laura, $planid, true));
        $this->assert_rejected(fn() => participation_service::adopt($laura, $participationid, $second));
    }

    /**
     * Asserts that a call is rejected by validation on a field.
     *
     * @param string $field Field.
     * @param callable $call Call.
     */
    private function assert_rejected_on(string $field, callable $call): void {
        try {
            $call();
            $this->fail('Expected a validation_exception');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey($field, $e->errors);
        }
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

    /**
     * The articulation matrix lists every approved RAP of the programme, also one without contribution, which keeps an
     * empty list; a RAP of another unit never appears (D-093 g).
     *
     * Criterios: CA-PLA-11.2
     */
    public function test_matrix_shows_rap_without_contribution(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        [$participationid, $first, , $planid] = $this->scenario();
        $laura = (int) $this->pilot['users']['laura']->id;
        $objective = (int) $DB->insert_record(\local_syllabus\local\syllabus\item_service::TABLE, (object) [
            'revid' => $first, 'kind' => 'objective', 'logicalkey' => \core\uuid::generate(), 'title' => 'O1 (ficticio)',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply', 'parentid' => 0, 'sortorder' => 1,
            'essential' => 0, 'catalogitemid' => 0, 'timecreated' => 0,
        ]);
        $rap = (int) $generator->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id)->id;
        $generator->create_outcome('rap', 'RAP-12', (int) $this->pilot['units']['adm']->id);
        $generator->create_outcome('rap', 'RAP-9', (int) $this->pilot['units']['cba']->id);
        $matrix = contribution_service::articulation($laura, $planid);
        $this->assertSame([], $matrix['RAP-3']);
        $this->assertSame([], $matrix['RAP-12']);
        $this->assertArrayNotHasKey('RAP-9', $matrix);
        // Natural order of the codes: RAP-3 before RAP-12.
        $codes = array_keys($matrix);
        $this->assertLessThan(array_search('RAP-12', $codes, true), array_search('RAP-3', $codes, true));

        contribution_service::relate($laura, $participationid, $objective, [$rap]);
        contribution_service::confirm($laura, $participationid);
        $DB->set_field(plan_service::REVISIONS, 'status', plan_service::APPROVED, ['planid' => $planid]);
        $matrix = contribution_service::articulation($laura, $planid);
        $this->assertSame(['10401'], $matrix['RAP-3']);
        $this->assertSame([], $matrix['RAP-12']);
    }
}
