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

namespace local_syllabus\local\catalog;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Institutional catalogues: loading, archiving and verification (HU-PRO-07, HU-PRO-08, ADR-013).
 *
 * The technical administrator (local/syllabus:managecatalogs, which Moodle site administrators hold
 * without a role, D-070) loads, corrects and archives elements. The curriculum manager
 * (local/syllabus:manageunits) verifies each element against its source document; whoever loaded or
 * last changed an element cannot verify it (D-023, CA-PRO-08.3). Only active and verified elements
 * can be chosen in forms (Q-44, CA-PRO-01.7). An element in use is never rewritten nor deleted: it is
 * archived, and the records that used it keep the reference (CA-PRO-04.2, CA-PRO-07.4).
 *
 * Institutional learning outcomes (RAI) live in local_syllabus_outcome with immutable revisions: a
 * correction creates a new revision, and records keep the revision they used (CA-PRO-07.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class catalog_service {
    /** @var string Types of academic programme, with derived level (D-037). */
    public const TYPE_PROGRAMTYPE = 'programtype';

    /** @var string Modalities (D-063, D-069). */
    public const TYPE_MODALITY = 'modality';

    /** @var string Campuses and places of development (D-055). */
    public const TYPE_PLACE = 'place';

    /** @var string Faculties or academic units. */
    public const TYPE_ACADEMICUNIT = 'academicunit';

    /** @var string Course types (RN-PLA-28). */
    public const TYPE_COURSETYPE = 'coursetype';

    /** @var string Plan structures. */
    public const TYPE_PLANSTRUCTURE = 'planstructure';

    /** @var string Evaluation strategies. */
    public const TYPE_EVALSTRATEGY = 'evalstrategy';

    /** @var string Type: typologies of competences of the syllabus (HU-CAR-03, CA-CAR-03.4). */
    public const TYPE_COMPETENCETYPE = 'competencetype';

    /** @var string Resource typologies. */
    public const TYPE_RESOURCETYPE = 'resourcetype';

    /** @var string Categories of continuing education (D-047). */
    public const TYPE_CONTINUINGCATEGORY = 'continuingcategory';

    /** @var string Institutional learning outcomes, stored as outcomes with revisions. */
    public const TYPE_RAI = 'rai';

    /** @var string[] Simple catalogues stored in local_syllabus_catalog_item. */
    public const ITEM_TYPES = [
        self::TYPE_PROGRAMTYPE,
        self::TYPE_MODALITY,
        self::TYPE_PLACE,
        self::TYPE_ACADEMICUNIT,
        self::TYPE_COURSETYPE,
        self::TYPE_PLANSTRUCTURE,
        self::TYPE_EVALSTRATEGY,
        self::TYPE_COMPETENCETYPE,
        self::TYPE_RESOURCETYPE,
        self::TYPE_CONTINUINGCATEGORY,
    ];

    /** @var string[] Order of the catalogue tabs, with the institutional learning outcomes (RAI) among them (RA-006 to RA-012). */
    public const TAB_ORDER = [
        self::TYPE_PROGRAMTYPE,
        self::TYPE_CONTINUINGCATEGORY,
        self::TYPE_ACADEMICUNIT,
        self::TYPE_MODALITY,
        self::TYPE_PLACE,
        self::TYPE_COURSETYPE,
        self::TYPE_PLANSTRUCTURE,
        self::TYPE_COMPETENCETYPE,
        self::TYPE_RAI,
        self::TYPE_EVALSTRATEGY,
        self::TYPE_RESOURCETYPE,
    ];

    /**
     * @var string[] Types whose elements keep a stable code and need their source document: the evaluation strategies
     * and the typologies of competences that syllabi reference (HU-EVA-02, CA-EVA-02.2, CA-EVA-02.3, D-023).
     */
    public const STABLE_TYPES = [self::TYPE_EVALSTRATEGY, self::TYPE_COMPETENCETYPE];

    /** @var string Code of the presential modality. */
    public const MODALITY_PRESENTIAL = 'presencial';

    /** @var string Code of the virtual modality: the only one that may have no physical place (CA-PRO-01.5). */
    public const MODALITY_VIRTUAL = 'virtual';

    /** @var string Code of the hybrid modality: it records the modalities it combines (D-069, CA-PRO-07.8). */
    public const MODALITY_HYBRID = 'hibrida';

    /** @var int Verification: not verified yet. */
    public const UNVERIFIED = 0;

    /** @var int Verification: verified against the source document. */
    public const VERIFIED = 1;

    /** @var int Verification: returned to the technical administrator with an observation. */
    public const RETURNED = 2;

    /** @var int Status: active. */
    public const ACTIVE = 1;

    /** @var int Status: archived. */
    public const ARCHIVED = 0;

    /** @var string[] Derived levels of a type of academic programme (D-037). */
    public const LEVELS = ['undergrad', 'postgrad'];

    /** @var string Entity type of a catalogue element in the history. */
    public const ENTITY_ITEM = 'catalog_item';

    /** @var string Entity type of a revision of an institutional learning outcome in the history. */
    public const ENTITY_RAI = 'outcome_rev';

    /** @var string Table of the simple catalogues. */
    private const TABLE = 'local_syllabus_catalog_item';

    /** @var array<string, string[]> Fields that reference a catalogue element, per table without prefix. */
    private const REFERENCES = [
        'unit' => ['academicunitid', 'programtypeid', 'adminplaceid', 'continuingcategoryid'],
        'unit_offer' => ['modalityid', 'placeid'],
        'unit_offer_component' => ['modalityid'],
        'subject' => ['coursetypeid', 'modalityid'],
        'plan' => ['structureid'],
        'syllabus_item' => ['catalogitemid'],
        'resource' => ['typeid'],
        'request_context' => ['usemodalityid'],
    ];

    /**
     * Elements of a catalogue, for the administration page.
     *
     * @param string $type Catalogue type.
     * @return \stdClass[] Elements ordered by sortorder and name.
     */
    public static function list_items(string $type): array {
        global $DB;
        self::require_item_type($type);
        return array_values($DB->get_records(self::TABLE, ['catalogtype' => $type], 'sortorder ASC, name ASC, id ASC'));
    }

    /**
     * Elements that can be chosen in a form: active and verified (Q-44, CA-PRO-01.7).
     *
     * @param string $type Catalogue type.
     * @param int[] $keep Ids already referenced by the record being edited, kept even if archived (CA-PRO-04.2).
     * @return array<int, string> Names keyed by id.
     */
    public static function selectable(string $type, array $keep = []): array {
        global $DB;
        self::require_item_type($type);
        $params = ['type' => $type, 'active' => self::ACTIVE, 'verified' => self::VERIFIED];
        $select = 'catalogtype = :type AND ((status = :active AND verification = :verified)';
        $keep = array_values(array_filter(array_map('intval', $keep)));
        if ($keep) {
            [$insql, $inparams] = $DB->get_in_or_equal($keep, SQL_PARAMS_NAMED, 'keep');
            $select .= ' OR id ' . $insql;
            $params += $inparams;
        }
        $select .= ')';
        return $DB->get_records_select_menu(self::TABLE, $select, $params, 'sortorder ASC, name ASC', 'id, name');
    }

    /**
     * Whether an element can be chosen now: it exists, has the type, is active and verified.
     *
     * @param int $itemid Element id.
     * @param string $type Expected catalogue type.
     * @return bool
     */
    public static function is_selectable(int $itemid, string $type): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, [
            'id' => $itemid,
            'catalogtype' => $type,
            'status' => self::ACTIVE,
            'verification' => self::VERIFIED,
        ]);
    }

    /**
     * One element.
     *
     * @param int $itemid Element id.
     * @return \stdClass
     * @throws \dml_missing_record_exception If it does not exist.
     */
    public static function get_item(int $itemid): \stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $itemid], '*', MUST_EXIST);
    }

    /**
     * Validates the data of an element.
     *
     * @param string $type Catalogue type.
     * @param array $data Fields: code, name, description, sourcedoc, derivedlevel.
     * @param int $itemid Element being edited, 0 when creating.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate_item(string $type, array $data, int $itemid = 0): array {
        global $DB;
        self::require_item_type($type);
        $errors = [];
        $code = trim((string) ($data['code'] ?? ''));
        if (!preg_match('/^[a-z0-9_-]{1,30}$/', $code)) {
            $errors['code'] = get_string('error:catalogcode', 'local_syllabus');
        } else {
            $existing = $DB->get_field(self::TABLE, 'id', ['catalogtype' => $type, 'code' => $code]);
            if ($existing && (int) $existing !== $itemid) {
                $errors['code'] = get_string('error:catalogcodeused', 'local_syllabus');
            }
        }
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || \core_text::strlen($name) > 255) {
            $errors['name'] = get_string('required');
        }
        if (\core_text::strlen(trim((string) ($data['sourcedoc'] ?? ''))) > 255) {
            $errors['sourcedoc'] = get_string('maximumchars', '', 255);
        }
        $stable = in_array($type, self::STABLE_TYPES, true);
        if ($stable && trim((string) ($data['sourcedoc'] ?? '')) === '') {
            // A strategy or typology without its institutional source is not admitted (CA-EVA-02.3).
            $errors['sourcedoc'] = get_string('required');
        }
        if ($stable && $itemid && !isset($errors['code'])) {
            $current = $DB->get_field(self::TABLE, 'code', ['id' => $itemid]);
            if ($current !== false && $current !== $code) {
                // The key is stable: syllabi and packages cite it (CA-EVA-02.2).
                $errors['code'] = get_string('error:catalogcodestable', 'local_syllabus');
            }
        }
        $level = $data['derivedlevel'] ?? null;
        if ($type === self::TYPE_PROGRAMTYPE && !in_array($level, self::LEVELS, true)) {
            $errors['derivedlevel'] = get_string('required');
        }
        if ($type !== self::TYPE_PROGRAMTYPE && !empty($level)) {
            $errors['derivedlevel'] = get_string('error:levelonlyprogramtype', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Creates an element: it starts unverified (HU-PRO-07).
     *
     * @param int $userid Technical administrator.
     * @param string $type Catalogue type.
     * @param array $data Fields: code, name, description, sourcedoc, derivedlevel.
     * @return int Element id.
     */
    public static function create_item(int $userid, string $type, array $data): int {
        return code_generator::with_lock(function () use ($userid, $type, $data): int {
            global $DB;
            self::require_item_type($type);
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, self::new_target());
            validation_exception::throw_if(self::validate_item($type, $data));

            $now = institutional_clock::now();
            $record = self::clean_item($type, $data) + [
                'catalogtype' => $type,
                'verification' => self::UNVERIFIED,
                'status' => self::ACTIVE,
                'sortorder' => (int) $DB->get_field(self::TABLE, 'COALESCE(MAX(sortorder), 0)', ['catalogtype' => $type]) + 1,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ];
            $transaction = $DB->start_delegated_transaction();
            $itemid = (int) $DB->insert_record(self::TABLE, (object) $record);
            recorder::record(self::ENTITY_ITEM, $itemid, 0, 'catalog_create', $userid, $decision->capacity, [
                'catalogtype' => $type,
                'code' => $record['code'],
                'name' => $record['name'],
            ]);
            $transaction->allow_commit();
            return $itemid;
        });
    }

    /**
     * Corrects an element that is not in use; the correction makes it unverified again.
     *
     * An element in use is never rewritten (HU-PRO-07): it is archived and a new one is created.
     *
     * @param int $userid Technical administrator.
     * @param int $itemid Element id.
     * @param array $data Fields: code, name, description, sourcedoc, derivedlevel.
     */
    public static function update_item(int $userid, int $itemid, array $data): void {
        code_generator::with_lock(function () use ($userid, $itemid, $data): void {
            global $DB;
            $item = self::load_item($itemid);
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, self::item_target($item));
            if (self::is_item_in_use($itemid)) {
                throw new \moodle_exception('error:catalogitemused', 'local_syllabus');
            }
            validation_exception::throw_if(self::validate_item($item->catalogtype, $data, $itemid));

            $new = self::clean_item($item->catalogtype, $data);
            $changes = [];
            foreach ($new as $field => $value) {
                if ((string) $item->$field !== (string) $value) {
                    $changes[$field] = ['old' => $item->$field, 'new' => $value];
                }
            }
            if (!$changes) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) ($new + [
                'id' => $itemid,
                'verification' => self::UNVERIFIED,
                'verifiedby' => 0,
                'timeverified' => 0,
                'verificationnote' => null,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]));
            recorder::record(self::ENTITY_ITEM, $itemid, 0, 'catalog_update', $userid, $decision->capacity, [
                'changes' => $changes,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Archives an element: it can no longer be chosen; records that use it keep the reference.
     *
     * @param int $userid Technical administrator.
     * @param int $itemid Element id.
     */
    public static function archive_item(int $userid, int $itemid): void {
        self::set_item_status($userid, $itemid, self::ARCHIVED, 'catalog_archive');
    }

    /**
     * Restores an archived element.
     *
     * @param int $userid Technical administrator.
     * @param int $itemid Element id.
     */
    public static function restore_item(int $userid, int $itemid): void {
        self::set_item_status($userid, $itemid, self::ACTIVE, 'catalog_restore');
    }

    /**
     * Deletes an element that is not in use (CA-PRO-07.4); an element in use can only be archived.
     *
     * @param int $userid Technical administrator.
     * @param int $itemid Element id.
     */
    public static function delete_item(int $userid, int $itemid): void {
        code_generator::with_lock(function () use ($userid, $itemid): void {
            global $DB;
            $item = self::load_item($itemid);
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, self::item_target($item));
            if (self::is_item_in_use($itemid)) {
                throw new \moodle_exception('error:catalogitemusedelete', 'local_syllabus');
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->delete_records(self::TABLE, ['id' => $itemid]);
            recorder::record(self::ENTITY_ITEM, $itemid, 0, 'catalog_delete', $userid, $decision->capacity, [
                'catalogtype' => $item->catalogtype,
                'code' => $item->code,
                'name' => $item->name,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Verifies an element against its source document (HU-PRO-08).
     *
     * @param int $userid Curriculum manager.
     * @param int $itemid Element id.
     * @param string|null $seen content_token() of the element the manager reviewed; a different one is rejected.
     */
    public static function verify_item(int $userid, int $itemid, ?string $seen = null): void {
        self::decide_item($userid, $itemid, self::VERIFIED, null, $seen);
    }

    /**
     * Returns an element to the technical administrator with an observation (HU-PRO-08).
     *
     * @param int $userid Curriculum manager.
     * @param int $itemid Element id.
     * @param string $note Observation, required.
     * @param string|null $seen content_token() of the element the manager reviewed; a different one is rejected.
     */
    public static function return_item(int $userid, int $itemid, string $note, ?string $seen = null): void {
        self::decide_item($userid, $itemid, self::RETURNED, $note, $seen);
    }

    /**
     * Fingerprint of the content of an element that a verification vouches for.
     *
     * The confirmation page sends it back, so that a correction made while the manager was reviewing
     * is not verified unseen (D-023).
     *
     * @param \stdClass $item Element record.
     * @return string
     */
    public static function content_token(\stdClass $item): string {
        return sha1(json_encode([
            (string) $item->code, (string) $item->name, (string) $item->description,
            (string) $item->sourcedoc, (string) $item->derivedlevel, (int) $item->status,
        ]));
    }

    /**
     * Whether the user loaded or corrected the content (D-023): the last writer or any author in the history.
     *
     * @param int $userid User.
     * @param int $lastwriter usermodified of the record.
     * @param string $entitytype Entity type in the history.
     * @param int $entityid Entity id.
     * @param string[] $actions History actions that write the content.
     * @return bool
     */
    private static function is_author(int $userid, int $lastwriter, string $entitytype, int $entityid, array $actions): bool {
        global $DB;
        if ($lastwriter === $userid) {
            return true;
        }
        [$insql, $params] = $DB->get_in_or_equal($actions, SQL_PARAMS_NAMED);
        $params += ['entitytype' => $entitytype, 'entityid' => $entityid, 'actorid' => $userid];
        $select = "entitytype = :entitytype AND entityid = :entityid AND actorid = :actorid AND action $insql";
        return $DB->record_exists_select('local_syllabus_history', $select, $params);
    }

    /**
     * Whether a record references the element.
     *
     * @param int $itemid Element id.
     * @return bool
     */
    public static function is_item_in_use(int $itemid): bool {
        global $DB;
        foreach (self::REFERENCES as $table => $fields) {
            foreach ($fields as $field) {
                if ($DB->record_exists('local_syllabus_' . $table, [$field => $itemid])) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Institutional learning outcomes with their latest revision, for the administration page.
     *
     * @return \stdClass[] Outcomes with id, code, status, currentrevid and the latest revision (rev* fields).
     */
    public static function list_rai(): array {
        global $DB;
        $sql = "SELECT o.id, o.code, o.status, o.currentrevid, r.id AS revid, r.revnum, r.description,
                       r.sourcedoc, r.verification, r.verificationnote, r.usermodified
                  FROM {local_syllabus_outcome} o
                  JOIN {local_syllabus_outcome_rev} r ON r.outcomeid = o.id
                 WHERE o.kind = :kind
                   AND r.revnum = (SELECT MAX(r2.revnum) FROM {local_syllabus_outcome_rev} r2 WHERE r2.outcomeid = o.id)
              ORDER BY o.code";
        return array_values($DB->get_records_sql($sql, ['kind' => self::TYPE_RAI]));
    }

    /**
     * Revisions of an institutional learning outcome, newest first.
     *
     * @param int $outcomeid Outcome id.
     * @return \stdClass[]
     */
    public static function rai_revisions(int $outcomeid): array {
        global $DB;
        return array_values($DB->get_records('local_syllabus_outcome_rev', ['outcomeid' => $outcomeid], 'revnum DESC'));
    }

    /**
     * Institutional learning outcomes that can be chosen: active, with a verified current revision.
     *
     * Forms select a RAI by reference and never write its text (RN-PRO-13, CA-PRO-07.6).
     *
     * @return array<int, string> Code and text keyed by the id of the current revision.
     */
    public static function selectable_rai(): array {
        global $DB;
        $sql = "SELECT r.id, o.code, r.description
                  FROM {local_syllabus_outcome} o
                  JOIN {local_syllabus_outcome_rev} r ON r.id = o.currentrevid
                 WHERE o.kind = :kind AND o.status = :active AND r.verification = :verified
              ORDER BY o.code";
        $records = $DB->get_records_sql($sql, ['kind' => self::TYPE_RAI, 'active' => self::ACTIVE, 'verified' => self::VERIFIED]);
        return array_map(fn(\stdClass $r): string => $r->code . ' · ' . shorten_text($r->description, 80), $records);
    }

    /**
     * Creates an institutional learning outcome with its revision 1, unverified (CA-PRO-07.2).
     *
     * @param int $userid Technical administrator.
     * @param string $code Stable code, for example RAI-01.
     * @param string $text Statement.
     * @param string $sourcedoc Institutional source document.
     * @return int Outcome id.
     */
    public static function create_rai(int $userid, string $code, string $text, string $sourcedoc): int {
        return code_generator::with_lock(function () use ($userid, $code, $text, $sourcedoc): int {
            global $DB;
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, self::new_target());
            $code = trim($code);
            $errors = self::validate_rai_text($text, $sourcedoc);
            if (!preg_match('/^[A-Za-z0-9_-]{1,30}$/', $code)) {
                $errors['code'] = get_string('error:catalogcode', 'local_syllabus');
            } else if ($DB->record_exists('local_syllabus_outcome', ['kind' => self::TYPE_RAI, 'unitid' => 0, 'code' => $code])) {
                $errors['code'] = get_string('error:catalogcodeused', 'local_syllabus');
            }
            validation_exception::throw_if($errors);

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $outcomeid = (int) $DB->insert_record('local_syllabus_outcome', (object) [
                'kind' => self::TYPE_RAI,
                'unitid' => 0,
                'code' => $code,
                'currentrevid' => 0,
                'status' => self::ACTIVE,
                'timecreated' => $now,
            ]);
            $revid = self::insert_rai_revision($outcomeid, 1, $text, $sourcedoc, $userid);
            recorder::record(self::ENTITY_RAI, $revid, 0, 'rai_create', $userid, $decision->capacity, [
                'code' => $code,
                'revnum' => 1,
            ]);
            $transaction->allow_commit();
            return $outcomeid;
        });
    }

    /**
     * Corrects the text of an institutional learning outcome: always a new revision (CA-PRO-07.3).
     *
     * Previous revisions are never rewritten, so syllabi and correspondences keep the one they used.
     * The new revision is unverified and becomes current only once verified.
     *
     * @param int $userid Technical administrator.
     * @param int $outcomeid Outcome id.
     * @param string $text New statement.
     * @param string $sourcedoc Institutional source document.
     * @return int Id of the new revision.
     */
    public static function revise_rai(int $userid, int $outcomeid, string $text, string $sourcedoc): int {
        return code_generator::with_lock(function () use ($userid, $outcomeid, $text, $sourcedoc): int {
            global $DB;
            $outcome = $DB->get_record('local_syllabus_outcome', ['id' => $outcomeid, 'kind' => self::TYPE_RAI]);
            if (!$outcome) {
                throw new \local_syllabus\local\access\access_denied_exception();
            }
            $status = (int) $outcome->status === self::ACTIVE ? 'active' : 'archived';
            $target = new target(self::ENTITY_RAI, $outcomeid, 0, '', 0, 0, $status);
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, $target);
            if ($status !== 'active') {
                throw new \moodle_exception('error:catalogarchived', 'local_syllabus');
            }
            validation_exception::throw_if(self::validate_rai_text($text, $sourcedoc));

            $transaction = $DB->start_delegated_transaction();
            $revnum = (int) $DB->get_field('local_syllabus_outcome_rev', 'MAX(revnum)', ['outcomeid' => $outcomeid]) + 1;
            $revid = self::insert_rai_revision($outcomeid, $revnum, $text, $sourcedoc, $userid);
            recorder::record(self::ENTITY_RAI, $revid, 0, 'rai_revise', $userid, $decision->capacity, [
                'code' => $outcome->code,
                'revnum' => $revnum,
            ]);
            $transaction->allow_commit();
            return $revid;
        });
    }

    /**
     * Verifies a revision of an institutional learning outcome: it becomes the current one.
     *
     * @param int $userid Curriculum manager.
     * @param int $revid Revision id.
     */
    public static function verify_rai(int $userid, int $revid): void {
        self::decide_rai($userid, $revid, self::VERIFIED, null);
    }

    /**
     * Returns a revision of an institutional learning outcome with an observation.
     *
     * @param int $userid Curriculum manager.
     * @param int $revid Revision id.
     * @param string $note Observation, required.
     */
    public static function return_rai(int $userid, int $revid, string $note): void {
        self::decide_rai($userid, $revid, self::RETURNED, $note);
    }

    /**
     * Archives or restores an institutional learning outcome.
     *
     * @param int $userid Technical administrator.
     * @param int $outcomeid Outcome id.
     * @param bool $archive True to archive, false to restore.
     */
    public static function set_rai_archived(int $userid, int $outcomeid, bool $archive): void {
        code_generator::with_lock(function () use ($userid, $outcomeid, $archive): void {
            global $DB;
            $outcome = $DB->get_record('local_syllabus_outcome', ['id' => $outcomeid, 'kind' => self::TYPE_RAI]);
            if (!$outcome) {
                throw new \local_syllabus\local\access\access_denied_exception();
            }
            $target = new target(self::ENTITY_RAI, $outcomeid, 0, '');
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, $target);
            $status = $archive ? self::ARCHIVED : self::ACTIVE;
            if ((int) $outcome->status === $status) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->set_field('local_syllabus_outcome', 'status', $status, ['id' => $outcomeid]);
            recorder::record(
                self::ENTITY_RAI,
                (int) $outcome->currentrevid,
                0,
                $archive ? 'rai_archive' : 'rai_restore',
                $userid,
                $decision->capacity,
                ['code' => $outcome->code, 'outcomeid' => $outcomeid]
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Records the verification or the return of an element.
     *
     * @param int $userid Curriculum manager.
     * @param int $itemid Element id.
     * @param int $verification VERIFIED or RETURNED.
     * @param string|null $note Observation of a return.
     * @param string|null $seen content_token() the manager reviewed; null takes the content loaded now.
     */
    private static function decide_item(int $userid, int $itemid, int $verification, ?string $note, ?string $seen): void {
        code_generator::with_lock(function () use ($userid, $itemid, $verification, $note, $seen): void {
            global $DB;
            $item = self::load_item($itemid);
            $decision = permission_service::require_access($userid, action::CATALOG_VERIFY, self::item_target($item));
            $writes = ['catalog_create', 'catalog_update'];
            $author = self::is_author($userid, (int) $item->usermodified, self::ENTITY_ITEM, $itemid, $writes);
            self::check_verification($author, (string) $item->sourcedoc, $verification, $note);
            if ((int) $item->verification === self::VERIFIED) {
                throw new \moodle_exception('error:alreadyverified', 'local_syllabus');
            }
            $seen = $seen ?? self::content_token($item);

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            // The decision vouches for the content the manager reviewed; a correction meanwhile is rejected.
            $current = $DB->get_record(self::TABLE, ['id' => $itemid], '*', MUST_EXIST);
            if (self::content_token($current) !== $seen || (int) $current->verification === self::VERIFIED) {
                $transaction->allow_commit();
                throw new \moodle_exception('error:catalogchanged', 'local_syllabus');
            }
            $DB->update_record(self::TABLE, (object) [
                'id' => $itemid,
                'verification' => $verification,
                'verifiedby' => $userid,
                'timeverified' => $now,
                'verificationnote' => $note === null ? null : trim($note),
            ]);
            $action = $verification === self::VERIFIED ? 'catalog_verify' : 'catalog_return';
            recorder::record(self::ENTITY_ITEM, $itemid, 0, $action, $userid, $decision->capacity, array_filter([
                'catalogtype' => $item->catalogtype,
                'code' => $item->code,
                'sourcedoc' => $item->sourcedoc,
                'note' => $note === null ? null : trim($note),
            ]));
            $transaction->allow_commit();
        });
    }

    /**
     * Records the verification or the return of a revision of an institutional learning outcome.
     *
     * @param int $userid Curriculum manager.
     * @param int $revid Revision id.
     * @param int $verification VERIFIED or RETURNED.
     * @param string|null $note Observation of a return.
     */
    private static function decide_rai(int $userid, int $revid, int $verification, ?string $note): void {
        code_generator::with_lock(function () use ($userid, $revid, $verification, $note): void {
            global $DB;
            $sql = "SELECT r.*, o.code, o.currentrevid, o.status AS outcomestatus
                      FROM {local_syllabus_outcome_rev} r
                      JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
                     WHERE r.id = :id AND o.kind = :kind";
            $rev = $DB->get_record_sql($sql, ['id' => $revid, 'kind' => self::TYPE_RAI]);
            if (!$rev) {
                throw new \local_syllabus\local\access\access_denied_exception();
            }
            $target = new target(self::ENTITY_RAI, $revid, 0, '');
            $decision = permission_service::require_access($userid, action::CATALOG_VERIFY, $target);
            $author = self::is_author($userid, (int) $rev->usermodified, self::ENTITY_RAI, $revid, ['rai_create', 'rai_revise']);
            self::check_verification($author, (string) $rev->sourcedoc, $verification, $note);
            if ((int) $rev->verification === self::VERIFIED) {
                throw new \moodle_exception('error:alreadyverified', 'local_syllabus');
            }

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record('local_syllabus_outcome_rev', (object) [
                'id' => $revid,
                'verification' => $verification,
                'verifiedby' => $userid,
                'timeverified' => $now,
                'verificationnote' => $note === null ? null : trim($note),
                'status' => $verification === self::VERIFIED ? 'approved' : 'draft',
            ]);
            if ($verification === self::VERIFIED) {
                // The newest verified revision becomes current; older ones stay as they were for their users.
                $current = (int) $rev->currentrevid;
                $currentnum = $current ? (int) $DB->get_field('local_syllabus_outcome_rev', 'revnum', ['id' => $current]) : 0;
                if ((int) $rev->revnum > $currentnum) {
                    if ($current) {
                        $DB->set_field('local_syllabus_outcome_rev', 'status', 'superseded', ['id' => $current]);
                    }
                    $DB->set_field('local_syllabus_outcome', 'currentrevid', $revid, ['id' => $rev->outcomeid]);
                }
            }
            $action = $verification === self::VERIFIED ? 'rai_verify' : 'rai_return';
            recorder::record(self::ENTITY_RAI, $revid, 0, $action, $userid, $decision->capacity, array_filter([
                'code' => $rev->code,
                'revnum' => (int) $rev->revnum,
                'note' => $note === null ? null : trim($note),
            ]));
            $transaction->allow_commit();
        });
    }

    /**
     * Rules of a verification: a source document, a different actor and an observation for a return.
     *
     * @param bool $author Whether the user loaded or corrected the content.
     * @param string $sourcedoc Source document.
     * @param int $verification VERIFIED or RETURNED.
     * @param string|null $note Observation.
     */
    private static function check_verification(
        bool $author,
        string $sourcedoc,
        int $verification,
        ?string $note
    ): void {
        if ($author) {
            // Loading and verifying are done by different people (D-023, CA-PRO-08.3).
            throw new \moodle_exception('error:verifyownitem', 'local_syllabus');
        }
        if ($verification === self::VERIFIED && trim($sourcedoc) === '') {
            throw new \moodle_exception('error:verifynosource', 'local_syllabus');
        }
        if ($verification === self::RETURNED && trim((string) $note) === '') {
            validation_exception::throw_if(['note' => get_string('error:noterequired', 'local_syllabus')]);
        }
    }

    /**
     * Archives or restores an element.
     *
     * @param int $userid Technical administrator.
     * @param int $itemid Element id.
     * @param int $status ACTIVE or ARCHIVED.
     * @param string $historyaction Action recorded in the history.
     */
    private static function set_item_status(int $userid, int $itemid, int $status, string $historyaction): void {
        code_generator::with_lock(function () use ($userid, $itemid, $status, $historyaction): void {
            global $DB;
            $item = self::load_item($itemid);
            $decision = permission_service::require_access($userid, action::CATALOG_MANAGE, self::item_target($item));
            if ((int) $item->status === $status) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            $record = (object) ['id' => $itemid, 'status' => $status, 'timemodified' => institutional_clock::now()];
            $DB->update_record(self::TABLE, $record);
            recorder::record(self::ENTITY_ITEM, $itemid, 0, $historyaction, $userid, $decision->capacity, [
                'catalogtype' => $item->catalogtype,
                'code' => $item->code,
            ]);
            $transaction->allow_commit();
        });
    }

    /**
     * Inserts a revision of an institutional learning outcome.
     *
     * @param int $outcomeid Outcome.
     * @param int $revnum Revision number.
     * @param string $text Statement.
     * @param string $sourcedoc Source document.
     * @param int $userid Author.
     * @return int Revision id.
     */
    private static function insert_rai_revision(int $outcomeid, int $revnum, string $text, string $sourcedoc, int $userid): int {
        global $DB;
        $now = institutional_clock::now();
        return (int) $DB->insert_record('local_syllabus_outcome_rev', (object) [
            'outcomeid' => $outcomeid,
            'revnum' => $revnum,
            'description' => trim($text),
            'sourcedoc' => trim($sourcedoc),
            'status' => 'draft',
            'verification' => self::UNVERIFIED,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
    }

    /**
     * Validates the statement and the source of a RAI.
     *
     * @param string $text Statement.
     * @param string $sourcedoc Source document.
     * @return array<string, string>
     */
    private static function validate_rai_text(string $text, string $sourcedoc): array {
        $errors = [];
        if (trim($text) === '') {
            $errors['description'] = get_string('required');
        }
        if (trim($sourcedoc) === '') {
            $errors['sourcedoc'] = get_string('required');
        } else if (\core_text::strlen(trim($sourcedoc)) > 255) {
            $errors['sourcedoc'] = get_string('maximumchars', '', 255);
        }
        return $errors;
    }

    /**
     * Cleans the editable fields of an element.
     *
     * @param string $type Catalogue type.
     * @param array $data Raw data.
     * @return array
     */
    private static function clean_item(string $type, array $data): array {
        $description = trim((string) ($data['description'] ?? ''));
        $sourcedoc = trim((string) ($data['sourcedoc'] ?? ''));
        return [
            'code' => trim((string) $data['code']),
            'name' => trim((string) $data['name']),
            'description' => $description === '' ? null : $description,
            'sourcedoc' => $sourcedoc === '' ? null : $sourcedoc,
            'derivedlevel' => $type === self::TYPE_PROGRAMTYPE ? $data['derivedlevel'] : null,
        ];
    }

    /**
     * Loads an element or denies as if it did not exist.
     *
     * @param int $itemid Element id.
     * @return \stdClass
     */
    private static function load_item(int $itemid): \stdClass {
        global $DB;
        $item = $DB->get_record(self::TABLE, ['id' => $itemid]);
        if (!$item) {
            throw new \local_syllabus\local\access\access_denied_exception();
        }
        return $item;
    }

    /**
     * Target of an existing element.
     *
     * @param \stdClass $item Element.
     * @return target
     */
    private static function item_target(\stdClass $item): target {
        return new target(self::ENTITY_ITEM, (int) $item->id, 0, '');
    }

    /**
     * Target of a new element, before it exists.
     *
     * @return target
     */
    private static function new_target(): target {
        return new target(self::ENTITY_ITEM, 0, 0, '');
    }

    /**
     * Rejects an unknown catalogue type.
     *
     * @param string $type Catalogue type.
     * @throws \coding_exception If unknown.
     */
    private static function require_item_type(string $type): void {
        if (!in_array($type, self::ITEM_TYPES, true)) {
            throw new \coding_exception('Unknown catalogue type: ' . $type);
        }
    }
}
