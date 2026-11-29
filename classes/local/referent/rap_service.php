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

namespace local_syllabus\local\referent;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Programme learning outcomes (RAP) and their correspondences with institutional ones (HU-PRO-10, HU-PRO-11).
 *
 * The academic lead registers a RAP once, citing the curricular document, and approves it (D-023, Q-45: the citation is
 * the evidence, without a PDF). An approved revision is immutable: a change is a new revision that is approved in turn,
 * and syllabi, participations and packages keep the revision they used (RN-PRO-16). A correspondence RAI-RAP links the
 * exact revisions of both and never touches the text of the RAI (RN-PRO-13).
 *
 * Every write runs under the same lock as units and catalogues and revalidates inside it.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class rap_service {
    /** @var string Kind of a programme learning outcome. */
    public const KIND = 'rap';

    /** @var string State of a revision being written. */
    public const DRAFT = 'draft';

    /** @var string State of the approved current revision. */
    public const APPROVED = 'approved';

    /** @var string State of an approved revision replaced by a later one. */
    public const SUPERSEDED = 'superseded';

    /** @var string Code of a RAP: letters, digits, dot, hyphen or underscore. */
    private const CODE_PATTERN = '/^[A-Za-z0-9._-]{1,30}$/';

    /**
     * RAP of a programme with their current approved revision and their latest revision.
     *
     * @param int $unitid Programme.
     * @return \stdClass[] Outcomes with id, code, status, currentrevid, and latest revision fields rev*.
     */
    public static function list(int $unitid): array {
        global $DB;
        $sql = "SELECT o.id, o.code, o.status, o.currentrevid, r.id AS revid, r.revnum, r.description, r.sourcedoc,
                       r.status AS revstatus
                  FROM {local_syllabus_outcome} o
                  JOIN {local_syllabus_outcome_rev} r ON r.outcomeid = o.id
                 WHERE o.kind = :kind AND o.unitid = :unitid
                   AND r.revnum = (SELECT MAX(r2.revnum) FROM {local_syllabus_outcome_rev} r2 WHERE r2.outcomeid = o.id)
              ORDER BY o.code";
        return array_values($DB->get_records_sql($sql, ['kind' => self::KIND, 'unitid' => $unitid]));
    }

    /**
     * Revisions of a RAP, newest first.
     *
     * @param int $outcomeid RAP.
     * @return \stdClass[]
     */
    public static function revisions(int $outcomeid): array {
        global $DB;
        return array_values($DB->get_records('local_syllabus_outcome_rev', ['outcomeid' => $outcomeid], 'revnum DESC'));
    }

    /**
     * Revision of a RAP with the outcome code and its programme.
     *
     * @param int $revid Revision.
     * @return \stdClass|null
     */
    public static function get_revision(int $revid): ?\stdClass {
        global $DB;
        $sql = "SELECT r.*, o.code, o.unitid, o.currentrevid, o.status AS outcomestatus
                  FROM {local_syllabus_outcome_rev} r
                  JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
                 WHERE r.id = :id AND o.kind = :kind";
        return $DB->get_record_sql($sql, ['id' => $revid, 'kind' => self::KIND]) ?: null;
    }

    /**
     * RAP revisions that a syllabus of the programme can select: the approved current ones (CA-PRO-10.1, 10.2).
     *
     * @param int $unitid Programme.
     * @return array<int, string> Code and text keyed by revision id.
     */
    public static function selectable(int $unitid): array {
        global $DB;
        $sql = "SELECT r.id, o.code, r.description
                  FROM {local_syllabus_outcome} o
                  JOIN {local_syllabus_outcome_rev} r ON r.id = o.currentrevid
                 WHERE o.kind = :kind AND o.unitid = :unitid AND o.status = 1 AND r.status = :approved
              ORDER BY o.code";
        $records = $DB->get_records_sql($sql, ['kind' => self::KIND, 'unitid' => $unitid, 'approved' => self::APPROVED]);
        return array_map(fn(\stdClass $r): string => $r->code . ' · ' . shorten_text($r->description, 80), $records);
    }

    /**
     * Whether a syllabus of the programme may select a RAP revision now (CA-PRO-10.2).
     *
     * @param int $revid Revision.
     * @param int $unitid Programme of the syllabus.
     * @return bool
     */
    public static function is_selectable(int $revid, int $unitid): bool {
        return array_key_exists($revid, self::selectable($unitid));
    }

    /**
     * Validates the code and text of a RAP.
     *
     * @param int $unitid Programme.
     * @param string|null $code Code, or null when only the text changes.
     * @param string $text Statement.
     * @param string $sourcedoc Curricular document cited.
     * @return array<string, string>
     */
    public static function validate(int $unitid, ?string $code, string $text, string $sourcedoc): array {
        global $DB;
        $errors = [];
        if ($code !== null) {
            $code = trim($code);
            if (!preg_match(self::CODE_PATTERN, $code)) {
                $errors['code'] = get_string('error:rapcode', 'local_syllabus');
            } else if ($DB->record_exists('local_syllabus_outcome', ['kind' => self::KIND, 'unitid' => $unitid, 'code' => $code])) {
                $errors['code'] = get_string('error:rapcodeused', 'local_syllabus');
            }
        }
        if (trim($text) === '') {
            $errors['description'] = get_string('required');
        }
        if (\core_text::strlen(trim($sourcedoc)) > 255) {
            $errors['sourcedoc'] = get_string('maximumchars', '', 255);
        }
        return $errors;
    }

    /**
     * Registers a RAP with its revision 1 in draft (CA-PRO-10.1, CA-PRO-10.6).
     *
     * @param int $userid Academic lead.
     * @param int $unitid Programme.
     * @param string $code Code, unique in the programme.
     * @param string $text Statement.
     * @param string $sourcedoc Curricular document cited; required to approve.
     * @return int Id of the revision.
     */
    public static function create(int $userid, int $unitid, string $code, string $text, string $sourcedoc): int {
        return code_generator::with_lock(function () use ($userid, $unitid, $code, $text, $sourcedoc): int {
            global $DB;
            $target = self::new_target($userid, $unitid);
            $decision = permission_service::require_access($userid, action::OUTCOME_EDIT, $target);
            self::require_active_unit($unitid);
            validation_exception::throw_if(self::validate($unitid, $code, $text, $sourcedoc));

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $outcomeid = (int) $DB->insert_record('local_syllabus_outcome', (object) [
                'kind' => self::KIND,
                'unitid' => $unitid,
                'code' => trim($code),
                'currentrevid' => 0,
                'status' => 1,
                'timecreated' => $now,
            ]);
            $revid = self::insert_revision($outcomeid, 1, $text, $sourcedoc, $userid);
            recorder::record(
                target::OUTCOME_REVISION,
                $revid,
                $unitid,
                'rap_create',
                $userid,
                $decision->capacity,
                $decision->history_details() + [
                'code' => trim($code),
                'revnum' => 1,
                ]
            );
            $transaction->allow_commit();
            return $revid;
        });
    }

    /**
     * Changes the text of a draft revision.
     *
     * @param int $userid Academic lead.
     * @param int $revid Revision in draft.
     * @param string $text Statement.
     * @param string $sourcedoc Curricular document cited.
     */
    public static function update_draft(int $userid, int $revid, string $text, string $sourcedoc): void {
        code_generator::with_lock(function () use ($userid, $revid, $text, $sourcedoc): void {
            global $DB;
            $target = permission_service::require_access_by_id($userid, action::OUTCOME_EDIT, target::OUTCOME_REVISION, $revid);
            $decision = permission_service::require_access($userid, action::OUTCOME_EDIT, $target);
            self::require_active_unit($target->unitid);
            self::require_draft($target);
            validation_exception::throw_if(self::validate($target->unitid, null, $text, $sourcedoc));
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record('local_syllabus_outcome_rev', (object) [
                'id' => $revid,
                'description' => trim($text),
                'sourcedoc' => trim($sourcedoc) === '' ? null : trim($sourcedoc),
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(
                target::OUTCOME_REVISION,
                $revid,
                $target->unitid,
                'rap_update',
                $userid,
                $decision->capacity,
                $decision->history_details()
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Opens a new draft revision of an approved RAP, with its text and correspondences as a base (HU-PRO-10, step 4).
     *
     * Only one draft per RAP: if there is one, it is returned.
     *
     * @param int $userid Academic lead.
     * @param int $revid Approved current revision.
     * @return int Id of the draft revision.
     */
    public static function new_revision(int $userid, int $revid): int {
        return code_generator::with_lock(function () use ($userid, $revid): int {
            global $DB;
            $target = permission_service::require_access_by_id($userid, action::OUTCOME_EDIT, target::OUTCOME_REVISION, $revid);
            $decision = permission_service::require_access($userid, action::OUTCOME_EDIT, $target);
            self::require_active_unit($target->unitid);
            $base = self::get_revision($revid);
            if ($base->status !== self::APPROVED || (int) $base->currentrevid !== $revid) {
                throw new \moodle_exception('error:rapnotcurrent', 'local_syllabus');
            }
            $draft = $DB->get_field('local_syllabus_outcome_rev', 'id', ['outcomeid' => $base->outcomeid, 'status' => self::DRAFT]);
            if ($draft) {
                return (int) $draft;
            }
            $transaction = $DB->start_delegated_transaction();
            $revnum = (int) $DB->get_field('local_syllabus_outcome_rev', 'MAX(revnum)', ['outcomeid' => $base->outcomeid]) + 1;
            $newid = self::insert_revision((int) $base->outcomeid, $revnum, $base->description, (string) $base->sourcedoc, $userid);
            recorder::record(
                target::OUTCOME_REVISION,
                $newid,
                $target->unitid,
                'rap_revise',
                $userid,
                $decision->capacity,
                $decision->history_details() + [
                'code' => $base->code,
                'revnum' => $revnum,
                'from' => $revid,
                ]
            );
            $transaction->allow_commit();
            return $newid;
        });
    }

    /**
     * Approves a draft revision: it becomes the current one and the previous one is superseded (CA-PRO-10.1, 10.3).
     *
     * Without a curricular document cited it is not approved (CA-PRO-10.2, E1). The correspondences of the previous
     * revision are carried to the new one, with the same RAI revisions, so the alignment is not lost silently.
     *
     * @param int $userid Academic lead with current authority.
     * @param int $revid Revision in draft.
     */
    public static function approve(int $userid, int $revid): void {
        code_generator::with_lock(function () use ($userid, $revid): void {
            global $DB;
            $target = permission_service::require_access_by_id($userid, action::OUTCOME_APPROVE, target::OUTCOME_REVISION, $revid);
            $decision = permission_service::require_access($userid, action::OUTCOME_APPROVE, $target);
            self::require_active_unit($target->unitid);
            self::require_draft($target);
            $revision = self::get_revision($revid);
            if (trim((string) $revision->sourcedoc) === '') {
                throw new validation_exception(['sourcedoc' => get_string('error:rapnosource', 'local_syllabus')]);
            }

            $now = institutional_clock::now();
            $previous = (int) $revision->currentrevid;
            $transaction = $DB->start_delegated_transaction();
            if ($previous) {
                $DB->set_field('local_syllabus_outcome_rev', 'status', self::SUPERSEDED, ['id' => $previous]);
                foreach ($DB->get_records('local_syllabus_outcome_link', ['raprevid' => $previous]) as $link) {
                    if (!$DB->record_exists('local_syllabus_outcome_link', ['raprevid' => $revid, 'rairevid' => $link->rairevid])) {
                        $DB->insert_record('local_syllabus_outcome_link', (object) [
                            'raprevid' => $revid,
                            'rairevid' => $link->rairevid,
                            'sourcedoc' => $link->sourcedoc,
                            'timecreated' => $now,
                            'usermodified' => $link->usermodified,
                        ]);
                    }
                }
            }
            $DB->update_record('local_syllabus_outcome_rev', (object) [
                'id' => $revid,
                'status' => self::APPROVED,
                'contenthash' => hash('sha256', $revision->code . "\n" . $revision->description . "\n" . $revision->sourcedoc),
                'timemodified' => $now,
            ]);
            $DB->set_field('local_syllabus_outcome', 'currentrevid', $revid, ['id' => $revision->outcomeid]);
            recorder::record(
                target::OUTCOME_REVISION,
                $revid,
                $target->unitid,
                'rap_approve',
                $userid,
                $decision->capacity,
                $decision->history_details() + [
                'code' => $revision->code,
                'revnum' => (int) $revision->revnum,
                'superseded' => $previous,
                ]
            );
            $transaction->allow_commit();
        });
    }

    /**
     * Approves the correspondence of the current revision of a RAP with verified RAI revisions (CA-PRO-11.1, 11.2).
     *
     * @param int $userid Academic lead with current authority.
     * @param int $raprevid Approved current revision of the RAP.
     * @param int[] $rairevids Current verified revisions of active RAI.
     * @param string $sourcedoc Curricular document cited (D-023).
     * @return int Number of correspondences added.
     */
    public static function map(int $userid, int $raprevid, array $rairevids, string $sourcedoc): int {
        return code_generator::with_lock(function () use ($userid, $raprevid, $rairevids, $sourcedoc): int {
            global $DB;
            $target = permission_service::require_access_by_id(
                $userid,
                action::OUTCOME_APPROVE,
                target::OUTCOME_REVISION,
                $raprevid
            );
            $decision = permission_service::require_access($userid, action::OUTCOME_APPROVE, $target);
            self::require_active_unit($target->unitid);
            $rap = self::get_revision($raprevid);
            if ($rap->status !== self::APPROVED || (int) $rap->currentrevid !== $raprevid) {
                throw new \moodle_exception('error:rapnotcurrent', 'local_syllabus');
            }
            $errors = [];
            if (trim($sourcedoc) === '') {
                $errors['sourcedoc'] = get_string('error:rapnosource', 'local_syllabus');
            } else if (\core_text::strlen(trim($sourcedoc)) > 255) {
                $errors['sourcedoc'] = get_string('maximumchars', '', 255);
            }
            $rairevids = array_values(array_unique(array_map('intval', $rairevids)));
            $selectable = catalog_service::selectable_rai();
            if (!$rairevids) {
                $errors['rai'] = get_string('required');
            }
            foreach ($rairevids as $rairevid) {
                if (!array_key_exists($rairevid, $selectable)) {
                    $errors['rai'] = get_string('error:rainotselectable', 'local_syllabus');
                }
            }
            validation_exception::throw_if($errors);

            $now = institutional_clock::now();
            $added = 0;
            $transaction = $DB->start_delegated_transaction();
            foreach ($rairevids as $rairevid) {
                if ($DB->record_exists('local_syllabus_outcome_link', ['raprevid' => $raprevid, 'rairevid' => $rairevid])) {
                    continue;
                }
                $DB->insert_record('local_syllabus_outcome_link', (object) [
                    'raprevid' => $raprevid,
                    'rairevid' => $rairevid,
                    'sourcedoc' => trim($sourcedoc),
                    'timecreated' => $now,
                    'usermodified' => $userid,
                ]);
                $added++;
            }
            if ($added) {
                recorder::record(
                    target::OUTCOME_REVISION,
                    $raprevid,
                    $target->unitid,
                    'rap_map',
                    $userid,
                    $decision->capacity,
                    $decision->history_details() + [
                    'code' => $rap->code,
                    'rai' => $rairevids,
                    'sourcedoc' => trim($sourcedoc),
                    ]
                );
            }
            $transaction->allow_commit();
            return $added;
        });
    }

    /**
     * Correspondences of a RAP revision, marking the RAI that have a later current revision (CA-PRO-11.3).
     *
     * @param int $raprevid RAP revision.
     * @return \stdClass[] With rairevid, code, revnum, description, sourcedoc, usermodified, timecreated and later (bool).
     */
    public static function mappings(int $raprevid): array {
        global $DB;
        $sql = "SELECT l.id, l.rairevid, l.sourcedoc, l.usermodified, l.timecreated, o.code, r.revnum, r.description,
                       o.currentrevid, c.revnum AS currentrevnum
                  FROM {local_syllabus_outcome_link} l
                  JOIN {local_syllabus_outcome_rev} r ON r.id = l.rairevid
                  JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
             LEFT JOIN {local_syllabus_outcome_rev} c ON c.id = o.currentrevid
                 WHERE l.raprevid = :raprevid
              ORDER BY o.code";
        $records = array_values($DB->get_records_sql($sql, ['raprevid' => $raprevid]));
        foreach ($records as $record) {
            $record->later = $record->currentrevnum !== null && (int) $record->currentrevnum > (int) $record->revnum;
        }
        return $records;
    }

    /**
     * Target of a new RAP in a programme, denying and recording a missing unit like any other id (CA-GEN-02.4).
     *
     * @param int $userid User who acts.
     * @param int $unitid Programme.
     * @return target
     */
    private static function new_target(int $userid, int $unitid): target {
        try {
            return target::new_outcome($unitid);
        } catch (access_denied_exception $e) {
            permission_service::deny_not_found($userid, action::OUTCOME_EDIT, target::UNIT, $unitid);
        }
    }

    /**
     * An archived programme is read only (CA-PRO-05.3).
     *
     * @param int $unitid Programme.
     */
    private static function require_active_unit(int $unitid): void {
        global $DB;
        if ((int) $DB->get_field('local_syllabus_unit', 'status', ['id' => $unitid]) !== 1) {
            throw new \moodle_exception('error:unitarchived', 'local_syllabus');
        }
    }

    /**
     * Only a draft revision is written or approved (CA-PRO-10.2).
     *
     * @param target $target Revision.
     */
    private static function require_draft(target $target): void {
        if ($target->status !== self::DRAFT) {
            throw new \moodle_exception('error:rapnotdraft', 'local_syllabus');
        }
    }

    /**
     * Inserts a draft revision.
     *
     * @param int $outcomeid RAP.
     * @param int $revnum Number.
     * @param string $text Statement.
     * @param string $sourcedoc Curricular document cited.
     * @param int $userid Author.
     * @return int
     */
    private static function insert_revision(int $outcomeid, int $revnum, string $text, string $sourcedoc, int $userid): int {
        global $DB;
        $now = institutional_clock::now();
        return (int) $DB->insert_record('local_syllabus_outcome_rev', (object) [
            'outcomeid' => $outcomeid,
            'revnum' => $revnum,
            'description' => trim($text),
            'sourcedoc' => trim($sourcedoc) === '' ? null : trim($sourcedoc),
            'status' => self::DRAFT,
            'verification' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
    }
}
