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
 * Registers a RAP or edits the text of its draft revision (HU-PRO-10).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\rap_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\referent\referent_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = optional_param('unitid', 0, PARAM_INT);
$revid = optional_param('revid', 0, PARAM_INT);
$title = get_string($revid ? 'rap:edit' : 'rap:new', 'local_syllabus');
$url = page::setup('/rap_edit.php', $revid ? ['revid' => $revid] : ['unitid' => $unitid], $title);

$revision = null;
try {
    if ($revid) {
        $target = permission_service::require_access_by_id((int) $USER->id, action::OUTCOME_EDIT, target::OUTCOME_REVISION, $revid);
        $revision = rap_service::get_revision($revid);
        $unitid = $target->unitid;
    } else {
        page::require_unit_action(action::REFERENT_VIEW, $unitid);
        page::require_action(action::OUTCOME_EDIT, target::new_outcome($unitid));
    }
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = $revision ? new \core\url('/local/syllabus/rap.php', ['id' => $revid])
    : new \core\url('/local/syllabus/referents.php', ['unitid' => $unitid, 'tab' => 'rap']);
$PAGE->navbar->add(
    $unit->code . ' · ' . get_string('rap:plural', 'local_syllabus'),
    new \core\url('/local/syllabus/referents.php', ['unitid' => $unitid, 'tab' => 'rap'])
);
$PAGE->navbar->add($title);

if ($revision && $revision->status !== rap_service::DRAFT) {
    redirect($back, get_string('error:rapnotdraft', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}

$form = new rap_form($url, ['unitid' => $unitid, 'revid' => $revid, 'code' => $revision->code ?? '']);
if ($revision) {
    $form->set_data(['description' => $revision->description, 'sourcedoc' => $revision->sourcedoc]);
} else if ($referents = referent_service::current($unitid)) {
    // The curricular document of reference is the usual citation (D-023).
    $form->set_data(['sourcedoc' => $referents->curriculardoc]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        if ($revision) {
            rap_service::update_draft((int) $USER->id, $revid, $data->description, (string) $data->sourcedoc);
        } else {
            $revid = rap_service::create((int) $USER->id, $unitid, $data->code, $data->description, (string) $data->sourcedoc);
        }
        redirect(
            new \core\url('/local/syllabus/rap.php', ['id' => $revid]),
            get_string('changessaved'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
