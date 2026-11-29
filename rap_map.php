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
 * Approves the correspondence of a RAP with verified RAI, citing the curricular document (HU-PRO-11).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\rap_map_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\referent\rap_service;
use local_syllabus\local\referent\referent_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$revid = required_param('revid', PARAM_INT);
$url = page::setup('/rap_map.php', ['revid' => $revid], get_string('rap:map', 'local_syllabus'));
try {
    $target = permission_service::require_access_by_id((int) $USER->id, action::OUTCOME_APPROVE, target::OUTCOME_REVISION, $revid);
} catch (access_denied_exception $e) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$revision = rap_service::get_revision($revid);
$back = new \core\url('/local/syllabus/rap.php', ['id' => $revid]);
$PAGE->navbar->add($revision->code, $back);
$PAGE->navbar->add(get_string('rap:map', 'local_syllabus'));

// Only active RAI with a verified current revision, without the ones already linked (CA-PRO-11.2).
$linked = array_map(fn($m) => (int) $m->rairevid, rap_service::mappings($revid));
$options = array_diff_key(catalog_service::selectable_rai(), array_flip($linked));
$form = new rap_map_form($url, ['revid' => $revid, 'rai' => $options]);
if ($referents = referent_service::current($target->unitid)) {
    $form->set_data(['sourcedoc' => $referents->curriculardoc]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        rap_service::map((int) $USER->id, $revid, (array) $data->rai, $data->sourcedoc);
        redirect($back, get_string('rap:mapped', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($revision->code . ' · ' . get_string('rap:map', 'local_syllabus')));
$form->display();
echo $OUTPUT->footer();
