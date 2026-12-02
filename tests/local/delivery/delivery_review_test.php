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

namespace local_syllabus\local\delivery;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\workflow\hasher;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(rubric::class)]
#[CoversClass(comment_service::class)]
#[CoversClass(migration_service::class)]
#[CoversClass(delivery_target::class)]
#[CoversClass(syllabus_service::class)]
/**
 * Tests of the review of academic inputs (HU-INS-08 to HU-INS-13, HU-INS-15, HU-EQU-05) and of the snapshot of an
 * approved syllabus (D-086 d).
 *
 * Every unit, subject, text and person is fictitious (D-005). The clock is frozen on 2027-03-01 12:00:00
 * America/Bogota: Andrés is the academic lead of 104, Marta its supervisor, Julián the inputs collaborator of 10401
 * (2027-02-01 to 2027-06-30), Laura the lead of another unit and Elena a teacher who becomes disciplinary reviewer.
 * The revision A1 of 10401 is approved and current, with two final topics, an objective, a strategy and a source.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\delivery\rubric
 * @covers     \local_syllabus\local\delivery\comment_service
 * @covers     \local_syllabus\local\delivery\migration_service
 * @covers     \local_syllabus\local\workflow\delivery_target
 * @covers     \local_syllabus\local\syllabus\syllabus_service
 */
final class delivery_review_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Academic lead of 104. */
    private int $andres;

    /** @var int Inputs collaborator of 10401. */
    private int $julian;

    /** @var int Supervisor of 104. */
    private int $marta;

    /** @var int Academic lead of 101, another unit. */
    private int $laura;

    /** @var int Subject 10401. */
    private int $subjectid;

    /** @var int Current revision of 10401. */
    private int $revid;

    /** @var int[] Final topics of the revision: limits and derivatives. */
    private array $finals;

    /** @var int Source of the bibliography, planned for the first topic. */
    private int $source;

    /** @var int Teacher who becomes disciplinary reviewer. */
    private int $elena;

    /**
     * Creates the pilot, approves the revision of 10401 with two final topics and freezes the clock.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-03-01 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->andres = (int) $this->pilot['users']['andres']->id;
        $this->julian = (int) $this->pilot['users']['julian']->id;
        $this->marta = (int) $this->pilot['users']['marta']->id;
        $this->laura = (int) $this->pilot['users']['laura']->id;
        $this->subjectid = (int) $this->pilot['subjects']['10401']->id;
        // The pilot delivery sits on the draft revision; these tests start their own on the approved one.
        $DB->delete_records(delivery_service::TABLE, ['id' => $this->pilot['deliveries']['10401']->id]);
        $this->revid = $this->approved_revision();
        $this->elena = (int) $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Vargas'])->id;
    }

    /**
     * Completes and approves the revision A1 of 10401 as Andrés.
     *
     * @return int Revision, now current.
     */
    private function approved_revision(): int {
        global $DB;
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $user = $this->andres;
        syllabus_service::save_section($user, $revid, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($user, $revid, 7, ['methodology' => 'Resolución de problemas (ficticia).',
            'nospecialcond' => 1]);
        syllabus_service::save_section($user, $revid, 8, ['evalhorizon' => 'Evaluación formativa (ficticia).']);
        $objective = item_service::add($user, $revid, item_service::OBJECTIVE, [
            'title' => 'Calcular límites y derivadas (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $unit = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Cálculo', 'parentid' => 0]);
        $limits = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Límites', 'parentid' => $unit]);
        $derivatives = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Derivadas', 'parentid' => $unit]);
        foreach ([$limits, $derivatives] as $topic) {
            item_service::set_links($user, $topic, item_service::LINK_OBJECTIVES, [$objective]);
        }
        $this->source = item_service::add($user, $revid, item_service::SOURCE, [
            'description' => 'Autor ficticio (2019). Cálculo diferencial. Editorial ficticia.',
            'classification' => item_service::BASIC,
        ]);
        item_service::link_source($user, $this->source, $limits, ['chapters' => '1']);
        item_service::link_source($user, $this->source, $derivatives, ['chapters' => '2']);
        $strategy = item_service::add($user, $revid, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-03']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        decision_service::submit($user, syllabus_revision_target::TYPE, $revid);
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        decision_service::approve($user, syllabus_revision_target::TYPE, $revid, [
            'contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion,
        ], [
            'acknowledged' => [],
            'actdraftitemid' => $this->draft_file($user, 'acta-ficticia.pdf', "%PDF-1.4\n%ficticia\n"),
            'selfapproval' => true,
            'formalconfirm' => true,
        ]);
        $this->finals = [$limits, $derivatives];
        return $revid;
    }

    /**
     * Draft area of a user with one file; the user becomes the session user.
     *
     * @param int $userid User.
     * @param string $filename File name.
     * @param string $content Content.
     * @return int Draft item id.
     */
    private function draft_file(int $userid, string $filename, string $content): int {
        // The File API moves the draft area of the session user, as the page does.
        $this->setUser($userid);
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
     * Starts a full delivery as Andrés.
     *
     * @return array{0: int, 1: int[]} Delivery and its topics keyed by final topic.
     */
    private function full_delivery(): array {
        global $DB;
        $id = delivery_service::start($this->andres, $this->subjectid, $this->revid, delivery_service::FULL);
        $topics = $DB->get_records_menu(delivery_service::TOPICS, ['deliveryid' => $id], '', 'topicid, id');
        return [$id, array_map('intval', $topics)];
    }

    /**
     * Texts that meet the minimums of a developed topic.
     *
     * @return array
     */
    private function minimums(): array {
        return [
            'guidingquestion' => '<p>¿Qué ocurre cerca de un punto? (ficticia)</p>',
            'development' => '<p>Desarrollo disciplinar ficticio.</p>',
            'example' => '<p>Ejemplo ficticio.</p>',
        ];
    }

    /**
     * Version of a topic of a delivery.
     *
     * @param int $dtid Topic of the delivery.
     * @return int
     */
    private function version(int $dtid): int {
        global $DB;
        return (int) $DB->get_field(delivery_service::TOPICS, 'lockversion', ['id' => $dtid]);
    }

    /**
     * Status of a topic of a delivery.
     *
     * @param int $dtid Topic of the delivery.
     * @return string
     */
    private function topic_status(int $dtid): string {
        global $DB;
        return (string) $DB->get_field(delivery_service::TOPICS, 'status', ['id' => $dtid]);
    }

    /**
     * Develops every topic of a delivery as Julián.
     *
     * @param int[] $topics Topics of the delivery.
     */
    private function develop_all(array $topics): void {
        foreach ($topics as $dtid) {
            delivery_service::save_topic($this->julian, $dtid, $this->minimums(), $this->version($dtid));
            delivery_service::mark_developed($this->julian, $dtid);
        }
    }

    /**
     * A resource with a link, valid.
     *
     * @return array
     */
    private function resource(): array {
        return [
            'name' => 'Simulador de límites (ficticio)',
            'typeid' => (int) $this->cat[catalog_service::TYPE_RESOURCETYPE]['simulador']->id,
            'url' => 'https://example.com/simulador',
            'authorship' => 'Autor ficticio',
            'usecondition' => 'open',
            'intention' => 'Visualizar la aproximación (ficticia).',
            'guidance' => '',
        ];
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
     * Moves the frozen clock.
     *
     * @param string $when Local time in America/Bogota.
     */
    private function clock_at(string $when): void {
        $this->mock_clock_with_frozen((new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp());
    }

    /**
     * A full delivery, developed by Julián and submitted.
     *
     * @return array{0: int, 1: int[]} Delivery and its topics keyed by final topic.
     */
    private function pending_delivery(): array {
        [$id, $topics] = $this->full_delivery();
        $this->develop_all($topics);
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        return [$id, $topics];
    }

    /**
     * What the decider saw of a delivery.
     *
     * @param int $id Delivery.
     * @return array
     */
    private function seen(int $id): array {
        global $DB;
        $record = $DB->get_record(delivery_service::TABLE, ['id' => $id], 'contenthash, lockversion');
        return ['contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion];
    }

    /**
     * What the confirmation of a migration or a correspondence showed of a delivery.
     *
     * @param int $id Delivery.
     * @return array
     */
    private function confirmed(int $id): array {
        $delivery = delivery_service::get($id);
        return ['torevid' => (int) $delivery->currentrevid, 'lockversion' => (int) $delivery->lockversion];
    }

    /**
     * A rubric with every criterion in one rating, and some changes.
     *
     * @param array $changes Ratings or entries keyed by criterion.
     * @return array
     */
    private function rubric(array $changes = []): array {
        $rubric = [];
        foreach (rubric::CRITERIA as $criterion) {
            $rubric[$criterion] = ['rating' => rubric::SUFFICIENT, 'notes' => '', 'topics' => []];
        }
        foreach ($changes as $criterion => $change) {
            $rubric[$criterion] = (is_array($change) ? $change : ['rating' => $change]) + $rubric[$criterion];
        }
        return $rubric;
    }

    /**
     * Approves a pending delivery as Andrés with the five criteria in sufficient.
     *
     * @param int $id Delivery.
     * @param array $acknowledged Warnings acknowledged.
     * @return int Decision.
     */
    private function approve(int $id, array $acknowledged = []): int {
        return decision_service::approve($this->andres, delivery_target::TYPE, $id, $this->seen($id), [
            'rubric' => $this->rubric(),
            'acknowledged' => $acknowledged,
        ]);
    }

    /**
     * Opens, completes and approves a new revision of 10401 as Andrés.
     *
     * @param string $classification formal or substantive.
     * @param callable|null $edit Changes on the working revision, given its id.
     * @return int Revision, now current.
     */
    private function new_revision(string $classification, ?callable $edit = null): int {
        global $DB;
        $revid = syllabus_service::open_revision($this->andres, $this->subjectid, $classification, 'Ajuste (ficticio).');
        if ($edit) {
            $edit($revid);
        }
        decision_service::submit($this->andres, syllabus_revision_target::TYPE, $revid);
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        decision_service::approve($this->andres, syllabus_revision_target::TYPE, $revid, [
            'contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion,
        ], [
            'acknowledged' => array_keys((new syllabus_revision_target())->warnings(
                (new syllabus_revision_target())->load($revid)
            )),
            'actdraftitemid' => $this->draft_file($this->andres, 'acta-ficticia.pdf', "%PDF-1.4\n%ficticia\n"),
            'selfapproval' => true,
            'formalconfirm' => true,
        ]);
        return $revid;
    }

    /**
     * Item of a revision with the same logical key as an item of another one.
     *
     * @param int $itemid Item.
     * @param int $revid Other revision.
     * @return int
     */
    private function same_item(int $itemid, int $revid): int {
        global $DB;
        $key = $DB->get_field(item_service::TABLE, 'logicalkey', ['id' => $itemid]);
        return (int) $DB->get_field(item_service::TABLE, 'id', ['revid' => $revid, 'logicalkey' => $key]);
    }

    /**
     * The approval fixes code, name, credits, hours, course type, modality and requisites; the fingerprint of the
     * approved revision reproduces itself from the snapshot, whatever the identity says later; the owner unit stays as
     * current context; a revision approved before 0.8.2 gets its snapshot on upgrade (D-086 d).
     *
     * Criterios: CA-CAR-17.3, CA-CAR-02.1
     */
    public function test_snapshot_of_approved_syllabus(): void {
        global $DB, $CFG;
        require_once($CFG->dirroot . '/local/syllabus/db/upgradelib.php');
        $revision = $DB->get_record(syllabus_service::REVISIONS, ['id' => $this->revid]);
        $snapshot = json_decode((string) $revision->snapshot, true);
        $this->assertSame('10401', $snapshot['code']);
        $subject = $DB->get_record('local_syllabus_subject', ['id' => $this->subjectid]);
        $this->assertSame($subject->name, $snapshot['name']);
        $this->assertSame((int) $subject->credits, $snapshot['credits']);
        $this->assertSame((int) $subject->modalityid ? (int) $subject->modalityid : null, $snapshot['modality']['id'] ?? null);
        $this->assertArrayHasKey('coursetype', $snapshot);
        $this->assertSame([], $snapshot['requisites']);
        $approved = $DB->get_field(decision_service::TABLE, 'contenthash', ['targettype' => syllabus_revision_target::TYPE,
            'targetid' => $this->revid, 'action' => decision_service::APPROVE]);

        // The identity changes afterwards: the approved revision keeps what was approved.
        $DB->update_record('local_syllabus_subject', (object) ['id' => $this->subjectid, 'name' => 'Otro nombre (ficticio)',
            'credits' => (int) $subject->credits + 1, 'hoursindep' => (int) $subject->hoursindep + 48]);
        $DB->set_field('local_syllabus_unit', 'name', 'Unidad renombrada (ficticia)', ['id' => $subject->unitid]);
        $identification = syllabus_service::identification($this->revid);
        $this->assertTrue($identification->fixed);
        $this->assertSame($subject->name, $identification->name);
        $this->assertSame((int) $subject->credits, $identification->credits);
        $this->assertSame('Unidad renombrada (ficticia)', $identification->unit->name);
        $this->assertSame($approved, hasher::hash(syllabus_service::content($this->revid)));

        // A working revision reads the identity as it is now.
        $draft = syllabus_service::open_revision($this->andres, $this->subjectid, 'formal', 'Ajuste (ficticio).');
        $working = syllabus_service::identification($draft);
        $this->assertFalse($working->fixed);
        $this->assertSame('Otro nombre (ficticio)', $working->name);

        // Upgrade: a current revision without snapshot takes the identity of today.
        $DB->set_field(syllabus_service::REVISIONS, 'snapshot', null, ['id' => $this->revid]);
        $this->assertSame(1, local_syllabus_backfill_snapshots());
        $this->assertSame('Otro nombre (ficticio)', syllabus_service::identification($this->revid)->name);
    }

    /**
     * A delivery approved in a group keeps its own decision with the five criteria in sufficient and the common
     * reference of the operation (D-095 a); the inputs collaborator, who is not lead, may not approve it in a group.
     *
     * Criterios: CA-APR-08.1, CA-APR-08.4
     */
    public function test_grouped_approval_of_deliveries(): void {
        global $DB;
        [$id] = $this->pending_delivery();
        $key = decision_service::batch_key(delivery_target::TYPE, $id);
        $adapter = decision_service::adapter(delivery_target::TYPE);
        $this->assertSame('denied', decision_service::batch_exclusion($this->julian, $adapter, $adapter->load($id)));
        $preview = decision_service::batch_preview($this->andres, [$key]);
        $this->assertSame([$key], array_column($preview['included'], 'key'));

        $item = ['type' => delivery_target::TYPE, 'id' => $id] + $this->seen($id);
        $result = decision_service::approve_batch($this->andres, $preview['token'], [$item]);

        $this->assertSame([$key], array_keys($result['approved']));
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $result['approved'][$key]], '*', MUST_EXIST);
        $this->assertSame((int) $result['batchid'], (int) $decision->batchid);
        $ratings = $DB->get_records_menu(rubric::TABLE, ['decisionid' => $decision->id], '', 'criterion, rating');
        $this->assertCount(5, $ratings);
        $this->assertSame([rubric::SUFFICIENT], array_values(array_unique(array_map('intval', $ratings))));
        $this->assertSame('approved', $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
    }

    /**
     * The rubric has five criteria, two critical, without totals; only the five in sufficient approve, explicitly; the
     * approval records who, when, the revision, the scope and the rubric, and the delivery is read only after it.
     *
     * Criterios: CA-INS-08.1, CA-INS-08.2, CA-INS-08.3, CA-INS-08.4, CA-INS-08.6, CA-INS-15.1
     */
    public function test_rubric_and_approval(): void {
        global $DB;
        $this->assertSame(['coverage', 'rigor', 'coherence', 'intention', 'grounding'], rubric::CRITERIA);
        $this->assertSame(['coverage', 'rigor'], rubric::CRITICAL);
        [$id, $topics] = $this->pending_delivery();

        $this->assert_rejected('rubric', fn() => decision_service::approve(
            $this->andres,
            delivery_target::TYPE,
            $id,
            $this->seen($id),
            ['rubric' => $this->rubric(['intention' => rubric::PARTIAL])]
        ));
        $this->assert_rejected('rubric_grounding', fn() => decision_service::approve(
            $this->andres,
            delivery_target::TYPE,
            $id,
            $this->seen($id),
            ['rubric' => $this->rubric(['grounding' => ['rating' => null]])]
        ));
        // A full rubric without the approval leaves it pending (RN-INS-46).
        $this->assertSame(delivery_service::PENDING, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));

        $sink = $this->redirectEvents();
        $decisionid = $this->approve($id);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\delivery_approved
        ));
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame('pending', $events[0]->other['from']);
        $this->assertSame('approved', $events[0]->other['to']);
        $this->assertSame($this->revid, $events[0]->other['syllabusrevid']);
        $this->assertArrayNotHasKey('development', $events[0]->other);

        $this->assertSame(delivery_service::APPROVED, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame($this->andres, (int) $decision->actorid);
        $this->assertSame('principal', $decision->capacity);
        $ratings = rubric::of_decisions([$decisionid])[$decisionid];
        $this->assertCount(5, $ratings);
        foreach ($ratings as $entry) {
            $this->assertSame(rubric::SUFFICIENT, $entry['rating']);
        }
        $history = $DB->get_records('local_syllabus_history', ['entitytype' => 'delivery', 'entityid' => $id,
            'action' => 'decision_approve']);
        $details = json_decode(reset($history)->details, true);
        $this->assertSame(rubric::CAUSE_NONE, $details['rubric']['cause']);

        // Approved: nobody edits texts, resources or files any more; everything stays readable.
        $dtid = reset($topics);
        $this->assert_denied(fn() => delivery_service::save_topic($this->julian, $dtid, ['example' => 'x'], $this->version($dtid)));
        $this->assert_denied(fn() => delivery_service::save_topic($this->andres, $dtid, ['example' => 'x'], $this->version($dtid)));
        $this->assert_denied(fn() => resource_service::save($this->andres, $id, 0, $this->resource(), [$dtid]));
        $this->assertTrue(permission_service::check($this->julian, action::DELIVERY_VIEW, target::delivery($id))->allowed);
    }

    /**
     * Resources pending verification do not block the approval but must be acknowledged, and the approval with warnings
     * is recorded as such.
     *
     * Criterios: CA-INS-08.5
     */
    public function test_pending_resources_are_acknowledged(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $resource = ['usecondition' => resource_service::PENDING] + $this->resource();
        $first = resource_service::save($this->julian, $id, 0, $resource, [reset($topics)]);
        $second = resource_service::save($this->julian, $id, 0, ['name' => 'Lectura (ficticia)'] + $resource, [reset($topics)]);
        $this->develop_all($topics);
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $warnings = (new delivery_target())->warnings((new delivery_target())->load($id));
        $this->assertEqualsCanonicalizing(['resource' . $first, 'resource' . $second], array_keys($warnings));
        $this->assert_rejected('warnings', fn() => $this->approve($id));
        $decisionid = $this->approve($id, array_keys($warnings));
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid]);
        $this->assertSame(decision_service::APPROVEWARN, $decision->action);
        $this->assertCount(2, json_decode($decision->warnings, true));
    }

    /**
     * Only the academic lead of the owner unit decides; the substitute displaces the principal; two simultaneous
     * approvals leave one decision.
     *
     * Criterios: CA-INS-08.8, CA-INS-08.9, CA-INS-08.10, CA-INS-09.7
     */
    public function test_decision_permissions_and_concurrency(): void {
        global $DB;
        [$id] = $this->pending_delivery();
        $seen = $this->seen($id);
        foreach ([$this->laura, $this->marta, $this->julian] as $userid) {
            $this->assert_denied(fn() => decision_service::approve(
                $userid,
                delivery_target::TYPE,
                $id,
                $seen,
                ['rubric' => $this->rubric()]
            ));
            $this->assert_denied(fn() => decision_service::send_back(
                $userid,
                delivery_target::TYPE,
                $id,
                'Motivo',
                $seen,
                ['rubric' => $this->rubric()]
            ));
        }
        // A substitute from 2027-03-01 to 2027-03-10: the principal does not decide on 2027-03-05, the substitute does.
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_assignment(['userid' => $this->elena, 'role' => 'substitute',
            'unitid' => (int) $this->pilot['units']['cba']->id, 'principalid' => (int) $this->pilot['assignments']['andres']->id,
            'startdate' => '2027-03-01', 'enddate' => '2027-03-10']);
        $this->clock_at('2027-03-05 10:00:00');
        $this->assert_denied(fn() => $this->approve($id));
        $decisionid = decision_service::approve($this->elena, delivery_target::TYPE, $id, $seen, ['rubric' => $this->rubric()]);
        $this->assertSame('substitute', $DB->get_field(decision_service::TABLE, 'capacity', ['id' => $decisionid]));
        // The second approval of the same content finds it decided.
        $this->assert_rejected('status', fn() => decision_service::approve(
            $this->elena,
            delivery_target::TYPE,
            $id,
            $seen,
            ['rubric' => $this->rubric()]
        ));
        $this->assertSame(1, $DB->count_records(decision_service::TABLE, ['targettype' => delivery_target::TYPE,
            'targetid' => $id, 'action' => decision_service::APPROVE]));
    }

    /**
     * A return names the affected topics of a critical criterion and records its principal cause; the collaborator sees
     * it and edits again; the indicators count it under the critical criterion.
     *
     * Criterios: CA-INS-09.1, CA-INS-09.2, CA-INS-09.3, CA-INS-09.4, CA-INS-09.5, CA-INS-09.6, CA-INS-15.1
     */
    public function test_return_with_principal_cause(): void {
        global $DB;
        [$id, $topics] = $this->pending_delivery();
        $dtid = (int) end($topics);
        $partial = ['rigor' => ['rating' => rubric::PARTIAL, 'topics' => []]];
        $this->assert_rejected('rubric_rigor', fn() => decision_service::send_back(
            $this->andres,
            delivery_target::TYPE,
            $id,
            'Ajustar (ficticio).',
            $this->seen($id),
            ['rubric' => $this->rubric($partial)]
        ));
        $this->assert_rejected('rubric_rigor', fn() => decision_service::send_back(
            $this->andres,
            delivery_target::TYPE,
            $id,
            'Ajustar (ficticio).',
            $this->seen($id),
            ['rubric' => $this->rubric(['rigor' => ['rating' => rubric::PARTIAL,
            'topics' => [999999]]])]
        ));
        // Every criterion in sufficient still needs an observation of the reason.
        $this->assert_rejected('reason', fn() => decision_service::send_back(
            $this->andres,
            delivery_target::TYPE,
            $id,
            '  ',
            $this->seen($id),
            ['rubric' => $this->rubric()]
        ));

        $sink = $this->redirectEvents();
        $mails = $this->redirectMessages();
        $decisionid = decision_service::send_back(
            $this->andres,
            delivery_target::TYPE,
            $id,
            'Profundizar 1.2 (ficticio).',
            $this->seen($id),
            ['rubric' => $this->rubric(['rigor' => ['rating' => rubric::PARTIAL, 'topics' => [$dtid],
            'notes' => 'Faltan fuentes (ficticio).']])]
        );
        $returned = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\delivery_returned
        ));
        $sink->close();
        $messages = $mails->get_messages();
        $mails->close();
        $this->assertSame('draft', $returned[0]->other['to']);
        $this->assertSame(delivery_service::DRAFT, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $this->assertSame('rigor', rubric::principal_cause(rubric::of_decisions([$decisionid])[$decisionid]));
        $last = rubric::last_return($id);
        $this->assertSame([$dtid], $last->rubric['rigor']['topics']);
        $this->assertSame('Profundizar 1.2 (ficticio).', $last->reason);
        // The collaborator who submitted it learns the return with its observations.
        $this->assertCount(1, $messages);
        $this->assertSame($this->julian, (int) $messages[0]->useridto);
        $this->assertStringContainsString('Profundizar 1.2', $messages[0]->fullmessage);
        foreach ($topics as $topic) {
            // The return does not change the state of the developed topics.
            $this->assertSame(delivery_service::TOPIC_DEVELOPED, $this->topic_status($topic));
        }
        delivery_service::save_topic($this->julian, $dtid, ['example' => '<p>Otro ejemplo (ficticio).</p>'], $this->version($dtid));
        delivery_service::mark_developed($this->julian, $dtid);

        // A second return only for a non-critical criterion, without topics.
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $second = decision_service::send_back(
            $this->andres,
            delivery_target::TYPE,
            $id,
            'Coherencia (ficticio).',
            $this->seen($id),
            ['rubric' => $this->rubric(['coherence' => rubric::INSUFFICIENT])]
        );
        $this->assertSame('coherence', rubric::principal_cause(rubric::of_decisions([$second])[$second]));
        $counts = rubric::indicators((int) $this->pilot['units']['cba']->id);
        $this->assertSame(['coverage' => 0, 'rigor' => 1, 'noncritical' => 1, 'none' => 0], $counts);
    }

    /**
     * The disciplinary reviewer of one delivery reads it and its syllabus, comments while assigned, and never edits nor
     * decides; the lead reads the comments, the collaborator does not; the comments stay after the assignment.
     *
     * Criterios: CA-EQU-05.1, CA-EQU-05.2, CA-EQU-05.3, CA-INS-10.1, CA-INS-10.2, CA-INS-10.3, CA-INS-10.4, CA-INS-10.5,
     * CA-INS-10.6
     */
    public function test_disciplinary_reviewer(): void {
        global $DB;
        [$id, $topics] = $this->pending_delivery();
        $dtid = (int) reset($topics);
        $start = (new \DateTimeImmutable('2027-03-01', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $end = (new \DateTimeImmutable('2027-03-20', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $this->assert_rejected('timeend', fn() => assignment_service::assign_reviewer(
            $this->andres,
            $id,
            ['userids' => [$this->elena], 'timestart' => $start]
        ));
        $this->assert_denied(fn() => assignment_service::assign_reviewer(
            $this->laura,
            $id,
            ['userids' => [$this->elena], 'timestart' => $start, 'timeend' => $end]
        ));
        $assignmentid = assignment_service::assign_reviewer(
            $this->andres,
            $id,
            ['userids' => [$this->elena], 'timestart' => $start, 'timeend' => $end]
        );
        $this->assertSame($id, (int) $DB->get_field('local_syllabus_assignment', 'deliveryid', ['id' => $assignmentid]));
        // The page of the delivery names who reviews it from the discipline (AG-41).
        $reviewers = assignment_service::delivery_reviewers($id);
        $this->assertCount(1, $reviewers);
        $this->assertSame($this->elena, (int) reset($reviewers)->userid);
        $this->assertSame([], assignment_service::delivery_reviewers($id + 1000));

        // Reads the delivery, its files and its exact revision of the syllabus.
        $this->assertTrue(permission_service::check($this->elena, action::DELIVERY_VIEW, target::delivery($id))->allowed);
        $this->assertTrue(permission_service::check($this->elena, action::FILE_DOWNLOAD, target::delivery($id))->allowed);
        $this->assertTrue(permission_service::check(
            $this->elena,
            action::SYLLABUS_VIEW,
            target::syllabus_revision($this->revid)
        )->allowed);
        $commentid = comment_service::add($this->elena, $id, $dtid, 'Revisar la definición formal (ficticio).');
        $comment = $DB->get_record(comment_service::TABLE, ['id' => $commentid]);
        $this->assertSame($this->elena, (int) $comment->userid);
        $this->assertSame(comment_service::ON_TOPIC, $comment->targettype);
        $this->assertCount(1, comment_service::for_delivery($this->andres, $id));
        $this->assertCount(1, comment_service::for_delivery($this->marta, $id));
        $this->assertCount(0, comment_service::for_delivery($this->julian, $id));
        $this->assert_rejected('topic', fn() => comment_service::add($this->elena, $id, 999999, 'x'));

        // Never edits, values, decides nor withdraws.
        $this->assert_denied(fn() => delivery_service::save_topic($this->elena, $dtid, ['example' => 'x'], $this->version($dtid)));
        $this->assert_denied(fn() => resource_service::save($this->elena, $id, 0, $this->resource(), [$dtid]));
        $this->assert_denied(fn() => decision_service::approve(
            $this->elena,
            delivery_target::TYPE,
            $id,
            $this->seen($id),
            ['rubric' => $this->rubric()]
        ));
        $this->assert_denied(fn() => decision_service::send_back(
            $this->elena,
            delivery_target::TYPE,
            $id,
            'x',
            $this->seen($id),
            ['rubric' => $this->rubric()]
        ));
        $this->assert_denied(fn() => decision_service::withdraw($this->elena, delivery_target::TYPE, $id, 'x'));

        // Another delivery of the same subject is not in its scope.
        $other = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_delivery([
            'subjectid' => $this->subjectid,
            'syllabusrevid' => $this->revid,
        ])->id;
        $this->assertFalse(permission_service::check($this->elena, action::DELIVERY_VIEW, target::delivery($other))->allowed);
    }

    /**
     * The assignment of a reviewer ends at the last second of its final day; the comments stay; the decision is only
     * the lead's.
     *
     * Criterios: CA-INS-10.5, CA-INS-10.6
     */
    public function test_reviewer_dates_and_decision(): void {
        global $DB;
        [$id, $topics] = $this->pending_delivery();
        $start = (new \DateTimeImmutable('2027-03-01', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $end = (new \DateTimeImmutable('2027-03-20', new \DateTimeZone('America/Bogota')))->getTimestamp();
        assignment_service::assign_reviewer($this->andres, $id, ['userids' => [$this->elena], 'timestart' => $start,
            'timeend' => $end]);
        $this->clock_at('2027-03-20 23:59:59');
        comment_service::add($this->elena, $id, 0, 'Comentario general (ficticio).');
        $this->clock_at('2027-03-21 00:00:00');
        $this->assert_denied(fn() => comment_service::add($this->elena, $id, 0, 'Tarde (ficticio).'));
        $this->assertFalse(permission_service::check($this->elena, action::DELIVERY_VIEW, target::delivery($id))->allowed);
        $this->assertCount(1, comment_service::for_delivery($this->andres, $id));
        $decisionid = $this->approve($id);
        $this->assertSame($this->andres, (int) $DB->get_field(decision_service::TABLE, 'actorid', ['id' => $decisionid]));
    }

    /**
     * A new delivery from an approved one copies texts, resources and files without the approval; the approved one
     * stays as it is until the new one is approved, and then is superseded; only one derived delivery at a time.
     *
     * Criterios: CA-INS-11.1, CA-INS-11.2, CA-INS-11.3, CA-INS-11.4, CA-INS-11.5
     */
    public function test_new_delivery_from_approved(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $this->assert_rejected('status', fn() => migration_service::derive($this->andres, $id, $this->confirmed($id)));
        $resourceid = resource_service::save($this->julian, $id, 0, $this->resource(), [reset($topics)]);
        $this->develop_all($topics);
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $this->assert_rejected('status', fn() => migration_service::derive($this->andres, $id, $this->confirmed($id)));
        $this->approve($id);
        $before = hasher::hash(delivery_service::content($id));

        $this->assert_denied(fn() => migration_service::derive($this->julian, $id, $this->confirmed($id)));
        $this->assert_denied(fn() => migration_service::derive($this->laura, $id, $this->confirmed($id)));
        // A page older than the origin (a correspondence confirmed meanwhile) is refused (Codex S9-S10, 5).
        $stale = ['lockversion' => $this->confirmed($id)['lockversion'] - 1] + $this->confirmed($id);
        $this->assert_rejected('status', fn() => migration_service::derive($this->andres, $id, $stale));
        $newid = migration_service::derive($this->andres, $id, $this->confirmed($id));
        $new = $DB->get_record(delivery_service::TABLE, ['id' => $newid]);
        $this->assertSame(delivery_service::DRAFT, $new->status);
        $this->assertSame($id, (int) $new->originid);
        $this->assertSame($this->revid, (int) $new->syllabusrevid);
        $this->assertSame(2, $DB->count_records(delivery_service::TOPICS, ['deliveryid' => $newid]));
        $this->assertSame(1, $DB->count_records(resource_service::TABLE, ['deliveryid' => $newid]));
        $this->assertCount(0, rubric::of_decisions(array_keys($DB->get_records(
            decision_service::TABLE,
            ['targettype' => delivery_target::TYPE, 'targetid' => $newid]
        ))));
        $this->assert_rejected('origin', fn() => migration_service::derive($this->andres, $id, $this->confirmed($id)));

        // Editing the new one leaves the approved one as it was.
        $copy = (int) $DB->get_field(delivery_service::TOPICS, 'id', ['deliveryid' => $newid, 'topicid' => $this->finals[0]]);
        delivery_service::save_topic($this->julian, $copy, ['example' => '<p>Nuevo (ficticio).</p>'], $this->version($copy));
        $this->assertSame($before, hasher::hash(delivery_service::content($id)));
        $this->assertSame(delivery_service::APPROVED, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $this->assertNotEmpty($DB->get_record(resource_service::TABLE, ['id' => $resourceid]));

        delivery_service::mark_developed($this->julian, $copy);
        decision_service::submit($this->julian, delivery_target::TYPE, $newid);
        $this->approve($newid);
        $this->assertSame(delivery_service::SUPERSEDED, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $this->assertSame($before, hasher::hash(delivery_service::content($id)));
    }

    /**
     * A formal correction leaves the deliveries on the previous revision and tells who works on them; only the lead
     * confirms the correspondence, which moves the delivery to the new revision and keeps the previous link.
     *
     * Criterios: CA-INS-12.2, CA-INS-12.4, CA-INS-12.5, CA-INS-12.6, CA-INS-12.7, CA-INS-11.3
     */
    public function test_formal_correction_and_correspondence(): void {
        global $DB;
        [$id] = $this->pending_delivery();
        $this->approve($id);
        $mails = $this->redirectMessages();
        $r2 = $this->new_revision('formal');
        // The notices about deliveries go in an ad hoc task, in batches (Codex S9-S10, H9).
        $this->runAdhocTasks(\local_syllabus\task\notify_deliveries::class);
        $messages = $mails->get_messages();
        $mails->close();
        $recipients = array_map(fn($m) => (int) $m->useridto, array_filter(
            $messages,
            fn($m) => str_contains((string) $m->subject, '10401A r1')
        ));
        $this->assertEqualsCanonicalizing([$this->andres, $this->julian], array_values(array_unique($recipients)));

        // Nothing moved by itself.
        $this->assertSame($this->revid, (int) $DB->get_field(delivery_service::TABLE, 'syllabusrevid', ['id' => $id]));
        $this->assertSame(delivery_service::APPROVED, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $this->assertSame('relink', migration_service::offer(delivery_service::get($id)));
        $this->assert_rejected('revision', fn() => migration_service::preview($this->andres, $id));

        $this->assert_denied(fn() => migration_service::relink($this->julian, $id, '', $this->confirmed($id)));
        $this->assert_denied(fn() => migration_service::relink($this->marta, $id, '', $this->confirmed($id)));
        $approvedhash = (string) $DB->get_field(delivery_service::TABLE, 'contenthash', ['id' => $id]);
        migration_service::relink($this->andres, $id, 'Corrección de redacción (ficticio).', $this->confirmed($id));
        $this->assertSame($r2, (int) $DB->get_field(delivery_service::TABLE, 'syllabusrevid', ['id' => $id]));
        // The inputs block keeps the provenance: what the decision approved and the correspondence apart (Codex H2).
        $package = delivery_service::package($id);
        $this->assertSame($r2, $package['syllabusrevid']);
        $this->assertSame($this->revid, $package['approved']['syllabusrevid']);
        $this->assertSame($approvedhash, $package['approved']['contenthash']);
        $this->assertCount(1, $package['corrections']);
        $this->assertSame($this->revid, $package['corrections'][0]['fromrevid']);
        $this->assertSame($r2, $package['corrections'][0]['torevid']);
        $this->assertSame($approvedhash, $package['corrections'][0]['oldhash']);
        $this->assertSame($package['contenthash'], $package['corrections'][0]['newhash']);
        $this->assertSame($this->andres, $package['corrections'][0]['actorid']);
        // A reference fixed before is still read after the delivery is replaced (HU-INS-11).
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::SUPERSEDED, ['id' => $id]);
        $this->assert_rejected('status', fn() => delivery_service::package($id));
        $this->assertSame($id, delivery_service::package($id, true)['deliveryid']);
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::APPROVED, ['id' => $id]);
        foreach ($DB->get_records(delivery_service::TOPICS, ['deliveryid' => $id]) as $row) {
            $this->assertSame($r2, (int) $DB->get_field(item_service::TABLE, 'revid', ['id' => $row->topicid]));
        }
        $entry = $DB->get_record('local_syllabus_history', ['entitytype' => 'delivery', 'entityid' => $id,
            'action' => 'delivery_relink']);
        $details = json_decode($entry->details, true);
        $this->assertSame($this->revid, $details['fromrevid']);
        $this->assertSame($r2, $details['torevid']);
        $this->assertSame('Corrección de redacción (ficticio).', $details['note']);
        $this->assertSame($this->andres, (int) $entry->actorid);
        $this->assertSame('', migration_service::offer(delivery_service::get($id)));
    }

    /**
     * The assistant of migration classifies the topics without writing, then creates a draft on the new version with
     * the coincident and affected developments, marks the affected and new ones for review, approves nothing and
     * leaves the origin untouched; it runs once per origin, for the lead or the collaborator, and keeps an audit entry.
     *
     * Criterios: CA-INS-12.1, CA-INS-12.3, CA-INS-12.7, CA-INS-13.1, CA-INS-13.2, CA-INS-13.3, CA-INS-13.4, CA-INS-13.6,
     * CA-INS-13.7, CA-INS-13.8, CA-INS-13.9, CA-INS-15.1
     */
    public function test_migration_assistant(): void {
        global $DB;
        [$id, $topics] = $this->pending_delivery();
        $before = hasher::hash(delivery_service::content($id));
        $this->assert_rejected('revision', fn() => migration_service::preview($this->andres, $id));

        // Version B: «Límites» changes its text, «Derivadas» stays, a new topic «Integrales» appears.
        $rb = $this->new_revision('substantive', function (int $revid): void {
            $limits = $this->same_item($this->finals[0], $revid);
            item_service::update($this->andres, $limits, ['title' => 'Límites y continuidad']);
            $parent = (int) $GLOBALS['DB']->get_field(item_service::TABLE, 'parentid', ['id' => $limits]);
            $new = item_service::add($this->andres, $revid, item_service::TOPIC, ['title' => 'Integrales', 'parentid' => $parent]);
            $objective = (int) array_key_first(item_service::items($revid, item_service::OBJECTIVE));
            item_service::set_links($this->andres, $new, item_service::LINK_OBJECTIVES, [$objective]);
        });
        // The pending delivery on A1 is kept as it was and is not approved (QN-INS-2).
        $this->assertSame($before, hasher::hash(delivery_service::content($id)));
        $this->assert_rejected('blockers', fn() => $this->approve($id));
        $this->assert_denied(fn() => migration_service::relink($this->andres, $id, '', $this->confirmed($id)));

        $classes = migration_service::preview($this->andres, $id);
        $count = array_map('count', $classes);
        $this->assertSame([migration_service::COINCIDENT => 1, migration_service::AFFECTED => 1, migration_service::NEW => 1,
            migration_service::DELETED => 0], $count);
        $this->assertSame('Límites y continuidad', $classes[migration_service::AFFECTED][0]['title']);
        $this->assertSame(0, $DB->count_records_select(delivery_service::TABLE, 'originid = :id', ['id' => $id]));

        $this->assert_denied(fn() => migration_service::migrate($this->laura, $id, $this->confirmed($id)));
        $this->assert_denied(fn() => migration_service::migrate($this->marta, $id, $this->confirmed($id)));
        $sink = $this->redirectEvents();
        $newid = migration_service::migrate($this->julian, $id, $this->confirmed($id));
        $events = array_values(array_filter($sink->get_events(), fn($e) => $e instanceof \local_syllabus\event\delivery_migrated));
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertSame($newid, (int) $events[0]->objectid);

        $new = $DB->get_record(delivery_service::TABLE, ['id' => $newid]);
        $this->assertSame(delivery_service::DRAFT, $new->status);
        $this->assertSame($rb, (int) $new->syllabusrevid);
        $this->assertSame($id, (int) $new->originid);
        $this->assertSame(delivery_service::FULL, $new->scope);
        $rows = $DB->get_records(delivery_service::TOPICS, ['deliveryid' => $newid]);
        $this->assertCount(3, $rows);
        $bytitle = [];
        foreach ($rows as $row) {
            $bytitle[(string) $DB->get_field(item_service::TABLE, 'title', ['id' => $row->topicid])] = $row;
        }
        $this->assertSame(delivery_service::TOPIC_INPROGRESS, $bytitle['Derivadas']->status);
        $this->assertSame(0, (int) $bytitle['Derivadas']->needsreview);
        $this->assertNotEmpty($bytitle['Derivadas']->development);
        $this->assertSame(delivery_service::TOPIC_INPROGRESS, $bytitle['Límites y continuidad']->status);
        $this->assertSame(1, (int) $bytitle['Límites y continuidad']->needsreview);
        $this->assertSame(delivery_service::TOPIC_PENDING, $bytitle['Integrales']->status);
        $this->assertSame(1, (int) $bytitle['Integrales']->needsreview);
        $this->assertNull($bytitle['Integrales']->development);

        // The origin is untouched, still pending on A1; the new one is not approved.
        $this->assertSame($before, hasher::hash(delivery_service::content($id)));
        $this->assertSame(delivery_service::PENDING, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $this->assertSame([], decision_service::decisions(delivery_target::TYPE, $newid));
        $this->assert_rejected('origin', fn() => migration_service::migrate($this->andres, $id, $this->confirmed($id)));
        $entry = $DB->get_record('local_syllabus_history', ['entitytype' => 'delivery', 'entityid' => $newid,
            'action' => 'delivery_migrate']);
        $details = json_decode($entry->details, true);
        $this->assertSame($id, $details['originid']);
        $this->assertSame($this->julian, (int) $entry->actorid);
        $this->assertCount(1, $details['classes'][migration_service::NEW]);
        // A delivery on the current version does not migrate.
        $this->assert_rejected('revision', fn() => migration_service::preview($this->andres, $newid));
        // Back to draft, the origin on A1 confirms no correspondence with B1: that is the assistant's job.
        decision_service::withdraw($this->andres, delivery_target::TYPE, $id, 'Pasa a B (ficticio).');
        $this->assert_rejected('revision', fn() => migration_service::relink($this->andres, $id, '', $this->confirmed($id)));
    }

    /**
     * The package reads only an approved delivery: a partial one gives only its topics, its exact revision and the
     * mark «partial», and a resource pending verification comes with that condition.
     *
     * Criterios: CA-INS-15.2, CA-INS-15.3, CA-INS-15.4
     */
    public function test_package_of_approved_delivery(): void {
        $id = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$this->finals[0]]
        );
        $topics = array_map('intval', $GLOBALS['DB']->get_records_menu(
            delivery_service::TOPICS,
            ['deliveryid' => $id],
            '',
            'topicid, id'
        ));
        resource_service::save(
            $this->julian,
            $id,
            0,
            ['usecondition' => resource_service::PENDING] + $this->resource(),
            [reset($topics)]
        );
        $this->develop_all($topics);
        $this->assert_rejected('status', fn() => delivery_service::package($id));
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $this->assert_rejected('status', fn() => delivery_service::package($id));
        $warnings = (new delivery_target())->warnings((new delivery_target())->load($id));
        $this->approve($id, array_keys($warnings));

        $package = delivery_service::package($id);
        $this->assertTrue($package['partial']);
        $this->assertSame($this->revid, $package['syllabusrevid']);
        $this->assertSame('A', $package['letter']);
        $this->assertCount(1, $package['topics']);
        $this->assertSame('Límites', $package['topics'][0]['title']);
        $this->assertTrue($package['resources'][0]['pendingverification']);
        $this->assertSame($this->andres, $package['approved']['actorid']);
    }

    /**
     * Safeguards of the review: the collaborator of the subject is never its reviewer, a principal displaced by a
     * substitute only reads the comments, the reviewer reads only the revision of its delivery, the correspondence
     * never drops a source in use nor runs against a revision or a version that the user did not see, and an archived
     * subject leaves every delivery read only.
     *
     * Criterios: CA-EQU-05.2, CA-INS-10.2, CA-INS-12.5, CA-INS-12.7, CA-PRO-05.3
     */
    public function test_review_safeguards(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $dtid = (int) reset($topics);
        source_service::save($this->julian, $dtid, [$this->source => ['used' => true, 'notpertinent' => false, 'note' => '']]);
        $this->develop_all($topics);
        decision_service::submit($this->julian, delivery_target::TYPE, $id);

        // The inputs collaborator of the subject does not review its inputs (QN-INS-9).
        $start = (new \DateTimeImmutable('2027-03-01', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $end = (new \DateTimeImmutable('2027-03-20', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $this->assert_rejected('userids', fn() => assignment_service::assign_reviewer(
            $this->andres,
            $id,
            ['userids' => [$this->julian], 'timestart' => $start, 'timeend' => $end]
        ));
        assignment_service::assign_reviewer(
            $this->andres,
            $id,
            ['userids' => [$this->elena], 'timestart' => $start, 'timeend' => $end]
        );

        // During a substitution the principal reads the comments and does not write them (D-078).
        $tomas = (int) $this->getDataGenerator()->create_user(['firstname' => 'Tomás', 'lastname' => 'Rey'])->id;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_assignment(['userid' => $tomas, 'role' => 'substitute',
            'unitid' => (int) $this->pilot['units']['cba']->id, 'principalid' => (int) $this->pilot['assignments']['andres']->id,
            'startdate' => '2027-03-01', 'enddate' => '2027-03-10']);
        $this->clock_at('2027-03-05 10:00:00');
        comment_service::add($this->elena, $id, 0, 'Comentario del revisor (ficticio).');
        $this->assert_denied(fn() => comment_service::add($this->andres, $id, 0, 'x'));
        $this->assertCount(1, comment_service::for_delivery($this->andres, $id));
        comment_service::add($tomas, $id, 0, 'Comentario del suplente (ficticio).');

        $this->clock_at('2027-03-15 10:00:00');
        $this->approve($id);
        // The formal correction replaces the source that the delivery uses with another one.
        $old = $this->source;
        $r2 = $this->new_revision('formal', function (int $revid) use ($DB, $old): void {
            $source = item_service::add($this->andres, $revid, item_service::SOURCE, [
                'description' => 'Otro autor ficticio (2021). Cálculo. Editorial ficticia.',
                'classification' => item_service::BASIC,
            ]);
            foreach ($this->finals as $final) {
                item_service::link_source($this->andres, $source, $this->same_item($final, $revid), ['chapters' => '1']);
            }
            $previous = $this->same_item($old, $revid);
            $relations = $DB->get_fieldset_select(
                item_service::RELATIONS,
                'id',
                'kind = :kind AND fromitemid = :id',
                ['kind' => item_service::REL_SOURCE_TOPIC, 'id' => $previous]
            );
            foreach ($relations as $relid) {
                item_service::unlink_source($this->andres, (int) $relid);
            }
            item_service::delete($this->andres, $previous);
        });

        // The reviewer reads the revision of its delivery, not the new one.
        $this->assertTrue(permission_service::check(
            $this->elena,
            action::SYLLABUS_VIEW,
            target::syllabus_revision($this->revid)
        )->allowed);
        $this->assertFalse(permission_service::check($this->elena, action::SYLLABUS_VIEW, target::syllabus_revision($r2))->allowed);

        // What the user saw prevails: an older revision or version is rejected before anything else.
        $stale = ['torevid' => $this->revid] + $this->confirmed($id);
        $this->assert_rejected('status', fn() => migration_service::relink($this->andres, $id, '', $stale));
        // The approved content never loses the use of a source in silence: the assistant applies instead.
        $before = hasher::hash(delivery_service::content($id));
        $this->assert_rejected('revision', fn() => migration_service::relink($this->andres, $id, '', $this->confirmed($id)));
        $this->assertSame($before, hasher::hash(delivery_service::content($id)));
        $this->assertSame($this->revid, (int) $DB->get_field(delivery_service::TABLE, 'syllabusrevid', ['id' => $id]));
        $this->assertTrue($DB->record_exists(source_service::TABLE, ['deliverytopicid' => $dtid, 'sourceid' => $old]));

        // An archived subject leaves the approved delivery read only.
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->subjectid]);
        $this->assertSame(target::STATUS_ARCHIVED, target::delivery($id)->status);
        $this->assert_denied(fn() => migration_service::relink($this->andres, $id, '', $this->confirmed($id)));
        $this->assert_denied(fn() => migration_service::migrate($this->andres, $id, $this->confirmed($id)));
        $this->assertTrue(permission_service::check($this->andres, action::DELIVERY_VIEW, target::delivery($id))->allowed);
    }
}
