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
 * Approves a draft revision of a RAP or opens a new revision of an approved one, with confirmation (HU-PRO-10).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$revid = required_param('revid', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
if (!in_array($do, ['approve', 'revise'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$url = page::setup('/rap_action.php', ['revid' => $revid, 'do' => $do], get_string('rap:' . $do, 'local_syllabus'));
try {
    $action = $do === 'approve' ? action::OUTCOME_APPROVE : action::OUTCOME_EDIT;
    permission_service::require_access_by_id((int) $USER->id, $action, target::OUTCOME_REVISION, $revid);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$revision = rap_service::get_revision($revid);
$back = new \core\url('/local/syllabus/rap.php', ['id' => $revid]);
$PAGE->navbar->add($revision->code, $back);
$PAGE->navbar->add(get_string('rap:' . $do, 'local_syllabus'));

$label = $revision->code . ' · ' . get_string('rap:revnum', 'local_syllabus', $revision->revnum);
$form = new note_form($url, [
    'hidden' => ['revid' => $revid, 'do' => $do],
    'message' => html_writer::tag('p', get_string('rap:' . $do . 'confirm', 'local_syllabus', s($label))),
    'label' => '',
    'submit' => get_string('rap:' . $do, 'local_syllabus'),
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($form->get_data()) {
    try {
        if ($do === 'approve') {
            rap_service::approve((int) $USER->id, $revid);
            redirect($back, get_string('rap:approved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $newid = rap_service::new_revision((int) $USER->id, $revid);
        redirect(new \core\url('/local/syllabus/rap_edit.php', ['revid' => $newid]));
    } catch (validation_exception $e) {
        redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label));
$form->display();
echo $OUTPUT->footer();
