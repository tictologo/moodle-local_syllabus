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
 * Associates a source with a topic of the same revision, with its locators (RN-CAR-27, RN-CAR-28).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\syllabus_source_topic_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$sourceid = required_param('sourceid', PARAM_INT);
$relid = optional_param('relid', 0, PARAM_INT);
$source = $DB->get_record(item_service::TABLE, ['id' => $sourceid, 'kind' => item_service::SOURCE]);
if (!$source) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$title = get_string('syl:linktopic', 'local_syllabus');
$url = page::setup('/syllabus_source.php', ['sourceid' => $sourceid, 'relid' => $relid], $title);
page::require_by_id(action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, (int) $source->revid);
$revision = syllabus_service::get_revision((int) $source->revid);
$rel = null;
if ($relid) {
    $rel = $DB->get_record(
        item_service::RELATIONS,
        ['id' => $relid, 'fromitemid' => $sourceid, 'kind' => item_service::REL_SOURCE_TOPIC]
    );
    if (!$rel) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $revision->id, 'section' => 9]);
$label = syllabus_service::label($revision, $revision->code);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

$topics = [];
foreach (item_service::topic_tree((int) $revision->id) as $topicid => $topic) {
    $topics[$topicid] = str_repeat('— ', (int) $topic->depth) . shorten_text($topic->title, 80);
}
$form = new syllabus_source_topic_form($url, ['sourceid' => $sourceid, 'relid' => $relid, 'topics' => $topics]);
if ($rel) {
    $form->set_data(['topicid' => $rel->toitemid] + (array) $rel);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $topicid = $rel ? (int) $rel->toitemid : (int) $data->topicid;
        item_service::link_source((int) $USER->id, $sourceid, $topicid, (array) $data);
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . shorten_text((string) $source->description, 80)));
$form->display();
echo $OUTPUT->footer();
