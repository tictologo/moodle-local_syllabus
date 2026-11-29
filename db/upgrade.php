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
 * Upgrade steps of local_syllabus.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/upgradelib.php');

/**
 * Upgrades local_syllabus from an older version.
 *
 * @param int|float $oldversion Version installed before the upgrade.
 * @return bool
 */
function xmldb_local_syllabus_upgrade($oldversion) {
    global $OUTPUT;

    if ($oldversion < 2026112901.01) {
        // D-070: the manager archetype no longer holds managecatalogs. Moodle does not withdraw a grant
        // that an archetype gave at installation, so the inherited grant is removed here.
        $result = local_syllabus_remove_inherited_managecatalogs();
        foreach ($result['kept'] as $role) {
            echo $OUTPUT->notification(get_string('upgrade:managecatalogskept', 'local_syllabus', $role), 'notifywarning');
        }
        upgrade_plugin_savepoint(true, 2026112901.01, 'local', 'syllabus');
    }

    return true;
}
