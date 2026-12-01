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

namespace local_syllabus\local\plan;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Study plans of a programme: registration, revisions and classification (HU-PLA-01, 02).
 *
 * A plan is registered in draft with its first working revision. Its structure (level and character of each
 * participation) lives in the revisions: the approved one rules while a change is prepared in a new working revision
 * (QN-PLA-2). The revision is submitted and approved with the PDF of the act by the common engine of decisions
 * (workflow\decision_service, S6); while it is pending, nothing of the plan changes. Once approved, the plan is
 * current and the academic lead moves it forward only: current → transition → historic, with a reason (QN-PLA-1).
 * Each classification allows the operations of the table of D-020.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class plan_service {
    /** @var string Table of plans. */
    public const TABLE = 'local_syllabus_plan';

    /** @var string Table of revisions. */
    public const REVISIONS = 'local_syllabus_plan_rev';

    /** @var string Entity type in the history. */
    public const ENTITY = 'plan';

    /** @var string Classification of a current plan (also of a plan in draft, not yet approved). */
    public const CURRENT = 'current';

    /** @var string Classification of a plan in transition. */
    public const TRANSITION = 'transition';

    /** @var string Classification of a historic plan: read only. */
    public const HISTORIC = 'historic';

    /** @var string[] Classifications in their only order (QN-PLA-1). */
    public const CLASSIFICATIONS = [self::CURRENT, self::TRANSITION, self::HISTORIC];

    /** @var string Operation: a new participation. */
    public const OP_PARTICIPATION = 'participation';

    /** @var string Operation: adopt a revision of a syllabus (HU-PLA-12). */
    public const OP_ADOPT = 'adopt';

    /** @var string Operation: confirm a contribution to a RAP (HU-PLA-11). */
    public const OP_CONTRIBUTION = 'contribution';

    /** @var string Operation: a prerequisite or corequisite (HU-PLA-08). */
    public const OP_REQUISITE = 'requisite';

    /** @var string Operation: a virtualisation request (HU-SOL). */
    public const OP_REQUEST = 'request';

    /**
     * Operations allowed by each classification (D-020, QN-PLA-1): read is always allowed.
     *
     * @var array<string, string[]>
     */
    public const OPERATIONS = [
        self::OP_PARTICIPATION => [self::CURRENT],
        self::OP_REQUISITE => [self::CURRENT],
        self::OP_ADOPT => [self::CURRENT, self::TRANSITION],
        self::OP_CONTRIBUTION => [self::CURRENT, self::TRANSITION],
        self::OP_REQUEST => [self::CURRENT, self::TRANSITION],
    ];

    /** @var int Most levels of a plan (bounded input). */
    public const MAX_LEVELS = 20;

    /** @var int Most plans listed. */
    public const MAX_LIST = 200;

    /** @var string Revision status of a working revision. */
    public const DRAFT = 'draft';

    /** @var string Revision status of the approved revision. */
    public const APPROVED = 'approved';

    /** @var string Revision status of a revision submitted for approval: its content is fixed (RN-APR-10). */
    public const PENDING = 'pending';

    /** @var int Institutional verification: not verified (HU-PLA-04, QN-PLA-11). */
    public const UNVERIFIED = 0;

    /** @var int Institutional verification: verified. */
    public const VERIFIED = 1;

    /** @var int Institutional verification: with observations. */
    public const OBSERVED = 2;

    /**
     * Validates the header of a plan on the server (CA-PLA-01.2, CA-PLA-01.3).
     *
     * @param int $unitid Programme.
     * @param array $data code, name, actref, structureid and levels.
     * @param \stdClass|null $plan Plan being edited.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(int $unitid, array $data, ?\stdClass $plan = null): array {
        global $DB;
        $errors = [];
        $code = \core_text::strtoupper(trim((string) ($data['code'] ?? '')));
        if ($code === '') {
            $errors['code'] = get_string('required');
        } else if (!preg_match('/^[A-Z0-9][A-Z0-9-]{0,29}$/', $code)) {
            $errors['code'] = get_string('error:plancode', 'local_syllabus');
        } else {
            $select = 'unitid = :unitid AND code = :code' . ($plan ? ' AND id <> :id' : '');
            $params = ['unitid' => $unitid, 'code' => $code, 'id' => $plan ? (int) $plan->id : 0];
            if ($DB->record_exists_select(self::TABLE, $select, $params)) {
                // The same code in another programme is admitted (CA-PLA-01.2).
                $errors['code'] = get_string('error:plancodeused', 'local_syllabus');
            }
        }
        foreach (['name', 'actref'] as $field) {
            $value = trim((string) ($data[$field] ?? ''));
            if ($value === '') {
                $errors[$field] = get_string('required');
            } else if (\core_text::strlen($value) > 255) {
                $errors[$field] = get_string('maximumchars', '', 255);
            }
        }
        $structureid = (int) ($data['structureid'] ?? 0);
        $kept = $plan && (int) $plan->structureid === $structureid;
        if (!$structureid) {
            $errors['structureid'] = get_string('required');
        } else if (!$kept && !catalog_service::is_selectable($structureid, catalog_service::TYPE_PLANSTRUCTURE)) {
            // Only a structure of the authorised catalogue (HU-PLA-01 E3).
            $errors['structureid'] = get_string('error:catalogitem', 'local_syllabus');
        }
        $levels = (int) ($data['levels'] ?? 0);
        if ($levels < 1 || $levels > self::MAX_LEVELS) {
            $errors['levels'] = get_string('error:planlevels', 'local_syllabus', self::MAX_LEVELS);
        } else if ($plan && $levels < self::highest_level((int) $plan->id)) {
            $errors['levels'] = get_string('error:planlevelsused', 'local_syllabus');
        }
        return $errors;
    }

    /**
     * Registers a plan in draft, with its first working revision (CA-PLA-01.1).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $unitid Programme or continuing programme; a department has no plans (CA-PLA-01.4).
     * @param array $data See validate().
     * @return int Id of the plan.
     * @throws access_denied_exception If the user may not register plans in the unit.
     * @throws validation_exception If the data is rejected.
     */
    public static function create(int $userid, int $unitid, array $data): int {
        global $DB;
        return code_generator::with_lock(function () use ($DB, $userid, $unitid, $data): int {
            try {
                $target = target::new_plan($unitid);
            } catch (access_denied_exception $e) {
                permission_service::deny_not_found($userid, action::PLAN_EDIT, target::UNIT, $unitid);
            }
            $decision = permission_service::require_access($userid, action::PLAN_EDIT, $target);
            validation_exception::throw_if(self::validate($unitid, $data));

            $now = institutional_clock::now();
            $transaction = $DB->start_delegated_transaction();
            $planid = (int) $DB->insert_record(self::TABLE, (object) (self::fields($data) + [
                'unitid' => $unitid,
                'classification' => self::CURRENT,
                'verification' => 0,
                'currentrevid' => 0,
                'timecreated' => $now,
                'timemodified' => $now,
                'usermodified' => $userid,
            ]));
            $revid = self::insert_revision($planid, 1, $userid, $now);
            recorder::record(self::ENTITY, $planid, $unitid, 'plan_create', $userid, $decision->capacity, [
                'code' => self::fields($data)['code'],
                'revid' => $revid,
            ] + $decision->history_details());
            $transaction->allow_commit();
            return $planid;
        });
    }

    /**
     * Edits the header of a plan that has not been approved yet.
     *
     * Once approved, the header and the structure change through a new revision approved with its act (S6).
     *
     * @param int $userid Academic lead.
     * @param int $planid Plan.
     * @param array $data See validate().
     * @throws access_denied_exception If the user may not edit the plan.
     * @throws validation_exception If the data is rejected or the plan is approved.
     */
    public static function update(int $userid, int $planid, array $data): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $planid, $data): void {
            $decision = self::require_edit($userid, $planid);
            $plan = $DB->get_record(self::TABLE, ['id' => $planid], '*', MUST_EXIST);
            if ((int) $plan->currentrevid) {
                throw new validation_exception(['code' => get_string('error:planapproved', 'local_syllabus')]);
            }
            self::require_no_pending($planid);
            validation_exception::throw_if(self::validate((int) $plan->unitid, $data, $plan));
            $fields = self::fields($data);
            $changes = [];
            foreach ($fields as $field => $value) {
                if ((string) $plan->$field !== (string) $value) {
                    $changes[$field] = ['old' => $plan->$field, 'new' => $value];
                }
            }
            if (!$changes) {
                return;
            }
            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) ($fields + [
                'id' => $planid,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]));
            recorder::record(self::ENTITY, $planid, (int) $plan->unitid, 'plan_update', $userid, $decision->capacity, [
                'changes' => $changes,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Moves an approved plan to transition or historic, with a reason (HU-PLA-02, CA-PLA-02.3, CA-PLA-02.4).
     *
     * @param int $userid Academic lead of the programme.
     * @param int $planid Plan.
     * @param string $classification transition or historic.
     * @param string $reason Reason (required).
     * @throws access_denied_exception If the user may not classify the plan (a historic plan is read only).
     * @throws validation_exception If the plan is not approved, the move goes back or the reason is missing.
     */
    public static function classify(int $userid, int $planid, string $classification, string $reason): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $planid, $classification, $reason): void {
            $decision = self::require_edit($userid, $planid);
            // A pending revision is approved or withdrawn before the plan leaves the current state (D-020).
            self::require_no_pending($planid, 'classification');
            $plan = $DB->get_record(self::TABLE, ['id' => $planid], '*', MUST_EXIST);
            $errors = [];
            $from = array_search($plan->classification, self::CLASSIFICATIONS, true);
            $to = array_search($classification, self::CLASSIFICATIONS, true);
            if (!(int) $plan->currentrevid) {
                // A plan is current once approved (QN-PLA-1): a draft is not classified.
                $errors['classification'] = get_string('error:plannotapproved', 'local_syllabus');
            } else if ($to === false || $from === false || $to <= $from) {
                $errors['classification'] = get_string('error:planclassification', 'local_syllabus');
            }
            if (trim($reason) === '') {
                $errors['reason'] = get_string('error:reasonrequired', 'local_syllabus');
            }
            validation_exception::throw_if($errors);

            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $planid,
                'classification' => $classification,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(self::ENTITY, $planid, (int) $plan->unitid, 'plan_classify', $userid, $decision->capacity, [
                'from' => $plan->classification,
                'to' => $classification,
                'reason' => trim($reason),
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Records the institutional verification of an approved plan (HU-PLA-04, RN-PLA-15, D-022).
     *
     * The verification is the curriculum manager's and independent of the academic approval, which it never changes
     * (CA-PLA-04.1). With observations, the text is required (CA-PLA-04.2).
     *
     * @param int $userid Curriculum manager.
     * @param int $planid Plan.
     * @param int $state VERIFIED or OBSERVED.
     * @param string $note Observations (required with OBSERVED).
     * @throws access_denied_exception If the user may not verify plans (the academic lead may not, CA-PLA-04.5).
     * @throws validation_exception If the plan is not approved, the state is unknown or the observations are missing.
     */
    public static function verify(int $userid, int $planid, int $state, string $note): void {
        global $DB;
        code_generator::with_lock(function () use ($DB, $userid, $planid, $state, $note): void {
            $target = permission_service::require_access_by_id($userid, action::PLAN_VERIFY, target::PLAN, $planid);
            $decision = permission_service::require_access($userid, action::PLAN_VERIFY, $target);
            $plan = $DB->get_record(self::TABLE, ['id' => $planid], '*', MUST_EXIST);
            $errors = [];
            if (!(int) $plan->currentrevid) {
                // A plan in draft is not verified (CA-PLA-04.4).
                $errors['verification'] = get_string('error:plannotapproved', 'local_syllabus');
            } else if (!in_array($state, [self::VERIFIED, self::OBSERVED], true)) {
                $errors['verification'] = get_string('error:planverification', 'local_syllabus');
            }
            $note = trim($note);
            if ($state === self::OBSERVED && $note === '') {
                $errors['note'] = get_string('error:reasonrequired', 'local_syllabus');
            }
            validation_exception::throw_if($errors);

            $transaction = $DB->start_delegated_transaction();
            $DB->update_record(self::TABLE, (object) [
                'id' => $planid,
                'verification' => $state,
                'verificationnote' => $note === '' ? null : $note,
                'timemodified' => institutional_clock::now(),
                'usermodified' => $userid,
            ]);
            recorder::record(self::ENTITY, $planid, (int) $plan->unitid, 'plan_verify', $userid, $decision->capacity, [
                'from' => (int) $plan->verification,
                'to' => $state,
                'revid' => (int) $plan->currentrevid,
                'note' => $note,
            ] + $decision->history_details());
            $transaction->allow_commit();
        });
    }

    /**
     * Institutional verification of a plan, for the validation of a request (CA-PLA-04.3, RN-SOL-04).
     *
     * @param int $planid Plan, already authorised.
     * @return int UNVERIFIED, VERIFIED or OBSERVED; UNVERIFIED while the plan is not approved.
     */
    public static function verification_state(int $planid): int {
        $plan = self::get($planid);
        return (int) $plan->currentrevid ? (int) $plan->verification : self::UNVERIFIED;
    }

    /**
     * Pending revision of a plan, if any: while it waits for a decision its content is fixed.
     *
     * @param int $planid Plan.
     * @return \stdClass|null
     */
    public static function pending_revision(int $planid): ?\stdClass {
        global $DB;
        return $DB->get_record(self::REVISIONS, ['planid' => $planid, 'status' => self::PENDING]) ?: null;
    }

    /**
     * Rejects a change of the plan while a revision is pending (RN-APR-10, CA-APR-02.3): withdraw it first.
     *
     * Call it under the lock of the plan service, before opening the transaction.
     *
     * @param int $planid Plan.
     * @param string $field Form field that shows the error.
     * @throws validation_exception If a revision is pending.
     */
    public static function require_no_pending(int $planid, string $field = 'planlevel'): void {
        if (self::pending_revision($planid)) {
            throw new validation_exception([$field => get_string('error:planpending', 'local_syllabus')]);
        }
    }

    /**
     * Whether a classification allows an operation (D-020).
     *
     * @param string $classification Classification of the plan.
     * @param string $operation One of the OP_ constants.
     * @return bool
     */
    public static function allows(string $classification, string $operation): bool {
        if (!isset(self::OPERATIONS[$operation])) {
            throw new \coding_exception('Unknown plan operation: ' . $operation);
        }
        return in_array($classification, self::OPERATIONS[$operation], true);
    }

    /**
     * Requires the edition of a plan received by id and returns the allowed decision.
     *
     * A historic plan is read only: the permission service denies any write on it (CA-PLA-02.2).
     *
     * @param int $userid User who acts.
     * @param int $planid Plan.
     * @return decision
     * @throws access_denied_exception If the plan is missing or the user may not edit it.
     */
    public static function require_edit(int $userid, int $planid): decision {
        $target = permission_service::require_access_by_id($userid, action::PLAN_EDIT, target::PLAN, $planid);
        return permission_service::require_access($userid, action::PLAN_EDIT, $target);
    }

    /**
     * Working revision of a plan: the draft one, created from the approved revision when there is none (QN-PLA-2).
     *
     * Call it inside the lock and the transaction of the operation that changes the structure.
     *
     * @param \stdClass $plan Plan.
     * @param int $userid User who acts.
     * @return int Id of the working revision.
     */
    public static function working_revision(\stdClass $plan, int $userid): int {
        global $DB;
        if (self::pending_revision((int) $plan->id)) {
            // Callers check require_no_pending() before their transaction: this is the last guard.
            throw new \coding_exception('The plan has a pending revision');
        }
        $drafts = $DB->get_records(self::REVISIONS, ['planid' => $plan->id, 'status' => self::DRAFT], 'revnum DESC', 'id', 0, 1);
        if ($drafts) {
            return (int) reset($drafts)->id;
        }
        $revnum = (int) $DB->get_field(self::REVISIONS, 'MAX(revnum)', ['planid' => $plan->id]) + 1;
        $revid = self::insert_revision((int) $plan->id, $revnum, $userid, institutional_clock::now());
        if ((int) $plan->currentrevid) {
            // The new working revision starts as the approved structure; the approved one keeps ruling (QN-PLA-2).
            $entries = $DB->get_records('local_syllabus_plan_entry', ['planrevid' => $plan->currentrevid]);
            foreach ($entries as $entry) {
                unset($entry->id);
                $entry->planrevid = $revid;
                $DB->insert_record('local_syllabus_plan_entry', $entry);
            }
            // Its prerequisites and corequisites too (HU-PLA-08).
            requisite_service::copy((int) $plan->currentrevid, $revid);
        }
        return $revid;
    }

    /**
     * Revision shown as the structure of the plan: the working one if any, otherwise the approved one.
     *
     * @param \stdClass $plan Plan.
     * @return \stdClass|null Revision, or null if the plan has none.
     */
    public static function shown_revision(\stdClass $plan): ?\stdClass {
        global $DB;
        $revisions = $DB->get_records(self::REVISIONS, ['planid' => $plan->id], 'revnum DESC', '*', 0, 1);
        return $revisions ? reset($revisions) : null;
    }

    /**
     * Plans of a unit, ordered by code.
     *
     * @param int $unitid Unit, already authorised.
     * @return \stdClass[] Keyed by id.
     */
    public static function unit_plans(int $unitid): array {
        global $DB;
        return $DB->get_records(self::TABLE, ['unitid' => $unitid], 'code', '*', 0, self::MAX_LIST);
    }

    /**
     * One plan.
     *
     * @param int $planid Plan.
     * @return \stdClass
     */
    public static function get(int $planid): \stdClass {
        global $DB;
        return $DB->get_record(self::TABLE, ['id' => $planid], '*', MUST_EXIST);
    }

    /**
     * Highest level used by the revisions of a plan.
     *
     * @param int $planid Plan.
     * @return int 0 if the plan has no participation.
     */
    private static function highest_level(int $planid): int {
        global $DB;
        $sql = "SELECT MAX(e.planlevel)
                  FROM {local_syllabus_plan_entry} e
                  JOIN {local_syllabus_plan_rev} r ON r.id = e.planrevid
                 WHERE r.planid = :planid";
        return (int) $DB->get_field_sql($sql, ['planid' => $planid]);
    }

    /**
     * Inserts a working revision.
     *
     * @param int $planid Plan.
     * @param int $revnum Number.
     * @param int $userid Author.
     * @param int $now Instant.
     * @return int
     */
    private static function insert_revision(int $planid, int $revnum, int $userid, int $now): int {
        global $DB;
        return (int) $DB->insert_record(self::REVISIONS, (object) [
            'planid' => $planid,
            'revnum' => $revnum,
            'status' => self::DRAFT,
            'totalcredits' => 0,
            'lockversion' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
    }

    /**
     * Fields of the header taken from validated data.
     *
     * @param array $data Validated data.
     * @return array<string, mixed>
     */
    private static function fields(array $data): array {
        return [
            'code' => \core_text::strtoupper(trim((string) $data['code'])),
            'name' => trim((string) $data['name']),
            'actref' => trim((string) $data['actref']),
            'structureid' => (int) $data['structureid'],
            'levels' => (int) $data['levels'],
        ];
    }
}
