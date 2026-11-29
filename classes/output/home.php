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

namespace local_syllabus\output;

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\unit\unit_service;

/**
 * Home page of Syllabus.
 *
 * The page shows the modules the user can reach, decided by the permission service; with none it
 * shows the empty state. Each module page checks the permission again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class home implements renderable, templatable {
    /**
     * Exports the data for the template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        return [
            'intro' => get_string('homeintro', 'local_syllabus'),
            'emptystate' => get_string('homeempty', 'local_syllabus'),
            'modules' => $this->modules(),
            'alerts' => $this->alerts(),
        ];
    }

    /**
     * Modules the current user can reach, decided by the permission service.
     *
     * @return array[] Each with url, name, description and icon.
     */
    private function modules(): array {
        global $USER;
        $userid = (int) ($USER->id ?? 0);
        if ($userid <= 0 || isguestuser($userid)) {
            return [];
        }
        $modules = [];
        $canunits = permission_service::check($userid, action::UNIT_CREATE, target::new_unit('program'))->allowed
            || unit_service::visible_units($userid, 1);
        if ($canunits) {
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/units.php'))->out(false),
                'name' => get_string('units', 'local_syllabus'),
                'description' => get_string('units:description', 'local_syllabus'),
                'icon' => 'i/programa',
            ];
        }
        // The team of each unit the user leads now: the button «Academic team» (CA-EQU-12.1).
        foreach (assignment_service::led_units($userid) as $unit) {
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/team.php', ['unitid' => $unit->id]))->out(false),
                'name' => get_string('team', 'local_syllabus') . ' · ' . $unit->code,
                'description' => get_string('team:description', 'local_syllabus', $unit->name),
                'icon' => 'i/equipo',
            ];
        }
        if (assignment_service::has_any($userid)) {
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/mywork.php'))->out(false),
                'name' => get_string('mywork', 'local_syllabus'),
                'description' => get_string('mywork:description', 'local_syllabus'),
                'icon' => 'i/vigencia',
            ];
        }
        $probe = new target(catalog_service::ENTITY_ITEM, 0, 0, '');
        foreach ([action::CATALOG_MANAGE, action::CATALOG_VERIFY] as $catalogaction) {
            if (permission_service::check($userid, $catalogaction, $probe)->allowed) {
                $modules[] = [
                    'url' => (new \core\url('/local/syllabus/catalogs.php'))->out(false),
                    'name' => get_string('catalogs', 'local_syllabus'),
                    'description' => get_string('catalogs:description', 'local_syllabus'),
                    'icon' => 'i/alineacion',
                ];
                break;
            }
        }
        return $modules;
    }

    /**
     * Alerts of the units where the user works and that have no academic authority now (D-017, CA-EQU-10.1).
     *
     * @return string[] Texts.
     */
    private function alerts(): array {
        global $USER;
        $userid = (int) ($USER->id ?? 0);
        if ($userid <= 0 || isguestuser($userid)) {
            return [];
        }
        $alerts = [];
        foreach (assignment_service::vacant_units_of($userid) as $unit) {
            $alerts[] = ['text' => get_string('vacancy:alert', 'local_syllabus', $unit->code . ' ' . $unit->name)];
        }
        return $alerts;
    }
}
