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
 * Callbacks of local_syllabus.
 *
 * Moodle loads this file on many requests, so it only holds callbacks and no other code.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Icons of the design guide (docs/diseno/guia-diseno/README.md, section 4), as Font Awesome 6 outlines.
 *
 * Moodle caches the resulting map (MUC definition core/fontawesomeiconmapping).
 *
 * @return array
 */
function local_syllabus_get_fontawesome_icon_map(): array {
    return [
        'local_syllabus:i/alineacion' => 'fa-regular fa-circle-dot',
        'local_syllabus:i/aprobacion' => 'fa-regular fa-square-check',
        'local_syllabus:i/asignatura' => 'fa-regular fa-folder',
        'local_syllabus:i/carta' => 'fa-regular fa-file-lines',
        'local_syllabus:i/departamento' => 'fa-regular fa-building',
        'local_syllabus:i/devolver' => 'fa-regular fa-circle-left',
        'local_syllabus:i/equipo' => 'fa-regular fa-address-book',
        'local_syllabus:i/historial' => 'fa-regular fa-clock',
        'local_syllabus:i/insumos' => 'fa-regular fa-clipboard',
        'local_syllabus:i/observaciones' => 'fa-regular fa-comments',
        'local_syllabus:i/plan' => 'fa-regular fa-map',
        'local_syllabus:i/programa' => 'fa-regular fa-bookmark',
        'local_syllabus:i/solicitud' => 'fa-regular fa-paper-plane',
        'local_syllabus:i/version' => 'fa-regular fa-copy',
        'local_syllabus:i/vigencia' => 'fa-regular fa-calendar',
    ];
}
