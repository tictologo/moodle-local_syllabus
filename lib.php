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
        'local_syllabus:i/abrir' => 'fa-regular fa-file-lines',
        'local_syllabus:i/adoptar' => 'fa-regular fa-calendar-check',
        'local_syllabus:i/alineacion' => 'fa-regular fa-circle-dot',
        'local_syllabus:i/ampliar' => 'fa-regular fa-calendar-plus',
        'local_syllabus:i/aprobacion' => 'fa-regular fa-square-check',
        'local_syllabus:i/archivar' => 'fa-regular fa-folder-closed',
        'local_syllabus:i/asignatura' => 'fa-regular fa-folder',
        'local_syllabus:i/bajar' => 'fa-regular fa-circle-down',
        'local_syllabus:i/borrar' => 'fa-regular fa-trash-can',
        'local_syllabus:i/carta' => 'fa-regular fa-file-lines',
        'local_syllabus:i/comparar' => 'fa-regular fa-clone',
        'local_syllabus:i/departamento' => 'fa-regular fa-building',
        'local_syllabus:i/devolver' => 'fa-regular fa-circle-left',
        'local_syllabus:i/editar' => 'fa-regular fa-pen-to-square',
        'local_syllabus:i/equipo' => 'fa-regular fa-address-book',
        'local_syllabus:i/estadoatencion' => 'fa-regular fa-hourglass-half',
        'local_syllabus:i/estadoavance' => 'fa-regular fa-circle-check',
        'local_syllabus:i/estadoinactivo' => 'fa-regular fa-clock',
        'local_syllabus:i/estadoneutro' => 'fa-regular fa-circle-dot',
        'local_syllabus:i/historial' => 'fa-regular fa-clock',
        'local_syllabus:i/insumos' => 'fa-regular fa-clipboard',
        'local_syllabus:i/mover' => 'fa-regular fa-share-from-square',
        'local_syllabus:i/observaciones' => 'fa-regular fa-comments',
        'local_syllabus:i/plan' => 'fa-regular fa-map',
        'local_syllabus:i/programa' => 'fa-regular fa-bookmark',
        'local_syllabus:i/requisitos' => 'fa-regular fa-object-group',
        'local_syllabus:i/restaurar' => 'fa-regular fa-folder-open',
        'local_syllabus:i/retirar' => 'fa-regular fa-circle-xmark',
        'local_syllabus:i/revisar' => 'fa-regular fa-eye',
        'local_syllabus:i/solicitud' => 'fa-regular fa-paper-plane',
        'local_syllabus:i/subir' => 'fa-regular fa-circle-up',
        'local_syllabus:i/verificar' => 'fa-regular fa-square-check',
        'local_syllabus:i/version' => 'fa-regular fa-copy',
        'local_syllabus:i/vigencia' => 'fa-regular fa-calendar',
        'local_syllabus:i/vincular' => 'fa-regular fa-square-plus',
    ];
}

/**
 * Serves the files of Syllabus, after the effective permission on the record that owns them (ADR-007).
 *
 * Area act: item id = decision; the act is read by whoever reads the record decided (CA-PLA-03.1, CA-PLA-16.4,
 * CA-APR-04.6). Areas topicdev (item id = topic of a delivery) and resource (item id = resource): only whoever may
 * download the files of the delivery (HU-INS-05). A missing file and a denied one get the same answer, and the denial
 * stays in the history. Area package: item id = request item, then version, area and item id of a file fixed in that
 * version of the package, read with the permission of the package (contract 1.3.0).
 *
 * @param stdClass $course Course (the site).
 * @param stdClass|null $cm Course module (none).
 * @param context $context Context of the file: only the system context.
 * @param string $filearea File area.
 * @param array $args Item id and file name.
 * @param bool $forcedownload Whether to force the download.
 * @param array $options Options for send_stored_file().
 * @return bool False if the file is not served.
 */
function local_syllabus_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    global $USER;
    if ($context->contextlevel !== CONTEXT_SYSTEM) {
        return false;
    }
    require_login(null, false);
    $itemid = (int) array_shift($args);
    $filename = (string) array_pop($args);
    $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
    if ($filearea === \local_syllabus\local\workflow\decision_service::ACTAREA) {
        $file = \local_syllabus\local\workflow\file_access::act((int) $USER->id, $itemid, $filename);
        $forcedownload = true;
    } else if ($filearea === 'package') {
        // A file fixed in a version of the package: item id = request item; then version, area and item id of the file
        // (contract 1.3.0, Codex S11-S12 H3). Read with the permission of the package, the hook of the project included.
        $version = (int) array_shift($args);
        $area = (string) array_shift($args);
        $fileitemid = (int) array_shift($args);
        $filepath = $args ? '/' . implode('/', $args) . '/' : '/';
        try {
            $file = \local_syllabus\api\package::get_file(
                $itemid,
                $version,
                $area,
                $fileitemid,
                $filepath,
                $filename,
                (int) $USER->id
            );
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            $file = null;
        }
        $forcedownload = true;
    } else {
        // Inputs: images of the disciplinary development and files of the resources (HU-INS-05).
        $file = \local_syllabus\local\workflow\file_access::delivery_file(
            (int) $USER->id,
            (string) $filearea,
            $itemid,
            $filepath,
            $filename
        );
        // Always an attachment, whatever the URL says: a file never runs in the origin of Moodle (an <img> still shows).
        $forcedownload = true;
    }
    if (!$file) {
        return false;
    }
    send_stored_file($file, 0, 0, $forcedownload, $options);
}
