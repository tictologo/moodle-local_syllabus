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

use core\context;
use core\context\system as context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy provider of local_syllabus, according to D-038 and ADR-010.
 *
 * Syllabus stores everything in the system context. Authorship, decisions, revisions, deliveries,
 * assignments and history are evidence produced under the employment contract: they are exported
 * but never deleted nor pseudonymised (D-038; Ley 1581 de 2012 and Decreto 1377 de 2013, compiled
 * in Decreto 1074 de 2015). Data that is not evidence is deleted: reminders already sent and
 * private comments that were never shared (Q-53). Syllabus stores no user preferences; its
 * notifications belong to the messaging subsystem, which exports and deletes them (core_message).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Fields that reference a user, per table without the local_syllabus_ prefix.
     *
     * Must match the foreign keys to the user table in db/install.xml (checked by provider_test).
     */
    public const USER_FIELDS = [
        'catalog_item' => ['verifiedby', 'usermodified'],
        'outcome_rev' => ['verifiedby', 'usermodified'],
        'outcome_link' => ['usermodified'],
        'referent_rev' => ['usermodified'],
        'unit' => ['usermodified'],
        'registration' => ['usermodified'],
        'unit_category' => ['usermodified'],
        'subject' => ['usermodified'],
        'subject_request' => ['usermodified'],
        'plan' => ['usermodified'],
        'plan_rev' => ['usermodified'],
        'participation' => ['adoptedby'],
        'contribution' => ['confirmedby'],
        'syllabus_rev' => ['usermodified'],
        'update_alert' => ['userid'],
        'delivery' => ['usermodified'],
        'delivery_topic' => ['usermodified'],
        'resource' => ['usermodified'],
        'comment' => ['userid'],
        'assignment' => ['userid', 'revokedby', 'createdby', 'usermodified'],
        'decision' => ['actorid'],
        'batch' => ['actorid'],
        'request' => ['exceptionby', 'usermodified'],
        'request_item' => ['usermodified'],
        'package' => ['createdby'],
        'observation' => ['userid', 'responderid'],
        'sim_state' => ['usermodified'],
        'history' => ['actorid'],
        'reminder' => ['userid'],
    ];

    /**
     * Describes the personal data stored by the plugin.
     *
     * @param collection $collection The collection to add metadata to.
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (self::USER_FIELDS as $table => $fields) {
            $fieldstrings = [];
            foreach ($fields as $field) {
                $fieldstrings[$field] = 'privacy:metadata:field:' . $field;
            }
            $collection->add_database_table('local_syllabus_' . $table, $fieldstrings, 'privacy:metadata:' . $table);
        }
        $collection->add_subsystem_link('core_files', [], 'privacy:metadata:core_files');
        // Notifications N1 to N10 are stored and deleted by the messaging subsystem of Moodle (HU-GEN-05, HU-GEN-06).
        $collection->add_subsystem_link('core_message', [], 'privacy:metadata:core_message');
        return $collection;
    }

    /**
     * Contexts with data of the user: the system context when any table references the user.
     *
     * One query with an EXISTS per field, so the cost does not grow with the number of tables.
     *
     * @param int $userid The user.
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        [$conditions, $params] = self::exists_conditions($userid);
        $sql = "SELECT ctx.id
                  FROM {context} ctx
                 WHERE ctx.contextlevel = :contextlevel
                   AND (" . implode(' OR ', $conditions) . ")";
        $params['contextlevel'] = CONTEXT_SYSTEM;

        $contextlist = new contextlist();
        $contextlist->add_from_sql($sql, $params);
        return $contextlist;
    }

    /**
     * Users with data in the given context.
     *
     * @param userlist $userlist The list to fill.
     */
    public static function get_users_in_context(userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        foreach (self::USER_FIELDS as $table => $fields) {
            foreach ($fields as $field) {
                $sql = "SELECT {$field} AS userid FROM {local_syllabus_{$table}} WHERE {$field} > 0";
                $userlist->add_from_sql('userid', $sql, []);
            }
        }
    }

    /**
     * Exports every record that references the user, one subcontext per table.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;

        if (!self::has_system_context($contextlist->get_contexts())) {
            return;
        }
        $userid = (int) $contextlist->get_user()->id;
        $context = context_system::instance();
        $pluginname = get_string('pluginname', 'local_syllabus');

        foreach (self::USER_FIELDS as $table => $fields) {
            [$select, $params] = self::user_select($fields, $userid);
            $records = [];
            $rs = $DB->get_recordset_select('local_syllabus_' . $table, $select, $params, 'id');
            foreach ($rs as $record) {
                if ($table === 'history') {
                    $record = self::history_for_export($record);
                }
                $records[] = self::transform_record($record);
            }
            $rs->close();
            if ($records) {
                writer::with_context($context)->export_data([$pluginname, $table], (object) ['records' => $records]);
            }
        }
        self::export_rubric_ratings($userid, $context, $pluginname);
        self::export_uploaded_files($userid, $context, $pluginname);
    }

    /**
     * Exports the files of the user's own authorship in the file areas of the plugin: resources and topic images.
     * Only the files whose author is the user are exported, one by one, because exporting a whole area would also
     * export what other users uploaded to the same item. The acts are generated by the system and are not included.
     *
     * @param int $userid The user.
     * @param context $context System context.
     * @param string $pluginname Name of the plugin, first level of the export.
     */
    private static function export_uploaded_files(int $userid, context $context, string $pluginname): void {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal(
            [\local_syllabus\local\delivery\resource_service::FILEAREA, \local_syllabus\local\delivery\delivery_service::DEVAREA],
            SQL_PARAMS_NAMED
        );
        $params += ['contextid' => $context->id, 'component' => 'local_syllabus', 'userid' => $userid];
        $ids = $DB->get_fieldset_select(
            'files',
            'id',
            "contextid = :contextid AND component = :component AND userid = :userid AND filename <> '.' AND filearea {$insql}",
            $params
        );
        $fs = get_file_storage();
        foreach ($ids as $id) {
            $file = $fs->get_file_by_id((int) $id);
            if ($file) {
                writer::with_context($context)->export_file(
                    [$pluginname, 'files', $file->get_filearea(), (string) $file->get_itemid()],
                    $file
                );
            }
        }
    }

    /**
     * Exports the complete ratings of the rubrics that the user wrote as decider, notes included (D-089, Codex S9-S10
     * H7). The ratings have no user field: they hang on the decision. Those of third parties are not exported until
     * legal counsel defines their scope (A10).
     *
     * @param int $userid The user.
     * @param context $context System context.
     * @param string $pluginname Name of the plugin, first level of the export.
     */
    private static function export_rubric_ratings(int $userid, context $context, string $pluginname): void {
        global $DB;
        $sql = "SELECT r.id, r.decisionid, r.criterion, r.rating, r.topics, r.notes, d.targettype, d.targetid, d.timecreated
                  FROM {local_syllabus_rubric_rating} r
                  JOIN {local_syllabus_decision} d ON d.id = r.decisionid
                 WHERE d.actorid = :userid
              ORDER BY r.decisionid, r.id";
        $records = [];
        $rs = $DB->get_recordset_sql($sql, ['userid' => $userid]);
        foreach ($rs as $record) {
            $records[] = self::transform_record($record);
        }
        $rs->close();
        if ($records) {
            writer::with_context($context)->export_data([$pluginname, 'rubric_rating'], (object) ['records' => $records]);
        }
    }

    /**
     * Deletes the data that is not evidence for every user in the context.
     *
     * @param context $context The context.
     */
    public static function delete_data_for_all_users_in_context(context $context): void {
        global $DB;

        if (!$context instanceof context_system) {
            return;
        }
        $DB->delete_records('local_syllabus_reminder');
        $DB->delete_records('local_syllabus_comment', ['private' => 1]);
    }

    /**
     * Deletes the data that is not evidence for one user.
     *
     * @param approved_contextlist $contextlist The approved contexts.
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        if (!self::has_system_context($contextlist->get_contexts())) {
            return;
        }
        self::delete_non_evidence([(int) $contextlist->get_user()->id]);
    }

    /**
     * Deletes the data that is not evidence for several users.
     *
     * @param approved_userlist $userlist The approved users.
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        $userids = array_map('intval', $userlist->get_userids());
        if ($userids) {
            self::delete_non_evidence($userids);
        }
    }

    /**
     * Deletes reminders and never shared private comments of the given users (D-038).
     *
     * @param int[] $userids Users.
     */
    private static function delete_non_evidence(array $userids): void {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_syllabus_reminder', "userid {$insql}", $params);
        $DB->delete_records_select('local_syllabus_comment', "private = 1 AND userid {$insql}", $params);
    }

    /**
     * EXISTS conditions that find the user in any table, with unique parameter names.
     *
     * @param int $userid The user.
     * @return array [string[] $conditions, array $params]
     */
    private static function exists_conditions(int $userid): array {
        $conditions = [];
        $params = [];
        $i = 0;
        foreach (self::USER_FIELDS as $table => $fields) {
            foreach ($fields as $field) {
                $name = 'user' . $i++;
                $conditions[] = "EXISTS (SELECT 1 FROM {local_syllabus_{$table}} WHERE {$field} = :{$name})";
                $params[$name] = $userid;
            }
        }
        return [$conditions, $params];
    }

    /**
     * Select clause that matches the user in any of the given fields.
     *
     * @param string[] $fields Fields of one table.
     * @param int $userid The user.
     * @return array [string $select, array $params]
     */
    private static function user_select(array $fields, int $userid): array {
        $conditions = [];
        $params = [];
        foreach ($fields as $i => $field) {
            $conditions[] = "{$field} = :user{$i}";
            $params['user' . $i] = $userid;
        }
        return [implode(' OR ', $conditions), $params];
    }

    /**
     * Entry of the history as the actor receives it in the export.
     *
     * The history keeps the whole evidence (D-038). A denied attempt, however, may point to a record
     * the actor could not see: the export keeps only the actor's own attempt (what was attempted, on
     * which type of record and when) and leaves out ids, unit, state, hashes and internal reason.
     *
     * @param \stdClass $record Row of local_syllabus_history.
     * @return \stdClass
     */
    private static function history_for_export(\stdClass $record): \stdClass {
        if ($record->action !== \local_syllabus\local\access\permission_service::HISTORY_DENIED) {
            return $record;
        }
        $details = json_decode((string) $record->details, true);
        return (object) [
            'action' => $record->action,
            'entitytype' => $record->entitytype,
            'attempted' => is_array($details) ? ($details['attempted'] ?? null) : null,
            'actorid' => $record->actorid,
            'timecreated' => $record->timecreated,
        ];
    }

    /**
     * Whether the list contains the system context.
     *
     * @param context[] $contexts Contexts.
     * @return bool
     */
    private static function has_system_context(array $contexts): bool {
        foreach ($contexts as $context) {
            if ($context instanceof context_system) {
                return true;
            }
        }
        return false;
    }

    /**
     * Makes dates readable in the export.
     *
     * @param \stdClass $record Database record.
     * @return \stdClass
     */
    private static function transform_record(\stdClass $record): \stdClass {
        foreach ($record as $field => $value) {
            if (str_starts_with($field, 'time') && is_numeric($value) && (int) $value > 0) {
                $record->$field = transform::datetime((int) $value);
            }
        }
        return $record;
    }
}
