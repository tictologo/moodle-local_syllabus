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
 * Institutional catalogues: loading by the technical administrator and verification by the curriculum
 * manager (HU-PRO-07, HU-PRO-08, D-070).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$types = catalog_service::TAB_ORDER;
$type = optional_param('type', catalog_service::TYPE_PROGRAMTYPE, PARAM_ALPHA);
$type = in_array($type, $types, true) ? $type : catalog_service::TYPE_PROGRAMTYPE;

$title = get_string('catalogs', 'local_syllabus');
$url = page::setup('/catalogs.php', ['type' => $type], $title);
$PAGE->navbar->add($title);

$probe = new target(catalog_service::ENTITY_ITEM, 0, 0, '');
$canmanage = page::can(action::CATALOG_MANAGE, $probe);
$canverify = page::can(action::CATALOG_VERIFY, $probe);
if (!$canmanage && !$canverify) {
    page::require_action(action::CATALOG_MANAGE, $probe);
}

echo $OUTPUT->header();
echo $OUTPUT->heading($title);
echo html_writer::tag('p', get_string($canmanage ? 'catalogs:intromanage' : 'catalogs:introverify', 'local_syllabus'));

$tabs = [];
foreach ($types as $t) {
    $tablabel = get_string('catalogtype:' . $t, 'local_syllabus');
    $tabs[] = new \core\output\tabobject($t, new \core\url($url, ['type' => $t]), $tablabel);
}
echo page::tabs($tabs, $type, $title);

if ($canmanage) {
    echo html_writer::div($OUTPUT->single_button(
        new \core\url('/local/syllabus/catalog_edit.php', ['type' => $type]),
        get_string('catalog:add', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    ), 'sy-acciones mb-3');
}

$verification = function (int $state, ?string $note): string {
    $variants = [
        catalog_service::UNVERIFIED => 'warning',
        catalog_service::VERIFIED => 'success',
        catalog_service::RETURNED => 'danger',
    ];
    $html = page::badge(get_string('verification:' . $state, 'local_syllabus'), $variants[$state] ?? 'secondary');
    if ($state === catalog_service::RETURNED && $note !== null) {
        $html .= html_writer::div(s($note), 'small text-muted');
    }
    return $html;
};
// Row actions as pastel icon buttons with an accessible name (D-068, AG-02): blue opens, lilac changes the state,
// red removes.
$icons = [
    'archive' => ['i/archivar', 'lila'],
    'restore' => ['i/restaurar', 'lila'],
    'verify' => ['i/verificar', 'lila'],
    'return' => ['i/devolver', 'lila'],
    'delete' => ['i/borrar', 'rojo'],
];
$link = function (string $path, array $params, string $label) use ($icons): string {
    [$icon, $tone] = $icons[$params['do'] ?? ''] ?? ['i/editar', 'azul'];
    return page::row_action(new \core\url('/local/syllabus/' . $path, $params), $icon, $label, $tone);
};

$table = new html_table();
$table->attributes['class'] = 'generaltable sy-tabla';
if ($type === catalog_service::TYPE_RAI) {
    $table->head = [get_string('catalog:code', 'local_syllabus'), get_string('catalog:raitext', 'local_syllabus'),
        get_string('catalog:revision', 'local_syllabus'), get_string('catalog:sourcedoc', 'local_syllabus'),
        get_string('catalog:verification', 'local_syllabus'), get_string('unit:status', 'local_syllabus'), get_string('actions')];
    foreach (catalog_service::list_rai() as $rai) {
        $actions = '';
        $active = (int) $rai->status === catalog_service::ACTIVE;
        if ($canmanage && $active) {
            $revise = get_string('catalog:revise', 'local_syllabus');
            $actions .= $link('catalog_edit.php', ['type' => 'rai', 'id' => $rai->id], $revise);
        }
        if ($canmanage) {
            $actions .= $link(
                'catalog_verify.php',
                ['type' => 'rai', 'id' => $rai->id, 'do' => $active ? 'archive' : 'restore'],
                get_string($active ? 'catalog:archive' : 'catalog:restore', 'local_syllabus')
            );
        }
        if ($canverify && (int) $rai->verification !== catalog_service::VERIFIED) {
            foreach (['verify', 'return'] as $do) {
                $actions .= $link(
                    'catalog_verify.php',
                    ['type' => 'rai', 'id' => $rai->revid, 'do' => $do],
                    get_string('catalog:' . $do, 'local_syllabus')
                );
            }
        }
        $table->data[] = [
            s($rai->code),
            format_text($rai->description, FORMAT_PLAIN),
            (int) $rai->revnum,
            s((string) $rai->sourcedoc),
            $verification((int) $rai->verification, $rai->verificationnote),
            $active ? get_string('unit:active', 'local_syllabus') : page::badge(get_string('catalog:archived', 'local_syllabus')),
            $actions,
        ];
    }
} else {
    $table->head = [get_string('catalog:code', 'local_syllabus'), get_string('catalog:name', 'local_syllabus')];
    if ($type === catalog_service::TYPE_PROGRAMTYPE) {
        $table->head[] = get_string('catalog:derivedlevel', 'local_syllabus');
    }
    array_push(
        $table->head,
        get_string('catalog:sourcedoc', 'local_syllabus'),
        get_string('catalog:verification', 'local_syllabus'),
        get_string('unit:status', 'local_syllabus'),
        get_string('actions')
    );
    foreach (catalog_service::list_items($type) as $item) {
        $active = (int) $item->status === catalog_service::ACTIVE;
        $actions = '';
        if ($canmanage) {
            $actions .= $link('catalog_edit.php', ['type' => $type, 'id' => $item->id], get_string('edit'));
            $actions .= $link(
                'catalog_verify.php',
                ['type' => $type, 'id' => $item->id, 'do' => $active ? 'archive' : 'restore'],
                get_string($active ? 'catalog:archive' : 'catalog:restore', 'local_syllabus')
            );
            $actions .= $link('catalog_verify.php', ['type' => $type, 'id' => $item->id, 'do' => 'delete'], get_string('delete'));
        }
        if ($canverify && (int) $item->verification !== catalog_service::VERIFIED) {
            foreach (['verify', 'return'] as $do) {
                $actions .= $link(
                    'catalog_verify.php',
                    ['type' => $type, 'id' => $item->id, 'do' => $do],
                    get_string('catalog:' . $do, 'local_syllabus')
                );
            }
        }
        $description = $item->description ? html_writer::div(s($item->description), 'small text-muted') : '';
        $row = [s($item->code), s($item->name) . $description];
        if ($type === catalog_service::TYPE_PROGRAMTYPE) {
            $row[] = $item->derivedlevel ? get_string('level:' . $item->derivedlevel, 'local_syllabus') : '';
        }
        array_push(
            $row,
            s((string) $item->sourcedoc),
            $verification((int) $item->verification, $item->verificationnote),
            $active ? get_string('unit:active', 'local_syllabus') : page::badge(get_string('catalog:archived', 'local_syllabus')),
            $actions
        );
        $table->data[] = $row;
    }
}
if ($table->data) {
    // Without actions available to the user the last column would be empty (RA technical 14): it is left out.
    $last = count($table->head) - 1;
    if (!array_filter(array_column($table->data, $last))) {
        array_pop($table->head);
        $table->data = array_map(fn(array $row): array => array_slice($row, 0, $last), $table->data);
    }
    echo html_writer::div(html_writer::table($table), 'table-responsive');
} else {
    echo $OUTPUT->notification(get_string('catalogs:empty', 'local_syllabus'), 'info', false);
}
echo $OUTPUT->footer();
