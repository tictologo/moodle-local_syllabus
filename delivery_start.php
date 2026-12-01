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
 * Starts a delivery on the current revision of the syllabus, with a full or partial scope (HU-INS-01).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\delivery_start_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = required_param('subjectid', PARAM_INT);
$title = get_string('ins:start', 'local_syllabus');
$url = page::setup('/delivery_start.php', ['subjectid' => $subjectid], $title);
page::require_by_id(action::DELIVERY_START, target::SUBJECT, $subjectid);
$subject = subject_service::get($subjectid);
$back = new \core\url('/local/syllabus/deliveries.php', ['subjectid' => $subjectid]);
$PAGE->navbar->add(s($subject->code) . ' · ' . get_string('ins:title', 'local_syllabus'), $back);
$PAGE->navbar->add($title);
$syllabus = syllabus_service::for_subject($subjectid);
if (!$syllabus || !(int) $syllabus->currentrevid) {
    redirect($back, get_string('ins:error:nocurrent', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}
$revid = (int) $syllabus->currentrevid;
$revision = syllabus_service::get_revision($revid);
$topics = [];
foreach (delivery_service::final_topics($revid) as $topicid => $topic) {
    $topics[$topicid] = $topic->number . ' ' . $topic->title;
}
$form = new delivery_start_form($url, [
    'subjectid' => $subjectid,
    'revid' => $revid,
    'revision' => syllabus_service::label($revision, $subject->code),
    'topics' => $topics,
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        $id = delivery_service::start(
            (int) $USER->id,
            $subjectid,
            (int) $data->revid,
            (string) $data->scope,
            $form->chosen_topics($data)
        );
        // Choosing every final topic is the full scope: the delivery says so instead of leaving it to be guessed (AG-37).
        $widened = (string) $data->scope === delivery_service::PARTIAL
            && delivery_service::get($id)->scope === delivery_service::FULL;
        redirect(
            new \core\url('/local/syllabus/delivery.php', ['id' => $id]),
            get_string($widened ? 'ins:startedfull' : 'ins:started', 'local_syllabus'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($subject->code . ' · ' . $subject->name . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
