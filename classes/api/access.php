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

namespace local_syllabus\api;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\request\request_service;

/**
 * Authorisation of the public API on behalf of a user (servicios-y-eventos.md section 2, D-035, D-052).
 *
 * A read by item is allowed when the effective permission of Syllabus allows it; otherwise, only for an admitted item,
 * the hook project_access_requested asks Virtualización whether the user has the project assigned. Every denial stays
 * in the history with the generic answer (CA-GEN-02.4, CA-SOL-11.7). get_admitted requires local/syllabus:readadmitted
 * evaluated without doanything (D-052, CA-GEN-08.8).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class access {
    /** @var string Capability of the scheduled tasks of Virtualización (D-052). */
    public const CAP_READADMITTED = 'local/syllabus:readadmitted';

    /** @var string Action recorded on a denied call to request::get_admitted. */
    public const ACTION_GETADMITTED = 'api_get_admitted';

    /**
     * Requires the reading of a request item through the API.
     *
     * @param int $userid User on whose behalf the consumer reads.
     * @param int $requestitemid Item, the integration key.
     * @param string $action action::REQUEST_VIEW or action::PACKAGE_VIEW.
     * @return \stdClass The item with requestid.
     * @throws access_denied_exception If the item is missing or the user may not read it.
     */
    public static function require_item(int $userid, int $requestitemid, string $action): \stdClass {
        global $DB;
        $item = $DB->get_record(request_service::ITEMS, ['id' => $requestitemid]);
        if (!$item) {
            permission_service::deny_not_found($userid, $action, 'request_item', $requestitemid);
        }
        $target = target::request((int) $item->requestid);
        $decision = permission_service::check($userid, $action, $target);
        if ($decision->allowed) {
            permission_service::require_access($userid, $action, $target);
            return $item;
        }
        // A suspended or deleted user is never asked about: the hook answers only for active users (D-035).
        if ($target->status === request_service::ADMITTED && $decision->reason !== decision::REASON_USER) {
            // Only an admitted item has a project in Virtualización (CA-SOL-10.6): the hook answers for its profiles.
            $hook = new \local_syllabus\hook\project_access_requested($userid, $requestitemid);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            if ($hook->is_granted()) {
                return $item;
            }
        }
        permission_service::deny($userid, $action, $target, $decision->reason);
    }

    /**
     * Requires the capability of the scheduled tasks of Virtualización, without doanything (D-052).
     *
     * @param int $userid Service user.
     * @throws access_denied_exception If the user lacks it.
     */
    public static function require_readadmitted(int $userid): void {
        $active = $userid > 0 && $GLOBALS['DB']->record_exists('user', ['id' => $userid, 'deleted' => 0, 'suspended' => 0]);
        if (!$active || !has_capability(self::CAP_READADMITTED, \core\context\system::instance(), $userid, false)) {
            permission_service::deny_without_scope($userid, self::ACTION_GETADMITTED, target::REQUEST);
        }
    }
}
