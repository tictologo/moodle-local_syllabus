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
 * Operations of a delivery without their own form: mark a topic as developed (HU-INS-06) and delete a resource
 * (CA-INS-04.9), both after the session key and with the permission checked again by the service.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$do = required_param('do', PARAM_ALPHA);
$id = required_param('id', PARAM_INT);
$title = get_string('ins:title', 'local_syllabus');
$url = page::setup('/delivery_action.php', ['do' => $do, 'id' => $id], $title);
$userid = (int) $USER->id;

/**
 * Runs an operation and redirects back with its result.
 *
 * @param callable $operation Operation.
 * @param \core\url $back Page to return to.
 */
function local_syllabus_delivery_run(callable $operation, \core\url $back): never {
    try {
        $operation();
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

switch ($do) {
    case 'develop':
        require_sesskey();
        $row = page::require_delivery_part(
            delivery_service::TOPICS,
            ['id' => $id],
            delivery_service::ENTITY_TOPIC,
            action::DELIVERY_EDIT
        );
        page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $row->deliveryid);
        local_syllabus_delivery_run(
            fn() => delivery_service::mark_developed($userid, $id),
            new \core\url('/local/syllabus/delivery.php', ['id' => $row->deliveryid, 'topic' => $id])
        );
        break;
    case 'deleteresource':
        $resource = page::require_delivery_part(resource_service::TABLE, ['id' => $id], 'resource', action::DELIVERY_EDIT);
        page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $resource->deliveryid);
        $back = new \core\url('/local/syllabus/delivery.php', ['id' => $resource->deliveryid]);
        if (optional_param('confirm', 0, PARAM_BOOL)) {
            require_sesskey();
            local_syllabus_delivery_run(fn() => resource_service::delete($userid, $id), $back);
        }
        $label = delivery_target::label_of(delivery_service::get((int) $resource->deliveryid));
        $PAGE->navbar->add($label, $back);
        $PAGE->navbar->add(get_string('delete'));
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('ins:res:confirmdelete', 'local_syllabus', s($resource->name)),
            new \core\url('/local/syllabus/delivery_action.php', ['do' => $do, 'id' => $id, 'confirm' => 1]),
            $back
        );
        echo $OUTPUT->footer();
        break;
    default:
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
