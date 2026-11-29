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
}
