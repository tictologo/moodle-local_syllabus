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
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\plan_revision_target;
use local_syllabus\privacy\provider;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(plan_service::class)]
#[CoversClass(provider::class)]
/**
 * Tests of the institutional verification of an approved plan (HU-PLA-04) and of the evidence of its decisions in the
 * privacy provider (HU-APR-11).
 *
 * Every unit, plan, act and person is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\plan\plan_service
 * @covers     \local_syllabus\privacy\provider
 */
final class plan_verification_test extends \core_privacy\tests\provider_testcase {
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
        $this->preventResetByRollback();
        $this->redirectMessages();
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
     * Plan ADM-P2 of 101 with 10106, in draft.
     *
     * @return int[] Plan and working revision.
     */
    private function plan(): array {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, (int) $this->pilot['units']['adm']->id, [
            'code' => 'ADM-P2',
            'name' => 'Plan ADM-P2 (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10106']->id, 5, true);
        return [$planid, (int) plan_service::shown_revision(plan_service::get($planid))->id];
    }

    /**
     * Approves a revision with a fictitious act.
     *
     * @param int $revid Revision.
     * @return int Decision of the approval.
     */
    private function approve(int $revid): int {
        global $DB;
        $laura = $this->user('laura');
        decision_service::submit($laura, plan_revision_target::TYPE, $revid);
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($laura)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n% acta ficticia\n");
        $revision = $DB->get_record(plan_service::REVISIONS, ['id' => $revid]);
        return decision_service::approve($laura, plan_revision_target::TYPE, $revid, [
            'contenthash' => $revision->contenthash,
            'lockversion' => (int) $revision->lockversion,
        ], ['actdraftitemid' => $draftid, 'selfapproval' => true]);
    }

    /**
     * Asserts that a call is rejected by validation with a message for a field.
     *
     * @param string $field Field.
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
     * The curriculum manager verifies an approved plan; the academic approval does not change and the state is exposed
     * for the requests. A new approved revision starts the verification again.
     *
     * Criterios: CA-PLA-04.1, CA-PLA-04.3
     */
    public function test_manager_verifies_an_approved_plan(): void {
        global $DB;
        [$planid, $revid] = $this->plan();
        $this->approve($revid);
        $sofia = $this->user('sofia');
        $this->assertSame(plan_service::UNVERIFIED, plan_service::verification_state($planid));

        plan_service::verify($sofia, $planid, plan_service::VERIFIED, '');
        $plan = plan_service::get($planid);
        $this->assertSame(plan_service::VERIFIED, plan_service::verification_state($planid));
        $this->assertEquals($revid, $plan->currentrevid);
        $conditions = ['entitytype' => 'plan', 'entityid' => $planid, 'action' => 'plan_verify'];
        $entry = $DB->get_record('local_syllabus_history', $conditions);
        $this->assertEquals($sofia, $entry->actorid);

        participation_service::add($this->user('laura'), $planid, (int) $this->pilot['subjects']['10401']->id, 1, true);
        $second = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        $this->approve($second);
        $this->assertSame(plan_service::UNVERIFIED, plan_service::verification_state($planid));
    }

    /**
     * Observations need a text, a draft plan is not verified, and the academic lead does not verify while the manager
     * does not approve.
     *
     * Criterios: CA-PLA-04.2, CA-PLA-04.4, CA-PLA-04.5
     */
    public function test_verification_rules(): void {
        [$planid, $revid] = $this->plan();
        $sofia = $this->user('sofia');
        $this->assert_rejected('verification', fn() => plan_service::verify($sofia, $planid, plan_service::VERIFIED, ''));
        $this->approve($revid);
        $this->assert_rejected('note', fn() => plan_service::verify($sofia, $planid, plan_service::OBSERVED, '   '));
        plan_service::verify($sofia, $planid, plan_service::OBSERVED, 'El acto no coincide en el nivel 5 (ficticio)');
        $this->assertSame(plan_service::OBSERVED, plan_service::verification_state($planid));

        try {
            plan_service::verify($this->user('laura'), $planid, plan_service::VERIFIED, '');
            $this->fail('The academic lead does not verify');
        } catch (access_denied_exception $e) {
            $this->assertSame(plan_service::OBSERVED, plan_service::verification_state($planid));
        }
    }

    /**
     * The decisions of the academic lead are exported and survive the deletion of the personal data (D-038).
     *
     * Criterios: CA-APR-11.2, CA-APR-11.3
     */
    public function test_decisions_are_exported_and_kept(): void {
        global $DB;
        [, $revid] = $this->plan();
        $decisionid = $this->approve($revid);
        $laura = $this->user('laura');
        $context = \context_system::instance();

        $this->export_context_data_for_user($laura, $context, 'local_syllabus');
        $decisions = writer::with_context($context)->get_data([get_string('pluginname', 'local_syllabus'), 'decision']);
        $this->assertCount(2, $decisions->records);

        provider::delete_data_for_user(new approved_contextlist(\core_user::get_user($laura), 'local_syllabus', [$context->id]));
        $this->assertSame(2, $DB->count_records(decision_service::TABLE, ['actorid' => $laura]));
        $this->assertNotNull(decision_service::act_file($decisionid));
    }
}
