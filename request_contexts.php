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
 * Contexts of use of a request: receiving plans, modality of use and justification of a warning (HU-SOL-02, 04).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\request_contexts_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\request\request_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('sol:contexts:edit', 'local_syllabus');
$itemid = optional_param('itemid', 0, PARAM_INT);
$url = page::setup('/request_contexts.php', array_filter(['id' => $id, 'itemid' => $itemid]), $title);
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

$admissible = request_service::admissible_contexts((int) $item->subjectid);
$current = request_service::contexts((int) $item->id);
$labels = [];
$warnings = [];
foreach ($admissible as $participationid => $context) {
    $labels[$participationid] = s($context->programcode . ' · ' . $context->programname . ' · ' . $context->plancode . ' · '
        . $context->planname);
    $authorised = isset($current[$participationid]) && (int) $current[$participationid]->usemodalityid
        ? request_service::modality_warning($context, (int) $current[$participationid]->usemodalityid) : null;
    if ($authorised !== null) {
        $warnings[$participationid] = html_writer::div(s(get_string('sol:warning', 'local_syllabus', (object) [
            'program' => format_string($context->programname, true, ['escape' => false]),
            'authorised' => $authorised,
        ])), 'alert alert-warning');
    }
}
if (!$labels) {
    redirect($back, get_string('sol:contexts:none', 'local_syllabus'), null, \core\output\notification::NOTIFY_WARNING);
}
$kept = array_map(fn(\stdClass $c): int => (int) $c->usemodalityid, $current);
$form = new request_contexts_form($url, [
    'requestid' => $id,
    'lockversion' => (int) $request->lockversion,
    'contexts' => $labels,
    // The select escapes its options: names formatted without escaping.
    'modalities' => array_map(
        fn(string $name): string => format_string($name, true, ['escape' => false]),
        catalog_service::selectable(catalog_service::TYPE_MODALITY, $kept)
    ),
    'warnings' => $warnings,
]);
$defaults = ['include' => [], 'modality' => [], 'justification' => []];
foreach ($current as $participationid => $context) {
    $defaults['include'][$participationid] = 1;
    $defaults['modality'][$participationid] = (int) $context->usemodalityid;
    $defaults['justification'][$participationid] = $context->justification;
}
$form->set_data($defaults);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    try {
        request_service::set_contexts((int) $USER->id, $id, $form->chosen($data), (int) $data->lockversion, (int) $item->id);
        $warned = array_filter(request_service::contexts((int) $item->id), fn(\stdClass $c): bool => (int) $c->modalitywarning
            && $c->justification === null);
        // A warning without justification stays on this page, where the justification is written (CA-SOL-04.1).
        redirect(
            $warned ? $url : $back,
            get_string($warned ? 'sol:contexts:justify' : 'sol:saved', 'local_syllabus'),
            null,
            $warned ? \core\output\notification::NOTIFY_WARNING : \core\output\notification::NOTIFY_SUCCESS
        );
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
