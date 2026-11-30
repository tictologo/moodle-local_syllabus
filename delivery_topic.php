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
 * Edits the development of a final topic of a delivery (HU-INS-03).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\delivery_topic_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_once($CFG->libdir . '/filelib.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('ins:edittopic', 'local_syllabus');
$url = page::setup('/delivery_topic.php', ['id' => $id], $title);
$row = page::require_delivery_part(
    delivery_service::TOPICS,
    ['id' => $id],
    delivery_service::ENTITY_TOPIC,
    action::DELIVERY_EDIT
);
page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $row->deliveryid);
$delivery = delivery_service::get((int) $row->deliveryid);
$topics = delivery_service::topics((int) $delivery->id, (int) $delivery->syllabusrevid);
$topic = $topics[$id];
$back = new \core\url('/local/syllabus/delivery.php', ['id' => $delivery->id, 'topic' => $id]);
$label = delivery_target::label_of($delivery);
$PAGE->set_title($label . ' · ' . $topic->number);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add(s($topic->number . ' ' . $topic->title));

$context = \core\context\system::instance();
$editoroptions = delivery_service::editor_options();
$data = (object) ['id' => $id, 'lockversion' => (int) $row->lockversion];
foreach (delivery_service::TOPIC_FIELDS as $field) {
    $data->$field = (string) $row->$field;
    $data->{$field . 'format'} = FORMAT_HTML;
}
$data = file_prepare_standard_editor(
    $data,
    'development',
    $editoroptions,
    $context,
    'local_syllabus',
    delivery_service::DEVAREA,
    $id
);
$plain = ['maxfiles' => 0, 'context' => $context];
foreach (array_diff(delivery_service::TOPIC_FIELDS, ['development']) as $field) {
    $data = file_prepare_standard_editor($data, $field, $plain);
}
$form = new delivery_topic_form($url, ['id' => $id, 'lockversion' => (int) $row->lockversion, 'editoroptions' => $editoroptions]);
$form->set_data($data);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($submitted = $form->get_data()) {
    $texts = [];
    foreach (delivery_service::TOPIC_FIELDS as $field) {
        $editor = $submitted->{$field . '_editor'} ?? null;
        if (is_array($editor)) {
            $texts[$field] = (string) ($editor['text'] ?? '');
        }
    }
    $texts['developmentdraft'] = (int) ($submitted->development_editor['itemid'] ?? 0);
    try {
        delivery_service::save_topic((int) $USER->id, $id, $texts, (int) $submitted->lockversion);
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        if (isset($e->errors['lockversion'])) {
            // Someone saved first: the first save stays and the page shows it as it is now (CA-INS-03.7).
            redirect($url, $e->errors['lockversion'], null, \core\output\notification::NOTIFY_ERROR);
        }
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $topic->number . ' ' . $topic->title));
$form->display();
echo $OUTPUT->footer();
