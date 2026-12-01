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
 * Revision of the syllabus fixed by a request: the current one, or a historic one with an approved delivery and a
 * reason (HU-SOL-02, D-014).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\request_revision_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\request_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('sol:revision:change', 'local_syllabus');
$itemid = optional_param('itemid', 0, PARAM_INT);
$url = page::setup('/request_revision.php', array_filter(['id' => $id, 'itemid' => $itemid]), $title);
page::require_by_id(action::REQUEST_EDIT, target::REQUEST, $id);
$request = request_service::get($id);
try {
    // The subject of a grouped request being completed; it must belong to the request (HU-SOL-05).
    $item = request_service::item($id, $itemid);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$back = new \core\url('/local/syllabus/request.php', array_filter(['id' => $id, 'itemid' => $itemid]));
$PAGE->navbar->add(s($item->code), $back);
$PAGE->navbar->add($title);

$syllabus = syllabus_service::for_subject((int) $item->subjectid);
if (!$syllabus) {
    redirect($back);
}
$revisions = [];
$records = $DB->get_records_select(
    syllabus_service::REVISIONS,
    'syllabusid = :syllabusid AND status IN (:current, :historic)',
    ['syllabusid' => $syllabus->id, 'current' => syllabus_service::CURRENT, 'historic' => syllabus_service::HISTORIC],
    'letter DESC, revnum DESC',
    'id, letter, revnum, status'
);
$code = (string) $DB->get_field('local_syllabus_subject', 'code', ['id' => $item->subjectid]);
foreach ($records as $record) {
    $revisions[(int) $record->id] = s(syllabus_service::label($record, $code) . ' · '
        . get_string('syl:status:' . $record->status, 'local_syllabus'));
}
$currentid = 0;
foreach ($records as $record) {
    if ($record->status === syllabus_service::CURRENT) {
        $currentid = (int) $record->id;
    }
}
$form = new request_revision_form($url, [
    'currentid' => $currentid,
    'requestid' => $id,
    'lockversion' => (int) $request->lockversion,
    'revisions' => $revisions,
]);
$form->set_data(['syllabusrevid' => (int) $item->syllabusrevid, 'reason' => $item->noncurrentreason]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        request_service::set_revision(
            (int) $USER->id,
            $id,
            (int) $data->syllabusrevid,
            (string) $data->reason,
            (int) $data->lockversion,
            (int) $item->id
        );
        redirect($back, get_string('sol:saved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s($item->code . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
