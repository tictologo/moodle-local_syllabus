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
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\referent\referent_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\unit\unit_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\hasher;

/**
 * Syllabus of a subject and its working revision: creation and sections of single value (HU-CAR-01, 02, 03, 06, 17;
 * HU-EVA-01).
 *
 * The syllabus belongs to the identity of the subject, never to a plan (RN-CAR-01, RN-CAR-04). It is created with its
 * first working revision in draft, identified provisionally as «<code>A r1». The editor has 12 sections in four groups
 * (contracts §03); each one is saved on its own and a draft is always saved, even with blocking errors (RN-CAR-45):
 * the validator lists them (validator). Credits and hours are read from the identity of the subject and never written
 * here (RN-CAR-02, D-011). Only a revision in draft changes: pending, current and historic ones are fixed (RN-CAR-38).
 *
 * Every write runs under the lock of the decision engine (code_generator::with_lock, ADR-005), so that a submission
 * (S8) never fingerprints a content that is changing.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syllabus_service {
    /** @var string Table of syllabi. */
    public const TABLE = 'local_syllabus_syllabus';

    /** @var string Table of revisions. */
    public const REVISIONS = 'local_syllabus_syllabus_rev';

    /** @var string Entity type of a revision in the history. */
    public const ENTITY = 'syllabus_rev';

    /** @var int Format of the fingerprint of a new submission (2: with the fixed identity, review of Codex S9-S10). */
    public const HASH_FORMAT = 2;

    /** @var string Status of a working revision. */
    public const DRAFT = 'draft';

    /** @var string Status of a submitted revision: its content is fixed (RN-APR-10). */
    public const PENDING = 'pending';

    /** @var string Status of the approved revision that rules. */
    public const CURRENT = 'current';

    /** @var string Status of an approved revision replaced by another. */
    public const HISTORIC = 'historic';

    /** @var string Curricular version of the first revision (D-018). */
    public const FIRST_LETTER = 'A';

    /** @var string Classification of a new revision without change of academic meaning (D-024). */
    public const FORMAL = 'formal';

    /** @var string Classification of a new revision that changes the academic meaning (RN-CAR-53). */
    public const SUBSTANTIVE = 'substantive';

    /**
     * Sections of the editor in their groups and order (contracts §03, CA-CAR-01.2).
     *
     * @var array<string, array<int, string>>
     */
    public const GROUPS = [
        'identification' => [1 => 'identification'],
        'purposes' => [2 => 'justification', 3 => 'objectives', 4 => 'competences', 5 => 'outcomes'],
        'contents' => [6 => 'topics', 7 => 'methodology', 8 => 'evaluation', 9 => 'bibliography'],
        'review' => [10 => 'alignment', 11 => 'history', 12 => 'consolidated'],
    ];

    /**
     * Fields of single value that each section writes. Section 1 writes only the breakdown of direct accompaniment of
     * a virtual subject (D-058); credits and hours of the identity are never among them (CA-CAR-02.2).
     *
     * @var array<int, string[]>
     */
    public const SECTION_FIELDS = [
        1 => ['hourssync', 'hoursasync'],
        2 => ['justification'],
        7 => ['methodology', 'specialconditions', 'nospecialcond'],
        8 => ['evalhorizon'],
    ];

    /** @var int Longest text of a section, in characters (bounded input). */
    public const MAX_TEXT = 20000;

    /**
     * Sections in their order, numbered from 1 to 12.
     *
     * @return array<int, string> Key of each section by number.
     */
    public static function sections(): array {
        $sections = [];
        foreach (self::GROUPS as $members) {
            $sections += $members;
        }
        return $sections;
    }

    /**
     * Group of a section.
     *
     * @param int $section Number from 1 to 12.
     * @return string
     */
    public static function group_of(int $section): string {
        foreach (self::GROUPS as $group => $members) {
            if (isset($members[$section])) {
                return $group;
            }
        }
        throw new \coding_exception('Unknown section of the syllabus: ' . $section);
    }

    /**
     * Creates the syllabus of a subject from scratch, with its first working revision in draft (CA-CAR-01.1).
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $subjectid Subject.
     * @return int Id of the working revision.
     * @throws access_denied_exception If the subject is missing or the user may not create its syllabus.
     * @throws validation_exception If the subject already has a syllabus (CA-CAR-01.5).
     */
    public static function create(int $userid, int $subjectid): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $subjectid): int {
            $target = permission_service::require_access_by_id($userid, action::SYLLABUS_CREATE, target::SUBJECT, $subjectid);
            $decision = permission_service::require_access($userid, action::SYLLABUS_CREATE, $target);
            if ($DB->record_exists(self::TABLE, ['subjectid' => $subjectid])) {
                // One syllabus per subject; a new revision is opened from the current one (HU-CAR-12, S8).
                throw new validation_exception(['subjectid' => get_string('error:syllabusexists', 'local_syllabus')]);
            }
            $subject = subject_service::get($subjectid);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $syllabusid = (int) $DB->insert_record(self::TABLE, (object) [
                'subjectid' => $subjectid,
                'currentrevid' => 0,
                'copiedfromrevid' => 0,
                'timecreated' => $now,
            ]);
            $revid = (int) $DB->insert_record(self::REVISIONS, (object) [
                'syllabusid' => $syllabusid,
                'letter' => self::FIRST_LETTER,
                'revnum' => 1,
                'status' => self::DRAFT,
                'classification' => 'initial',
                'nospecialcond' => 0,
                'baserevid' => 0,
                'hashversion' => hasher::VERSION,
                'lockversion' => 0,
                'timeapproved' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            $label = self::label((object) ['letter' => self::FIRST_LETTER, 'revnum' => 1], $subject->code);
            recorder::record(self::ENTITY, $revid, $target->unitid, 'syllabus_create', $userid, $decision->capacity, [
                'subjectid' => $subjectid,
                'code' => $subject->code,
                'revision' => $label,
            ] + $decision->history_details());
            \local_syllabus\event\syllabus_revision_created::create([
                'context' => \core\context\system::instance(),
                'objectid' => $revid,
                'userid' => $userid,
                'other' => [
                    'syllabusid' => $syllabusid,
                    'subjectid' => $subjectid,
                    'unitid' => $target->unitid,
                    'code' => (string) $subject->code,
                    'letter' => self::FIRST_LETTER,
                    'revnum' => 1,
                ],
            ])->trigger();
            $transaction->allow_commit();
            return $revid;
        });
    }

    /**
     * Creates the syllabus of a subject as a copy of an approved revision of another syllabus that the user reads
     * (HU-CAR-14, D-026, QN-CAR-5).
     *
     * The new syllabus starts with its working revision A r1 in draft and records its origin. Its own components are
     * copied with new logical keys: justification, objectives, competences, topics, methodology, evaluation,
     * bibliography and their internal relations. The identification always comes from the target subject (CA-CAR-14.3),
     * so the breakdown of direct accompaniment is not copied. A RAI or RAP that the target cannot select (a RAP of
     * another programme, or one no longer approved) is left out with its relations and listed in the answer (QN-CAR-5).
     * The copy never makes a subject common nor links it to the source (CA-CAR-14.4).
     *
     * @param int $userid Academic lead of the unit of the target subject.
     * @param int $subjectid Target subject, without syllabus.
     * @param int $sourcerevid Approved revision (current or historic) of the source syllabus.
     * @return array{revid: int, omitted: string[]} New working revision and codes of the outcomes left out.
     * @throws access_denied_exception If the user may not create the syllabus or read the source (CA-CAR-14.6).
     * @throws validation_exception If the target has a syllabus or the source is not approved (CA-CAR-14.7).
     */
    public static function copy_from(int $userid, int $subjectid, int $sourcerevid): array {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $subjectid, $sourcerevid): array {
            $target = permission_service::require_access_by_id($userid, action::SYLLABUS_COPY, target::SUBJECT, $subjectid);
            $decision = permission_service::require_access($userid, action::SYLLABUS_COPY, $target);
            self::require_view($userid, $sourcerevid);
            $source = self::get_revision($sourcerevid);
            if (!in_array($source->status, [self::CURRENT, self::HISTORIC], true)) {
                // Only an approved revision is a source (QN-CAR-5).
                throw new validation_exception(['sourcerevid' => get_string('error:syllabuscopysource', 'local_syllabus')]);
            }
            if ($DB->record_exists(self::TABLE, ['subjectid' => $subjectid])) {
                throw new validation_exception(['subjectid' => get_string('error:syllabusexists', 'local_syllabus')]);
            }
            $subject = subject_service::get($subjectid);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $syllabusid = (int) $DB->insert_record(self::TABLE, (object) [
                'subjectid' => $subjectid,
                'currentrevid' => 0,
                'copiedfromrevid' => $sourcerevid,
                'timecreated' => $now,
            ]);
            $revid = (int) $DB->insert_record(self::REVISIONS, (object) [
                'syllabusid' => $syllabusid,
                'letter' => self::FIRST_LETTER,
                'revnum' => 1,
                'status' => self::DRAFT,
                'classification' => 'initial',
                'justification' => $source->justification,
                'methodology' => $source->methodology,
                'specialconditions' => $source->specialconditions,
                'nospecialcond' => (int) $source->nospecialcond,
                'evalhorizon' => $source->evalhorizon,
                'baserevid' => 0,
                'hashversion' => hasher::VERSION,
                'lockversion' => 0,
                'timeapproved' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            $selectable = item_service::selectable_outcomes((object) [
                'unitid' => $target->unitid,
                'unittype' => $target->unittype,
            ]);
            $omitted = self::copy_components_from($sourcerevid, $revid, $now, $selectable);
            $label = self::label((object) ['letter' => self::FIRST_LETTER, 'revnum' => 1], $subject->code);
            recorder::record(self::ENTITY, $revid, $target->unitid, 'syllabus_copy', $userid, $decision->capacity, [
                'subjectid' => $subjectid,
                'code' => $subject->code,
                'revision' => $label,
                'source' => self::label($source, (string) $source->code),
                'sourcerevid' => $sourcerevid,
                'omitted' => implode(', ', $omitted),
            ] + $decision->history_details());
            \local_syllabus\event\syllabus_revision_created::create([
                'context' => \core\context\system::instance(),
                'objectid' => $revid,
                'userid' => $userid,
                'other' => [
                    'syllabusid' => $syllabusid,
                    'subjectid' => $subjectid,
                    'unitid' => $target->unitid,
                    'code' => (string) $subject->code,
                    'letter' => self::FIRST_LETTER,
                    'revnum' => 1,
                ],
            ])->trigger();
            $transaction->allow_commit();
            return ['revid' => $revid, 'omitted' => $omitted];
        });
    }

    /**
     * Approved revisions of other syllabi that the user may take as the source of a copy, by subject code.
     *
     * @param int $userid User who copies.
     * @param int $subjectid Target subject, left out.
     * @return array<int, string> Labels keyed by revision id.
     */
    public static function copy_sources(int $userid, int $subjectid): array {
        global $DB;
        // The fields of the target come with the candidates: no revision is read again (Codex S16-S19, H9).
        $sql = "SELECT r.id, r.letter, r.revnum, r.status, s.code, s.name, s.id AS sourcesubjectid, s.unitid, u.unittype
                  FROM {local_syllabus_syllabus_rev} r
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                  JOIN {local_syllabus_subject} s ON s.id = y.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE r.status IN (:current, :historic) AND s.id <> :subjectid
              ORDER BY s.code, r.id DESC";
        $params = ['current' => self::CURRENT, 'historic' => self::HISTORIC, 'subjectid' => $subjectid];
        $options = [];
        // The cap applies to the revisions the user reads, never before the permission (a cap first could hide them all).
        // Each revision is evaluated on its own: a disciplinary reviewer reads only the revision of its delivery.
        $rows = $DB->get_recordset_sql($sql, $params);
        foreach ($rows as $row) {
            if (count($options) >= subject_service::MAX_LIST) {
                break;
            }
            // Approved revisions keep their state for reading, also of an archived unit or subject.
            $target = new target(
                target::SYLLABUS_REVISION,
                (int) $row->id,
                (int) $row->unitid,
                (string) $row->unittype,
                (int) $row->sourcesubjectid,
                0,
                (string) $row->status
            );
            if (permission_service::check_for_display($userid, action::SYLLABUS_VIEW, $target)->allowed) {
                $options[(int) $row->id] = self::label($row, (string) $row->code) . ' · ' . $row->name
                    . ($row->status === self::HISTORIC ? ' (' . get_string('syl:status:historic', 'local_syllabus') . ')' : '');
            }
        }
        $rows->close();
        return $options;
    }

    /**
     * Opens a working revision on the current one, with a reason and a classification (HU-CAR-12).
     *
     * A formal correction keeps the curricular version and adds one to the revision (10106B r1 → 10106B r2); a
     * substantive change opens the next curricular version (10106B r2 → 10106C r1, RN-CAR-38). The content of the
     * current revision is copied with the same logical keys; the inputs stay with the revision they were delivered for
     * (D-013). A syllabus has one working revision at most (CA-CAR-08.7, CA-CAR-12.9).
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $subjectid Subject.
     * @param string $classification formal or substantive.
     * @param string $reason Reason (required).
     * @return int New working revision.
     * @throws access_denied_exception If the user may not open it (CA-CAR-12.10).
     * @throws validation_exception If the reason, the classification or the state is not valid.
     */
    public static function open_revision(int $userid, int $subjectid, string $classification, string $reason): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $subjectid, $classification, $reason): int {
            $target = permission_service::require_access_by_id($userid, action::SYLLABUS_CREATE, target::SUBJECT, $subjectid);
            $decision = permission_service::require_access($userid, action::SYLLABUS_CREATE, $target);
            $reason = self::clean_reason($classification, $reason);
            $syllabus = self::for_subject($subjectid);
            if (!$syllabus || !(int) $syllabus->currentrevid) {
                throw new validation_exception(['status' => get_string('error:syllabusnocurrent', 'local_syllabus')]);
            }
            if (self::working_revision((int) $syllabus->id)) {
                throw new validation_exception(['status' => get_string('error:syllabusworking', 'local_syllabus')]);
            }
            $current = $DB->get_record(self::REVISIONS, ['id' => $syllabus->currentrevid], '*', MUST_EXIST);
            [$letter, $revnum] = self::identifier($current, $classification);
            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $copy = (array) $current;
            unset($copy['id']);
            $revid = (int) $DB->insert_record(self::REVISIONS, (object) array_merge($copy, [
                'letter' => $letter,
                'revnum' => $revnum,
                'status' => self::DRAFT,
                'classification' => $classification,
                'reason' => $reason,
                'baserevid' => (int) $current->id,
                'contenthash' => null,
                'hashversion' => hasher::VERSION,
                'lockversion' => 0,
                'timeapproved' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]));
            self::copy_components((int) $current->id, $revid, $now);
            $subject = subject_service::get($subjectid);
            $label = self::label((object) ['letter' => $letter, 'revnum' => $revnum], $subject->code);
            recorder::record(self::ENTITY, $revid, $target->unitid, 'syllabus_revise', $userid, $decision->capacity, [
                'base' => self::label($current, $subject->code),
                'revision' => $label,
                'classification' => $classification,
                'reason' => $reason,
            ] + $decision->history_details());
            \local_syllabus\event\syllabus_revision_created::create([
                'context' => \core\context\system::instance(),
                'objectid' => $revid,
                'userid' => $userid,
                'other' => [
                    'syllabusid' => (int) $syllabus->id,
                    'subjectid' => $subjectid,
                    'unitid' => $target->unitid,
                    'code' => (string) $subject->code,
                    'letter' => $letter,
                    'revnum' => $revnum,
                ],
            ])->trigger();
            $transaction->allow_commit();
            return $revid;
        });
    }

    /**
     * Changes the classification of a working revision before it is approved: the provisional identifier follows it
     * and the history keeps both classifications (CA-CAR-12.6).
     *
     * @param int $userid Academic lead of the owner unit.
     * @param int $revid Working revision in draft, opened on a current one.
     * @param string $classification formal or substantive.
     * @param string $reason Reason (required).
     * @throws access_denied_exception If the user may not reclassify it.
     * @throws validation_exception If the values or the state are not valid.
     */
    public static function reclassify(int $userid, int $revid, string $classification, string $reason): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $revid, $classification, $reason): void {
            $revision = self::get_revision($revid);
            $target = permission_service::require_access_by_id(
                $userid,
                action::SYLLABUS_CREATE,
                target::SUBJECT,
                (int) $revision->subjectid
            );
            $decision = permission_service::require_access($userid, action::SYLLABUS_CREATE, $target);
            $reason = self::clean_reason($classification, $reason);
            if ($revision->status !== self::DRAFT || !(int) $revision->baserevid) {
                throw new validation_exception(['status' => get_string('error:syllabusnotreclassified', 'local_syllabus')]);
            }
            $base = $DB->get_record(self::REVISIONS, ['id' => $revision->baserevid], '*', MUST_EXIST);
            [$letter, $revnum] = self::identifier($base, $classification);
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::REVISIONS, (object) [
                'id' => $revid,
                'letter' => $letter,
                'revnum' => $revnum,
                'classification' => $classification,
                'reason' => $reason,
            ]);
            self::touch($revid, $userid);
            recorder::record(
                self::ENTITY,
                $revid,
                (int) $revision->unitid,
                'syllabus_reclassify',
                $userid,
                $decision->capacity,
                [
                    'from' => $revision->classification,
                    'to' => $classification,
                    'revision' => self::label((object) ['letter' => $letter, 'revnum' => $revnum], $revision->code),
                    'reason' => $reason,
                ] + $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Order of two revisions in the curricular sequence: the curricular version first (A … Z, then AA … ZZ, D-018), then
     * the revision number. A plain comparison of strings would put AA before Z (Codex S15 H5).
     *
     * @param \stdClass $a Revision with letter and revnum.
     * @param \stdClass $b Revision with letter and revnum.
     * @return int Negative if a comes first, zero if they are the same, positive if a comes later.
     */
    public static function compare_revisions(\stdClass $a, \stdClass $b): int {
        $la = (string) $a->letter;
        $lb = (string) $b->letter;
        return [strlen($la), $la, (int) $a->revnum] <=> [strlen($lb), $lb, (int) $b->revnum];
    }

    /**
     * Next curricular version: A … Z, then AA, AB … AZ, BA … ZZ (D-018, CA-CAR-12.3); the Latin alphabet has no Ñ.
     *
     * @param string $letter Current curricular version.
     * @return string
     * @throws validation_exception After ZZ, which the field of two positions cannot follow (HU-CAR-12 E2).
     */
    public static function next_letter(string $letter): string {
        if (!preg_match('/^[A-Z]{1,2}$/', $letter)) {
            throw new \coding_exception('Invalid curricular version: ' . $letter);
        }
        if ($letter === 'ZZ') {
            throw new validation_exception(['classification' => get_string('error:syllabusletters', 'local_syllabus')]);
        }
        $value = 0;
        foreach (str_split($letter) as $char) {
            $value = $value * 26 + (ord($char) - 64);
        }
        $value++;
        $next = '';
        while ($value > 0) {
            $value--;
            $next = chr(65 + $value % 26) . $next;
            $value = intdiv($value, 26);
        }
        return $next;
    }

    /**
     * Working revision of a syllabus (draft or pending), if any.
     *
     * @param int $syllabusid Syllabus.
     * @return \stdClass|null
     */
    public static function working_revision(int $syllabusid): ?\stdClass {
        global $DB;
        [$insql, $params] = $DB->get_in_or_equal([self::DRAFT, self::PENDING], SQL_PARAMS_NAMED);
        $records = $DB->get_records_select(
            self::REVISIONS,
            "syllabusid = :syllabusid AND status {$insql}",
            ['syllabusid' => $syllabusid] + $params,
            'id DESC',
            '*',
            0,
            1
        );
        return $records ? reset($records) : null;
    }

    /**
     * Identifier that a classification gives on a base revision.
     *
     * @param \stdClass $base Base revision.
     * @param string $classification formal or substantive.
     * @return array{0: string, 1: int} Letter and revision.
     */
    private static function identifier(\stdClass $base, string $classification): array {
        if ($classification === self::FORMAL) {
            return [(string) $base->letter, (int) $base->revnum + 1];
        }
        return [self::next_letter((string) $base->letter), 1];
    }

    /**
     * Reason and classification of a new revision, validated on the server (CA-CAR-12.5).
     *
     * @param string $classification Classification.
     * @param string $reason Reason.
     * @return string Reason trimmed.
     * @throws validation_exception If one is missing or not valid.
     */
    private static function clean_reason(string $classification, string $reason): string {
        $errors = [];
        if (!in_array($classification, [self::FORMAL, self::SUBSTANTIVE], true)) {
            $errors['classification'] = get_string('required');
        }
        $reason = trim($reason);
        if ($reason === '') {
            $errors['reason'] = get_string('required');
        } else if (\core_text::strlen($reason) > self::MAX_TEXT) {
            $errors['reason'] = get_string('maximumchars', '', self::MAX_TEXT);
        }
        validation_exception::throw_if($errors);
        return $reason;
    }

    /**
     * Copies the components and relations of a revision to another, keeping their logical keys.
     *
     * @param int $fromrevid Source revision.
     * @param int $torevid Target revision.
     * @param int $now Instant.
     */
    private static function copy_components(int $fromrevid, int $torevid, int $now): void {
        global $DB;
        $map = [];
        $items = $DB->get_records(item_service::TABLE, ['revid' => $fromrevid], 'id');
        foreach ($items as $item) {
            $copy = clone $item;
            unset($copy->id);
            $copy->revid = $torevid;
            $copy->parentid = 0;
            $copy->timecreated = $now;
            $map[(int) $item->id] = (int) $DB->insert_record(item_service::TABLE, $copy);
        }
        foreach ($items as $item) {
            if ((int) $item->parentid) {
                $DB->set_field(item_service::TABLE, 'parentid', $map[(int) $item->parentid], ['id' => $map[(int) $item->id]]);
            }
        }
        foreach ($DB->get_records(item_service::RELATIONS, ['revid' => $fromrevid], 'id') as $rel) {
            $copy = clone $rel;
            unset($copy->id);
            $copy->revid = $torevid;
            $copy->fromitemid = $map[(int) $rel->fromitemid];
            $copy->toitemid = (int) $rel->toitemid ? $map[(int) $rel->toitemid] : 0;
            $DB->insert_record(item_service::RELATIONS, $copy);
        }
    }

    /**
     * Copies the components and relations of a revision of another syllabus with new logical keys, leaving out the
     * outcomes that the target cannot select and every relation to them (QN-CAR-5).
     *
     * @param int $fromrevid Source revision.
     * @param int $torevid New revision.
     * @param int $now Instant.
     * @param array $selectable Outcome revisions that the target may select, keyed by id.
     * @return string[] Codes of the outcomes left out.
     */
    private static function copy_components_from(int $fromrevid, int $torevid, int $now, array $selectable): array {
        global $DB;
        $omitted = [];
        $skip = [];
        foreach (item_service::selected_outcomes($fromrevid) as $outcomerevid => $outcome) {
            if (!array_key_exists((int) $outcomerevid, $selectable)) {
                $omitted[] = (string) $outcome->code;
                $skip[(int) $outcome->itemid] = true;
            }
        }
        $map = [];
        $items = $DB->get_records(item_service::TABLE, ['revid' => $fromrevid], 'id');
        foreach ($items as $item) {
            if (isset($skip[(int) $item->id])) {
                continue;
            }
            $copy = clone $item;
            unset($copy->id);
            $copy->revid = $torevid;
            $copy->parentid = 0;
            $copy->logicalkey = \core\uuid::generate();
            $copy->timecreated = $now;
            $map[(int) $item->id] = (int) $DB->insert_record(item_service::TABLE, $copy);
        }
        foreach ($items as $item) {
            if ((int) $item->parentid && isset($map[(int) $item->id], $map[(int) $item->parentid])) {
                $DB->set_field(item_service::TABLE, 'parentid', $map[(int) $item->parentid], ['id' => $map[(int) $item->id]]);
            }
        }
        foreach ($DB->get_records(item_service::RELATIONS, ['revid' => $fromrevid], 'id') as $rel) {
            $outcomerevid = (int) $rel->outcomerevid;
            $ends = isset($map[(int) $rel->fromitemid]) && (!(int) $rel->toitemid || isset($map[(int) $rel->toitemid]));
            if (!$ends || ($outcomerevid && !array_key_exists($outcomerevid, $selectable))) {
                continue;
            }
            $copy = clone $rel;
            unset($copy->id);
            $copy->revid = $torevid;
            $copy->fromitemid = $map[(int) $rel->fromitemid];
            $copy->toitemid = (int) $rel->toitemid ? $map[(int) $rel->toitemid] : 0;
            $DB->insert_record(item_service::RELATIONS, $copy);
        }
        sort($omitted);
        return array_values(array_unique($omitted));
    }

    /**
     * Saves the fields of single value of one section of a working revision (CA-CAR-01.3, CA-EVA-01.1).
     *
     * Only the fields of that section are written; any other value received, such as credits or hours, is ignored and
     * the identity of the subject does not change (CA-CAR-02.2). Empty texts are saved as such: the validator reports
     * what is missing (CA-CAR-01.4).
     *
     * @param int $userid Academic lead or syllabus collaborator.
     * @param int $revid Working revision.
     * @param int $section Section of SECTION_FIELDS.
     * @param array $data Values received.
     * @throws access_denied_exception If the revision is missing, is not a draft or the user may not edit it.
     * @throws validation_exception If a value is rejected.
     */
    public static function save_section(int $userid, int $revid, int $section, array $data): void {
        global $DB;
        if (!isset(self::SECTION_FIELDS[$section])) {
            throw new \coding_exception('The section has no fields of single value: ' . $section);
        }
        code_generator::with_lock(function () use ($DB, $userid, $revid, $section, $data): void {
            $decision = self::require_edit($userid, $revid);
            $revision = self::get_revision($revid);
            $values = self::clean_section($revision, $section, $data);
            $changed = [];
            foreach ($values as $field => $value) {
                if ((string) $revision->$field !== (string) $value || ($revision->$field === null) !== ($value === null)) {
                    $changed[] = $field;
                }
            }
            if (!$changed) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::REVISIONS, (object) (['id' => $revid] + $values));
            self::touch($revid, $userid);
            recorder::record(self::ENTITY, $revid, (int) $revision->unitid, 'syllabus_section', $userid, $decision->capacity, [
                'section' => $section,
                'fields' => $changed,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Requires the edition of a revision received by id (CA-CAR-16.1, CA-CAR-17.2).
     *
     * @param int $userid User who acts.
     * @param int $revid Revision.
     * @return decision
     * @throws access_denied_exception If the revision is missing, is not a draft or the user may not edit it.
     */
    public static function require_edit(int $userid, int $revid): decision {
        $target = permission_service::require_access_by_id($userid, action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, $revid);
        $decision = permission_service::require_access($userid, action::SYLLABUS_EDIT, $target);
        if ($target->status !== self::DRAFT) {
            // The permission matrix already allows drafts only: this guards any caller that skips it (CA-CAR-17.2).
            throw new access_denied_exception();
        }
        return $decision;
    }

    /**
     * Requires the reading of a revision received by id.
     *
     * @param int $userid User who acts.
     * @param int $revid Revision.
     * @return target
     * @throws access_denied_exception If the revision is missing or the user may not read it (CA-CAR-07.7).
     */
    public static function require_view(int $userid, int $revid): target {
        return permission_service::require_access_by_id($userid, action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $revid);
    }

    /**
     * Records a change of a working revision: modification time, author and optimistic version.
     *
     * Call it inside the transaction of the change. A submission compares the version it validated (S8).
     *
     * @param int $revid Revision.
     * @param int $userid Author of the change.
     */
    public static function touch(int $revid, int $userid): void {
        global $DB;
        $DB->execute(
            'UPDATE {' . self::REVISIONS . '} SET lockversion = lockversion + 1, timemodified = :now, usermodified = :userid
              WHERE id = :id',
            ['now' => institutional_clock::now(), 'userid' => $userid, 'id' => $revid]
        );
    }

    /**
     * One revision with its syllabus, subject and owner unit.
     *
     * @param int $revid Revision.
     * @return \stdClass Revision fields plus subjectid, code, subjectname, unitid and unittype.
     */
    public static function get_revision(int $revid): \stdClass {
        global $DB;
        $sql = "SELECT r.*, y.subjectid, y.currentrevid, s.code, s.name AS subjectname, s.unitid, u.unittype
                  FROM {local_syllabus_syllabus_rev} r
                  JOIN {local_syllabus_syllabus} y ON y.id = r.syllabusid
                  JOIN {local_syllabus_subject} s ON s.id = y.subjectid
                  JOIN {local_syllabus_unit} u ON u.id = s.unitid
                 WHERE r.id = :id";
        return $DB->get_record_sql($sql, ['id' => $revid], MUST_EXIST);
    }

    /**
     * Syllabus of a subject, if it has one.
     *
     * @param int $subjectid Subject.
     * @return \stdClass|null
     */
    public static function for_subject(int $subjectid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['subjectid' => $subjectid]) ?: null;
    }

    /**
     * Revision shown for a subject: the working one if any, otherwise the current one.
     *
     * @param int $subjectid Subject.
     * @return \stdClass|null Revision record, or null without syllabus.
     */
    public static function shown_revision(int $subjectid): ?\stdClass {
        global $DB;
        $syllabus = self::for_subject($subjectid);
        if (!$syllabus) {
            return null;
        }
        $revisions = $DB->get_records(self::REVISIONS, ['syllabusid' => $syllabus->id], 'letter DESC, revnum DESC', '*', 0, 1);
        $latest = $revisions ? reset($revisions) : null;
        if ($latest && $latest->status === self::HISTORIC && (int) $syllabus->currentrevid) {
            return $DB->get_record(self::REVISIONS, ['id' => $syllabus->currentrevid]) ?: $latest;
        }
        return $latest;
    }

    /**
     * Identifier of a revision: code, curricular version and revision, for instance «10106A r1» (CA-CAR-01.1).
     *
     * @param \stdClass $revision Revision with letter and revnum.
     * @param string $code Code of the subject.
     * @return string
     */
    public static function label(\stdClass $revision, string $code): string {
        return $code . $revision->letter . ' r' . (int) $revision->revnum;
    }

    /**
     * Identification of a revision (HU-CAR-02).
     *
     * An approved revision shows its snapshot: code, name, credits, hours, course type, modality and requisites as they
     * were approved (D-086 d). The owner unit, the plans and the graduate profile are the current institutional context,
     * and a revision in elaboration reads everything from the identity of the subject. The plans are those of the owner
     * unit and, for a common subject, the approved plans of the receiving programmes (AG-19); a draft plan of another
     * unit is not listed.
     *
     * @param int $revid Revision, already authorised for reading.
     * @return \stdClass code, name, sui, unit, coursetype, modality, virtual, credits, hoursdirect, hoursindep, total,
     *                   hourssync, hoursasync, requisites, fixed (whether the snapshot applies), plans (code, name, level of
     *                   each participation) and graduateprofile (only in a formal programme, D-042).
     */
    public static function identification(int $revid): \stdClass {
        global $DB;
        $revision = self::get_revision($revid);
        $subject = subject_service::get((int) $revision->subjectid);
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $subject->unitid], 'id, code, name, unittype', MUST_EXIST);
        $fixed = self::fixed_snapshot($revision);
        $data = $fixed ?? self::snapshot_of($revid);
        $sql = "SELECT pa.id, p.code, p.name, e.planlevel, e.mandatory
                  FROM {local_syllabus_participation} pa
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid
             LEFT JOIN {local_syllabus_plan_rev} r ON r.id = p.currentrevid
             LEFT JOIN {local_syllabus_plan_entry} e ON e.planrevid = r.id AND e.participationid = pa.id
                 WHERE pa.subjectid = :subjectid AND (p.unitid = :unitid OR e.id IS NOT NULL)
              ORDER BY p.code";
        $plans = array_values($DB->get_records_sql($sql, ['subjectid' => $subject->id, 'unitid' => $unit->id]));
        $profile = null;
        if ($unit->unittype === unit_service::TYPE_PROGRAM) {
            $referents = referent_service::current((int) $unit->id);
            $profile = $referents ? $referents->graduateprofile : null;
        }
        $credits = $data['credits'];
        return (object) [
            'code' => $data['code'],
            'name' => $data['name'],
            'sui' => $subject->institutionalcode,
            'unit' => $unit,
            'coursetype' => $data['coursetype']['name'] ?? null,
            'modality' => $data['modality']['name'] ?? null,
            'virtual' => ($data['modality']['code'] ?? '') === catalog_service::MODALITY_VIRTUAL,
            'credits' => $credits,
            'hoursdirect' => $data['hoursdirect'],
            'hoursindep' => $data['hoursindep'],
            'total' => $credits === null ? (int) $data['totalhours'] : $data['hoursdirect'] + $data['hoursindep'],
            'hourssync' => $revision->hourssync === null ? null : (int) $revision->hourssync,
            'hoursasync' => $revision->hoursasync === null ? null : (int) $revision->hoursasync,
            'requisites' => $data['requisites'],
            'fixed' => $fixed !== null,
            'plans' => $plans,
            'graduateprofile' => $profile,
        ];
    }

    /**
     * Data that the approval of a revision fixes, read now from the identity of the subject (D-086 d).
     *
     * @param int $revid Revision.
     * @return array code, name, credits, hoursdirect, hoursindep, totalhours, coursetype and modality (id, code, name)
     *               and requisites (plan, kind, code and name of the required subject), with plain values only.
     */
    public static function snapshot_of(int $revid): array {
        global $DB;
        $revision = self::get_revision($revid);
        $subject = subject_service::get((int) $revision->subjectid);
        $items = $DB->get_records_list(
            'local_syllabus_catalog_item',
            'id',
            array_filter([(int) $subject->coursetypeid, (int) $subject->modalityid]),
            '',
            'id, code, name'
        );
        $catalog = function (int $id) use ($items): ?array {
            return isset($items[$id]) ? ['id' => $id, 'code' => (string) $items[$id]->code, 'name' => (string) $items[$id]->name]
                : null;
        };
        // Prerequisites and corequisites of the subject in the approved revision of every plan where it takes part.
        $sql = "SELECT q.id, p.code AS plancode, q.kind, rs.code, rs.name
                  FROM {local_syllabus_plan_requisite} q
                  JOIN {local_syllabus_participation} pa ON pa.id = q.participationid
                  JOIN {local_syllabus_plan} p ON p.id = pa.planid AND p.currentrevid = q.planrevid
                  JOIN {local_syllabus_participation} pr ON pr.id = q.requiredid
                  JOIN {local_syllabus_subject} rs ON rs.id = pr.subjectid
                 WHERE pa.subjectid = :subjectid
              ORDER BY p.code, q.kind DESC, rs.code";
        $requisites = [];
        foreach ($DB->get_records_sql($sql, ['subjectid' => $subject->id]) as $row) {
            $requisites[] = ['plan' => (string) $row->plancode, 'kind' => (string) $row->kind, 'code' => (string) $row->code,
                'name' => (string) $row->name];
        }
        return [
            'code' => (string) $subject->code,
            'name' => (string) $subject->name,
            'credits' => $subject->credits === null ? null : (int) $subject->credits,
            'hoursdirect' => (int) $subject->hoursdirect,
            'hoursindep' => (int) $subject->hoursindep,
            'totalhours' => $subject->totalhours === null ? null : (int) $subject->totalhours,
            'coursetype' => $catalog((int) $subject->coursetypeid),
            'modality' => $catalog((int) $subject->modalityid),
            'requisites' => $requisites,
        ];
    }

    /**
     * Code and name of an element of a catalogue kept in a snapshot, for the fingerprint.
     *
     * @param mixed $item Element as snapshot_of() gives it (array with code and name), or null.
     * @return array|null
     */
    private static function catalog_key(mixed $item): ?array {
        $item = (array) $item;
        return $item ? ['code' => (string) ($item['code'] ?? ''), 'name' => (string) ($item['name'] ?? '')] : null;
    }

    /**
     * Snapshot fixed by the approval of a revision, if it is current or historic and has one (D-086 d).
     *
     * @param \stdClass $revision Revision with status and snapshot.
     * @return array|null
     */
    public static function fixed_snapshot(\stdClass $revision): ?array {
        if (!in_array($revision->status, [self::CURRENT, self::HISTORIC], true) || empty($revision->snapshot)) {
            return null;
        }
        $data = json_decode((string) $revision->snapshot, true);
        return is_array($data) ? $data : null;
    }

    /**
     * Canonical content of a revision for its fingerprint (RN-CAR-48, CA-CAR-17.3): logical keys, never row ids.
     *
     * It includes the dedication of the identity it was elaborated with, so that an approved revision reproduces it.
     * Format 2 also covers the rest of what the approval fixes (name, course type, modality and requisites, D-086 d), so
     * that a change of them between the submission and the decision is a conflict (review of Codex S9-S10, finding 4).
     * A draft is always read in the current format; a submitted revision in the format it was submitted with.
     *
     * @param int $revid Revision.
     * @return array
     */
    public static function content(int $revid): array {
        global $DB;
        $revision = self::get_revision($revid);
        $format = $revision->status === self::DRAFT ? self::HASH_FORMAT : (int) ($revision->hashformat ?? 1);
        // An approved revision reproduces its fingerprint from its snapshot, whatever the identity says now (CA-CAR-17.3).
        $subject = (object) (self::fixed_snapshot($revision) ?? self::snapshot_of($revid));
        $items = $DB->get_records(item_service::TABLE, ['revid' => $revid], 'id');
        $keys = array_map(fn(\stdClass $item): string => $item->logicalkey, $items);
        $components = [];
        foreach ($items as $item) {
            $components[$item->logicalkey] = [
                'kind' => $item->kind,
                'parent' => (int) $item->parentid ? ($keys[$item->parentid] ?? null) : null,
                'sortorder' => (int) $item->sortorder,
                'essential' => (int) $item->essential,
                'cognitivelevel' => $item->cognitivelevel,
                'title' => $item->title,
                'description' => $item->description,
                'catalogitemid' => (int) $item->catalogitemid,
                'url' => $item->url,
            ];
        }
        $relations = [];
        foreach ($DB->get_records(item_service::RELATIONS, ['revid' => $revid]) as $rel) {
            $relations[] = [
                'kind' => $rel->kind,
                'from' => $keys[$rel->fromitemid] ?? null,
                'to' => (int) $rel->toitemid ? ($keys[$rel->toitemid] ?? null) : null,
                'outcomerevid' => (int) $rel->outcomerevid,
                'chapters' => $rel->chapters,
                'pages' => $rel->pages,
                'parts' => $rel->parts,
                'notes' => $rel->notes,
            ];
        }
        usort($relations, fn(array $a, array $b): int => strcmp(hasher::canonical($a), hasher::canonical($b)));
        return [
            'subject' => [
                'code' => $subject->code,
                'credits' => $subject->credits === null ? null : (int) $subject->credits,
                'hoursdirect' => (int) $subject->hoursdirect,
                'hoursindep' => (int) $subject->hoursindep,
                'totalhours' => $subject->totalhours === null ? null : (int) $subject->totalhours,
            ] + ($format >= 2 ? [
                'name' => (string) $subject->name,
                'coursetype' => self::catalog_key($subject->coursetype ?? null),
                'modality' => self::catalog_key($subject->modality ?? null),
                'requisites' => array_values((array) ($subject->requisites ?? [])),
            ] : []),
            'revision' => [
                'letter' => $revision->letter,
                'revnum' => (int) $revision->revnum,
                'justification' => $revision->justification,
                'methodology' => $revision->methodology,
                'specialconditions' => $revision->specialconditions,
                'nospecialcond' => (int) $revision->nospecialcond,
                'evalhorizon' => $revision->evalhorizon,
                'hourssync' => $revision->hourssync === null ? null : (int) $revision->hourssync,
                'hoursasync' => $revision->hoursasync === null ? null : (int) $revision->hoursasync,
            ],
            'components' => $components,
            'relations' => $relations,
        ];
    }

    /**
     * Fingerprint of the content of a revision (RN-CAR-48).
     *
     * @param int $revid Revision.
     * @return string
     */
    public static function fingerprint(int $revid): string {
        return hasher::hash(self::content($revid));
    }

    /**
     * Values of a section taken from the data received, validated on the server.
     *
     * @param \stdClass $revision Revision with its subject.
     * @param int $section Section.
     * @param array $data Values received.
     * @return array<string, mixed> Only the fields of the section that the data carries.
     * @throws validation_exception If a value is rejected.
     */
    private static function clean_section(\stdClass $revision, int $section, array $data): array {
        $values = [];
        $errors = [];
        foreach (self::SECTION_FIELDS[$section] as $field) {
            if (!array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field];
            if ($field === 'nospecialcond') {
                $values[$field] = empty($value) ? 0 : 1;
            } else if ($field === 'hourssync' || $field === 'hoursasync') {
                $values[$field] = self::clean_hours($value, $field, $errors);
            } else {
                $text = trim((string) $value);
                if (\core_text::strlen($text) > self::MAX_TEXT) {
                    $errors[$field] = get_string('maximumchars', '', self::MAX_TEXT);
                }
                $values[$field] = $text === '' ? null : $text;
            }
        }
        if ($section === 1 && $values && !self::identification((int) $revision->id)->virtual) {
            // Only a virtual subject breaks down its direct accompaniment (D-058, D-069 d).
            $errors['hourssync'] = get_string('error:syllabusnotvirtual', 'local_syllabus');
        }
        $declared = $values['nospecialcond'] ?? (int) $revision->nospecialcond;
        $conditions = array_key_exists('specialconditions', $values) ? $values['specialconditions'] : $revision->specialconditions;
        if ($section === 7 && $declared && $conditions !== null && $conditions !== '') {
            // Either the conditions are described or their absence is declared (RN-CAR-54).
            $errors['nospecialcond'] = get_string('error:syllabusconditionsboth', 'local_syllabus');
        }
        validation_exception::throw_if($errors);
        return $values;
    }

    /**
     * Hours received for the breakdown: a whole number within bounds, or null when left empty.
     *
     * @param mixed $value Value received.
     * @param string $field Field.
     * @param array $errors Errors, by reference.
     * @return int|null
     */
    private static function clean_hours(mixed $value, string $field, array &$errors): ?int {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }
        $text = trim((string) $value);
        if (!ctype_digit($text) || (int) $text > subject_service::MAX_HOURS) {
            $errors[$field] = get_string('error:subjecthours', 'local_syllabus', subject_service::MAX_HOURS);
            return null;
        }
        return (int) $text;
    }
}
