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
 * Permission matrix of Syllabus (docs/diseno/capabilities.md, sections 3 and 4).
 *
 * Each action lists who may perform it: institutional grants (a capability alone, for the
 * curriculum manager, the technical administrator and CREA reception) and assignment grants
 * (a role of local_syllabus_assignment whose scope covers the record, plus the entry capability
 * of that role). Optional conditions: authority (D-015, D-017), unit types (D-042), states of the
 * record (docs/diseno/estados.md) and the rule of D-060 for inputs.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class policy {
    /** @var string Academic lead of the unit. */
    public const ROLE_RESPONSIBLE = 'responsible';

    /** @var string Temporary substitute of the academic lead (D-015). */
    public const ROLE_SUBSTITUTE = 'substitute';

    /** @var string Deanery: receives the approval alerts of the unit (Q-35). */
    public const ROLE_DEANERY = 'deanery';

    /** @var string Academic supervisor: full read access to the unit. */
    public const ROLE_SUPERVISOR = 'supervisor';

    /** @var string Syllabus collaborator of a subject. */
    public const ROLE_SYLLABUSCOLLAB = 'syllabuscollab';

    /** @var string Inputs collaborator of a subject. */
    public const ROLE_INPUTCOLLAB = 'inputcollab';

    /** @var string Disciplinary reviewer of a delivery. */
    public const ROLE_REVIEWER = 'reviewer';

    /** @var string Scope of a role: the whole unit. */
    public const SCOPE_UNIT = 'unit';

    /** @var string Scope of a role: one subject of the unit. */
    public const SCOPE_SUBJECT = 'subject';

    /** @var string Scope of a role: one delivery. */
    public const SCOPE_DELIVERY = 'delivery';

    /** @var string[] Roles of the column RA: the academic lead or the current substitute. */
    public const LEAD_ROLES = [self::ROLE_RESPONSIBLE, self::ROLE_SUBSTITUTE];

    /** @var string Capability of the curriculum manager. */
    private const CAP_MANAGEUNITS = 'local/syllabus:manageunits';

    /** @var string Capability of CREA reception. */
    private const CAP_RECEIVE = 'local/syllabus:receive';

    /** @var string Capacity of the technical administrator, recorded in the history. */
    public const CAPACITY_TECHADMIN = 'techadmin';

    /**
     * @var string[] Technical capabilities that Moodle site administrators hold without a role (D-070).
     * Every other capability, academic or not, is checked with doanything = false (ADR-003, T-02).
     */
    public const SITEADMIN_CAPABILITIES = ['local/syllabus:managecatalogs'];

    /**
     * Roles of an assignment: entry capability, scope and capacity recorded in the history.
     *
     * Capacities follow the vocabulary of local_syllabus_decision.capacity (max 12 characters).
     */
    private const ROLES = [
        self::ROLE_RESPONSIBLE => ['capability' => 'local/syllabus:lead', 'scope' => self::SCOPE_UNIT, 'capacity' => 'principal'],
        self::ROLE_SUBSTITUTE => ['capability' => 'local/syllabus:lead', 'scope' => self::SCOPE_UNIT, 'capacity' => 'substitute'],
        self::ROLE_DEANERY => ['capability' => 'local/syllabus:supervise', 'scope' => self::SCOPE_UNIT, 'capacity' => 'deanery'],
        self::ROLE_SUPERVISOR => [
            'capability' => 'local/syllabus:supervise',
            'scope' => self::SCOPE_UNIT,
            'capacity' => 'supervisor',
        ],
        self::ROLE_SYLLABUSCOLLAB => [
            'capability' => 'local/syllabus:contribute',
            'scope' => self::SCOPE_SUBJECT,
            'capacity' => 'collaborator',
        ],
        self::ROLE_INPUTCOLLAB => [
            'capability' => 'local/syllabus:contribute',
            'scope' => self::SCOPE_SUBJECT,
            'capacity' => 'collaborator',
        ],
        self::ROLE_REVIEWER => [
            'capability' => 'local/syllabus:contribute',
            'scope' => self::SCOPE_DELIVERY,
            'capacity' => 'reviewer',
        ],
    ];

    /**
     * Rules per action. Keys: institutional (capability => capacity), roles, authority, unittypes, states, inputrule.
     *
     * @return array[]
     */
    private static function rules(): array {
        $lead = self::LEAD_ROLES;
        $su = self::ROLE_SUPERVISOR;
        $cc = self::ROLE_SYLLABUSCOLLAB;
        $ci = self::ROLE_INPUTCOLLAB;
        $rd = self::ROLE_REVIEWER;
        $gc = [self::CAP_MANAGEUNITS => 'manager'];
        $cr = [self::CAP_RECEIVE => 'crea'];
        $program = ['program'];

        return [
            action::UNIT_CREATE => ['institutional' => $gc],
            action::UNIT_MANAGE => ['institutional' => $gc, 'states' => [target::STATUS_ACTIVE]],
            action::UNIT_REACTIVATE => ['institutional' => $gc, 'states' => [target::STATUS_ARCHIVED]],
            action::UNIT_VIEW => ['roles' => array_merge($lead, [$su, self::ROLE_DEANERY]), 'institutional' => $gc + $cr],
            action::UNIT_CODE_ASSIGN => ['institutional' => ['local/syllabus:setunitcode' => 'manager']],
            action::ASSIGNMENT_MANAGE_INSTITUTIONAL => ['institutional' => $gc],
            action::ASSIGNMENT_MANAGE_TEAM => ['roles' => $lead, 'authority' => true],
            action::CATALOG_MANAGE => ['institutional' => ['local/syllabus:managecatalogs' => self::CAPACITY_TECHADMIN]],
            action::CATALOG_VERIFY => ['institutional' => $gc],
            action::OUTCOME_EDIT => ['roles' => $lead, 'unittypes' => $program],
            action::OUTCOME_APPROVE => ['roles' => $lead, 'authority' => true, 'unittypes' => $program],
            action::PLAN_EDIT => ['roles' => $lead, 'unittypes' => $program],
            action::PLAN_APPROVE => ['roles' => $lead, 'authority' => true, 'unittypes' => $program],
            action::PLAN_VERIFY => ['institutional' => $gc, 'unittypes' => $program],
            action::SUBJECT_CREATE => ['roles' => $lead],
            action::PARTICIPATION_ADOPT => ['roles' => $lead, 'unittypes' => $program],
            action::CONTRIBUTION_CONFIRM => ['roles' => $lead, 'unittypes' => $program],
            action::SUBJECTREQUEST_CREATE => ['roles' => $lead, 'unittypes' => $program],
            action::SUBJECTREQUEST_ATTEND => ['roles' => $lead, 'unittypes' => ['department']],
            action::SYLLABUS_VIEW => ['roles' => array_merge($lead, [$su, $cc, $ci]), 'institutional' => $cr],
            action::SYLLABUS_EDIT => ['roles' => array_merge($lead, [$cc]), 'states' => ['draft']],
            action::SYLLABUS_SUBMIT => ['roles' => array_merge($lead, [$cc]), 'states' => ['draft']],
            action::SYLLABUS_WITHDRAW => ['roles' => array_merge($lead, [$cc]), 'states' => ['pending']],
            action::SYLLABUS_DECIDE => ['roles' => $lead, 'authority' => true, 'states' => ['pending']],
            action::SYLLABUS_COPY => ['roles' => $lead],
            action::DELIVERY_VIEW => ['roles' => array_merge($lead, [$su, $ci, $rd]), 'institutional' => $cr],
            action::DELIVERY_START => ['roles' => $lead],
            action::DELIVERY_EDIT => ['roles' => array_merge($lead, [$ci]), 'states' => ['draft'], 'inputrule' => true],
            action::DELIVERY_COMMENT => ['roles' => array_merge($lead, [$rd]), 'states' => ['draft', 'pending']],
            action::DELIVERY_SUBMIT => ['roles' => array_merge($lead, [$ci]), 'states' => ['draft'], 'inputrule' => true],
            action::DELIVERY_WITHDRAW => ['roles' => array_merge($lead, [$ci]), 'states' => ['pending'], 'inputrule' => true],
            action::DELIVERY_DECIDE => ['roles' => $lead, 'authority' => true, 'states' => ['pending']],
            action::FILE_DOWNLOAD => ['roles' => array_merge($lead, [$su, $ci, $rd]), 'institutional' => $cr],
            action::REQUEST_EDIT => ['roles' => $lead, 'states' => ['draft', 'returned']],
            action::REQUEST_SEND => ['roles' => $lead, 'authority' => true, 'states' => ['draft']],
            action::REQUEST_WITHDRAW => ['roles' => $lead, 'states' => ['sent']],
            action::REQUEST_CANCEL => ['roles' => $lead, 'states' => ['draft', 'returned']],
            action::REQUEST_EXCEPTION => [
                'institutional' => ['local/syllabus:grantexception' => self::CAPACITY_TECHADMIN],
                'states' => ['draft'],
            ],
            action::REQUEST_DECIDE => ['institutional' => $cr, 'states' => ['sent', 'admitted']],
            action::PACKAGE_VIEW => ['roles' => array_merge($lead, [$su]), 'institutional' => $cr],
            action::TRACKING_VIEW => ['roles' => array_merge($lead, [$su]), 'institutional' => $cr],
            action::TRACKING_VIEW_RECEIVED => ['roles' => array_merge($lead, [$su])],
            action::ALERTS_VIEW => ['roles' => array_merge($lead, [$su, self::ROLE_DEANERY])],
            action::HISTORY_VIEW => ['roles' => array_merge($lead, [$su, $cc, $ci]), 'institutional' => $cr + $gc],
            action::INDICATORS_VIEW => ['institutional' => ['local/syllabus:viewindicators' => 'indicators']],
            action::TRACKING_SIMULATE => ['institutional' => ['local/syllabus:simulatetracking' => 'operator']],
        ];
    }

    /**
     * Rule of an action, with every key present.
     *
     * @param string $action One of the constants of action.
     * @return array{institutional: array<string, string>, roles: string[], authority: bool, unittypes: string[],
     *               states: string[], inputrule: bool}
     * @throws \coding_exception If the action is unknown.
     */
    public static function rule(string $action): array {
        static $rules = null;
        $rules = $rules ?? self::rules();
        if (!isset($rules[$action])) {
            throw new \coding_exception('Unknown Syllabus action: ' . $action);
        }
        return $rules[$action] + [
            'institutional' => [],
            'roles' => [],
            'authority' => false,
            'unittypes' => [],
            'states' => [],
            'inputrule' => false,
        ];
    }

    /**
     * Every assignment role.
     *
     * @return string[]
     */
    public static function roles(): array {
        return array_keys(self::ROLES);
    }

    /**
     * Entry capability of an assignment role.
     *
     * @param string $role Assignment role.
     * @return string
     */
    public static function role_capability(string $role): string {
        return self::role($role)['capability'];
    }

    /**
     * Scope of an assignment role: unit, subject or delivery.
     *
     * @param string $role Assignment role.
     * @return string
     */
    public static function role_scope(string $role): string {
        return self::role($role)['scope'];
    }

    /**
     * Capacity recorded in the history when the user acts with an assignment role.
     *
     * @param string $role Assignment role.
     * @return string
     */
    public static function capacity(string $role): string {
        return self::role($role)['capacity'];
    }

    /**
     * Definition of an assignment role.
     *
     * @param string $role Assignment role.
     * @return array
     * @throws \coding_exception If the role is unknown.
     */
    private static function role(string $role): array {
        if (!isset(self::ROLES[$role])) {
            throw new \coding_exception('Unknown Syllabus assignment role: ' . $role);
        }
        return self::ROLES[$role];
    }
}
