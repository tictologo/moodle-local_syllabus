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
 * Operations on a request with confirmation: send to CREA (HU-SOL-06), cancel with a reason (D-062 e) and grant the
 * manual exception to its checklist (HU-SOL-07).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\request_action_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\checklist;
use local_syllabus\local\request\reception;
use local_syllabus\local\request\request_service;
use local_syllabus\local\request\submission;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
$actions = ['send' => action::REQUEST_SEND, 'cancel' => action::REQUEST_CANCEL, 'exception' => action::REQUEST_EXCEPTION,
    'admit' => action::REQUEST_DECIDE, 'return' => action::REQUEST_DECIDE, 'close' => action::REQUEST_DECIDE];
if (!isset($actions[$do])) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$title = get_string('sol:' . $do, 'local_syllabus');
$url = page::setup('/request_action.php', ['id' => $id, 'do' => $do], $title);
page::require_by_id($actions[$do], target::REQUEST, $id);
$request = request_service::get($id);
$items = request_service::items($id);
$back = new \core\url('/local/syllabus/request.php', ['id' => $id]);
$PAGE->navbar->add(s(request_service::codes($items)), $back);
$PAGE->navbar->add($title);

$summary = '';
$fingerprint = '';
if ($do === 'exception') {
    // The exception shows the criteria it covers and their references, computed now (CA-SOL-07.1); the confirmation
    // carries their fingerprint, so a change before the grant is refused (D-088 f, Codex S11-S12 H2).
    $criteria = checklist::evaluate($id);
    $fingerprint = checklist::fingerprint($criteria);
    $unmet = array_map(
        fn(string $key): string => html_writer::tag('li', s($criteria[$key]->detail !== ''
            ? get_string('sol:exception:criterion', 'local_syllabus', (object) [
                'label' => $criteria[$key]->label,
                'detail' => $criteria[$key]->detail,
            ]) : $criteria[$key]->label)),
        checklist::unmet($criteria)
    );
    $summary = $unmet ? html_writer::div(s(get_string('sol:exception:unmet', 'local_syllabus')))
        . html_writer::tag('ul', implode('', $unmet)) : '';
}
// Whether this submission would go by exception: criteria unmet that the exception granted covers (AG-47).
$byexception = false;
if ($do === 'send') {
    $criteria = checklist::evaluate($id);
    $byexception = checklist::unmet($criteria) && !submission::uncovered($request, $criteria);
}
$form = new request_action_form($url, [
    'requestid' => $id,
    'do' => $do,
    'lockversion' => (int) $request->lockversion,
    'summary' => $summary,
    'fingerprint' => $fingerprint,
    // Any subject without new inputs asks reception to confirm the justification (HU-SOL-05).
    'nonew' => (bool) array_filter($items, fn(\stdClass $row): bool => (int) $row->nonewinputs === 1),
    'exception' => $byexception,
]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $userid = (int) $USER->id;
    try {
        if ($do === 'send') {
            $package = submission::send($userid, $id, (int) $data->lockversion, !empty($data->confirm));
            $message = get_string('sol:sent', 'local_syllabus', (int) $package->version);
        } else if ($do === 'admit') {
            $checks = array_values(array_filter(
                reception::CHECKS,
                fn(string $check): bool => !empty($data->{'check_' . $check})
            ));
            reception::admit($userid, $id, (int) $data->lockversion, $checks, !empty($data->confirmnonew), (string) $data->note);
            $message = get_string('sol:admitted', 'local_syllabus');
        } else if ($do === 'return') {
            reception::return($userid, $id, (int) $data->lockversion, (string) $data->reason);
            $message = get_string('sol:returned', 'local_syllabus');
        } else if ($do === 'close') {
            reception::close($userid, $id, (int) $data->lockversion, (string) $data->reason);
            $message = get_string('sol:closed', 'local_syllabus');
        } else if ($do === 'cancel') {
            request_service::cancel($userid, $id, (string) $data->reason, (int) $data->lockversion);
            $message = get_string('sol:cancelled', 'local_syllabus');
        } else {
            submission::grant_exception(
                $userid,
                $id,
                (string) $data->reason,
                (int) $data->lockversion,
                (string) ($data->fingerprint ?? '')
            );
            $message = get_string('sol:exception:granted', 'local_syllabus');
        }
        redirect($back, $message, null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (access_denied_exception $e) {
        // Someone acted first (another submission, a cancellation): the page was stale, not forbidden (CA-SOL-06.6).
        if ((int) request_service::get($id)->lockversion !== (int) $data->lockversion) {
            redirect($back, get_string('sol:error:changed', 'local_syllabus'), null, \core\output\notification::NOTIFY_ERROR);
        }
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
echo $OUTPUT->header();
echo $OUTPUT->heading(s(request_service::codes($items) . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
