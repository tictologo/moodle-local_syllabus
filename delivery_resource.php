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
 * Adds or changes a complementary resource of a delivery, with its file or link and its topics (HU-INS-04, HU-INS-05).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\delivery_resource_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_login(null, false);

$deliveryid = required_param('deliveryid', PARAM_INT);
$id = optional_param('id', 0, PARAM_INT);
$title = get_string($id ? 'ins:res:edit' : 'ins:res:add', 'local_syllabus');
$url = page::setup('/delivery_resource.php', ['deliveryid' => $deliveryid] + ($id ? ['id' => $id] : []), $title);
$resource = $id ? page::require_delivery_part(
    resource_service::TABLE,
    ['id' => $id, 'deliveryid' => $deliveryid],
    'resource',
    action::DELIVERY_EDIT
) : null;
page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, $deliveryid);
$delivery = delivery_service::get($deliveryid);
$back = new \core\url('/local/syllabus/delivery.php', ['id' => $deliveryid]);
$label = delivery_target::label_of($delivery);
$PAGE->set_title($label . ' · ' . $title);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

$topics = [];
foreach (delivery_service::topics($deliveryid, (int) $delivery->syllabusrevid) as $dtid => $topic) {
    $topics[$dtid] = $topic->number . ' ' . $topic->title;
}
$context = \core\context\system::instance();
$fileoptions = resource_service::file_options();
$draft = file_get_submitted_draft_itemid('file');
file_prepare_draft_area($draft, $context->id, 'local_syllabus', resource_service::FILEAREA, $id ?: null, $fileoptions);
$types = catalog_service::selectable(catalog_service::TYPE_RESOURCETYPE, $resource ? [(int) $resource->typeid] : []);
$form = new delivery_resource_form($url, [
    'deliveryid' => $deliveryid,
    'id' => $id,
    'types' => $types,
    'topics' => $topics,
    'fileoptions' => $fileoptions,
]);
$defaults = ['file' => $draft];
if ($resource) {
    foreach (['name', 'typeid', 'url', 'authorship', 'usecondition', 'intention', 'guidance'] as $field) {
        $defaults[$field] = $resource->$field;
    }
    $linked = $DB->get_fieldset_select(resource_service::TOPICS, 'deliverytopicid', 'resourceid = ?', [$id]);
    foreach ($linked as $dtid) {
        $defaults['topics'][(int) $dtid] = 1;
    }
}
$form->set_data($defaults);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        resource_service::save((int) $USER->id, $deliveryid, $id, (array) $data, $form->chosen_topics($data), (int) $data->file);
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $title));
if (!$types) {
    // The type is required: without verified types, say why the form cannot be saved and who adds them (AG-49, D-070).
    echo $OUTPUT->notification(s(get_string('ins:res:notypes', 'local_syllabus')), 'warning', false);
}
$form->display();
echo $OUTPUT->footer();
