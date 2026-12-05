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
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\workflow\file_access;
use local_syllabus\local\workflow\hasher;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(delivery_service::class)]
#[CoversClass(resource_service::class)]
#[CoversClass(source_service::class)]
#[CoversClass(delivery_target::class)]
#[CoversClass(file_access::class)]
/**
 * Tests of the elaboration of academic inputs (HU-INS-01 to HU-INS-07, HU-INS-14).
 *
 * Every unit, subject, text and person is fictitious (D-005). The clock is frozen on 2027-03-01 12:00:00
 * America/Bogota: Andrés is the academic lead of 104, Marta its supervisor, Julián the inputs collaborator of 10401
 * (2027-02-01 to 2027-06-30) and Laura the lead of another unit. The revision A1 of 10401 is approved and current, with
 * two final topics, an objective, a strategy and a source planned for the first topic.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\delivery\delivery_service
 * @covers     \local_syllabus\local\delivery\resource_service
 * @covers     \local_syllabus\local\delivery\source_service
 * @covers     \local_syllabus\local\workflow\delivery_target
 * @covers     \local_syllabus\local\workflow\file_access
 */
final class delivery_service_test extends \advanced_testcase {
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
     * A full delivery takes every final topic; a partial one the chosen ones; scopes in progress do not overlap.
     *
     * Criterios: CA-INS-01.1, CA-INS-01.2, CA-INS-01.4, CA-INS-01.5
     */
    public function test_start_full_and_partial(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $this->assertEqualsCanonicalizing($this->finals, array_keys($topics));
        $delivery = $DB->get_record(delivery_service::TABLE, ['id' => $id]);
        $this->assertSame(delivery_service::DRAFT, $delivery->status);
        $this->assertSame($this->revid, (int) $delivery->syllabusrevid);
        foreach ($topics as $dtid) {
            $this->assertSame(delivery_service::TOPIC_PENDING, $this->topic_status($dtid));
        }
        // Any topic already in a delivery in progress is refused (Q-48).
        $this->assert_rejected('scope', fn() => delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$this->finals[0]]
        ));

        $DB->delete_records(delivery_service::TOPICS, ['deliveryid' => $id]);
        $DB->delete_records(delivery_service::TABLE, ['id' => $id]);
        $partial = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$this->finals[1]]
        );
        $this->assertSame([$this->finals[1]], array_map('intval', $DB->get_fieldset_select(
            delivery_service::TOPICS,
            'topicid',
            'deliveryid = ?',
            [$partial]
        )));
        // The other topic may still get its own partial delivery.
        $other = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$this->finals[0]]
        );
        $this->assertNotSame($partial, $other);
        $this->assert_rejected('topics', fn() => delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            []
        ));
        $parent = (int) $DB->get_field(item_service::TABLE, 'parentid', ['id' => $this->finals[0]]);
        $this->assert_rejected('topics', fn() => delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$parent]
        ));
    }

    /**
     * A partial delivery with some final topics keeps its scope; choosing every final topic is the full scope, which the
     * page tells the user instead of leaving it to be guessed (AG-37).
     *
     * Criterios: CA-INS-01.1, CA-INS-01.2, CA-INS-01.4
     */
    public function test_partial_scope_is_kept_unless_it_is_every_topic(): void {
        global $DB;
        $some = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            [$this->finals[1]]
        );
        $this->assertSame(delivery_service::PARTIAL, delivery_service::get($some)->scope);
        $DB->delete_records(delivery_service::TOPICS, ['deliveryid' => $some]);
        $DB->delete_records(delivery_service::TABLE, ['id' => $some]);

        $all = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $this->revid,
            delivery_service::PARTIAL,
            $this->finals
        );
        $this->assertSame(delivery_service::FULL, delivery_service::get($all)->scope);
    }

    /**
     * A delivery starts only on the current revision, and only the lead of the owner unit starts it.
     *
     * Criterios: CA-INS-01.3, CA-INS-01.6, CA-INS-01.7
     */
    public function test_start_current_revision_and_permissions(): void {
        global $DB;
        $this->assert_rejected('revid', fn() => delivery_service::start(
            $this->andres,
            (int) $this->pilot['subjects']['10402']->id,
            (int) $this->pilot['revisions']['10402']->id,
            delivery_service::FULL
        ));
        $working = syllabus_service::open_revision($this->andres, $this->subjectid, syllabus_service::FORMAL, 'Errata.');
        $this->assert_rejected('revid', fn() => delivery_service::start(
            $this->andres,
            $this->subjectid,
            $working,
            delivery_service::FULL
        ));
        $this->assert_denied(fn() => delivery_service::start(
            $this->julian,
            $this->subjectid,
            $this->revid,
            delivery_service::FULL
        ));
        $this->assert_denied(fn() => delivery_service::start(
            $this->laura,
            $this->subjectid,
            $this->revid,
            delivery_service::FULL
        ));
        $this->assert_denied(fn() => delivery_service::start(
            $this->marta,
            $this->subjectid,
            $this->revid,
            delivery_service::FULL
        ));
        $this->assertSame(0, $DB->count_records(delivery_service::TABLE));
    }

    /**
     * The collaborator saves partial progress; a stale save is refused and the first one kept; the lead does not write
     * while there is a current collaborator, and does when the assignment has ended.
     *
     * Criterios: CA-INS-03.2, CA-INS-03.3, CA-INS-03.4, CA-INS-03.7, CA-INS-03.10, CA-INS-03.11, CA-INS-06.1
     */
    public function test_save_topic_versions_and_editors(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $dtid = $topics[$this->finals[0]];
        $seen = $this->version($dtid);
        $this->assertTrue(delivery_service::save_topic($this->julian, $dtid, ['guidingquestion' => '<p>Pregunta A</p>'], $seen));
        $this->assertSame(delivery_service::TOPIC_INPROGRESS, $this->topic_status($dtid));
        $this->assertFalse(delivery_service::save_topic(
            $this->julian,
            $dtid,
            ['guidingquestion' => '<p>Pregunta A</p>'],
            $this->version($dtid)
        ));
        // A second editor who loaded the old version is refused; the first save stays.
        $this->assert_rejected('lockversion', fn() => delivery_service::save_topic(
            $this->julian,
            $dtid,
            ['guidingquestion' => '<p>Pregunta B</p>'],
            $seen
        ));
        $this->assertSame('<p>Pregunta A</p>', $DB->get_field(delivery_service::TOPICS, 'guidingquestion', ['id' => $dtid]));
        // The lead only reads while Julián is current (D-060); the supervisor and other units never write.
        foreach ([$this->andres, $this->marta, $this->laura] as $userid) {
            $this->assert_denied(fn() => delivery_service::save_topic($userid, $dtid, ['example' => 'x'], $this->version($dtid)));
        }
        $this->assert_rejected('development', fn() => delivery_service::save_topic(
            $this->julian,
            $dtid,
            ['development' => str_repeat('a', delivery_service::MAX_TEXT + 1)],
            $this->version($dtid)
        ));

        // After the assignment ends Julián is out and the lead writes (CA-INS-03.8, D-060).
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-07-02 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $this->assert_denied(fn() => delivery_service::save_topic(
            $this->julian,
            $dtid,
            ['example' => 'x'],
            $this->version($dtid)
        ));
        $this->assertTrue(delivery_service::save_topic(
            $this->andres,
            $dtid,
            ['example' => '<p>Ejemplo</p>'],
            $this->version($dtid)
        ));
        $this->assertNotEmpty($DB->get_records('local_syllabus_history', ['entitytype' => delivery_service::ENTITY,
            'entityid' => $id, 'action' => 'delivery_topic_save']));
    }

    /**
     * A topic is marked as developed only with its minimums; any later change moves it back to in progress.
     *
     * Criterios: CA-INS-06.2, CA-INS-06.3, CA-INS-06.4, CA-INS-06.5, CA-INS-06.7
     */
    public function test_minimums_and_progress(): void {
        [$id, $topics] = $this->full_delivery();
        $dtid = $topics[$this->finals[0]];
        $this->assert_rejected('minimums', fn() => delivery_service::mark_developed($this->julian, $dtid));
        // Without the disciplinary development the topic cannot be marked, whatever else it holds (D-102).
        delivery_service::save_topic($this->julian, $dtid, [
            'guidingquestion' => '<p>Pregunta</p>',
            'development' => '<p>&nbsp;</p>',
            'example' => '<p>Ejemplo (ficticio).</p>',
        ], $this->version($dtid));
        $row = (object) ['guidingquestion' => '<p>Pregunta</p>', 'development' => '<p>&nbsp;</p>',
            'example' => '<p>Ejemplo (ficticio).</p>', 'application' => null];
        $this->assertSame(['development'], delivery_service::missing_minimums($row));
        $this->assert_rejected('minimums', fn() => delivery_service::mark_developed($this->julian, $dtid));
        // The guiding question and the development are the only minimums: example and application are optional (D-102).
        delivery_service::save_topic(
            $this->julian,
            $dtid,
            ['development' => '<p>Desarrollo</p>', 'example' => null, 'suggestedres' => '<p>Un pódcast (ficticio).</p>'],
            $this->version($dtid)
        );
        $this->assertSame([], delivery_service::missing_minimums((object) [
            'guidingquestion' => '<p>Pregunta</p>', 'development' => '<p>Desarrollo</p>',
            'example' => null, 'application' => null,
        ]));
        $this->assert_denied(fn() => delivery_service::mark_developed($this->marta, $dtid));
        delivery_service::mark_developed($this->julian, $dtid);
        $this->assertSame(delivery_service::TOPIC_DEVELOPED, $this->topic_status($dtid));
        $this->assertSame(['developed' => 1, 'total' => 2, 'percent' => 50], delivery_service::progress($id));
        delivery_service::save_topic($this->julian, $dtid, ['contextualization' => '<p>Contexto</p>'], $this->version($dtid));
        $this->assertSame(delivery_service::TOPIC_INPROGRESS, $this->topic_status($dtid));
        $this->assertSame(0, delivery_service::progress($id)['developed']);
    }

    /**
     * A resource needs its fields and exactly one of file or link, inside the scope; it reopens developed topics.
     *
     * Criterios: CA-INS-04.1, CA-INS-04.2, CA-INS-04.5, CA-INS-04.9, CA-INS-03.9
     */
    public function test_resources(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $dtid = $topics[$this->finals[0]];
        $this->develop_all([$dtid]);
        $resourceid = resource_service::save($this->julian, $id, 0, $this->resource(), [$dtid]);
        $this->assertSame(delivery_service::TOPIC_INPROGRESS, $this->topic_status($dtid));
        $this->assertSame([$dtid], array_values(resource_service::for_delivery($id)[$resourceid]->topics));

        $this->assert_rejected('url', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            ['url' => 'javascript:alert(1)'] + $this->resource(),
            [$dtid]
        ));
        $this->assert_rejected('file', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            ['url' => ''] + $this->resource(),
            [$dtid]
        ));
        $this->assert_rejected('url', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            $this->resource(),
            [$dtid],
            $this->draft_file($this->julian, 'guia.pdf', 'ficticio')
        ));
        $this->assert_rejected('intention', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            ['intention' => ' '] + $this->resource(),
            [$dtid]
        ));
        $this->assert_rejected('topics', fn() => resource_service::save($this->julian, $id, 0, $this->resource(), []));
        $this->assert_rejected('topics', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            $this->resource(),
            [$dtid + 1000]
        ));
        $retired = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_catalog_item([
            'catalogtype' => catalog_service::TYPE_RESOURCETYPE, 'code' => 'retirado', 'name' => 'Retirado (ficticio)',
            'status' => catalog_service::ARCHIVED,
        ]);
        $this->assert_rejected('typeid', fn() => resource_service::save(
            $this->julian,
            $id,
            0,
            ['typeid' => (int) $retired->id] + $this->resource(),
            [$dtid]
        ));

        $withfile = resource_service::save($this->julian, $id, 0, ['url' => '', 'usecondition' => resource_service::PENDING]
            + $this->resource(), [$dtid], $this->draft_file($this->julian, 'guia.pdf', 'ficticio'));
        $this->assertNotNull(resource_service::file($withfile));
        $this->assertSame(1, resource_service::pending_count($id));
        $this->assert_denied(fn() => resource_service::save($this->marta, $id, $withfile, $this->resource(), [$dtid]));
        resource_service::delete($this->julian, $withfile);
        $this->assertNull(resource_service::file($withfile));
        $this->assertFalse($DB->record_exists(resource_service::TOPICS, ['resourceid' => $withfile]));
    }

    /**
     * The sources come from the bibliography of the revision; a not pertinent one needs its reason; the syllabus does
     * not change.
     *
     * Criterios: CA-INS-04.7, CA-INS-04.8
     */
    public function test_sources(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $dtid = $topics[$this->finals[0]];
        $sources = source_service::for_topic($this->revid, $this->finals[0], $dtid);
        $this->assertTrue($sources[$this->source]->planned);
        $this->assertFalse($sources[$this->source]->used);
        $this->assert_rejected('source' . $this->source, fn() => source_service::save(
            $this->julian,
            $dtid,
            [$this->source => ['notpertinent' => true, 'note' => ' ']]
        ));
        $this->assert_rejected('source' . $this->source, fn() => source_service::save(
            $this->julian,
            $dtid,
            [$this->source => ['used' => true, 'notpertinent' => true, 'note' => 'x']]
        ));
        $this->assert_rejected('sources', fn() => source_service::save(
            $this->julian,
            $dtid,
            [$this->finals[1] => ['used' => true]]
        ));
        source_service::save($this->julian, $dtid, [$this->source => ['notpertinent' => true, 'note' => 'Edición agotada.']]);
        $this->assertCount(1, source_service::not_pertinent($id));
        source_service::save($this->julian, $dtid, [$this->source => ['used' => true]]);
        $this->assertTrue(source_service::for_topic($this->revid, $this->finals[0], $dtid)[$this->source]->used);
        $this->assertSame([], source_service::not_pertinent($id));
        // The syllabus never changes (RN-INS-27).
        $this->assertSame(2, $DB->count_records(item_service::RELATIONS, ['revid' => $this->revid,
            'kind' => item_service::REL_SOURCE_TOPIC]));
    }

    /**
     * A file of the inputs is served only to whoever may download the files of its delivery, by any link; a missing
     * file and a denied one get the same answer, and an expired collaborator gets nothing.
     *
     * Criterios: CA-INS-05.2, CA-INS-05.3, CA-INS-05.4, CA-INS-14.2, CA-INS-14.5, CA-INS-14.1
     */
    public function test_file_download(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $dtid = $topics[$this->finals[0]];
        $resourceid = resource_service::save(
            $this->julian,
            $id,
            0,
            ['url' => ''] + $this->resource(),
            [$dtid],
            $this->draft_file($this->julian, 'guia.pdf', 'ficticio')
        );
        $get = fn(int $userid, string $area, int $itemid, string $name = 'guia.pdf') => file_access::delivery_file(
            $userid,
            $area,
            $itemid,
            '/',
            $name
        );
        foreach ([$this->julian, $this->andres, $this->marta] as $userid) {
            $this->assertNotNull($get($userid, resource_service::FILEAREA, $resourceid), "user $userid");
        }
        $outsider = (int) $this->getDataGenerator()->create_user()->id;
        foreach ([$this->laura, $outsider] as $userid) {
            $this->assertNull($get($userid, resource_service::FILEAREA, $resourceid));
        }
        $this->assertNull($get($this->julian, resource_service::FILEAREA, $resourceid, 'otro.pdf'));
        $this->assertNull($get($this->julian, resource_service::FILEAREA, $resourceid + 1000));
        $this->assertNull($get($this->julian, 'unknownarea', $resourceid));

        // An image of the disciplinary development follows the same rule.
        $draft = $this->draft_file($this->julian, 'grafica.png', 'png ficticio');
        delivery_service::save_topic($this->julian, $dtid, [
            'development' => '<p><img src="@@PLUGINFILE@@/grafica.png" alt="Gráfica"></p>',
            'developmentdraft' => $draft,
        ], $this->version($dtid));
        $this->assertNotNull($get($this->julian, delivery_service::DEVAREA, $dtid, 'grafica.png'));
        $this->assertNull($get($this->laura, delivery_service::DEVAREA, $dtid, 'grafica.png'));

        // Another image with the same name and the same text is an edit and changes the fingerprint (Codex S9-S10, 1).
        $html = '<p><img src="@@PLUGINFILE@@/grafica.png" alt="Gráfica"></p>';
        $before = hasher::hash(delivery_service::content($id));
        $version = $this->version($dtid);
        $this->assertTrue(delivery_service::save_topic($this->julian, $dtid, [
            'development' => $html,
            'developmentdraft' => $this->draft_file($this->julian, 'grafica.png', 'otra png ficticia'),
        ], $version));
        $this->assertSame($version + 1, $this->version($dtid));
        $this->assertNotSame($before, hasher::hash(delivery_service::content($id)));
        // The page that showed the earlier image is stale now.
        $this->assert_rejected('lockversion', fn() => delivery_service::save_topic($this->julian, $dtid, [
            'development' => $html,
            'developmentdraft' => $this->draft_file($this->julian, 'grafica.png', 'png ficticio'),
        ], $version));
        // Format 1 (a delivery submitted before 0.8.3) does not see the images.
        $old = delivery_service::content($id, 1)['topics'];
        $this->assertArrayNotHasKey('images', reset($old));

        // The link picker of the editor takes any file: an HTML page or an SVG never reaches the area (stored XSS).
        $unsafe = ['pagina.html' => '<script>alert(1)</script>', 'dibujo.svg' => '<svg xmlns="http://www.w3.org/2000/svg"/>'];
        foreach ($unsafe as $name => $body) {
            $version = $this->version($dtid);
            $this->assert_rejected('development', fn() => delivery_service::save_topic($this->julian, $dtid, [
                'development' => '<p><a href="@@PLUGINFILE@@/' . $name . '">Enlace</a></p>',
                'developmentdraft' => $this->draft_file($this->julian, $name, $body),
            ], $version));
            $this->assertNull($get($this->julian, delivery_service::DEVAREA, $dtid, $name));
        }
        // A draft is moved only for the session user that the service authorises.
        $draft = $this->draft_file($this->julian, 'otra.png', 'png ficticio');
        $this->setUser($this->andres);
        try {
            delivery_service::save_topic($this->julian, $dtid, ['developmentdraft' => $draft], $this->version($dtid));
            $this->fail('A draft of another user was saved.');
        } catch (\coding_exception $e) {
            $this->assertStringContainsString('session user', $e->getMessage());
        }

        // A suspended account reads nothing, even with a current assignment.
        $DB->set_field('user', 'suspended', 1, ['id' => $this->julian]);
        $this->assertNull($get($this->julian, resource_service::FILEAREA, $resourceid));
        $DB->set_field('user', 'suspended', 0, ['id' => $this->julian]);

        // The last second of the assignment still downloads; the first second after it does not, and the file stays.
        $at = fn(string $when) => $this->mock_clock_with_frozen(
            (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $at('2027-06-30 23:59:59');
        $this->assertNotNull($get($this->julian, resource_service::FILEAREA, $resourceid));
        $at('2027-07-01 00:00:00');
        $this->assertNull($get($this->julian, resource_service::FILEAREA, $resourceid));
        $this->assertNotNull($get($this->andres, resource_service::FILEAREA, $resourceid));
        $this->assertNotNull(resource_service::file($resourceid));
    }

    /**
     * The delivery is submitted only with every topic developed; pending, nobody edits it; the author or the lead
     * withdraws it; neither the approval nor the return goes without the rubric.
     *
     * Criterios: CA-INS-07.1, CA-INS-07.2, CA-INS-07.3, CA-INS-07.4, CA-INS-03.8, CA-APR-07.1, CA-APR-07.2, CA-INS-14.1
     */
    public function test_submit_and_withdraw(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $this->assert_rejected('blockers', fn() => decision_service::submit($this->julian, delivery_target::TYPE, $id));
        $this->develop_all($topics);
        $this->assert_denied(fn() => decision_service::submit($this->andres, delivery_target::TYPE, $id));
        $at = fn(string $when) => $this->mock_clock_with_frozen(
            (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $at('2027-07-01 00:00:00');
        $this->assert_denied(fn() => decision_service::submit($this->julian, delivery_target::TYPE, $id));
        $at('2027-06-30 23:59:59');
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $this->assertSame(delivery_service::PENDING, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        $dtid = reset($topics);
        $this->assert_denied(fn() => delivery_service::save_topic($this->julian, $dtid, ['example' => 'x'], $this->version($dtid)));
        $this->assert_denied(fn() => resource_service::save($this->julian, $id, 0, $this->resource(), [$dtid]));
        $this->assert_denied(fn() => decision_service::withdraw($this->marta, delivery_target::TYPE, $id, 'Motivo'));

        $record = $DB->get_record(delivery_service::TABLE, ['id' => $id], 'contenthash, lockversion');
        // Neither approving nor returning goes without the rubric of sufficiency (D-027, S10).
        $this->assert_rejected('rubric_coverage', fn() => decision_service::approve($this->andres, delivery_target::TYPE, $id, [
            'contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion,
        ]));
        $seen = ['contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion];
        $this->assert_rejected(
            'rubric_coverage',
            fn() => decision_service::send_back($this->andres, delivery_target::TYPE, $id, 'Causa (ficticio).', $seen)
        );
        $this->assertSame(delivery_service::PENDING, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));

        decision_service::withdraw($this->andres, delivery_target::TYPE, $id, 'Ajustar ejemplos (ficticio).');
        $this->assertSame(delivery_service::DRAFT, $DB->get_field(delivery_service::TABLE, 'status', ['id' => $id]));
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        decision_service::withdraw($this->julian, delivery_target::TYPE, $id, 'Me faltó un recurso (ficticio).');
        $this->assertCount(4, decision_service::decisions_of(delivery_target::TYPE, [$id], 10));
    }

    /**
     * Another inputs collaborator of the subject does not withdraw a submission that is not theirs; an archived subject
     * leaves its draft delivery read-only (review of S7 and S8, findings 1 and 2).
     *
     * Criterios: CA-APR-07.3, CA-APR-07.4
     */
    public function test_withdraw_by_another_collaborator_and_archived_subject(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $this->develop_all($topics);
        $other = (int) $this->getDataGenerator()->create_user(['firstname' => 'Paula', 'lastname' => 'Rey'])->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $other, 'role' => \local_syllabus\local\access\policy::ROLE_INPUTCOLLAB,
            'unitid' => $this->pilot['units']['cba']->id, 'subjectid' => $this->subjectid,
            'startdate' => '2027-02-01', 'enddate' => '2027-06-30',
        ]);
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        $this->assertFalse(decision_service::can_withdraw($other, delivery_target::TYPE, $id));
        $this->assert_denied(fn() => decision_service::withdraw($other, delivery_target::TYPE, $id, 'No es mía (ficticio).'));
        $this->assertTrue(decision_service::can_withdraw($this->julian, delivery_target::TYPE, $id));
        // The author whose assignment ended no longer withdraws it; the lead does (RN-APR-14).
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-07-01 00:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        $this->assert_denied(fn() => decision_service::withdraw($this->julian, delivery_target::TYPE, $id, 'Tarde (ficticio).'));
        decision_service::withdraw($this->andres, delivery_target::TYPE, $id, 'Ajuste (ficticio).');

        // Without a current collaborator the lead writes, until the subject is archived: then it only reads.
        $dtid = reset($topics);
        $this->assertTrue(delivery_service::save_topic(
            $this->andres,
            $dtid,
            ['example' => '<p>Otro</p>'],
            $this->version($dtid)
        ));
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->subjectid]);
        $this->assert_denied(fn() => delivery_service::save_topic(
            $this->andres,
            $dtid,
            ['example' => 'x'],
            $this->version($dtid)
        ));
        $this->assertNotNull(delivery_service::require_view($this->andres, $id));
    }

    /**
     * A delivery on a revision that is no longer current is kept but not submitted.
     *
     * Criterios: CA-INS-07.5
     */
    public function test_revision_not_current_blocks_submission(): void {
        global $DB;
        [$id, $topics] = $this->full_delivery();
        $this->develop_all($topics);
        // A later revision becomes current (fictitious shortcut of HU-CAR-12).
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_syllabus_revision([
            'subjectid' => $this->subjectid, 'revnum' => 2, 'status' => syllabus_service::CURRENT,
        ]);
        $this->assert_rejected('blockers', fn() => decision_service::submit($this->julian, delivery_target::TYPE, $id));
        $this->assertTrue($DB->record_exists(delivery_service::TABLE, ['id' => $id]));
    }
}
