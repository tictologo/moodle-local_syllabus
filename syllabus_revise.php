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
 * New revision of a syllabus on its current one, or change of the classification of the working revision (HU-CAR-12).
 *
 * The academic lead of the owner unit writes the reason and chooses formal correction or substantive change; the
 * service checks the permission, the state and the values again (CA-CAR-12.5, CA-CAR-12.10).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$subjectid = optional_param('subjectid', 0, PARAM_INT);
$revid = optional_param('revid', 0, PARAM_INT);
$title = get_string($revid ? 'syl:reclassify' : 'syl:revise', 'local_syllabus');
$url = page::setup('/syllabus_revise.php', $revid ? ['revid' => $revid] : ['subjectid' => $subjectid], $title);
if ($revid) {
    page::require_by_id(action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $revid);
    $revision = syllabus_service::get_revision($revid);
    $subjectid = (int) $revision->subjectid;
    $back = new \core\url('/local/syllabus/syllabus.php', ['id' => $revid]);
} else {
    $revision = null;
    $back = new \core\url('/local/syllabus/syllabus.php', ['subjectid' => $subjectid]);
}
page::require_by_id(action::SYLLABUS_CREATE, target::SUBJECT, $subjectid);
$subject = subject_service::get($subjectid);
page::add_subject_crumbs((int) $subject->unitid);
$PAGE->navbar->add(s($subject->code), $back);
$PAGE->navbar->add($title);

$classes = [
    syllabus_service::FORMAL => get_string('syl:class:formal', 'local_syllabus'),
    syllabus_service::SUBSTANTIVE => get_string('syl:class:substantive', 'local_syllabus'),
];
$form = new note_form($url, [
    'hidden' => $revid ? ['revid' => $revid] : ['subjectid' => $subjectid],
    'message' => html_writer::tag('p', s(get_string('syl:revisehelp', 'local_syllabus'))),
    'choices' => $classes,
    'choiceslabel' => get_string('syl:classification', 'local_syllabus'),
    'label' => get_string('syl:reason', 'local_syllabus'),
    'required' => true,
    'submit' => $title,
]);
if ($revision) {
    $form->set_data(['choice' => $revision->classification, 'note' => $revision->reason]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($revid) {
            syllabus_service::reclassify((int) $USER->id, $revid, (string) $data->choice, (string) $data->note);
            $newid = $revid;
        } else {
            $newid = syllabus_service::open_revision((int) $USER->id, $subjectid, (string) $data->choice, (string) $data->note);
        }
        redirect(
            new \core\url('/local/syllabus/syllabus.php', ['id' => $newid]),
            get_string('syl:revisedone', 'local_syllabus'),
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
// The code each classification would give to the new revision, before choosing (RC-006).
$syllabus = $revid ? null : syllabus_service::for_subject($subjectid);
if ($syllabus && (int) $syllabus->currentrevid) {
    $base = syllabus_service::get_revision((int) $syllabus->currentrevid);
    try {
        $formal = clone $base;
        $formal->revnum = (int) $base->revnum + 1;
        $substantive = clone $base;
        $substantive->letter = syllabus_service::next_letter((string) $base->letter);
        $substantive->revnum = 1;
        $preview = html_writer::tag('li', s(get_string('syl:class:formal', 'local_syllabus') . ': '
            . syllabus_service::label($formal, (string) $base->code)))
            . html_writer::tag('li', s(get_string('syl:class:substantive', 'local_syllabus') . ': '
            . syllabus_service::label($substantive, (string) $base->code)));
        echo html_writer::div(
            html_writer::tag('p', s(get_string('syl:revisepreview', 'local_syllabus')), ['class' => 'mb-1'])
            . html_writer::tag('ul', $preview, ['class' => 'mb-0']),
            'sy-vista-previa card card-body mb-3'
        );
    } catch (validation_exception $e) {
        // The letters ran out: the service answers it when the revision is created.
        unset($e);
    }
}
$form->display();
echo $OUTPUT->footer();
