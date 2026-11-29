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
 * Helpers of the upgrade steps of local_syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Removes the grant of local/syllabus:managecatalogs that the manager archetype received at installation (D-070).
 *
 * Only roles of the manager archetype, in the system context, are touched, and only when the grant
 * was written while the plugin was being installed (according to the upgrade log): that is the
 * inherited grant. A grant written later was given on purpose (a copy of the manager role, an edit
 * in Define roles) and is kept, so are the grants of every other role and every override in other
 * contexts. Site administrators keep the capability without a role (policy::SITEADMIN_CAPABILITIES).
 *
 * @return array{removed: string[], kept: string[]} Short names of the roles whose grant was removed or kept.
 */
function local_syllabus_remove_inherited_managecatalogs(): array {
    global $DB;

    $capability = 'local/syllabus:managecatalogs';
    $context = \context_system::instance();
    $window = local_syllabus_installation_window();
    $result = ['removed' => [], 'kept' => []];

    foreach (get_archetype_roles('manager') as $role) {
        $grant = $DB->get_record('role_capabilities', [
            'roleid' => $role->id,
            'contextid' => $context->id,
            'capability' => $capability,
        ]);
        if (!$grant || (int) $grant->permission !== CAP_ALLOW) {
            continue;
        }
        $inherited = $window && (int) $grant->timemodified >= $window[0] && (int) $grant->timemodified <= $window[1];
        if ($inherited) {
            unassign_capability($capability, $role->id, $context->id);
            $result['removed'][] = $role->shortname;
        } else {
            $result['kept'][] = $role->shortname;
        }
    }
    if ($result['removed']) {
        $context->mark_dirty();
    }
    return $result;
}

/**
 * Time span in which the plugin was installed, from the upgrade log, with one minute of margin.
 *
 * @return int[]|null [start, end], or null when the log no longer holds the installation.
 */
function local_syllabus_installation_window(): ?array {
    global $DB;

    $select = 'plugin = :plugin AND info = :info';
    $start = $DB->get_field_select('upgrade_log', 'MIN(timemodified)', $select, [
        'plugin' => 'local_syllabus',
        'info' => 'Starting plugin installation',
    ]);
    $end = $DB->get_field_select('upgrade_log', 'MIN(timemodified)', $select, [
        'plugin' => 'local_syllabus',
        'info' => 'Plugin installed',
    ]);
    if (!$start || !$end) {
        return null;
    }
    return [(int) $start - MINSECS, (int) $end + MINSECS];
}
