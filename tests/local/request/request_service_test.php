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

namespace local_syllabus\local\request;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\policy;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\delivery\rubric;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(request_service::class)]
#[CoversClass(checklist::class)]
#[CoversClass(submission::class)]
#[CoversClass(package_builder::class)]
#[CoversClass(reception::class)]
#[CoversClass(\local_syllabus\api\request::class)]
#[CoversClass(\local_syllabus\api\package::class)]
#[CoversClass(\local_syllabus\api\access::class)]
#[CoversClass(\local_syllabus\api\subject::class)]
#[CoversClass(\local_syllabus\api\syllabus::class)]
#[CoversClass(adoption::class)]
/**
 * Tests of the requests to CREA: draft, contexts, modality warning, checklist, submission, exception and academic
 * package (HU-SOL-01 to 04, 06 to 08); admission, return and closing by CREA reception and the public API for
 * Virtualización (HU-SOL-09 to 12, HU-GEN-08, HU-GEN-09, S12); the contract 1.3.0 with Virtualización: reading without
 * the global view of administrators, technical cursor of the admissions, files fixed in the package, adoption of an
 * updated package and the readings of subject and revision (HU-SEG-08, D-091, S15).
 *
 * Every unit, subject, text and person is fictitious (D-005). The clock is frozen on 2027-03-01 12:00:00
 * America/Bogota. Andrés leads the department 104, owner of 10401 (revision A1 approved and current, two final topics);
 * Laura leads the programme 101 (offer only presencial), which takes 10401 in its current plan PADM; the programme 103
 * (offers presencial and virtual) takes it in its current plan PNEG; a historic plan PADM-H of 101 takes it too.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\request\request_service
 * @covers     \local_syllabus\local\request\checklist
 * @covers     \local_syllabus\local\request\submission
 * @covers     \local_syllabus\local\request\package_builder
 * @covers     \local_syllabus\local\request\reception
 * @covers     \local_syllabus\api\request
 * @covers     \local_syllabus\api\package
 * @covers     \local_syllabus\api\access
 * @covers     \local_syllabus\api\subject
 * @covers     \local_syllabus\api\syllabus
 * @covers     \local_syllabus\local\request\adoption
 */
final class request_service_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Academic lead of 104. */
    private int $andres;

    /** @var int Inputs collaborator of 10401. */
    private int $julian;

    /** @var int Academic lead of 101. */
    private int $laura;

    /** @var int Subject 10401. */
    private int $subjectid;

    /** @var int Current revision A1 of 10401. */
    private int $revid;

    /** @var int[] Final topics of A1: limits and derivatives. */
    private array $finals;

    /** @var int[] Participations of 10401 keyed by plan code. */
    private array $part = [];

    /** @var int[] Plans keyed by code. */
    private array $plans = [];

    /** @var \stdClass Programme 103. */
    private \stdClass $neg;

    /**
     * Creates the pilot, approves A1 of 10401 and builds the receiving plans.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->clock_at('2027-03-01 12:00:00');
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $this->andres = (int) $this->pilot['users']['andres']->id;
        $this->julian = (int) $this->pilot['users']['julian']->id;
        $this->laura = (int) $this->pilot['users']['laura']->id;
        $this->subjectid = (int) $this->pilot['subjects']['10401']->id;
        global $DB;
        $DB->delete_records(delivery_service::TABLE, ['id' => $this->pilot['deliveries']['10401']->id]);
        $this->revid = $this->approved_revision();
        $this->neg = $generator->create_unit(['code' => '103', 'unittype' => 'program', 'name' => 'Negocios Internacionales']);
        $this->offers((int) $this->pilot['units']['adm']->id, ['presencial']);
        $this->offers((int) $this->neg->id, ['presencial', 'virtual']);
        $this->plan('PADM', (int) $this->pilot['units']['adm']->id, 'current');
        $this->plan('PNEG', (int) $this->neg->id, 'current');
        $this->plan('PADM-H', (int) $this->pilot['units']['adm']->id, 'historic');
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
     * Authorised offers of a programme.
     *
     * @param int $unitid Programme.
     * @param string[] $codes Modalities.
     */
    private function offers(int $unitid, array $codes): void {
        global $DB;
        foreach ($codes as $code) {
            $DB->insert_record('local_syllabus_unit_offer', (object) ['unitid' => $unitid,
                'modalityid' => (int) $this->cat[catalog_service::TYPE_MODALITY][$code]->id, 'placeid' => 0,
                'timecreated' => time()]);
        }
    }

    /**
     * A plan with an approved revision that takes 10401, verified.
     *
     * @param string $code Code.
     * @param int $unitid Programme.
     * @param string $classification current, transition or historic.
     */
    private function plan(string $code, int $unitid, string $classification): void {
        global $DB;
        $planid = (int) $DB->insert_record('local_syllabus_plan', (object) [
            'unitid' => $unitid, 'code' => $code, 'name' => 'Plan ' . $code . ' (ficticio)', 'actref' => 'Acuerdo ficticio',
            'structureid' => (int) $this->cat[catalog_service::TYPE_PLANSTRUCTURE]['semestres']->id, 'levels' => 10,
            'classification' => $classification, 'verification' => 1, 'currentrevid' => 0, 'timecreated' => time(),
            'timemodified' => time(), 'usermodified' => 0,
        ]);
        $planrevid = (int) $DB->insert_record('local_syllabus_plan_rev', (object) ['planid' => $planid, 'revnum' => 1,
            'status' => 'approved', 'timecreated' => time(), 'timemodified' => time(), 'usermodified' => 0]);
        $DB->set_field('local_syllabus_plan', 'currentrevid', $planrevid, ['id' => $planid]);
        $participationid = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $planid,
            'subjectid' => $this->subjectid, 'adoptedrevid' => $this->revid, 'timecreated' => time()]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $planrevid,
            'participationid' => $participationid, 'planlevel' => 1, 'mandatory' => 1]);
        $this->part[$code] = $participationid;
        $this->plans[$code] = $planid;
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
        $source = item_service::add($user, $revid, item_service::SOURCE, [
            'description' => 'Autor ficticio (2019). Cálculo diferencial. Editorial ficticia.',
            'classification' => item_service::BASIC,
        ]);
        item_service::link_source($user, $source, $limits, ['chapters' => '1']);
        item_service::link_source($user, $source, $derivatives, ['chapters' => '2']);
        $strategy = item_service::add($user, $revid, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-03']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        item_service::set_links($user, $strategy, item_service::LINK_TOPICS, [$limits]);
        $this->approve_revision($revid);
        $this->finals = [$limits, $derivatives];
        return $revid;
    }

    /**
     * Submits and approves a revision of 10401 as Andrés.
     *
     * @param int $revid Revision.
     */
    private function approve_revision(int $revid): void {
        global $DB;
        decision_service::submit($this->andres, syllabus_revision_target::TYPE, $revid);
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        $target = new syllabus_revision_target();
        decision_service::approve($this->andres, syllabus_revision_target::TYPE, $revid, [
            'contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion,
        ], [
            'acknowledged' => array_keys($target->warnings($target->load($revid))),
            'actdraftitemid' => $this->draft_file($this->andres, 'acta-ficticia.pdf', "%PDF-1.4\n%ficticia\n"),
            'selfapproval' => true,
            'formalconfirm' => true,
        ]);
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
     * An approved delivery on A1, full or of the first topic, developed by Julián and approved by Andrés.
     *
     * @param string $scope full or partial.
     * @param callable|null $beforeapproval Called with the delivery id just before it is approved.
     * @param bool $files Whether the first topic carries an image in its development and a resource with a file.
     * @param int|null $revid Revision of the delivery; A1 by default.
     * @return int Delivery.
     */
    private function approved_delivery(
        string $scope = delivery_service::FULL,
        ?callable $beforeapproval = null,
        bool $files = false,
        ?int $revid = null
    ): int {
        global $DB;
        $revid = $revid ?? $this->revid;
        $id = delivery_service::start(
            $this->andres,
            $this->subjectid,
            $revid,
            $scope,
            $scope === delivery_service::PARTIAL ? [$this->finals[0]] : []
        );
        $first = true;
        foreach ($DB->get_records_menu(delivery_service::TOPICS, ['deliveryid' => $id], 'id', 'id, lockversion') as $dtid => $v) {
            $data = [
                'guidingquestion' => '<p>¿Qué ocurre cerca de un punto? (ficticia)</p>',
                'development' => '<p>Desarrollo disciplinar ficticio.</p>',
                'example' => '<p>Ejemplo ficticio.</p>',
            ];
            if ($files && $first) {
                $data['development'] = '<p><img src="@@PLUGINFILE@@/grafica.png" alt="Gráfica (ficticia)"></p>';
                $data['developmentdraft'] = $this->draft_file($this->julian, 'grafica.png', 'png ficticio');
            }
            delivery_service::save_topic($this->julian, (int) $dtid, $data, (int) $v);
            if ($files && $first) {
                resource_service::save($this->julian, $id, 0, [
                    'name' => 'Guía de límites (ficticia)',
                    'typeid' => (int) $this->cat[catalog_service::TYPE_RESOURCETYPE]['simulador']->id,
                    'url' => '',
                    'authorship' => 'Autor ficticio',
                    'usecondition' => 'open',
                    'intention' => 'Practicar (ficticia).',
                    'guidance' => '',
                ], [(int) $dtid], $this->draft_file($this->julian, 'guia.pdf', 'pdf ficticio'));
            }
            $first = false;
            delivery_service::mark_developed($this->julian, (int) $dtid);
        }
        decision_service::submit($this->julian, delivery_target::TYPE, $id);
        if ($beforeapproval) {
            $beforeapproval($id);
        }
        $record = $DB->get_record(delivery_service::TABLE, ['id' => $id], 'contenthash, lockversion');
        $ratings = [];
        foreach (rubric::CRITERIA as $criterion) {
            $ratings[$criterion] = ['rating' => rubric::SUFFICIENT, 'notes' => '', 'topics' => []];
        }
        decision_service::approve($this->andres, delivery_target::TYPE, $id, ['contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion], ['rubric' => $ratings, 'acknowledged' => []]);
        return $id;
    }

    /**
     * A draft request of 10401 by Andrés with its fields complete and the contexts given.
     *
     * @param string $type Type of intervention.
     * @param array $contexts Contexts keyed by plan code: modality code and justification.
     * @param array $data Further fields.
     * @return int Request.
     */
    private function draft(
        string $type = request_service::TYPE_FULL,
        array $contexts = ['PADM' => ['presencial', '']],
        array $data = []
    ): int {
        $id = request_service::create($this->andres, $this->subjectid, $type, $data + [
            'description' => 'Virtualizar el curso para la sede virtual (ficticio).',
            'scope' => 'Todas las unidades del curso (ficticio).',
            'duration' => '16 semanas',
        ]);
        $this->contexts($id, $contexts);
        return $id;
    }

    /**
     * Records the contexts of a request.
     *
     * @param int $id Request.
     * @param array $contexts Keyed by plan code: modality code and justification.
     */
    private function contexts(int $id, array $contexts): void {
        $chosen = [];
        foreach ($contexts as $plan => [$modality, $justification]) {
            $chosen[$this->part[$plan]] = ['modalityid' => (int) $this->cat[catalog_service::TYPE_MODALITY][$modality]->id,
                'justification' => $justification];
        }
        request_service::set_contexts($this->andres, $id, $chosen, $this->version($id));
    }

    /**
     * Version of a request.
     *
     * @param int $id Request.
     * @return int
     */
    private function version(int $id): int {
        return (int) request_service::get($id)->lockversion;
    }

    /**
     * Sends a request as a user with the version it has now.
     *
     * @param int $id Request.
     * @param int|null $userid User; Andrés by default.
     * @return \stdClass Package.
     */
    private function send(int $id, ?int $userid = null): \stdClass {
        return submission::send($userid ?? $this->andres, $id, $this->version($id), true);
    }

    /**
     * Grants the exception as the technical administrator, with the fingerprint of what the page shows now.
     *
     * @param int $userid User.
     * @param int $id Request.
     * @param string $reason Reason.
     * @param int|null $seen Version seen; the current one by default.
     * @param string|null $shown Fingerprint shown; the one computed now by default.
     */
    private function grant(int $userid, int $id, string $reason, ?int $seen = null, ?string $shown = null): void {
        submission::grant_exception(
            $userid,
            $id,
            $reason,
            $seen ?? $this->version($id),
            $shown ?? checklist::fingerprint(checklist::evaluate($id))
        );
    }

    /**
     * A user with some capabilities in the system context.
     *
     * @param string[] $capabilities Capabilities.
     * @return int
     */
    private function user_with(array $capabilities): int {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, \core\context\system::instance()->id, true);
        }
        $this->getDataGenerator()->role_assign($roleid, $user->id, \core\context\system::instance()->id);
        return (int) $user->id;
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
     * The academic lead of the owner unit creates a draft with the identification taken from the records; the six types
     * are the only ones; an incomplete draft is saved and its checklist shows what is missing; the required delivery is
     * stored apart and implies no order; the progress of the list counts the criteria met.
     *
     * Criterios: CA-SOL-01.1, CA-SOL-01.2, CA-SOL-01.3, CA-SOL-01.4, CA-SOL-01.9
     */
    public function test_create_draft(): void {
        global $DB;
        $this->assertCount(6, request_service::TYPES);
        $count = $DB->count_records(request_service::TABLE);
        $this->assert_rejected('interventiontype', fn() => request_service::create($this->andres, $this->subjectid, 'course'));
        $this->assertSame($count, $DB->count_records(request_service::TABLE));

        $desired = (new \DateTimeImmutable('2027-07-15', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $id = request_service::create($this->andres, $this->subjectid, request_service::TYPE_FULL, [
            'description' => '', 'desireddate' => $desired,
        ]);
        $request = request_service::get($id);
        $item = request_service::item($id);
        $this->assertSame(request_service::DRAFT, $request->status);
        $this->assertSame((int) $this->pilot['units']['cba']->id, (int) $request->unitid);
        $this->assertSame($this->subjectid, (int) $item->subjectid);
        $this->assertSame($this->revid, (int) $item->syllabusrevid);
        $this->assertSame('10401A', $item->code);
        $this->assertSame($desired, (int) $request->desireddate);
        $this->assertSame(0, (int) $request->timereceived);

        $criteria = checklist::evaluate($id);
        $this->assertFalse($criteria[checklist::FIELDS]->met);
        $this->assertStringContainsString(
            get_string('sol:field:description', 'local_syllabus'),
            $criteria[checklist::FIELDS]->detail
        );
        // Fields, contexts and inputs not met; institutional, modality, syllabus and resources met: 4 of 7.
        [$met, $total, $percent] = checklist::progress($criteria);
        $this->assertSame([4, 7, 57], [$met, $total, $percent]);
    }

    /**
     * Collaborators, the lead of a receiving programme, an expired lead and a subject without an admissible plan are
     * denied, and nothing is created.
     *
     * Criterios: CA-SOL-01.5, CA-SOL-01.6, CA-SOL-01.7, CA-SOL-01.8
     */
    public function test_create_denials(): void {
        global $DB;
        foreach ([$this->julian, (int) $this->pilot['users']['carlos']->id, $this->laura] as $userid) {
            $this->assert_denied(fn() => request_service::create($userid, $this->subjectid, request_service::TYPE_FULL));
        }
        $this->assertSame(0, $DB->count_records(request_service::TABLE));

        // A lead whose assignment ends on 2027-03-10: allowed up to 23:59:59 of that day (D-036).
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $unit = $generator->create_unit(['code' => '105', 'unittype' => 'department', 'name' => 'Humanidades']);
        $subject = $generator->create_subject(['unitid' => $unit->id, 'code' => '10501', 'name' => 'Ética (ficticia)',
            'institutionalcode' => 'HUM 501']);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE, 'unitid' => $unit->id,
            'startdate' => '2027-01-01', 'enddate' => '2027-03-10']);
        $DB->insert_record('local_syllabus_syllabus', (object) ['subjectid' => $subject->id, 'currentrevid' => $this->revid,
            'timecreated' => time()]);
        $this->clock_at('2027-03-11 00:00:00');
        $this->assert_denied(fn() => request_service::create($lead, (int) $subject->id, request_service::TYPE_FULL));
        $this->clock_at('2027-03-10 23:59:59');
        // Allowed by the permission; refused only because 10501 takes part in no plan (D-020, CA-SOL-01.8).
        $this->assert_rejected('subjectid', fn() => request_service::create(
            $lead,
            (int) $subject->id,
            request_service::TYPE_FULL
        ));

        // 10401 in historic plans only: no admissible context.
        $DB->set_field('local_syllabus_plan', 'classification', 'historic', []);
        $this->assert_rejected('subjectid', fn() => request_service::create(
            $this->andres,
            $this->subjectid,
            request_service::TYPE_FULL
        ));
        $this->assertSame(0, $DB->count_records(request_service::TABLE));
    }

    /**
     * The request offers the current and transition plans that take the subject, never a historic one; each context
     * keeps its plan and participation; a plan without verified reference is recorded and fails the checklist; the
     * lead of a receiving programme cannot change contexts.
     *
     * Criterios: CA-SOL-02.1, CA-SOL-02.2, CA-SOL-02.7, CA-SOL-02.8
     */
    public function test_contexts(): void {
        global $DB;
        $admissible = request_service::admissible_contexts($this->subjectid);
        $this->assertEqualsCanonicalizing([$this->part['PADM'], $this->part['PNEG']], array_keys($admissible));
        $id = $this->draft(request_service::TYPE_FULL, ['PADM' => ['presencial', ''], 'PNEG' => ['presencial', '']]);
        $contexts = request_service::contexts((int) request_service::item($id)->id);
        $this->assertEqualsCanonicalizing([$this->part['PADM'], $this->part['PNEG']], array_keys($contexts));
        $this->assertSame('PADM', $contexts[$this->part['PADM']]->plancode);

        $this->assert_rejected('contexts', fn() => $this->contexts($id, ['PADM-H' => ['presencial', '']]));
        $DB->set_field('local_syllabus_plan', 'classification', 'transition', ['id' => $this->plans['PADM']]);
        $this->assertArrayHasKey($this->part['PADM'], request_service::admissible_contexts($this->subjectid));

        $DB->set_field('local_syllabus_plan', 'verification', 0, ['id' => $this->plans['PNEG']]);
        $criteria = checklist::evaluate($id);
        $this->assertFalse($criteria[checklist::INSTITUTIONAL]->met);
        $this->assertStringContainsString('PNEG', $criteria[checklist::INSTITUTIONAL]->detail);

        $this->assert_denied(fn() => request_service::set_contexts($this->laura, $id, [], $this->version($id)));
    }

    /**
     * The current revision is fixed by default; a working revision never; a historic one only with an approved delivery on
     * it and a reason, which the history records.
     *
     * Criterios: CA-SOL-02.3, CA-SOL-02.4, CA-SOL-02.5, CA-SOL-02.6
     */
    public function test_fixed_revision(): void {
        $this->approved_delivery();
        $id = $this->draft();
        // A working revision B1, in draft.
        $working = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->assert_rejected('syllabusrevid', fn() => request_service::set_revision(
            $this->andres,
            $id,
            $working,
            '',
            $this->version($id)
        ));
        $this->approve_revision($working);
        // A1 is historic now and has an approved delivery; B1 is current.
        $this->assert_rejected('noncurrentreason', fn() => request_service::set_revision(
            $this->andres,
            $id,
            $this->revid,
            '  ',
            $this->version($id)
        ));
        request_service::set_revision($this->andres, $id, $working, '', $this->version($id));
        $this->assertSame('10401B', request_service::item($id)->code);
        request_service::set_revision(
            $this->andres,
            $id,
            $this->revid,
            'Contexto aún no adopta B (ficticio).',
            $this->version($id)
        );
        $item = request_service::item($id);
        $this->assertSame($this->revid, (int) $item->syllabusrevid);
        $this->assertSame('10401A', $item->code);
        $entries = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'request_revision'
        ));
        $this->assertSame('Contexto aún no adopta B (ficticio).', end($entries)->details['reason']);

        // A historic revision without an approved delivery is refused: the context adopts the current one.
        global $DB;
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::SUPERSEDED, []);
        request_service::set_revision($this->andres, $id, $working, '', $this->version($id));
        $this->assert_rejected('syllabusrevid', fn() => request_service::set_revision(
            $this->andres,
            $id,
            $this->revid,
            'Motivo (ficticio).',
            $this->version($id)
        ));
    }

    /**
     * A use with a virtual component warns only in a programme that does not authorise it, and asks for a justification
     * that blocks only the submission; departments and continuing programmes never warn; the request never changes the
     * authorised modalities.
     *
     * Criterios: CA-SOL-04.1, CA-SOL-04.2, CA-SOL-04.3, CA-SOL-04.4, CA-SOL-04.5, CA-SOL-04.6, CA-SOL-04.7, CA-SOL-04.8,
     * CA-SOL-04.9, CA-PRO-16.4
     */
    public function test_modality_warning(): void {
        global $DB;
        $this->approved_delivery();
        $offers = $DB->get_records('local_syllabus_unit_offer', null, 'id');
        $id = $this->draft(request_service::TYPE_FULL, ['PADM' => ['hibrida', ''], 'PNEG' => ['hibrida', '']]);
        $contexts = request_service::contexts((int) request_service::item($id)->id);
        $this->assertSame(1, (int) $contexts[$this->part['PADM']]->modalitywarning);
        $this->assertSame(0, (int) $contexts[$this->part['PNEG']]->modalitywarning);
        $this->assertSame('Presencial', request_service::modality_warning(
            $contexts[$this->part['PADM']],
            (int) $contexts[$this->part['PADM']]->usemodalityid
        ));
        $this->assertFalse(checklist::evaluate($id)[checklist::MODALITY]->met);
        $this->assert_rejected('checklist', fn() => $this->send($id));
        // The text names the authorised modalities, or says that none is recorded, never an empty name (AG-56).
        $this->assertStringContainsString('authorises the modality Presencial', request_service::modality_warning_text(
            'Administración (ficticia)',
            'Presencial'
        ));
        $empty = request_service::modality_warning_text('Administración (ficticia)', '');
        $this->assertStringContainsString('has no authorised modality recorded', $empty);
        $this->assertStringNotContainsString(' :', $empty);

        $this->contexts($id, ['PADM' => ['virtual', ''], 'PNEG' => ['virtual', '']]);
        $contexts = request_service::contexts((int) request_service::item($id)->id);
        $this->assertSame(0, (int) $contexts[$this->part['PNEG']]->modalitywarning);

        // A continuing programme has no authorised modality: no warning (D-042).
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $cont = $generator->create_unit(['code' => '901', 'unittype' => 'continuing', 'name' => 'Diplomado (ficticio)']);
        $this->plan('PCONT', (int) $cont->id, 'current');
        $continuing = request_service::admissible_contexts($this->subjectid)[$this->part['PCONT']];
        $virtual = (int) $this->cat[catalog_service::TYPE_MODALITY]['virtual']->id;
        $this->assertNull(request_service::modality_warning($continuing, $virtual));

        // CREA reception never writes the justification.
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->assert_denied(fn() => request_service::set_contexts($crea, $id, [], $this->version($id)));

        $this->contexts($id, ['PADM' => ['virtual', 'Sede virtual autorizada por consejo (ficticio).']]);
        $package = $this->send($id);
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $this->assertEquals($offers, $DB->get_records('local_syllabus_unit_offer', null, 'id'));
        $context = package_builder::read((int) $package->id)['package']['context']['contexts'][0];
        $this->assertTrue($context['warning']);
        $this->assertSame('Virtual', $context['usemodality']);
        $this->assertSame('Presencial', $context['authorisedmodalities']);
        $this->assertSame('Sede virtual autorizada por consejo (ficticio).', $context['justification']);
        $this->assertSame($this->andres, $context['justifiedby']);
        $this->assertNotEmpty($context['warningtext']);
        $this->assertGreaterThan(0, $context['timejustified']);
    }

    /**
     * The checklist of each type of intervention (contratos §04).
     *
     * Criterios: CA-SOL-03.1, CA-SOL-03.2, CA-SOL-03.3, CA-SOL-03.4, CA-SOL-03.5, CA-SOL-03.6, CA-SOL-03.7, CA-SOL-03.8,
     * CA-SOL-03.9
     */
    public function test_checklist_by_type(): void {
        global $DB;
        foreach ([request_service::TYPE_FULL, request_service::TYPE_REDESIGN] as $type) {
            $id = $this->draft($type);
            $this->assertFalse(checklist::evaluate($id)[checklist::INPUTS]->met, $type);
            $this->assert_rejected('checklist', fn() => $this->send($id));
            request_service::cancel($this->andres, $id, 'Prueba (ficticia).', $this->version($id));
        }

        // A partial update with disciplinary change: each affected topic needs approved inputs.
        $keys = array_values(array_map(fn(\stdClass $t): string => $t->logicalkey, delivery_service::final_topics($this->revid)));
        $id = $this->draft(request_service::TYPE_PARTIAL, ['PADM' => ['presencial', '']], ['disciplinary' => 1,
            'topics' => $keys]);
        $partial = $this->approved_delivery(delivery_service::PARTIAL);
        $criterion = checklist::evaluate($id)[checklist::INPUTS];
        $this->assertFalse($criterion->met);
        $this->assertStringContainsString('Derivadas', $criterion->detail);
        $this->assertStringNotContainsString('Límites', $criterion->detail);
        request_service::update($this->andres, $id, ['topics' => [$keys[0]]], $this->version($id));
        $this->assertTrue(checklist::evaluate($id)[checklist::INPUTS]->met);
        $this->assertSame([$partial], checklist::deliveries($id));

        // A resource pending verification blocks until resolved.
        $DB->insert_record(resource_service::TABLE, (object) ['deliveryid' => $partial, 'name' => 'Video (ficticio)',
            'typeid' => (int) $this->cat[catalog_service::TYPE_RESOURCETYPE]['video']->id, 'url' => 'https://example.com/v',
            'authorship' => 'Autor ficticio', 'usecondition' => resource_service::PENDING, 'intention' => 'Ficticia.',
            'timecreated' => time(), 'timemodified' => time(), 'usermodified' => $this->andres]);
        $criteria = checklist::evaluate($id);
        $this->assertFalse($criteria[checklist::RESOURCES]->met);
        $this->assertStringContainsString('Video (ficticio)', $criteria[checklist::RESOURCES]->detail);
        // The curriculum manager does not read the deliveries but sees the names of the resources (D-099 b); any other
        // reader without the deliveries keeps the state and the kind of impediment, without the names (Codex S16-S19
        // H3); the other criteria keep their detail.
        $sofia = (int) $this->pilot['users']['sofia']->id;
        $deliveries = \local_syllabus\local\access\target::subject_deliveries($this->subjectid);
        $this->assertFalse(\local_syllabus\local\access\permission_service::check(
            $sofia,
            \local_syllabus\local\access\action::DELIVERY_VIEW,
            $deliveries
        )->allowed);
        $this->assertTrue(\local_syllabus\local\access\permission_service::check(
            $this->andres,
            \local_syllabus\local\access\action::DELIVERY_VIEW,
            $deliveries
        )->allowed);
        $this->assertTrue(checklist::reads_resources($sofia, $this->subjectid));
        $this->assertTrue(checklist::reads_resources($this->andres, $this->subjectid));
        $this->assertFalse(checklist::reads_resources((int) $this->getDataGenerator()->create_user()->id, $this->subjectid));
        $redacted = checklist::for_reader($criteria, false);
        $this->assertFalse($redacted[checklist::RESOURCES]->met);
        $this->assertStringNotContainsString('Video', $redacted[checklist::RESOURCES]->detail);
        $this->assertSame([], $redacted[checklist::RESOURCES]->refs);
        $this->assertSame($criteria[checklist::INPUTS]->detail, $redacted[checklist::INPUTS]->detail);
        $this->assertStringContainsString('Video (ficticio)', checklist::for_reader($criteria, true)[checklist::RESOURCES]->detail);
        request_service::cancel($this->andres, $id, 'Prueba (ficticia).', $this->version($id));

        // Without new inputs: a ticked box is not enough; met, it awaits CREA.
        $id = $this->draft(request_service::TYPE_TECHNICAL, ['PADM' => ['presencial', '']], ['nonewinputs' => 1]);
        $this->assertFalse(checklist::evaluate($id)[checklist::INPUTS]->met);
        request_service::update($this->andres, $id, ['nonewinputsjust' => 'Solo cambia la interfaz (ficticio).',
            'material' => 'Curso 2026-1 en el aula (ficticio).'], $this->version($id));
        $criterion = checklist::evaluate($id)[checklist::INPUTS];
        $this->assertTrue($criterion->met);
        $this->assertTrue($criterion->pendingcrea);
        request_service::cancel($this->andres, $id, 'Prueba (ficticia).', $this->version($id));

        // A reuse needs the origin material, the correspondence and the adaptations.
        $id = $this->draft(request_service::TYPE_REUSE, ['PADM' => ['presencial', '']], ['nonewinputs' => 1,
            'nonewinputsjust' => 'Reutiliza el aula de 103 (ficticio).', 'material' => 'Aula de 10401 en 103 (ficticio).']);
        $this->assertFalse(checklist::evaluate($id)[checklist::REUSE]->met);
        request_service::update(
            $this->andres,
            $id,
            ['adaptations' => 'Ajustar ejemplos al contexto (ficticio).'],
            $this->version($id)
        );
        $this->assertTrue(checklist::evaluate($id)[checklist::REUSE]->met);

        // A fixed revision with an objective without cognitive level (before D-049) has a blocking error.
        $DB->set_field(item_service::TABLE, 'cognitivelevel', null, ['revid' => $this->revid, 'kind' => 'objective']);
        $this->assertFalse(checklist::evaluate($id)[checklist::SYLLABUS]->met);
        // One computation: the same answer for the page and for the submission.
        $this->assertEquals(checklist::evaluate($id), checklist::evaluate($id));

        // The supervisor reads the request but never edits it.
        $marta = (int) $this->pilot['users']['marta']->id;
        $this->assertSame($id, request_service::require_view($marta, $id)->entityid);
        $this->assert_denied(fn() => request_service::update($marta, $id, ['nonewinputsjust' => 'x'], $this->version($id)));
    }

    /**
     * A complete request is sent: state, fixed records, package, history, event and notice to CREA reception; then its
     * fields are fixed; a checklist that stopped being met refuses the submission; the code is kept.
     *
     * Criterios: CA-SOL-06.1, CA-SOL-06.2, CA-SOL-06.8, CA-SOL-06.10, CA-SOL-06.9
     */
    public function test_send(): void {
        global $DB;
        $deliveryid = $this->approved_delivery();
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->draft();
        $this->assertSame([], checklist::unmet(checklist::evaluate($id)));

        // Denied to everyone but the lead: collaborator, supervisor, curriculum manager, technical administrator.
        $admin = $this->user_with(['local/syllabus:managecatalogs', 'local/syllabus:grantexception']);
        foreach (
            [$this->julian, (int) $this->pilot['users']['marta']->id, (int) $this->pilot['users']['sofia']->id,
                $admin, $this->laura] as $userid
        ) {
            $this->assert_denied(fn() => $this->send($id, $userid));
        }
        $this->assert_rejected('confirm', fn() => submission::send($this->andres, $id, $this->version($id), false));

        // The plan of a context became historic after it was chosen: checked again, refused (CA-SOL-02.2).
        $planid = (int) $DB->get_field('local_syllabus_participation', 'planid', ['id' => $this->part['PADM']]);
        $DB->set_field('local_syllabus_plan', 'classification', 'historic', ['id' => $planid]);
        $this->assertFalse(checklist::evaluate($id)[checklist::CONTEXTS]->met);
        $this->assert_rejected('checklist', fn() => $this->send($id));
        $DB->set_field('local_syllabus_plan', 'classification', 'current', ['id' => $planid]);

        // Something changed between the page and the submission: refused, still a draft (RN-SOL-11).
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::SUPERSEDED, ['id' => $deliveryid]);
        $this->assert_rejected('checklist', fn() => $this->send($id));
        $this->assertSame(request_service::DRAFT, request_service::get($id)->status);
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::APPROVED, ['id' => $deliveryid]);

        $sink = $this->redirectMessages();
        $events = $this->redirectEvents();
        $package = $this->send($id);
        $request = request_service::get($id);
        $item = request_service::item($id);
        $this->assertSame(request_service::SENT, $request->status);
        $this->assertGreaterThan(0, (int) $request->timesent);
        $this->assertSame($deliveryid, (int) $item->deliveryid);
        $this->assertSame('10401A', $item->code);
        $this->assertSame(1, (int) $package->version);
        $this->assertNotEmpty($item->checklist);
        $names = array_map(fn($e) => get_class($e), $events->get_events());
        $this->assertContains(\local_syllabus\event\request_sent::class, $names);
        $this->assertContains(\local_syllabus\event\package_version_created::class, $names);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertSame($crea, (int) $messages[0]->useridto);
        $this->assertSame('requestsent', $messages[0]->eventtype);
        $entries = array_column(recorder::get_for_entity(request_service::ENTITY, $id), 'action');
        $this->assertContains('request_send', $entries);

        // Sent: no field changes, by any path.
        $this->assert_denied(fn() => request_service::update(
            $this->andres,
            $id,
            ['duration' => '8 semanas'],
            $this->version($id)
        ));
        $this->assert_denied(fn() => request_service::set_contexts($this->andres, $id, [], $this->version($id)));
        $this->assert_denied(fn() => request_service::cancel($this->andres, $id, 'Motivo (ficticio).', $this->version($id)));
    }

    /**
     * A returned request is sent again with a new confirmation, the full check and a new package version; the first
     * version does not change (RN-SOL-16, RN-SOL-20). The return itself is CREA's (S12): here it is simulated.
     *
     * Criterios: CA-SOL-06.7
     */
    public function test_resend(): void {
        global $DB;
        $deliveryid = $this->approved_delivery();
        $id = $this->draft();
        $first = $this->send($id);
        $before = package_builder::read((int) $first->id);
        $DB->set_field(request_service::TABLE, 'status', request_service::RETURNED, ['id' => $id]);

        // Corrected: the returned request goes back to draft for the lead to send it again.
        request_service::update($this->andres, $id, ['duration' => '18 semanas'], $this->version($id));
        $this->assertSame(request_service::DRAFT, request_service::get($id)->status);
        $this->assert_rejected('confirm', fn() => submission::send($this->andres, $id, $this->version($id), false));
        // The full check runs again: without the approved delivery it is refused and stays returned.
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::SUPERSEDED, ['id' => $deliveryid]);
        $this->assert_rejected('checklist', fn() => $this->send($id));
        $this->assertSame(request_service::DRAFT, request_service::get($id)->status);
        $DB->set_field(delivery_service::TABLE, 'status', delivery_service::APPROVED, ['id' => $deliveryid]);

        $second = $this->send($id);
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $this->assertSame(2, (int) $second->version);
        $read = package_builder::read((int) $second->id);
        $this->assertSame(get_string('sol:package:resend', 'local_syllabus'), $read['reason']);
        $this->assertEquals($before, package_builder::read((int) $first->id));
        $this->assertSame('10401A', request_service::item($id)->code);
        $actions = array_column(recorder::get_for_entity(request_service::ENTITY, $id), 'action');
        $this->assertContains('request_send', $actions);
        $this->assertContains('request_resend', $actions);
    }

    /**
     * Concurrent submissions give one sent request and one package; a stale page is refused.
     *
     * PHPUnit runs in one process, so the race is simulated in sequence: two pages built on the same version submit one
     * after the other, as the global lock of the submission orders them.
     *
     * Criterios: CA-SOL-06.6, CA-SOL-06.12
     */
    public function test_send_concurrency(): void {
        global $DB;
        $this->approved_delivery();
        $id = $this->draft();
        $seen = $this->version($id);
        submission::send($this->andres, $id, $seen, true);
        $this->assert_denied(fn() => submission::send($this->andres, $id, $seen, true));
        $this->assertSame(1, $DB->count_records(package_builder::TABLE));
        // The unique index on the code is the last guard against two equal codes.
        $this->assertSame(1, $DB->count_records(request_service::ITEMS, ['code' => '10401A']));
    }

    /**
     * One active request per subject and version: a new one is refused and the active one resumed; after a cancellation
     * the new one takes a consecutive; another letter gives another code; two sent requests of the same type over the
     * same context are refused.
     *
     * Criterios: CA-SOL-06.5, CA-SOL-06.11, CA-SOL-06.13, CA-SOL-06.14
     */
    public function test_codes_and_duplicates(): void {
        $this->approved_delivery();
        $first = $this->draft();
        $this->assert_rejected('subjectid', fn() => request_service::create(
            $this->andres,
            $this->subjectid,
            request_service::TYPE_REDESIGN
        ));
        $this->assertSame($first, (int) request_service::active_for($this->subjectid, 'A')->requestid);
        request_service::cancel($this->andres, $first, 'Se replantea el alcance (ficticio).', $this->version($first));
        $second = $this->draft();
        $this->assertSame('10401A-2', request_service::item($second)->code);
        $this->assertSame('10401A', request_service::item($first)->code);
        $this->send($second);

        // A formal correction r2 keeps the letter: the active request of A blocks a new one.
        $formal = syllabus_service::open_revision($this->andres, $this->subjectid, 'formal', 'Ortografía (ficticio).');
        $this->approve_revision($formal);
        $this->assert_rejected('subjectid', fn() => request_service::create(
            $this->andres,
            $this->subjectid,
            request_service::TYPE_FULL
        ));

        // Another letter: B. Same type and shared context with the sent A: duplicate.
        $b = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->approve_revision($b);
        $third = $this->draft(request_service::TYPE_FULL, ['PADM' => ['presencial', '']], ['nonewinputs' => 0]);
        $this->assertSame('10401B', request_service::item($third)->code);
        $item = request_service::item($third);
        $this->assertSame('10401A-2', submission::duplicate(request_service::get($third), $item));
    }

    /**
     * The substitute sends within the dates of the substitution, recorded as such; the principal does not; a unit
     * without academic lead sends nothing.
     *
     * Criterios: CA-SOL-06.3, CA-SOL-06.4
     */
    public function test_substitute_and_vacancy(): void {
        global $DB;
        $this->approved_delivery();
        $id = $this->draft();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $substitute = (int) $this->getDataGenerator()->create_user()->id;
        $principal = $DB->get_record('local_syllabus_assignment', ['userid' => $this->andres, 'role' => 'responsible']);
        $generator->create_assignment(['userid' => $substitute, 'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->pilot['units']['cba']->id, 'principalid' => $principal->id, 'startdate' => '2027-03-01',
            'enddate' => '2027-03-05']);
        // From 2027-03-06 the principal acts again and the substitute does not; without any lead, nobody sends.
        $this->clock_at('2027-03-06 00:00:00');
        $target = \local_syllabus\local\access\target::request($id);
        $check = fn(int $userid): bool => \local_syllabus\local\access\permission_service::check(
            $userid,
            \local_syllabus\local\access\action::REQUEST_SEND,
            $target
        )->allowed;
        $this->assertTrue($check($this->andres));
        $this->assertFalse($check($substitute));
        $DB->set_field('local_syllabus_assignment', 'timerevoked', time() - 1, ['id' => $principal->id]);
        $this->assert_denied(fn() => $this->send($id));
        $this->assertSame(request_service::DRAFT, request_service::get($id)->status);
        $DB->set_field('local_syllabus_assignment', 'timerevoked', 0, ['id' => $principal->id]);

        // On the last day of the substitution the substitute sends, recorded as such; the principal may not.
        $this->clock_at('2027-03-05 23:59:59');
        $this->assert_denied(fn() => $this->send($id));
        $this->send($id, $substitute);
        $entries = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'request_send'
        ));
        $this->assertSame('substitute', $entries[0]->capacity);
    }

    /**
     * Only the technical administrator with the capability grants the exception, with a reason; it gives no academic
     * authority; the lead sends; the package shows the mark and CREA reception gets the reason and the criteria.
     *
     * Criterios: CA-SOL-07.1, CA-SOL-07.2, CA-SOL-07.3, CA-SOL-07.4, CA-SOL-07.5, CA-SOL-07.6, CA-SOL-07.7
     */
    public function test_exception(): void {
        global $DB;
        $id = $this->draft();
        $tech = $this->user_with(['local/syllabus:grantexception']);
        $crea = $this->user_with(['local/syllabus:receive']);
        $plain = $this->user_with(['local/syllabus:managecatalogs']);
        foreach ([$this->andres, (int) $this->pilot['users']['sofia']->id, $crea, $plain] as $userid) {
            $this->assert_denied(fn() => $this->grant($userid, $id, 'Motivo (ficticio).'));
        }
        $this->assert_rejected('reason', fn() => $this->grant($tech, $id, '   '));
        // A stale page: the criteria shown may not be the criteria covered.
        $this->assert_rejected('lockversion', fn() => $this->grant($tech, $id, 'Motivo.', $this->version($id) - 1));
        $this->grant($tech, $id, 'Convenio con plazo institucional (ficticio).');
        $request = request_service::get($id);
        $this->assertSame(request_service::DRAFT, $request->status);
        $this->assertSame([checklist::INPUTS], json_decode($request->exceptioncriteria, true));
        $entry = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'request_exception'
        ))[0];
        $this->assertSame($tech, (int) $entry->actorid);
        $this->assertSame([checklist::INPUTS], $entry->details['criteria']);

        // No academic authority: neither edits nor sends.
        $this->assert_denied(fn() => request_service::update($tech, $id, ['duration' => '1'], $this->version($id)));
        $this->assert_denied(fn() => $this->send($id, $tech));

        $sink = $this->redirectMessages();
        $package = $this->send($id);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertStringContainsString('Convenio con plazo institucional (ficticio).', $messages[0]->fullmessage);
        $this->assertStringContainsString(get_string('sol:check:inputs', 'local_syllabus'), $messages[0]->fullmessage);
        $block = package_builder::read((int) $package->id)['package']['request']['exception'];
        $this->assertSame('Convenio con plazo institucional (ficticio).', $block['reason']);
        $this->assertSame($tech, $block['by']);
        $this->assertSame([checklist::INPUTS], $block['criteria']);

        // The exception served one submission: returned and corrected, the request needs a new one (D-088 f).
        $DB->set_field(request_service::TABLE, 'status', request_service::RETURNED, ['id' => $id]);
        request_service::update($this->andres, $id, ['duration' => '18 semanas'], $this->version($id));
        $this->assert_rejected('checklist', fn() => $this->send($id));

        // An exception that the submission does not need is spent and leaves no mark.
        $this->grant($tech, $id, 'Otra vez (ficticio).');
        $this->approved_delivery();
        $again = $this->send($id);
        $this->assertSame(0, (int) request_service::get($id)->exceptionby);
        $this->assertNull(package_builder::read((int) $again->id)['package']['request']['exception']);
    }

    /**
     * The mark of the exception is true only while it holds: «granted» from the grant until the submission it covers,
     * «used» once the request was sent with it and nothing after a return and a correction; a request that never had an
     * exception is never marked, and the criteria covered follow the same line (D-088 f, AG-38).
     *
     * Criterios: CA-SOL-07.4, CA-SOL-07.5, CA-SOL-07.7
     */
    public function test_exception_mark(): void {
        global $DB;
        $id = $this->draft();
        $tech = $this->user_with(['local/syllabus:grantexception']);
        $this->assertSame('', request_service::exception_state(request_service::get($id)));
        $this->assertSame([], submission::covered(request_service::get($id)));

        $this->grant($tech, $id, 'Convenio con plazo institucional (ficticio).');
        $this->assertSame(request_service::EXCEPTION_GRANTED, request_service::exception_state(request_service::get($id)));
        $this->assertSame([checklist::INPUTS], submission::covered(request_service::get($id)));

        $this->send($id);
        $this->assertSame(request_service::EXCEPTION_USED, request_service::exception_state(request_service::get($id)));

        // Returned and corrected: the record keeps the data of the last exception, which no longer holds: no mark.
        $DB->set_field(request_service::TABLE, 'status', request_service::RETURNED, ['id' => $id]);
        $this->assertSame('', request_service::exception_state(request_service::get($id)));
        request_service::update($this->andres, $id, ['duration' => '18 semanas'], $this->version($id));
        $request = request_service::get($id);
        $this->assertSame(request_service::DRAFT, $request->status);
        $this->assertGreaterThan(0, (int) $request->exceptionby);
        $this->assertSame('', request_service::exception_state($request));
        $this->assertSame([], submission::covered($request));

        // A new exception on the corrected request is «granted» again.
        $this->grant($tech, $id, 'Otra vez (ficticio).');
        $this->assertSame(request_service::EXCEPTION_GRANTED, request_service::exception_state(request_service::get($id)));

        // No exception can be granted on a returned request: it goes back to draft when corrected (D-088 f).
        $DB->set_field(request_service::TABLE, 'status', request_service::RETURNED, ['id' => $id]);
        try {
            $this->grant($tech, $id, 'Sobre la devuelta (ficticio).');
            $this->fail('An exception on a returned request must be refused.');
        } catch (access_denied_exception $e) {
            $this->assertSame('', request_service::exception_state(request_service::get($id)));
        }
    }

    /**
     * The reason of an exception or of a return is placed before the full stop of the notice without repeating it (AG-43).
     *
     * Criterios: CA-SOL-07.6
     */
    public function test_reason_text(): void {
        $typed = "  Convenio con plazo institucional (ficticio).\n";
        $this->assertSame('Convenio con plazo institucional (ficticio)', submission::reason_text($typed));
        $this->assertSame('Sin punto', submission::reason_text('Sin punto'));
        $this->assertSame('Varios', submission::reason_text('Varios...'));
    }

    /**
     * The package has the seven blocks taken from the records, keeps the revision it was fixed on after a new one is
     * approved, offers no way to change it and reports any tampering through its fingerprint.
     *
     * Criterios: CA-SOL-08.1, CA-SOL-08.3, CA-SOL-08.4, CA-SOL-08.5, CA-SOL-08.6, CA-SOL-08.7, CA-SOL-08.8
     */
    public function test_package(): void {
        global $DB;
        $deliveryid = $this->approved_delivery();
        $id = $this->draft(request_service::TYPE_FULL, ['PADM' => ['presencial', ''], 'PNEG' => ['presencial', '']]);
        $row = $this->send($id);
        $read = package_builder::read((int) $row->id);
        $package = $read['package'];
        $this->assertTrue($read['intact']);
        $this->assertSame(package_builder::BLOCKS, array_keys($package));

        $this->assertSame('104', $package['context']['ownerunit']['code']);
        $this->assertSame(['101', '103'], array_column(array_column($package['context']['contexts'], 'program'), 'code'));
        $this->assertSame('10401A r1', $package['syllabus']['label']);
        $objective = $package['syllabus']['objectives'][0];
        $this->assertSame(
            ['logicalkey', 'objectivetype', 'statement', 'description', 'cognitivelevel', 'sortorder'],
            array_keys($objective)
        );
        $this->assertSame(item_service::ESSENTIAL, $objective['objectivetype']);
        $this->assertSame('apply', $objective['cognitivelevel']);
        $this->assertCount(3, $package['relations']['topics']);
        $this->assertSame([$objective['logicalkey']], $package['relations']['topics'][1]['objectives']);
        $strategy = $package['evaluation']['strategies'][0];
        $this->assertSame(['logicalkey', 'name', 'objectives', 'topics'], array_keys($strategy));
        $this->assertSame([$objective['logicalkey']], $strategy['objectives']);
        $this->assertSame($deliveryid, $package['inputs']['deliveries'][0]['deliveryid']);
        $this->assertCount(2, $package['inputs']['deliveries'][0]['topics']);
        $this->assertSame(request_service::TYPE_FULL, $package['request']['type']);
        $this->assertNull($package['request']['exception']);
        $this->assertSame($this->revid, $package['traceability']['syllabusrevid']);
        $this->assertSame([$deliveryid], $package['traceability']['deliveryids']);

        // A new revision B approved later does not touch the package fixed on A1.
        $b = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->approve_revision($b);
        $again = package_builder::read((int) $row->id);
        $this->assertTrue($again['intact']);
        $this->assertSame('10401A r1', $again['package']['syllabus']['label']);
        $this->assertEquals($package, $again['package']);

        // Renaming an element of a catalogue named in the package does not change it either (CA-SOL-08.7).
        $DB->set_field('local_syllabus_catalog_item', 'name', 'Renombrada (ficticio)', []);
        $renamed = package_builder::read((int) $row->id);
        $this->assertTrue($renamed['intact']);
        $this->assertSame($strategy['name'], $renamed['package']['evaluation']['strategies'][0]['name']);

        // No service writes a package; any change in the table shows in the fingerprint.
        $methods = array_map(
            fn(\ReflectionMethod $m): string => $m->getName(),
            (new \ReflectionClass(package_builder::class))->getMethods(\ReflectionMethod::IS_PUBLIC)
        );
        $this->assertEqualsCanonicalizing(['store', 'read', 'versions', 'version_row', 'build', 'syllabus_blocks',
            'record_altered', 'record_mismatch'], $methods);
        $snapshot = json_decode($DB->get_field(package_builder::TABLE, 'snapshot', ['id' => $row->id]), true);
        $snapshot['request']['scope'] = 'Alterado';
        $DB->set_field(package_builder::TABLE, 'snapshot', json_encode($snapshot), ['id' => $row->id]);
        $this->assertFalse(package_builder::read((int) $row->id)['intact']);
    }

    /**
     * A request sent and admitted by CREA reception, as reception sees it.
     *
     * @param int $crea CREA reception.
     * @param int|null $id Request already sent, or null to create, complete and send one.
     * @return int Request.
     */
    private function admitted(int $crea, ?int $id = null): int {
        if ($id === null) {
            $this->approved_delivery();
            $id = $this->draft();
            $this->send($id);
        }
        reception::admit($crea, $id, $this->version($id), reception::CHECKS, false);
        return $id;
    }

    /**
     * CREA reception admits a sent request recording each verification: the state becomes admitted (never «in
     * production»), the complete reception is the time of the submission and not of the admission, the event carries
     * the ids and the time, the lead is told and nothing about queue or priority is stored.
     *
     * Criterios: CA-SOL-09.1, CA-SOL-09.8, CA-SOL-10.1, CA-SOL-10.4, CA-SOL-10.5, CA-SOL-10.8, CA-GEN-08.5, CA-GEN-09.2
     */
    public function test_admit(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->approved_delivery();
        $id = $this->draft();
        // A draft has no complete reception nor order, whatever its progress (CA-GEN-09.2).
        $this->assertSame(0, (int) request_service::get($id)->timereceived);
        $this->clock_at('2027-03-03 09:00:00');
        $this->send($id);
        $senttime = (int) request_service::get($id)->timesent;

        $this->clock_at('2027-03-04 16:30:00');
        $sink = $this->redirectMessages();
        $events = $this->redirectEvents();
        reception::admit($crea, $id, $this->version($id), reception::CHECKS, false, 'Materiales completos (ficticio).');
        $request = request_service::get($id);
        $item = request_service::item($id);
        $this->assertSame(request_service::ADMITTED, $request->status);
        $this->assertSame('admitted', $item->admissibility);
        // The internal delay of the review never moves the complete reception (RN-SOL-26).
        $this->assertSame($senttime, (int) $request->timereceived);

        $admitted = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\request_admitted
        ));
        $this->assertCount(1, $admitted);
        $this->assertSame((int) $item->id, $admitted[0]->other['requestitemid']);
        $this->assertSame($senttime, $admitted[0]->other['timereceived']);
        $this->assertSame(1, $admitted[0]->other['packageversion']);
        $this->assertSame('10401A', $admitted[0]->other['requestcode']);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($this->andres, $messages[0]->useridto);

        $entries = recorder::get_for_entity(request_service::ENTITY, $id);
        $last = end($entries);
        $this->assertSame('request_admit', $last->action);
        $this->assertSame(reception::CHECKS, $last->details['checks']);
        $this->assertSame($senttime, $last->details['timereceived']);
        $this->assertEquals($crea, $last->actorid);

        // No field of position, priority nor turn exists in the requests (D-031).
        foreach ([request_service::TABLE, request_service::ITEMS] as $table) {
            $columns = array_keys($DB->get_columns($table));
            $this->assertEmpty(preg_grep('/priority|position|turn|queue/', $columns));
        }
    }

    /**
     * Refusals of the decisions: every verification and the confirmation of the justification without new inputs are
     * required; a return needs a reason; only CREA reception decides; a draft or an admitted request is not decided
     * again; of two decisions on the same version only the first one is recorded.
     *
     * Criterios: CA-SOL-09.3, CA-SOL-09.4, CA-SOL-09.5, CA-SOL-09.6, CA-SOL-09.7, CA-SOL-11.2, CA-SOL-10.9
     */
    public function test_decision_refusals(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->approved_delivery();
        $id = $this->draft();
        // A draft is not decided, even by CREA reception, who reads it (CA-SOL-11.2).
        $this->assert_denied(fn() => reception::admit($crea, $id, $this->version($id), reception::CHECKS, false));
        $this->assert_denied(fn() => reception::return($crea, $id, $this->version($id), 'Motivo (ficticio).'));
        $this->send($id);

        $techadmin = $this->user_with(['local/syllabus:grantexception', 'local/syllabus:managecatalogs']);
        foreach ([$this->andres, $techadmin, $this->julian, $this->laura] as $userid) {
            $this->assert_denied(fn() => reception::admit($userid, $id, $this->version($id), reception::CHECKS, false));
            $this->assert_denied(fn() => reception::return($userid, $id, $this->version($id), 'Motivo (ficticio).'));
        }
        $this->assert_rejected('checks', fn() => reception::admit($crea, $id, $this->version($id), ['scope'], false));
        $this->assert_rejected('reason', fn() => reception::return($crea, $id, $this->version($id), '   '));

        // A justification without new inputs needs the explicit confirmation of reception (RN-SOL-03).
        $DB->set_field(request_service::ITEMS, 'nonewinputs', 1, ['requestid' => $id]);
        $this->assert_rejected('confirmnonew', fn() => reception::admit($crea, $id, $this->version($id), reception::CHECKS, false));

        // Two decisions built on the same version: the second one is refused (CA-SOL-09.7).
        // A page built on an older version of a sent request is refused.
        $stale = $this->version($id);
        $DB->set_field(request_service::TABLE, 'lockversion', $stale + 1, ['id' => $id]);
        $this->assert_rejected('lockversion', fn() => reception::admit($crea, $id, $stale, reception::CHECKS, true));
        $seen = $this->version($id);
        $other = $this->user_with(['local/syllabus:receive']);
        reception::admit($crea, $id, $seen, reception::CHECKS, true);
        // The second decision gets the error of state, and its refusal stays in the history.
        $this->assert_rejected('status', fn() => reception::return($other, $id, $seen, 'Motivo (ficticio).'));
        $this->assert_rejected('status', fn() => reception::admit($other, $id, $this->version($id), reception::CHECKS, true));
        $refusals = array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'access_denied' && (int) $e->actorid === $other
                && $e->details['reason'] === 'state'
        );
        $this->assertCount(2, $refusals);
        $this->assertSame(request_service::ADMITTED, request_service::get($id)->status);
        // No public method writes the complete reception (CA-SOL-10.9): only the admission sets it.
        $methods = array_map(fn(\ReflectionMethod $m): string => $m->getName(), (new \ReflectionClass(request_service::class))
            ->getMethods(\ReflectionMethod::IS_PUBLIC));
        $this->assertEmpty(preg_grep('/received/i', $methods));
    }

    /**
     * A request returned with a reason is corrected and sent again; its complete reception is the new submission; the
     * history shows the five events in order with author, states and reason.
     *
     * Criterios: CA-SOL-09.2, CA-SOL-10.2, CA-SOL-12.1, CA-GEN-09.3
     */
    public function test_return_and_resend(): void {
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->approved_delivery();
        $id = $this->draft();
        $this->clock_at('2027-03-03 09:00:00');
        $this->send($id);

        $sink = $this->redirectMessages();
        reception::return($crea, $id, $this->version($id), 'Falta el material de apoyo (ficticio).');
        $this->assertSame(request_service::RETURNED, request_service::get($id)->status);
        $this->assertSame('returned', request_service::item($id)->admissibility);
        $this->assertSame(0, (int) request_service::get($id)->timereceived);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($this->andres, $messages[0]->useridto);
        $this->assertStringContainsString('Falta el material de apoyo', $messages[0]->fullmessage);
        $sink->close();

        $this->clock_at('2027-03-07 08:00:00');
        request_service::update($this->andres, $id, ['duration' => '18 semanas'], $this->version($id));
        $this->send($id);
        $resent = (int) request_service::get($id)->timesent;
        $this->clock_at('2027-03-08 10:00:00');
        reception::admit($crea, $id, $this->version($id), reception::CHECKS, false);
        // An incomplete request reserves no turn: the complete reception is the new submission (RN-SOL-27).
        $this->assertSame($resent, (int) request_service::get($id)->timereceived);
        $this->assertSame(
            (new \DateTimeImmutable('2027-03-07 08:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp(),
            $resent
        );

        $actions = array_column(recorder::get_for_entity(request_service::ENTITY, $id), 'action');
        $flow = array_values(array_intersect($actions, ['request_create', 'request_send', 'request_return', 'request_resend',
            'request_admit']));
        $this->assertSame(['request_create', 'request_send', 'request_return', 'request_resend', 'request_admit'], $flow);
        // Each of the five events carries its previous and new state (CA-SOL-12.1).
        $states = [];
        $reason = null;
        foreach (recorder::get_for_entity(request_service::ENTITY, $id) as $entry) {
            if (in_array($entry->action, $flow, true)) {
                $states[] = ($entry->details['from'] ?? '') . '>' . $entry->details['to'];
                $reason = $entry->action === 'request_return' ? $entry->details['reason'] : $reason;
            }
        }
        $this->assertSame(['>draft', 'draft>sent', 'sent>returned', 'draft>sent', 'sent>admitted'], $states);
        $this->assertSame('Falta el material de apoyo (ficticio).', $reason);
    }

    /**
     * CREA reception closes an admitted request with a reason: it becomes cancelled, keeps its history, emits
     * request_cancelled and a new request takes the next code; the lead and the technical administrator cannot close it.
     *
     * Criterios: CA-SOL-09.9
     */
    public function test_close(): void {
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $techadmin = $this->user_with(['local/syllabus:grantexception']);
        foreach ([$this->andres, $techadmin] as $userid) {
            $this->assert_denied(fn() => reception::close($userid, $id, $this->version($id), 'Motivo (ficticio).'));
        }
        $this->assert_rejected('reason', fn() => reception::close($crea, $id, $this->version($id), ''));
        $events = $this->redirectEvents();
        reception::close($crea, $id, $this->version($id), 'La asignatura sale de la oferta (ficticio).');
        $this->assertSame(request_service::CANCELLED, request_service::get($id)->status);
        // A closed item is no longer admissible for Virtualización (CA-SOL-10.6).
        $this->assertSame('closed', request_service::item($id)->admissibility);
        $cancelled = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\request_cancelled
        ));
        $this->assertCount(1, $cancelled);
        $this->assertSame(request_service::ADMITTED, $cancelled[0]->other['from']);
        $events->close();
        $this->assertContains('request_admit', array_column(recorder::get_for_entity(request_service::ENTITY, $id), 'action'));
        $new = request_service::create($this->andres, $this->subjectid, request_service::TYPE_FULL);
        $this->assertSame('10401A-2', request_service::item($new)->code);
    }

    /**
     * The public API: get_admitted serves only admitted items, ordered by complete reception, to a service user with
     * readadmitted (never to a site administrator by doanything); request::get and package::get apply the effective
     * permission; the package served is the copy fixed at the submission, equal after a new revision.
     *
     * Criterios: CA-SOL-10.6, CA-SOL-10.10, CA-GEN-08.1, CA-GEN-08.2, CA-GEN-08.8, CA-SOL-11.3, CA-SOL-11.6
     */
    public function test_public_api(): void {
        $crea = $this->user_with(['local/syllabus:receive']);
        $service = $this->user_with(['local/syllabus:readadmitted']);
        $this->approved_delivery();
        $id = $this->draft();
        $this->send($id);
        $itemid = (int) request_service::item($id)->id;

        // A sent item is not served for projects (CA-SOL-10.6).
        $this->assertSame([], \local_syllabus\api\request::get_admitted(0, $service));
        $this->admitted($crea, $id);
        $admitted = \local_syllabus\api\request::get_admitted(0, $service);
        $this->assertCount(1, $admitted);
        $this->assertSame($itemid, $admitted[0]->requestitemid);
        $this->assertSame('10401A', $admitted[0]->requestcode);
        $this->assertSame((int) request_service::get($id)->timereceived, $admitted[0]->timereceived);
        $this->assertSame(1, $admitted[0]->packageversion);
        $this->assertSame(\local_syllabus\api\version::CURRENT, $admitted[0]->apiversion);
        $after = (int) request_service::get($id)->timereceived + 1;
        $this->assertSame([], \local_syllabus\api\request::get_admitted($after, $service));
        // The cursor within the same time leaves out what was already served.
        $same = (int) request_service::get($id)->timereceived;
        $this->assertCount(1, \local_syllabus\api\request::get_admitted($same, $service));
        $this->assertSame([], \local_syllabus\api\request::get_admitted($same, $service, $itemid));

        // Neither the site administrator (doanything) nor a user without the capability (D-052).
        foreach ([(int) get_admin()->id, $crea, $this->andres] as $userid) {
            $this->assert_denied(fn() => \local_syllabus\api\request::get_admitted(0, $userid));
        }

        $detail = \local_syllabus\api\request::get($itemid, $crea);
        $this->assertSame('admitted', $detail->admissibility);
        $this->assertSame('10401A', $detail->summary->requestcode);
        $this->assertCount(1, $detail->contexts);

        $package = \local_syllabus\api\package::get($itemid, 0, $this->andres);
        $this->assertTrue($package->intact);
        $this->assertSame(1, $package->version);
        $versions = package_builder::versions($itemid);
        $stored = package_builder::read((int) reset($versions)->id);
        $this->assertSame($stored['package'], $package->blocks);

        // Without permission nor project: denied by the API like by the page (CA-GEN-08.2, CA-SOL-11.6).
        $designer = (int) $this->getDataGenerator()->create_user()->id;
        foreach ([$designer, $this->julian, $this->laura] as $userid) {
            $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 0, $userid));
            $this->assert_denied(fn() => \local_syllabus\api\request::get($itemid, $userid));
        }
        // The instructional designer with the project assigned in Virtualización reads it through the hook; another
        // item, not admitted, is never asked for (CA-SOL-11.3, D-035).
        require_once(__DIR__ . '/../../fixtures/project_access.php');
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance([
            'local_syllabus' => __DIR__ . '/../../fixtures/project_access_hooks.php',
        ]));
        \local_syllabus\fixtures\project_access::$assigned = [$designer . '-' . $itemid => true];
        $this->assertSame($itemid, \local_syllabus\api\package::get($itemid, 1, $designer)->requestitemid);
        $this->assertSame($itemid, \local_syllabus\api\request::get($itemid, $designer)->summary->requestitemid);
        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 1, $this->julian));
        // Suspended, the designer is not asked about to Virtualización.
        $GLOBALS['DB']->set_field('user', 'suspended', 1, ['id' => $designer]);
        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 1, $designer));
        \local_syllabus\fixtures\project_access::$assigned = [];
        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid + 1000, 0, $crea));
        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 7, $crea));
    }

    /**
     * Reading by scope: CREA reception reads drafts of requests, syllabi and deliveries of every unit without any
     * action on them; the supervisor reads the requests of his or her unit only; collaborators, the lead of another
     * unit and a designer without project read neither the request, its history nor its package; the history has no
     * operation that edits or deletes it; no SQL of Syllabus reads tables of another plugin.
     *
     * Criterios: CA-SOL-11.1, CA-SOL-11.4, CA-SOL-11.5, CA-SOL-12.3, CA-SOL-12.5, CA-EQU-13.1, CA-EQU-13.2, CA-EQU-13.3,
     * CA-EQU-13.4, CA-GEN-08.4
     */
    public function test_reading_by_scope(): void {
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->draft();
        $request = \local_syllabus\local\access\target::request($id);
        $syllabus = \local_syllabus\local\access\target::syllabus_revision((int) $this->pilot['revisions']['10106']->id);
        $deliveryid = delivery_service::start($this->andres, $this->subjectid, $this->revid, delivery_service::FULL, []);
        $delivery = \local_syllabus\local\access\target::delivery($deliveryid);
        $check = fn(int $userid, string $action, $target): bool =>
            \local_syllabus\local\access\permission_service::check($userid, $action, $target)->allowed;
        $action = \local_syllabus\local\access\action::class;

        $this->assertTrue($check($crea, $action::REQUEST_VIEW, $request));
        $this->assertTrue($check($crea, $action::SYLLABUS_VIEW, $syllabus));
        $this->assertTrue($check($crea, $action::DELIVERY_VIEW, $delivery));
        $writes = [[$action::SYLLABUS_EDIT, $syllabus], [$action::DELIVERY_EDIT, $delivery],
            [$action::DELIVERY_DECIDE, $delivery], [$action::DELIVERY_COMMENT, $delivery], [$action::REQUEST_EDIT, $request],
            [$action::REQUEST_DECIDE, $request]];
        foreach ($writes as [$act, $target]) {
            $this->assertFalse($check($crea, $act, $target), $act);
        }

        $marta = (int) $this->pilot['users']['marta']->id;
        $this->assertTrue($check($marta, $action::REQUEST_VIEW, $request));
        // The curriculum manager reads every request, writes none and reads no delivery (D-095 b, S17).
        $sofia = (int) $this->pilot['users']['sofia']->id;
        $this->assertTrue($check($sofia, $action::REQUEST_VIEW, $request));
        $gcwrites = [$action::REQUEST_EDIT, $action::REQUEST_SEND, $action::REQUEST_CANCEL, $action::REQUEST_DECIDE,
            $action::REQUEST_EXCEPTION];
        foreach ($gcwrites as $act) {
            $this->assertFalse($check($sofia, $act, $request), $act);
        }
        $this->assertFalse($check($sofia, $action::DELIVERY_VIEW, $delivery));
        $this->assertFalse($check($sofia, $action::PACKAGE_VIEW, $request));
        $designer = (int) $this->getDataGenerator()->create_user()->id;
        foreach ([$this->laura, $this->julian, (int) $this->pilot['users']['carlos']->id, $designer] as $userid) {
            $this->assertFalse($check($userid, $action::REQUEST_VIEW, $request));
            $this->assertFalse($check($userid, $action::PACKAGE_VIEW, $request));
        }
        $this->assertFalse($check($designer, $action::SYLLABUS_VIEW, $syllabus));
        $this->assertFalse($check($designer, $action::DELIVERY_VIEW, $delivery));

        // The history only inserts and reads (CA-SOL-12.3).
        $methods = array_map(fn(\ReflectionMethod $m): string => $m->getName(), (new \ReflectionClass(recorder::class))
            ->getMethods(\ReflectionMethod::IS_PUBLIC));
        $this->assertEmpty(preg_grep('/update|delete|edit|remove/i', $methods));

        // No query of Syllabus names a table of another plugin: only its own and those of the core (CA-GEN-08.4).
        $root = dirname(__DIR__, 3);
        $core = [
            'user', 'files', 'context', 'role_assignments', 'role_capabilities', 'config_plugins', 'upgrade_log', 'bsprefix',
            'course_categories',
        ];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            $path = $file->getPathname();
            if (!str_ends_with($path, '.php') || preg_match('#/(tests|vendor|node_modules|\.git)/#', $path)) {
                continue;
            }
            $code = (string) file_get_contents($path);
            preg_match_all('/\{([a-z_]+)\}/', $code, $braces);
            // Also the table named as a literal in a DML call: $DB->get_record('table', ...).
            preg_match_all('/\$DB->(?!sql_)[a-z_]+\(\s*\'([a-z_]+)\'/', $code, $literals);
            foreach (array_merge($braces[1], $literals[1]) as $table) {
                $this->assertTrue(
                    str_starts_with($table, 'local_syllabus') || in_array($table, $core, true),
                    "{$path} names {$table}"
                );
            }
        }
    }

    /**
     * The exception is bound to the criteria not met and their references shown to the technical administrator: a change
     * outside the request between the page and the grant refuses it; at the submission it covers a criterion only with
     * the references it was granted on, so another plan unverified in its place refuses the submission (D-088 f, Codex
     * S11-S12 H2). An exception recorded without fingerprints (0.8.5) covers nothing.
     *
     * Criterios: CA-SOL-07.1, CA-SOL-07.3, CA-SOL-07.4
     */
    public function test_exception_bound_to_what_was_shown(): void {
        global $DB;
        $id = $this->draft(request_service::TYPE_FULL, ['PADM' => ['presencial', ''], 'PNEG' => ['presencial', '']]);
        $tech = $this->user_with(['local/syllabus:grantexception']);
        // The page opens with the inputs unmet only.
        $shown = checklist::fingerprint(checklist::evaluate($id));
        $seen = $this->version($id);
        // Meanwhile the plan PADM loses its verification: the request keeps its version, the set unmet changes.
        $DB->set_field('local_syllabus_plan', 'verification', 0, ['id' => $this->plans['PADM']]);
        $this->assertSame($seen, $this->version($id));
        $this->assert_rejected('fingerprint', fn() => $this->grant($tech, $id, 'Motivo (ficticio).', $seen, $shown));
        $this->assertSame(0, (int) request_service::get($id)->exceptionby);

        // Granted on what is shown now: inputs and the institutional reference of PADM.
        $this->grant($tech, $id, 'Convenio con plazo institucional (ficticio).');
        $this->assertEqualsCanonicalizing(
            [checklist::INPUTS, checklist::INSTITUTIONAL],
            submission::covered(request_service::get($id))
        );
        $entry = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'request_exception'
        ))[0];
        $this->assertSame([(string) $this->part['PADM']], $entry->details['refs'][checklist::INSTITUTIONAL]);
        $this->assertSame(checklist::fingerprints(checklist::evaluate($id)), $entry->details['fingerprints']);

        // Same criterion, another reference: PADM verified again, PNEG unverified. The exception does not cover it.
        $DB->set_field('local_syllabus_plan', 'verification', 1, ['id' => $this->plans['PADM']]);
        $DB->set_field('local_syllabus_plan', 'verification', 0, ['id' => $this->plans['PNEG']]);
        $request = request_service::get($id);
        $this->assertSame([checklist::INSTITUTIONAL], submission::uncovered($request, checklist::evaluate($id)));
        $this->assert_rejected('checklist', fn() => $this->send($id));

        // A criterion of the set resolved since the grant does not invalidate the rest: inputs keep their references.
        $DB->set_field('local_syllabus_plan', 'verification', 1, ['id' => $this->plans['PNEG']]);
        $this->assertSame([], submission::uncovered(request_service::get($id), checklist::evaluate($id)));

        // An exception recorded before the fingerprints existed covers nothing: it must be granted again.
        $details = $entry->details;
        unset($details['fingerprints']);
        $DB->set_field('local_syllabus_history', 'details', json_encode($details), ['id' => $entry->id]);
        $this->assertSame([], submission::covered(request_service::get($id)));
        $this->assert_rejected('checklist', fn() => $this->send($id));
    }

    /**
     * The hook of Virtualización is asked outside any lock, and its answer is checked again: a closure or a suspension
     * while it answers denies the read, recorded with its reason; the detail is read after the answer (Codex S11-S12 H4).
     *
     * Criterios: CA-SOL-11.3, CA-SOL-11.7, CA-SOL-10.6
     */
    public function test_api_hook_checked_again_after_its_answer(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $designer = (int) $this->getDataGenerator()->create_user()->id;
        require_once(__DIR__ . '/../../fixtures/project_access.php');
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance([
            'local_syllabus' => __DIR__ . '/../../fixtures/project_access_hooks.php',
        ]));
        \local_syllabus\fixtures\project_access::$assigned = [$designer . '-' . $itemid => true];
        $denials = fn(): array => array_values(array_map(
            fn(\stdClass $e): string => $e->details['reason'],
            array_filter(
                recorder::get_for_entity(request_service::ENTITY, $id),
                fn(\stdClass $e): bool => $e->action === 'access_denied' && (int) $e->actorid === $designer
            )
        ));

        // The answer arrives while nothing changes: the detail is the one read after it.
        $this->assertSame(request_service::ADMITTED, \local_syllabus\api\request::get($itemid, $designer)->status);

        // A suspension while Virtualización answers.
        \local_syllabus\fixtures\project_access::$during = function () use ($DB, $designer): void {
            $DB->set_field('user', 'suspended', 1, ['id' => $designer]);
        };
        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 0, $designer));
        $this->assertSame(['user'], $denials());
        $DB->set_field('user', 'suspended', 0, ['id' => $designer]);

        // A closure by CREA reception while Virtualización answers: the lock is free, the closure goes through.
        \local_syllabus\fixtures\project_access::$during = function () use ($crea, $id): void {
            reception::close($crea, $id, (int) request_service::get($id)->lockversion, 'Cierre durante la consulta (ficticio).');
        };
        $this->assert_denied(fn() => \local_syllabus\api\request::get($itemid, $designer));
        $this->assertSame(request_service::CANCELLED, request_service::get($id)->status);
        $this->assertSame(['user', 'state'], $denials());
        \local_syllabus\fixtures\project_access::$during = null;
        \local_syllabus\fixtures\project_access::$assigned = [];
    }

    /**
     * An altered version of the package is never served by the API nor admitted, and a request without a version is not
     * admitted: each refusal stays in the history with the version and the fingerprints, without the content; the page
     * keeps the diagnosis for its readers (Codex S11-S12 H5).
     *
     * Criterios: CA-SOL-08.6, CA-SOL-09.1, CA-GEN-08.1
     */
    public function test_altered_or_missing_package_refused(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->approved_delivery();
        $id = $this->draft();
        $row = $this->send($id);
        $itemid = (int) request_service::item($id)->id;
        $snapshot = json_decode($DB->get_field(package_builder::TABLE, 'snapshot', ['id' => $row->id]), true);
        $snapshot['request']['scope'] = 'Alterado (ficticio)';
        $DB->set_field(package_builder::TABLE, 'snapshot', json_encode($snapshot), ['id' => $row->id]);
        $refusals = fn(string $action): array => array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === $action
        ));

        $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 0, $this->andres));
        $altered = $refusals('package_altered');
        $this->assertCount(1, $altered);
        $this->assertSame('api', $altered[0]->details['channel']);
        $this->assertSame(1, $altered[0]->details['version']);
        $this->assertSame((string) $row->contenthash, $altered[0]->details['stored']);
        $this->assertArrayNotHasKey('package', $altered[0]->details);
        $this->assertStringNotContainsString('Alterado', json_encode($altered[0]->details));

        $this->assert_rejected('package', fn() => reception::admit($crea, $id, $this->version($id), reception::CHECKS, false));
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $this->assertSame('admit', $refusals('package_altered')[1]->details['channel']);

        $DB->delete_records(package_builder::TABLE, ['requestitemid' => $itemid]);
        $this->assert_rejected('package', fn() => reception::admit($crea, $id, $this->version($id), reception::CHECKS, false));
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $missing = $refusals('package_missing');
        $this->assertCount(1, $missing);
        $this->assertSame(0, $missing[0]->details['version']);
        $this->assertSame([], \local_syllabus\api\request::get_admitted(0, $this->user_with(['local/syllabus:readadmitted'])));
    }

    /**
     * The service user of get_admitted is judged with the same predicate of an active account as the central evaluator:
     * suspended, deleted, the guest and an account with authentication nologin are denied (Codex S11-S12 H6).
     *
     * Criterios: CA-GEN-08.8, CA-GEN-02.4
     */
    public function test_api_active_account(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $this->admitted($crea);
        $service = $this->user_with(['local/syllabus:readadmitted']);
        $this->assertCount(1, \local_syllabus\api\request::get_admitted(0, $service));
        foreach (['auth' => 'nologin', 'suspended' => 1, 'deleted' => 1] as $field => $value) {
            $previous = $DB->get_field('user', $field, ['id' => $service]);
            $DB->set_field('user', $field, $value, ['id' => $service]);
            $this->assert_denied(fn() => \local_syllabus\api\request::get_admitted(0, $service));
            $DB->set_field('user', $field, $previous, ['id' => $service]);
        }
        $this->assert_denied(fn() => \local_syllabus\api\request::get_admitted(0, (int) guest_user()->id));
        $this->assertCount(1, \local_syllabus\api\request::get_admitted(0, $service));
    }

    /**
     * An item that does not exist, a version that does not exist and an item outside the reach of the reader leave the
     * same trace: notfound on request_item with the id received, no entity nor unit, nothing of the request (Codex
     * S11-S12 H7).
     *
     * Criterios: CA-GEN-02.4, CA-SOL-11.7
     */
    public function test_api_trace_of_absence_and_scope(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $cases = [
            [$crea, $itemid + 1000, 0, fn() => \local_syllabus\api\package::get($itemid + 1000, 0, $crea)],
            [$crea, $itemid, 7, fn() => \local_syllabus\api\package::get($itemid, 7, $crea)],
            [$stranger, $itemid, 1, fn() => \local_syllabus\api\package::get($itemid, 1, $stranger)],
            [$stranger, $itemid, null, fn() => \local_syllabus\api\request::get($itemid, $stranger)],
        ];
        foreach ($cases as [$userid, $requested, $version, $call]) {
            $DB->delete_records('local_syllabus_history', ['action' => 'access_denied']);
            $this->assert_denied($call);
            $entries = array_values($DB->get_records('local_syllabus_history', ['action' => 'access_denied']));
            $this->assertCount(1, $entries);
            $this->assertSame((int) $userid, (int) $entries[0]->actorid);
            $this->assertSame('request_item', $entries[0]->entitytype);
            $this->assertSame(0, (int) $entries[0]->entityid);
            $this->assertSame(0, (int) $entries[0]->unitid);
            $details = json_decode($entries[0]->details, true);
            $this->assertSame('notfound', $details['reason']);
            $this->assertSame($requested, $details['requestedid']);
            $this->assertSame($version, $details['version'] ?? null);
            $this->assertEmpty($details['status'] ?? null);
            $this->assertStringNotContainsString('10401A', (string) $entries[0]->details);
        }
    }

    /**
     * The writes of the history that change the state of a request carry from and to: the edition that brings a returned
     * request back to draft and the cancellation (Codex S11-S12 H7).
     *
     * Criterios: CA-SOL-12.1, CA-SOL-09.2
     */
    public function test_history_of_state_changes(): void {
        global $DB;
        $id = $this->draft();
        $last = function (string $action) use ($id): array {
            $entries = array_filter(
                recorder::get_for_entity(request_service::ENTITY, $id),
                fn(\stdClass $e): bool => $e->action === $action
            );
            usort($entries, fn(\stdClass $a, \stdClass $b): int => (int) $b->id <=> (int) $a->id);
            return $entries[0]->details;
        };
        request_service::update($this->andres, $id, ['duration' => '17 semanas'], $this->version($id));
        $this->assertArrayNotHasKey('from', $last('request_edit'));
        $DB->set_field(request_service::TABLE, 'status', request_service::RETURNED, ['id' => $id]);
        request_service::update($this->andres, $id, ['duration' => '18 semanas'], $this->version($id));
        $edit = $last('request_edit');
        $this->assertSame(request_service::RETURNED, $edit['from']);
        $this->assertSame(request_service::DRAFT, $edit['to']);
        request_service::cancel($this->andres, $id, 'Ya no se requiere (ficticio).', $this->version($id));
        $cancel = $last('request_cancel');
        $this->assertSame(request_service::DRAFT, $cancel['from']);
        $this->assertSame(request_service::CANCELLED, $cancel['to']);
    }

    /**
     * The corrections of an approved delivery are the relinks after its approval in the sequence of the history: one of
     * the draft in the same second as the approval is not one (Codex S11-S12, residual of H2 of S9-S10).
     *
     * Criterios: CA-INS-12.4
     */
    public function test_corrections_anchored_to_the_history(): void {
        $deliveryid = $this->approved_delivery(delivery_service::FULL, function (int $deliveryid): void {
            // The clock is frozen: this entry and the approval share the second.
            recorder::record(delivery_service::ENTITY, $deliveryid, 0, 'delivery_relink', $this->andres, null, [
                'fromrevid' => 1, 'from' => 'Z1', 'torevid' => $this->revid, 'to' => 'A1',
            ]);
        });
        $this->assertSame([], delivery_service::package($deliveryid)['corrections']);
        $this->assertSame($this->revid, delivery_service::package($deliveryid)['approved']['syllabusrevid']);
    }
    /**
     * Approves a delivery submitted, as Andrés, with every criterion of the rubric sufficient.
     *
     * @param int $id Delivery.
     */
    private function approve_delivery(int $id): void {
        global $DB;
        $record = $DB->get_record(delivery_service::TABLE, ['id' => $id], 'contenthash, lockversion');
        $ratings = [];
        foreach (rubric::CRITERIA as $criterion) {
            $ratings[$criterion] = ['rating' => rubric::SUFFICIENT, 'notes' => '', 'topics' => []];
        }
        decision_service::approve($this->andres, delivery_target::TYPE, $id, ['contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion], ['rubric' => $ratings, 'acknowledged' => []]);
    }

    /**
     * Routes the hook project_access_requested to the fixture with the projects assigned.
     *
     * @param array $assigned Pairs userid-requestitemid, true when the project is assigned.
     */
    private function projects(array $assigned): void {
        require_once(__DIR__ . '/../../fixtures/project_access.php');
        \core\di::set(\core\hook\manager::class, \core\hook\manager::phpunit_get_instance([
            'local_syllabus' => __DIR__ . '/../../fixtures/project_access_hooks.php',
        ]));
        \local_syllabus\fixtures\project_access::$assigned = $assigned;
    }

    /**
     * An admitted item of another subject (10106), inserted directly as fictitious data of a reconciliation.
     *
     * @param string $code Code of the project.
     * @param int $timereceived Complete reception.
     * @param int $admissionseq Technical cursor of its admission.
     * @return int Item.
     */
    private function other_admitted(string $code, int $timereceived, int $admissionseq): int {
        global $DB;
        $subject = $this->pilot['subjects']['10106'];
        $requestid = (int) $DB->insert_record(request_service::TABLE, (object) ['unitid' => (int) $subject->unitid,
            'interventiontype' => request_service::TYPE_FULL, 'status' => request_service::ADMITTED,
            'timesent' => $timereceived, 'timereceived' => $timereceived, 'timecreated' => $timereceived]);
        return (int) $DB->insert_record(request_service::ITEMS, (object) ['requestid' => $requestid,
            'subjectid' => (int) $subject->id, 'code' => $code, 'syllabusrevid' => (int) $this->pilot['revisions']['10106']->id,
            'admissibility' => 'admitted', 'admissionseq' => $admissionseq, 'timecreated' => $timereceived]);
    }

    /**
     * The global reading of site administrators (D-083) stays in the interface and never opens a reading through the
     * API: the administrator and a user with only viewall are denied by request::get, package::get and the readings of
     * subject and revision, with the trace of an unreachable record and no reading of administrator recorded (D-091 a).
     *
     * Criterios: CA-GEN-08.2, CA-SOL-11.6, CA-SOL-11.7
     */
    public function test_api_without_global_reading(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $admin = (int) get_admin()->id;
        $viewer = $this->user_with([policy::VIEWALL_CAPABILITY]);
        $target = \local_syllabus\local\access\target::request($id);
        foreach ([$admin, $viewer] as $userid) {
            // The interface of Syllabus still reads it (D-083).
            $this->assertTrue(\local_syllabus\local\access\permission_service::check(
                $userid,
                \local_syllabus\local\access\action::REQUEST_VIEW,
                $target
            )->allowed);
            $DB->delete_records('local_syllabus_history', ['action' => 'admin_view']);
            $this->assert_denied(fn() => \local_syllabus\api\request::get($itemid, $userid));
            $this->assert_denied(fn() => \local_syllabus\api\package::get($itemid, 0, $userid));
            $this->assert_denied(fn() => \local_syllabus\api\subject::get('10401', $userid));
            $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($this->revid, $userid));
            $this->assertSame(0, $DB->count_records('local_syllabus_history', ['action' => 'admin_view']));
            $denied = $DB->get_records('local_syllabus_history', ['action' => 'access_denied', 'actorid' => $userid]);
            foreach ($denied as $entry) {
                $this->assertSame('notfound', json_decode($entry->details, true)['reason']);
            }
        }
        // CREA reception reads by its institutional grant, as before.
        $this->assertSame($itemid, \local_syllabus\api\request::get($itemid, $crea)->summary->requestitemid);
    }

    /**
     * The technical cursor of the admissions: an item sent first and admitted later lands behind a cursor of
     * get_admitted kept on timereceived, but never behind the cursor of get_admissions, which grows with each admission
     * under the lock; the queue keeps its order by timereceived; 501 items admitted in the same second are paged without
     * a loss; an item closed leaves the list (D-091 b, Codex S11-S12 H1).
     *
     * Criterios: CA-GEN-08.6, CA-SOL-10.1, CA-SOL-10.6, CA-GEN-09.1
     */
    public function test_admission_cursor(): void {
        $crea = $this->user_with(['local/syllabus:receive']);
        $service = $this->user_with(['local/syllabus:readadmitted']);
        $this->approved_delivery();
        $id = $this->draft();
        $this->clock_at('2027-03-03 09:00:00');
        $this->send($id);
        $itemid = (int) request_service::item($id)->id;
        // Another item, sent later and admitted first (fictitious).
        $later = (new \DateTimeImmutable('2027-03-05 10:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $other = $this->other_admitted('10106A', $later, 1);

        $first = \local_syllabus\api\request::get_admitted(0, $service);
        $this->assertSame([$other], array_column($first, 'requestitemid'));
        $timecursor = [end($first)->timereceived, end($first)->requestitemid];
        $admissions = \local_syllabus\api\request::get_admissions(0, $service);
        $this->assertSame([$other], array_column($admissions, 'requestitemid'));
        $this->assertSame(1, $admissions[0]->admissioncursor);

        $this->clock_at('2027-03-06 08:00:00');
        $this->admitted($crea, $id);
        $this->assertSame(2, (int) request_service::item($id)->admissionseq);
        // The cursor by reception leaves the late admission behind it: the defect of H1.
        $this->assertSame([], \local_syllabus\api\request::get_admitted($timecursor[0], $service, $timecursor[1]));
        // The technical cursor serves it.
        $next = \local_syllabus\api\request::get_admissions(1, $service);
        $this->assertSame([$itemid], array_column($next, 'requestitemid'));
        $this->assertSame(2, $next[0]->admissioncursor);
        $this->assertSame([], \local_syllabus\api\request::get_admissions(2, $service));
        // The queue still orders by complete reception: the item sent first comes first (D-031, RN-SOL-26).
        $this->assertSame([$itemid, $other], array_column(\local_syllabus\api\request::get_admitted(0, $service), 'requestitemid'));
        $this->assertSame(2, \local_syllabus\api\request::get($itemid, $crea)->summary->admissioncursor);
        // The admission keeps the number in the history.
        $entries = array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'request_admit'
        );
        $this->assertSame(2, end($entries)->details['admissionseq']);
        // Only the service user reads the cursor.
        foreach ([(int) get_admin()->id, $crea] as $userid) {
            $this->assert_denied(fn() => \local_syllabus\api\request::get_admissions(0, $userid));
        }

        // 501 items admitted in the same second: two pages, nothing lost nor repeated.
        $second = (new \DateTimeImmutable('2027-03-07 10:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
        for ($i = 1; $i <= 501; $i++) {
            $this->other_admitted('F' . str_pad((string) $i, 5, '0', STR_PAD_LEFT), $second, 2 + $i);
        }
        $seen = [];
        $after = 0;
        $calls = 0;
        do {
            $page = \local_syllabus\api\request::get_admissions($after, $service);
            $calls++;
            foreach ($page as $summary) {
                $seen[] = $summary->requestitemid;
                $after = $summary->admissioncursor;
            }
        } while ($page);
        $this->assertSame(3, $calls);
        $this->assertCount(503, $seen);
        $this->assertCount(503, array_unique($seen));

        // A closed item leaves the list.
        reception::close($crea, $id, $this->version($id), 'Cierre (ficticio).');
        $this->assertNotContains($itemid, array_column(\local_syllabus\api\request::get_admissions(1, $service), 'requestitemid'));
    }

    /**
     * The files fixed in the package: the image of a development and the file of a resource are listed with their
     * fingerprints and an URL of the package; the designer of the project downloads them through the package, not by
     * the direct route of the delivery; after the delivery is replaced and adopted, version 1 still serves its files; a
     * file outside the package, a changed file and a stranger are denied, and every download stays in the history
     * (Codex S11-S12 H3).
     *
     * Criterios: CA-SOL-11.3, CA-SOL-08.1, CA-GEN-08.1, CA-INS-05.2, CA-INS-05.3
     */
    public function test_pinned_files_of_the_package(): void {
        global $DB;
        $this->preventResetByRollback();
        $crea = $this->user_with(['local/syllabus:receive']);
        $deliveryid = $this->approved_delivery(delivery_service::FULL, null, true);
        $id = $this->draft();
        $this->send($id);
        $this->admitted($crea, $id);
        $itemid = (int) request_service::item($id)->id;
        $package = \local_syllabus\api\package::get($itemid, 0, $this->andres);
        $files = array_column($package->files, null, 'filename');
        $this->assertSame(['grafica.png', 'guia.pdf'], array_keys($files));
        $this->assertSame(delivery_service::DEVAREA, $files['grafica.png']['area']);
        $this->assertSame(sha1('png ficticio'), $files['grafica.png']['contenthash']);
        $this->assertSame(resource_service::FILEAREA, $files['guia.pdf']['area']);
        $this->assertSame(sha1('pdf ficticio'), $files['guia.pdf']['contenthash']);
        $this->assertStringContainsString('/local_syllabus/package/' . $itemid . '/1/resource/', $files['guia.pdf']['url']);
        $this->assertSame($this->revid, $package->syllabusrevid);
        $pinned = $files['guia.pdf'];
        $get = fn(int $version, array $file, int $userid): \stored_file => \local_syllabus\api\package::get_file(
            $itemid,
            $version,
            $file['area'],
            $file['itemid'],
            $file['filepath'],
            $file['filename'],
            $userid
        );

        $designer = (int) $this->getDataGenerator()->create_user()->id;
        $this->projects([$designer . '-' . $itemid => true]);
        $this->assertSame('pdf ficticio', $get(1, $pinned, $designer)->get_content());
        $this->assertSame('png ficticio', $get(0, $files['grafica.png'], $designer)->get_content());
        // The direct route of the delivery keeps its own rule: the designer has no permission there.
        $this->assertNull(\local_syllabus\local\workflow\file_access::delivery_file(
            $designer,
            resource_service::FILEAREA,
            $pinned['itemid'],
            '/',
            'guia.pdf'
        ));
        $downloads = array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'package_file_download' && (int) $e->actorid === $designer
        );
        $this->assertCount(2, $downloads);
        // The version asked for and the one served, each in its own field: 0 asks for the latest (Codex S15 H6).
        $served = array_map(fn(\stdClass $e): array => [$e->details['version'], $e->details['servedversion']], $downloads);
        $this->assertEqualsCanonicalizing([[1, 1], [0, 1]], array_values($served));

        // A stranger, a name not fixed and another item id of the area are denied.
        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => $get(1, $pinned, $stranger));
        $this->assert_denied(fn() => $get(1, ['filename' => 'otro.pdf'] + $pinned, $designer));
        $this->assert_denied(fn() => $get(1, ['itemid' => $pinned['itemid'] + 1000] + $pinned, $designer));

        // The delivery is replaced by a new one, approved and adopted: version 1 still serves its own bytes.
        $newid = \local_syllabus\local\delivery\migration_service::derive($this->andres, $deliveryid, [
            'torevid' => $this->revid,
            'lockversion' => (int) delivery_service::get($deliveryid)->lockversion,
        ]);
        $topics = $DB->get_records_menu(delivery_service::TOPICS, ['deliveryid' => $newid], 'id', 'id, lockversion');
        foreach ($topics as $dtid => $v) {
            delivery_service::save_topic($this->julian, (int) $dtid, ['example' => '<p>Nuevo ejemplo (ficticio).</p>'], (int) $v);
            delivery_service::mark_developed($this->julian, (int) $dtid);
        }
        decision_service::submit($this->julian, delivery_target::TYPE, $newid);
        $this->approve_delivery($newid);
        $this->assertSame(delivery_service::SUPERSEDED, delivery_service::get($deliveryid)->status);
        $adopter = $this->user_with([adoption::CAPABILITY]);
        $this->assertSame(2, \local_syllabus\api\package::adopt(
            $itemid,
            $this->revid,
            $newid,
            'Nueva entrega (ficticio).',
            $adopter
        ));
        $this->assertSame('pdf ficticio', $get(1, $pinned, $designer)->get_content());
        $second = array_column(\local_syllabus\api\package::get($itemid, 2, $designer)->files, null, 'filename');
        $this->assertNotSame($pinned['itemid'], $second['guia.pdf']['itemid']);
        $this->assertStringContainsString('/package/' . $itemid . '/2/', $second['guia.pdf']['url']);
        // A file of version 2 is not a file of version 1.
        $this->assert_denied(fn() => $get(1, $second['guia.pdf'], $designer));

        // Bytes changed under the same name: never served as the evidence fixed.
        $file = get_file_storage()->get_file(
            \core\context\system::instance()->id,
            'local_syllabus',
            $pinned['area'],
            $pinned['itemid'],
            '/',
            'guia.pdf'
        );
        $record = ['contextid' => $file->get_contextid(), 'component' => 'local_syllabus', 'filearea' => $pinned['area'],
            'itemid' => $pinned['itemid'], 'filepath' => '/', 'filename' => 'guia.pdf'];
        $file->delete();
        get_file_storage()->create_file_from_string($record, 'pdf alterado (ficticio)');
        $this->assert_denied(fn() => $get(1, $pinned, $designer));
        $altered = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'package_file_altered'
        ));
        $this->assertCount(1, $altered);
        $this->assertSame(sha1('pdf ficticio'), $altered[0]->details['stored']);
        \local_syllabus\fixtures\project_access::$assigned = [];
    }

    /**
     * The explicit adoption of an updated package: with the capability of Virtualización (never by doanything, nor the
     * academic lead, the supervisor or CREA reception), on an admitted item, an approved revision of the same subject
     * creates the next version on it and keeps the earlier one unchanged; a draft or pending revision, another subject,
     * nothing new and an empty reason are refused; an approved revision without adoption does not change the package;
     * the history and the event keep who, when and why; the project shows the revision adopted.
     *
     * Criterios: CA-SEG-08.1, CA-SEG-08.2, CA-SEG-08.3, CA-SEG-08.4, CA-SEG-07.4
     */
    public function test_adoption(): void {
        global $DB;
        // The adoption refuses an open transaction, so the test runs without the one that resets the database.
        $this->preventResetByRollback();
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $adopter = $this->user_with([adoption::CAPABILITY]);
        $first = \local_syllabus\api\package::get($itemid, 1, $this->andres);

        // B1 in elaboration: refused (CA-SEG-08.2); approved, it does not change the package by itself (CA-SEG-08.3).
        $working = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->assert_rejected('syllabusrevid', fn() => \local_syllabus\api\package::adopt(
            $itemid,
            $working,
            null,
            'Adoptar B1 (ficticio).',
            $adopter
        ));
        $this->approve_revision($working);
        $this->assertCount(1, package_builder::versions($itemid));

        // Who may not adopt: the lead, the supervisor, CREA reception, the site administrator (D-052).
        $supervisor = (int) $this->pilot['users']['marta']->id;
        foreach ([$this->andres, $supervisor, $crea, (int) get_admin()->id] as $userid) {
            $this->assert_denied(fn() => \local_syllabus\api\package::adopt(
                $itemid,
                $working,
                null,
                'Motivo (ficticio).',
                $userid
            ));
        }
        $this->assert_rejected('reason', fn() => \local_syllabus\api\package::adopt($itemid, $working, null, '  ', $adopter));
        $this->assert_rejected('syllabusrevid', fn() => \local_syllabus\api\package::adopt(
            $itemid,
            $this->revid,
            null,
            'Nada nuevo (ficticio).',
            $adopter
        ));
        $this->assert_rejected('syllabusrevid', fn() => \local_syllabus\api\package::adopt(
            $itemid,
            (int) $this->pilot['revisions']['10106']->id,
            null,
            'Otra asignatura (ficticio).',
            $adopter
        ));
        $this->assert_rejected('deliveryid', fn() => \local_syllabus\api\package::adopt(
            $itemid,
            $working,
            (int) $first->blocks['traceability']['deliveryids'][0],
            'Entrega de A1 sobre B1 (ficticio).',
            $adopter
        ));

        // The plans of the context change after the admission: the adoption keeps what the programme sent (Codex S15 H3).
        $DB->execute("UPDATE {local_syllabus_plan_entry} SET planlevel = planlevel + 1");
        $events = $this->redirectEvents();
        $this->clock_at('2027-03-10 11:00:00');
        $version = \local_syllabus\api\package::adopt($itemid, $working, null, 'Novedad atendida con B1 (ficticio).', $adopter);
        $this->assertSame(2, $version);
        $created = array_values(array_filter(
            $events->get_events(),
            fn($e) => $e instanceof \local_syllabus\event\package_version_created
        ));
        $this->assertCount(1, $created);
        $this->assertSame(2, $created[0]->other['version']);
        $events->close();

        $second = \local_syllabus\api\package::get($itemid, 2, $this->andres);
        $this->assertSame($working, $second->syllabusrevid);
        $this->assertSame($working, $second->blocks['traceability']['syllabusrevid']);
        $adopted = $second->blocks['traceability']['adoption'];
        $this->assertSame($adopter, $adopted['by']);
        $this->assertSame('Novedad atendida con B1 (ficticio).', $adopted['reason']);
        $this->assertSame(adoption::ORIGIN_REAL, $adopted['origin']);
        $this->assertSame(1, $adopted['fromversion']);
        // The inputs of the earlier version are kept as they were.
        $this->assertSame($first->blocks['inputs'], $second->blocks['inputs']);
        // The submission keeps its sender and date, the request and the context it sent; only the RAP contributions are
        // fixed again on the revision adopted. The adopter is the author of the version, not of the submission (H3).
        $sent = $first->blocks['traceability'];
        $this->assertNotSame($adopter, $sent['sentby']);
        $this->assertSame($sent['sentby'], $second->blocks['traceability']['sentby']);
        $this->assertSame($sent['timesent'], $second->blocks['traceability']['timesent']);
        $this->assertSame($first->blocks['request'], $second->blocks['request']);
        $strip = fn(array $context): array => array_map(
            fn(array $c): array => array_diff_key($c, ['rap' => 1]),
            $context['contexts']
        );
        $this->assertSame($strip($first->blocks['context']), $strip($second->blocks['context']));
        $this->assertSame($first->blocks['context']['ownerunit'], $second->blocks['context']['ownerunit']);
        $this->assertEquals($adopter, package_builder::version_row($itemid, 2)->createdby);
        // Version 1 is unchanged and still served.
        $again = \local_syllabus\api\package::get($itemid, 1, $this->andres);
        $this->assertSame($first->contenthash, $again->contenthash);
        $this->assertSame($first->blocks, $again->blocks);
        $this->assertSame($this->revid, $again->syllabusrevid);

        $entries = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === adoption::ACTION
        ));
        $this->assertCount(1, $entries);
        $this->assertEquals($adopter, $entries[0]->actorid);
        $this->assertSame('10401B r1', $entries[0]->details['revision']);
        $this->assertSame((
            new \DateTimeImmutable('2027-03-10 11:00:00', new \DateTimeZone('America/Bogota'))
        )->getTimestamp(), (int) $entries[0]->timecreated);
        $this->assertSame(2, \local_syllabus\api\request::get($itemid, $crea)->summary->packageversion);

        // Inside a transaction of the caller the adoption is refused: the lock of Syllabus must last until the commit
        // (Codex S15 H8, contract section 5.4).
        $b2 = syllabus_service::open_revision($this->andres, $this->subjectid, 'formal', 'Corrección B2 (ficticia).');
        $this->approve_revision($b2);
        $transaction = $DB->start_delegated_transaction();
        try {
            \local_syllabus\api\package::adopt($itemid, $b2, null, 'Dentro de una transacción (ficticio).', $adopter);
            $this->fail('An adoption inside a transaction should be refused.');
        } catch (\dml_transaction_exception $e) {
            $this->assertStringContainsString('transaction', $e->getMessage());
        }
        $transaction->allow_commit();
        // A failure while the simulation resolves leaves nothing: no version, no history, no event.
        $before = count(recorder::get_for_entity(request_service::ENTITY, $id));
        try {
            adoption::adopt(
                $itemid,
                $b2,
                null,
                'Falla al resolver (ficticio).',
                $adopter,
                adoption::ORIGIN_SIMULATED,
                function (): void {
                    throw new \RuntimeException('Fallo simulado (ficticio).');
                }
            );
            $this->fail('The failure should reach the caller.');
        } catch (\RuntimeException $e) {
            $this->assertSame('Fallo simulado (ficticio).', $e->getMessage());
        }
        $this->assertCount(2, package_builder::versions($itemid));
        $this->assertCount($before, recorder::get_for_entity(request_service::ENTITY, $id));

        // A closed project adopts nothing.
        reception::close($crea, $id, $this->version($id), 'Cierre (ficticio).');
        $formal = syllabus_service::open_revision($this->andres, $this->subjectid, 'formal', 'Corrección B3 (ficticia).');
        $this->approve_revision($formal);
        $this->assert_denied(fn() => \local_syllabus\api\package::adopt($itemid, $formal, null, 'Motivo (ficticio).', $adopter));
    }

    /**
     * The upgrade to 0.9.3 gives each version stored before the revision that its own snapshot fixed: a request returned
     * on A r1 and sent again on B r1 keeps a version of each, and the first is not attributed to B. A version whose
     * snapshot is altered takes the revision of the item and leaves an entry for a review of the data. Run again, it
     * changes nothing (Codex S15 H1).
     *
     * Criterios: CA-SOL-08.6, CA-SEG-08.3
     */
    public function test_upgrade_package_revisions(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/local/syllabus/db/upgradelib.php');
        $this->preventResetByRollback();
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $b1 = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->approve_revision($b1);
        $adopter = $this->user_with([adoption::CAPABILITY]);
        \local_syllabus\api\package::adopt($itemid, $b1, null, 'Reenvío sobre B1 (ficticio).', $adopter);
        // The state of a site before S15: no revision in the versions, the item on the last revision sent.
        $DB->set_field(package_builder::TABLE, 'syllabusrevid', 0, ['requestitemid' => $itemid]);
        $DB->set_field(request_service::ITEMS, 'syllabusrevid', $b1, ['id' => $itemid]);
        $this->assertSame(['fixed' => 2, 'review' => 0], local_syllabus_upgrade_package_revisions());
        $this->assertSame($this->revid, (int) package_builder::version_row($itemid, 1)->syllabusrevid);
        $this->assertSame($b1, (int) package_builder::version_row($itemid, 2)->syllabusrevid);
        $this->assertSame(['fixed' => 0, 'review' => 0], local_syllabus_upgrade_package_revisions());

        // An altered snapshot cannot confirm its revision: the revision of the item and an entry for a review.
        $row = package_builder::version_row($itemid, 1);
        $snapshot = json_decode($DB->get_field(package_builder::TABLE, 'snapshot', ['id' => $row->id]), true);
        $snapshot['request']['scope'] = 'Alterado (ficticio)';
        $DB->set_field(package_builder::TABLE, 'snapshot', json_encode($snapshot), ['id' => $row->id]);
        $DB->set_field(package_builder::TABLE, 'syllabusrevid', 0, ['id' => $row->id]);
        $this->assertSame(['fixed' => 0, 'review' => 1], local_syllabus_upgrade_package_revisions());
        $this->assertSame($b1, (int) package_builder::version_row($itemid, 1)->syllabusrevid);
        $review = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'package_revision_review'
        ));
        $this->assertCount(1, $review);
        $this->assertSame(['version' => 1, 'intact' => false, 'fixed' => $this->revid, 'assigned' => $b1], array_intersect_key(
            $review[0]->details,
            ['version' => 1, 'intact' => 1, 'fixed' => 1, 'assigned' => 1]
        ));
        $this->assertSame(['fixed' => 0, 'review' => 0], local_syllabus_upgrade_package_revisions());
    }

    /**
     * The readings of context of the contract 1.3.0: subject::get gives the identity, the owner unit, the current revision
     * and the plans; syllabus::get_revision gives an approved revision with the blocks of the package. The lead reads
     * them by assignment; a designer reads them only through a project that contains them; a draft revision and a
     * stranger are denied.
     *
     * Criterios: CA-GEN-08.1, CA-SOL-11.3, CA-SOL-11.6
     */
    public function test_subject_and_revision_api(): void {
        global $DB;
        $crea = $this->user_with(['local/syllabus:receive']);
        $id = $this->admitted($crea);
        $itemid = (int) request_service::item($id)->id;
        $subject = \local_syllabus\api\subject::get('10401', $this->andres);
        $this->assertSame($this->subjectid, $subject->subjectid);
        $this->assertSame('104', $subject->unit['code']);
        $this->assertSame($this->revid, $subject->currentrevision['id']);
        $this->assertSame(['PADM', 'PADM-H', 'PNEG'], array_values(array_unique(array_column($subject->plans, 'plancode'))));
        $this->assertSame(\local_syllabus\api\version::CURRENT, $subject->apiversion);
        $revision = \local_syllabus\api\syllabus::get_revision($this->revid, $this->andres);
        $package = \local_syllabus\api\package::get($itemid, 1, $this->andres);
        $this->assertSame($package->blocks['syllabus'], $revision->blocks['syllabus']);
        $this->assertSame('A', $revision->letter);
        $this->assertSame(syllabus_service::CURRENT, $revision->status);

        $designer = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => \local_syllabus\api\subject::get('10401', $designer));
        $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($this->revid, $designer));
        $this->projects([$designer . '-' . $itemid => true]);
        $this->assertSame('10401', \local_syllabus\api\subject::get('10401', $designer)->code);
        $this->assertSame($this->revid, \local_syllabus\api\syllabus::get_revision($this->revid, $designer)->syllabusrevid);
        // A revision outside the package of the project, or in elaboration, is not read through the project.
        $working = syllabus_service::open_revision($this->andres, $this->subjectid, 'substantive', 'Cambio (ficticio).');
        $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($working, $designer));
        $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($working, $this->andres));
        $this->assert_denied(fn() => \local_syllabus\api\subject::get('99999', $this->andres));
        // The index of the version only selects candidates: a version whose snapshot fixed another revision, or an
        // altered one, never opens the reading through the project, and the history keeps it (Codex S15 H2).
        $this->approve_revision($working);
        $row = package_builder::version_row($itemid, 1);
        $DB->set_field(package_builder::TABLE, 'syllabusrevid', $working, ['id' => $row->id]);
        $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($working, $designer));
        $mismatch = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'package_index_mismatch'
        ));
        $this->assertCount(1, $mismatch);
        $this->assertSame(['indexed' => $working, 'fixed' => $this->revid], array_intersect_key(
            $mismatch[0]->details,
            ['indexed' => 1, 'fixed' => 1]
        ));
        $DB->set_field(package_builder::TABLE, 'syllabusrevid', $this->revid, ['id' => $row->id]);
        $snapshot = json_decode($DB->get_field(package_builder::TABLE, 'snapshot', ['id' => $row->id]), true);
        $snapshot['request']['scope'] = 'Alterado (ficticio)';
        $DB->set_field(package_builder::TABLE, 'snapshot', json_encode($snapshot), ['id' => $row->id]);
        $this->assert_denied(fn() => \local_syllabus\api\syllabus::get_revision($this->revid, $designer));
        $altered = array_values(array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn(\stdClass $e): bool => $e->action === 'package_altered' && $e->details['channel'] === 'context'
        ));
        $this->assertCount(1, $altered);
        \local_syllabus\fixtures\project_access::$assigned = [];
        // A code missing and a subject out of reach leave the same trace: the code received and no id (Codex H7).
        $stranger = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => \local_syllabus\api\subject::get('10401', $stranger));
        $this->assert_denied(fn() => \local_syllabus\api\subject::get('99999', $stranger));
        $traces = $DB->get_records('local_syllabus_history', ['actorid' => $stranger], 'id');
        $this->assertCount(2, $traces);
        $details = array_map(fn($trace) => json_decode((string) $trace->details, true), array_values($traces));
        $this->assertSame(['requestedid' => 0, 'code' => '10401'], array_intersect_key($details[0], ['requestedid' => 1,
            'code' => 1]));
        $this->assertSame(['requestedid' => 0, 'code' => '99999'], array_intersect_key($details[1], ['requestedid' => 1,
            'code' => 1]));
        foreach ($traces as $trace) {
            $this->assertSame(0, (int) $trace->entityid);
            $this->assertSame(0, (int) $trace->unitid);
        }
        $this->expectException(\coding_exception::class);
        \local_syllabus\api\access::require_context($stranger, 'subject_view', 'plan', 1, fn(): array => []);
    }

    /**
     * The submission resolves the deliveries once, under the lock, and fixes in the package exactly those the checklist
     * took; its reads, writes, memory and size stay within the budget measured with the pilot in S19 (Codex S11-S12 H8).
     * The budget grows with the contexts, not with repeated resolutions: two contexts cost a bounded extra.
     *
     * Criterios: CA-SOL-06.1
     */
    public function test_send_budget(): void {
        global $DB;
        $deliveryid = $this->approved_delivery(delivery_service::FULL, null, true);
        $two = $this->draft(request_service::TYPE_FULL, ['PADM' => ['presencial', ''], 'PNEG' => ['presencial', '']]);

        $reads = $DB->perf_get_reads();
        $writes = $DB->perf_get_writes();
        $memory = memory_get_usage();
        $package = $this->send($two);
        $reads = $DB->perf_get_reads() - $reads;
        $writes = $DB->perf_get_writes() - $writes;
        $memory = memory_get_usage() - $memory;

        $row = $DB->get_record(package_builder::TABLE, ['id' => $package->id], 'snapshot');
        $snapshot = json_decode($row->snapshot, true);
        $this->assertSame([$deliveryid], array_column($snapshot['inputs']['deliveries'], 'deliveryid'));
        $this->assertCount(2, $snapshot['context']['contexts']);
        // Budget of the pilot (S19, measured: 90 reads, 4 writes, 0.5 MB, 5.4 kB): see notas-bd-produccion.md, BD-13.
        $this->assertLessThan(120, $reads, "reads {$reads}");
        $this->assertLessThan(10, $writes, "writes {$writes}");
        $this->assertLessThan(4 * 1024 * 1024, $memory, "memory {$memory}");
        $this->assertLessThan(64 * 1024, strlen($row->snapshot), 'size ' . strlen($row->snapshot));
    }

    /**
     * Two admissions decided at the same time by two people of CREA reception, on two requests: both pages were built
     * on their own version, the common lock serialises them, each item gets its own admission number, consecutive and
     * never repeated, and the cursor of the reconciliation returns both once and in order. The same request decided by
     * both keeps only the first decision (D-091 b, S15).
     *
     * Criterios: CA-SOL-09.7
     */
    public function test_two_simultaneous_admissions(): void {
        global $DB;
        $first = $this->user_with(['local/syllabus:receive']);
        $second = $this->user_with(['local/syllabus:receive']);
        $service = $this->user_with(['local/syllabus:readadmitted']);
        $this->approved_delivery();
        $one = $this->draft();
        $this->send($one);
        // A second subject, 10106 of Administración de Empresas, with a current syllabus fixed directly (fictitious), in a
        // plan of its programme; its request goes by the manual exception of the technical administrator.
        $subject = $this->pilot['subjects']['10106'];
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $DB->set_field(syllabus_service::REVISIONS, 'status', syllabus_service::CURRENT, ['id' => $revid]);
        $DB->set_field(syllabus_service::TABLE, 'currentrevid', $revid, ['subjectid' => $subject->id]);
        $participationid = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $this->plans['PADM'],
            'subjectid' => (int) $subject->id, 'adoptedrevid' => $revid, 'timecreated' => time()]);
        $planrevid = (int) $DB->get_field('local_syllabus_plan', 'currentrevid', ['id' => $this->plans['PADM']]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $planrevid,
            'participationid' => $participationid, 'planlevel' => 2, 'mandatory' => 1]);
        $two = request_service::create($this->laura, (int) $subject->id, request_service::TYPE_FULL, [
            'description' => 'Virtualizar Gestión de proyectos (ficticio).',
            'scope' => 'Todas las unidades (ficticio).',
            'duration' => '16 semanas',
        ]);
        request_service::set_contexts($this->laura, $two, [$participationid => ['modalityid' =>
            (int) $this->cat[catalog_service::TYPE_MODALITY]['presencial']->id, 'justification' => '']], $this->version($two));
        $this->grant($this->user_with(['local/syllabus:grantexception']), $two, 'Excepción del piloto (ficticia).');
        submission::send($this->laura, $two, $this->version($two), true);

        // Both pages are open before either decision.
        $seenone = $this->version($one);
        $seentwo = $this->version($two);

        reception::admit($first, $one, $seenone, reception::CHECKS, false);
        reception::admit($second, $two, $seentwo, reception::CHECKS, false);
        $seqone = (int) request_service::item($one)->admissionseq;
        $seqtwo = (int) request_service::item($two)->admissionseq;
        $this->assertGreaterThan(0, $seqone);
        $this->assertSame($seqone + 1, $seqtwo);

        $admissions = \local_syllabus\api\request::get_admissions(0, $service);
        $this->assertSame([$seqone, $seqtwo], array_column($admissions, 'admissioncursor'));
        $this->assertSame([], \local_syllabus\api\request::get_admissions($seqtwo, $service));

        // The second person decided the first request on the page built before: refused by its state, nothing changes.
        $this->assert_rejected('status', fn() => reception::admit($second, $one, $seenone, reception::CHECKS, false));
        $this->assertSame($seqone, (int) request_service::item($one)->admissionseq);
    }

    /**
     * A department is asked for no referents: its lead may not open nor record graduate profile, purpose, curricular
     * document or RAP, it has no current referents, and the syllabus of its subject 10401 is approved without any finding
     * about RAP, while its request to CREA meets every criterion and is sent (D-042).
     *
     * Criterios: CA-PRO-02.4
     */
    public function test_department_without_referents(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $unit = \local_syllabus\local\access\target::unit($cba);
        $actions = [
            \local_syllabus\local\access\action::REFERENT_VIEW => $unit,
            \local_syllabus\local\access\action::REFERENT_EDIT => $unit,
            \local_syllabus\local\access\action::OUTCOME_EDIT => \local_syllabus\local\access\target::new_outcome($cba),
        ];
        foreach ($actions as $action => $target) {
            $decision = \local_syllabus\local\access\permission_service::check($this->andres, $action, $target);
            $this->assertFalse($decision->allowed, $action);
            $this->assertSame(\local_syllabus\local\access\decision::REASON_UNITTYPE, $decision->reason, $action);
        }
        $this->assertNull(\local_syllabus\local\referent\referent_service::current($cba));

        $this->assertSame(syllabus_service::CURRENT, syllabus_service::get_revision($this->revid)->status);
        $codes = array_map(fn(\stdClass $f): string => $f->code, \local_syllabus\local\syllabus\validator::findings($this->revid));
        $this->assertNotContains('rapunused', $codes);

        $this->approved_delivery();
        $id = $this->draft();
        $this->assertSame([], checklist::unmet(checklist::evaluate($id)));
        $this->send($id);
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
    }

    /**
     * A subject of a continuing programme is requested by its lead with the same checklist: no criterion depends on
     * SNIES, authorised modalities or RAP, the plan needs no verification by the curriculum manager, no modality warning
     * appears, the request is sent and its package carries no RAP, profile nor authorised modalities (D-043, D-047).
     *
     * Criterios: CA-PRO-16.5
     */
    public function test_continuing_programme_request(): void {
        global $DB;
        $this->approved_delivery();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $continuing = $generator->create_unit(['code' => '901', 'unittype' => 'continuing',
            'name' => 'Diplomado en Gestión Financiera (ficticio)']);
        // The subject passes to the continuing programme, which offers it in its own plan, not verified.
        $DB->set_field('local_syllabus_subject', 'unitid', $continuing->id, ['id' => $this->subjectid]);
        $lead = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $lead, 'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => (int) $continuing->id, 'startdate' => '2026-01-01']);
        $this->plan('PDIP', (int) $continuing->id, 'current');
        $DB->set_field('local_syllabus_plan', 'verification', 0, ['id' => $this->plans['PDIP']]);

        $virtual = (int) $this->cat[catalog_service::TYPE_MODALITY]['virtual']->id;
        $id = request_service::create($lead, $this->subjectid, request_service::TYPE_FULL, [
            'description' => 'Virtualizar el diplomado (ficticio).',
            'scope' => 'Todas las unidades (ficticio).',
            'duration' => '8 semanas',
        ]);
        request_service::set_contexts($lead, $id, [$this->part['PDIP'] => ['modalityid' => $virtual,
            'justification' => '']], $this->version($id));
        $criteria = checklist::evaluate($id);
        $this->assertSame([], checklist::unmet($criteria));
        $this->assertSame([checklist::FIELDS, checklist::CONTEXTS, checklist::INSTITUTIONAL, checklist::MODALITY,
            checklist::SYLLABUS, checklist::INPUTS, checklist::RESOURCES], array_keys($criteria));

        $package = submission::send($lead, $id, $this->version($id), true);
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $context = package_builder::read((int) $package->id)['package']['context'];
        $this->assertSame('continuing', $context['ownerunit']['type']);
        $this->assertSame([], $context['contexts'][0]['rap']);
        $this->assertNull($context['contexts'][0]['graduateprofile']);
        $this->assertNull($context['contexts'][0]['authorisedmodalities']);
        $this->assertFalse($context['contexts'][0]['warning']);
    }

    /**
     * Cost of the reading of context by project (BD-12, Codex S15 H7): without an assignment, subject::get asks
     * Virtualización project by project until one grants. With 40 admitted projects of 10106 and the person assigned only
     * to the last one, the hook is dispatched 40 times and the reads grow by two per project; the person assigned to the
     * first one costs one dispatch. Measured in S19 to decide the hook by batches with Virtualización.
     *
     * Criterios: CA-GEN-08.2
     */
    public function test_context_reading_cost_by_project(): void {
        global $DB;
        $items = [];
        for ($i = 1; $i <= 40; $i++) {
            $items[] = $this->other_admitted('10106A-' . $i, 1800000000 + $i, $i);
        }
        $first = (int) $this->getDataGenerator()->create_user()->id;
        $last = (int) $this->getDataGenerator()->create_user()->id;
        $this->projects([$first . '-' . $items[0] => true, $last . '-' . end($items) => true]);
        $calls = 0;
        \local_syllabus\fixtures\project_access::$during = function () use (&$calls): void {
            $calls++;
        };

        $reads = $DB->perf_get_reads();
        $this->assertSame('10106', \local_syllabus\api\subject::get('10106', $first)->code);
        $cheap = $DB->perf_get_reads() - $reads;
        $this->assertSame(1, $calls);

        $calls = 0;
        $reads = $DB->perf_get_reads();
        $this->assertSame('10106', \local_syllabus\api\subject::get('10106', $last)->code);
        $dear = $DB->perf_get_reads() - $reads;
        $this->assertSame(40, $calls);
        // Two reads of the item per project asked, before and after the hook (measured: 24 and 102 reads).
        $this->assertLessThanOrEqual($cheap + 2 * 39, $dear, "first {$cheap}, last {$dear}");
        // Without any project the person is denied, after asking for every project.
        $calls = 0;
        $none = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_denied(fn() => \local_syllabus\api\subject::get('10106', $none));
        $this->assertSame(40, $calls);
        \local_syllabus\fixtures\project_access::$during = null;
    }
}
