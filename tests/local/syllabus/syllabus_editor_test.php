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
use local_syllabus\output\page;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(syllabus_service::class)]
#[CoversClass(item_service::class)]
#[CoversClass(validator::class)]
/**
 * Tests of the editor of the syllabus: creation, sections, components, relations and structural validations
 * (HU-CAR-01 to 07, HU-CAR-17, HU-EVA-01, HU-EVA-03, HU-EVA-04).
 *
 * Every unit, subject, outcome, strategy and person is fictitious (D-005). The clock is frozen on 2026-12-10 12:00:00
 * America/Bogota; Valeria is the syllabus collaborator of 10106 from 2026-12-01 to 2026-12-15 (D-036).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\syllabus\syllabus_service
 * @covers     \local_syllabus\local\syllabus\item_service
 * @covers     \local_syllabus\local\syllabus\validator
 */
final class syllabus_editor_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var \local_syllabus_generator Generator of the plugin. */
    private \local_syllabus_generator $generator;

    /** @var int Syllabus collaborator of 10106. */
    private int $valeria;

    /**
     * Creates the pilot with its catalogues, a collaborator of 10106 and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->freeze('2026-12-10 12:00:00');
        $this->generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $this->generator->create_pilot_catalogs();
        $this->pilot = $this->generator->create_pilot();
        $this->valeria = (int) $this->getDataGenerator()->create_user(['firstname' => 'Valeria', 'lastname' => 'Soto'])->id;
        $this->generator->create_assignment([
            'userid' => $this->valeria,
            'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $this->pilot['units']['adm']->id,
            'subjectid' => $this->pilot['subjects']['10106']->id,
            'startdate' => '2026-12-01',
            'enddate' => '2026-12-15',
        ]);
        $this->redirectEvents();
    }

    /**
     * Freezes the clock at an instant of Bogota.
     *
     * @param string $instant Y-m-d H:i:s.
     */
    private function freeze(string $instant): void {
        $this->mock_clock_with_frozen((new \DateTimeImmutable($instant, new \DateTimeZone('America/Bogota')))->getTimestamp());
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
     * Working revision of a pilot subject (created in draft by the pilot).
     *
     * @param string $code 10106, 10401 or 10402.
     * @return int
     */
    private function rev(string $code): int {
        return (int) $this->pilot['revisions'][$code]->id;
    }

    /**
     * Id of a catalogue element.
     *
     * @param string $type Catalogue type.
     * @param string $code Code.
     * @return int
     */
    private function cat(string $type, string $code): int {
        return (int) $this->cat[$type][$code]->id;
    }

    /**
     * Adds an objective with a cognitive level.
     *
     * @param int $revid Revision.
     * @param string $title Statement.
     * @param bool $essential Essential or transversal.
     * @param string|null $level Cognitive level.
     * @return int
     */
    private function objective(int $revid, string $title, bool $essential = true, ?string $level = 'apply'): int {
        return item_service::add($this->user('laura'), $revid, item_service::OBJECTIVE, [
            'title' => $title,
            'objectivetype' => $essential ? item_service::ESSENTIAL : item_service::TRANSVERSAL,
            'cognitivelevel' => $level,
        ]);
    }

    /**
     * Adds a topic.
     *
     * @param int $revid Revision.
     * @param string $title Title.
     * @param int $parentid Parent.
     * @return int
     */
    private function topic(int $revid, string $title, int $parentid = 0): int {
        return item_service::add($this->user('laura'), $revid, item_service::TOPIC, ['title' => $title, 'parentid' => $parentid]);
    }

    /**
     * Adds a source.
     *
     * @param int $revid Revision.
     * @param string $citation Citation.
     * @return int
     */
    private function source(
        int $revid,
        string $citation = 'Autor ficticio (2020). Gestión de proyectos. Editorial ficticia.'
    ): int {
        return item_service::add($this->user('laura'), $revid, item_service::SOURCE, [
            'description' => $citation,
            'classification' => item_service::BASIC,
        ]);
    }

    /**
     * Adds a strategy of the catalogue.
     *
     * @param int $revid Revision.
     * @param string $code est-01, est-02 or est-03.
     * @return int
     */
    private function strategy(int $revid, string $code = 'est-01'): int {
        return item_service::add($this->user('laura'), $revid, item_service::STRATEGY, [
            'catalogitemid' => $this->cat(catalog_service::TYPE_EVALSTRATEGY, $code),
        ]);
    }

    /**
     * Codes of the findings of a revision, optionally of one severity.
     *
     * @param int $revid Revision.
     * @param string|null $severity Severity.
     * @return string[]
     */
    private function codes(int $revid, ?string $severity = null): array {
        $codes = [];
        foreach (validator::findings($revid) as $finding) {
            if ($severity === null || $finding->severity === $severity) {
                $codes[] = $finding->code;
            }
        }
        return $codes;
    }

    /**
     * Fills a revision of 10106 so that it passes every validation.
     *
     * @return array Ids of the main components.
     */
    private function complete(): array {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        syllabus_service::save_section($laura, $revid, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($laura, $revid, 7, ['methodology' => 'Aprendizaje basado en proyectos (ficticio).',
            'nospecialcond' => 1]);
        syllabus_service::save_section($laura, $revid, 8, ['evalhorizon' => 'Evaluación formativa y sumativa (ficticia).']);
        $o1 = $this->objective($revid, 'Planear un proyecto (ficticio)');
        $o2 = $this->objective($revid, 'Comunicar avances (ficticio)', false, 'understand');
        $planning = $this->topic($revid, 'Planeación');
        $schedule = $this->topic($revid, 'Cronograma', $planning);
        item_service::set_links($laura, $schedule, item_service::LINK_OBJECTIVES, [$o1, $o2]);
        $source = $this->source($revid);
        item_service::link_source($laura, $source, $schedule, ['chapters' => '2-3']);
        $strategy = $this->strategy($revid);
        item_service::set_links($laura, $strategy, item_service::LINK_OBJECTIVES, [$o1, $o2]);
        return compact('revid', 'o1', 'o2', 'planning', 'schedule', 'source', 'strategy');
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
     * The academic lead creates the syllabus of a subject without one: one syllabus tied to the subject, never to a plan,
     * and a working revision in draft identified as 10107A r1; a second one is rejected without records.
     *
     * Criterios: CA-CAR-01.1, CA-CAR-01.5
     */
    public function test_lead_creates_the_syllabus_once(): void {
        global $DB;
        $subject = $this->generator->create_subject(['unitid' => $this->pilot['units']['adm']->id, 'code' => '10107']);
        $sink = $this->redirectEvents();
        $revid = syllabus_service::create($this->user('laura'), (int) $subject->id);
        $events = array_values(array_filter(
            $sink->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\syllabus_revision_created
        ));
        $this->assertCount(1, $events);
        $this->assertSame('A', $events[0]->other['letter']);
        $revision = syllabus_service::get_revision($revid);
        $this->assertSame(syllabus_service::DRAFT, $revision->status);
        $this->assertSame('10107A r1', syllabus_service::label($revision, $revision->code));
        $this->assertSame(1, $DB->count_records(syllabus_service::TABLE, ['subjectid' => $subject->id]));
        $this->assertArrayNotHasKey('planid', (array) $DB->get_record(syllabus_service::TABLE, ['subjectid' => $subject->id]));

        $before = [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)];
        $this->assert_rejected('subjectid', fn() => syllabus_service::create($this->user('laura'), (int) $subject->id));
        $this->assertSame($before, [$DB->count_records(syllabus_service::TABLE), $DB->count_records(syllabus_service::REVISIONS)]);
    }

    /**
     * Neither a supervisor, the curriculum manager, a technical administrator nor the lead of a receiving programme
     * creates a syllabus; nothing is written.
     *
     * Criterios: CA-CAR-01.6, CA-CAR-16.2
     */
    public function test_only_the_lead_of_the_owner_unit_creates(): void {
        global $DB;
        $subject = $this->generator->create_subject(['unitid' => $this->pilot['units']['adm']->id, 'code' => '10108']);
        $supervisor = (int) $this->getDataGenerator()->create_user()->id;
        $this->generator->create_assignment(['userid' => $supervisor, 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->pilot['units']['adm']->id, 'startdate' => '2026-01-01']);
        $techadmin = (int) $this->generator->create_techadmin()->id;
        foreach ([$supervisor, $this->user('sofia'), $techadmin, $this->user('andres')] as $userid) {
            $this->assert_denied(fn() => syllabus_service::create($userid, (int) $subject->id));
        }
        $this->assertFalse($DB->record_exists(syllabus_service::TABLE, ['subjectid' => $subject->id]));
        $common = $this->generator->create_subject(['unitid' => $this->pilot['units']['cba']->id, 'code' => '10403']);
        $this->assert_denied(fn() => syllabus_service::create($this->user('laura'), (int) $common->id));
        $this->assertGreaterThan(0, syllabus_service::create($this->user('andres'), (int) $common->id));
    }

    /**
     * The editor has exactly the 12 sections in the four groups of contracts §03, in order.
     *
     * Criterios: CA-CAR-01.2
     */
    public function test_twelve_sections_in_four_groups(): void {
        $this->assertSame(['identification', 'purposes', 'contents', 'review'], array_keys(syllabus_service::GROUPS));
        $this->assertSame([
            1 => 'identification', 2 => 'justification', 3 => 'objectives', 4 => 'competences', 5 => 'outcomes',
            6 => 'topics', 7 => 'methodology', 8 => 'evaluation', 9 => 'bibliography', 10 => 'alignment',
            11 => 'history', 12 => 'consolidated',
        ], syllabus_service::sections());
        $this->assertSame('purposes', syllabus_service::group_of(5));
        $this->assertSame('review', syllabus_service::group_of(12));
    }

    /**
     * Saving only the justification keeps the other sections, and a draft with blocking errors is saved with them listed.
     *
     * Criterios: CA-CAR-01.3, CA-CAR-01.4, CA-EVA-01.1
     */
    public function test_sections_are_saved_on_their_own(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        syllabus_service::save_section($laura, $revid, 8, ['evalhorizon' => 'Horizonte ficticio']);
        syllabus_service::save_section($laura, $revid, 2, ['justification' => 'Justificación ficticia']);
        $revision = syllabus_service::get_revision($revid);
        $this->assertSame('Justificación ficticia', $revision->justification);
        $this->assertSame('Horizonte ficticio', $revision->evalhorizon);
        $this->assertNull($revision->methodology);
        $this->assertSame(2, (int) $revision->lockversion);
        $this->assertContains('noessential', $this->codes($revid, validator::BLOCKING));
    }

    /**
     * The count of findings is written in singular or plural as the number asks (AG-25).
     *
     * Criterios: CA-CAR-11.1
     */
    public function test_validation_summary_agrees_in_number(): void {
        $blocking = (object) ['severity' => validator::BLOCKING];
        $warning = (object) ['severity' => validator::WARNING];
        $one = get_string('validation:blocking:one', 'local_syllabus', 1) . ' · '
            . get_string('validation:warning:one', 'local_syllabus', 1);
        $this->assertSame($one, validator::summary([$blocking, $warning]));
        $other = get_string('validation:blocking:other', 'local_syllabus', 2) . ' · '
            . get_string('validation:warning:other', 'local_syllabus', 0);
        $this->assertSame($other, validator::summary([$blocking, $blocking]));
        $this->assertStringContainsString('1 blocking error ·', validator::summary([$blocking]));
        $this->assertStringContainsString('2 warnings', validator::summary([$warning, $warning]));
    }

    /**
     * The identification reads credits and hours from the identity, and the service never writes them.
     *
     * Criterios: CA-CAR-02.1, CA-CAR-02.2
     */
    public function test_identification_comes_from_the_identity(): void {
        global $DB;
        $revid = $this->rev('10106');
        $identification = syllabus_service::identification($revid);
        $this->assertSame([3, 48, 96, 144], [$identification->credits, $identification->hoursdirect,
            $identification->hoursindep, $identification->total]);
        $this->assertFalse($DB->get_manager()->field_exists(syllabus_service::REVISIONS, 'credits'));
        foreach ([$this->user('laura'), $this->valeria] as $userid) {
            syllabus_service::save_section($userid, $revid, 2, [
                'justification' => 'Otra justificación ' . $userid,
                'credits' => 4,
                'hoursdirect' => 64,
                'hoursindep' => 128,
            ]);
        }
        $subject = $DB->get_record('local_syllabus_subject', ['id' => $this->pilot['subjects']['10106']->id]);
        $this->assertSame([3, 48, 96], [(int) $subject->credits, (int) $subject->hoursdirect, (int) $subject->hoursindep]);
    }

    /**
     * An identity with credits × 48 inconsistent gives a blocking error, while the draft is still saved.
     *
     * Criterios: CA-CAR-02.3
     */
    public function test_inconsistent_dedication_blocks(): void {
        global $DB;
        $revid = $this->rev('10106');
        $DB->set_field('local_syllabus_subject', 'hoursindep', 80, ['id' => $this->pilot['subjects']['10106']->id]);
        syllabus_service::save_section($this->user('laura'), $revid, 2, ['justification' => 'Se guarda']);
        $this->assertContains('dedication', $this->codes($revid, validator::BLOCKING));
    }

    /**
     * A virtual subject shows and asks the breakdown into synchronous and asynchronous hours; a non virtual one does not.
     *
     * Criterios: CA-CAR-02.6
     */
    public function test_breakdown_only_in_a_virtual_subject(): void {
        global $DB;
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $this->assertFalse(syllabus_service::identification($revid)->virtual);
        $this->assertNotContains('breakdown', $this->codes($revid));
        $this->assert_rejected('hourssync', fn() => syllabus_service::save_section($laura, $revid, 1, ['hourssync' => 20,
            'hoursasync' => 28]));
        $DB->set_field('local_syllabus_subject', 'modalityid', $this->cat(catalog_service::TYPE_MODALITY, 'virtual'), [
            'id' => $this->pilot['subjects']['10106']->id,
        ]);
        $this->assertContains('breakdown', $this->codes($revid, validator::BLOCKING));
        syllabus_service::save_section($laura, $revid, 1, ['hourssync' => '20', 'hoursasync' => '28']);
        $identification = syllabus_service::identification($revid);
        $this->assertTrue($identification->virtual);
        $this->assertSame([48, 20, 28], [$identification->hoursdirect, $identification->hourssync, $identification->hoursasync]);
        $this->assertNotContains('breakdown', $this->codes($revid));
    }

    /**
     * An objective needs its type; without essential objective, justification or cognitive level the validation blocks;
     * two essential objectives without transversal pass that check.
     *
     * Criterios: CA-CAR-03.1, CA-CAR-03.2, CA-CAR-03.3, CA-CAR-03.8, CA-CAR-03.11
     */
    public function test_objectives_and_justification(): void {
        $revid = $this->rev('10106');
        $this->assert_rejected('objectivetype', fn() => item_service::add($this->user('laura'), $revid, item_service::OBJECTIVE, [
            'title' => 'Sin tipo',
        ]));
        $this->objective($revid, 'Transversal 1', false);
        $this->objective($revid, 'Transversal 2', false);
        $blocking = $this->codes($revid, validator::BLOCKING);
        $this->assertContains('noessential', $blocking);
        $this->assertContains('justification', $blocking);
        $this->objective($revid, 'Esencial sin nivel', true, null);
        $this->assertNotContains('noessential', $this->codes($revid));
        $this->assertContains('nolevel', $this->codes($revid, validator::BLOCKING));

        $other = $this->rev('10402');
        $andres = $this->user('andres');
        foreach (['Esencial A', 'Esencial B'] as $title) {
            item_service::add($andres, $other, item_service::OBJECTIVE, ['title' => $title, 'objectivetype' => 'essential',
                'cognitivelevel' => 'analyze']);
        }
        $this->assertNotContains('noessential', $this->codes($other));
        $this->assertNotContains('nolevel', $this->codes($other));
    }

    /**
     * The cognitive level is one of the six of the controlled list; any other value is rejected and never inferred.
     *
     * Criterios: CA-CAR-03.7
     */
    public function test_cognitive_level_is_controlled(): void {
        $revid = $this->rev('10106');
        $this->assertSame(['remember', 'understand', 'apply', 'analyze', 'evaluate', 'create'], item_service::COGNITIVE_LEVELS);
        foreach (item_service::COGNITIVE_LEVELS as $level) {
            $id = $this->objective($revid, 'Objetivo ' . $level, $level === 'apply', $level);
            $this->assertSame($level, item_service::items($revid)[$id]->cognitivelevel);
        }
        $this->assert_rejected('cognitivelevel', fn() => $this->objective($revid, 'Analizar casos', true, 'synthesize'));
        $id = $this->objective($revid, 'Analizar casos de proyectos', true, null);
        $this->assertNull(item_service::items($revid)[$id]->cognitivelevel);
    }

    /**
     * A competence is one record with a typology of the configured list; a typology outside it is rejected, and one added
     * by the technical administrator is available without changing code.
     *
     * Criterios: CA-CAR-03.4, CA-CAR-03.5
     */
    public function test_competence_typologies(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $generic = $this->cat(catalog_service::TYPE_COMPETENCETYPE, 'generica');
        $id = item_service::add(
            $laura,
            $revid,
            item_service::COMPETENCE,
            ['title' => 'Trabajo en equipo', 'catalogitemid' => $generic]
        );
        $this->assertSame($generic, (int) item_service::items($revid)[$id]->catalogitemid);
        $strategy = $this->cat(catalog_service::TYPE_EVALSTRATEGY, 'est-01');
        $this->assert_rejected('catalogitemid', fn() => item_service::add($laura, $revid, item_service::COMPETENCE, [
            'title' => 'Otra', 'catalogitemid' => $strategy,
        ]));
        $techadmin = (int) $this->generator->create_techadmin()->id;
        $new = catalog_service::create_item($techadmin, catalog_service::TYPE_COMPETENCETYPE, [
            'code' => 'transversalinst', 'name' => 'Competencia transversal (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        catalog_service::verify_item($this->user('sofia'), $new);
        $this->assertArrayHasKey($new, catalog_service::selectable(catalog_service::TYPE_COMPETENCETYPE));
        $this->assertGreaterThan(0, item_service::add($laura, $revid, item_service::COMPETENCE, ['title' => 'Ética',
            'catalogitemid' => $new]));
    }

    /**
     * The collaborator writes until the last second of the final day of the assignment and not after.
     *
     * Criterios: CA-CAR-03.6, CA-EVA-01.4
     */
    public function test_collaborator_writes_within_the_dates(): void {
        $revid = $this->rev('10106');
        $this->freeze('2026-12-15 23:59:59');
        $this->assertGreaterThan(0, item_service::add($this->valeria, $revid, item_service::OBJECTIVE, ['title' => 'Dentro',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply']));
        syllabus_service::save_section($this->valeria, $revid, 8, ['evalhorizon' => 'Dentro del plazo']);
        $this->freeze('2026-12-16 00:00:00');
        $this->assert_denied(fn() => item_service::add($this->valeria, $revid, item_service::OBJECTIVE, ['title' => 'Fuera',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply']));
        $this->assert_denied(fn() => syllabus_service::save_section($this->valeria, $revid, 8, ['evalhorizon' => 'Fuera']));
        $this->assertSame('Dentro del plazo', syllabus_service::get_revision($revid)->evalhorizon);
    }

    /**
     * There is no service to create or edit a RAI or RAP from the syllabus: only authorised ones are selected; a RAP of
     * another programme is rejected; the selection is not edited.
     *
     * Criterios: CA-CAR-04.1, CA-CAR-04.2
     */
    public function test_outcomes_are_selected_by_reference(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $rap = $this->generator->create_outcome('rap', 'RAP-3', (int) $this->pilot['units']['adm']->id);
        $foreign = $this->generator->create_outcome('rap', 'RAP-9', (int) $this->generator->create_unit(['code' => '107'])->id);
        $rai = $this->generator->create_outcome('rai', 'RAI-01');
        foreach (get_class_methods(item_service::class) as $method) {
            $this->assertDoesNotMatchRegularExpression('/(create|edit|rename)_(rai|rap|outcome)/', $method);
        }
        $itemid = item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $rap->id]);
        item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $rai->id]);
        $this->assertEqualsCanonicalizing([(int) $rap->id, (int) $rai->id], array_keys(item_service::selected_outcomes($revid)));
        $this->assert_rejected('outcomerevid', fn() => item_service::add($laura, $revid, item_service::OUTCOME, [
            'outcomerevid' => $foreign->id,
        ]));
        $this->assert_rejected('outcomerevid', fn() => item_service::add($laura, $revid, item_service::OUTCOME, [
            'outcomerevid' => $rap->id,
        ]));
        $this->assert_rejected('outcomerevid', fn() => item_service::update($laura, $itemid, ['outcomerevid' => $rai->id]));
    }

    /**
     * Objectives relate N:M with RAP and competences may relate to a RAP; a RAP without contribution is a warning; a
     * revision keeps the revision of the RAP it referenced.
     *
     * Criterios: CA-CAR-04.3, CA-CAR-04.4, CA-CAR-04.5, CA-CAR-04.7
     */
    public function test_objectives_relate_to_rap(): void {
        global $DB;
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $unitid = (int) $this->pilot['units']['adm']->id;
        $raps = [];
        foreach (['RAP-1', 'RAP-2', 'RAP-3'] as $code) {
            $raps[$code] = (int) $this->generator->create_outcome('rap', $code, $unitid)->id;
            item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $raps[$code]]);
        }
        $o1 = $this->objective($revid, 'O1');
        $o2 = $this->objective($revid, 'O2', false);
        item_service::set_links($laura, $o1, item_service::LINK_OUTCOMES, [$raps['RAP-1'], $raps['RAP-2']]);
        item_service::set_links($laura, $o2, item_service::LINK_OUTCOMES, [$raps['RAP-2'], $raps['RAP-1']]);
        $rels = item_service::relations($revid, item_service::REL_ITEM_OUTCOME);
        $byobjective = [];
        $byrap = [];
        foreach ($rels as $rel) {
            if (in_array((int) $rel->fromitemid, [$o1, $o2], true)) {
                $byobjective[(int) $rel->fromitemid][] = (int) $rel->outcomerevid;
                $byrap[(int) $rel->outcomerevid][] = (int) $rel->fromitemid;
            }
        }
        $this->assertCount(4, array_merge(...array_values($byobjective)));
        $this->assertEqualsCanonicalizing([$o1, $o2], $byrap[$raps['RAP-1']]);
        $warnings = validator::findings($revid);
        $unused = array_values(array_filter($warnings, fn($f) => $f->code === 'rapunused'));
        $this->assertCount(1, $unused);
        $this->assertSame(validator::WARNING, $unused[0]->severity);
        $this->assertStringContainsString('RAP-3', $unused[0]->message);

        $competence = item_service::add($laura, $revid, item_service::COMPETENCE, ['title' => 'Liderazgo',
            'catalogitemid' => $this->cat(catalog_service::TYPE_COMPETENCETYPE, 'especifica')]);
        item_service::add($laura, $revid, item_service::COMPETENCE, ['title' => 'Sin RAP',
            'catalogitemid' => $this->cat(catalog_service::TYPE_COMPETENCETYPE, 'especifica')]);
        item_service::set_links($laura, $competence, item_service::LINK_OUTCOMES, [$raps['RAP-3']]);
        $this->assertNotContains('rapunused', $this->codes($revid));

        // A revision 2 of RAP-3 is approved in the programme: the syllabus keeps revision 1 (RN-CAR-30).
        $outcomeid = (int) $DB->get_field('local_syllabus_outcome_rev', 'outcomeid', ['id' => $raps['RAP-3']]);
        $rev2 = $DB->insert_record('local_syllabus_outcome_rev', (object) ['outcomeid' => $outcomeid, 'revnum' => 2,
            'description' => 'RAP-3 revisado (ficticio)', 'status' => 'approved']);
        $DB->set_field('local_syllabus_outcome', 'currentrevid', $rev2, ['id' => $outcomeid]);
        $selected = item_service::selected_outcomes($revid);
        $this->assertArrayHasKey($raps['RAP-3'], $selected);
        $this->assertSame(1, (int) $selected[$raps['RAP-3']]->revnum);
    }

    /**
     * A department or a continuing programme is offered no RAP and is never warned about it; RAI stay available.
     *
     * Criterios: CA-CAR-04.6, CA-CAR-04.9, CA-PRO-16.4
     */
    public function test_no_rap_in_departments_or_continuing(): void {
        $rap = $this->generator->create_outcome('rap', 'RAP-1', (int) $this->pilot['units']['adm']->id);
        $rai = $this->generator->create_outcome('rai', 'RAI-02');
        $revision = syllabus_service::get_revision($this->rev('10401'));
        $options = item_service::selectable_outcomes($revision);
        $this->assertArrayHasKey((int) $rai->id, $options);
        $this->assertArrayNotHasKey((int) $rap->id, $options);
        $this->assertNotContains('rapunused', $this->codes($this->rev('10401')));

        $continuing = $this->generator->create_unit(['code' => '301', 'unittype' => 'continuing']);
        $subject = $this->generator->create_subject(['unitid' => $continuing->id, 'code' => '30101']);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $this->generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $continuing->id, 'startdate' => '2026-01-01']);
        $revid = syllabus_service::create($lead, (int) $subject->id);
        $this->assertSame([(int) $rai->id], array_keys(item_service::selectable_outcomes(syllabus_service::get_revision($revid))));
        $this->assertNotContains('rapunused', $this->codes($revid));
    }

    /**
     * The lead of 101 cannot relate objectives with RAP, nor write anything, in the syllabus of the common 10401.
     *
     * Criterios: CA-CAR-04.8, CA-EVA-03.6
     */
    public function test_receiving_programme_cannot_write_the_common_syllabus(): void {
        $revid = $this->rev('10401');
        $andres = $this->user('andres');
        $objective = item_service::add($andres, $revid, item_service::OBJECTIVE, ['title' => 'Resolver ecuaciones',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply']);
        $strategy = item_service::add($andres, $revid, item_service::STRATEGY, [
            'catalogitemid' => $this->cat(catalog_service::TYPE_EVALSTRATEGY, 'est-03'),
        ]);
        $laura = $this->user('laura');
        $this->assert_denied(fn() => item_service::set_links($laura, $objective, item_service::LINK_OUTCOMES, []));
        $this->assert_denied(fn() => item_service::set_links($laura, $strategy, item_service::LINK_OBJECTIVES, [$objective]));
        $this->freeze('2027-02-10 10:00:00');
        item_service::set_links($this->user('carlos'), $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        $this->assertCount(1, item_service::relations($revid, item_service::REL_STRATEGY_OBJECTIVE));
    }

    /**
     * The thematic tree: a subtopic is a child and the final topic; a move under a descendant is rejected; finals need an
     * objective and essential objectives a final topic; an optional RAP relation.
     *
     * Criterios: CA-CAR-05.1, CA-CAR-05.2, CA-CAR-05.3, CA-CAR-05.4, CA-CAR-05.5
     */
    public function test_thematic_tree(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $planning = $this->topic($revid, 'Planeación');
        $schedule = $this->topic($revid, 'Cronograma', $planning);
        $tree = item_service::topic_tree($revid);
        $this->assertSame([$planning, $schedule], array_keys($tree));
        $this->assertSame($planning, (int) $tree[$schedule]->parentid);
        $this->assertFalse($tree[$planning]->final);
        $this->assertTrue($tree[$schedule]->final);

        $this->assert_rejected('parentid', fn() => item_service::move_topic($laura, $planning, $schedule));
        $this->assert_rejected('parentid', fn() => item_service::move_topic($laura, $planning, $planning));
        $this->assertSame($planning, (int) item_service::topic_tree($revid)[$schedule]->parentid);
        $this->assertSame(0, (int) item_service::topic_tree($revid)[$planning]->parentid);

        $objective = $this->objective($revid, 'Planear el cronograma');
        $findings = validator::findings($revid);
        $topicnoobjective = array_values(array_filter($findings, fn($f) => $f->code === 'topicnoobjective'));
        $this->assertSame([$schedule], array_map(fn($f) => $f->itemid, $topicnoobjective));
        $this->assertSame(validator::BLOCKING, $topicnoobjective[0]->severity);
        $objectivenotopic = array_values(array_filter($findings, fn($f) => $f->code === 'objectivenotopic'));
        $this->assertSame([$objective], array_map(fn($f) => $f->itemid, $objectivenotopic));

        item_service::set_links($laura, $schedule, item_service::LINK_OBJECTIVES, [$objective]);
        $this->assertNotContains('topicnoobjective', $this->codes($revid));
        $this->assertNotContains('objectivenotopic', $this->codes($revid));
        $rap = $this->generator->create_outcome('rap', 'RAP-2', (int) $this->pilot['units']['adm']->id);
        item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $rap->id]);
        item_service::set_links($laura, $schedule, item_service::LINK_OUTCOMES, [(int) $rap->id]);
        $this->assertCount(1, array_filter(
            item_service::relations($revid, item_service::REL_ITEM_OUTCOME),
            fn($r) => (int) $r->fromitemid === $schedule
        ));
        item_service::move_topic($laura, $schedule, 0);
        $this->assertTrue(item_service::topic_tree($revid)[$planning]->final);
    }

    /**
     * One edit of a component is saved whole or not at all: a rejected second group of links leaves neither the
     * fields nor the first group, nor a new component (review of S5 to S7, finding 2).
     *
     * Criterios: CA-CAR-17.1, CA-CAR-05.4
     */
    public function test_one_edit_is_saved_whole_or_not_at_all(): void {
        global $DB;
        // A real transaction, so that the rollback of the service is what the test sees.
        $this->preventResetByRollback();
        $laura = $this->user('laura');
        $revid = $this->rev('10106');
        $objective = $this->objective($revid, 'Analizar casos ficticios de gestión');
        $topic = $this->topic($revid, 'Planeación');
        $before = (int) $DB->get_field('local_syllabus_syllabus_rev', 'lockversion', ['id' => $revid]);
        $links = [item_service::LINK_OBJECTIVES => [$objective], item_service::LINK_OUTCOMES => [999999]];

        $edit = ['title' => 'Planeación estratégica', 'parentid' => 0];
        $this->assert_rejected(
            item_service::LINK_OUTCOMES,
            fn() => item_service::save($laura, $revid, $topic, item_service::TOPIC, $edit, $links)
        );
        $this->assertSame('Planeación', $DB->get_field(item_service::TABLE, 'title', ['id' => $topic]));
        $this->assertSame(0, $DB->count_records(item_service::RELATIONS, ['fromitemid' => $topic]));
        $this->assertSame($before, (int) $DB->get_field('local_syllabus_syllabus_rev', 'lockversion', ['id' => $revid]));

        $count = $DB->count_records(item_service::TABLE, ['revid' => $revid, 'kind' => item_service::TOPIC]);
        $this->assert_rejected(
            item_service::LINK_OUTCOMES,
            fn() => item_service::save($laura, $revid, 0, item_service::TOPIC, ['title' => 'Control', 'parentid' => 0], $links)
        );
        $this->assertSame($count, $DB->count_records(item_service::TABLE, ['revid' => $revid, 'kind' => item_service::TOPIC]));

        // A valid edit applies the fields and every group together.
        $links[item_service::LINK_OUTCOMES] = [];
        item_service::save($laura, $revid, $topic, item_service::TOPIC, $edit, $links);
        $this->assertSame('Planeación estratégica', $DB->get_field(item_service::TABLE, 'title', ['id' => $topic]));
        $this->assertSame(1, $DB->count_records(item_service::RELATIONS, ['fromitemid' => $topic]));
    }

    /**
     * A denied edit leaves its trace in the history even though the edit is a transaction: the permission is checked
     * before it starts (review of S7 and S8, finding 7).
     *
     * Criterios: CA-GEN-02.4, CA-CAR-17.1
     */
    public function test_denied_edit_keeps_its_trace(): void {
        global $DB;
        $this->preventResetByRollback();
        $revid = $this->rev('10106');
        $topic = $this->topic($revid, 'Planeación');
        $andres = $this->user('andres');
        $edit = ['title' => 'Intento ajeno', 'parentid' => 0];
        foreach ([$topic, 0] as $itemid) {
            try {
                item_service::save($andres, $revid, $itemid, item_service::TOPIC, $edit, []);
                $this->fail('Expected an access_denied_exception');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertSame(2, $DB->count_records('local_syllabus_history', ['actorid' => $andres, 'action' => 'access_denied']));
        $this->assertSame('Planeación', $DB->get_field(item_service::TABLE, 'title', ['id' => $topic]));
    }

    /**
     * A missing component and one of another unit get the same answer and the same trace, not attributed to the
     * real record (review of S5 to S7, finding 3).
     *
     * Criterios: CA-GEN-02.4, CA-CAR-17.1
     */
    public function test_missing_and_foreign_components_leave_the_same_trace(): void {
        global $DB;
        $objective = $this->objective($this->rev('10106'), 'Analizar casos ficticios de gestión');
        $andres = $this->user('andres');
        $this->setUser($andres);
        foreach ([$objective, $objective + 100000] as $id) {
            try {
                page::require_component(item_service::TABLE, ['id' => $id], 'syllabus_item');
                $this->fail('Expected the generic denial for ' . $id);
            } catch (\moodle_exception $e) {
                $this->assertSame('error:accessdenied', $e->errorcode);
            }
        }
        $entries = $DB->get_records('local_syllabus_history', ['action' => 'access_denied', 'actorid' => $andres], 'id');
        $this->assertCount(2, $entries);
        foreach ($entries as $entry) {
            $this->assertEquals(0, $entry->entityid);
            $this->assertEquals(0, $entry->unitid);
            $this->assertSame('notfound', json_decode($entry->details)->reason);
        }
    }

    /**
     * The alignment summary and the derived coverage strategy → RAP are computed read only from the relations of the
     * revision; outside a programme the RAP do not apply (HU-CAR-15, HU-EVA-05, HU-EVA-04).
     *
     * Criterios: CA-CAR-15.2, CA-EVA-05.1, CA-EVA-05.2, CA-EVA-05.3, CA-EVA-05.6, CA-EVA-05.7, CA-EVA-04.4, CA-EVA-04.5
     */
    public function test_alignment_and_derived_coverage(): void {
        global $DB;
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $unitid = (int) $this->pilot['units']['adm']->id;
        $raps = [];
        foreach (['RAP-2', 'RAP-3', 'RAP-4'] as $code) {
            $raps[$code] = (int) $this->generator->create_outcome('rap', $code, $unitid)->id;
            item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $raps[$code]]);
        }
        $o1 = $this->objective($revid, 'O1');
        $o2 = $this->objective($revid, 'O2', false);
        $o3 = $this->objective($revid, 'O3');
        $topic = $this->topic($revid, 'Planeación');
        item_service::set_links($laura, $topic, item_service::LINK_OBJECTIVES, [$o1]);
        item_service::set_links($laura, $o1, item_service::LINK_OUTCOMES, [$raps['RAP-2']]);
        item_service::set_links($laura, $o2, item_service::LINK_OUTCOMES, [$raps['RAP-2'], $raps['RAP-3']]);
        $e1 = $this->strategy($revid, 'est-01');
        $e2 = $this->strategy($revid, 'est-02');
        item_service::set_links($laura, $e1, item_service::LINK_OBJECTIVES, [$o1]);
        item_service::set_links($laura, $e2, item_service::LINK_OBJECTIVES, [$o2]);
        item_service::set_links($laura, $e2, item_service::LINK_TOPICS, [$topic]);

        $tables = ['local_syllabus_syllabus_item', 'local_syllabus_syllabus_rel', 'local_syllabus_history'];
        $before = array_map(fn($table) => $DB->count_records($table), $tables);
        $summary = alignment::for_user($laura, $revid);
        $this->assertSame($before, array_map(fn($table) => $DB->count_records($table), $tables));

        $this->assertTrue($summary['applies']);
        $this->assertCount(1, $summary['pairs']['objective_topic']);
        $this->assertCount(3, $summary['pairs']['objective_rap']);
        $this->assertCount(2, $summary['pairs']['strategy_objective']);
        $this->assertSame(['O2', 'O3'], $summary['notopic']);
        $this->assertSame(['O3'], $summary['norap']);
        $name = fn(string $code) => validator::strategy_name((object) [
            'catalogitemid' => $this->cat(catalog_service::TYPE_EVALSTRATEGY, $code),
        ]);
        $this->assertEqualsCanonicalizing([$name('est-01'), $name('est-02')], $summary['coverage']['RAP-2']);
        $this->assertSame([$name('est-02')], $summary['coverage']['RAP-3']);
        $this->assertSame(['RAP-4'], $summary['uncovered']);

        // A change of a relation shows in the next reading, with no other step.
        item_service::set_links($laura, $o3, item_service::LINK_OUTCOMES, [$raps['RAP-4']]);
        item_service::set_links($laura, $e1, item_service::LINK_OBJECTIVES, [$o1, $o3]);
        $this->assertSame([], alignment::compute($revid)['uncovered']);

        // The approver sees each strategy with its objectives and topics; there is no percentage anywhere.
        $strategies = alignment::strategies($revid);
        $this->assertSame([$name('est-02'), ['O2'], ['Planeación']], $strategies[1]);
        $this->assertNotContains('weights', $this->codes($revid));

        // A department has no programme RAP: not applicable, and no derived coverage.
        $department = alignment::compute($this->rev('10401'));
        $this->assertFalse($department['applies']);
        $this->assertSame([], $department['coverage']);

        // Somebody who may not read the syllabus does not get the coverage.
        $nobody = (int) $this->getDataGenerator()->create_user()->id;
        $this->expectException(access_denied_exception::class);
        alignment::for_user($nobody, $revid);
    }

    /**
     * A component with active relations is not deleted; the relations are listed and, once withdrawn, it is deleted.
     *
     * Criterios: CA-CAR-05.6, CA-CAR-06.7
     */
    public function test_components_with_relations_are_not_deleted(): void {
        $ids = $this->complete();
        $laura = $this->user('laura');
        try {
            item_service::delete($laura, $ids['o1']);
            $this->fail('Expected a validation_exception');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('Cronograma', $e->errors['itemid']);
            $this->assertStringContainsString('EST', \core_text::strtoupper($e->errors['itemid']));
        }
        $this->assert_rejected('itemid', fn() => item_service::delete($laura, $ids['source']));
        $this->assert_rejected('itemid', fn() => item_service::delete($laura, $ids['planning']));
        item_service::set_links($laura, $ids['schedule'], item_service::LINK_OBJECTIVES, [$ids['o2']]);
        item_service::set_links($laura, $ids['strategy'], item_service::LINK_OBJECTIVES, [$ids['o2']]);
        item_service::delete($laura, $ids['o1']);
        $this->assertArrayNotHasKey($ids['o1'], item_service::items($ids['revid']));
        $rel = array_key_first(item_service::relations($ids['revid'], item_service::REL_SOURCE_TOPIC));
        item_service::unlink_source($laura, (int) $rel);
        item_service::delete($laura, $ids['source']);
        $this->assertArrayNotHasKey($ids['source'], item_service::items($ids['revid']));
    }

    /**
     * Methodology and special conditions (described or declared absent) and the bibliography.
     *
     * Criterios: CA-CAR-06.1, CA-CAR-06.2, CA-CAR-06.4
     */
    public function test_methodology_conditions_and_bibliography(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $blocking = $this->codes($revid, validator::BLOCKING);
        foreach (['methodology', 'specialconditions', 'nosources'] as $code) {
            $this->assertContains($code, $blocking);
        }
        syllabus_service::save_section(
            $laura,
            $revid,
            7,
            ['methodology' => 'Taller', 'specialconditions' => 'Laboratorio de cómputo']
        );
        $this->assertNotContains('specialconditions', $this->codes($revid));
        $this->assert_rejected('nospecialcond', fn() => syllabus_service::save_section($laura, $revid, 7, ['nospecialcond' => 1]));
        syllabus_service::save_section($laura, $revid, 7, ['specialconditions' => '', 'nospecialcond' => 1]);
        $this->assertNotContains('specialconditions', $this->codes($revid));
        $this->assertNotContains('methodology', $this->codes($revid));
        $this->assert_rejected('classification', fn() => item_service::add($laura, $revid, item_service::SOURCE, [
            'description' => 'Sin clasificación',
        ]));
        $this->source($revid);
        $this->assertNotContains('nosources', $this->codes($revid));
    }

    /**
     * Sources and topics associate N:M with their locators; a source without topic blocks and a final topic without
     * source warns.
     *
     * Criterios: CA-CAR-06.5, CA-CAR-06.6
     */
    public function test_sources_support_topics(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $t1 = $this->topic($revid, 'Alcance');
        $t2 = $this->topic($revid, 'Riesgos');
        $s1 = $this->source($revid, 'Fuente ficticia 1');
        $s2 = $this->source($revid, 'Fuente ficticia 2');
        $this->assertContains('sourcenotopic', $this->codes($revid, validator::BLOCKING));
        $this->assertContains('topicnosource', $this->codes($revid, validator::WARNING));
        $this->assertNotContains('topicnosource', $this->codes($revid, validator::BLOCKING));
        item_service::link_source(
            $laura,
            $s1,
            $t1,
            ['chapters' => '1', 'pages' => '10-20', 'parts' => '1.2', 'notes' => 'Lectura previa']
        );
        item_service::link_source($laura, $s1, $t2, ['pages' => '30']);
        item_service::link_source($laura, $s2, $t1, []);
        item_service::link_source($laura, $s2, $t2, ['notes' => 'Caso']);
        $rels = item_service::relations($revid, item_service::REL_SOURCE_TOPIC);
        $this->assertCount(4, $rels);
        $first = array_values(array_filter($rels, fn($r) => (int) $r->fromitemid === $s1 && (int) $r->toitemid === $t1))[0];
        $this->assertSame(['1', '10-20', '1.2', 'Lectura previa'], [$first->chapters, $first->pages, $first->parts, $first->notes]);
        $this->assertNotContains('sourcenotopic', $this->codes($revid));
        $this->assertNotContains('topicnosource', $this->codes($revid));
        $foreign = item_service::add($this->user('andres'), $this->rev('10402'), item_service::TOPIC, ['title' => 'Ajeno']);
        $this->assert_rejected('topicid', fn() => item_service::link_source($laura, $s1, $foreign, []));
    }

    /**
     * The supervisor of the owner unit reads but does not write the methodology.
     *
     * Criterios: CA-CAR-06.8
     */
    public function test_supervisor_does_not_write(): void {
        $supervisor = (int) $this->getDataGenerator()->create_user()->id;
        $this->generator->create_assignment(['userid' => $supervisor, 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->pilot['units']['adm']->id, 'startdate' => '2026-01-01']);
        $revid = $this->rev('10106');
        syllabus_service::require_view($supervisor, $revid);
        $this->assert_denied(fn() => syllabus_service::save_section($supervisor, $revid, 7, ['methodology' => 'No']));
        $this->assertNull(syllabus_service::get_revision($revid)->methodology);
    }

    /**
     * Results carry their type, section and element; with no percentages nothing is checked about them; a complete
     * revision has no blocking errors and its state does not change; a user without reading gets nothing.
     *
     * Criterios: CA-CAR-07.4, CA-CAR-07.5, CA-CAR-07.7, CA-EVA-04.3, CA-EVA-04.5
     */
    public function test_validation_results(): void {
        $ids = $this->complete();
        $findings = validator::validate($this->user('laura'), $ids['revid']);
        $this->assertFalse(validator::has_blocking($findings), json_encode($findings));
        $this->assertSame(syllabus_service::DRAFT, syllabus_service::get_revision($ids['revid'])->status);
        foreach (validator::findings($this->rev('10402')) as $finding) {
            $this->assertContains($finding->severity, validator::SEVERITIES);
            $this->assertArrayHasKey($finding->section, syllabus_service::sections());
            $this->assertNotSame('', $finding->message);
            $this->assertDoesNotMatchRegularExpression(
                '/percent|porcentaje|weight|ponderaci/i',
                $finding->code . $finding->message
            );
        }
        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => validator::validate($stranger, $ids['revid']));
    }

    /**
     * The horizon of evaluation is its own field and section 8 has no operative fields; a missing horizon blocks.
     *
     * Criterios: CA-EVA-01.2, CA-EVA-01.3
     */
    public function test_evaluation_horizon(): void {
        $this->assertSame(['evalhorizon'], syllabus_service::SECTION_FIELDS[8]);
        $this->assertContains('evalhorizon', $this->codes($this->rev('10106'), validator::BLOCKING));
        $columns = array_keys($GLOBALS['DB']->get_columns(syllabus_service::REVISIONS));
        foreach (['activities', 'instruments', 'evidence', 'weight', 'percentage', 'duedate'] as $field) {
            $this->assertNotContains($field, $columns);
        }
    }

    /**
     * Strategies of the catalogue relate to objectives and optionally topics; free text, a RAP or an objective of another
     * revision are rejected; uncovered objectives and strategies without objective block.
     *
     * Criterios: CA-EVA-03.1, CA-EVA-03.2, CA-EVA-03.3, CA-EVA-03.4, CA-EVA-03.5, CA-EVA-04.1, CA-EVA-04.2, CA-CAR-07.1
     */
    public function test_strategies_and_coverage(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $o1 = $this->objective($revid, 'O1');
        $o2 = $this->objective($revid, 'O2', false);
        $est1 = $this->strategy($revid, 'est-01');
        $est3 = $this->strategy($revid, 'est-03');
        item_service::set_links($laura, $est1, item_service::LINK_OBJECTIVES, [$o1]);
        $findings = validator::findings($revid);
        $uncovered = array_values(array_filter($findings, fn($f) => $f->code === 'objectivenostrategy'));
        $this->assertSame([$o2], array_map(fn($f) => $f->itemid, $uncovered));
        $orphan = array_values(array_filter($findings, fn($f) => $f->code === 'strategynoobjective'));
        $this->assertSame([$est3], array_map(fn($f) => $f->itemid, $orphan));
        $this->assertStringContainsString('est-03', $orphan[0]->message);

        item_service::set_links($laura, $est1, item_service::LINK_OBJECTIVES, [$o1, $o2]);
        $rels = item_service::relations($revid, item_service::REL_STRATEGY_OBJECTIVE);
        $this->assertEqualsCanonicalizing([$o1, $o2], array_map(fn($r) => (int) $r->toitemid, $rels));
        $this->assertNotContains('objectivenostrategy', $this->codes($revid));

        $this->assert_rejected('catalogitemid', fn() => item_service::add($laura, $revid, item_service::STRATEGY, [
            'catalogitemid' => 0, 'title' => 'Estrategia libre',
        ]));
        $this->assert_rejected('catalogitemid', fn() => item_service::add($laura, $revid, item_service::STRATEGY, [
            'catalogitemid' => $this->cat(catalog_service::TYPE_COMPETENCETYPE, 'generica'),
        ]));
        $rap = $this->generator->create_outcome('rap', 'RAP-1', (int) $this->pilot['units']['adm']->id);
        item_service::add($laura, $revid, item_service::OUTCOME, ['outcomerevid' => $rap->id]);
        $this->assert_rejected('outcomerevid', fn() => item_service::add($laura, $revid, item_service::STRATEGY, [
            'catalogitemid' => $this->cat(catalog_service::TYPE_EVALSTRATEGY, 'est-02'), 'outcomerevid' => $rap->id,
        ]));
        $this->assert_rejected('outcomes', fn() => item_service::set_links($laura, $est1, item_service::LINK_OUTCOMES, [$rap->id]));
        $this->assertArrayNotHasKey(item_service::LINK_OUTCOMES, item_service::LINKS[item_service::STRATEGY]);

        $topic = $this->topic($revid, 'Planeación');
        $this->assertNotContains('strategytopic', $this->codes($revid));
        item_service::set_links($laura, $est1, item_service::LINK_TOPICS, [$topic]);
        $this->assertCount(1, item_service::relations($revid, item_service::REL_STRATEGY_TOPIC));

        $foreign = item_service::add($this->user('andres'), $this->rev('10402'), item_service::OBJECTIVE, ['title' => 'Ajeno',
            'objectivetype' => 'essential', 'cognitivelevel' => 'apply']);
        $this->assert_rejected(
            'objectives',
            fn() => item_service::set_links($laura, $est1, item_service::LINK_OBJECTIVES, [$foreign])
        );
        $this->assert_rejected(
            'objectives',
            fn() => item_service::set_links($laura, $topic, item_service::LINK_OBJECTIVES, [$foreign])
        );
    }

    /**
     * A revision pending, current or historic is never written, by any service.
     *
     * Criterios: CA-CAR-17.2, CA-EVA-01.5
     */
    public function test_fixed_revisions_are_not_written(): void {
        global $DB;
        $ids = $this->complete();
        $laura = $this->user('laura');
        foreach (['pending', 'current', 'historic'] as $status) {
            $DB->set_field(syllabus_service::REVISIONS, 'status', $status, ['id' => $ids['revid']]);
            $before = syllabus_service::fingerprint($ids['revid']);
            $calls = [
                fn() => syllabus_service::save_section($laura, $ids['revid'], 8, ['evalhorizon' => 'Cambio']),
                fn() => item_service::add($laura, $ids['revid'], item_service::TOPIC, ['title' => 'Nuevo']),
                fn() => item_service::update($laura, $ids['o1'], ['title' => 'Cambio', 'objectivetype' => 'essential']),
                fn() => item_service::delete($laura, $ids['planning']),
                fn() => item_service::set_links($laura, $ids['strategy'], item_service::LINK_OBJECTIVES, []),
                fn() => item_service::move_topic($laura, $ids['schedule'], 0),
                fn() => item_service::reorder($laura, $ids['o2'], true),
                fn() => item_service::link_source($laura, $ids['source'], $ids['planning'], []),
            ];
            foreach ($calls as $call) {
                $this->assert_denied($call);
            }
            $this->assertSame($before, syllabus_service::fingerprint($ids['revid']), $status);
        }
    }

    /**
     * Relations only join components of the same revision; the fingerprint is stable and changes with the content.
     *
     * Criterios: CA-CAR-17.1, CA-CAR-17.3
     */
    public function test_relations_within_the_revision_and_fingerprint(): void {
        $ids = $this->complete();
        $laura = $this->user('laura');
        $other = $this->generator->create_subject(['unitid' => $this->pilot['units']['adm']->id, 'code' => '10109']);
        $otherrev = syllabus_service::create($laura, (int) $other->id);
        $foreign = $this->objective($otherrev, 'De otra revisión');
        $this->assert_rejected('objectives', fn() => item_service::set_links(
            $laura,
            $ids['schedule'],
            item_service::LINK_OBJECTIVES,
            [$foreign]
        ));
        $this->assert_rejected(
            'topicid',
            fn() => item_service::link_source($laura, $ids['source'], $this->topic($otherrev, 'Ajeno'), [])
        );

        $hash = syllabus_service::fingerprint($ids['revid']);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $hash);
        $this->assertSame($hash, syllabus_service::fingerprint($ids['revid']));
        syllabus_service::save_section($laura, $ids['revid'], 2, ['justification' => 'Cambio menor']);
        $this->assertNotSame($hash, syllabus_service::fingerprint($ids['revid']));
    }

    /**
     * Components keep their order and the reorder moves them among their siblings.
     */
    public function test_reorder_and_history(): void {
        $revid = $this->rev('10106');
        $laura = $this->user('laura');
        $a = $this->objective($revid, 'A');
        $b = $this->objective($revid, 'B');
        item_service::reorder($laura, $b, true);
        $this->assertSame([$b, $a], array_keys(item_service::items($revid, item_service::OBJECTIVE)));
        item_service::reorder($laura, $b, true);
        $this->assertSame([$b, $a], array_keys(item_service::items($revid, item_service::OBJECTIVE)));
        $entries = \local_syllabus\local\history\recorder::get_for_entity(syllabus_service::ENTITY, $revid);
        $actions = array_map(fn($e) => $e->action, $entries);
        $this->assertContains('syllabus_item_add', $actions);
        $this->assertContains('syllabus_item_move', $actions);
        foreach (array_unique($actions) as $action) {
            $this->assertTrue(get_string_manager()->string_exists('history:' . $action, 'local_syllabus'), $action);
        }
    }

    /**
     * A RAI is never written from a syllabus or a programme form: the forms that touch outcomes offer only a list to choose
     * from, the service refuses an outcome given as text or one that is not authorised, and a selected outcome cannot be
     * edited, only withdrawn (RN-PRO-13, D-023).
     *
     * Criterios: CA-PRO-07.6
     */
    public function test_rai_is_only_selected(): void {
        global $DB;
        $rai = $this->generator->create_outcome('rai', 'RAI-02');
        $revid = $this->rev('10401');
        $andres = $this->user('andres');

        $forms = [
            'outcomerevid' => new \local_syllabus\form\syllabus_item_form(null, ['kind' => item_service::OUTCOME,
                'item' => null, 'revid' => $revid, 'options' => ['outcomes' => [(int) $rai->id => 'RAI-02']]]),
            'rai' => new \local_syllabus\form\rap_map_form(null, ['revid' => 1, 'rai' => [(int) $rai->id => 'RAI-02']]),
        ];
        foreach ($forms as $field => $form) {
            $mform = (new \ReflectionProperty($form, '_form'))->getValue($form);
            $this->assertSame('select', $mform->getElement($field)->getType(), $field);
            foreach ($mform->_elements as $element) {
                // No free text where an outcome could be written (the source document of a mapping is a reference).
                if (in_array($element->getType(), ['text', 'textarea', 'editor'], true)) {
                    $this->assertSame('sourcedoc', $element->getName());
                }
            }
        }

        $before = $DB->count_records(item_service::TABLE, ['revid' => $revid, 'kind' => item_service::OUTCOME]);
        $this->assert_rejected('outcomerevid', fn() => item_service::add($andres, $revid, item_service::OUTCOME, [
            'title' => 'Resultado redactado en la carta (ficticio)',
        ]));
        $this->assert_rejected('outcomerevid', fn() => item_service::add($andres, $revid, item_service::OUTCOME, [
            'outcomerevid' => (int) $rai->id + 1000,
        ]));
        $this->assertSame($before, $DB->count_records(item_service::TABLE, ['revid' => $revid, 'kind' => item_service::OUTCOME]));

        $itemid = item_service::add($andres, $revid, item_service::OUTCOME, ['outcomerevid' => (int) $rai->id,
            'title' => 'Texto que no se guarda (ficticio)']);
        $title = (string) $DB->get_field(item_service::TABLE, 'title', ['id' => $itemid]);
        $this->assertNotSame('Texto que no se guarda (ficticio)', $title);
        $this->assert_rejected('outcomerevid', fn() => item_service::update($andres, $itemid, ['title' => 'Otro (ficticio)']));
    }
}
