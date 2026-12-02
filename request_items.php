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
 * Adds a subject to a grouped request or removes one while it was never sent (HU-SOL-05). Only by POST.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\request_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);
require_sesskey();

$id = required_param('id', PARAM_INT);
$do = required_param('do', PARAM_ALPHA);
$seen = required_param('lockversion', PARAM_INT);
if (!in_array($do, ['add', 'remove'], true)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
page::setup('/request_items.php', ['id' => $id], get_string('sol:title', 'local_syllabus'));
// Removing an archived subject from a request left read only needs the authority that cancels it (Codex S16-S19, H4).
page::require_by_id($do === 'remove' ? request_service::removal_action($id) : action::REQUEST_EDIT, target::REQUEST, $id);
$back = new \core\url('/local/syllabus/request.php', ['id' => $id]);
try {
    if ($do === 'add') {
        $itemid = request_service::add_item((int) $USER->id, $id, required_param('subjectid', PARAM_INT), $seen);
        $back->param('itemid', $itemid);
        $message = get_string('sol:group:added', 'local_syllabus');
    } else {
        request_service::remove_item((int) $USER->id, $id, required_param('itemid', PARAM_INT), $seen);
        $message = get_string('sol:group:removed', 'local_syllabus');
    }
    redirect($back, $message, null, \core\output\notification::NOTIFY_SUCCESS);
} catch (validation_exception $e) {
    redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
} catch (access_denied_exception $e) {
    if ((int) request_service::get($id)->lockversion !== $seen) {
        redirect($back, get_string('sol:error:changed', 'local_syllabus'), null, \core\output\notification::NOTIFY_ERROR);
    }
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
