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
use local_syllabus\local\plan\participation_service;
use local_syllabus\local\plan\plan_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(syllabus_service::class)]
/**
 * Duplication of an approved syllabus as the base of the syllabus of another subject (HU-CAR-14, D-026, QN-CAR-5).
 *
 * Every unit, subject, syllabus and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\syllabus\syllabus_service
 */
final class syllabus_copy_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var \local_syllabus_generator Generator of the plugin. */
    private $generator;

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
        $this->generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $this->generator->create_pilot_catalogs();
        $this->pilot = $this->generator->create_pilot();
        $this->laura = (int) $this->pilot['users']['laura']->id;
    }

    /**
     * 10106 A r1 with components, a RAP of 101 and a RAI selected, made current; and 10120 of 101 without syllabus.
     *
     * @return array{0: int, 1: int, 2: \stdClass} Source revision, target subject and the RAP.
     */
    private function scenario(): array {
        global $DB;
        $user = $this->laura;
        $source = (int) $this->pilot['revisions']['10106']->id;
        syllabus_service::save_section($user, $source, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($user, $source, 7, ['methodology' => 'Proyectos (ficticio).', 'nospecialcond' => 1]);
        $objective = item_service::add($user, $source, item_service::OBJECTIVE, [
            'title' => 'Planear un proyecto (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $planning = item_service::add($user, $source, item_service::TOPIC, ['title' => 'Planeación', 'parentid' => 0]);
        $schedule = item_service::add($user, $source, item_service::TOPIC, ['title' => 'Cronograma', 'parentid' => $planning]);
        item_service::set_links($user, $schedule, item_service::LINK_OBJECTIVES, [$objective]);
        $strategy = item_service::add($user, $source, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-01']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        $rap = $this->generator->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id);
        $rai = $this->generator->create_outcome('rai', 'RAI-01');
        item_service::add($user, $source, item_service::OUTCOME, ['outcomerevid' => $rap->id]);
        item_service::add($user, $source, item_service::OUTCOME, ['outcomerevid' => $rai->id]);
        item_service::set_links($user, $objective, item_service::LINK_OUTCOMES, [(int) $rap->id, (int) $rai->id]);
        $syllabusid = (int) $DB->get_field(syllabus_service::REVISIONS, 'syllabusid', ['id' => $source]);
        $DB->set_field(syllabus_service::REVISIONS, 'status', syllabus_service::CURRENT, ['id' => $source]);
        $DB->set_field(syllabus_service::TABLE, 'currentrevid', $source, ['id' => $syllabusid]);

        $target = $this->generator->create_subject([
            'unitid' => $this->pilot['units']['adm']->id,
            'code' => '10120',
            'name' => 'Gestión de proyectos sociales (ficticio)',
            'credits' => 2,
            'hoursdirect' => 32,
            'hoursindep' => 64,
        ]);
        return [$source, (int) $target->id, $rap];
    }

    /**
     * Number of components and relations of a revision.
     *
     * @param int $revid Revision.
     * @return int[]
     */
    private function counts(int $revid): array {
        global $DB;
        return [
            $DB->count_records(item_service::TABLE, ['revid' => $revid]),
            $DB->count_records(item_service::RELATIONS, ['revid' => $revid]),
        ];
    }

    /**
     * The copy creates 10120A r1 in draft with the own components and relations of the source, new logical keys and the
     * origin recorded; the source does not change when the copy is edited.
     *
     * Criterios: CA-CAR-14.1, CA-CAR-14.2
     */
    public function test_copy_is_an_independent_draft_with_its_origin(): void {
        global $DB;
        [$source, $subjectid] = $this->scenario();
        $copy = syllabus_service::copy_from($this->laura, $subjectid, $source);
        $revid = $copy['revid'];
        $this->assertSame([], $copy['omitted']);
        $revision = syllabus_service::get_revision($revid);
        $this->assertSame('10120A r1', syllabus_service::label($revision, (string) $revision->code));
        $this->assertSame(syllabus_service::DRAFT, $revision->status);
        $this->assertSame('Justificación ficticia.', $revision->justification);
        $this->assertEquals($source, $DB->get_field(syllabus_service::TABLE, 'copiedfromrevid', ['subjectid' => $subjectid]));
        $this->assertSame($this->counts($source), $this->counts($revid));
        $sourcekeys = $DB->get_fieldset_select(item_service::TABLE, 'logicalkey', 'revid = ?', [$source]);
        $copykeys = $DB->get_fieldset_select(item_service::TABLE, 'logicalkey', 'revid = ?', [$revid]);
        $this->assertSame([], array_intersect($sourcekeys, $copykeys));
        $this->assertTrue($DB->record_exists('local_syllabus_history', ['entityid' => $revid, 'action' => 'syllabus_copy']));

        $objective = $DB->get_record(item_service::TABLE, ['revid' => $revid, 'kind' => item_service::OBJECTIVE]);
        item_service::update($this->laura, (int) $objective->id, [
            'title' => 'Planear un proyecto social (ficticio)',
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $this->assertSame('Planear un proyecto (ficticio)', $DB->get_field(item_service::TABLE, 'title', [
            'revid' => $source,
            'kind' => item_service::OBJECTIVE,
        ]));
    }

    /**
     * The identification of the copy is that of the target subject: its credits and hours, not the source's.
     *
     * Criterios: CA-CAR-14.3
     */
    public function test_identification_comes_from_the_target(): void {
        [$source, $subjectid] = $this->scenario();
        $revid = syllabus_service::copy_from($this->laura, $subjectid, $source)['revid'];
        $identification = syllabus_service::identification($revid);
        $this->assertSame('10120', $identification->code);
        $this->assertEquals(2, $identification->credits);
        $this->assertEquals(32, $identification->hoursdirect);
        $this->assertNull($identification->hourssync);
    }

    /**
     * A department copies the syllabus of its common subject 10401 for its new subject 10405: the owner stays 104, no
     * subject becomes common and no link of ownership with 10401 is made.
     *
     * Criterios: CA-CAR-14.4
     */
    public function test_department_copy_keeps_ownership(): void {
        global $DB;
        $source = (int) $this->pilot['revisions']['10401']->id;
        $syllabusid = (int) $DB->get_field(syllabus_service::REVISIONS, 'syllabusid', ['id' => $source]);
        $DB->set_field(syllabus_service::REVISIONS, 'status', syllabus_service::CURRENT, ['id' => $source]);
        $DB->set_field(syllabus_service::TABLE, 'currentrevid', $source, ['id' => $syllabusid]);
        $target = $this->generator->create_subject(['unitid' => $this->pilot['units']['cba']->id, 'code' => '10405']);
        syllabus_service::copy_from((int) $this->pilot['users']['andres']->id, (int) $target->id, $source);
        $subject = $DB->get_record('local_syllabus_subject', ['id' => $target->id]);
        $this->assertEquals($this->pilot['units']['cba']->id, $subject->unitid);
        $this->assertEquals(0, $subject->originsubjectid);
        $this->assertFalse($DB->record_exists('local_syllabus_participation', ['subjectid' => $target->id]));
    }

    /**
     * Incorporating a common subject into a plan creates no syllabus nor revision.
     *
     * Criterios: CA-CAR-14.5
     */
    public function test_incorporation_creates_no_syllabus(): void {
        global $DB;
        $before = [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)];
        $planid = plan_service::create($this->laura, (int) $this->pilot['units']['adm']->id, [
            'code' => 'ADM-P2',
            'name' => 'Plan ADM-P2 (ficticio)',
            'actref' => 'Acuerdo ficticio 12 de 2026',
            'structureid' => (int) $this->cat['planstructure']['semestres']->id,
            'levels' => 10,
        ]);
        participation_service::add($this->laura, $planid, (int) $this->pilot['subjects']['10401']->id, 1, true);
        $this->assertSame($before, [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)]);
    }

    /**
     * A user who does not read the source is denied, by service with its id, and nothing is created; the supervisor,
     * who reads but does not create syllabi, is denied too.
     *
     * Criterios: CA-CAR-14.6
     */
    public function test_source_out_of_reading_is_denied(): void {
        global $DB;
        [$source] = $this->scenario();
        $target = $this->generator->create_subject(['unitid' => $this->pilot['units']['cba']->id, 'code' => '10405']);
        $before = [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)];
        foreach (['andres', 'marta'] as $name) {
            try {
                syllabus_service::copy_from((int) $this->pilot['users'][$name]->id, (int) $target->id, $source);
                $this->fail($name . ' duplicated a syllabus of 101');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertSame($before, [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)]);
        $sources = syllabus_service::copy_sources((int) $this->pilot['users']['andres']->id, (int) $target->id);
        $this->assertArrayNotHasKey($source, $sources);
    }

    /**
     * A target that already has a syllabus, and a source that is not approved, are rejected.
     *
     * Criterios: CA-CAR-14.7
     */
    public function test_target_with_syllabus_and_draft_source_are_rejected(): void {
        [$source, $subjectid] = $this->scenario();
        syllabus_service::copy_from($this->laura, $subjectid, $source);
        try {
            syllabus_service::copy_from($this->laura, $subjectid, $source);
            $this->fail('A second syllabus was created');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('subjectid', $e->errors);
        }
        $other = $this->generator->create_subject(['unitid' => $this->pilot['units']['adm']->id, 'code' => '10121']);
        $subject = (int) $this->pilot['subjects']['10106']->id;
        $draft = syllabus_service::open_revision($this->laura, $subject, 'formal', 'Ajuste (ficticio).');
        try {
            syllabus_service::copy_from($this->laura, (int) $other->id, $draft);
            $this->fail('A draft was duplicated');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('sourcerevid', $e->errors);
        }
    }

    /**
     * A RAP of another programme is left out with its relations and listed; a verified RAI is kept (QN-CAR-5).
     *
     * Criterios: CA-CAR-14.1
     */
    public function test_outcomes_not_selectable_are_left_out(): void {
        global $DB;
        [$source, , $rap] = $this->scenario();
        $other = $this->generator->create_unit(['code' => '107', 'unittype' => 'program', 'name' => 'Contaduría (ficticio)']);
        $this->generator->create_assignment([
            'userid' => $this->laura,
            'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $other->id,
            'startdate' => '2026-01-01',
        ]);
        $target = $this->generator->create_subject(['unitid' => $other->id, 'code' => '10701']);
        $copy = syllabus_service::copy_from($this->laura, (int) $target->id, $source);
        $this->assertSame(['RAP-3'], $copy['omitted']);
        $selected = item_service::selected_outcomes($copy['revid']);
        $this->assertCount(1, $selected);
        $this->assertArrayNotHasKey((int) $rap->id, $selected);
        $this->assertFalse($DB->record_exists(item_service::RELATIONS, ['revid' => $copy['revid'], 'outcomerevid' => $rap->id]));
        $this->assertSame($this->counts($source)[0] - 1, $this->counts($copy['revid'])[0]);
    }
}
