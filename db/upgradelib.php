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

/**
 * Helpers of the upgrade steps of local_syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Removes the grant of local/syllabus:managecatalogs that the manager archetype received at installation (D-070).
 *
 * Only roles of the manager archetype, in the system context, are touched, and only when the grant
 * was written while the plugin was being installed (according to the upgrade log): that is the
 * inherited grant. A grant written later was given on purpose (a copy of the manager role, an edit
 * in Define roles) and is kept, so are the grants of every other role and every override in other
 * contexts. Site administrators keep the capability without a role (policy::SITEADMIN_CAPABILITIES).
 *
 * @return array{removed: string[], kept: string[]} Short names of the roles whose grant was removed or kept.
 */
function local_syllabus_remove_inherited_managecatalogs(): array {
    global $DB;

    $capability = 'local/syllabus:managecatalogs';
    $context = \context_system::instance();
    $window = local_syllabus_installation_window();
    $result = ['removed' => [], 'kept' => []];

    foreach (get_archetype_roles('manager') as $role) {
        $grant = $DB->get_record('role_capabilities', [
            'roleid' => $role->id,
            'contextid' => $context->id,
            'capability' => $capability,
        ]);
        if (!$grant || (int) $grant->permission !== CAP_ALLOW) {
            continue;
        }
        $inherited = $window && (int) $grant->timemodified >= $window[0] && (int) $grant->timemodified <= $window[1];
        if ($inherited) {
            unassign_capability($capability, $role->id, $context->id);
            $result['removed'][] = $role->shortname;
        } else {
            $result['kept'][] = $role->shortname;
        }
    }
    if ($result['removed']) {
        $context->mark_dirty();
    }
    return $result;
}

/**
 * Time span in which the plugin was installed, from the upgrade log, with one minute of margin.
 *
 * @return int[]|null [start, end], or null when the log no longer holds the installation.
 */
function local_syllabus_installation_window(): ?array {
    global $DB;

    $select = 'plugin = :plugin AND info = :info';
    $start = $DB->get_field_select('upgrade_log', 'MIN(timemodified)', $select, [
        'plugin' => 'local_syllabus',
        'info' => 'Starting plugin installation',
    ]);
    $end = $DB->get_field_select('upgrade_log', 'MIN(timemodified)', $select, [
        'plugin' => 'local_syllabus',
        'info' => 'Plugin installed',
    ]);
    if (!$start || !$end) {
        return null;
    }
    return [(int) $start - MINSECS, (int) $end + MINSECS];
}

/**
 * Adds the table of revisions of the curricular referents and the citation fields of the correspondences RAI-RAP (S4, D-077).
 *
 * Safe to run again: each piece is created only when it does not exist.
 *
 * @return int Correspondences without cited document nor approver, kept as legacy without evidence.
 */
function local_syllabus_add_referent_revisions(): int {
    global $DB;
    $dbman = $DB->get_manager();

    $table = new xmldb_table('local_syllabus_referent_rev');
    $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
    $table->add_field('unitid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
    $table->add_field('revnum', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '1');
    $table->add_field('graduateprofile', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
    $table->add_field('purpose', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
    $table->add_field('curriculardoc', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
    $table->add_field('docdate', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('provenance', XMLDB_TYPE_CHAR, '255', null, XMLDB_NOTNULL, null, null);
    $table->add_field('applicability', XMLDB_TYPE_CHAR, '255', null, null, null, null);
    $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
    $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
    $table->add_key('unitid', XMLDB_KEY_FOREIGN, ['unitid'], 'local_syllabus_unit', ['id']);
    $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
    $table->add_index('unitid-revnum', XMLDB_INDEX_UNIQUE, ['unitid', 'revnum']);
    if (!$dbman->table_exists($table)) {
        $dbman->create_table($table);
    }

    $table = new xmldb_table('local_syllabus_outcome_link');
    $field = new xmldb_field('sourcedoc', XMLDB_TYPE_CHAR, '255', null, null, null, null, 'rairevid');
    if (!$dbman->field_exists($table, $field)) {
        $dbman->add_field($table, $field);
    }
    $field = new xmldb_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated');
    if (!$dbman->field_exists($table, $field)) {
        $dbman->add_field($table, $field);
    }
    // The foreign key to user is declared in install.xml and carries its index. Checked apart from the field, so
    // an upgrade interrupted after adding the field still creates it when it runs again.
    if (!$dbman->index_exists($table, new xmldb_index('usermodified', XMLDB_INDEX_NOTUNIQUE, ['usermodified']))) {
        $dbman->add_key($table, new xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']));
    }

    // Correspondences recorded before 0.4.0 have no cited document nor approver. They are not attributed to anybody:
    // the interface shows them as legacy without evidence (sourcedoc null and usermodified 0).
    return $DB->count_records_select('local_syllabus_outcome_link', 'sourcedoc IS NULL AND usermodified = 0');
}

/**
 * Writes the snapshot of every current or historic revision approved before 0.8.2 (D-086 d).
 *
 * @return int Revisions given a snapshot.
 */
function local_syllabus_backfill_snapshots(): int {
    global $DB;
    $revisions = $DB->get_records_select(
        'local_syllabus_syllabus_rev',
        "status IN ('current', 'historic') AND snapshot IS NULL",
        null,
        'id',
        'id'
    );
    foreach ($revisions as $revision) {
        $snapshot = \local_syllabus\local\syllabus\syllabus_service::snapshot_of((int) $revision->id);
        $DB->set_field(
            'local_syllabus_syllabus_rev',
            'snapshot',
            json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR),
            ['id' => $revision->id]
        );
    }
    return count($revisions);
}

/**
 * Gives each version of the package stored before S15 the revision that its own snapshot fixed (Codex S15 H1).
 *
 * A request returned on A r1 and sent again on A r2 kept two versions; the revision of the item is only the one of the
 * last. Each version takes the revision written in its traceability block when its fingerprint matches and the revision
 * belongs to the subject of the item. Otherwise it takes the revision of the item, as before, and the history of the
 * request keeps an entry for a review of the data. Repeatable: only versions without revision are read.
 *
 * @return int[] fixed (versions that took their own revision) and review (versions left for a review of the data).
 */
function local_syllabus_upgrade_package_revisions(): array {
    global $DB;
    $result = ['fixed' => 0, 'review' => 0];
    $rows = $DB->get_recordset_sql(
        "SELECT p.id, p.version, p.requestitemid, i.requestid, i.subjectid, i.syllabusrevid AS itemrevid, r.unitid
           FROM {local_syllabus_package} p
           JOIN {local_syllabus_request_item} i ON i.id = p.requestitemid
           JOIN {local_syllabus_request} r ON r.id = i.requestid
          WHERE p.syllabusrevid = 0
       ORDER BY p.id"
    );
    foreach ($rows as $row) {
        $read = \local_syllabus\local\request\package_builder::read((int) $row->id);
        $fixed = (int) ($read['package']['traceability']['syllabusrevid'] ?? 0);
        $subjectid = $fixed ? $DB->get_field_sql(
            "SELECT y.subjectid
               FROM {local_syllabus_syllabus_rev} v
               JOIN {local_syllabus_syllabus} y ON y.id = v.syllabusid
              WHERE v.id = :revid",
            ['revid' => $fixed]
        ) : false;
        if ($read['intact'] && $subjectid !== false && (int) $subjectid === (int) $row->subjectid) {
            $DB->set_field('local_syllabus_package', 'syllabusrevid', $fixed, ['id' => $row->id]);
            $result['fixed']++;
            continue;
        }
        $DB->set_field('local_syllabus_package', 'syllabusrevid', (int) $row->itemrevid, ['id' => $row->id]);
        \local_syllabus\local\history\recorder::record(
            'request',
            (int) $row->requestid,
            (int) $row->unitid,
            'package_revision_review',
            (int) get_admin()->id,
            null,
            [
                'requestitemid' => (int) $row->requestitemid,
                'version' => (int) $row->version,
                'intact' => $read['intact'],
                'fixed' => $fixed,
                'assigned' => (int) $row->itemrevid,
            ]
        );
        $result['review']++;
    }
    $rows->close();
    return $result;
}
