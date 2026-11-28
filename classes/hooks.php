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

namespace local_syllabus;

/**
 * Hook discovery agent: lists the hooks that Syllabus dispatches for other plugins.
 *
 * Both hooks are part of the contract with the Virtualization plugin
 * (docs/diseno/contrato-virtualizacion.md, section 5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hooks implements \core\hook\discovery_agent {
    /**
     * Returns the hooks defined by this plugin.
     *
     * @return array
     */
    public static function discover_hooks(): array {
        return \core\hooks::discover_hooks_in_namespace('local_syllabus', 'hook');
    }
}
