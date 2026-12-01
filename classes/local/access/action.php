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

namespace local_syllabus\local\access;

/**
 * Actions evaluated by the effective permission service (ADR-003).
 *
 * One constant per row of the permission matrix in docs/diseno/capabilities.md, section 5.
 * The permission service that evaluates them arrives with stories HU-GEN-01 to HU-GEN-03.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class action {
    /** @var string Action unit_create: register a programme, department or continuing programme (HU-PRO-01, 02, 16). */
    public const UNIT_CREATE = 'unit_create';

    /** @var string Action unit_manage: edit, archive or delete an active unit and its registration (HU-PRO-04 to 06). */
    public const UNIT_MANAGE = 'unit_manage';

    /** @var string Action unit_reactivate: reactivate an archived unit, with a reason (CA-PRO-05.5). */
    public const UNIT_REACTIVATE = 'unit_reactivate';

    /** @var string Action unit_view: read the record of a unit, archived ones included (CA-PRO-05.3, CA-PRO-06.4). */
    public const UNIT_VIEW = 'unit_view';

    /** @var string Action unit_code_assign: give a unit a manual code (CA-PRO-03.4, CA-PRO-03.6). */
    public const UNIT_CODE_ASSIGN = 'unit_code_assign';

    /**
     * @var string Action assignment_manage_institutional: assign, extend or revoke academic leads, substitutes,
     * deanery and supervisors of an active unit (HU-EQU-01, 02, 07, 09, 10).
     */
    public const ASSIGNMENT_MANAGE_INSTITUTIONAL = 'assignment_manage_institutional';

    /**
     * @var string Action assignment_manage_team: assign, extend or revoke collaborators of an active unit, only with
     * current authority (HU-EQU-04, 07; Q-50).
     */
    public const ASSIGNMENT_MANAGE_TEAM = 'assignment_manage_team';

    /** @var string Action team_view: read the academic team of a unit (HU-EQU-12). */
    public const TEAM_VIEW = 'team_view';

    /** @var string Action referent_view: read the curricular referents, RAP and correspondences of a programme (HU-PRO-09 to 11). */
    public const REFERENT_VIEW = 'referent_view';

    /** @var string Action referent_edit: record a new revision of the curricular referents of a programme (HU-PRO-09). */
    public const REFERENT_EDIT = 'referent_edit';

    /** @var string Action catalog_manage. */
    public const CATALOG_MANAGE = 'catalog_manage';

    /** @var string Action catalog_verify. */
    public const CATALOG_VERIFY = 'catalog_verify';

    /** @var string Action outcome_edit: register a RAP or a draft revision of it (HU-PRO-10). */
    public const OUTCOME_EDIT = 'outcome_edit';

    /** @var string Action outcome_approve: approve a RAP revision or a correspondence RAI-RAP (HU-PRO-10, 11). */
    public const OUTCOME_APPROVE = 'outcome_approve';

    /** @var string Action plan_view: read a study plan, its participations and its history (HU-PLA-14, S5). */
    public const PLAN_VIEW = 'plan_view';

    /** @var string Action plan_edit: register a plan, classify it and manage its participations (HU-PLA-01, 02, 07, 09). */
    public const PLAN_EDIT = 'plan_edit';

    /** @var string Action plan_approve. */
    public const PLAN_APPROVE = 'plan_approve';

    /** @var string Action plan_verify. */
    public const PLAN_VERIFY = 'plan_verify';

    /** @var string Action subject_create: create a subject in the owner unit (HU-PLA-05). */
    public const SUBJECT_CREATE = 'subject_create';

    /** @var string Action subject_view: read the identity of a subject and the plans that take it (HU-PLA-09, S5). */
    public const SUBJECT_VIEW = 'subject_view';

    /** @var string Action subject_manage: edit, archive or delete the identity of a subject (HU-PLA-05, 15). */
    public const SUBJECT_MANAGE = 'subject_manage';

    /** @var string Action participation_adopt. */
    public const PARTICIPATION_ADOPT = 'participation_adopt';

    /** @var string Action contribution_confirm. */
    public const CONTRIBUTION_CONFIRM = 'contribution_confirm';

    /** @var string Action subjectrequest_create. */
    public const SUBJECTREQUEST_CREATE = 'subjectrequest_create';

    /** @var string Action subjectrequest_attend. */
    public const SUBJECTREQUEST_ATTEND = 'subjectrequest_attend';

    /** @var string Action syllabus_create: create the syllabus of a subject of the owner unit (HU-CAR-01). */
    public const SYLLABUS_CREATE = 'syllabus_create';

    /** @var string Action syllabus_view. */
    public const SYLLABUS_VIEW = 'syllabus_view';

    /** @var string Action syllabus_edit. */
    public const SYLLABUS_EDIT = 'syllabus_edit';

    /** @var string Action syllabus_submit. */
    public const SYLLABUS_SUBMIT = 'syllabus_submit';

    /** @var string Action syllabus_withdraw. */
    public const SYLLABUS_WITHDRAW = 'syllabus_withdraw';

    /** @var string Action syllabus_decide. */
    public const SYLLABUS_DECIDE = 'syllabus_decide';

    /** @var string Action syllabus_copy. */
    public const SYLLABUS_COPY = 'syllabus_copy';

    /** @var string Action syllabus_alert: records that the current revision needs an update (RN-CAR-41, CA-CAR-13.4, S18). */
    public const SYLLABUS_ALERT = 'syllabus_alert';

    /** @var string Action delivery_view. */
    public const DELIVERY_VIEW = 'delivery_view';

    /** @var string Action delivery_start. */
    public const DELIVERY_START = 'delivery_start';

    /** @var string Action delivery_edit. */
    public const DELIVERY_EDIT = 'delivery_edit';

    /** @var string Action delivery_comment. */
    public const DELIVERY_COMMENT = 'delivery_comment';

    /** @var string Action delivery_submit. */
    public const DELIVERY_SUBMIT = 'delivery_submit';

    /** @var string Action delivery_withdraw. */
    public const DELIVERY_WITHDRAW = 'delivery_withdraw';

    /** @var string Action delivery_decide. */
    public const DELIVERY_DECIDE = 'delivery_decide';

    /** @var string Action delivery_migrate: the assistant of migration from an earlier curricular version (HU-INS-13). */
    public const DELIVERY_MIGRATE = 'delivery_migrate';

    /** @var string Action delivery_relink: confirmation of the correspondence with a formal correction (HU-INS-12). */
    public const DELIVERY_RELINK = 'delivery_relink';

    /** @var string Action file_download. */
    public const FILE_DOWNLOAD = 'file_download';

    /** @var string Action request_create: a draft request of a subject of the owner unit (HU-SOL-01). */
    public const REQUEST_CREATE = 'request_create';

    /** @var string Action request_view: the request, its contexts and its checklist (HU-SOL-03, CA-SOL-03.9). */
    public const REQUEST_VIEW = 'request_view';

    /** @var string Action request_edit. */
    public const REQUEST_EDIT = 'request_edit';

    /** @var string Action request_send. */
    public const REQUEST_SEND = 'request_send';

    /** @var string Action request_withdraw. */
    public const REQUEST_WITHDRAW = 'request_withdraw';

    /** @var string Action request_cancel. */
    public const REQUEST_CANCEL = 'request_cancel';

    /** @var string Action request_exception. */
    public const REQUEST_EXCEPTION = 'request_exception';

    /** @var string Action request_decide. */
    public const REQUEST_DECIDE = 'request_decide';

    /** @var string Action package_view. */
    public const PACKAGE_VIEW = 'package_view';

    /** @var string Action tracking_view. */
    public const TRACKING_VIEW = 'tracking_view';

    /** @var string Action tracking_view_received. */
    public const TRACKING_VIEW_RECEIVED = 'tracking_view_received';

    /** @var string Action alerts_view. */
    public const ALERTS_VIEW = 'alerts_view';

    /** @var string Action history_view. */
    public const HISTORY_VIEW = 'history_view';

    /** @var string Action indicators_view. */
    public const INDICATORS_VIEW = 'indicators_view';

    /** @var string Action tracking_simulate. */
    public const TRACKING_SIMULATE = 'tracking_simulate';

    /** @var string Action tracking_observe: records an observation or a later finding on a project (S13). */
    public const TRACKING_OBSERVE = 'tracking_observe';

    /**
     * Every action, in the order of the permission matrix.
     *
     * @return string[]
     */
    public static function all(): array {
        return [
            self::UNIT_MANAGE,
            self::ASSIGNMENT_MANAGE_INSTITUTIONAL,
            self::ASSIGNMENT_MANAGE_TEAM,
            self::TEAM_VIEW,
            self::CATALOG_MANAGE,
            self::CATALOG_VERIFY,
            self::OUTCOME_EDIT,
            self::OUTCOME_APPROVE,
            self::PLAN_EDIT,
            self::PLAN_APPROVE,
            self::PLAN_VERIFY,
            self::SUBJECT_CREATE,
            self::PLAN_VIEW,
            self::SUBJECT_VIEW,
            self::SUBJECT_MANAGE,
            self::PARTICIPATION_ADOPT,
            self::CONTRIBUTION_CONFIRM,
            self::SUBJECTREQUEST_CREATE,
            self::SUBJECTREQUEST_ATTEND,
            self::SYLLABUS_CREATE,
            self::SYLLABUS_VIEW,
            self::SYLLABUS_EDIT,
            self::SYLLABUS_SUBMIT,
            self::SYLLABUS_WITHDRAW,
            self::SYLLABUS_DECIDE,
            self::SYLLABUS_COPY,
            self::SYLLABUS_ALERT,
            self::DELIVERY_VIEW,
            self::DELIVERY_START,
            self::DELIVERY_EDIT,
            self::DELIVERY_COMMENT,
            self::DELIVERY_SUBMIT,
            self::DELIVERY_WITHDRAW,
            self::DELIVERY_DECIDE,
            self::DELIVERY_MIGRATE,
            self::DELIVERY_RELINK,
            self::FILE_DOWNLOAD,
            self::REQUEST_CREATE,
            self::REQUEST_VIEW,
            self::REQUEST_EDIT,
            self::REQUEST_SEND,
            self::REQUEST_WITHDRAW,
            self::REQUEST_CANCEL,
            self::REQUEST_EXCEPTION,
            self::REQUEST_DECIDE,
            self::PACKAGE_VIEW,
            self::TRACKING_VIEW,
            self::TRACKING_VIEW_RECEIVED,
            self::ALERTS_VIEW,
            self::HISTORY_VIEW,
            self::INDICATORS_VIEW,
            self::TRACKING_SIMULATE,
            self::TRACKING_OBSERVE,
        ];
    }
}
