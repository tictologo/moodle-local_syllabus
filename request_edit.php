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
 * Creates a draft request to CREA, or edits the fields of one in preparation (HU-SOL-01, HU-SOL-03).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\request_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\request\request_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
if ($id) {
    $title = get_string('sol:edit', 'local_syllabus');
    $itemid = optional_param('itemid', 0, PARAM_INT);
    $url = page::setup('/request_edit.php', array_filter(['id' => $id, 'itemid' => $itemid]), $title);
    page::require_by_id(action::REQUEST_EDIT, target::REQUEST, $id);
    $request = request_service::get($id);
    try {
        // The subject of a grouped request being completed; it must belong to the request (HU-SOL-05).
        $item = request_service::item($id, $itemid);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    $subjectid = (int) $item->subjectid;
    $revid = (int) $item->syllabusrevid;
    $back = new \core\url('/local/syllabus/request.php', array_filter(['id' => $id, 'itemid' => $itemid]));
} else {
    $subjectid = required_param('subjectid', PARAM_INT);
    $title = get_string('sol:new', 'local_syllabus');
    $url = page::setup('/request_edit.php', ['subjectid' => $subjectid], $title);
    page::require_by_id(action::REQUEST_CREATE, target::SUBJECT, $subjectid);
    $request = null;
    $item = null;
    $syllabus = syllabus_service::for_subject($subjectid);
    $revid = $syllabus ? (int) $syllabus->currentrevid : 0;
    $back = new \core\url('/local/syllabus/requests.php', ['subjectid' => $subjectid]);
    if (!$revid) {
        redirect($back, get_string('sol:error:nocurrent', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
    }
}
$subject = subject_service::get($subjectid);
$PAGE->navbar->add(
    s($subject->code) . ' · ' . get_string('sol:title', 'local_syllabus'),
    new \core\url('/local/syllabus/requests.php', ['subjectid' => $subjectid])
);
$PAGE->navbar->add($title);

// Identification taken from the records, never typed again (CA-SOL-01.1, RN-SOL-24).
$revision = syllabus_service::get_revision($revid);
$ident = syllabus_service::identification($revid);
$identification = [
    get_string('subject:code', 'local_syllabus') => s($ident->code),
    get_string('subject:name', 'local_syllabus') => s($ident->name),
    get_string('sol:ownerunit', 'local_syllabus') => s($ident->unit->code . ' · ' . $ident->unit->name),
    get_string('subject:credits', 'local_syllabus') => $ident->credits === null ? '—' : (int) $ident->credits,
    get_string('subject:hours', 'local_syllabus') => (int) $ident->hoursdirect . ' + ' . (int) $ident->hoursindep . ' = '
        . (int) $ident->total,
    get_string('sol:revision', 'local_syllabus') => s(syllabus_service::label($revision, (string) $ident->code)),
];
$topics = [];
foreach (delivery_service::final_topics($revid) as $topic) {
    $topics[$topic->logicalkey] = format_string($topic->number . ' ' . $topic->title);
}
$form = new request_form($url, [
    'subjectid' => $subjectid,
    'requestid' => $id,
    'type' => $request ? (string) $request->interventiontype : '',
    'identification' => $identification,
    'topics' => $topics,
    'lockversion' => $request ? (int) $request->lockversion : 0,
]);
if ($request) {
    $form->set_data([
        'description' => $request->description,
        'scope' => $item->scope,
        'duration' => $request->duration,
        'population' => $request->population,
        'requirements' => $request->requirements,
        'desireddate' => (int) $request->desireddate,
        'disciplinary' => (int) $item->disciplinary,
        'topics' => $item->topics ? (array) json_decode((string) $item->topics, true) : [],
        'nonewinputs' => (int) $item->nonewinputs,
        'nonewinputsjust' => $item->nonewinputsjust,
        'material' => $item->material,
        'adaptations' => $item->adaptations,
    ]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($id) {
            request_service::update((int) $USER->id, $id, $form->values($data), (int) $data->lockversion, (int) $item->id);
        } else {
            $id = request_service::create((int) $USER->id, $subjectid, (string) $data->interventiontype, $form->values($data));
        }
        redirect(
            new \core\url('/local/syllabus/request.php', array_filter(['id' => $id, 'itemid' => $itemid ?? 0])),
            get_string('sol:saved', 'local_syllabus'),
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
