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

namespace local_syllabus\local\workflow;

use local_syllabus\local\access\policy;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(decision_service::class)]
/**
 * Grouped approval of several identified records in one operation (HU-APR-08, D-059, D-095 a, S17).
 *
 * The engine is the same for every type; these tests exercise it on plan revisions with an adapter that needs no act
 * (the real plans and syllabi always need it, D-016, Q-32: they are left out of any group). The approval of deliveries
 * in a group, with the rubric, is in delivery_review_test. Pablo Herrera is the substitute of 101 and approves what
 * Laura Gómez submitted. Every record is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\workflow\decision_service
 */
final class bulk_approval_test extends \advanced_testcase {
    /** @var string Type of a plan revision. */
    private const TYPE = plan_revision_target::TYPE;

    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Substitute of 101 who decides. */
    private int $pablo;

    /** @var plan_revision_target Adapter without act and with configurable warnings. */
    private plan_revision_target $adapter;

    /**
     * Creates the pilot, the adapter without act and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->preventResetByRollback();
        $this->redirectMessages();
        $this->adapter = new class extends plan_revision_target {
            /** @var array<int, string[]> Warnings raised by revision id. */
            public array $raised = [];

            /** @var bool Whether the act is required. */
            public bool $act = false;

            /**
             * Warnings of the test.
             *
             * @param \stdClass $record Revision.
             * @return array
             */
            public function warnings(\stdClass $record): array {
                return $this->raised[(int) $record->id] ?? [];
            }

            /**
             * Act of the test.
             *
             * @param \stdClass $record Revision.
             * @return bool
             */
            public function requires_act(\stdClass $record): bool {
                return $this->act;
            }
        };
        decision_service::set_test_adapter(self::TYPE, $this->adapter);
    }

    /**
     * Restores the real adapter.
     */
    protected function tearDown(): void {
        decision_service::set_test_adapter(self::TYPE, null);
        parent::tearDown();
    }

    /**
     * Id of a pilot user.
     *
     * @param string $name Pilot name.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * A plan of a unit with one participation, submitted by its lead.
     *
     * @param int $leadid Academic lead who creates and submits it.
     * @param int $unitid Unit.
     * @param int $subjectid Own subject.
     * @param string $code Code of the plan.
     * @return int Pending revision.
     */
    private function submitted_plan(int $leadid, int $unitid, int $subjectid, string $code): int {
        $planid = plan_service::create($leadid, $unitid, [
            'code' => $code,
            'name' => 'Plan ' . $code . ' (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        participation_service::add($leadid, $planid, $subjectid, 1, true);
        $revid = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        decision_service::submit($leadid, self::TYPE, $revid);
        return $revid;
    }

    /**
     * Three pending plans of 101 submitted by Laura Gómez, and Pablo Herrera as the current substitute.
     *
     * @return int[] Pending revisions.
     */
    private function three_plans(): array {
        $adm = (int) $this->pilot['units']['adm']->id;
        $subject = (int) $this->pilot['subjects']['10106']->id;
        $revs = [];
        foreach (['ADM-P2', 'ADM-P3', 'ADM-P4'] as $code) {
            $revs[] = $this->submitted_plan($this->user('laura'), $adm, $subject, $code);
        }
        $pablo = $this->getDataGenerator()->create_user(['firstname' => 'Pablo', 'lastname' => 'Herrera']);
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $pablo->id, 'role' => policy::ROLE_SUBSTITUTE, 'unitid' => $adm,
            'startdate' => '2027-01-01', 'enddate' => '2027-03-31',
        ]);
        $this->pablo = (int) $pablo->id;
        return $revs;
    }

    /**
     * What the decider saw, as the confirmation sends it.
     *
     * @param int $revid Revision.
     * @return array
     */
    private function item(int $revid): array {
        global $DB;
        $rev = $DB->get_record(plan_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion', MUST_EXIST);
        return ['type' => self::TYPE, 'id' => $revid, 'contenthash' => $rev->contenthash, 'lockversion' => (int) $rev->lockversion];
    }

    /**
     * Approves in a group what the confirmation showed: the items are recorded as shown and then confirmed.
     *
     * @param array[] $items As item() gives them.
     * @return array Result of approve_batch().
     */
    private function approve(array $items): array {
        return decision_service::approve_batch($this->pablo, batch_confirmation::issue($this->pablo, $items), $items);
    }

    /**
     * The server keeps the confirmation it showed: a record added to the list, or listed with another version, is left
     * out as not shown; the confirmation is used once and only by its user; nothing is written for a batch that
     * approves nothing (Codex S16-S19, H1).
     *
     * Criterios: CA-APR-08.2, CA-APR-08.3
     */
    public function test_confirmation_bound_to_the_rows_shown(): void {
        global $DB;
        [$first, $second, $third] = $this->three_plans();
        $keys = array_map(fn($id) => decision_service::batch_key(self::TYPE, $id), [$first, $second, $third]);
        $preview = decision_service::batch_preview($this->pablo, [$keys[0], $keys[1]]);
        $this->assertNotSame('', $preview['token']);

        // The third, eligible but never shown, is added to the list; the second travels with another version.
        $changed = $this->item($second);
        $changed['lockversion']++;
        $result = decision_service::approve_batch(
            $this->pablo,
            $preview['token'],
            [$this->item($first), $changed, $this->item($third)]
        );
        $this->assertSame([$keys[0]], array_keys($result['approved']));
        $this->assertSame([$keys[1] => 'notshown', $keys[2] => 'notshown'], $result['excluded']);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $third]));

        // The same confirmation sent again approves nothing.
        try {
            decision_service::approve_batch($this->pablo, $preview['token'], [$this->item($second)]);
            $this->fail('A used confirmation was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('items', $e->errors);
        }
        // Nor one issued to another user, nor an invented one.
        $laura = $this->user('laura');
        $other = batch_confirmation::issue($laura, [$this->item($second)]);
        foreach ([$other, 'invented', ''] as $token) {
            try {
                decision_service::approve_batch($this->pablo, $token, [$this->item($second)]);
                $this->fail('A confirmation not issued to the user was accepted');
            } catch (validation_exception $e) {
                $this->assertArrayHasKey('items', $e->errors);
            }
        }
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $second]));

        // An expired confirmation is not valid either.
        $token = batch_confirmation::issue($this->pablo, [$this->item($second)]);
        $this->mock_clock_with_frozen(\local_syllabus\local\time\institutional_clock::now() + batch_confirmation::TTL + 1);
        try {
            decision_service::approve_batch($this->pablo, $token, [$this->item($second)]);
            $this->fail('An expired confirmation was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('items', $e->errors);
        }

        // A batch where nothing is shown approves nothing and writes no batch row.
        $batches = $DB->count_records(decision_service::BATCHES);
        $result = decision_service::approve_batch(
            $this->pablo,
            batch_confirmation::issue($this->pablo, []),
            [$this->item($second)]
        );
        $this->assertSame(0, $result['batchid']);
        $this->assertSame($batches, $DB->count_records(decision_service::BATCHES));
    }

    /**
     * Three records approved in one operation: three decisions, each with its record, revision and fingerprint, and a
     * common reference to the operation.
     *
     * Criterios: CA-APR-08.1, CA-APR-08.7
     */
    public function test_three_records_three_decisions_one_reference(): void {
        global $DB;
        $revs = $this->three_plans();
        $result = $this->approve(array_map(fn($id) => $this->item($id), $revs));

        $this->assertCount(3, $result['approved']);
        $this->assertSame([], $result['excluded']);
        $batch = $DB->get_record(decision_service::BATCHES, ['id' => $result['batchid']], '*', MUST_EXIST);
        $this->assertSame($this->pablo, (int) $batch->actorid);
        $this->assertSame(3, (int) $batch->requested);
        foreach ($revs as $revid) {
            $key = decision_service::batch_key(self::TYPE, $revid);
            $decision = $DB->get_record(decision_service::TABLE, ['id' => $result['approved'][$key]], '*', MUST_EXIST);
            $rev = $DB->get_record(plan_service::REVISIONS, ['id' => $revid], '*', MUST_EXIST);
            $this->assertSame('approve', $decision->action);
            $this->assertSame($revid, (int) $decision->targetid);
            $this->assertSame($rev->contenthash, $decision->contenthash);
            $this->assertSame((int) $result['batchid'], (int) $decision->batchid);
            $this->assertSame('substitute', $decision->capacity);
            $this->assertNotSame('pending', $rev->status);
        }
        $this->assertTrue($DB->record_exists('local_syllabus_history', [
            'entitytype' => decision_service::BATCH_ENTITY, 'entityid' => $result['batchid'], 'action' => 'batch_approve',
        ]));
    }

    /**
     * A record that is not listed in the confirmation is not approved, even if it was selected before.
     *
     * Criterios: CA-APR-08.2
     */
    public function test_only_listed_records_are_approved(): void {
        global $DB;
        [$first, $second, $third] = $this->three_plans();
        $result = $this->approve([$this->item($first), $this->item($third)]);

        $this->assertCount(2, $result['approved']);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $second]));
        // A listed record without the fingerprint the decider saw is not approved either.
        $item = ['type' => self::TYPE, 'id' => $second, 'contenthash' => '', 'lockversion' => -1];
        $result = $this->approve([$item]);
        $this->assertSame([decision_service::batch_key(self::TYPE, $second) => 'changed'], $result['excluded']);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $second]));
    }

    /**
     * A record that changed or was withdrawn between the selection and the confirmation is left out with its reason;
     * the others are approved and the result details each one.
     *
     * Criterios: CA-APR-08.3, CA-APR-08.7
     */
    public function test_changed_or_withdrawn_record_is_left_out(): void {
        global $DB;
        [$first, $second, $third] = $this->three_plans();
        $items = [$this->item($first), $this->item($second), $this->item($third)];
        // Between the confirmation shown and the confirmation sent: the second changes, the third is withdrawn.
        $DB->set_field(plan_service::REVISIONS, 'lockversion', $items[1]['lockversion'] + 1, ['id' => $second]);
        decision_service::withdraw($this->pablo, self::TYPE, $third, 'Retiro ficticio');

        $result = $this->approve($items);

        $this->assertSame([decision_service::batch_key(self::TYPE, $first)], array_keys($result['approved']));
        $this->assertSame([
            decision_service::batch_key(self::TYPE, $second) => 'changed',
            decision_service::batch_key(self::TYPE, $third) => 'state',
        ], $result['excluded']);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $second]));
        $this->assertSame('draft', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $third]));
    }

    /**
     * A record of a unit where the decider is not lead is denied and not approved; the rest are.
     *
     * Criterios: CA-APR-08.4
     */
    public function test_record_of_another_unit_is_denied(): void {
        global $DB;
        [$first] = $this->three_plans();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $other = $generator->create_unit(['code' => '102', 'unittype' => 'program']);
        $lead = $this->getDataGenerator()->create_user();
        $generator->create_assignment([
            'userid' => $lead->id, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $other->id, 'startdate' => '2026-01-01',
        ]);
        $subject = $generator->create_subject(['unitid' => $other->id, 'name' => 'Asignatura ficticia de 102']);
        $foreign = $this->submitted_plan((int) $lead->id, (int) $other->id, (int) $subject->id, 'OTR-P1');

        $preview = decision_service::batch_preview($this->pablo, [
            decision_service::batch_key(self::TYPE, $first),
            decision_service::batch_key(self::TYPE, $foreign),
        ]);
        $this->assertCount(1, $preview['included']);
        $this->assertSame('denied', $preview['excluded'][decision_service::batch_key(self::TYPE, $foreign)]['reason']);

        $result = $this->approve([$this->item($first), $this->item($foreign)]);
        $this->assertSame('denied', $result['excluded'][decision_service::batch_key(self::TYPE, $foreign)]);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $foreign]));
        $this->assertCount(1, $result['approved']);

        // A foreign record that is no longer pending and one that does not exist give the same answer: the state of
        // other units is not told.
        $DB->set_field(plan_service::REVISIONS, 'status', 'approved', ['id' => $foreign]);
        $missing = decision_service::batch_key(self::TYPE, 999999);
        $preview = decision_service::batch_preview($this->pablo, [decision_service::batch_key(self::TYPE, $foreign), $missing]);
        $this->assertSame('denied', $preview['excluded'][decision_service::batch_key(self::TYPE, $foreign)]['reason']);
        $foreignkey = decision_service::batch_key(self::TYPE, $foreign);
        $this->assertSame($foreignkey, $preview['excluded'][$foreignkey]['label']);
        $this->assertSame('denied', $preview['excluded'][$missing]['reason']);

        // An operation that approves nothing leaves no batch row behind.
        $batches = $DB->count_records('local_syllabus_batch');
        $result = $this->approve([$this->item($foreign)]);
        $this->assertSame(0, $result['batchid']);
        $this->assertSame([], $result['approved']);
        $this->assertSame($batches, $DB->count_records('local_syllabus_batch'));
    }

    /**
     * A record with warnings or that needs the act is left out to be decided one by one; the other is approved.
     *
     * Criterios: CA-APR-08.5, CA-APR-08.6
     */
    public function test_warnings_and_act_are_decided_one_by_one(): void {
        [$first, $second, $third] = $this->three_plans();
        $this->adapter->raised[$second] = ['year' => 'Bibliografía sin año (ficticia)'];
        $keys = array_map(fn($id) => decision_service::batch_key(self::TYPE, $id), [$first, $second, $third]);

        $preview = decision_service::batch_preview($this->pablo, $keys);
        $this->assertSame([$keys[0], $keys[2]], array_column($preview['included'], 'key'));
        $this->assertSame('warnings', $preview['excluded'][$keys[1]]['reason']);

        // The warning appears after the confirmation was shown: checked again under the lock.
        $items = [$this->item($first), $this->item($third)];
        $this->adapter->raised[$third] = ['new' => 'Advertencia nueva (ficticia)'];
        $result = $this->approve($items);
        $this->assertSame([$keys[0]], array_keys($result['approved']));
        $this->assertSame([$keys[2] => 'warnings'], $result['excluded']);

        // Every record that needs the act is left out (D-016).
        $this->adapter->act = true;
        unset($this->adapter->raised[$third]);
        $preview = decision_service::batch_preview($this->pablo, [$keys[2]]);
        $this->assertSame('act', $preview['excluded'][$keys[2]]['reason']);
        $result = $this->approve([$this->item($third)]);
        $this->assertSame([$keys[2] => 'act'], $result['excluded']);
    }

    /**
     * What the decider submitted is decided one by one, with the explicit confirmation of self-approval (RN-APR-03).
     *
     * Criterios: CA-APR-08.7
     */
    public function test_own_submission_is_left_out(): void {
        global $DB;
        [$first] = $this->three_plans();
        $own = $this->submitted_plan(
            $this->pablo,
            (int) $this->pilot['units']['adm']->id,
            (int) $this->pilot['subjects']['10106']->id,
            'ADM-P5'
        );
        $result = $this->approve([$this->item($first), $this->item($own)]);

        $this->assertSame([decision_service::batch_key(self::TYPE, $first)], array_keys($result['approved']));
        $this->assertSame([decision_service::batch_key(self::TYPE, $own) => 'selfapproval'], $result['excluded']);
        $this->assertSame('pending', $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $own]));
    }

    /**
     * The selection is required and bounded.
     *
     * Criterios: CA-APR-08.2
     */
    public function test_selection_required_and_bounded(): void {
        foreach ([[], ['nonsense'], array_map(fn($i) => 'planrev:' . $i, range(1, decision_service::MAX_BATCH + 1))] as $keys) {
            try {
                decision_service::batch_preview($this->user('laura'), $keys);
                $this->fail('A wrong selection was accepted');
            } catch (validation_exception $e) {
                $this->assertArrayHasKey('items', $e->errors);
            }
        }
    }
}
