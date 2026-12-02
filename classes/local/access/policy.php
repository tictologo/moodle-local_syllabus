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

    /** @var string Read-only view of the whole plugin (D-083); site administrators hold it with doanything. */
    public const VIEWALL_CAPABILITY = 'local/syllabus:viewall';

    /** @var string Capacity of a reading done only through VIEWALL_CAPABILITY, recorded as admin_view (D-083). */
    public const CAPACITY_ADMINVIEW = 'adminview';

    /** @var string[] The consulting actions (*_view) that VIEWALL_CAPABILITY opens; never a write nor a file of a delivery (D-083). */
    public const VIEWALL_ACTIONS = [
        action::UNIT_VIEW, action::TEAM_VIEW, action::REFERENT_VIEW, action::PLAN_VIEW, action::SUBJECT_VIEW,
        action::SYLLABUS_VIEW, action::DELIVERY_VIEW, action::REQUEST_VIEW, action::PACKAGE_VIEW, action::TRACKING_VIEW,
        action::ALERTS_VIEW, action::HISTORY_VIEW, action::INDICATORS_VIEW,
    ];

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
     * Entity types of the target that each action expects; null accepts any type.
     *
     * Types are table names without the local_syllabus_ prefix. Entry points of later sessions add
     * the types they load here (for instance a catalog item, entity id 0 when it is created).
     * A target of another type is denied with the reason target (ADR-003).
     */
    private const TARGETS = [
        action::UNIT_CREATE => [target::UNIT],
        action::UNIT_MANAGE => [target::UNIT],
        action::UNIT_REACTIVATE => [target::UNIT],
        action::UNIT_VIEW => [target::UNIT],
        action::UNIT_CODE_ASSIGN => [target::UNIT],
        action::ASSIGNMENT_MANAGE_INSTITUTIONAL => [target::UNIT],
        action::ASSIGNMENT_MANAGE_TEAM => [target::UNIT],
        action::TEAM_VIEW => [target::UNIT],
        action::REFERENT_VIEW => [target::UNIT],
        action::REFERENT_EDIT => [target::UNIT],
        // Simple catalogue elements and revisions of a RAI (S2, HU-PRO-07 and 08).
        action::CATALOG_MANAGE => ['catalog_item', 'outcome_rev'],
        action::CATALOG_VERIFY => ['catalog_item', 'outcome_rev'],
        action::OUTCOME_EDIT => [target::OUTCOME_REVISION],
        action::OUTCOME_APPROVE => [target::OUTCOME_REVISION],
        action::PLAN_VIEW => [target::PLAN],
        action::PLAN_EDIT => [target::PLAN],
        action::PLAN_APPROVE => [target::PLAN_REVISION],
        action::PLAN_VERIFY => [target::PLAN],
        action::SUBJECT_CREATE => [target::UNIT],
        action::SUBJECT_VIEW => [target::SUBJECT],
        action::SUBJECT_MANAGE => [target::SUBJECT],
        action::PARTICIPATION_ADOPT => ['participation'],
        action::CONTRIBUTION_CONFIRM => ['contribution'],
        action::SUBJECTREQUEST_CREATE => ['subject_request'],
        action::SUBJECTREQUEST_ATTEND => ['subject_request'],
        action::SYLLABUS_CREATE => [target::SUBJECT],
        action::SYLLABUS_VIEW => [target::SYLLABUS_REVISION],
        action::SYLLABUS_EDIT => [target::SYLLABUS_REVISION],
        action::SYLLABUS_SUBMIT => [target::SYLLABUS_REVISION],
        action::SYLLABUS_WITHDRAW => [target::SYLLABUS_REVISION],
        action::SYLLABUS_DECIDE => [target::SYLLABUS_REVISION],
        action::SYLLABUS_COPY => [target::SUBJECT],
        action::SYLLABUS_ALERT => [target::SYLLABUS_REVISION],
        action::DELIVERY_VIEW => [target::DELIVERY],
        action::DELIVERY_START => [target::SUBJECT],
        action::DELIVERY_EDIT => [target::DELIVERY],
        action::DELIVERY_COMMENT => [target::DELIVERY],
        action::DELIVERY_SUBMIT => [target::DELIVERY],
        action::DELIVERY_WITHDRAW => [target::DELIVERY],
        action::DELIVERY_DECIDE => [target::DELIVERY],
        action::DELIVERY_MIGRATE => [target::DELIVERY],
        action::DELIVERY_RELINK => [target::DELIVERY],
        action::FILE_DOWNLOAD => [target::DELIVERY],
        action::REQUEST_CREATE => [target::SUBJECT],
        action::REQUEST_VIEW => [target::REQUEST],
        action::REQUEST_EDIT => [target::REQUEST],
        action::REQUEST_SEND => [target::REQUEST],
        action::REQUEST_WITHDRAW => [target::REQUEST],
        action::REQUEST_CANCEL => [target::REQUEST],
        action::REQUEST_EXCEPTION => [target::REQUEST],
        action::REQUEST_DECIDE => [target::REQUEST],
        action::PACKAGE_VIEW => ['package', target::REQUEST],
        action::TRACKING_VIEW => [target::UNIT, 'request'],
        action::TRACKING_VIEW_RECEIVED => [target::UNIT, 'request'],
        action::ALERTS_VIEW => [target::UNIT],
        action::HISTORY_VIEW => null,
        action::INDICATORS_VIEW => [target::UNIT],
        action::TRACKING_SIMULATE => ['request'],
        action::TRACKING_OBSERVE => ['request'],
    ];

    /**
     * Rules per action. Keys: institutional (capability => capacity), roles, authority, unittypes, states, inputrule and
     * rolestates (role => states, which replace the states of the action for that role) and unitwide (an assignment
     * to a subject or delivery of the unit covers the whole unit: only for reading what the unit shares, D-077).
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
        $planunits = ['program', 'continuing'];

        return [
            action::UNIT_CREATE => ['institutional' => $gc],
            action::UNIT_MANAGE => ['institutional' => $gc, 'states' => [target::STATUS_ACTIVE]],
            action::UNIT_REACTIVATE => ['institutional' => $gc, 'states' => [target::STATUS_ARCHIVED]],
            action::UNIT_VIEW => ['roles' => array_merge($lead, [$su, self::ROLE_DEANERY]), 'institutional' => $gc + $cr],
            action::UNIT_CODE_ASSIGN => ['institutional' => ['local/syllabus:setunitcode' => 'manager']],
            // Assignments are written only in active units: an archived unit is read only (CA-PRO-05.3).
            action::ASSIGNMENT_MANAGE_INSTITUTIONAL => ['institutional' => $gc, 'states' => [target::STATUS_ACTIVE]],
            action::ASSIGNMENT_MANAGE_TEAM => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The team view is for whoever manages it; the supervisor reads the unit without it (CA-EQU-12.4).
            action::TEAM_VIEW => ['roles' => $lead, 'institutional' => $gc],
            action::CATALOG_MANAGE => ['institutional' => ['local/syllabus:managecatalogs' => self::CAPACITY_TECHADMIN]],
            action::CATALOG_VERIFY => ['institutional' => $gc],
            // Referents of the formal programme (D-042): every role of the unit reads them from the header (RN-PRO-18,
            // CA-PRO-09.4); only the academic lead records them, and only while the unit is active (CA-PRO-05.3).
            action::REFERENT_VIEW => [
                'roles' => array_merge($lead, [$su, self::ROLE_DEANERY, $cc, $ci]),
                'institutional' => $gc + $cr,
                'unittypes' => $program,
                'unitwide' => true,
            ],
            // During a substitution the principal keeps reading only (D-015): every write of the programme needs the
            // authority, not only approving and sending (answer to the review of S3 and S4, D-078).
            action::REFERENT_EDIT => [
                'roles' => $lead,
                'authority' => true,
                'unittypes' => $program,
                'states' => [target::STATUS_ACTIVE],
            ],
            action::OUTCOME_EDIT => ['roles' => $lead, 'authority' => true, 'unittypes' => $program],
            action::OUTCOME_APPROVE => ['roles' => $lead, 'authority' => true, 'unittypes' => $program],
            // Plans exist in programmes and in continuing programmes, never in departments (CA-PLA-01.4, CA-PLA-01.7).
            // Only the actors of the approved matrix read them (capabilities.md §4, HU-PLA-14): the lead or substitute,
            // the supervisor and the institutional readers. A collaborator of one subject or the deanery does not read
            // every plan of the unit nor its acts (review of S5 to S7, finding 1). The operations allowed by the
            // classification are checked by the plan service with the table of D-020.
            action::PLAN_VIEW => [
                'roles' => array_merge($lead, [$su]),
                'institutional' => $gc + $cr,
                'unittypes' => $planunits,
                'unitwide' => true,
            ],
            action::PLAN_EDIT => [
                'roles' => $lead,
                'authority' => true,
                'unittypes' => $planunits,
                'states' => [target::STATUS_ACTIVE, 'current', 'transition'],
            ],
            // Approve or return a pending revision of the plan with its act (HU-PLA-03, HU-APR-03, 06): only the lead
            // or the current substitute, with the authority at the instant (D-015, D-017). The programme of continuing
            // education approves its plans with the act of the body that approves the offer too (Q-54 d).
            action::PLAN_APPROVE => [
                'roles' => $lead,
                'authority' => true,
                'unittypes' => $planunits,
                'states' => ['pending'],
            ],
            // The institutional verification of an approved plan is the curriculum manager's, never the lead's (HU-PLA-04).
            action::PLAN_VERIFY => [
                'institutional' => $gc,
                'unittypes' => $program,
                'states' => ['current', 'transition', 'historic'],
            ],
            action::SUBJECT_CREATE => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The identity of a subject is read by every role of its unit and by the curriculum manager; a programme
            // that takes a common subject reads it through its plan (D-012). Only the owner unit manages it (D-001).
            action::SUBJECT_VIEW => [
                'roles' => array_merge($lead, [$su, self::ROLE_DEANERY, $cc, $ci, $rd]),
                'institutional' => $gc + $cr,
                'unitwide' => true,
            ],
            action::SUBJECT_MANAGE => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            action::PARTICIPATION_ADOPT => ['roles' => $lead, 'unittypes' => $program],
            action::CONTRIBUTION_CONFIRM => ['roles' => $lead, 'unittypes' => $program],
            // A programme asks a department for a new subject; the department attends a sent request (HU-PLA-10, D-011).
            // Both are writes of the unit: they need the authority and an active unit (D-078, CA-PRO-05.3).
            action::SUBJECTREQUEST_CREATE => [
                'roles' => $lead,
                'authority' => true,
                'unittypes' => $program,
                'states' => [target::STATUS_ACTIVE],
            ],
            action::SUBJECTREQUEST_ATTEND => [
                'roles' => $lead,
                'authority' => true,
                'unittypes' => ['department'],
                'states' => ['sent'],
            ],
            // Only the academic lead of the owner unit creates the syllabus of an active subject (HU-CAR-01, D-001): a
            // programme that takes a common subject never does (CA-CAR-16.2). During a substitution the principal only
            // reads (D-078).
            action::SYLLABUS_CREATE => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The inputs collaborator reads the complete applicable syllabus, never drafts of others (RN-EQU-18, CA-EQU-04.2).
            // The curriculum manager reads by capability (matrix of HU-CAR-16); CREA reads drafts too (D-002).
            // The disciplinary reviewer reads only the revision linked to its delivery (CA-INS-10.1).
            action::SYLLABUS_VIEW => [
                'roles' => array_merge($lead, [$su, $cc, $ci, $rd]),
                'institutional' => $cr + $gc,
                'rolestates' => [$ci => ['current', 'historic'], $rd => ['current', 'historic']],
            ],
            // Only a working revision in draft changes; pending, current and historic ones are fixed (CA-CAR-17.2). The
            // principal lead displaced by a substitute only reads (D-078); the collaborator writes within the dates of
            // the assignment of the subject (CA-CAR-03.6).
            action::SYLLABUS_EDIT => ['roles' => array_merge($lead, [$cc]), 'authority' => true, 'states' => ['draft']],
            action::SYLLABUS_SUBMIT => ['roles' => array_merge($lead, [$cc]), 'authority' => true, 'states' => ['draft']],
            // The author with a current assignment or the academic lead withdraws (D-034); the engine checks the
            // authorship of a collaborator, and a principal displaced by a substitute does not act (D-078).
            action::SYLLABUS_WITHDRAW => ['roles' => array_merge($lead, [$cc]), 'authority' => true, 'states' => ['pending']],
            action::SYLLABUS_DECIDE => ['roles' => $lead, 'authority' => true, 'states' => ['pending']],
            // Duplicating a syllabus creates the syllabus of the target subject (HU-CAR-14, D-026): the same rule as creating
            // it; the source must also be readable (SYLLABUS_VIEW, checked by the service).
            action::SYLLABUS_COPY => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The academic lead of the owner unit records that the current revision needs an update, with a reason; the
            // revision stays current (RN-CAR-41, QN-CAR-4, CA-CAR-13.4). The service refuses it on an archived unit or subject.
            action::SYLLABUS_ALERT => ['roles' => $lead, 'authority' => true, 'states' => ['current']],
            // Inputs (S9): CREA reads every delivery, drafts too (D-002); the instructional designer does not (D-035).
            action::DELIVERY_VIEW => ['roles' => array_merge($lead, [$su, $ci, $rd]), 'institutional' => $cr],
            // Only the academic lead of the owner unit starts a delivery, with the authority, on an active subject
            // (QN-INS-7, D-001, D-078): a receiving programme never does (CA-INS-01.6).
            action::DELIVERY_START => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The lead writes and submits only when the subject has no current inputs collaborator (D-060), and the
            // principal displaced by a substitute only reads (D-078).
            action::DELIVERY_EDIT => [
                'roles' => array_merge($lead, [$ci]),
                'authority' => true,
                'states' => ['draft'],
                'inputrule' => true,
            ],
            // The principal displaced by a substitute only reads the comments (D-078); the authority rule binds only principals.
            action::DELIVERY_COMMENT => [
                'roles' => array_merge($lead, [$rd]),
                'authority' => true,
                'states' => ['draft', 'pending'],
            ],
            action::DELIVERY_SUBMIT => [
                'roles' => array_merge($lead, [$ci]),
                'authority' => true,
                'states' => ['draft'],
                'inputrule' => true,
            ],
            // The author with a current assignment or the academic lead withdraws a pending delivery (D-034), also when
            // the subject has an inputs collaborator; the engine checks the authorship of a collaborator.
            action::DELIVERY_WITHDRAW => ['roles' => array_merge($lead, [$ci]), 'authority' => true, 'states' => ['pending']],
            action::DELIVERY_DECIDE => ['roles' => $lead, 'authority' => true, 'states' => ['pending']],
            // The academic lead, or the inputs collaborator with a current assignment, migrates a delivery of an earlier
            // curricular version in any state (QN-INS-5, CA-INS-13.8); only the lead confirms the correspondence with a
            // formal correction (CA-INS-12.6). An archived subject or unit does neither.
            action::DELIVERY_MIGRATE => [
                'roles' => array_merge($lead, [$ci]),
                'authority' => true,
                'states' => ['draft', 'pending', 'approved', 'superseded'],
            ],
            action::DELIVERY_RELINK => ['roles' => $lead, 'authority' => true, 'states' => ['draft', 'approved']],
            action::FILE_DOWNLOAD => ['roles' => array_merge($lead, [$su, $ci, $rd]), 'institutional' => $cr],
            // Requests to CREA (S11): only the academic lead of the owner unit, or the current substitute, prepares and
            // sends them (RN-SOL-05, D-001, D-012); the principal displaced by a substitute only reads (D-015, D-078).
            action::REQUEST_CREATE => ['roles' => $lead, 'authority' => true, 'states' => [target::STATUS_ACTIVE]],
            // The supervisor reads the request and its checklist (CA-SOL-03.9); CREA reception reads it (HU-SOL-11), and the
            // technical administrator with the capability of exception reads what the exception covers (HU-SOL-07).
            // The curriculum manager reads every request too, never writes it nor reads the deliveries (D-095 b, S17).
            action::REQUEST_VIEW => [
                'roles' => array_merge($lead, [$su]),
                'institutional' => $cr + ['local/syllabus:grantexception' => self::CAPACITY_TECHADMIN] + $gc,
            ],
            action::REQUEST_EDIT => ['roles' => $lead, 'authority' => true, 'states' => ['draft', 'returned']],
            action::REQUEST_SEND => ['roles' => $lead, 'authority' => true, 'states' => ['draft']],
            action::REQUEST_WITHDRAW => ['roles' => $lead, 'authority' => true, 'states' => ['sent']],
            // An archived subject among the items does not trap the others: its owner may still cancel (Codex S16-S19, H4).
            action::REQUEST_CANCEL => [
                'roles' => $lead,
                'authority' => true,
                'states' => ['draft', 'returned', target::STATUS_ITEM_ARCHIVED],
            ],
            action::REQUEST_EXCEPTION => [
                'institutional' => ['local/syllabus:grantexception' => self::CAPACITY_TECHADMIN],
                // Only on a draft (capabilities.md, note 10): a returned request goes back to draft when corrected.
                'states' => ['draft'],
            ],
            action::REQUEST_DECIDE => ['institutional' => $cr, 'states' => ['sent', 'admitted']],
            action::PACKAGE_VIEW => ['roles' => array_merge($lead, [$su]), 'institutional' => $cr],
            action::TRACKING_VIEW => ['roles' => array_merge($lead, [$su]), 'institutional' => $cr],
            action::TRACKING_VIEW_RECEIVED => ['roles' => array_merge($lead, [$su])],
            action::ALERTS_VIEW => ['roles' => array_merge($lead, [$su, self::ROLE_DEANERY])],
            action::HISTORY_VIEW => ['roles' => array_merge($lead, [$su, $cc, $ci]), 'institutional' => $cr + $gc],
            // Operational indicators (HU-SEG-13, QN-SEG-3): the academic lead and the supervisor of their unit; CREA reception
            // and the curriculum manager with the capability, for every unit (CA-SEG-13.4).
            action::INDICATORS_VIEW => [
                'roles' => array_merge($lead, [$su]),
                'institutional' => ['local/syllabus:viewindicators' => 'indicators'],
            ],
            action::TRACKING_SIMULATE => ['institutional' => ['local/syllabus:simulatetracking' => 'operator']],
            // Observations and later findings are the academic lead's of the owner unit (RN-SEG-10, D-012): never the
            // supervisor, the collaborators nor a receiving programme; the principal displaced by a substitute only reads.
            // The unit and the subject must be active: the target of an admitted request of an archived unit is archived.
            action::TRACKING_OBSERVE => ['roles' => $lead, 'authority' => true, 'states' => ['admitted']],
        ];
    }

    /**
     * Rule of an action, with every key present.
     *
     * @param string $action One of the constants of action.
     * @return array{institutional: array<string, string>, roles: string[], authority: bool, unittypes: string[],
     *               states: string[], inputrule: bool, rolestates: array<string, string[]>, unitwide: bool,
     *               targets: string[]|null}
     * @throws \coding_exception If the action is unknown or has no expected target type.
     */
    public static function rule(string $action): array {
        static $rules = null;
        $rules = $rules ?? self::rules();
        if (!isset($rules[$action]) || !array_key_exists($action, self::TARGETS)) {
            throw new \coding_exception('Unknown Syllabus action: ' . $action);
        }
        return $rules[$action] + [
            'targets' => self::TARGETS[$action],
            'institutional' => [],
            'roles' => [],
            'authority' => false,
            'unittypes' => [],
            'states' => [],
            'inputrule' => false,
            'rolestates' => [],
            'unitwide' => false,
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
