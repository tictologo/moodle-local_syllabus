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
 * A version of the academic package of a request, by the blocks of contratos §05 (HU-SOL-08, HU-SOL-11).
 *
 * Read only: no page nor service changes a package (RN-SOL-20, CA-SOL-08.7).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\request\package_builder;
use local_syllabus\output\package_view;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$title = get_string('sol:package', 'local_syllabus');
$url = page::setup('/package.php', ['id' => $id], $title);
$row = $DB->get_record_sql(
    "SELECT p.id, p.requestitemid, p.version, i.requestid
       FROM {" . package_builder::TABLE . "} p
       JOIN {local_syllabus_request_item} i ON i.id = p.requestitemid
      WHERE p.id = :id",
    ['id' => $id]
);
// A missing package and one outside the reach of the reader get the generic answer and the same trace: «notfound» on
// the package id received, never attributed to the real request (CA-GEN-02.4, Codex S11-S12 H7).
$decision = $row ? permission_service::check((int) $USER->id, action::PACKAGE_VIEW, target::request((int) $row->requestid))
    : null;
if (!$row || (!$decision->allowed && in_array($decision->reason, decision::OUT_OF_SCOPE, true))) {
    try {
        permission_service::deny_not_found((int) $USER->id, action::PACKAGE_VIEW, 'package', $id);
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}
page::require_by_id(action::PACKAGE_VIEW, target::REQUEST, (int) $row->requestid);
$read = package_builder::read($id);
$package = $read['package'];
$back = new \core\url('/local/syllabus/request.php', ['id' => $row->requestid]);
$PAGE->navbar->add(s($package['traceability']['requestcode']), $back);
$PAGE->navbar->add($title);

// Each block of the package as readable definition lists, escaped (AG-36).
$view = new package_view((int) $row->requestitemid, (int) $read['version']);

echo $OUTPUT->header();
echo $OUTPUT->heading(s($package['traceability']['requestcode'] . ' · ' . $title . ' · '
    . get_string('sol:package:version', 'local_syllabus', $read['version'])));
if (!empty($package['request']['exception'])) {
    // The mark is visible at the top of the package (CA-SOL-07.5).
    $exception = $package['request']['exception'];
    $by = core_user::get_user((int) $exception['by']);
    $detail = get_string('sol:exception:detail', 'local_syllabus', (object) [
        'by' => $by ? fullname($by) : '—',
        'time' => package_view::format_time((int) $exception['time']),
        'criteria' => implode('; ', array_map(
            fn(string $key): string => get_string('sol:check:' . $key, 'local_syllabus'),
            (array) $exception['criteria']
        )),
    ]);
    echo $OUTPUT->notification(s(get_string('sol:exception:mark', 'local_syllabus') . ': '
        . $exception['reason'] . ' ' . $detail), 'warning', false);
}
if (!$read['intact']) {
    // Only a reader who already had access sees the diagnosis of an altered version, with the warning that it is not
    // valid evidence: the API never serves it and the admission refuses it (Codex S11-S12 H5).
    echo $OUTPUT->notification(s(get_string('sol:package:alterednotice', 'local_syllabus')), 'error', false);
}
echo html_writer::div(page::badge(get_string(
    $read['intact'] ? 'sol:package:intact' : 'sol:package:altered',
    'local_syllabus'
), $read['intact'] ? 'success' : 'danger') . ' ' . s($read['contenthash']), 'small mb-3 sy-huella');
echo html_writer::start_div('sy-paquete');
foreach (package_builder::BLOCKS as $block) {
    echo html_writer::start_tag('section', ['class' => 'sy-bloque card card-body mb-3', 'data-block' => $block]);
    echo $OUTPUT->heading(get_string('sol:block:' . $block, 'local_syllabus'), 3);
    echo $view->block($block, $package[$block]);
    echo html_writer::end_tag('section');
}
echo html_writer::end_div();
echo $OUTPUT->footer();
