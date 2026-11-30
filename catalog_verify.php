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
 * Verify, return, archive, restore or delete a catalogue element, with confirmation (HU-PRO-07, HU-PRO-08).
 *
 * For a RAI, verify and return act on a revision (id of local_syllabus_outcome_rev); archive and restore
 * act on the outcome (id of local_syllabus_outcome).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

// The parameters are read without failing first, so that whoever may not use the catalogues gets the denial and
// not a hint about the missing parameter (AG-16).
$type = optional_param('type', '', PARAM_ALPHA);
$id = optional_param('id', 0, PARAM_INT);
$do = optional_param('do', '', PARAM_ALPHA);
$rai = $type === catalog_service::TYPE_RAI;

$title = get_string('catalogs', 'local_syllabus');
$url = page::setup('/catalog_verify.php', ['type' => $type, 'id' => $id, 'do' => $do], $title);
$probe = new target(catalog_service::ENTITY_ITEM, 0, 0, '');
if (!page::can(action::CATALOG_MANAGE, $probe) && !page::can(action::CATALOG_VERIFY, $probe)) {
    page::require_action(action::CATALOG_MANAGE, $probe);
}
$operations = $rai ? ['verify', 'return', 'archive', 'restore'] : ['verify', 'return', 'archive', 'restore', 'delete'];
$types = array_merge(catalog_service::ITEM_TYPES, [catalog_service::TYPE_RAI]);
if (!in_array($type, $types, true) || !in_array($do, $operations, true) || !$id) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$back = new \core\url('/local/syllabus/catalogs.php', ['type' => $type]);
$PAGE->navbar->add($title, $back);
$PAGE->navbar->add(get_string('catalog:' . $do, 'local_syllabus'));
$decides = in_array($do, ['verify', 'return'], true);
page::require_action(
    $decides ? action::CATALOG_VERIFY : action::CATALOG_MANAGE,
    new target($rai ? catalog_service::ENTITY_RAI : catalog_service::ENTITY_ITEM, $id, 0, '')
);

// What the confirmation shows; the service loads the record again and checks the permission.
if ($rai && in_array($do, ['verify', 'return'], true)) {
    $sql = "SELECT r.id, o.code, r.revnum, r.description, r.sourcedoc
              FROM {local_syllabus_outcome_rev} r JOIN {local_syllabus_outcome} o ON o.id = r.outcomeid
             WHERE r.id = :id AND o.kind = :kind";
    $record = $DB->get_record_sql($sql, ['id' => $id, 'kind' => catalog_service::TYPE_RAI]);
    $label = $record ? $record->code . ' · r' . $record->revnum : '';
} else if ($rai) {
    $record = $DB->get_record('local_syllabus_outcome', ['id' => $id, 'kind' => catalog_service::TYPE_RAI], 'id, code');
    $label = $record->code ?? '';
} else {
    $record = $DB->get_record('local_syllabus_catalog_item', ['id' => $id, 'catalogtype' => $type]);
    $label = $record ? $record->code . ' · ' . $record->name : '';
}
if (!$record) {
    permission_service::deny_not_found(
        (int) $USER->id,
        $decides ? action::CATALOG_VERIFY : action::CATALOG_MANAGE,
        $rai ? catalog_service::ENTITY_RAI : catalog_service::ENTITY_ITEM,
        $id
    );
}
$message = html_writer::tag('p', get_string('catalog:' . $do . 'confirm', 'local_syllabus', s($label)));
if (in_array($do, ['verify', 'return'], true)) {
    $message .= html_writer::tag('p', get_string('catalog:sourcedoc', 'local_syllabus') . ': ' .
        ($record->sourcedoc ? s($record->sourcedoc) : get_string('catalog:nosource', 'local_syllabus')));
}

$form = new note_form($url, [
    'hidden' => ['type' => $type, 'id' => $id, 'do' => $do] + ($rai ? [] : ['seen' => catalog_service::content_token($record)]),
    'message' => $message,
    'label' => $do === 'return' ? get_string('catalog:note', 'local_syllabus') : '',
    'required' => $do === 'return',
    'submit' => get_string('catalog:' . $do, 'local_syllabus'),
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $userid = (int) $USER->id;
    try {
        match (true) {
            $rai && $do === 'verify' => catalog_service::verify_rai($userid, $id),
            $rai && $do === 'return' => catalog_service::return_rai($userid, $id, (string) $data->note),
            $rai => catalog_service::set_rai_archived($userid, $id, $do === 'archive'),
            $do === 'verify' => catalog_service::verify_item($userid, $id, (string) $data->seen),
            $do === 'return' => catalog_service::return_item($userid, $id, (string) $data->note, (string) $data->seen),
            $do === 'archive' => catalog_service::archive_item($userid, $id),
            $do === 'restore' => catalog_service::restore_item($userid, $id),
            default => catalog_service::delete_item($userid, $id),
        };
        redirect($back, get_string('catalog:' . $do . 'done', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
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
echo $OUTPUT->heading(s($label));
$form->display();
echo $OUTPUT->footer();
