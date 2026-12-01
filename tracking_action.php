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
 * Operations on a project of tracking: the observation and the finding of the academic lead (HU-SEG-06, HU-SEG-10) and
 * what the simulated provider of the pilot does: state, novelties, the response of CREA and the adoption of an updated
 * package (HU-SEG-02, 06, 07, 08). The
 * forms check the session key; every service checks the permission again on the server.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\note_form;
use local_syllabus\form\tracking_simulate_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\tracking\observation_service;
use local_syllabus\local\tracking\simulated_provider;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
$observationid = optional_param('obs', 0, PARAM_INT);
$noveltyid = optional_param('nov', '', PARAM_ALPHANUM);
$actions = ['observe' => action::TRACKING_OBSERVE, 'finding' => action::TRACKING_OBSERVE,
    'simulate' => action::TRACKING_SIMULATE, 'novelty' => action::TRACKING_SIMULATE,
    'respond' => action::TRACKING_SIMULATE, 'resolve' => action::TRACKING_SIMULATE, 'adopt' => action::TRACKING_SIMULATE];
if (!isset($actions[$do])) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$title = get_string('track:' . $do, 'local_syllabus');
$params = ['id' => $id, 'do' => $do] + ($observationid ? ['obs' => $observationid] : [])
    + ($noveltyid !== '' ? ['nov' => $noveltyid] : []);
$url = page::setup('/tracking_action.php', $params, $title);
if ($do === 'adopt') {
    // The account and the capability of adopting first, audited, before the item or the simulation is read (Codex S15
    // H6, CA-SEG-08.4); the service checks them again under the lock.
    try {
        \local_syllabus\local\request\adoption::require_adopter((int) $USER->id);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
$item = $DB->get_record('local_syllabus_request_item', ['id' => $id], 'id, code, requestid, admissibility');
if (!$item) {
    // A missing item is denied like any other refusal and the attempt stays in the history (ADR-003).
    try {
        \local_syllabus\local\access\permission_service::deny_not_found((int) $USER->id, $actions[$do], 'request_item', $id);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
page::require_by_id($actions[$do], target::REQUEST, (int) $item->requestid);
$back = new \core\url('/local/syllabus/tracking_project.php', ['id' => $id]);
if ($actions[$do] === action::TRACKING_SIMULATE) {
    // The simulated provider works only while the simulation is on and on an item admitted (CA-SEG-02.7, RN-SOL-17).
    if (!simulated_provider::enabled()) {
        redirect($back, get_string('track:error:simulationoff', 'local_syllabus'), null, \core\output\notification::NOTIFY_ERROR);
    }
    if ($item->admissibility !== 'admitted') {
        redirect($back, get_string('track:error:notadmitted', 'local_syllabus'), null, \core\output\notification::NOTIFY_ERROR);
    }
}
$PAGE->navbar->add(get_string('nav:tracking', 'local_syllabus'));
$PAGE->navbar->add(s($item->code), $back);
$PAGE->navbar->add($title);

if (in_array($do, ['simulate', 'novelty', 'adopt'], true)) {
    $form = new tracking_simulate_form($url, ['itemid' => $id, 'do' => $do]);
} else {
    $labels = ['observe' => 'track:observation:label', 'finding' => 'track:finding:label', 'respond' => 'track:response'];
    $message = '';
    if ($do === 'resolve') {
        $message = html_writer::div(s(get_string('track:novelty:resolveconfirm', 'local_syllabus', $noveltyid)));
    } else if ($do === 'respond') {
        $message = html_writer::div(s(get_string('track:respond:note', 'local_syllabus')));
    }
    $form = new note_form($url, [
        'hidden' => ['id' => $id, 'do' => $do] + ($observationid ? ['obs' => $observationid] : [])
            + ($noveltyid !== '' ? ['nov' => $noveltyid] : []),
        'message' => $message,
        'label' => isset($labels[$do]) ? get_string($labels[$do], 'local_syllabus') : '',
        'required' => isset($labels[$do]),
        'submit' => $title,
    ]);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $userid = (int) $USER->id;
    try {
        if ($do === 'observe') {
            observation_service::add($userid, $id, (string) $data->note);
            $message = get_string('track:observation:done', 'local_syllabus');
        } else if ($do === 'finding') {
            observation_service::add_finding($userid, $id, (string) $data->note);
            $message = get_string('track:finding:done', 'local_syllabus');
        } else if ($do === 'respond') {
            observation_service::respond($userid, $observationid, (string) $data->note);
            $message = get_string('track:respond:done', 'local_syllabus');
        } else if ($do === 'resolve') {
            simulated_provider::resolve_novelty($userid, $id, $noveltyid);
            $message = get_string('track:novelty:resolved:done', 'local_syllabus');
        } else if ($do === 'adopt') {
            $version = simulated_provider::adopt(
                $userid,
                $id,
                (int) $data->syllabusrevid,
                (int) $data->deliveryid ?: null,
                (string) $data->reason
            );
            $message = get_string('track:adopt:done', 'local_syllabus', $version);
        } else if ($do === 'novelty') {
            simulated_provider::add_novelty($userid, $id, (array) $data);
            $message = get_string('track:novelty:done', 'local_syllabus');
        } else {
            simulated_provider::set_state($userid, $id, (array) $data);
            $message = get_string('track:simulate:done', 'local_syllabus');
        }
        redirect($back, $message, null, \core\output\notification::NOTIFY_SUCCESS);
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
