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
     */
    public function test_get_metadata(): void {
        $collection = provider::get_metadata(new collection('local_syllabus'));
        $items = $collection->get_collection();

        $this->assertCount(count(provider::USER_FIELDS) + 1, $items);
        foreach ($items as $item) {
            $this->assertTrue(get_string_manager()->string_exists($item->get_summary(), 'local_syllabus'));
            foreach ($item->get_privacy_fields() as $string) {
                $this->assertTrue(get_string_manager()->string_exists($string, 'local_syllabus'), $string);
            }
        }
    }

    /**
     * The declared user fields are exactly the foreign keys to the user table in db/install.xml.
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
}
