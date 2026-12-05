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
 * Upgrade steps of local_syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/upgradelib.php');

/**
 * Upgrades local_syllabus from an older version.
 *
 * @param int|float $oldversion Version installed before the upgrade.
 * @return bool
 */
function xmldb_local_syllabus_upgrade($oldversion) {
    global $DB, $OUTPUT;

    $dbman = $DB->get_manager();

    if ($oldversion < 2026112901.01) {
        // D-070: the manager archetype no longer holds managecatalogs. Moodle does not withdraw a grant
        // that an archetype gave at installation, so the inherited grant is removed here.
        $result = local_syllabus_remove_inherited_managecatalogs();
        foreach ($result['kept'] as $role) {
            echo $OUTPUT->notification(get_string('upgrade:managecatalogskept', 'local_syllabus', $role), 'notifywarning');
        }
        upgrade_plugin_savepoint(true, 2026112901.01, 'local', 'syllabus');
    }

    if ($oldversion < 2026112902) {
        // S2: verification of catalogues (HU-PRO-08), registration data (HU-PRO-06), description of
        // continuing programmes (HU-PRO-16) and retired unit codes (RN-PRO-04).
        $fields = [
            'local_syllabus_catalog_item' => [
                ['verifiedby', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, '0', 'verification'],
                ['timeverified', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, '0', 'verifiedby'],
                ['verificationnote', XMLDB_TYPE_TEXT, null, null, null, 'timeverified'],
            ],
            'local_syllabus_outcome_rev' => [
                ['verification', XMLDB_TYPE_INTEGER, '2', XMLDB_NOTNULL, '0', 'contenthash'],
                ['verifiedby', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, '0', 'verification'],
                ['timeverified', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, '0', 'verifiedby'],
                ['verificationnote', XMLDB_TYPE_TEXT, null, null, null, 'timeverified'],
            ],
            'local_syllabus_unit' => [
                ['description', XMLDB_TYPE_TEXT, null, null, null, 'usescredits'],
            ],
            'local_syllabus_registration' => [
                ['startdate', XMLDB_TYPE_INTEGER, '10', XMLDB_NOTNULL, '0', 'resolutiondate'],
                ['sniesstatus', XMLDB_TYPE_CHAR, '10', XMLDB_NOTNULL, 'active', 'expirydate'],
                ['degreetitle', XMLDB_TYPE_CHAR, '255', null, null, 'sniesstatus'],
            ],
        ];
        foreach ($fields as $tablename => $definitions) {
            $table = new xmldb_table($tablename);
            foreach ($definitions as [$name, $type, $length, $notnull, $default, $previous]) {
                $field = new xmldb_field($name, $type, $length, null, $notnull, null, $default, $previous);
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }
        foreach (['local_syllabus_catalog_item', 'local_syllabus_outcome_rev'] as $tablename) {
            $table = new xmldb_table($tablename);
            // A foreign key is backed by an index; checking it keeps the step repeatable.
            if (!$dbman->index_exists($table, new xmldb_index('verifiedby', XMLDB_INDEX_NOTUNIQUE, ['verifiedby']))) {
                $dbman->add_key($table, new xmldb_key('verifiedby', XMLDB_KEY_FOREIGN, ['verifiedby'], 'user', ['id']));
            }
        }

        $table = new xmldb_table('local_syllabus_retired_code');
        $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
        $table->add_field('code', XMLDB_TYPE_CHAR, '3', null, XMLDB_NOTNULL, null, null);
        $table->add_field('formerunitid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
        $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
        $table->add_index('code', XMLDB_INDEX_UNIQUE, ['code']);
        if (!$dbman->table_exists($table)) {
            $dbman->create_table($table);
        }

        // Default catalogues of the installation (CA-PRO-07.1, CA-PRO-07.7), without touching existing elements.
        \local_syllabus\local\catalog\defaults::install();

        upgrade_plugin_savepoint(true, 2026112902, 'local', 'syllabus');
    }

    if ($oldversion < 2026112903) {
        // Registrations migrated by 0.2.0 got a start of 0 and the state «active» without any source: they
        // are shown as «sin dato» until someone records the real data (Codex review, A13).
        $DB->set_field('local_syllabus_registration', 'sniesstatus', 'unknown', ['startdate' => 0]);
        upgrade_plugin_savepoint(true, 2026112903, 'local', 'syllabus');
    }

    if ($oldversion < 2026112905) {
        // Revisions of the curricular referents and citation of the correspondences RAI-RAP (S4, D-077).
        $legacy = local_syllabus_add_referent_revisions();
        if ($legacy) {
            // Shown to the administrator who upgrades: these correspondences need the evidence of the programme.
            echo $OUTPUT->notification(get_string('upgrade:legacylinks', 'local_syllabus', $legacy), 'warning');
        }

        upgrade_plugin_savepoint(true, 2026112905, 'local', 'syllabus');
    }

    if ($oldversion < 2026112910) {
        // Editor of the syllabus (S7): declared absence of special conditions and locators of a source in a topic.
        $fields = [
            'local_syllabus_syllabus_rev' => [
                ['nospecialcond', XMLDB_TYPE_INTEGER, '1', XMLDB_NOTNULL, '0', 'specialconditions'],
            ],
            'local_syllabus_syllabus_rel' => [
                ['chapters', XMLDB_TYPE_CHAR, '255', null, null, 'outcomerevid'],
                ['pages', XMLDB_TYPE_CHAR, '255', null, null, 'chapters'],
                ['parts', XMLDB_TYPE_CHAR, '255', null, null, 'pages'],
                ['notes', XMLDB_TYPE_TEXT, null, null, null, 'parts'],
            ],
        ];
        foreach ($fields as $tablename => $definitions) {
            $table = new xmldb_table($tablename);
            foreach ($definitions as [$name, $type, $length, $notnull, $default, $previous]) {
                $field = new xmldb_field($name, $type, $length, null, $notnull, null, $default, $previous);
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }

        upgrade_plugin_savepoint(true, 2026112910, 'local', 'syllabus');
    }

    if ($oldversion < 2026113003) {
        // Review of inputs (S10): snapshot of an approved syllabus (D-086 d), notes of each criterion of the rubric
        // (HU-INS-08) and the mark «for review» of a migrated topic (CA-INS-13.2).
        $fields = [
            'local_syllabus_syllabus_rev' => [
                ['snapshot', XMLDB_TYPE_TEXT, null, null, null, 'timeapproved'],
            ],
            'local_syllabus_delivery_topic' => [
                ['needsreview', XMLDB_TYPE_INTEGER, '1', XMLDB_NOTNULL, '0', 'status'],
            ],
            'local_syllabus_rubric_rating' => [
                ['notes', XMLDB_TYPE_TEXT, null, null, null, 'topics'],
            ],
        ];
        foreach ($fields as $tablename => $definitions) {
            $table = new xmldb_table($tablename);
            foreach ($definitions as [$name, $type, $length, $notnull, $default, $previous]) {
                $field = new xmldb_field($name, $type, $length, null, $notnull, null, $default, $previous);
                if (!$dbman->field_exists($table, $field)) {
                    $dbman->add_field($table, $field);
                }
            }
        }
        // Revisions approved before 0.8.2 take the identity as it is now: the closest thing to the moment of their
        // approval, since the credits and hours of a subject with an approved syllabus no longer change (D-011).
        $count = local_syllabus_backfill_snapshots();
        if ($count) {
            echo $OUTPUT->notification(get_string('upgrade:snapshots', 'local_syllabus', $count), 'info');
        }

        upgrade_plugin_savepoint(true, 2026113003, 'local', 'syllabus');
    }

    if ($oldversion < 2026113004) {
        // Requests to CREA (S11): the disciplinary change and the affected topics of a partial intervention, and the
        // existing or origin material and the adaptations of an intervention without new inputs (contratos §04).
        $table = new xmldb_table('local_syllabus_request_item');
        $definitions = [
            ['disciplinary', XMLDB_TYPE_INTEGER, '1', XMLDB_NOTNULL, '0', 'scope'],
            ['topics', XMLDB_TYPE_TEXT, null, null, null, 'disciplinary'],
            ['material', XMLDB_TYPE_TEXT, null, null, null, 'nonewinputsjust'],
            ['adaptations', XMLDB_TYPE_TEXT, null, null, null, 'material'],
        ];
        foreach ($definitions as [$name, $type, $length, $notnull, $default, $previous]) {
            $field = new xmldb_field($name, $type, $length, null, $notnull, null, $default, $previous);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026113004, 'local', 'syllabus');
    }

    if ($oldversion < 2026113005) {
        // Versioned fingerprints (review of Codex S9-S10, findings 1 and 4): what was submitted before keeps format 1;
        // a new submission uses format 2, which adds the images of the topics and the fixed identity of the syllabus.
        foreach (['local_syllabus_syllabus_rev', 'local_syllabus_delivery'] as $name) {
            $table = new xmldb_table($name);
            $field = new xmldb_field('hashformat', XMLDB_TYPE_INTEGER, '2', null, XMLDB_NOTNULL, null, '1', 'contenthash');
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        upgrade_plugin_savepoint(true, 2026113005, 'local', 'syllabus');
    }

    if ($oldversion < 2026120102) {
        // Simulated tracking (S13): dates reported by the provider and the observations of tracking (D-065).
        $table = new xmldb_table('local_syllabus_sim_state');
        $dates = ['timeaccepted' => 'novelties', 'timestarted' => 'timeaccepted', 'timecommitted' => 'timestarted'];
        foreach ($dates as $name => $previous) {
            $field = new xmldb_field($name, XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', $previous);
            if (!$dbman->field_exists($table, $field)) {
                $dbman->add_field($table, $field);
            }
        }

        $table = new xmldb_table('local_syllabus_observation');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('requestitemid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('kind', XMLDB_TYPE_CHAR, '12', null, XMLDB_NOTNULL, null, 'observation');
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('capacity', XMLDB_TYPE_CHAR, '12', null, null, null, null);
            $table->add_field('content', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $table->add_field('status', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, 'open');
            $table->add_field('response', XMLDB_TYPE_TEXT, null, null, null, null, null);
            $table->add_field('responderid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timeresponded', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('requestitemid', XMLDB_KEY_FOREIGN, ['requestitemid'], 'local_syllabus_request_item', ['id']);
            $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $table->add_key('responderid', XMLDB_KEY_FOREIGN, ['responderid'], 'user', ['id']);
            $table->add_index('requestitemid-kind', XMLDB_INDEX_NOTUNIQUE, ['requestitemid', 'kind']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026120102, 'local', 'syllabus');
    }

    if ($oldversion < 2026120106) {
        // Contract 1.3.0 with Virtualización (S15, D-091): technical cursor of the admissions and the revision fixed by each
        // version of the package, so an adoption keeps its own revision (HU-SEG-08).
        $table = new xmldb_table('local_syllabus_request_item');
        $field = new xmldb_field('admissionseq', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'admissreason');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        $index = new xmldb_index('admissionseq', XMLDB_INDEX_NOTUNIQUE, ['admissionseq']);
        if (!$dbman->index_exists($table, $index)) {
            $dbman->add_index($table, $index);
        }
        // The items admitted before take their number in the order of their last admission in the history, then by id;
        // an item without that entry takes the next numbers by id, so that none is left out of the cursor.
        [$insql, $inparams] = $DB->get_in_or_equal(['admitted', 'closed'], SQL_PARAMS_NAMED, 'adm');
        $params = $inparams + ['entitytype' => 'request', 'action' => 'request_admit'];
        $sql = "SELECT i.id, MAX(h.id) AS entry
                  FROM {local_syllabus_request_item} i
                  JOIN {local_syllabus_history} h ON h.entitytype = :entitytype AND h.entityid = i.requestid
                       AND h.action = :action
                 WHERE i.admissionseq = 0 AND i.admissibility $insql
              GROUP BY i.id
              ORDER BY MAX(h.id), i.id";
        $seq = (int) $DB->get_field_sql('SELECT MAX(admissionseq) FROM {local_syllabus_request_item}');
        foreach ($DB->get_records_sql($sql, $params) as $row) {
            $DB->set_field('local_syllabus_request_item', 'admissionseq', ++$seq, ['id' => $row->id]);
        }
        $rest = $DB->get_fieldset_sql(
            "SELECT id FROM {local_syllabus_request_item} WHERE admissionseq = 0 AND admissibility $insql ORDER BY id",
            $inparams
        );
        foreach ($rest as $itemid) {
            $DB->set_field('local_syllabus_request_item', 'admissionseq', ++$seq, ['id' => $itemid]);
        }

        $table = new xmldb_table('local_syllabus_package');
        $field = new xmldb_field('syllabusrevid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'schemaversion');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // A foreign key is backed by an index; checking it keeps the step repeatable.
        if (!$dbman->index_exists($table, new xmldb_index('syllabusrevid', XMLDB_INDEX_NOTUNIQUE, ['syllabusrevid']))) {
            $key = new xmldb_key('syllabusrevid', XMLDB_KEY_FOREIGN, ['syllabusrevid'], 'local_syllabus_syllabus_rev', ['id']);
            $dbman->add_key($table, $key);
        }
        // The versions stored before S15 were all of a submission, but a request returned and sent again on another
        // revision kept a version of each: every version takes the revision of its own snapshot (Codex S15 H1).
        $packages = local_syllabus_upgrade_package_revisions();
        if ($packages['review']) {
            echo $OUTPUT->notification(get_string('upgrade:packagereview', 'local_syllabus', $packages['review']), 'notifywarning');
        }

        upgrade_plugin_savepoint(true, 2026120106, 'local', 'syllabus');
    }

    if ($oldversion < 2026120107) {
        // Grouped approval (S17, HU-APR-08, D-059): the operation and the common reference of its decisions.
        $table = new xmldb_table('local_syllabus_batch');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('operation', XMLDB_TYPE_CHAR, '20', null, XMLDB_NOTNULL, null, null);
            $table->add_field('actorid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('requested', XMLDB_TYPE_INTEGER, '4', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('actorid', XMLDB_KEY_FOREIGN, ['actorid'], 'user', ['id']);
            $dbman->create_table($table);
        }

        $table = new xmldb_table('local_syllabus_decision');
        $field = new xmldb_field('batchid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0', 'timecreated');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }
        // A foreign key is backed by an index; checking it keeps the step repeatable.
        if (!$dbman->index_exists($table, new xmldb_index('batchid', XMLDB_INDEX_NOTUNIQUE, ['batchid']))) {
            $key = new xmldb_key('batchid', XMLDB_KEY_FOREIGN, ['batchid'], 'local_syllabus_batch', ['id']);
            $dbman->add_key($table, $key);
        }

        upgrade_plugin_savepoint(true, 2026120107, 'local', 'syllabus');
    }

    if ($oldversion < 2026120108) {
        // Links of a unit with Moodle categories (S18, HU-PRO-14).
        $table = new xmldb_table('local_syllabus_unit_category');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('unitid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('purpose', XMLDB_TYPE_CHAR, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('categoryid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('timemodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_field('usermodified', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('unitid', XMLDB_KEY_FOREIGN, ['unitid'], 'local_syllabus_unit', ['id']);
            $table->add_key('categoryid', XMLDB_KEY_FOREIGN, ['categoryid'], 'course_categories', ['id']);
            $table->add_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']);
            $table->add_index('unitid-purpose', XMLDB_INDEX_UNIQUE, ['unitid', 'purpose']);
            $dbman->create_table($table);
        }

        // Alerts that the current revision of a syllabus needs an update (S18, CA-CAR-13.4).
        $table = new xmldb_table('local_syllabus_update_alert');
        if (!$dbman->table_exists($table)) {
            $table->add_field('id', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, XMLDB_SEQUENCE, null);
            $table->add_field('syllabusrevid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('unitid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('reason', XMLDB_TYPE_TEXT, null, null, XMLDB_NOTNULL, null, null);
            $table->add_field('userid', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, null);
            $table->add_field('capacity', XMLDB_TYPE_CHAR, '12', null, null, null, null);
            $table->add_field('timecreated', XMLDB_TYPE_INTEGER, '10', null, XMLDB_NOTNULL, null, '0');
            $table->add_key('primary', XMLDB_KEY_PRIMARY, ['id']);
            $table->add_key('syllabusrevid', XMLDB_KEY_FOREIGN, ['syllabusrevid'], 'local_syllabus_syllabus_rev', ['id']);
            $table->add_key('unitid', XMLDB_KEY_FOREIGN, ['unitid'], 'local_syllabus_unit', ['id']);
            $table->add_key('userid', XMLDB_KEY_FOREIGN, ['userid'], 'user', ['id']);
            $dbman->create_table($table);
        }

        upgrade_plugin_savepoint(true, 2026120108, 'local', 'syllabus');
    }

    if ($oldversion < 2026120501) {
        // Suggested educational resources of a topic (D-102). The old justification of the absence of example and
        // application stays in its column, hidden and not exported.
        $table = new xmldb_table('local_syllabus_delivery_topic');
        $field = new xmldb_field('suggestedres', XMLDB_TYPE_TEXT, null, null, null, null, null, 'absencejustif');
        if (!$dbman->field_exists($table, $field)) {
            $dbman->add_field($table, $field);
        }

        upgrade_plugin_savepoint(true, 2026120501, 'local', 'syllabus');
    }

    return true;
}
