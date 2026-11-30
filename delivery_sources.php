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
 * Marks the sources of the syllabus used in a topic of a delivery, and the planned ones that are not pertinent with
 * their reason (HU-INS-04, CA-INS-04.8). The syllabus does not change (RN-INS-27).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\delivery_sources_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\source_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('ins:src:edit', 'local_syllabus');
$url = page::setup('/delivery_sources.php', ['id' => $id], $title);
$row = page::require_delivery_part(
    delivery_service::TOPICS,
    ['id' => $id],
    delivery_service::ENTITY_TOPIC,
    action::DELIVERY_EDIT
);
page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $row->deliveryid);
$delivery = delivery_service::get((int) $row->deliveryid);
$topic = delivery_service::topics((int) $delivery->id, (int) $delivery->syllabusrevid)[$id];
$back = new \core\url('/local/syllabus/delivery.php', ['id' => $delivery->id, 'topic' => $id]);
$label = delivery_target::label_of($delivery);
$PAGE->set_title($label . ' · ' . $topic->number);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add(s($topic->number . ' ' . $topic->title));

$sources = source_service::for_topic((int) $delivery->syllabusrevid, (int) $row->topicid, $id);
$form = new delivery_sources_form($url, ['id' => $id, 'sources' => $sources]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        source_service::save((int) $USER->id, $id, $form->uses($data));
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $topic->number . ' ' . $topic->title . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
