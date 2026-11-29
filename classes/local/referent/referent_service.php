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
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Curricular referents of a formal programme: graduate profile, formative purpose and curricular document (HU-PRO-09).
 *
 * Every update is a new immutable revision (RN-PRO-16, D-077): a package or syllabus that pinned a revision keeps
 * showing it. The unit keeps a copy of the latest one for the header of the programme. Departments and continuing
 * programmes have no referents (D-042): the action does not exist for them.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class referent_service {
    /** @var string Table of the revisions. */
    public const TABLE = 'local_syllabus_referent_rev';

    /** @var string Entity type in the history. */
    public const ENTITY = 'referent_rev';

    /** @var string[] Fields that a revision requires. */
    public const REQUIRED = ['graduateprofile', 'purpose', 'curriculardoc', 'provenance', 'docdate'];

    /** @var int Maximum length of the single line fields. */
    private const MAXCHAR = 255;

    /** @var int Most revisions listed per page. */
    public const MAX_PAGE = 20;

    /**
     * Latest revision of the referents of a programme, or null if it has none.
     *
     * Pages call permission_service with action::REFERENT_VIEW before.
     *
     * @param int $unitid Programme.
     * @return \stdClass|null
     */
    public static function current(int $unitid): ?\stdClass {
        global $DB;
        $records = $DB->get_records(self::TABLE, ['unitid' => $unitid], 'revnum DESC', '*', 0, 1);
        return $records ? reset($records) : null;
    }

    /**
     * Revisions of the referents of a programme, newest first, bounded per page.
     *
     * @param int $unitid Programme.
     * @param int $page Page, from 0.
     * @param int $perpage Revisions per page, at most MAX_PAGE.
     * @return \stdClass[]
     */
    public static function revisions(int $unitid, int $page = 0, int $perpage = self::MAX_PAGE): array {
        global $DB;
        $perpage = max(1, min($perpage, self::MAX_PAGE));
        $from = max(0, $page) * $perpage;
        return array_values($DB->get_records(self::TABLE, ['unitid' => $unitid], 'revnum DESC', '*', $from, $perpage));
    }

    /**
     * Number of revisions of the referents of a programme.
     *
     * @param int $unitid Programme.
     * @return int
     */
    public static function count_revisions(int $unitid): int {
        global $DB;
        return $DB->count_records(self::TABLE, ['unitid' => $unitid]);
    }

    /**
     * One revision, as pinned by a package or a syllabus (CA-PRO-09.2).
     *
     * @param int $revid Revision id.
     * @return \stdClass
     */
    public static function get_revision(int $revid): \stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $revid], '*', MUST_EXIST);
    }

    /**
     * Validates the data of a revision.
     *
     * @param array $data graduateprofile, purpose, curriculardoc, provenance, docdate (epoch) and applicability.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(array $data): array {
        $errors = [];
        foreach (self::REQUIRED as $field) {
            $value = $data[$field] ?? '';
            if ($field === 'docdate' ? (int) $value <= 0 : trim((string) $value) === '') {
                $errors[$field] = get_string('required');
            }
        }
        foreach (['curriculardoc', 'provenance', 'applicability'] as $field) {
            if (\core_text::strlen(trim((string) ($data[$field] ?? ''))) > self::MAXCHAR) {
                $errors[$field] = get_string('maximumchars', '', self::MAXCHAR);
            }
        }
        if (!isset($errors['docdate']) && (int) $data['docdate'] > institutional_clock::day_end(institutional_clock::now())) {
            $errors['docdate'] = get_string('error:referentdocfuture', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Records a new revision of the referents of a programme (CA-PRO-09.1).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $unitid Programme.
     * @param array $data See validate().
     * @return int Id of the new revision.
     */
    public static function record(int $userid, int $unitid, array $data): int {
        return code_generator::with_lock(function () use ($userid, $unitid, $data): int {
            global $DB;
            try {
                $target = target::unit($unitid);
            } catch (access_denied_exception $e) {
                permission_service::deny_not_found($userid, action::REFERENT_EDIT, target::UNIT, $unitid);
            }
            $decision = permission_service::require_access($userid, action::REFERENT_EDIT, $target);
            validation_exception::throw_if(self::validate($data));

            $now = institutional_clock::now();
            $applicability = trim((string) ($data['applicability'] ?? ''));
            $transaction = $DB->start_delegated_transaction();
            $revnum = (int) $DB->get_field(self::TABLE, 'MAX(revnum)', ['unitid' => $unitid]) + 1;
            $record = (object) [
                'unitid' => $unitid,
                'revnum' => $revnum,
                'graduateprofile' => trim((string) $data['graduateprofile']),
                'purpose' => trim((string) $data['purpose']),
                'curriculardoc' => trim((string) $data['curriculardoc']),
                'docdate' => institutional_clock::day_start((int) $data['docdate']),
                'provenance' => trim((string) $data['provenance']),
                'applicability' => $applicability === '' ? null : $applicability,
                'timecreated' => $now,
                'usermodified' => $userid,
            ];
            $revid = (int) $DB->insert_record(self::TABLE, $record);
            // Copy of the latest revision for the header of the programme; the revisions stay the source.
            $DB->update_record('local_syllabus_unit', (object) [
                'id' => $unitid,
                'graduateprofile' => $record->graduateprofile,
                'purpose' => $record->purpose,
                'curriculardoc' => $record->curriculardoc,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]);
            recorder::record(
                self::ENTITY,
                $revid,
                $unitid,
                'referent_record',
                $userid,
                $decision->capacity,
                $decision->history_details() + [
                'revnum' => $revnum,
                ]
            );
            $transaction->allow_commit();
            return $revid;
        });
    }
}
