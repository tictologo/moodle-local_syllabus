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

namespace local_syllabus\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(provider::class)]
/**
 * Tests of the privacy provider (D-038, ADR-010).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\privacy\provider
 */
final class provider_test extends \core_privacy\tests\provider_testcase {
    /**
     * Stores evidence and non-evidence data of a user.
     *
     * @param int $userid User.
     */
    private function create_data(int $userid): void {
        global $DB;

        $now = time();
        $DB->insert_record('local_syllabus_history', (object) [
            'entitytype' => 'syllabusrev', 'entityid' => 1, 'unitid' => 0, 'action' => 'submit',
            'actorid' => $userid, 'timecreated' => $now,
        ]);
        $DB->insert_record('local_syllabus_reminder', (object) [
            'kind' => 'assignmentend', 'itemid' => 1, 'userid' => $userid, 'offsetdays' => 7, 'timesent' => $now,
        ]);
        $DB->insert_record('local_syllabus_comment', (object) [
            'targettype' => 'delivery', 'targetid' => 1, 'userid' => $userid, 'content' => 'Shared (fictitious)',
            'private' => 0, 'timecreated' => $now,
        ]);
        $DB->insert_record('local_syllabus_comment', (object) [
            'targettype' => 'delivery', 'targetid' => 1, 'userid' => $userid, 'content' => 'Private (fictitious)',
            'private' => 1, 'timecreated' => $now,
        ]);
    }

    /**
     * Asserts that evidence is kept and non-evidence is deleted for the user.
     *
     * @param int $userid User.
     */
    private function assert_only_evidence_left(int $userid): void {
        global $DB;

        $this->assertEquals(1, $DB->count_records('local_syllabus_history', ['actorid' => $userid]));
        $this->assertEquals(1, $DB->count_records('local_syllabus_comment', ['userid' => $userid, 'private' => 0]));
        $this->assertEquals(0, $DB->count_records('local_syllabus_comment', ['userid' => $userid, 'private' => 1]));
        $this->assertEquals(0, $DB->count_records('local_syllabus_reminder', ['userid' => $userid]));
    }

    /**
     * Metadata declares every table that references a user, with existing strings.
     *
     * Criterios: CA-GEN-05.4
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('local_syllabus'));
        $items = $collection->get_collection();

        // Every table with a user plus the links to the files and to the messaging subsystems.
        $this->assertCount(count(provider::USER_FIELDS) + 2, $items);
        $names = array_map(fn($item) => $item->get_name(), $items);
        $this->assertContains('core_files', $names);
        $this->assertContains('core_message', $names);
        foreach ($items as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'local_syllabus'));
            foreach ($item->get_privacy_fields() as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'local_syllabus'), $string);
            }
        }
    }

    /**
     * The declared user fields are exactly the foreign keys to the user table in db/install.xml.
     *
     * Criterios: CA-GEN-05.4
     */
    public function test_user_fields_match_schema(): void {
        $file = new \xmldb_file(\core_component::get_component_directory('local_syllabus') . '/db/install.xml');
        $this->assertTrue($file->loadXMLStructure());

        $fromschema = [];
        foreach ($file->getStructure()->getTables() as $table) {
            foreach ($table->getKeys() as $key) {
                if ($key->getRefTable() === 'user') {
                    $fromschema[substr($table->getName(), strlen('local_syllabus_'))][] = $key->getFields()[0];
                }
            }
        }
        ksort($fromschema);
        $declared = provider::USER_FIELDS;
        ksort($declared);
        $this->assertEquals($fromschema, $declared);
    }

    /**
     * The system context is returned only for users with data.
     */
    public function test_get_contexts_for_userid(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->create_data($user->id);

        $this->assertEquals([\context_system::instance()->id], provider::get_contexts_for_userid($user->id)->get_contextids());
        $this->assertEmpty(provider::get_contexts_for_userid($other->id)->get_contextids());
    }

    /**
     * Every record that references the user is exported.
     */
    public function test_export_user_data(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $this->create_data($user->id);
        $context = \context_system::instance();

        $this->export_context_data_for_user($user->id, $context, 'local_syllabus');

        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $pluginname = get_string('pluginname', 'local_syllabus');
        $this->assertCount(1, $writer->get_data([$pluginname, 'history'])->records);
        $this->assertCount(2, $writer->get_data([$pluginname, 'comment'])->records);
        $this->assertCount(1, $writer->get_data([$pluginname, 'reminder'])->records);
    }

    /**
     * The decider gets the complete ratings of the rubrics he or she wrote, notes included; the ratings of another
     * decider are not exported to him or her (D-089, Codex S9-S10 H7; third parties wait for legal counsel, A10).
     *
     * Criterios: CA-GEN-05.1
     */
    public function test_export_of_rubric_ratings_to_their_author(): void {
        global $DB;
        $this->resetAfterTest();
        $decider = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        foreach ([[$decider, 'Falta un ejemplo (ficticio).'], [$other, 'Nota ajena (ficticia).']] as [$user, $notes]) {
            $decisionid = $DB->insert_record('local_syllabus_decision', (object) [
                'targettype' => 'delivery', 'targetid' => 1, 'unitid' => 1, 'action' => 'approve',
                'actorid' => $user->id, 'capacity' => 'principal', 'selfapproval' => 0, 'timecreated' => time(),
            ]);
            $DB->insert_record('local_syllabus_rubric_rating', (object) [
                'decisionid' => $decisionid, 'criterion' => 'coverage', 'rating' => 1, 'topics' => null, 'notes' => $notes,
            ]);
        }
        $context = \context_system::instance();
        $this->export_context_data_for_user($decider->id, $context, 'local_syllabus');
        $records = writer::with_context($context)->get_data([get_string('pluginname', 'local_syllabus'), 'rubric_rating'])
            ->records;
        $this->assertCount(1, $records);
        $this->assertSame('Falta un ejemplo (ficticio).', $records[0]->notes);
        $this->assertSame('coverage', $records[0]->criterion);
    }

    /**
     * The export of a denied attempt holds only the actor's own attempt; the history keeps the evidence (D-038).
     *
     * Regression of the security review of S1 (Codex, 29 nov 2026): the export must not reveal ids,
     * unit, state or internal reason of a record the actor could not see.
     */
    public function test_export_of_denied_attempts_reveals_nothing_of_the_record(): void {
        global $DB;
        $this->resetAfterTest();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $pilot = $generator->create_pilot();
        $revisionid = (int) $pilot['revisions']['10401']->id;
        $user = $this->getDataGenerator()->create_user();
        try {
            \local_syllabus\local\access\permission_service::require_access_by_id(
                (int) $user->id,
                \local_syllabus\local\access\action::SYLLABUS_EDIT,
                \local_syllabus\local\access\target::SYLLABUS_REVISION,
                $revisionid
            );
            $this->fail('The attempt must be denied');
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $context = \context_system::instance();

        $this->export_context_data_for_user($user->id, $context, 'local_syllabus');

        $records = writer::with_context($context)->get_data([get_string('pluginname', 'local_syllabus'), 'history'])->records;
        $this->assertCount(1, $records);
        $exported = (array) $records[0];
        $this->assertEqualsCanonicalizing(['action', 'entitytype', 'attempted', 'actorid', 'timecreated'], array_keys($exported));
        $this->assertSame('access_denied', $exported['action']);
        $this->assertSame('syllabus_edit', $exported['attempted']);

        $stored = $DB->get_record('local_syllabus_history', ['actorid' => $user->id], '*', MUST_EXIST);
        $this->assertEquals($revisionid, $stored->entityid);
        $this->assertEquals($pilot['units']['cba']->id, $stored->unitid);
        $this->assertStringContainsString('"status":"draft"', $stored->details);
    }

    /**
     * Deleting a user's data keeps the evidence and deletes reminders and private comments.
     */
    public function test_delete_data_for_user(): void {
        global $DB;

        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->create_data($user->id);
        $this->create_data($other->id);

        $contextlist = new approved_contextlist($user, 'local_syllabus', [\context_system::instance()->id]);
        provider::delete_data_for_user($contextlist);

        $this->assert_only_evidence_left($user->id);
        $this->assertEquals(1, $DB->count_records('local_syllabus_reminder', ['userid' => $other->id]));
    }

    /**
     * Users in the context are found and their non-evidence data is deleted.
     */
    public function test_users_in_context(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->create_data($user->id);
        $context = \context_system::instance();

        $userlist = new userlist($context, 'local_syllabus');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$user->id], $userlist->get_userids());

        provider::delete_data_for_users(new approved_userlist($context, 'local_syllabus', [$user->id, $other->id]));
        $this->assert_only_evidence_left($user->id);
    }

    /**
     * Deleting for all users keeps the evidence of everyone.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $this->create_data($user->id);
        $this->create_data($other->id);

        provider::delete_data_for_all_users_in_context(\context_system::instance());

        $this->assert_only_evidence_left($user->id);
        $this->assert_only_evidence_left($other->id);
    }

    /**
     * Pilot with the revision 10401 current and a delivery of Julián approved by Andrés with the rubric; Andrés comments
     * on it. The clock stays on 1 March 2027, inside the assignment of Julián.
     *
     * @return array{0: array, 1: int} Pilot and the delivery.
     */
    private function approved_delivery(): array {
        global $DB;
        $this->mock_clock_with_frozen(
            (new \DateTimeImmutable('2027-03-01 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp()
        );
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_pilot_catalogs();
        $pilot = $generator->create_pilot();
        $andres = (int) $pilot['users']['andres']->id;
        $julian = (int) $pilot['users']['julian']->id;
        $subjectid = (int) $pilot['subjects']['10401']->id;
        $DB->delete_records('local_syllabus_delivery', ['id' => $pilot['deliveries']['10401']->id]);

        $items = \local_syllabus\local\syllabus\item_service::class;
        $syllabus = \local_syllabus\local\syllabus\syllabus_service::class;
        $revid = (int) $pilot['revisions']['10401']->id;
        $syllabus::save_section($andres, $revid, 2, ['justification' => 'Justificación ficticia.']);
        $syllabus::save_section($andres, $revid, 7, ['methodology' => 'Proyectos (ficticio).', 'nospecialcond' => 1]);
        $syllabus::save_section($andres, $revid, 8, ['evalhorizon' => 'Evaluación formativa (ficticia).']);
        $objective = $items::add($andres, $revid, $items::OBJECTIVE, [
            'title' => 'Calcular límites (ficticio)', 'objectivetype' => $items::ESSENTIAL, 'cognitivelevel' => 'apply',
        ]);
        $topic = $items::add($andres, $revid, $items::TOPIC, ['title' => 'Límites (ficticio)', 'parentid' => 0]);
        $items::set_links($andres, $topic, $items::LINK_OBJECTIVES, [$objective]);
        $source = $items::add($andres, $revid, $items::SOURCE, [
            'description' => 'Autor ficticio (2019). Cálculo. Editorial ficticia.', 'classification' => $items::BASIC,
        ]);
        $items::link_source($andres, $source, $topic, ['chapters' => '1']);
        $strategy = $items::add($andres, $revid, $items::STRATEGY, [
            'catalogitemid' => (int) $DB->get_field('local_syllabus_catalog_item', 'id', ['code' => 'est-01'], MUST_EXIST),
        ]);
        $items::set_links($andres, $strategy, $items::LINK_OBJECTIVES, [$objective]);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'current', ['id' => $revid]);
        $DB->set_field('local_syllabus_syllabus', 'currentrevid', $revid, ['subjectid' => $subjectid]);

        $service = \local_syllabus\local\delivery\delivery_service::class;
        $deliveryid = $service::start($andres, $subjectid, $revid, $service::FULL);
        foreach ($DB->get_fieldset_select($service::TOPICS, 'id', 'deliveryid = ?', [$deliveryid]) as $dtid) {
            $version = (int) $DB->get_field($service::TOPICS, 'lockversion', ['id' => $dtid]);
            $service::save_topic($julian, (int) $dtid, [
                'guidingquestion' => '<p>¿Qué es un límite? (ficticia)</p>',
                'development' => '<p>Desarrollo disciplinar ficticio.</p>',
                'example' => '<p>Ejemplo ficticio.</p>',
            ], $version);
            $service::mark_developed($julian, (int) $dtid);
        }
        $decision = \local_syllabus\local\workflow\decision_service::class;
        $type = \local_syllabus\local\workflow\delivery_target::TYPE;
        $decision::submit($julian, $type, $deliveryid);
        \local_syllabus\local\delivery\comment_service::add($andres, $deliveryid, 0, 'Comentario ficticio del responsable.');
        $record = $DB->get_record($service::TABLE, ['id' => $deliveryid], 'contenthash, lockversion', MUST_EXIST);
        $rubric = [];
        foreach (\local_syllabus\local\delivery\rubric::CRITERIA as $criterion) {
            $rubric[$criterion] = ['rating' => \local_syllabus\local\delivery\rubric::SUFFICIENT, 'notes' => '', 'topics' => []];
        }
        $decision::approve($andres, $type, $deliveryid, [
            'contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion,
        ], ['rubric' => $rubric, 'acknowledged' => []]);
        $this->assertSame('approved', $DB->get_field($service::TABLE, 'status', ['id' => $deliveryid]));
        return [$pilot, $deliveryid];
    }

    /**
     * The inputs collaborator gets his topic developments, his submission and his history, each with its date; the
     * academic lead gets the comment he wrote on the same delivery.
     *
     * Interpretation: in the MVP the inputs collaborator does not write comments on deliveries (only the academic lead
     * and the disciplinary reviewer do), so the comment of CA-GEN-05.1 is checked on its author. The comments of third
     * parties about the collaborator are not exported to him until legal counsel defines it (A10).
     *
     * Criterios: CA-GEN-05.1
     */
    public function test_export_of_an_approved_delivery(): void {
        $this->resetAfterTest();
        [$pilot, $deliveryid] = $this->approved_delivery();
        $julian = (int) $pilot['users']['julian']->id;
        $andres = (int) $pilot['users']['andres']->id;
        $context = \context_system::instance();
        $pluginname = get_string('pluginname', 'local_syllabus');

        $this->export_context_data_for_user($julian, $context, 'local_syllabus');
        $writer = writer::with_context($context);
        $topics = $writer->get_data([$pluginname, 'delivery_topic'])->records;
        $this->assertNotEmpty($topics);
        $this->assertEquals($deliveryid, $topics[0]->deliveryid);
        $this->assertIsString($topics[0]->timemodified);
        $decisions = $writer->get_data([$pluginname, 'decision'])->records;
        $this->assertCount(1, $decisions);
        $this->assertSame('submit', $decisions[0]->action);
        $this->assertEquals($deliveryid, $decisions[0]->targetid);
        $this->assertIsString($decisions[0]->timecreated);
        $history = $writer->get_data([$pluginname, 'history'])->records;
        $this->assertNotEmpty($history);
        foreach ($history as $entry) {
            $this->assertEquals($julian, $entry->actorid);
            $this->assertIsString($entry->timecreated);
        }
        $this->assertEmpty($writer->get_data([$pluginname, 'comment']));
        $assignments = $writer->get_data([$pluginname, 'assignment'])->records;
        $this->assertNotEmpty($assignments);
        foreach ($assignments as $assignment) {
            $this->assertEquals($julian, $assignment->userid);
        }
        // Delivery data reaches the export through his topic developments, each tied to the delivery.
        foreach ($topics as $topic) {
            $this->assertEquals($deliveryid, $topic->deliveryid);
        }

        writer::reset();
        $this->export_context_data_for_user($andres, $context, 'local_syllabus');
        $comments = writer::with_context($context)->get_data([$pluginname, 'comment'])->records;
        $this->assertCount(1, $comments);
        $this->assertSame('Comentario ficticio del responsable.', $comments[0]->content);
        $this->assertIsString($comments[0]->timecreated);
    }

    /**
     * The files that the user uploaded (resources and topic images) are exported to him; the files that other users
     * uploaded to the same item and the acts are not.
     *
     * Criterios: CA-GEN-05.1
     */
    public function test_export_of_uploaded_files_only_of_their_author(): void {
        $this->resetAfterTest();
        [$pilot, $deliveryid] = $this->approved_delivery();
        $julian = (int) $pilot['users']['julian']->id;
        $andres = (int) $pilot['users']['andres']->id;
        $context = \context_system::instance();
        $pluginname = get_string('pluginname', 'local_syllabus');
        $fs = get_file_storage();
        $base = ['contextid' => $context->id, 'component' => 'local_syllabus', 'itemid' => 7, 'filepath' => '/'];
        $fs->create_file_from_string($base + ['filearea' => 'resource', 'filename' => 'mine.txt', 'userid' => $julian], 'a');
        $fs->create_file_from_string($base + ['filearea' => 'topicdev', 'filename' => 'img.png', 'userid' => $julian], 'b');
        $fs->create_file_from_string($base + ['filearea' => 'resource', 'filename' => 'other.txt', 'userid' => $andres], 'c');
        $fs->create_file_from_string($base + ['filearea' => 'act', 'filename' => 'acta.pdf', 'userid' => $julian], 'd');

        $this->export_context_data_for_user($julian, $context, 'local_syllabus');
        $writer = writer::with_context($context);
        $this->assertTrue($writer->has_any_data());
        $resource = $writer->get_files([$pluginname, 'files', 'resource', '7']);
        $this->assertSame(['mine.txt'], array_keys($resource));
        $images = $writer->get_files([$pluginname, 'files', 'topicdev', '7']);
        $this->assertSame(['img.png'], array_keys($images));
        $this->assertSame([], $writer->get_files([$pluginname, 'files', 'act', '7']));
    }

    /**
     * A deletion keeps the approved delivery, its authorship, the decisions and the history untouched (D-038), and
     * removes the reminders, the private comments never shared and the notifications of Syllabus. The plugin keeps no
     * user preferences; the notifications are deleted by the messaging subsystem, linked in the metadata.
     *
     * Criterios: CA-GEN-05.2, CA-GEN-05.3
     */
    public function test_delete_keeps_evidence_and_removes_the_rest(): void {
        global $DB;
        $this->resetAfterTest();
        [$pilot, $deliveryid] = $this->approved_delivery();
        $julian = $pilot['users']['julian'];
        $delivery = $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid], '*', MUST_EXIST);
        $topics = $DB->get_records('local_syllabus_delivery_topic', ['deliveryid' => $deliveryid]);
        $decisions = $DB->get_records('local_syllabus_decision', ['actorid' => $julian->id]);
        $history = $DB->get_records('local_syllabus_history', ['actorid' => $julian->id]);
        $this->assertNotEmpty($decisions);
        $this->assertNotEmpty($history);
        $this->create_data((int) $julian->id);
        $message = new \core\message\message();
        $message->component = 'local_syllabus';
        $message->name = 'returned';
        $message->userfrom = \core_user::get_noreply_user();
        $message->userto = $julian;
        $message->subject = 'Aviso ficticio';
        $message->fullmessage = 'Aviso ficticio';
        $message->fullmessageformat = FORMAT_PLAIN;
        $message->fullmessagehtml = '';
        $message->smallmessage = 'Aviso ficticio';
        $message->notification = 1;
        $this->assertNotEmpty(message_send($message));
        $notifications = ['useridto' => $julian->id, 'component' => 'local_syllabus'];
        // The result of the decision already notified him; the fictitious one is added to it.
        $this->assertGreaterThanOrEqual(2, $DB->count_records('notifications', $notifications));
        $this->assertEmpty($DB->get_records_select(
            'user_preferences',
            "userid = ? AND name LIKE 'local_syllabus%'",
            [$julian->id]
        ));

        provider::delete_data_for_user(new approved_contextlist($julian, 'local_syllabus', [\context_system::instance()->id]));
        // The messaging subsystem deletes the notifications in the user context, as the privacy request does.
        \core_message\privacy\provider::delete_data_for_user(
            new approved_contextlist($julian, 'core_message', [\context_user::instance($julian->id)->id])
        );

        $this->assertEquals($delivery, $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid]));
        $this->assertEquals($topics, $DB->get_records('local_syllabus_delivery_topic', ['deliveryid' => $deliveryid]));
        $this->assertEquals($decisions, $DB->get_records('local_syllabus_decision', ['actorid' => $julian->id]));
        $this->assertEquals(
            count($history) + 1,
            $DB->count_records('local_syllabus_history', ['actorid' => $julian->id])
        );
        $this->assertSame('Julián Mora', fullname($DB->get_record('user', ['id' => $julian->id])));
        $this->assertEquals(0, $DB->count_records('local_syllabus_comment', ['userid' => $julian->id, 'private' => 1]));
        $this->assertEquals(0, $DB->count_records('local_syllabus_reminder', ['userid' => $julian->id]));
        $this->assertEquals(0, $DB->count_records('notifications', $notifications));
    }

    /**
     * Authority in Syllabus does not open the privacy requests of other users: only the capabilities of the data
     * privacy tool of the site do, and no capability of Syllabus touches them.
     *
     * Criterios: CA-GEN-05.5
     */
    public function test_privacy_requests_need_the_site_capability(): void {
        $this->resetAfterTest();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $pilot = $generator->create_pilot();
        $andres = (int) $pilot['users']['andres']->id;
        $julian = (int) $pilot['users']['julian']->id;

        $this->assertFalse(\tool_dataprivacy\api::can_manage_data_requests($andres));
        $this->assertFalse(\tool_dataprivacy\api::can_create_data_request_for_user($julian, $andres));
        $this->setUser($andres);
        try {
            \tool_dataprivacy\api::require_can_create_data_request_for_user($julian, $andres);
            $this->fail('The academic lead must not request the data of another user');
        } catch (\required_capability_exception $e) {
            $this->assertNotEmpty($e->getMessage());
        }
        $capabilities = load_capability_def('local_syllabus');
        $this->assertNotEmpty($capabilities);
        foreach ($capabilities as $name => $definition) {
            $this->assertStringStartsWith('local/syllabus:', $name);
            $this->assertArrayNotHasKey('clonepermissionsfrom', $definition, $name);
        }
    }
}
