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
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\syllabus_revision_target;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(request_service::class)]
#[CoversClass(checklist::class)]
#[CoversClass(submission::class)]
#[CoversClass(package_builder::class)]
#[CoversClass(reception::class)]
/**
 * Grouped requests of the same owner unit (HU-SOL-05, D-032, D-095 c, S17).
 *
 * Every unit, subject, text and person is fictitious (D-005). The clock is frozen on 2027-03-01 12:00:00
 * America/Bogota. Andrés leads the department 104, owner of 10401 (version A current) and 10402 (version A current);
 * Laura leads the programme 101, which takes both in its current plan PADM (offer presencial). The type of intervention
 * is a technical adjustment without new inputs, so each list depends only on what each test changes.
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
 */
final class request_group_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /** @var int Academic lead of 104. */
    private int $andres;

    /** @var int[] Participations in PADM keyed by subject code. */
    private array $part = [];

    /**
     * Creates the pilot, approves the syllabi of 10401 and 10402 and the plan PADM of 101 that takes both.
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
        $DB->delete_records(delivery_service::TABLE, ['id' => $this->pilot['deliveries']['10401']->id]);
        $adm = (int) $this->pilot['units']['adm']->id;
        $DB->insert_record('local_syllabus_unit_offer', (object) ['unitid' => $adm,
            'modalityid' => (int) $this->cat[catalog_service::TYPE_MODALITY]['presencial']->id, 'placeid' => 0,
            'timecreated' => time()]);
        $planid = (int) $DB->insert_record('local_syllabus_plan', (object) [
            'unitid' => $adm, 'code' => 'PADM', 'name' => 'Plan PADM (ficticio)', 'actref' => 'Acuerdo ficticio',
            'structureid' => (int) $this->cat[catalog_service::TYPE_PLANSTRUCTURE]['semestres']->id, 'levels' => 10,
            'classification' => 'current', 'verification' => 1, 'currentrevid' => 0, 'timecreated' => time(),
            'timemodified' => time(), 'usermodified' => 0,
        ]);
        $planrevid = (int) $DB->insert_record('local_syllabus_plan_rev', (object) ['planid' => $planid, 'revnum' => 1,
            'status' => 'approved', 'timecreated' => time(), 'timemodified' => time(), 'usermodified' => 0]);
        $DB->set_field('local_syllabus_plan', 'currentrevid', $planrevid, ['id' => $planid]);
        foreach (['10401', '10402'] as $level => $code) {
            $revid = $this->approved_revision($code);
            $this->part[$code] = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $planid,
                'subjectid' => $this->subject($code), 'adoptedrevid' => $revid, 'timecreated' => time()]);
            $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $planrevid,
                'participationid' => $this->part[$code], 'planlevel' => $level + 1, 'mandatory' => 1]);
        }
    }

    /**
     * Id of a pilot subject.
     *
     * @param string $code Code.
     * @return int
     */
    private function subject(string $code): int {
        return (int) $this->pilot['subjects'][$code]->id;
    }

    /**
     * Completes and approves the revision A1 of a subject of 104 as Andrés.
     *
     * @param string $code Subject.
     * @return int Revision, now current.
     */
    private function approved_revision(string $code): int {
        global $DB;
        $revid = (int) $this->pilot['revisions'][$code]->id;
        $user = $this->andres;
        syllabus_service::save_section($user, $revid, 2, ['justification' => 'Justificación ficticia.']);
        syllabus_service::save_section($user, $revid, 7, ['methodology' => 'Resolución de problemas (ficticia).',
            'nospecialcond' => 1]);
        syllabus_service::save_section($user, $revid, 8, ['evalhorizon' => 'Evaluación formativa (ficticia).']);
        $objective = item_service::add($user, $revid, item_service::OBJECTIVE, [
            'title' => 'Objetivo ficticio de ' . $code,
            'objectivetype' => item_service::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $unit = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Unidad', 'parentid' => 0]);
        $topic = item_service::add($user, $revid, item_service::TOPIC, ['title' => 'Temática', 'parentid' => $unit]);
        item_service::set_links($user, $topic, item_service::LINK_OBJECTIVES, [$objective]);
        $source = item_service::add($user, $revid, item_service::SOURCE, [
            'description' => 'Autor ficticio (2019). Obra ficticia. Editorial ficticia.',
            'classification' => item_service::BASIC,
        ]);
        item_service::link_source($user, $source, $topic, ['chapters' => '1']);
        $strategy = item_service::add($user, $revid, item_service::STRATEGY, [
            'catalogitemid' => (int) $this->cat[catalog_service::TYPE_EVALSTRATEGY]['est-03']->id,
        ]);
        item_service::set_links($user, $strategy, item_service::LINK_OBJECTIVES, [$objective]);
        item_service::set_links($user, $strategy, item_service::LINK_TOPICS, [$topic]);
        decision_service::submit($user, syllabus_revision_target::TYPE, $revid);
        $record = $DB->get_record(syllabus_service::REVISIONS, ['id' => $revid], 'contenthash, lockversion');
        $target = new syllabus_revision_target();
        $this->setUser($user);
        $draftid = random_int(100000, 999999999);
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($user)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftid, 'filepath' => '/', 'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n%ficticia\n");
        decision_service::approve($user, syllabus_revision_target::TYPE, $revid, [
            'contenthash' => (string) $record->contenthash,
            'lockversion' => (int) $record->lockversion,
        ], [
            'acknowledged' => array_keys($target->warnings($target->load($revid))),
            'actdraftitemid' => $draftid,
            'selfapproval' => true,
            'formalconfirm' => true,
        ]);
        return $revid;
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
     * Item of a subject in a request.
     *
     * @param int $id Request.
     * @param string $code Subject.
     * @return \stdClass
     */
    private function item(int $id, string $code): \stdClass {
        foreach (request_service::items($id) as $item) {
            if ((int) $item->subjectid === $this->subject($code)) {
                return $item;
            }
        }
        $this->fail('No item of ' . $code);
    }

    /**
     * Completes the item of a subject: scope, no new inputs with justification and material, context PADM presencial.
     *
     * @param int $id Request.
     * @param string $code Subject.
     */
    private function complete(int $id, string $code): void {
        $itemid = (int) $this->item($id, $code)->id;
        request_service::update($this->andres, $id, [
            'scope' => 'Ajuste técnico de ' . $code . ' (ficticio).',
            'nonewinputs' => 1,
            'nonewinputsjust' => 'Sin cambios disciplinares (ficticio).',
            'material' => 'Aula vigente (ficticia).',
        ], $this->version($id), $itemid);
        request_service::set_contexts($this->andres, $id, [$this->part[$code] => [
            'modalityid' => (int) $this->cat[catalog_service::TYPE_MODALITY]['presencial']->id,
            'justification' => '',
        ]], $this->version($id), $itemid);
    }

    /**
     * A grouped draft of 10401 and 10402 with the common fields filled.
     *
     * @return int Request.
     */
    private function grouped(): int {
        return request_service::create_grouped(
            $this->andres,
            [$this->subject('10401'), $this->subject('10402')],
            request_service::TYPE_TECHNICAL,
            [
                'description' => 'Ajuste técnico conjunto (ficticio).',
                'duration' => '16 semanas',
            ]
        );
    }

    /**
     * Two subjects grouped: a draft where each item keeps its identification, revision, code, contexts, scope, list
     * and history; the request has no single code.
     *
     * Criterios: CA-SOL-05.1, CA-SOL-05.6
     */
    public function test_grouped_draft_keeps_each_subject(): void {
        global $DB;
        $id = $this->grouped();
        $request = request_service::get($id);
        $this->assertSame(1, (int) $request->grouped);
        $this->assertSame(request_service::DRAFT, $request->status);
        $items = request_service::items($id);
        $this->assertCount(2, $items);
        $this->assertSame('10401A', $this->item($id, '10401')->code);
        $this->assertSame('10402A', $this->item($id, '10402')->code);
        $this->assertSame((int) $this->pilot['revisions']['10402']->id, (int) $this->item($id, '10402')->syllabusrevid);
        $this->assertFalse(property_exists($request, 'code'));

        $this->complete($id, '10401');
        $lists = checklist::evaluate_items($id);
        $this->assertSame([], checklist::unmet($lists[(int) $this->item($id, '10401')->id]));
        $this->assertNotEmpty(checklist::unmet($lists[(int) $this->item($id, '10402')->id]));
        $this->assertCount(1, request_service::contexts((int) $this->item($id, '10401')->id));
        $this->assertCount(0, request_service::contexts((int) $this->item($id, '10402')->id));
        $this->assertNull($this->item($id, '10402')->scope);
        $created = $DB->get_records('local_syllabus_history', ['entitytype' => 'request', 'entityid' => $id,
            'action' => 'request_create']);
        $this->assertCount(2, $created);
    }

    /**
     * A subject of another owner unit is refused, even when the user also leads that unit.
     *
     * Criterios: CA-SOL-05.2
     */
    public function test_subject_of_another_unit_is_refused(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_assignment(['userid' => $this->andres, 'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => (int) $this->pilot['units']['adm']->id, 'startdate' => '2026-01-01']);
        $before = $DB->count_records(request_service::TABLE);
        try {
            request_service::create_grouped(
                $this->andres,
                [$this->subject('10401'), $this->subject('10106')],
                request_service::TYPE_TECHNICAL
            );
            $this->fail('A subject of 101 entered a request of 104');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('10106', $e->errors['subjectids']);
        }
        $this->assertSame($before, $DB->count_records(request_service::TABLE));

        $id = $this->grouped();
        try {
            request_service::add_item($this->andres, $id, $this->subject('10106'), $this->version($id));
            $this->fail('A subject of 101 was added');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('subjectids', $e->errors);
        }
        $this->assertCount(2, request_service::items($id));
        // Only the lead of the owner unit prepares it: Laura is denied.
        $this->expectException(access_denied_exception::class);
        request_service::create_grouped(
            (int) $this->pilot['users']['laura']->id,
            [$this->subject('10401'), $this->subject('10402')],
            request_service::TYPE_TECHNICAL
        );
    }

    /**
     * The submission is refused while one item has a criterion not met, naming the subject and the criterion; no
     * exception is granted on a grouped request.
     *
     * Criterios: CA-SOL-05.3
     */
    public function test_submission_names_the_subject_and_criterion(): void {
        $id = $this->grouped();
        $this->complete($id, '10401');
        try {
            submission::send($this->andres, $id, $this->version($id), true);
            $this->fail('A grouped request with an incomplete item was sent');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('10402A', $e->errors['checklist']);
            $this->assertStringNotContainsString('10401A', $e->errors['checklist']);
        }
        $this->assertSame(request_service::DRAFT, request_service::get($id)->status);

        $admin = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/syllabus:grantexception', CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        assign_capability('local/syllabus:view', CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        $this->getDataGenerator()->role_assign($role, $admin->id);
        $criteria = checklist::evaluate($id, (int) $this->item($id, '10402')->id);
        try {
            submission::grant_exception(
                (int) $admin->id,
                $id,
                'Motivo ficticio',
                $this->version($id),
                checklist::fingerprint($criteria)
            );
            $this->fail('An exception was granted on a grouped request');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('reason', $e->errors);
        }
    }

    /**
     * Sent: one package per subject with its identifiers and the reference to the request; admitted: every item, one
     * event per item.
     *
     * Criterios: CA-SOL-05.4, CA-SOL-05.6
     */
    public function test_one_package_per_subject(): void {
        global $DB;
        $id = $this->grouped();
        $this->complete($id, '10401');
        $this->complete($id, '10402');
        $sink = $this->redirectEvents();
        submission::send($this->andres, $id, $this->version($id), true);

        foreach (['10401', '10402'] as $code) {
            $item = $this->item($id, $code);
            $versions = package_builder::versions((int) $item->id);
            $this->assertCount(1, $versions);
            $package = package_builder::read((int) reset($versions)->id)['package'];
            $this->assertSame($id, $package['traceability']['requestid']);
            $this->assertSame((int) $item->id, $package['traceability']['requestitemid']);
            $this->assertSame($code . 'A', $package['request']['code']);
        }
        $sent = array_filter($sink->get_events(), fn($e) => $e instanceof \local_syllabus\event\request_sent);
        $this->assertCount(2, $sent);
        $sink->clear();

        $crea = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/syllabus:receive', CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        $this->getDataGenerator()->role_assign($role, $crea->id);
        reception::admit((int) $crea->id, $id, $this->version($id), reception::CHECKS, true);
        $this->assertSame(request_service::ADMITTED, request_service::get($id)->status);
        $sequences = [];
        foreach (request_service::items($id) as $item) {
            $this->assertSame('admitted', $item->admissibility);
            $sequences[] = (int) $item->admissionseq;
        }
        // Each subject takes its own number of the admission cursor of Virtualización (D-091 b).
        $this->assertCount(2, array_unique($sequences));
        $admitted = array_filter($sink->get_events(), fn($e) => $e instanceof \local_syllabus\event\request_admitted);
        $this->assertCount(2, $admitted);
        $this->assertSame(1, $DB->count_records('local_syllabus_history', ['entitytype' => 'request', 'entityid' => $id,
            'action' => 'request_admit']));
    }

    /**
     * An individual request is admitted as a grouped one of one subject.
     *
     * Criterios: CA-SOL-05.5
     */
    public function test_individual_request_is_a_group_of_one(): void {
        $id = request_service::create($this->andres, $this->subject('10401'), request_service::TYPE_TECHNICAL, [
            'description' => 'Ajuste técnico (ficticio).',
            'duration' => '16 semanas',
        ]);
        $this->assertSame(0, (int) request_service::get($id)->grouped);
        $this->assertCount(1, request_service::items($id));
        try {
            request_service::add_item($this->andres, $id, $this->subject('10402'), $this->version($id));
            $this->fail('An individual request took a second subject');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('subjectid', $e->errors);
        }
        $this->complete($id, '10401');
        submission::send($this->andres, $id, $this->version($id), true);
        $this->assertSame(request_service::SENT, request_service::get($id)->status);
        $this->assertCount(1, request_service::items($id));
    }

    /**
     * A subject with an active request cannot enter a grouped one: the refusal names the existing request.
     *
     * Criterios: CA-SOL-05.7
     */
    public function test_subject_with_active_request_is_refused(): void {
        request_service::create($this->andres, $this->subject('10401'), request_service::TYPE_TECHNICAL);
        try {
            $this->grouped();
            $this->fail('A subject with an active request was grouped');
        } catch (validation_exception $e) {
            $this->assertStringContainsString('10401A', $e->errors['subjectid']);
        }
    }

    /**
     * Subjects are added and removed while the grouped request was never sent; never the last one, never after sending.
     *
     * Criterios: CA-SOL-05.1
     */
    public function test_add_and_remove_subjects(): void {
        $id = $this->grouped();
        $item = $this->item($id, '10402');
        request_service::remove_item($this->andres, $id, (int) $item->id, $this->version($id));
        $this->assertCount(1, request_service::items($id));
        try {
            request_service::remove_item($this->andres, $id, (int) $this->item($id, '10401')->id, $this->version($id));
            $this->fail('The last subject was removed');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('itemid', $e->errors);
        }
        request_service::add_item($this->andres, $id, $this->subject('10402'), $this->version($id));
        $this->assertCount(2, request_service::items($id));
        try {
            request_service::add_item($this->andres, $id, $this->subject('10402'), $this->version($id));
            $this->fail('The same subject entered twice');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('subjectid', $e->errors);
        }
        // An item that is not part of the request is refused as foreign.
        $this->expectException(access_denied_exception::class);
        request_service::remove_item($this->andres, $id, (int) $this->item($id, '10402')->id + 1000, $this->version($id));
    }

    /**
     * An item of another request of the same lead is foreign to this one: every operation by item refuses it.
     *
     * Criterios: CA-SOL-05.1
     */
    public function test_item_of_another_request_is_refused(): void {
        $id = $this->grouped();
        request_service::remove_item($this->andres, $id, (int) $this->item($id, '10402')->id, $this->version($id));
        $other = request_service::create($this->andres, $this->subject('10402'), request_service::TYPE_TECHNICAL);
        $foreign = (int) request_service::item($other)->id;
        $operations = [
            fn() => request_service::update($this->andres, $id, ['scope' => 'Ajeno (ficticio).'], $this->version($id), $foreign),
            fn() => request_service::set_contexts($this->andres, $id, [], $this->version($id), $foreign),
            fn() => request_service::set_revision($this->andres, $id, 0, '', $this->version($id), $foreign),
            fn() => request_service::item($id, $foreign),
        ];
        foreach ($operations as $operation) {
            try {
                $operation();
                $this->fail('An item of another request was reached');
            } catch (access_denied_exception $e) {
                $this->assertNull(request_service::item($other)->scope);
            }
        }
    }

    /**
     * Once sent, a grouped request keeps its subjects: returned by CREA, none is added nor removed (D-095 c).
     *
     * Criterios: CA-SOL-05.1, CA-SOL-05.3
     */
    public function test_subjects_fixed_after_submission(): void {
        $id = $this->grouped();
        $this->complete($id, '10401');
        $this->complete($id, '10402');
        submission::send($this->andres, $id, $this->version($id), true);
        $crea = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/syllabus:receive', CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        $this->getDataGenerator()->role_assign($role, $crea->id);
        reception::return((int) $crea->id, $id, $this->version($id), 'Falta material (ficticio).');
        $this->assertSame(request_service::RETURNED, request_service::get($id)->status);
        try {
            request_service::remove_item($this->andres, $id, (int) $this->item($id, '10402')->id, $this->version($id));
            $this->fail('A subject was removed after the submission');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('itemid', $e->errors);
        }
        $this->assertCount(2, request_service::items($id));
        // The subject removed earlier cannot come back: what CREA received is not widened.
        $this->expectException(validation_exception::class);
        request_service::add_item($this->andres, $id, $this->subject('10401'), $this->version($id));
    }

    /**
     * A subject archived while a grouped request is prepared leaves it read only, but does not trap the other subject:
     * its owner removes the archived item before the first sending, or cancels the request, and the other subject can
     * be requested again (Codex S16-S19, H4).
     *
     * Criterios: CA-SOL-05.3, CA-PRO-05.3
     */
    public function test_archived_subject_does_not_trap_the_group(): void {
        global $DB;
        $id = $this->grouped();
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->subject('10402')]);
        $this->assertSame(\local_syllabus\local\access\target::STATUS_ITEM_ARCHIVED, target::request($id)->status);
        $this->assertSame(\local_syllabus\local\access\action::REQUEST_CANCEL, request_service::removal_action($id));

        // Read only: nothing is edited, and the active subject cannot be taken out.
        try {
            $this->complete($id, '10401');
            $this->fail('A request with an archived subject was edited');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
        try {
            request_service::remove_item($this->andres, $id, (int) $this->item($id, '10401')->id, $this->version($id));
            $this->fail('The active subject was removed from a read only request');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('itemid', $e->errors);
        }
        // Only the owner leaves it: the supervisor may not.
        $marta = (int) $this->pilot['users']['marta']->id;
        try {
            request_service::remove_item($marta, $id, (int) $this->item($id, '10402')->id, $this->version($id));
            $this->fail('The supervisor removed an item');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
        // With the version seen.
        try {
            request_service::remove_item($this->andres, $id, (int) $this->item($id, '10402')->id, $this->version($id) - 1);
            $this->fail('A stale page removed an item');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('lockversion', $e->errors);
        }

        $archived = $this->item($id, '10402');
        request_service::remove_item($this->andres, $id, (int) $archived->id, $this->version($id));
        $this->assertSame([$this->subject('10401')], array_values(array_map(
            fn(\stdClass $item): int => (int) $item->subjectid,
            request_service::items($id)
        )));
        $this->assertSame(request_service::DRAFT, target::request($id)->status);
        $entries = array_filter(
            recorder::get_for_entity(request_service::ENTITY, $id),
            fn($entry): bool => $entry->action === 'request_removeitem'
        );
        $this->assertSame(1, (int) (reset($entries)->details['archivedsubject'] ?? 0));
        // The request goes on with the active subject.
        $this->complete($id, '10401');

        // Sent and returned, the archived subject cannot be removed; cancelling frees the other subject.
        $DB->set_field('local_syllabus_subject', 'status', 1, ['id' => $this->subject('10402')]);
        request_service::cancel($this->andres, $id, 'Rehacer en grupo (ficticio).', $this->version($id));
        $id = $this->grouped();
        $this->complete($id, '10401');
        $this->complete($id, '10402');
        submission::send($this->andres, $id, $this->version($id), true);
        $crea = $this->getDataGenerator()->create_user();
        $role = $this->getDataGenerator()->create_role();
        assign_capability('local/syllabus:receive', CAP_ALLOW, $role, \core\context\system::instance()->id, true);
        $this->getDataGenerator()->role_assign($role, $crea->id);
        reception::return((int) $crea->id, $id, $this->version($id), 'Falta material (ficticio).');
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->subject('10402')]);
        try {
            request_service::remove_item($this->andres, $id, (int) $this->item($id, '10402')->id, $this->version($id));
            $this->fail('A subject was removed after the submission');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('itemid', $e->errors);
        }
        $revid = (int) $this->item($id, '10401')->syllabusrevid;
        $letter = (string) $DB->get_field(syllabus_service::REVISIONS, 'letter', ['id' => $revid]);
        $this->assertNotNull(request_service::active_for($this->subject('10401'), $letter));
        request_service::cancel($this->andres, $id, 'Asignatura archivada (ficticio).', $this->version($id));
        $this->assertSame(request_service::CANCELLED, request_service::get($id)->status);
        $this->assertNull(request_service::active_for($this->subject('10401'), $letter));
        $this->assertCount(2, request_service::items($id));
    }
}
