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
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(revision_diff::class)]
/**
 * Comparison of two revisions of a syllabus and its effects, without automatic changes (HU-CAR-13, D-013, D-014).
 *
 * Every unit, subject, syllabus and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\syllabus\revision_diff
 */
final class revision_diff_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Laura, academic lead of 101. */
    private int $laura;

    /**
     * Creates the pilot with its catalogues and freezes the clock.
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
    }

    /**
     * Approves a revision as Laura with a fictitious act.
     *
     * @param int $revid Revision.
     * @return int Decision.
     */
    private function approve(int $revid): int {
        global $DB;
        decision_service::submit($this->laura, syllabus_revision_target::TYPE, $revid);
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($this->laura)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n%ficticia\n");
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        return decision_service::approve($this->laura, syllabus_revision_target::TYPE, $revid, [
            'contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion,
        ], ['acknowledged' => [], 'actdraftitemid' => $draftid, 'selfapproval' => true, 'formalconfirm' => true]);
    }

    /**
     * 10106 A r1 approved (topics Planeación > Cronograma, one objective, one source and one strategy), a delivery
     * with a development in «Cronograma» and plan ADM-P2 adopting A r1; then B r1 opened, where «Gestión de riesgos»
     * replaces «Cronograma», the objective is rewritten and the justification changes.
     *
     * @return array{0: int, 1: int, 2: int, 3: int} Revisions A and B, delivery and participation.
     */
    private function scenario(): array {
        global $DB;
        $user = $this->laura;
        $subjectid = (int) $this->pilot['subjects']['10106']->id;
        $first = (int) $this->pilot['revisions']['10106']->id;
        syllabus_service::save_section($user, $first, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($user, $first, 7, ['methodology' => 'Proyectos (ficticio).', 'nospecialcond' => 1]);
        syllabus_service::save_section($user, $first, 8, ['evalhorizon' => 'Evaluación formativa (ficticia).']);
        $objective = item_service::add($user, $first, item_service::OBJECTIVE, [
            'title' => 'Planear un proyecto (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $planning = item_service::add($user, $first, item_service::TOPIC, ['title' => 'Planeación', 'parentid' => 0]);
        $schedule = item_service::add($user, $first, item_service::TOPIC, ['title' => 'Cronograma', 'parentid' => $planning]);
        item_service::set_links($user, $schedule, item_service::LINK_OBJECTIVES, [$objective]);
        $source = item_service::add($user, $first, item_service::SOURCE, [
            'description' => 'Autor ficticio (2020). Gestión de proyectos. Editorial ficticia.',
            'classification' => item_service::BASIC,
        ]);
        item_service::link_source($user, $source, $schedule, ['chapters' => '2-3']);
        $strategy = item_service::add($user, $first, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-01']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        $this->approve($first);
        $this->assertSame('current', $DB->get_field(syllabus_service::REVISIONS, 'status', ['id' => $first]));

        $delivery = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_delivery([
            'subjectid' => $subjectid,
            'syllabusrevid' => $first,
            'status' => 'approved',
        ]);
        $DB->insert_record('local_syllabus_delivery_topic', (object) [
            'deliveryid' => $delivery->id,
            'topicid' => $schedule,
            'status' => 'developed',
            'timecreated' => time(),
            'timemodified' => time(),
        ]);
        $planid = plan_service::create($user, (int) $this->pilot['units']['adm']->id, [
            'code' => 'ADM-P2',
            'name' => 'Plan ADM-P2 (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        $participationid = participation_service::add($user, $planid, $subjectid, 3, true);

        $reason = 'Cambio de alcance (ficticio).';
        $second = syllabus_service::open_revision($user, $subjectid, syllabus_service::SUBSTANTIVE, $reason);
        $key = fn(int $itemid): string => (string) $DB->get_field(item_service::TABLE, 'logicalkey', ['id' => $itemid]);
        $copy = fn(int $itemid): int => (int) $DB->get_field(item_service::TABLE, 'id', [
            'revid' => $second,
            'logicalkey' => $key($itemid),
        ]);
        $risks = item_service::add($user, $second, item_service::TOPIC, [
            'title' => 'Gestión de riesgos',
            'parentid' => $copy($planning),
        ]);
        item_service::set_links($user, $risks, item_service::LINK_OBJECTIVES, [$copy($objective)]);
        item_service::link_source($user, $copy($source), $risks, ['chapters' => '5']);
        item_service::set_links($user, $copy($schedule), item_service::LINK_OBJECTIVES, []);
        $relid = (int) $DB->get_field(item_service::RELATIONS, 'id', [
            'revid' => $second,
            'kind' => item_service::REL_SOURCE_TOPIC,
            'toitemid' => $copy($schedule),
        ]);
        item_service::unlink_source($user, $relid);
        item_service::delete($user, $copy($schedule));
        item_service::update($user, $copy($objective), [
            'title' => 'Planear y controlar un proyecto (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        syllabus_service::save_section($user, $second, 2, ['justification' => 'Justificación ficticia ampliada.']);
        return [$first, $second, (int) $delivery->id, $participationid];
    }

    /**
     * The comparison lists by section the topic added and the one removed as structural changes, the rewritten
     * objective with its previous text and the changed justification; the order of the arguments does not matter.
     *
     * Criterios: CA-CAR-13.1
     */
    public function test_changes_by_section(): void {
        [$first, $second] = $this->scenario();
        $diff = revision_diff::compare($this->laura, $second, $first);
        $this->assertEquals($first, $diff->base->id);
        $this->assertSame('10106A r1', $diff->baselabel);
        $this->assertSame('10106B r1', $diff->otherlabel);
        $this->assertFalse($diff->identical);
        $find = fn(string $title, string $change): array => array_values(array_filter(
            $diff->items,
            fn(array $item): bool => $item['title'] === $title && $item['change'] === $change
        ));
        $added = $find('Gestión de riesgos', revision_diff::ADDED);
        $this->assertCount(1, $added);
        $this->assertTrue($added[0]['structural']);
        $this->assertSame(6, $added[0]['section']);
        $removed = $find('Cronograma', revision_diff::REMOVED);
        $this->assertCount(1, $removed);
        $this->assertTrue($removed[0]['structural']);
        $changed = $find('Planear y controlar un proyecto (ficticio)', revision_diff::CHANGED);
        $this->assertCount(1, $changed);
        $this->assertFalse($changed[0]['structural']);
        $this->assertSame('Planear un proyecto (ficticio)', $changed[0]['previous']);
        $this->assertContains(['section' => 2, 'field' => 'justification'], $diff->fields);
        $this->assertGreaterThan(0, $diff->relations['added']);
        $this->assertGreaterThan(0, $diff->relations['removed']);
        // Two copies of the same revision only differ in nothing.
        $this->assertCount(0, array_filter($diff->items, fn(array $item): bool => $item['title'] === 'Planeación'));
        $this->assertCount(0, array_filter($diff->items, fn(array $item): bool => $item['change'] === revision_diff::MOVED));
    }

    /**
     * A gap or a renumbering of the sort order is not a move: only another parent or another place among the siblings
     * kept in both revisions is (RN-CAR-40).
     *
     * Criterios: CA-CAR-13.1
     */
    public function test_renumbering_is_not_a_move(): void {
        global $DB;
        [$first, $second] = $this->scenario();
        $user = $this->laura;
        $tools = item_service::add($user, $second, item_service::TOPIC, ['title' => 'Herramientas', 'parentid' => 0]);
        $planning = (int) $DB->get_field(item_service::TABLE, 'id', ['revid' => $second, 'title' => 'Planeación']);
        // Renumbered with a gap, in the same relative place.
        $DB->set_field(item_service::TABLE, 'sortorder', 40, ['id' => $planning]);
        $DB->set_field(item_service::TABLE, 'sortorder', 90, ['id' => $tools]);
        $moved = fn(): array => array_values(array_filter(
            revision_diff::compare($user, $first, $second)->items,
            fn(array $item): bool => $item['change'] === revision_diff::MOVED
        ));
        $this->assertCount(0, $moved());
        // The new topic goes before «Planeación», which keeps its place among the topics of both revisions.
        $DB->set_field(item_service::TABLE, 'sortorder', 10, ['id' => $tools]);
        $this->assertCount(0, $moved());
        // Under another parent it is a move, and a structural one.
        $DB->set_field(item_service::TABLE, 'parentid', $tools, ['id' => $planning]);
        $items = $moved();
        $this->assertCount(1, $items);
        $this->assertSame('Planeación', $items[0]['title']);
        $this->assertTrue($items[0]['structural']);
    }

    /**
     * The delivery stays linked to A r1 after B r1 is approved, and the comparison points at «Cronograma» as the
     * development affected; the comparison itself writes nothing.
     *
     * Criterios: CA-CAR-13.2
     */
    public function test_delivery_stays_and_development_is_flagged(): void {
        global $DB;
        [$first, $second, $deliveryid] = $this->scenario();
        $this->approve($second);
        $this->assertSame('historic', $DB->get_field(syllabus_service::REVISIONS, 'status', ['id' => $first]));
        $delivery = $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid]);
        $this->assertEquals($first, $delivery->syllabusrevid);
        $this->assertSame('approved', $delivery->status);

        $history = $DB->count_records('local_syllabus_history');
        $diff = revision_diff::compare($this->laura, $first, $second);
        $this->assertSame($history, $DB->count_records('local_syllabus_history'));
        $this->assertCount(1, $diff->affected);
        $this->assertSame('Cronograma', $diff->affected[0]['topic']);
        $this->assertSame(revision_diff::REMOVED, $diff->affected[0]['change']);
        $this->assertCount(1, $diff->affected[0]['deliveries']);
    }

    /**
     * The approval of a new revision changes no adoption of a receiving plan: it keeps the revision it adopted.
     *
     * Criterios: CA-CAR-13.3
     */
    public function test_adoptions_do_not_change(): void {
        global $DB;
        [$first, $second, , $participationid] = $this->scenario();
        $this->assertEquals($first, $DB->get_field(participation_service::TABLE, 'adoptedrevid', ['id' => $participationid]));
        $this->approve($second);
        revision_diff::compare($this->laura, $first, $second);
        $this->assertEquals($first, $DB->get_field(participation_service::TABLE, 'adoptedrevid', ['id' => $participationid]));
    }

    /**
     * A user who does not read the revisions (the lead or the supervisor of another unit) is denied, and a revision is
     * never compared with itself.
     *
     * Criterios: CA-CAR-13.5
     */
    public function test_reading_of_both_revisions(): void {
        [$first, $second] = $this->scenario();
        foreach (['andres', 'marta'] as $name) {
            try {
                revision_diff::compare((int) $this->pilot['users'][$name]->id, $first, $second);
                $this->fail($name . ' compared revisions of another unit');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->expectException(validation_exception::class);
        revision_diff::compare($this->laura, $first, $first);
    }
}
