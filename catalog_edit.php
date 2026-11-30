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
 * Create or correct a catalogue element, or a new revision of a RAI (HU-PRO-07).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\catalog_item_form;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

// The type is read without failing first, so that whoever may not manage the catalogues gets the denial (AG-16).
$type = optional_param('type', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$rai = $type === catalog_service::TYPE_RAI;

$title = get_string('catalogs', 'local_syllabus');
$url = page::setup('/catalog_edit.php', ['type' => $type, 'id' => $id], $title);
page::require_action(action::CATALOG_MANAGE, new target(catalog_service::ENTITY_ITEM, 0, 0, ''));
if (!in_array($type, array_merge(catalog_service::ITEM_TYPES, [catalog_service::TYPE_RAI]), true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$back = new \core\url('/local/syllabus/catalogs.php', ['type' => $type]);
$PAGE->navbar->add($title, $back);
$entity = $rai ? catalog_service::ENTITY_RAI : catalog_service::ENTITY_ITEM;
page::require_action(action::CATALOG_MANAGE, new target($entity, $id, 0, ''));

$item = null;
if ($id && $rai) {
    $item = $DB->get_record('local_syllabus_outcome', ['id' => $id, 'kind' => catalog_service::TYPE_RAI], 'id, code');
    if (!$item) {
        permission_service::deny_not_found((int) $USER->id, action::CATALOG_MANAGE, catalog_service::ENTITY_RAI, $id);
    }
    $latest = catalog_service::rai_revisions($id)[0];
    $item->description = $latest->description;
    $item->sourcedoc = $latest->sourcedoc;
} else if ($id) {
    $item = $DB->get_record('local_syllabus_catalog_item', ['id' => $id, 'catalogtype' => $type]);
    if (!$item) {
        permission_service::deny_not_found((int) $USER->id, action::CATALOG_MANAGE, catalog_service::ENTITY_ITEM, $id);
    }
}
$heading = get_string('catalogtype:' . $type, 'local_syllabus') . ' · '
    . ($item ? s($item->code) : get_string('catalog:add', 'local_syllabus'));
$PAGE->navbar->add($heading);

$form = new catalog_item_form($url, ['type' => $type, 'item' => $item]);
if ($item) {
    $form->set_data((array) $item + ['type' => $type]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($rai && $item) {
            catalog_service::revise_rai((int) $USER->id, $id, $data->description, $data->sourcedoc);
            $message = get_string('catalog:revisioncreated', 'local_syllabus');
        } else if ($rai) {
            catalog_service::create_rai((int) $USER->id, $data->code, $data->description, $data->sourcedoc);
            $message = get_string('catalog:created', 'local_syllabus');
        } else if ($item) {
            catalog_service::update_item((int) $USER->id, $id, (array) $data);
            $message = get_string('catalog:saved', 'local_syllabus');
        } else {
            catalog_service::create_item((int) $USER->id, $type, (array) $data);
            $message = get_string('catalog:created', 'local_syllabus');
        }
        redirect($back, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    } catch (\moodle_exception $e) {
        if ($e instanceof \dml_exception) {
            // A database failure is not a rule of the catalogue: Moodle rolls back and shows the error.
            throw $e;
        }
        \core\notification::error($e->getMessage());
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading($heading);
if ($item && !$rai && catalog_service::is_item_in_use((int) $item->id)) {
    echo $OUTPUT->notification(get_string('error:catalogitemused', 'local_syllabus'), 'warning', false);
}
$form->display();
echo $OUTPUT->footer();
