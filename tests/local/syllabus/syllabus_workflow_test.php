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

namespace local_syllabus\local\syllabus;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\policy;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(syllabus_revision_target::class)]
#[CoversClass(syllabus_service::class)]
/**
 * Tests of the approval of the syllabus and of its new revisions (HU-CAR-07 to HU-CAR-12, HU-CAR-17).
 *
 * Every unit, subject, act and person is fictitious (D-005). The clock is frozen on 2026-12-10 12:00:00
 * America/Bogota; Valeria is the syllabus collaborator of 10106 from 2026-12-01 to 2026-12-15 and Laura the academic
 * lead of the owner unit.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\workflow\syllabus_revision_target
 * @covers     \local_syllabus\local\syllabus\syllabus_service
 */
final class syllabus_workflow_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Syllabus collaborator of 10106. */
    private int $valeria;

    /** @var int Academic lead of the owner unit of 10106. */
    private int $laura;

    /**
     * Creates the pilot with its catalogues, a collaborator of 10106 and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2026-12-10 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->laura = (int) $this->pilot['users']['laura']->id;
        $this->valeria = (int) $this->getDataGenerator()->create_user(['firstname' => 'Valeria', 'lastname' => 'Soto'])->id;
        $generator->create_assignment([
            'userid' => $this->valeria,
            'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $this->pilot['units']['adm']->id,
            'subjectid' => $this->pilot['subjects']['10106']->id,
            'startdate' => '2026-12-01',
            'enddate' => '2026-12-15',
        ]);
    }

    /**
     * Fills the working revision of 10106 so that it passes every validation.
     *
     * @param bool $withsource False leaves the final topic without source: one warning (RN-CAR-47).
     * @return int Revision.
     */
    private function complete(bool $withsource = true): int {
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $user = $this->laura;
        syllabus_service::save_section($user, $revid, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($user, $revid, 7, ['methodology' => 'Aprendizaje basado en proyectos (ficticio).',
            'nospecialcond' => 1]);
        syllabus_service::save_section($user, $revid, 8, ['evalhorizon' => 'Evaluación formativa y sumativa (ficticia).']);
        $objective = item_service::add($user, $revid, item_service::OBJECTIVE, [
            'title' => 'Planear un proyecto (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $planning = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Planeación', 'parentid' => 0]);
        $schedule = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Cronograma', 'parentid' => $planning]);
        item_service::set_links($user, $schedule, item_service::LINK_OBJECTIVES, [$objective]);
        $source = item_service::add($user, $revid, item_service::SOURCE, [
            'description' => 'Autor ficticio (2020). Gestión de proyectos. Editorial ficticia.',
            'classification' => item_service::BASIC,
        ]);
        if ($withsource) {
            item_service::link_source($user, $source, $schedule, ['chapters' => '2-3']);
        } else {
            $other = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Riesgos', 'parentid' => 0]);
            item_service::set_links($user, $other, item_service::LINK_OBJECTIVES, [$objective]);
            item_service::link_source($user, $source, $other, ['chapters' => '4']);
        }
        $strategy = item_service::add($user, $revid, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-01']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        return $revid;
    }

    /**
     * Draft area with a fictitious PDF act.
     *
     * @param int $userid User.
     * @return int Draft item id.
     */
    private function act(int $userid): int {
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n%ficticia\n");
        return $draftid;
    }

    /**
     * Fingerprint and version of a revision as the decider sees it now.
     *
     * @param int $revid Revision.
     * @return array
     */
    private function seen(int $revid): array {
        global $DB;
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        return ['contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion];
    }

    /**
     * Approves a revision as Laura with an act.
     *
     * @param int $revid Revision.
     * @param string[] $acknowledged Warnings marked.
     * @param bool $withact False approves without act.
     * @param bool $formal Confirmation that a formal correction keeps the academic meaning.
     * @return int Decision.
     */
    private function approve(int $revid, array $acknowledged = [], bool $withact = true, bool $formal = true): int {
        return decision_service::approve($this->laura, syllabus_revision_target::TYPE, $revid, $this->seen($revid), [
            'acknowledged' => $acknowledged,
            'actdraftitemid' => $withact ? $this->act($this->laura) : 0,
            'selfapproval' => true,
            'formalconfirm' => $formal,
        ]);
    }

    /**
     * Status of a revision.
     *
     * @param int $revid Revision.
     * @return string
     */
    private function rev_status(int $revid): string {
        global $DB;
        return (string) $DB->get_field(syllabus_service::REVISIONS, 'status', ['id' => $revid]);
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
     * The collaborator submits a revision without blockers: it is pending with its fingerprint and nobody edits it;
     * the lead approves it with the act, it becomes current and the approval event carries the identifier.
     *
     * Criterios: CA-CAR-08.1, CA-CAR-08.2, CA-CAR-10.5, CA-CAR-17.5, CA-CAR-07.2
     */
    public function test_submit_and_approve_with_the_act(): void {
        global $DB;
        $revid = $this->complete();
        decision_service::submit($this->valeria, syllabus_revision_target::TYPE, $revid);
        $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));
        $this->assertSame(syllabus_service::fingerprint($revid), $DB->get_field(
            syllabus_service::REVISIONS,
            'contenthash',
            ['id' => $revid]
        ));
        $this->assert_denied(fn() => syllabus_service::save_section($this->laura, $revid, 2, ['justification' => 'Otra.']));
        $this->assertSame(syllabus_service::HASH_FORMAT, (int) $DB->get_field(
            syllabus_service::REVISIONS,
            'hashformat',
            ['id' => $revid]
        ));

        // The name that the approval fixes changes while pending: the decider must look again (Codex S9-S10, 4).
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $name = $DB->get_field('local_syllabus_subject', 'name', ['id' => $subjectid]);
        $DB->set_field('local_syllabus_subject', 'name', 'Otro nombre (ficticio)', ['id' => $subjectid]);
        $this->assert_rejected('status', fn() => $this->approve($revid));
        $DB->set_field('local_syllabus_subject', 'name', $name, ['id' => $subjectid]);

        $sink = $this->redirectEvents();
        $decisionid = $this->approve($revid);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\syllabus_revision_approved
        ));
        $sink->close();
        $this->assertSame(syllabus_service::CURRENT, $this->rev_status($revid));
        $syllabusid = (int) $this->pilot['revisions']['10106']->syllabusid;
        $this->assertSame($revid, (int) $DB->get_field(syllabus_service::TABLE, 'currentrevid', ['id' => $syllabusid]));
        $this->assertCount(1, $events);
        $this->assertSame('A', $events[0]->other['letter']);
        $this->assertSame($decisionid, $events[0]->other['decisionid']);
        $decision = $DB->get_record('local_syllabus_decision', ['id' => $decisionid]);
        $this->assertSame('initial', $decision->classification);
        $this->assertNotNull(decision_service::act_file($decisionid));
        // Approved, the fingerprint is reproduced from the fixed snapshot.
        $this->assertSame(syllabus_service::fingerprint($revid), $DB->get_field(
            syllabus_service::REVISIONS,
            'contenthash',
            ['id' => $revid]
        ));
    }

    /**
     * A revision with blocking findings stays in draft; without act it is not approved.
     *
     * Criterios: CA-CAR-07.1, CA-CAR-10.2
     */
    public function test_blockers_and_act(): void {
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $this->assert_rejected('blockers', fn() => decision_service::submit(
            $this->valeria,
            syllabus_revision_target::TYPE,
            $revid
        ));
        $this->assertSame(syllabus_service::DRAFT, $this->rev_status($revid));
        $this->complete();
        decision_service::submit($this->valeria, syllabus_revision_target::TYPE, $revid);
        $this->assert_rejected('act', fn() => $this->approve($revid, [], false));
        $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));
    }

    /**
     * Each warning must be acknowledged; the decision keeps the list.
     *
     * Criterios: CA-CAR-11.3, CA-CAR-11.1, CA-CAR-11.2
     */
    public function test_warnings_are_acknowledged(): void {
        global $DB;
        $revid = $this->complete(false);
        $dean = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $dean, 'role' => \local_syllabus\local\access\policy::ROLE_DEANERY,
            'unitid' => (int) $this->pilot['units']['adm']->id, 'subjectid' => 0, 'startdate' => '2026-01-01',
        ]);
        decision_service::submit($this->valeria, syllabus_revision_target::TYPE, $revid);
        $warnings = (new syllabus_revision_target())->warnings((new syllabus_revision_target())->load($revid));
        $this->assertCount(1, $warnings);
        $this->assert_rejected('warnings', fn() => $this->approve($revid));
        $sink = $this->redirectMessages();
        $events = $this->redirectEvents();
        $decisionid = $this->approve($revid, array_keys($warnings));
        $decision = $DB->get_record('local_syllabus_decision', ['id' => $decisionid]);
        $this->assertSame(decision_service::APPROVEWARN, $decision->action);
        $this->assertCount(1, json_decode($decision->warnings, true));
        // A traceable alert referring to the decision, sent to the deanery of 101 (CA-CAR-11.3, D-025).
        $alerts = array_filter($events->get_events(), fn($e) => $e instanceof \local_syllabus\event\approval_with_warnings);
        $this->assertCount(1, $alerts);
        $this->assertEquals($decisionid, reset($alerts)->objectid);
        $todean = array_filter($sink->get_messages(), fn($m) => (int) $m->useridto === $dean);
        $this->assertCount(1, $todean);
        $this->assertSame(\local_syllabus\local\notification\dispatcher::PROVIDER_WARNINGS, reset($todean)->eventtype);
    }

    /**
     * Withdrawing needs a reason and returning needs observations; both go back to draft. The collaborator does not
     * decide and a lead of another unit neither.
     *
     * Criterios: CA-CAR-08.3, CA-CAR-09.1, CA-CAR-09.2, CA-CAR-09.5, CA-CAR-10.10
     */
    public function test_withdraw_return_and_authority(): void {
        $revid = $this->complete();
        $type = syllabus_revision_target::TYPE;
        decision_service::submit($this->valeria, $type, $revid);
        $this->assert_rejected('reason', fn() => decision_service::withdraw($this->valeria, $type, $revid, ' '));
        decision_service::withdraw($this->valeria, $type, $revid, 'Falta revisar la bibliografía (ficticio).');
        $this->assertSame(syllabus_service::DRAFT, $this->rev_status($revid));

        decision_service::submit($this->valeria, $type, $revid);
        $this->assert_denied(fn() => decision_service::send_back($this->valeria, $type, $revid, 'No.', $this->seen($revid)));
        $andres = (int) $this->pilot['users']['andres']->id;
        $this->assert_denied(fn() => decision_service::send_back($andres, $type, $revid, 'No.', $this->seen($revid)));
        $this->assert_rejected('reason', fn() => decision_service::send_back($this->laura, $type, $revid, '', $this->seen($revid)));
        decision_service::send_back($this->laura, $type, $revid, 'Ajustar el objetivo (ficticio).', $this->seen($revid));
        $this->assertSame(syllabus_service::DRAFT, $this->rev_status($revid));
    }

    /**
     * A collaborator withdraws only the submission they made; the lead withdraws any; the history keeps the denial
     * (D-034; review of S7 and S8, finding 2).
     *
     * Criterios: CA-CAR-08.3
     */
    public function test_only_the_author_or_the_lead_withdraws(): void {
        global $DB;
        $revid = $this->complete();
        $type = syllabus_revision_target::TYPE;
        $other = (int) $this->getDataGenerator()->create_user(['firstname' => 'Tomás', 'lastname' => 'Vélez'])->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $other,
            'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $this->pilot['units']['adm']->id,
            'subjectid' => $this->pilot['subjects']['10106']->id,
            'startdate' => '2026-12-01',
            'enddate' => '2026-12-15',
        ]);
        decision_service::submit($this->valeria, $type, $revid);
        $this->assertFalse(decision_service::can_withdraw($other, $type, $revid));
        $this->assert_denied(fn() => decision_service::withdraw($other, $type, $revid, 'No es mía (ficticio).'));
        $this->assertTrue($DB->record_exists('local_syllabus_history', ['actorid' => $other, 'action' => 'access_denied']));
        $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));
        $this->assertTrue(decision_service::can_withdraw($this->valeria, $type, $revid));
        $this->assertTrue(decision_service::can_withdraw($this->laura, $type, $revid));
        decision_service::withdraw($this->laura, $type, $revid, 'La retira el responsable (ficticio).');
        $this->assertSame(syllabus_service::DRAFT, $this->rev_status($revid));
    }

    /**
     * A pending revision whose subject or unit is archived is no longer decided nor withdrawn: it only reads, and the
     * engine answers as for a record that moved on (review of S7 and S8, finding 1).
     *
     * Criterios: CA-CAR-16.1, CA-APR-10.1
     */
    public function test_pending_revision_of_an_archived_subject_is_not_decided(): void {
        global $DB;
        $revid = $this->complete();
        $type = syllabus_revision_target::TYPE;
        decision_service::submit($this->valeria, $type, $revid);
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $subjectid]);
        $this->assert_rejected('status', fn() => $this->approve($revid));
        $this->assert_rejected('status', fn() => decision_service::send_back(
            $this->laura,
            $type,
            $revid,
            'No.',
            $this->seen($revid)
        ));
        $this->assert_rejected('status', fn() => decision_service::withdraw($this->laura, $type, $revid, 'No.'));
        $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));

        $DB->set_field('local_syllabus_subject', 'status', 1, ['id' => $subjectid]);
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->pilot['units']['adm']->id]);
        $this->assert_rejected('status', fn() => $this->approve($revid));
        $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));
    }

    /**
     * The strategies of the approval page are named in one query, whatever their number (review of S7 and S8,
     * finding 9).
     *
     * Criterios: CA-EVA-04.4
     */
    public function test_strategies_of_the_approval_in_a_bounded_number_of_queries(): void {
        global $DB;
        $revid = $this->complete();
        $reads = function () use ($DB, $revid): int {
            $before = $DB->perf_get_reads();
            \local_syllabus\local\syllabus\alignment::strategies($revid);
            return $DB->perf_get_reads() - $before;
        };
        $one = $reads();
        foreach (['est-02', 'est-03'] as $code) {
            item_service::add($this->laura, $revid, item_service::STRATEGY, [
                'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY][$code]->id,
            ]);
        }
        $this->assertCount(3, \local_syllabus\local\syllabus\alignment::strategies($revid));
        $this->assertSame($one, $reads());
    }

    /**
     * New revisions: a formal correction adds one to the revision, a substantive change opens the next letter; the
     * content is copied, the previous one stays historic and unchanged, and only one working revision exists.
     *
     * Criterios: CA-EVA-06.1, CA-CAR-02.4, CA-CAR-12.1, CA-CAR-12.2, CA-CAR-12.5, CA-CAR-12.6, CA-CAR-12.8,
     * CA-CAR-12.9, CA-CAR-12.10, CA-CAR-10.1, CA-CAR-10.8, CA-CAR-08.7
     */
    public function test_new_revisions(): void {
        global $DB;
        $first = $this->complete();
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $type = syllabus_revision_target::TYPE;
        $this->assert_rejected('status', fn() => syllabus_service::open_revision($this->laura, $subjectid, 'formal', 'Errata.'));
        decision_service::submit($this->valeria, $type, $first);
        $this->approve($first);
        $hash = syllabus_service::fingerprint($first);
        // The approved revision fixes its evaluation: no strategy or relation is added or removed (CA-EVA-06.1).
        $strategy = (int) $DB->get_field(
            item_service::TABLE,
            'id',
            ['revid' => $first, 'kind' => item_service::STRATEGY],
            IGNORE_MULTIPLE
        );
        $catalogitemid = (int) $DB->get_field(item_service::TABLE, 'catalogitemid', ['id' => $strategy]);
        $this->assert_denied(fn() => item_service::add(
            $this->laura,
            $first,
            item_service::STRATEGY,
            ['catalogitemid' => $catalogitemid]
        ));
        $this->assert_denied(fn() => item_service::set_links($this->laura, $strategy, item_service::LINK_OBJECTIVES, []));
        $this->assert_denied(fn() => item_service::delete($this->laura, $strategy));

        $this->assert_rejected('reason', fn() => syllabus_service::open_revision($this->laura, $subjectid, 'formal', ''));
        $this->assert_rejected('classification', fn() => syllabus_service::open_revision($this->laura, $subjectid, 'x', 'M.'));
        $this->assert_denied(fn() => syllabus_service::open_revision($this->valeria, $subjectid, 'formal', 'Ortografía.'));
        $second = syllabus_service::open_revision($this->laura, $subjectid, 'formal', 'Ortografía (ficticio).');
        $revision = syllabus_service::get_revision($second);
        $this->assertSame('10106A r2', syllabus_service::label($revision, '10106'));
        $this->assertSame([], array_filter(validator::findings($second), fn($f) => $f->severity === validator::BLOCKING));
        $this->assertCount(
            $DB->count_records(item_service::TABLE, ['revid' => $first]),
            $DB->get_records(item_service::TABLE, ['revid' => $second])
        );
        $this->assert_rejected('status', fn() => syllabus_service::open_revision($this->laura, $subjectid, 'formal', 'Otra.'));

        syllabus_service::reclassify($this->laura, $second, 'substantive', 'Cambia un objetivo (ficticio).');
        $this->assertSame('10106B r1', syllabus_service::label(syllabus_service::get_revision($second), '10106'));
        $syllabusid = (int) $revision->syllabusid;
        $this->assertSame($first, (int) $DB->get_field(syllabus_service::TABLE, 'currentrevid', ['id' => $syllabusid]));

        decision_service::submit($this->laura, $type, $second);
        $this->approve($second);
        $this->assertSame(syllabus_service::HISTORIC, $this->rev_status($first));
        $this->assertSame(syllabus_service::CURRENT, $this->rev_status($second));
        $this->assertSame($hash, syllabus_service::fingerprint($first));
        $this->assertSame(1, $DB->count_records(syllabus_service::REVISIONS, ['syllabusid' => $syllabusid,
            'status' => syllabus_service::CURRENT]));
    }

    /**
     * The collaborator submits only within the dates of the assignment, both ends included, in Bogota time.
     *
     * Criterios: CA-CAR-08.5
     */
    public function test_submit_within_the_dates_of_the_assignment(): void {
        $revid = $this->complete();
        $type = syllabus_revision_target::TYPE;
        $at = fn(string $instant) => $this->mock_clock_with_frozen(
            (new \DateTimeImmutable($instant, new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        foreach (['2026-11-30 23:59:59', '2026-12-16 00:00:00'] as $instant) {
            $at($instant);
            $this->assert_denied(fn() => decision_service::submit($this->valeria, $type, $revid));
        }
        foreach (['2026-12-01 00:00:00', '2026-12-15 23:59:59'] as $instant) {
            $at($instant);
            decision_service::submit($this->valeria, $type, $revid);
            $this->assertSame(syllabus_service::PENDING, $this->rev_status($revid));
            decision_service::withdraw($this->valeria, $type, $revid, 'Prueba de fechas (ficticio).');
        }
    }

    /**
     * During a current substitution the principal does not return the revision; the substitute does, and the
     * decision is recorded on behalf of the principal (D-015).
     *
     * Criterios: CA-CAR-09.6
     */
    public function test_substitute_returns_during_the_substitution(): void {
        global $DB;
        $revid = $this->complete();
        $type = syllabus_revision_target::TYPE;
        decision_service::submit($this->valeria, $type, $revid);
        $substitute = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $substitute,
            'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => (int) $this->pilot['units']['adm']->id,
            'principalid' => (int) $this->pilot['assignments']['laura']->id,
            'startdate' => '2026-12-01',
            'enddate' => '2026-12-31',
        ]);
        $note = 'Ajustar la bibliografía (ficticio).';
        $this->assert_denied(fn() => decision_service::send_back($this->laura, $type, $revid, $note, $this->seen($revid)));
        decision_service::send_back($substitute, $type, $revid, $note, $this->seen($revid));
        $this->assertSame(syllabus_service::DRAFT, $this->rev_status($revid));
        $decision = $DB->get_record('local_syllabus_decision', ['targetid' => $revid, 'actorid' => $substitute], '*', MUST_EXIST);
        $this->assertSame('substitute', $decision->capacity);
    }

    /**
     * Deleting the personal data of a collaborator who wrote an approved revision keeps its authorship and history
     * whole: they are evidence (D-038).
     *
     * Criterios: CA-CAR-17.6
     */
    public function test_privacy_keeps_the_authorship_of_an_approved_revision(): void {
        global $DB;
        $revid = $this->complete();
        decision_service::submit($this->valeria, syllabus_revision_target::TYPE, $revid);
        $this->approve($revid);
        $before = [
            $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid]),
            $DB->count_records('local_syllabus_history', ['actorid' => $this->valeria]),
            $DB->count_records('local_syllabus_decision', ['actorid' => $this->valeria]),
        ];
        $this->assertGreaterThan(0, $before[1]);
        $user = \core_user::get_user($this->valeria);
        $contextlist = new \core_privacy\local\request\approved_contextlist(
            $user,
            'local_syllabus',
            [\context_system::instance()->id]
        );
        \local_syllabus\privacy\provider::delete_data_for_user($contextlist);
        $this->assertEquals($before, [
            $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid]),
            $DB->count_records('local_syllabus_history', ['actorid' => $this->valeria]),
            $DB->count_records('local_syllabus_decision', ['actorid' => $this->valeria]),
        ]);
    }

    /**
     * A formal correction is approved only with the confirmation that it keeps the academic meaning, and the decision
     * records its classification.
     *
     * Criterios: CA-CAR-12.7, CA-CAR-10.2, CA-CAR-10.5
     */
    public function test_formal_correction_needs_confirmation(): void {
        global $DB;
        $first = $this->complete();
        $type = syllabus_revision_target::TYPE;
        decision_service::submit($this->valeria, $type, $first);
        $this->approve($first, [], true, false);
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $second = syllabus_service::open_revision($this->laura, $subjectid, 'formal', 'Errata en una temática (ficticio).');
        decision_service::submit($this->laura, $type, $second);
        $this->assert_rejected('formalconfirm', fn() => $this->approve($second, [], true, false));
        $this->assert_rejected('act', fn() => $this->approve($second, [], false));
        $decisionid = $this->approve($second);
        $this->assertSame('formal', $DB->get_field('local_syllabus_decision', 'classification', ['id' => $decisionid]));
    }

    /**
     * Curricular versions follow the Latin alphabet and go on with two letters.
     *
     * Criterios: CA-CAR-12.3
     */
    public function test_next_letter(): void {
        $this->assertSame('O', syllabus_service::next_letter('N'));
        $this->assertSame('AA', syllabus_service::next_letter('Z'));
        $this->assertSame('AB', syllabus_service::next_letter('AA'));
        $this->assertSame('BA', syllabus_service::next_letter('AZ'));
        $this->assert_rejected('classification', fn() => syllabus_service::next_letter('ZZ'));
    }

    /**
     * Revisions are ordered in the curricular sequence: Z before AA, AZ before BA, and the revision number inside the
     * same curricular version, never by the plain order of strings (Codex S15 H5).
     *
     * Criterios: CA-CAR-12.3, CA-SEG-08.5
     */
    public function test_curricular_order_of_revisions(): void {
        $rev = fn(string $letter, int $revnum): \stdClass => (object) ['letter' => $letter, 'revnum' => $revnum];
        $this->assertLessThan(0, syllabus_service::compare_revisions($rev('Z', 1), $rev('AA', 1)));
        $this->assertGreaterThan(0, syllabus_service::compare_revisions($rev('AA', 1), $rev('Z', 3)));
        $this->assertLessThan(0, syllabus_service::compare_revisions($rev('AZ', 2), $rev('BA', 1)));
        $this->assertLessThan(0, syllabus_service::compare_revisions($rev('B', 1), $rev('B', 2)));
        $this->assertSame(0, syllabus_service::compare_revisions($rev('C', 2), $rev('C', 2)));
        $list = [$rev('AA', 1), $rev('Z', 2), $rev('B', 1), $rev('Z', 1)];
        usort($list, [syllabus_service::class, 'compare_revisions']);
        $this->assertSame(['B1', 'Z1', 'Z2', 'AA1'], array_map(fn($r) => $r->letter . $r->revnum, $list));
    }
}
