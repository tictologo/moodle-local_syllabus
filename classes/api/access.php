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
     * The answer of the hook arrives from another plugin and may take time: the state of the item, of the request and
     * the account of the user are checked before asking and again after the answer, and the item and the request are
     * read again then, so the caller builds its answer on a coherent view taken after the authorisation (Codex S11-S12
     * H4). The hook is dispatched outside any lock of Syllabus.
     *
     * A reference that does not exist and one outside the reach of the user (decision::OUT_OF_SCOPE: inactive, without
     * capability nor assignment in its unit) leave the same trace: reason notfound, type request_item, no entity nor
     * unit and the id received, never the content of the request (Codex S11-S12 H7).
     *
     * @param int $userid User on whose behalf the consumer reads.
     * @param int $requestitemid Item, the integration key.
     * @param string $action action::REQUEST_VIEW or action::PACKAGE_VIEW.
     * @param array $extra Further details of a denial for the history, such as the version asked for.
     * @return \stdClass The item, read after the authorisation, with the request in the property request.
     * @throws access_denied_exception If the item is missing or the user may not read it.
     */
    public static function require_item(int $userid, int $requestitemid, string $action, array $extra = []): \stdClass {
        $item = self::read($requestitemid);
        if (!$item) {
            self::deny_unreachable($userid, $action, $requestitemid, $extra);
        }
        $target = target::request((int) $item->requestid);
        $decision = permission_service::check($userid, $action, $target);
        if ($decision->allowed) {
            permission_service::require_access($userid, $action, $target);
            return self::read($requestitemid) ?? self::deny_unreachable($userid, $action, $requestitemid, $extra);
        }
        // A suspended or deleted user is never asked about: the hook answers only for active users (D-035). Only an
        // admitted item has a project in Virtualización (CA-SOL-10.6): the hook answers for its profiles.
        if ($decision->reason !== decision::REASON_USER && self::admitted($item)) {
            $hook = new \local_syllabus\hook\project_access_requested($userid, $requestitemid);
            \core\di::get(\core\hook\manager::class)->dispatch($hook);
            if ($hook->is_granted()) {
                // Checked again after the answer: a closure, a cancellation or a suspension meanwhile wins.
                $after = self::read($requestitemid);
                if (!$after) {
                    self::deny_unreachable($userid, $action, $requestitemid, $extra);
                }
                $now = target::request((int) $after->requestid);
                if (!permission_service::is_active_user($userid)) {
                    permission_service::deny($userid, $action, $now, decision::REASON_USER);
                }
                if (!self::admitted($after)) {
                    permission_service::deny($userid, $action, $now, decision::REASON_STATE);
                }
                return $after;
            }
        }
        if (in_array($decision->reason, decision::OUT_OF_SCOPE, true)) {
            self::deny_unreachable($userid, $action, $requestitemid, $extra);
        }
        permission_service::deny($userid, $action, $target, $decision->reason);
    }

    /**
     * Denies a reference that does not exist or lies outside the reach of the user, with the same trace for both.
     *
     * @param int $userid User who acted.
     * @param string $action Attempted action.
     * @param int $requestitemid Item received.
     * @param array $extra Further details, such as the version asked for.
     * @throws access_denied_exception Always.
     */
    public static function deny_unreachable(int $userid, string $action, int $requestitemid, array $extra = []): never {
        permission_service::deny_not_found($userid, $action, 'request_item', $requestitemid, $extra);
    }

    /**
     * An item with its request, read now.
     *
     * @param int $requestitemid Item.
     * @return \stdClass|null The item with the request in the property request; null if missing.
     */
    private static function read(int $requestitemid): ?\stdClass {
        global $DB;
        $item = $DB->get_record(request_service::ITEMS, ['id' => $requestitemid]);
        if (!$item) {
            return null;
        }
        $item->request = request_service::get((int) $item->requestid);
        return $item;
    }

    /**
     * Whether an item and its request are admitted, the only state with a project in Virtualización (CA-SOL-10.6).
     *
     * @param \stdClass $item Item with its request.
     * @return bool
     */
    private static function admitted(\stdClass $item): bool {
        return $item->request->status === request_service::ADMITTED && $item->admissibility === 'admitted';
    }

    /**
     * Requires the capability of the scheduled tasks of Virtualización, without doanything (D-052).
     *
     * @param int $userid Service user.
     * @throws access_denied_exception If the user lacks it.
     */
    public static function require_readadmitted(int $userid): void {
        // The same predicate of an active account as the central evaluator: not deleted, suspended, guest nor nologin
        // (Codex S11-S12 H6).
        $context = \core\context\system::instance();
        if (!permission_service::is_active_user($userid) || !has_capability(self::CAP_READADMITTED, $context, $userid, false)) {
            permission_service::deny_without_scope($userid, self::ACTION_GETADMITTED, target::REQUEST);
        }
    }
}
