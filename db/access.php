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

/**
 * Capability definitions for local_syllabus.
 *
 * All capabilities live in the system context and only open the door for a type of actor.
 * The academic scope always comes from a current assignment in Syllabus (ADR-003), and every
 * check is made with doanything = false so that site administrators gain no academic authority.
 * Design reference: docs/diseno/capabilities.md.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$capabilities = [

    // Enter the plugin and see what the user's assignments allow.
    'local/syllabus:view' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW,
        ],
    ],

    // Authority actions inside a unit with a current assignment (academic lead, substitute, deanery delegate).
    'local/syllabus:lead' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW,
        ],
    ],

    // Edit, submit or comment inside an assignment (syllabus and input collaborators, disciplinary reviewer).
    'local/syllabus:contribute' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW,
        ],
    ],

    // Full read access to a supervised unit or to its approval alerts.
    'local/syllabus:supervise' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'user' => CAP_ALLOW,
        ],
    ],

    // Curriculum manager: units, qualified registration, institutional assignments and verifications.
    'local/syllabus:manageunits' => [
        'riskbitmask' => RISK_PERSONAL | RISK_CONFIG,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],

    // Curriculum manager: give a unit a manual code instead of the next automatic one (HU-PRO-03, D-072).
    'local/syllabus:setunitcode' => [
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [
            'manager' => CAP_ALLOW,
        ],
    ],

    // Technical administrator: load and archive catalogue items, institutional outcomes included.
    // No default archetype: site administrators hold it, and another role only if granted explicitly (D-070).
    'local/syllabus:managecatalogs' => [
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Read-only view of the whole plugin for site administrators (D-083): no academic authority, never a write.
    // No default archetype: site administrators pass with doanything, and every reading is recorded as admin_view.
    'local/syllabus:viewall' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // CREA reception: cross-unit reading and admissibility decisions. No default archetype.
    'local/syllabus:receive' => [
        'riskbitmask' => RISK_PERSONAL,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Manual exception to the request checklist (D-029). No academic authority. No default archetype.
    'local/syllabus:grantexception' => [
        'riskbitmask' => RISK_CONFIG,
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Operational indicators. No default archetype.
    'local/syllabus:viewindicators' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Change the states of the simulated tracking provider (pilot only, Q-52). No default archetype.
    'local/syllabus:simulatetracking' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Call package::adopt from the Virtualization plugin (D-052). No default archetype.
    'local/syllabus:adoptpackage' => [
        'captype' => 'write',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],

    // Call request::get_admitted from Virtualization scheduled tasks (D-052). No default archetype.
    'local/syllabus:readadmitted' => [
        'captype' => 'read',
        'contextlevel' => CONTEXT_SYSTEM,
        'archetypes' => [],
    ],
];
