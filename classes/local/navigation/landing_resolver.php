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

namespace local_syllabus\local\navigation;

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\access\validity_calculator;
use local_syllabus\local\time\institutional_clock;

/**
 * Entry of each user to Syllabus: which modules and units they see (HU-PRO-12, HU-GEN-11, HU-EQU-12).
 *
 * The server works it out from the current assignments of the user and their entry capabilities, never from Moodle
 * roles alone. Programmes (the institutional list of units) is for the curriculum manager, even with a single unit,
 * and for whoever has two or more units of full scope (RN-PRO-17); with a single one the user works in its context
 * (RN-PRO-18). Collaborators enter through the context of their assignments, without the institutional list, and see
 * only the modules of their role (RN-EQU-27, RN-EQU-19). Showing a module never authorises: each page checks again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class landing_resolver {
    /** @var string Module Programmes: the institutional list of units. */
    public const UNITS = 'units';

    /** @var string Module Study plans, of a programme. */
    public const PLANS = 'plans';

    /** @var string Module Common subjects, of a department. */
    public const COMMONSUBJECTS = 'commonsubjects';

    /** @var string Module Syllabi. */
    public const SYLLABI = 'syllabi';

    /** @var string Module Academic inputs. */
    public const INPUTS = 'inputs';

    /** @var string Module Virtualisation requests. */
    public const REQUESTS = 'requests';

    /** @var string Module Tracking. */
    public const TRACKING = 'tracking';

    /** @var string Header entry: curricular referents of a programme. */
    public const REFERENTS = 'referents';

    /** @var string Header entry: academic team. */
    public const TEAM = 'team';

    /** @var string Header entry: approvals. */
    public const APPROVALS = 'approvals';

    /** @var string Placeholder of the module of the unit type: Study plans or Common subjects. */
    private const OWN = 'own';

    /** @var string[] Order of the modules of a unit (RN-GEN-15). */
    public const MODULE_ORDER = [self::PLANS, self::COMMONSUBJECTS, self::SYLLABI, self::INPUTS, self::REQUESTS, self::TRACKING];

    /** @var string[] Order of the header entries of a unit. */
    public const HEADER_ORDER = [self::REFERENTS, self::TEAM, self::APPROVALS];

    /** @var string[] Roles of full scope over the unit (RN-PRO-17). */
    public const FULLSCOPE_ROLES = [
        policy::ROLE_RESPONSIBLE,
        policy::ROLE_SUBSTITUTE,
        policy::ROLE_SUPERVISOR,
        policy::ROLE_DEANERY,
    ];

    /**
     * Modules and header entries that each role opens in its unit (RN-EQU-27, RN-EQU-19, CA-EQU-12.2 to 12.4).
     *
     * The supervisor and the deanery read without the team or the approvals; collaborators have no tracking.
     */
    private const ROLE_ENTRIES = [
        policy::ROLE_RESPONSIBLE => [
            'modules' => [self::OWN, self::SYLLABI, self::INPUTS, self::REQUESTS, self::TRACKING],
            'header' => [self::REFERENTS, self::TEAM, self::APPROVALS],
        ],
        policy::ROLE_SUBSTITUTE => [
            'modules' => [self::OWN, self::SYLLABI, self::INPUTS, self::REQUESTS, self::TRACKING],
            'header' => [self::REFERENTS, self::TEAM, self::APPROVALS],
        ],
        policy::ROLE_SUPERVISOR => [
            'modules' => [self::OWN, self::SYLLABI, self::INPUTS, self::REQUESTS, self::TRACKING],
            'header' => [self::REFERENTS],
        ],
        policy::ROLE_DEANERY => [
            'modules' => [self::OWN, self::SYLLABI, self::TRACKING],
            'header' => [self::REFERENTS],
        ],
        policy::ROLE_SYLLABUSCOLLAB => ['modules' => [self::SYLLABI], 'header' => [self::REFERENTS]],
        policy::ROLE_INPUTCOLLAB => ['modules' => [self::INPUTS, self::SYLLABI], 'header' => [self::REFERENTS]],
        policy::ROLE_REVIEWER => ['modules' => [self::INPUTS], 'header' => []],
    ];

    /**
     * Works out the entry of a user.
     *
     * @param int $userid User.
     * @return array{units: bool, manager: bool, contexts: array<int, \stdClass>, landing: ?int}
     *         units: whether Programmes is shown; manager: whether it is shown with its actions; contexts: one per unit
     *         where the user has a current assignment (unit, roles, fullscope, modules, header), by unit code;
     *         landing: the only unit of full scope when the user works directly in its context.
     */
    public static function resolve(int $userid): array {
        $manager = permission_service::check($userid, action::UNIT_CREATE, target::new_unit('program'))->allowed;
        $contexts = self::contexts($userid);
        $fullscope = array_filter($contexts, fn(\stdClass $context): bool => $context->fullscope);
        $units = $manager || count($fullscope) >= 2
            || permission_service::check($userid, action::UNIT_VIEW, target::new_unit('program'))->allowed;
        $landing = !$units && count($fullscope) === 1 ? (int) reset($fullscope)->unit->id : null;
        return ['units' => $units, 'manager' => $manager, 'contexts' => $contexts, 'landing' => $landing];
    }

    /**
     * Units where the user has a current assignment, with the modules and header entries of their roles there.
     *
     * One query for the assignments with their units; the entry capability of each role is checked once.
     *
     * @param int $userid User.
     * @return array<int, \stdClass> Keyed by unit id, ordered by unit code.
     */
    public static function contexts(int $userid): array {
        global $DB;
        $now = institutional_clock::now();
        $sql = "SELECT a.id, a.role, a.unitid, a.timestart, a.timeend, a.timerevoked,
                       u.code, u.name, u.unittype, u.status
                  FROM {local_syllabus_assignment} a
                  JOIN {local_syllabus_unit} u ON u.id = a.unitid
                 WHERE a.userid = :userid AND (a.timerevoked = 0 OR a.timerevoked > :now)
              ORDER BY u.code, a.id";
        $context = \core\context\system::instance();
        $capabilities = [];
        $contexts = [];
        foreach ($DB->get_records_sql($sql, ['userid' => $userid, 'now' => $now]) as $row) {
            if (!isset(self::ROLE_ENTRIES[$row->role]) || !validity_calculator::is_active($row, $now)) {
                continue;
            }
            $capability = policy::role_capability($row->role);
            $capabilities[$capability] ??= has_capability($capability, $context, $userid, false);
            if (!$capabilities[$capability]) {
                continue;
            }
            $unitid = (int) $row->unitid;
            $contexts[$unitid] ??= (object) [
                'unit' => (object) ['id' => $unitid, 'code' => $row->code, 'name' => $row->name, 'unittype' => $row->unittype,
                    'status' => (int) $row->status],
                'roles' => [],
                'fullscope' => false,
                'modules' => [],
                'header' => [],
            ];
            $entry = $contexts[$unitid];
            $entry->roles[$row->role] = $row->role;
            $entry->fullscope = $entry->fullscope || in_array($row->role, self::FULLSCOPE_ROLES, true);
            $own = $row->unittype === 'program' ? self::PLANS : self::COMMONSUBJECTS;
            foreach (self::ROLE_ENTRIES[$row->role]['modules'] as $module) {
                $module = $module === self::OWN ? $own : $module;
                $entry->modules[$module] = $module;
            }
            foreach (self::ROLE_ENTRIES[$row->role]['header'] as $header) {
                // Referents exist only in the formal programme (D-042).
                if ($header !== self::REFERENTS || $row->unittype === 'program') {
                    $entry->header[$header] = $header;
                }
            }
        }
        foreach ($contexts as $entry) {
            $entry->roles = array_values($entry->roles);
            $entry->modules = array_values(array_intersect(self::MODULE_ORDER, $entry->modules));
            $entry->header = array_values(array_intersect(self::HEADER_ORDER, $entry->header));
        }
        return $contexts;
    }
}
