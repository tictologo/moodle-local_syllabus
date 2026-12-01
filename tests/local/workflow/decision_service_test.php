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

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(decision_service::class)]
#[CoversClass(plan_revision_target::class)]
#[CoversClass(hasher::class)]
#[CoversClass(file_access::class)]
/**
 * Tests of the common engine of decisions on revisions of study plans (HU-APR-01 to 07, 09 to 12; HU-PLA-03, 04, 16).
 *
 * Every unit, plan, subject, act and person is fictitious (D-005). The clock is frozen on 2027-01-10 12:00:00
 * America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\workflow\decision_service
 * @covers     \local_syllabus\local\workflow\plan_revision_target
 * @covers     \local_syllabus\local\workflow\hasher
 * @covers     \local_syllabus\local\workflow\file_access
 */
final class decision_service_test extends \advanced_testcase {
    /** @var string Type of a plan revision. */
    private const TYPE = plan_revision_target::TYPE;

    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var \core\clock Frozen clock. */
    private $clock;

    /** @var \phpunit_message_sink Messages sent. */
    private $messages;

    /**
     * Creates the pilot with its catalogues and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->clock = $this->mock_clock_with_frozen($this->bogota('2027-01-10 12:00:00'));
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->preventResetByRollback();
        $this->messages = $this->redirectMessages();
    }

    /**
     * Restores the real adapters.
     */
    protected function tearDown(): void {
        decision_service::set_test_adapter(self::TYPE, null);
        parent::tearDown();
    }

    /**
     * Instant of a local time in America/Bogota.
     *
     * @param string $time Y-m-d H:i:s.
     * @return int
     */
    private function bogota(string $time): int {
        return (new \DateTimeImmutable($time, new \DateTimeZone('America/Bogota')))->getTimestamp();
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
     * Plan ADM-P2 of 101 in draft with 10106 (own) and 10401 (common).
     *
     * @return int[] Plan and its working revision.
     */
    private function plan(): array {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), [
            'code' => 'ADM-P2',
            'name' => 'Plan ADM-P2 (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10106']->id, 5, true);
        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10401']->id, 1, true);
        return [$planid, (int) plan_service::shown_revision(plan_service::get($planid))->id];
    }

    /**
     * A plan submitted by Laura Gómez.
     *
     * @return int[] Plan and its pending revision.
     */
    private function submitted(): array {
        [$planid, $revid] = $this->plan();
        decision_service::submit($this->user('laura'), self::TYPE, $revid);
        return [$planid, $revid];
    }

    /**
     * What the decider saw: fingerprint and version of the record now.
     *
     * @param int $revid Revision.
     * @return array
     */
    private function seen(int $revid): array {
        global $DB;
        $revision = $DB->get_record(plan_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion', MUST_EXIST);
        return ['contenthash' => $revision->contenthash, 'lockversion' => (int) $revision->lockversion];
    }

    /**
     * A file in the draft area of a user.
     *
     * @param int $userid User.
     * @param string $filename Name.
     * @param string $content Content.
     * @return int Draft item id.
     */
    private function draft(int $userid, string $filename = 'acta-ficticia.pdf', string $content = "%PDF-1.4\n%ficticia\n"): int {
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => $filename,
        ], $content);
        return $draftid;
    }

    /**
     * Approval options with an act and the confirmation of self-approval.
     *
     * @param int $userid Decider.
     * @param array $override Options to change.
     * @return array
     */
    private function options(int $userid, array $override = []): array {
        return $override + ['actdraftitemid' => $this->draft($userid), 'selfapproval' => true, 'acknowledged' => []];
    }

    /**
     * Approves as a user with an act, on what the user saw now unless told otherwise.
     *
     * @param int $userid Decider.
     * @param int $revid Revision.
     * @param array|null $seen What the decider saw; null for the record now.
     * @param array $override Options to change.
     * @return int Decision.
     */
    private function approve_as(int $userid, int $revid, ?array $seen = null, array $override = []): int {
        $options = $this->options($userid, $override);
        return decision_service::approve($userid, self::TYPE, $revid, $seen ?? $this->seen($revid), $options);
    }

    /**
     * Returns as a user with observations, on what the user saw now unless told otherwise.
     *
     * @param int $userid Decider.
     * @param int $revid Revision.
     * @param string $text Observations.
     * @param array|null $seen What the decider saw; null for the record now.
     * @return int Decision.
     */
    private function return_as(int $userid, int $revid, string $text, ?array $seen = null): int {
        return decision_service::send_back($userid, self::TYPE, $revid, $text, $seen ?? $this->seen($revid));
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
     * Status of a revision.
     *
     * @param int $revid Revision.
     * @return string
     */
    private function revision_status(int $revid): string {
        global $DB;
        return (string) $DB->get_field(plan_service::REVISIONS, 'status', ['id' => $revid]);
    }

    /**
     * Number of decision rows of a revision.
     *
     * @param int $revid Revision.
     * @return int
     */
    private function decisions(int $revid): int {
        return count(decision_service::decisions(self::TYPE, $revid));
    }

    /**
     * Registers a substitute of Laura Gómez in 101.
     *
     * @param string $name Pilot user.
     * @param string $start First day.
     * @param string $end Final day.
     */
    private function substitute(string $name, string $start = '2027-01-01', string $end = '2027-03-31'): void {
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $this->user($name),
            'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->unit('adm'),
            'principalid' => (int) $this->pilot['assignments']['laura']->id,
            'startdate' => $start,
            'enddate' => $end,
        ]);
    }

    /**
     * Submitting fixes the content with its fingerprint; saving or completing never approves.
     *
     * Criterios: CA-APR-02.1, CA-APR-02.2
     */
    public function test_submit_fixes_the_fingerprint(): void {
        global $DB;
        [$planid, $revid] = $this->plan();
        $this->assertSame('draft', $this->revision_status($revid));
        $this->assertSame(0, (int) plan_service::get($planid)->currentrevid);

        $decisionid = decision_service::submit($this->user('laura'), self::TYPE, $revid);
        $revision = $DB->get_record(plan_service::REVISIONS, ['id' => $revid]);
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame('pending', $revision->status);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $revision->contenthash);
        $this->assertSame($revision->contenthash, $decision->contenthash);
        $this->assertSame('submit', $decision->action);
        $this->assertEquals($this->user('laura'), $decision->actorid);
        $this->assertEquals($this->bogota('2027-01-10 12:00:00'), $decision->timecreated);
        $this->assertSame(0, (int) plan_service::get($planid)->currentrevid);
    }

    /**
     * A pending plan does not change by any service, and its fingerprint stays (RN-APR-10).
     *
     * Criterios: CA-APR-02.3, CA-APR-01.1
     */
    public function test_pending_content_is_fixed(): void {
        global $DB;
        [$planid, $revid] = $this->submitted();
        $hash = $DB->get_field(plan_service::REVISIONS, 'contenthash', ['id' => $revid]);
        $laura = $this->user('laura');
        $participations = $DB->get_records(participation_service::TABLE, ['planid' => $planid]);
        $this->assert_rejected('planlevel', fn() => participation_service::add(
            $laura,
            $planid,
            (int) $this->pilot['subjects']['10402']->id,
            2,
            true
        ));
        $participationid = (int) reset($participations)->id;
        $this->assert_rejected('planlevel', fn() => participation_service::update($laura, $participationid, 3, false));
        $this->assert_rejected('planlevel', fn() => participation_service::remove($laura, $participationid));
        $this->assert_rejected('planlevel', fn() => plan_service::update($laura, $planid, [
            'code' => 'ADM-P2',
            'name' => 'Otro nombre (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]));
        // The plan does not leave the current state while a revision waits for a decision (D-020).
        $this->assert_rejected('classification', fn() => plan_service::classify($laura, $planid, 'transition', 'Motivo ficticio'));
        // The credits and hours of a subject under decision do not change, for the own and the common subject.
        $changed = [
            'name' => 'Gestión de proyectos', 'institutionalcode' => 'ADM 106',
            'coursetypeid' => (int) $this->cat['coursetype']['regular']->id,
            'credits' => 4, 'hoursdirect' => 64, 'hoursindep' => 128,
        ];
        $own = (int) $this->pilot['subjects']['10106']->id;
        $this->assert_rejected('credits', fn() => subject_service::update($laura, $own, $changed));
        $common = (int) $this->pilot['subjects']['10401']->id;
        $andres = $this->user('andres');
        $this->assert_rejected('credits', fn() => subject_service::update(
            $andres,
            $common,
            ['name' => 'Matemáticas básicas', 'institutionalcode' => 'CBA 401'] + $changed
        ));
        $this->assertSame($hash, $DB->get_field(plan_service::REVISIONS, 'contenthash', ['id' => $revid]));
        $this->assertSame($hash, hasher::hash(decision_service::adapter(self::TYPE)->content(
            decision_service::adapter(self::TYPE)->load($revid)
        )));
        $this->assertCount(2, $DB->get_records(participation_service::TABLE, ['planid' => $planid]));
        // A submission twice is rejected (HU-APR-02 E1).
        $this->assert_rejected('status', fn() => decision_service::submit($laura, self::TYPE, $revid));
    }

    /**
     * A plan without subjects, or with an own subject without 48 hours per credit, is not submitted and stays editable.
     *
     * Criterios: CA-PLA-03.3, CA-APR-03.4
     */
    public function test_blocking_validations_keep_the_draft(): void {
        global $DB;
        [$planid, $revid] = $this->plan();
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $DB->update_record('local_syllabus_subject', (object) ['id' => $subjectid, 'hoursdirect' => 48, 'hoursindep' => 80]);
        try {
            decision_service::submit($this->user('laura'), self::TYPE, $revid);
            $this->fail('Expected the blocker of 10106');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('10106', $e->errors['blockers']);
        }
        $this->assertSame('draft', $this->revision_status($revid));
        $this->assertSame(0, $this->decisions($revid));

        // Fixed, it is submitted; if it breaks again before the decision, the approval is blocked too.
        $DB->update_record('local_syllabus_subject', (object) ['id' => $subjectid, 'hoursindep' => 96]);
        decision_service::submit($this->user('laura'), self::TYPE, $revid);
        $DB->update_record('local_syllabus_subject', (object) ['id' => $subjectid, 'hoursindep' => 80]);
        $this->assert_rejected('status', fn() => decision_service::approve(
            $this->user('laura'),
            self::TYPE,
            $revid,
            $this->seen($revid),
            $this->options($this->user('laura'))
        ));
        $this->assertSame('pending', $this->revision_status($revid));

        $empty = plan_service::create($this->user('laura'), $this->unit('adm'), [
            'code' => 'ADM-P9',
            'name' => 'Plan vacío (ficticio)',
            'actref' => 'Acuerdo ficticio 13 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        $emptyrev = (int) plan_service::shown_revision(plan_service::get($empty))->id;
        $this->assert_rejected('blockers', fn() => decision_service::submit($this->user('laura'), self::TYPE, $emptyrev));
    }

    /**
     * Without the PDF of the act, or with a file that is not a PDF, the plan is not approved.
     *
     * Criterios: CA-PLA-03.2, CA-APR-04.3, CA-APR-04.4, CA-APR-04.5
     */
    public function test_approval_needs_the_act_in_pdf(): void {
        [$planid, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $approve = fn(array $options) => decision_service::approve($laura, self::TYPE, $revid, $this->seen($revid), $options);

        $this->assert_rejected('act', fn() => $approve(['selfapproval' => true]));
        $docx = $this->draft($laura, 'acta.docx', 'PK fictitious document');
        $this->assert_rejected('act', fn() => $approve(['selfapproval' => true, 'actdraftitemid' => $docx]));
        $renamed = $this->draft($laura, 'acta.pdf', 'PK fictitious document renamed');
        $this->assert_rejected('act', fn() => $approve(['selfapproval' => true, 'actdraftitemid' => $renamed]));
        // The draft area of another user is never read.
        $other = $this->draft($this->user('andres'));
        $this->assert_rejected('act', fn() => $approve(['selfapproval' => true, 'actdraftitemid' => $other]));

        $this->assertSame('pending', $this->revision_status($revid));
        $this->assertSame(0, (int) plan_service::get($planid)->currentrevid);
        $this->assertSame(1, $this->decisions($revid));
    }

    /**
     * The approval records the exact revision, its fingerprint and the act, which stays as evidence.
     *
     * Criterios: CA-PLA-03.1, CA-PLA-03.4, CA-APR-03.1, CA-APR-04.5, CA-APR-03.3
     */
    public function test_approval_records_the_exact_revision_and_the_act(): void {
        global $DB;
        [$planid, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $submitted = $DB->get_field(plan_service::REVISIONS, 'contenthash', ['id' => $revid]);
        // Nothing approves by itself while nobody decides (RN-APR-20).
        $this->assertSame('pending', $this->revision_status($revid));

        $decisionid = decision_service::approve($laura, self::TYPE, $revid, $this->seen($revid), $this->options($laura, [
            'note' => 'Aprobado en comité (ficticio)',
        ]));
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $plan = plan_service::get($planid);
        $this->assertSame('approve', $decision->action);
        $this->assertSame('principal', $decision->capacity);
        $this->assertSame($submitted, $decision->contenthash);
        $this->assertSame('Aprobado en comité (ficticio)', $decision->reason);
        $this->assertEquals($revid, $decision->targetid);
        $this->assertSame('approved', $this->revision_status($revid));
        $this->assertEquals($revid, $plan->currentrevid);
        $this->assertSame('current', $plan->classification);
        $this->assertEquals(6, $DB->get_field(plan_service::REVISIONS, 'totalcredits', ['id' => $revid]));

        $file = decision_service::act_file($decisionid);
        $this->assertSame('acta-ficticia.pdf', $file->get_filename());
        $this->assertSame(\context_system::instance()->id, (int) $file->get_contextid());
        $entries = array_values(array_filter(
            recorder::get_for_entity('plan_rev', $revid),
            fn($entry) => $entry->action === 'decision_approve'
        ));
        $this->assertCount(1, $entries);
        // Only the file, its name, its size, who and when: nothing about its content (D-016).
        $expected = ['filename' => 'acta-ficticia.pdf', 'filesize' => (int) $file->get_filesize()];
        $this->assertSame($expected, $entries[0]->details['act']);
        $this->assertEquals($laura, $entries[0]->actorid);
    }

    /**
     * The author who approves confirms the self-approval, and the decision stays marked.
     *
     * Criterios: CA-APR-03.2
     */
    public function test_self_approval_needs_an_explicit_confirmation(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $this->assert_rejected('selfapproval', fn() => decision_service::approve(
            $laura,
            self::TYPE,
            $revid,
            $this->seen($revid),
            $this->options($laura, ['selfapproval' => false])
        ));
        $decisionid = $this->approve_as($laura, $revid);
        $this->assertEquals(1, $DB->get_field(decision_service::TABLE, 'selfapproval', ['id' => $decisionid]));
    }

    /**
     * Only what is pending is decided: a draft is neither approved nor returned, an approved plan is not withdrawn.
     *
     * Criterios: CA-APR-03.7, CA-APR-06.4, CA-APR-07.5
     */
    public function test_only_pending_records_are_decided(): void {
        [, $revid] = $this->plan();
        $laura = $this->user('laura');
        $this->assert_rejected('status', fn() => decision_service::approve(
            $laura,
            self::TYPE,
            $revid,
            $this->seen($revid),
            $this->options($laura)
        ));
        $this->assert_rejected('status', fn() => $this->return_as($laura, $revid, 'Ajustar'));
        $this->assert_rejected('status', fn() => decision_service::withdraw($laura, self::TYPE, $revid, 'Ajustar'));

        decision_service::submit($laura, self::TYPE, $revid);
        $this->approve_as($laura, $revid);
        $this->assert_rejected('status', fn() => decision_service::withdraw($laura, self::TYPE, $revid, 'Reabrir'));
        $this->assert_rejected('status', fn() => $this->return_as($laura, $revid, 'Reabrir'));
        $this->assertSame('approved', $this->revision_status($revid));
    }

    /**
     * Neither the lead of another unit, a collaborator, a supervisor nor the curriculum manager decides; the denial
     * stays in the history and no decision is written.
     *
     * Criterios: CA-APR-03.6, CA-PLA-03.6, CA-APR-06.3, CA-PLA-04.5, CA-APR-05.5
     */
    public function test_only_the_academic_authority_decides(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $this->user('marta'),
            'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->unit('adm'),
            'startdate' => '2026-01-01',
        ]);
        foreach (['andres', 'carlos', 'marta', 'sofia', 'julian'] as $name) {
            $userid = $this->user($name);
            $this->assert_denied(fn() => decision_service::approve(
                $userid,
                self::TYPE,
                $revid,
                $this->seen($revid),
                $this->options($userid, ['acknowledged' => ['any']])
            ));
            $this->assert_denied(fn() => $this->return_as($userid, $revid, 'No (ficticio)'));
            $this->assert_denied(fn() => decision_service::withdraw($userid, self::TYPE, $revid, 'No (ficticio)'));
        }
        $this->assertSame(1, $this->decisions($revid));
        $this->assertSame('pending', $this->revision_status($revid));
        $this->assertGreaterThanOrEqual(15, $DB->count_records('local_syllabus_history', ['action' => 'access_denied']));
    }

    /**
     * The authority is evaluated at the instant of the confirmation: a day after the final date, it is denied.
     *
     * Criterios: CA-APR-03.8, CA-APR-02.4, CA-APR-07.3, CA-PLA-16.1
     */
    public function test_authority_at_the_instant_of_the_decision(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $DB->set_field('local_syllabus_assignment', 'timeend', $this->bogota('2027-05-31 23:59:59'), [
            'id' => $this->pilot['assignments']['laura']->id,
        ]);
        $laura = $this->user('laura');
        $this->clock->set_to($this->bogota('2027-05-31 23:59:59'));
        $seen = $this->seen($revid);
        $options = $this->options($laura);
        $this->clock->set_to($this->bogota('2027-06-01 00:00:01'));
        $this->assert_denied(fn() => decision_service::approve($laura, self::TYPE, $revid, $seen, $options));
        $this->assert_denied(fn() => decision_service::withdraw($laura, self::TYPE, $revid, 'Ajustar (ficticio)'));
        $this->assertSame('pending', $this->revision_status($revid));

        $this->clock->set_to($this->bogota('2027-05-31 23:59:59'));
        decision_service::withdraw($laura, self::TYPE, $revid, 'Ajustar (ficticio)');
        $this->clock->set_to($this->bogota('2027-06-01 00:00:00'));
        $this->assert_denied(fn() => decision_service::submit($laura, self::TYPE, $revid));
    }

    /**
     * Returning needs observations and puts the plan back in draft, editable by its author.
     *
     * Criterios: CA-APR-06.1, CA-APR-06.2
     */
    public function test_return_with_observations(): void {
        global $DB;
        [$planid, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $this->assert_rejected('reason', fn() => $this->return_as($laura, $revid, "   \n"));
        $decisionid = $this->return_as($laura, $revid, 'Reformular el nivel 5 (ficticio)');
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame('return', $decision->action);
        $this->assertSame('Reformular el nivel 5 (ficticio)', $decision->reason);
        $this->assertSame('draft', $this->revision_status($revid));
        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10402']->id, 2, true);
        $this->assertCount(3, participation_service::entries($revid, $this->unit('adm')));
    }

    /**
     * Withdrawing needs a reason and leaves the plan in draft, out of the inbox, with the reason in the history.
     *
     * Criterios: CA-APR-07.1, CA-APR-07.2, CA-APR-07.6
     */
    public function test_withdraw_with_a_reason(): void {
        [, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $this->assert_rejected('reason', fn() => decision_service::withdraw($laura, self::TYPE, $revid, ''));
        $this->assertCount(1, decision_service::inbox($laura));
        decision_service::withdraw($laura, self::TYPE, $revid, 'Falta una asignatura (ficticio)');
        $this->assertSame('draft', $this->revision_status($revid));
        $this->assertCount(0, decision_service::inbox($laura));
        $entries = array_values(array_filter(
            recorder::get_for_entity('plan_rev', $revid),
            fn($entry) => $entry->action === 'decision_withdraw'
        ));
        $this->assertSame('Falta una asignatura (ficticio)', $entries[0]->details['reason']);
        $this->assertSame(1, (int) $entries[0]->details['revnum']);
    }

    /**
     * Two confirmations of the same pending revision: exactly one is accepted; the other gets a conflict.
     *
     * Criterios: CA-APR-10.1, CA-APR-10.4, CA-PLA-03.8
     */
    public function test_concurrent_decisions_do_not_overlap(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $seen = $this->seen($revid);
        $this->approve_as($laura, $revid, $seen);
        $this->assert_rejected('status', fn() => $this->approve_as($laura, $revid, $seen));
        $this->assert_rejected('status', fn() => $this->return_as($laura, $revid, 'Tarde (ficticio)', $seen));
        $this->assert_rejected('status', fn() => decision_service::withdraw($laura, self::TYPE, $revid, 'Tarde (ficticio)'));
        $approvals = $DB->count_records(decision_service::TABLE, ['targetid' => $revid, 'action' => 'approve']);
        $this->assertSame(1, $approvals);
        $this->assertSame(0, $DB->count_records(decision_service::TABLE, ['targetid' => $revid, 'action' => 'return']));
    }

    /**
     * A decision on what the decider saw before a withdrawal and a new submission is rejected, even with equal content.
     *
     * Criterios: CA-APR-10.3
     */
    public function test_decision_on_an_old_view_is_rejected(): void {
        [, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $old = $this->seen($revid);
        decision_service::withdraw($laura, self::TYPE, $revid, 'Ajuste (ficticio)');
        decision_service::submit($laura, self::TYPE, $revid);
        $this->assert_rejected('status', fn() => $this->approve_as($laura, $revid, $old));
        $this->assert_rejected('status', fn() => decision_service::approve($laura, self::TYPE, $revid, [], $this->options($laura)));
        $this->assertSame('pending', $this->revision_status($revid));
    }

    /**
     * A second revision approved supersedes the first: one approved revision only, and both decisions stay intact.
     *
     * Criterios: CA-APR-10.2, CA-APR-11.1, CA-APR-11.4
     */
    public function test_new_revision_supersedes_and_history_stays(): void {
        global $DB;
        [$planid, $first] = $this->submitted();
        $laura = $this->user('laura');
        $this->approve_as($laura, $first);
        $before = $DB->get_records(decision_service::TABLE, ['targetid' => $first], 'id');

        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10402']->id, 2, false);
        $second = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        $this->assertNotEquals($first, $second);
        decision_service::submit($laura, self::TYPE, $second);
        $this->approve_as($laura, $second);

        $this->assertSame('superseded', $this->revision_status($first));
        $this->assertSame('approved', $this->revision_status($second));
        $this->assertSame(1, $DB->count_records(plan_service::REVISIONS, ['planid' => $planid, 'status' => 'approved']));
        $this->assertEquals($second, plan_service::get($planid)->currentrevid);
        $this->assertEquals($before, $DB->get_records(decision_service::TABLE, ['targetid' => $first], 'id'));
        $this->assertNotNull(decision_service::act_file((int) end($before)->id));

        // No method of the engine updates or deletes decision rows (RN-APR-16).
        $source = file_get_contents(__DIR__ . '/../../../classes/local/workflow/decision_service.php');
        $this->assertStringNotContainsString('update_record(self::TABLE', $source);
        $this->assertStringNotContainsString('delete_records(self::TABLE', $source);
        $this->assertStringNotContainsString('set_field(self::TABLE', $source);
    }

    /**
     * The substitute decides in that capacity; the principal reads the inbox without decisions.
     *
     * Criterios: CA-APR-09.5, CA-APR-01.3, CA-PLA-03.5
     */
    public function test_substitute_decides_and_principal_reads(): void {
        global $DB;
        [, $revid] = $this->submitted();
        [, $other] = $this->second_plan();
        $this->substitute('andres', '2027-01-10', '2027-01-20');
        $laura = $this->user('laura');
        $andres = $this->user('andres');

        $inbox = decision_service::inbox($laura);
        $this->assertCount(2, $inbox);
        $this->assertFalse($inbox[0]->candecide);
        $this->assert_denied(fn() => $this->approve_as($laura, $revid));

        $inbox = decision_service::inbox($andres);
        $this->assertTrue($inbox[0]->candecide);
        $this->assertSame('substitute', $inbox[0]->capacity);
        $this->clock->set_to($this->bogota('2027-01-10 00:00:00'));
        $decisionid = decision_service::approve($andres, self::TYPE, $revid, $this->seen($revid), $this->options($andres, [
            'selfapproval' => false,
        ]));
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame('substitute', $decision->capacity);
        $this->assertEquals(0, $decision->selfapproval);
        $history = array_values(array_filter(
            recorder::get_for_entity('plan_rev', $revid),
            fn($entry) => $entry->action === 'decision_approve'
        ));
        $this->assertEquals($laura, $history[0]->details['onbehalfof']);

        // The day after the final date of the substitution, the substitute is denied.
        $this->clock->set_to($this->bogota('2027-01-21 00:00:00'));
        $this->assert_denied(fn() => $this->approve_as($andres, $other));
    }

    /**
     * A second submitted plan of 101.
     *
     * @return int[] Plan and pending revision.
     */
    private function second_plan(): array {
        $laura = $this->user('laura');
        $planid = plan_service::create($laura, $this->unit('adm'), [
            'code' => 'ADM-P3',
            'name' => 'Plan ADM-P3 (ficticio)',
            'actref' => 'Acuerdo ficticio 14 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        participation_service::add($laura, $planid, (int) $this->pilot['subjects']['10106']->id, 1, true);
        $revid = (int) plan_service::shown_revision(plan_service::get($planid))->id;
        decision_service::submit($laura, self::TYPE, $revid);
        return [$planid, $revid];
    }

    /**
     * In a vacancy nobody approves; the queue waits and reaches the next lead with nothing approved, and the earlier
     * decisions keep their author.
     *
     * Criterios: CA-APR-09.1, CA-APR-09.3, CA-APR-09.4, CA-PLA-16.5
     */
    public function test_vacancy_keeps_the_queue(): void {
        global $DB;
        [, $first] = $this->submitted();
        $laura = $this->user('laura');
        $this->approve_as($laura, $first);
        [, $revid] = $this->second_plan();
        $DB->set_field('local_syllabus_assignment', 'timeend', $this->bogota('2027-01-31 23:59:59'), [
            'id' => $this->pilot['assignments']['laura']->id,
        ]);
        $this->clock->set_to($this->bogota('2027-06-01 00:00:00'));
        foreach (['laura', 'sofia', 'andres'] as $name) {
            $userid = $this->user($name);
            $this->assert_denied(fn() => $this->approve_as($userid, $revid));
        }
        $this->assertSame('pending', $this->revision_status($revid));

        $dean = $this->getDataGenerator()->create_user(['firstname' => 'Decana', 'lastname' => 'Ficticia']);
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $dean->id,
            'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $this->unit('adm'),
            'startdate' => '2027-06-10',
        ]);
        $this->clock->set_to($this->bogota('2027-06-10 08:00:00'));
        $inbox = decision_service::inbox((int) $dean->id);
        $this->assertCount(1, $inbox);
        $this->assertSame($revid, $inbox[0]->id);
        $this->assertTrue($inbox[0]->candecide);
        $this->assertSame('pending', $this->revision_status($revid));
        $approval = $DB->get_record(decision_service::TABLE, ['targetid' => $first, 'action' => 'approve']);
        $this->assertEquals($laura, $approval->actorid);
    }

    /**
     * The inbox lists the pending records of the own unit only, with their data; others are denied.
     *
     * Criterios: CA-APR-01.1, CA-APR-01.2, CA-APR-01.4
     */
    public function test_inbox_of_the_unit(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $inbox = decision_service::inbox($this->user('laura'));
        $this->assertCount(1, $inbox);
        $this->assertSame(self::TYPE, $inbox[0]->type);
        $this->assertSame($revid, $inbox[0]->id);
        $this->assertSame(1, $inbox[0]->revnum);
        $this->assertEquals($this->user('laura'), $inbox[0]->authorid);
        $this->assertEquals($this->bogota('2027-01-10 12:00:00'), $inbox[0]->timesubmitted);
        $this->assertSame(0, $inbox[0]->warnings);
        $this->assertStringContainsString('ADM-P2', $inbox[0]->label);
        $this->assertSame([], decision_service::inbox($this->user('andres')));
        foreach (['marta', 'carlos', 'sofia'] as $name) {
            $userid = $this->user($name);
            $this->assert_denied(fn() => decision_service::inbox($userid));
            // The denied attempt stays in the history (CA-APR-01.4).
            $this->assertTrue($DB->record_exists('local_syllabus_history', [
                'actorid' => $userid, 'action' => 'access_denied', 'entitytype' => 'plan_rev',
            ]));
        }
        // The assignment alone is not enough: a suspended lead sees nothing of the queue. The rows kept to decide what a
        // page shows last one request (BD-04, D-098 b): the suspension applies to any operation at once and to the list
        // from the next request, as here once the request cache is emptied.
        $DB->set_field('user', 'suspended', 1, ['id' => $this->user('laura')]);
        $this->assertFalse(\local_syllabus\local\access\permission_service::check(
            $this->user('laura'),
            \local_syllabus\local\access\action::PLAN_APPROVE,
            \local_syllabus\local\access\target::plan_revision($revid)
        )->allowed);
        \local_syllabus\local\access\permission_service::forget_display();
        $this->assertSame([], decision_service::inbox($this->user('laura')));
    }

    /**
     * A revision of a plan that left the current state is not approved (D-020).
     *
     * Criterios: CA-PLA-02.1, CA-PLA-02.2
     */
    public function test_classified_plan_is_not_approved(): void {
        global $DB;
        [$planid, $revid] = $this->submitted();
        // A state reached outside the services, as an older release could leave it.
        $DB->set_field(plan_service::TABLE, 'classification', 'transition', ['id' => $planid]);
        $this->assert_rejected('blockers', fn() => $this->approve_as($this->user('laura'), $revid));
        $this->assertSame('pending', $this->revision_status($revid));
    }

    /**
     * Warnings are acknowledged one by one; the decision keeps each text and acknowledgement, and the deanery and the
     * lead are alerted. A blocker or a new warning still prevents the approval.
     *
     * Criterios: CA-APR-05.1, CA-APR-05.2, CA-APR-05.3, CA-APR-05.4, CA-APR-10.5, CA-APR-12.2
     */
    public function test_approval_with_warnings(): void {
        global $DB;
        $adapter = new class extends plan_revision_target {
            /** @var array<string, string> Warnings raised. */
            public array $raised = [];

            /** @var string[] Blockers raised. */
            public array $blocks = [];

            /**
             * Warnings of the test.
             *
             * @param \stdClass $record Revision.
             * @return array<string, string>
             */
            public function warnings(\stdClass $record): array {
                return $this->raised;
            }

            /**
             * Blockers of the test plus the real ones.
             *
             * @param \stdClass $record Revision.
             * @return string[]
             */
            public function blockers(\stdClass $record): array {
                return array_merge(parent::blockers($record), $this->blocks);
            }
        };
        decision_service::set_test_adapter(self::TYPE, $adapter);
        [, $revid] = $this->submitted();
        $adapter->raised = [
            'resources' => 'Recursos pendientes de verificar (ficticio)',
            'year' => 'Bibliografía sin año (ficticio)',
        ];
        $dean = $this->getDataGenerator()->create_user(['firstname' => 'Decano', 'lastname' => 'Ficticio']);
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $dean->id,
            'role' => policy::ROLE_DEANERY,
            'unitid' => $this->unit('adm'),
            'startdate' => '2026-01-01',
        ]);
        $laura = $this->user('laura');
        $approve = fn(array $acks) => $this->approve_as($laura, $revid, null, ['acknowledged' => $acks]);

        $this->assert_rejected('warnings', fn() => $approve(['resources']));
        $adapter->blocks = ['Bloqueo ficticio'];
        $this->assert_rejected('blockers', fn() => $approve(['resources', 'year']));
        $adapter->blocks = [];
        // A warning that appears between the load and the confirmation (CA-APR-10.5).
        $adapter->raised['new'] = 'Advertencia nueva (ficticia)';
        $this->assert_rejected('warnings', fn() => $approve(['resources', 'year']));
        unset($adapter->raised['new']);
        $this->assertSame(1, $this->decisions($revid));

        $this->messages->clear();
        $events = $this->redirectEvents();
        $decisionid = $approve(['year', 'resources']);
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame('approvewarn', $decision->action);
        $warnings = json_decode($decision->warnings, true);
        $this->assertSame(['resources', 'year'], array_column($warnings, 'key'));
        $this->assertSame('Recursos pendientes de verificar (ficticio)', $warnings[0]['text']);
        $this->assertSame([1, 1], array_column($warnings, 'acknowledged'));
        $this->assertEquals($laura, $decision->actorid);

        $names = array_map(fn($event) => $event->eventname, $events->get_events());
        $this->assertContains('\\local_syllabus\\event\\approval_with_warnings', $names);
        $alerts = array_filter($this->messages->get_messages(), fn($m) => $m->eventtype === 'approvalwarnings');
        $this->assertSame([(int) $dean->id], array_values(array_map(fn($m) => (int) $m->useridto, $alerts)));
        $history = array_values(array_filter(
            recorder::get_for_entity('plan_rev', $revid),
            fn($entry) => $entry->action === 'decision_approvewarn'
        ));
        $this->assertCount(1, $history);
    }

    /**
     * Each decision fires its event with the record and revision, and notifies its recipients but not the actor.
     *
     * Criterios: CA-APR-12.1, CA-APR-12.3, CA-APR-12.4
     */
    public function test_events_and_notifications(): void {
        [, $revid] = $this->plan();
        $this->substitute('andres', '2027-01-01', '2027-01-31');
        $this->substitute('marta', '2027-01-01', '2027-01-31');
        $andres = $this->user('andres');
        $marta = $this->user('marta');
        $events = $this->redirectEvents();
        $this->messages->clear();

        decision_service::submit($andres, self::TYPE, $revid);
        $sent = $this->messages->get_messages();
        $this->assertSame([$marta], array_map(fn($m) => (int) $m->useridto, $sent));
        $this->assertSame('submitted', $sent[0]->eventtype);

        $this->messages->clear();
        $this->return_as($marta, $revid, 'Revisar niveles (ficticio)');
        $sent = $this->messages->get_messages();
        $this->assertSame([$andres], array_map(fn($m) => (int) $m->useridto, $sent));
        $this->assertStringContainsString('Revisar niveles (ficticio)', $sent[0]->fullmessage);

        decision_service::submit($andres, self::TYPE, $revid);
        $this->messages->clear();
        decision_service::withdraw($marta, self::TYPE, $revid, 'Falta un acta (ficticio)');
        $sent = $this->messages->get_messages();
        $this->assertSame([$andres], array_map(fn($m) => (int) $m->useridto, $sent));
        $this->assertSame('withdrawn', $sent[0]->eventtype);
        $this->assertStringContainsString('Falta un acta (ficticio)', $sent[0]->fullmessage);

        decision_service::submit($andres, self::TYPE, $revid);
        $this->messages->clear();
        $this->approve_as($marta, $revid);
        $sent = $this->messages->get_messages();
        $this->assertSame([$andres], array_map(fn($m) => (int) $m->useridto, $sent));
        $this->assertSame('returned', $sent[0]->eventtype);

        $fired = [];
        $own = array_filter($events->get_events(), fn($event) => $event->component === 'local_syllabus');
        foreach ($own as $event) {
            $fired[] = $event->eventname;
            $this->assertEquals($revid, $event->objectid);
            $this->assertSame(1, $event->other['revnum']);
        }
        $this->assertSame([
            '\\local_syllabus\\event\\plan_revision_submitted',
            '\\local_syllabus\\event\\plan_revision_returned',
            '\\local_syllabus\\event\\plan_revision_submitted',
            '\\local_syllabus\\event\\plan_revision_withdrawn',
            '\\local_syllabus\\event\\plan_revision_submitted',
            '\\local_syllabus\\event\\plan_revision_approved',
        ], $fired);
    }

    /**
     * The act is served only to who reads the plan; a missing one gets the same answer.
     *
     * Criterios: CA-PLA-16.4, CA-APR-04.6, CA-PLA-03.1
     */
    public function test_act_download_follows_the_reading_of_the_plan(): void {
        global $DB;
        [, $revid] = $this->submitted();
        $laura = $this->user('laura');
        $decisionid = $this->approve_as($laura, $revid);

        $this->assertNotNull(file_access::act($laura, $decisionid, 'acta-ficticia.pdf'));
        $this->assertNotNull(file_access::act($this->user('sofia'), $decisionid, 'acta-ficticia.pdf'));
        $this->assertNull(file_access::act($laura, $decisionid, 'otra.pdf'));
        foreach (['carlos', 'marta', 'andres'] as $name) {
            $this->assertNull(file_access::act($this->user($name), $decisionid, 'acta-ficticia.pdf'), $name);
        }
        $this->assertNull(file_access::act($laura, $decisionid + 1000, 'acta-ficticia.pdf'));
        $denied = $DB->count_records('local_syllabus_history', ['action' => 'access_denied', 'actorid' => $this->user('carlos')]);
        $this->assertSame(1, $denied);
    }

    /**
     * A collaborator of one subject and the deanery neither read the plans of the unit nor download their acts
     * (review of S5 to S7, finding 1; D-082).
     *
     * Criterios: CA-PLA-14.1, CA-PLA-16.4, CA-APR-04.6
     */
    public function test_collaborators_and_deanery_do_not_read_plans(): void {
        [$planid, $revid] = $this->submitted();
        $decisionid = $this->approve_as($this->user('laura'), $revid);
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $roles = [
            policy::ROLE_SYLLABUSCOLLAB => (int) $this->pilot['subjects']['10106']->id,
            policy::ROLE_INPUTCOLLAB => (int) $this->pilot['subjects']['10106']->id,
            policy::ROLE_DEANERY => 0,
        ];
        foreach ($roles as $role => $subjectid) {
            $userid = (int) $this->getDataGenerator()->create_user()->id;
            $generator->create_assignment([
                'userid' => $userid, 'role' => $role, 'unitid' => $this->unit('adm'),
                'subjectid' => $subjectid, 'startdate' => '2026-01-01',
            ]);
            $this->assertFalse(permission_service::check($userid, action::PLAN_VIEW, target::plan($planid))->allowed, $role);
            $this->assertNull(file_access::act($userid, $decisionid, 'acta-ficticia.pdf'), $role);
        }
        // The supervisor of the unit keeps reading (capabilities.md §4).
        $supervisor = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment([
            'userid' => $supervisor, 'role' => policy::ROLE_SUPERVISOR, 'unitid' => $this->unit('adm'),
            'startdate' => '2026-01-01',
        ]);
        $this->assertNotNull(file_access::act($supervisor, $decisionid, 'acta-ficticia.pdf'));
    }

    /**
     * The fingerprint is canonical: the order of map keys does not change it, the order of lists does.
     */
    public function test_canonical_fingerprint(): void {
        $one = hasher::hash(['b' => 1, 'a' => ['y' => 2, 'x' => 'á']]);
        $this->assertSame($one, hasher::hash(['a' => ['x' => 'á', 'y' => 2], 'b' => 1]));
        $this->assertNotSame(hasher::hash(['l' => [1, 2]]), hasher::hash(['l' => [2, 1]]));
        $this->assertSame('{"a":"á/b","b":[1,null]}', hasher::canonical(['b' => [1, null], 'a' => 'á/b']));
    }
}
