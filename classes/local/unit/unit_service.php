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

namespace local_syllabus\local\unit;

use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;

/**
 * Units of Syllabus: academic programmes, departments and continuing programmes (HU-PRO-01 to 05, 16).
 *
 * Only the curriculum manager writes units (RN-PRO-02). Formal programme data (SNIES, type of academic
 * programme, authorised modalities and places, qualified registration, referents and RAP) apply only to
 * academic programmes: the server rejects them for the other types (D-042, CA-PRO-01.8, CA-PRO-16.2).
 * A department is managed from the central campus and has no campus of its own (D-055, CA-PRO-02.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class unit_service {
    /** @var string Academic programme with SNIES. */
    public const TYPE_PROGRAM = 'program';

    /** @var string Academic department: owns common subjects, has no plans (D-001, D-012). */
    public const TYPE_DEPARTMENT = 'department';

    /** @var string Continuing education programme, without formal programme data (D-042, D-047). */
    public const TYPE_CONTINUING = 'continuing';

    /** @var string[] Every unit type. */
    public const TYPES = [self::TYPE_PROGRAM, self::TYPE_DEPARTMENT, self::TYPE_CONTINUING];

    /** @var int Management state: active. */
    public const ACTIVE = 1;

    /** @var int Management state: archived, read only. */
    public const ARCHIVED = 0;

    /** @var string[] Fields that apply only to academic programmes (D-042). */
    public const PROGRAM_ONLY = ['snies', 'programtypeid', 'offers', 'graduateprofile', 'purpose', 'curriculardoc'];

    /** @var string[] Fields that apply only to continuing programmes (D-047). */
    public const CONTINUING_ONLY = ['continuingcategoryid', 'description'];

    /** @var string[] Scalar fields that the forms edit, by type. */
    private const FIELDS = [
        self::TYPE_PROGRAM => ['name', 'academicunitid', 'snies', 'programtypeid', 'adminplaceid'],
        self::TYPE_DEPARTMENT => ['name', 'academicunitid'],
        self::TYPE_CONTINUING => ['name', 'academicunitid', 'adminplaceid', 'continuingcategoryid', 'description'],
    ];

    /** @var int Most offers a programme may have; the form and the service reject more (bounded work per request). */
    public const MAX_OFFERS = 20;

    /** @var string Table of the units. */
    private const TABLE = 'local_syllabus_unit';

    /**
     * Validates the data of a unit on the server, whatever the client sent.
     *
     * @param string $type Unit type.
     * @param array $data Fields: name, academicunitid and, by type, snies, programtypeid, adminplaceid, offers,
     *                    continuingcategoryid, description; code for a manual code; reason to correct a SNIES.
     * @param \stdClass|null $unit Unit being edited, null when creating.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(string $type, array $data, ?\stdClass $unit = null): array {
        global $DB;
        self::require_type($type);
        $errors = [];
        $keep = $unit ? self::referenced_items($unit) : [];

        // Formal programme data only for programmes; continuing data only for continuing programmes.
        foreach (self::PROGRAM_ONLY as $field) {
            if ($type !== self::TYPE_PROGRAM && !self::is_blank($data[$field] ?? null)) {
                $errors[$field] = get_string('error:programonly', 'local_syllabus');
            }
        }
        foreach (self::CONTINUING_ONLY as $field) {
            if ($type !== self::TYPE_CONTINUING && !self::is_blank($data[$field] ?? null)) {
                $errors[$field] = get_string('error:continuingonly', 'local_syllabus');
            }
        }
        if ($type === self::TYPE_DEPARTMENT && !self::is_blank($data['adminplaceid'] ?? null)) {
            $errors['adminplaceid'] = get_string('error:departmentplace', 'local_syllabus');
        }

        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || \core_text::strlen($name) > 255) {
            $errors['name'] = get_string('required');
        }
        self::check_item($errors, 'academicunitid', $data, catalog_service::TYPE_ACADEMICUNIT, $keep['academicunitid'] ?? [], true);

        if ($type === self::TYPE_PROGRAM) {
            $snies = trim((string) ($data['snies'] ?? ''));
            if (!preg_match('/^[0-9]{1,20}$/', $snies)) {
                $errors['snies'] = get_string('error:sniesformat', 'local_syllabus');
            } else if (self::snies_taken($snies, $unit ? (int) $unit->id : 0)) {
                // One SNIES per programme and one programme per SNIES (D-022, CA-PRO-01.3).
                $errors['snies'] = get_string('error:sniesused', 'local_syllabus');
            } else if ($unit && $snies !== (string) $unit->snies) {
                // Correcting a SNIES in use: only with a reason and before any approved plan (QN-PRO-3, Q-44).
                if (trim((string) ($data['reason'] ?? '')) === '') {
                    $errors['reason'] = get_string('error:sniesreason', 'local_syllabus');
                } else if (self::has_approved_plan((int) $unit->id)) {
                    $errors['snies'] = get_string('error:sniesapprovedplan', 'local_syllabus');
                }
            }
            $typeitems = catalog_service::TYPE_PROGRAMTYPE;
            self::check_item($errors, 'programtypeid', $data, $typeitems, $keep['programtypeid'] ?? [], true);
            self::check_offers($errors, $data['offers'] ?? [], $keep['offers'] ?? []);
        }
        if ($type !== self::TYPE_DEPARTMENT) {
            // Programmes and continuing programmes have exactly one of the five campuses (D-055, CA-PRO-16.7).
            self::check_item($errors, 'adminplaceid', $data, catalog_service::TYPE_PLACE, $keep['adminplaceid'] ?? [], true);
        }
        if ($type === self::TYPE_CONTINUING) {
            $category = catalog_service::TYPE_CONTINUINGCATEGORY;
            self::check_item($errors, 'continuingcategoryid', $data, $category, $keep['continuingcategoryid'] ?? [], false);
        }

        $code = trim((string) ($data['code'] ?? ''));
        if ($code !== '' && $unit === null) {
            $error = code_generator::validate_manual($code);
            if ($error !== null) {
                $errors['code'] = $error;
            }
        }
        return $errors;
    }

    /**
     * Creates a unit with its code (HU-PRO-01, 02, 03, 16).
     *
     * @param int $userid Curriculum manager.
     * @param string $type Unit type.
     * @param array $data Fields described in validate().
     * @return int Unit id.
     */
    public static function create(int $userid, string $type, array $data): int {
        global $DB;
        self::require_type($type);
        $decision = permission_service::require_access($userid, action::UNIT_CREATE, target::new_unit($type));
        $manual = trim((string) ($data['code'] ?? ''));
        if ($manual !== '') {
            permission_service::require_access($userid, action::UNIT_CODE_ASSIGN, target::new_unit($type));
        }
        validation_exception::throw_if(self::validate($type, $data));

        $unitid = code_generator::with_lock(function () use ($DB, $userid, $type, $data, $manual, $decision): int {
            // Everything is checked again under the lock, which every write of units and catalogues takes: a
            // code, a SNIES or a catalogue element may have changed since the first validation (D-022).
            validation_exception::throw_if(self::validate($type, $data));
            $code = $manual !== '' ? $manual : code_generator::next_automatic();
            $now = institutional_clock::now();
            $record = self::clean($type, $data) + [
                'unittype' => $type,
                'code' => $code,
                'lastsubjectseq' => 0,
                'status' => self::ACTIVE,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ];
            $transaction = $DB->start_delegated_transaction();
            $unitid = (int) $DB->insert_record(self::TABLE, (object) $record);
            if ($type === self::TYPE_PROGRAM) {
                self::save_offers($unitid, $data['offers']);
            }
            recorder::record(target::UNIT, $unitid, $unitid, 'unit_create', $userid, $decision->capacity, [
                'unittype' => $type,
                'code' => $code,
                'manualcode' => $manual !== '',
                'data' => self::snapshot($unitid),
            ]);
            $transaction->allow_commit();
            return $unitid;
        });

        \local_syllabus\event\unit_created::create_from_unit($DB->get_record(self::TABLE, ['id' => $unitid]), $userid)->trigger();
        return $unitid;
    }

    /**
     * Updates the data of an active unit; the history keeps the old and new values (HU-PRO-04).
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit id.
     * @param array $data Fields described in validate().
     */
    public static function update(int $userid, int $unitid, array $data): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $unitid, $data): void {
            // Read, validated and written under the lock: the unit may have changed since the form was shown.
            $decision = permission_service::require_access($userid, action::UNIT_MANAGE, target::unit($unitid));
            $unit = $DB->get_record(self::TABLE, ['id' => $unitid], '*', MUST_EXIST);
            if (!self::is_blank($data['code'] ?? null) && (string) $data['code'] !== (string) $unit->code) {
                // The code is permanent: subject codes derive from it (RN-PRO-04).
                throw new \moodle_exception('error:codepermanent', 'local_syllabus');
            }
            validation_exception::throw_if(self::validate($unit->unittype, $data, $unit));

            $before = self::snapshot($unitid);
            $new = self::clean($unit->unittype, $data);
            $offerschanged = false;
            if ($unit->unittype === self::TYPE_PROGRAM) {
                $offerschanged = self::normalise_offers($data['offers']) !== $before['offers'];
            }
            // Only the fields that really change are written: a stale value that was not edited is not restored.
            $changes = [];
            foreach ($new as $field => $value) {
                if ((string) $unit->$field !== (string) $value) {
                    $changes[$field] = ['old' => $unit->$field, 'new' => $value];
                }
            }
            if ($offerschanged) {
                $changes['offers'] = ['old' => $before['offers'], 'new' => self::normalise_offers($data['offers'])];
            }
            if (!$changes) {
                return;
            }
            $details = ['changes' => $changes];
            if (isset($changes['snies'])) {
                $details['reason'] = trim((string) $data['reason']);
            }

            $transaction = $DB->start_delegated_transaction();
            $record = ['id' => $unitid, 'timemodified' => institutional_clock::now(), 'usermodified' => $userid];
            foreach ($changes as $field => $change) {
                if ($field !== 'offers') {
                    $record[$field] = $change['new'];
                }
            }
            $DB->update_record(self::TABLE, (object) $record);
            if ($offerschanged) {
                self::delete_offers($unitid);
                self::save_offers($unitid, $data['offers']);
            }
            recorder::record(target::UNIT, $unitid, $unitid, 'unit_update', $userid, $decision->capacity, $details);
            $transaction->allow_commit();
            \local_syllabus\event\unit_updated::create_from_unit(
                $DB->get_record(self::TABLE, ['id' => $unitid]),
                $userid,
                array_keys($changes)
            )->trigger();
        });
    }

    /**
     * Archives an active unit: it stays readable, with its history, and becomes read only (HU-PRO-05).
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit id.
     * @param string $reason Optional reason.
     */
    public static function archive(int $userid, int $unitid, string $reason = ''): void {
        global $DB;
        code_generator::with_lock(function () use ($userid, $unitid, $reason): void {
            $decision = permission_service::require_access($userid, action::UNIT_MANAGE, target::unit($unitid));
            self::set_status($userid, $unitid, self::ARCHIVED, 'unit_archive', $reason, $decision);
        });
        \local_syllabus\event\unit_archived::create_from_unit($DB->get_record(self::TABLE, ['id' => $unitid]), $userid)->trigger();
    }

    /**
     * Reactivates an archived unit; the reason is required and recorded (CA-PRO-05.5).
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit id.
     * @param string $reason Reason.
     */
    public static function reactivate(int $userid, int $unitid, string $reason): void {
        global $DB;
        if (trim($reason) === '') {
            permission_service::require_access($userid, action::UNIT_REACTIVATE, target::unit($unitid));
            validation_exception::throw_if(['reason' => get_string('error:reasonrequired', 'local_syllabus')]);
        }
        code_generator::with_lock(function () use ($userid, $unitid, $reason): void {
            $decision = permission_service::require_access($userid, action::UNIT_REACTIVATE, target::unit($unitid));
            self::set_status($userid, $unitid, self::ACTIVE, 'unit_reactivate', $reason, $decision);
        });
        $record = $DB->get_record(self::TABLE, ['id' => $unitid]);
        \local_syllabus\event\unit_reactivated::create_from_unit($record, $userid)->trigger();
    }

    /**
     * Deletes a unit without dependencies and retires its code (CA-PRO-05.1, CA-PRO-05.2).
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit id.
     * @throws \moodle_exception If the unit has dependencies: it can only be archived.
     */
    public static function delete(int $userid, int $unitid): void {
        global $DB;
        $decision = permission_service::require_access($userid, action::UNIT_MANAGE, target::unit($unitid));
        self::require_no_dependencies($unitid);
        $unit = $DB->get_record(self::TABLE, ['id' => $unitid], '*', MUST_EXIST);
        $snapshot = self::snapshot($unitid);
        code_generator::with_lock(function () use ($DB, $unit, $userid, $decision, $snapshot): void {
            $transaction = $DB->start_delegated_transaction();
            // Checked again inside the transaction: a plan or an assignment may have arrived meanwhile.
            self::require_no_dependencies((int) $unit->id);
            self::delete_offers((int) $unit->id);
            $DB->delete_records(category_link::TABLE, ['unitid' => $unit->id]);
            $DB->delete_records(self::TABLE, ['id' => $unit->id]);
            code_generator::retire($unit->code, (int) $unit->id);
            recorder::record(target::UNIT, (int) $unit->id, (int) $unit->id, 'unit_delete', $userid, $decision->capacity, [
                'code' => $unit->code,
                'data' => $snapshot,
            ]);
            $transaction->allow_commit();
        });
        \local_syllabus\event\unit_deleted::create_from_unit($unit, $userid)->trigger();
    }

    /**
     * Throws if the unit has dependencies, listing them.
     *
     * @param int $unitid Unit id.
     * @throws \moodle_exception error:unithasdependencies.
     */
    private static function require_no_dependencies(int $unitid): void {
        $dependencies = self::dependencies($unitid);
        if ($dependencies) {
            $names = array_map(fn(string $key): string => get_string('dependency:' . $key, 'local_syllabus'), $dependencies);
            throw new \moodle_exception('error:unithasdependencies', 'local_syllabus', '', implode(', ', $names));
        }
    }

    /**
     * Dependencies that prevent deleting a unit (HU-PRO-05).
     *
     * Plans, subjects, assignments, referents and RAP, qualified registrations, requests, decisions and any
     * history entry other than its own creation and the denied attempts on it.
     *
     * @param int $unitid Unit id.
     * @return string[] Keys of the dependencies found, for the strings dependency:*.
     */
    public static function dependencies(int $unitid): array {
        global $DB;
        $checks = [
            'plans' => ['local_syllabus_plan', 'unitid = :id'],
            'subjects' => ['local_syllabus_subject', 'unitid = :id'],
            'assignments' => ['local_syllabus_assignment', 'unitid = :id'],
            'outcomes' => ['local_syllabus_outcome', 'unitid = :id'],
            'registrations' => ['local_syllabus_registration', 'unitid = :id'],
            'requests' => ['local_syllabus_request', 'unitid = :id'],
            'subjectrequests' => ['local_syllabus_subject_request', 'requnitid = :id OR depunitid = :id2'],
            'decisions' => ['local_syllabus_decision', 'unitid = :id'],
        ];
        $found = [];
        foreach ($checks as $key => [$table, $select]) {
            if ($DB->record_exists_select($table, $select, ['id' => $unitid, 'id2' => $unitid])) {
                $found[] = $key;
            }
        }
        $unit = $DB->get_record(self::TABLE, ['id' => $unitid], 'id, graduateprofile, purpose, curriculardoc');
        if (
            $unit && (!self::is_blank($unit->graduateprofile) || !self::is_blank($unit->purpose)
                || !self::is_blank($unit->curriculardoc))
        ) {
            $found[] = 'referents';
        }
        [$insql, $params] = $DB->get_in_or_equal(['unit_create', permission_service::HISTORY_DENIED], SQL_PARAMS_NAMED, 'a', false);
        $params['unitid'] = $unitid;
        if ($DB->record_exists_select('local_syllabus_history', "unitid = :unitid AND action $insql", $params)) {
            $found[] = 'history';
        }
        return $found;
    }

    /**
     * Records or corrects the qualified registration of a programme, as a reference (HU-PRO-06).
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Programme id.
     * @param array $data Fields: resolution, resolutiondate, startdate, expirydate (timestamps or YYYY-MM-DD in the
     *                    institutional time zone), sniesstatus, degreetitle, notes.
     * @param int $registrationid Registration to correct, 0 to record a new one.
     * @return int Registration id.
     */
    public static function save_registration(int $userid, int $unitid, array $data, int $registrationid = 0): int {
        return code_generator::with_lock(function () use ($userid, $unitid, $data, $registrationid): int {
            global $DB;
            $target = target::unit($unitid);
            $decision = permission_service::require_access($userid, action::UNIT_MANAGE, $target);
            if ($target->unittype !== self::TYPE_PROGRAM) {
                validation_exception::throw_if(['resolution' => get_string('error:programonly', 'local_syllabus')]);
            }
            $old = null;
            if ($registrationid) {
                $old = $DB->get_record('local_syllabus_registration', ['id' => $registrationid, 'unitid' => $unitid]);
                if (!$old) {
                    permission_service::deny_not_found($userid, action::UNIT_MANAGE, 'registration', $registrationid, [
                        'unitid' => $unitid,
                    ]);
                }
            }
            validation_exception::throw_if(registration::validate($data));
            $record = registration::clean($data);

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            if ($old) {
                $changes = [];
                foreach ($record as $field => $value) {
                    if ((string) $old->$field !== (string) $value) {
                        $changes[$field] = ['old' => $old->$field, 'new' => $value];
                    }
                }
                if (isset($changes['expirydate'])) {
                    // A new end of the validity is a new alert: the notices already sent for the old end are forgotten.
                    registration_alert::forget($registrationid);
                }
                if ($changes) {
                    $DB->update_record('local_syllabus_registration', (object) ($record + [
                        'id' => $registrationid,
                        'timemodified' => $now,
                        'usermodified' => $userid,
                    ]));
                    recorder::record(target::UNIT, $unitid, $unitid, 'registration_update', $userid, $decision->capacity, [
                        'registrationid' => $registrationid,
                        'changes' => $changes,
                    ]);
                }
            } else {
                $registrationid = (int) $DB->insert_record('local_syllabus_registration', (object) ($record + [
                    'unitid' => $unitid,
                    'timecreated' => $now,
                    'timemodified' => $now,
                    'usermodified' => $userid,
                ]));
                recorder::record(target::UNIT, $unitid, $unitid, 'registration_create', $userid, $decision->capacity, [
                    'registrationid' => $registrationid,
                    'data' => $record,
                ]);
            }
            $transaction->allow_commit();
            return $registrationid;
        });
    }

    /**
     * Units the user may consult (action::UNIT_VIEW), ordered by code.
     *
     * An institutional capacity sees every unit; otherwise only the units where the user holds an
     * assignment are candidates, so that the evaluation does not run over the whole institution. Each
     * candidate is still decided by the permission service (validity, scope and state).
     *
     * @param int $userid User.
     * @param int $limit Stop after this many visible units (0 = all).
     * @return \stdClass[] Unit records keyed by id: id, unittype, code, name, status, adminplaceid.
     */
    public static function visible_units(int $userid, int $limit = 0): array {
        global $DB;
        $fields = 'id, unittype, code, name, status, adminplaceid';
        if (permission_service::check_for_display($userid, action::UNIT_VIEW, target::new_unit(self::TYPE_PROGRAM))->allowed) {
            return $DB->get_records(self::TABLE, null, 'code ASC', $fields, 0, $limit);
        }
        $sql = "SELECT u.id, u.unittype, u.code, u.name, u.status, u.adminplaceid
                  FROM {" . self::TABLE . "} u
                 WHERE u.id IN (SELECT a.unitid FROM {local_syllabus_assignment} a WHERE a.userid = :userid)
              ORDER BY u.code ASC";
        $visible = [];
        foreach ($DB->get_records_sql($sql, ['userid' => $userid]) as $unit) {
            $status = (int) $unit->status === self::ACTIVE ? target::STATUS_ACTIVE : target::STATUS_ARCHIVED;
            $probe = new target(target::UNIT, (int) $unit->id, (int) $unit->id, $unit->unittype, 0, 0, $status);
            if (permission_service::check_for_display($userid, action::UNIT_VIEW, $probe)->allowed) {
                $visible[$unit->id] = $unit;
                if ($limit && count($visible) >= $limit) {
                    break;
                }
            }
        }
        return $visible;
    }

    /**
     * Data of a unit for its record: catalogue names with their archived mark and the offer.
     *
     * Pages call permission_service with action::UNIT_VIEW before.
     *
     * @param int $unitid Unit id.
     * @return array{unit: \stdClass, academicunit: ?\stdClass, programtype: ?\stdClass, adminplace: ?\stdClass,
     *               continuingcategory: ?\stdClass, level: ?string, offers: array, places: array,
     *               registrations: \stdClass[]}
     */
    public static function describe(int $unitid): array {
        global $DB;
        $unit = $DB->get_record(self::TABLE, ['id' => $unitid], '*', MUST_EXIST);
        $kept = self::referenced_items($unit);
        $ids = array_values(array_unique(array_merge(
            $kept['academicunitid'],
            $kept['programtypeid'],
            $kept['adminplaceid'],
            $kept['continuingcategoryid'],
            $kept['offermodality'],
            $kept['offerplace']
        )));
        $ids = array_values(array_filter($ids));
        $fields = 'id, catalogtype, code, name, status, derivedlevel';
        $items = $ids ? $DB->get_records_list('local_syllabus_catalog_item', 'id', $ids, '', $fields) : [];
        $item = fn(int $id): ?\stdClass => $items[$id] ?? null;

        $offers = [];
        $places = [];
        foreach (self::load_offers($unitid) as $offer) {
            $offers[] = [
                'modality' => $item($offer['modalityid']),
                'place' => $offer['placeid'] ? $item($offer['placeid']) : null,
                'components' => array_values(array_filter(array_map($item, $offer['components']))),
            ];
            if ($offer['placeid']) {
                $places[$offer['placeid']] = $item($offer['placeid']);
            }
        }
        $programtype = $item((int) $unit->programtypeid);
        return [
            'unit' => $unit,
            'academicunit' => $item((int) $unit->academicunitid),
            'programtype' => $programtype,
            'adminplace' => $item((int) $unit->adminplaceid),
            'continuingcategory' => $item((int) $unit->continuingcategoryid),
            'level' => $programtype->derivedlevel ?? null,
            'offers' => $offers,
            'places' => array_values(array_filter($places)),
            'registrations' => array_values($DB->get_records(
                'local_syllabus_registration',
                ['unitid' => $unitid],
                'expirydate DESC, id DESC'
            )),
        ];
    }

    /**
     * Offers of a programme: modality, place (0 if none) and the components of a hybrid modality.
     *
     * @param int $unitid Programme id.
     * @return array<int, array{modalityid: int, placeid: int, components: int[]}> Sorted list.
     */
    public static function load_offers(int $unitid): array {
        global $DB;
        $offers = $DB->get_records('local_syllabus_unit_offer', ['unitid' => $unitid], 'id', 'id, modalityid, placeid');
        if (!$offers) {
            return [];
        }
        $components = $DB->get_records_list(
            'local_syllabus_unit_offer_component',
            'offerid',
            array_keys($offers),
            'id',
            'id, offerid, modalityid'
        );
        $list = [];
        foreach ($offers as $offer) {
            $list[$offer->id] = ['modalityid' => (int) $offer->modalityid, 'placeid' => (int) $offer->placeid, 'components' => []];
        }
        foreach ($components as $component) {
            $list[$component->offerid]['components'][] = (int) $component->modalityid;
        }
        return self::normalise_offers(array_values($list));
    }

    /**
     * Sorts offers and their components so that two lists can be compared.
     *
     * @param array $offers Offers as arrays or objects with modalityid, placeid and components.
     * @return array<int, array{modalityid: int, placeid: int, components: int[]}>
     */
    public static function normalise_offers(array $offers): array {
        $list = [];
        foreach ($offers as $offer) {
            $offer = (array) $offer;
            $components = array_values(array_unique(array_map('intval', (array) ($offer['components'] ?? []))));
            sort($components);
            $list[] = [
                'modalityid' => (int) ($offer['modalityid'] ?? 0),
                'placeid' => (int) ($offer['placeid'] ?? 0),
                'components' => $components,
            ];
        }
        usort($list, fn(array $a, array $b): int => [$a['modalityid'], $a['placeid']] <=> [$b['modalityid'], $b['placeid']]);
        return $list;
    }

    /**
     * Whether a unit type is valid.
     *
     * @param string $type Unit type.
     * @throws \coding_exception If it is unknown.
     */
    public static function require_type(string $type): void {
        if (!in_array($type, self::TYPES, true)) {
            throw new \coding_exception('Unknown unit type: ' . $type);
        }
    }

    /**
     * Archives or reactivates a unit.
     *
     * @param int $userid Curriculum manager.
     * @param int $unitid Unit id.
     * @param int $status New state.
     * @param string $historyaction Action recorded.
     * @param string $reason Reason.
     * @param decision $decision Allowed decision.
     */
    private static function set_status(
        int $userid,
        int $unitid,
        int $status,
        string $historyaction,
        string $reason,
        decision $decision
    ): void {
        global $DB;
        $transaction = $DB->start_delegated_transaction();
        $DB->update_record(self::TABLE, (object) [
            'id' => $unitid,
            'status' => $status,
            'timemodified' => institutional_clock::now(),
            'usermodified' => $userid,
        ]);
        recorder::record(target::UNIT, $unitid, $unitid, $historyaction, $userid, $decision->capacity, array_filter([
            'reason' => trim($reason),
        ]));
        $transaction->allow_commit();
    }

    /**
     * Validates the offers of a programme: modality, place and the components of a hybrid modality.
     *
     * @param array $errors Errors, completed in place.
     * @param mixed $offers Offers sent.
     * @param array $keep Offers the unit already has, by modality-place key: the archived elements an offer keeps are
     *                    kept only for that same offer (CA-PRO-04.2).
     */
    private static function check_offers(array &$errors, mixed $offers, array $keep): void {
        $offers = is_array($offers) ? self::normalise_offers($offers) : [];
        if (!$offers) {
            $errors['offers'] = get_string('error:offersrequired', 'local_syllabus');
            return;
        }
        if (count($offers) > self::MAX_OFFERS) {
            $errors['offers'] = get_string('error:toomanyoffers', 'local_syllabus', self::MAX_OFFERS);
            return;
        }
        $seen = [];
        foreach ($offers as $offer) {
            $key = $offer['modalityid'] . '-' . $offer['placeid'];
            $kept = $keep[$key] ?? ['modalityid' => 0, 'placeid' => 0, 'components' => []];
            $modality = self::item_if_usable($offer['modalityid'], catalog_service::TYPE_MODALITY, [$kept['modalityid']]);
            if (!$modality) {
                $errors['offers'] = get_string('error:catalogitem', 'local_syllabus');
                return;
            }
            if (isset($seen[$key])) {
                $errors['offers'] = get_string('error:offerduplicate', 'local_syllabus');
                return;
            }
            $seen[$key] = true;
            if ($offer['placeid'] === 0) {
                // Only the virtual modality may have no physical place of development (CA-PRO-01.5).
                if ($modality->code !== catalog_service::MODALITY_VIRTUAL) {
                    $errors['offers'] = get_string('error:offerplacerequired', 'local_syllabus', s($modality->name));
                    return;
                }
            } else if (!self::item_if_usable($offer['placeid'], catalog_service::TYPE_PLACE, [$kept['placeid']])) {
                $errors['offers'] = get_string('error:catalogitem', 'local_syllabus');
                return;
            }
            if ($modality->code === catalog_service::MODALITY_HYBRID) {
                // A hybrid modality records which modalities it combines (D-069, CA-PRO-07.8).
                if (count($offer['components']) < 2) {
                    $errors['offers'] = get_string('error:hybridcomponents', 'local_syllabus');
                    return;
                }
                $virtual = false;
                foreach ($offer['components'] as $componentid) {
                    $component = self::item_if_usable($componentid, catalog_service::TYPE_MODALITY, $kept['components']);
                    if (!$component || $component->code === catalog_service::MODALITY_HYBRID) {
                        $errors['offers'] = get_string('error:hybridcomponents', 'local_syllabus');
                        return;
                    }
                    $virtual = $virtual || $component->code === catalog_service::MODALITY_VIRTUAL;
                }
                if (!$virtual) {
                    // The hybrid modality combines a virtual component with another one (Decreto 1075/2015, art.
                    // 2.5.3.2.2.5, as cited by the Codex review; approved by Alejandro, 29 nov 2026).
                    $errors['offers'] = get_string('error:hybridvirtual', 'local_syllabus');
                    return;
                }
            } else if ($offer['components']) {
                $errors['offers'] = get_string('error:componentsonlyhybrid', 'local_syllabus');
                return;
            }
        }
    }

    /**
     * Checks a catalogue reference: selectable now, or already referenced by the unit (CA-PRO-04.2).
     *
     * @param array $errors Errors, completed in place.
     * @param string $field Field.
     * @param array $data Data sent.
     * @param string $type Catalogue type.
     * @param int[] $keep Catalogue ids the unit already references.
     * @param bool $required Whether the field is required.
     */
    private static function check_item(
        array &$errors,
        string $field,
        array $data,
        string $type,
        array $keep,
        bool $required
    ): void {
        if (isset($errors[$field])) {
            return;
        }
        $id = (int) ($data[$field] ?? 0);
        if ($id === 0) {
            if ($required) {
                $errors[$field] = get_string('required');
            }
            return;
        }
        if (!self::item_if_usable($id, $type, $keep)) {
            $errors[$field] = get_string('error:catalogitem', 'local_syllabus');
        }
    }

    /**
     * A catalogue element of a type if it is selectable or already referenced by the unit.
     *
     * @param int $id Element id.
     * @param string $type Catalogue type.
     * @param int[] $keep Catalogue ids the unit already references.
     * @return \stdClass|null
     */
    private static function item_if_usable(int $id, string $type, array $keep): ?\stdClass {
        global $DB;
        if ($id <= 0) {
            return null;
        }
        $fields = 'id, code, name, status, verification';
        $item = $DB->get_record('local_syllabus_catalog_item', ['id' => $id, 'catalogtype' => $type], $fields);
        if (!$item) {
            return null;
        }
        $selectable = (int) $item->status === catalog_service::ACTIVE && (int) $item->verification === catalog_service::VERIFIED;
        return $selectable || in_array($id, $keep, true) ? $item : null;
    }

    /**
     * Catalogue elements that a unit already references, by field.
     *
     * An archived element stays valid only where it already was: the same field, or the same offer. It cannot be
     * chosen for another field or another offer (CA-PRO-01.7, CA-PRO-04.2).
     *
     * @param \stdClass $unit Unit.
     * @return array Ids by field (academicunitid, programtypeid, adminplaceid, continuingcategoryid); 'offers' by
     *               modality-place key with modalityid, placeid and components; offermodality and offerplace list
     *               every id the offers use, to show them in the selectors.
     */
    public static function referenced_items(\stdClass $unit): array {
        $keep = [];
        foreach (['academicunitid', 'programtypeid', 'adminplaceid', 'continuingcategoryid'] as $field) {
            $keep[$field] = $unit->$field ? [(int) $unit->$field] : [];
        }
        $keep['offers'] = [];
        $keep['offermodality'] = [];
        $keep['offerplace'] = [];
        foreach (self::load_offers((int) $unit->id) as $offer) {
            $keep['offers'][$offer['modalityid'] . '-' . $offer['placeid']] = $offer;
            $keep['offermodality'] = array_merge($keep['offermodality'], [$offer['modalityid']], $offer['components']);
            $keep['offerplace'][] = $offer['placeid'];
        }
        return $keep;
    }

    /**
     * Scalar fields of a unit, by type; fields of other types are cleared (D-042).
     *
     * @param string $type Unit type.
     * @param array $data Data sent, already validated.
     * @return array
     */
    private static function clean(string $type, array $data): array {
        $record = [
            'name' => trim((string) $data['name']),
            'academicunitid' => (int) $data['academicunitid'],
            'snies' => null,
            'programtypeid' => 0,
            'adminplaceid' => 0,
            'continuingcategoryid' => 0,
            'description' => null,
        ];
        foreach (self::FIELDS[$type] as $field) {
            $value = $data[$field] ?? null;
            $record[$field] = match ($field) {
                'name' => trim((string) $value),
                'snies' => trim((string) $value),
                'description' => self::is_blank($value) ? null : trim((string) $value),
                default => (int) $value,
            };
        }
        return $record;
    }

    /**
     * Inserts the offers of a programme.
     *
     * @param int $unitid Programme id.
     * @param array $offers Offers already validated.
     */
    private static function save_offers(int $unitid, array $offers): void {
        global $DB;
        $now = institutional_clock::now();
        foreach (self::normalise_offers($offers) as $offer) {
            $offerid = $DB->insert_record('local_syllabus_unit_offer', (object) [
                'unitid' => $unitid,
                'modalityid' => $offer['modalityid'],
                'placeid' => $offer['placeid'],
                'timecreated' => $now,
            ]);
            foreach ($offer['components'] as $modalityid) {
                $DB->insert_record('local_syllabus_unit_offer_component', (object) [
                    'offerid' => $offerid,
                    'modalityid' => $modalityid,
                    'timecreated' => $now,
                ]);
            }
        }
    }

    /**
     * Deletes the offers of a programme and their components.
     *
     * @param int $unitid Programme id.
     */
    private static function delete_offers(int $unitid): void {
        global $DB;
        $offerids = $DB->get_fieldset_select('local_syllabus_unit_offer', 'id', 'unitid = :unitid', ['unitid' => $unitid]);
        if ($offerids) {
            $DB->delete_records_list('local_syllabus_unit_offer_component', 'offerid', $offerids);
            $DB->delete_records('local_syllabus_unit_offer', ['unitid' => $unitid]);
        }
    }

    /**
     * Snapshot of a unit for the history.
     *
     * @param int $unitid Unit id.
     * @return array
     */
    private static function snapshot(int $unitid): array {
        global $DB;
        $unit = $DB->get_record(self::TABLE, ['id' => $unitid], 'name, academicunitid, snies, programtypeid, adminplaceid,
            continuingcategoryid, description, status');
        return (array) $unit + ['offers' => self::load_offers($unitid)];
    }

    /**
     * Whether another programme has the SNIES (D-022).
     *
     * @param string $snies SNIES.
     * @param int $exceptid Unit being edited.
     * @return bool
     */
    private static function snies_taken(string $snies, int $exceptid): bool {
        global $DB;
        return $DB->record_exists_select(self::TABLE, 'snies = :snies AND id <> :id', ['snies' => $snies, 'id' => $exceptid]);
    }

    /**
     * Whether a programme has an approved plan revision.
     *
     * @param int $unitid Programme id.
     * @return bool
     */
    private static function has_approved_plan(int $unitid): bool {
        global $DB;
        $sql = "SELECT 1
                  FROM {local_syllabus_plan_rev} r
                  JOIN {local_syllabus_plan} p ON p.id = r.planid
                 WHERE p.unitid = :unitid AND r.status IN ('approved', 'superseded')";
        return $DB->record_exists_sql($sql, ['unitid' => $unitid]);
    }

    /**
     * Whether a value is empty: null, blank text, 0 or an empty list.
     *
     * @param mixed $value Value.
     * @return bool
     */
    private static function is_blank(mixed $value): bool {
        if (is_array($value)) {
            return $value === [];
        }
        return $value === null || trim((string) $value) === '' || (string) $value === '0';
    }
}
