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
 * A read by item is allowed when the effective permission of Syllabus allows it by grant or assignment, never by the
 * read-only view of site administrators, which belongs to the interface (D-083, D-091 a); otherwise, only for an
 * admitted item, the hook project_access_requested asks Virtualización whether the user has the project assigned. Every
 * denial stays in the history with the generic answer (CA-GEN-02.4, CA-SOL-11.7). get_admitted requires local/syllabus:readadmitted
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
        // Without the global reading of site administrators: through the API they read only by assignment (D-091 a).
        $decision = permission_service::check_assigned($userid, $action, $target);
        if ($decision->allowed) {
            // This decision is the one that authorises: evaluating again with the rule of the interface could grant by
            // the global reading if the assignment ended in between (Codex S15 H4).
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
     * Requires the reading of a record of context through the API: a subject or a revision of a syllabus (contract 1.3.0).
     *
     * The effective permission by grant or assignment, never the global reading of site administrators (D-091 a);
     * otherwise the hook of the project for one of the admitted items given, which ties the reading to a project that
     * contains the record (D-035: Syllabus grants the package and the revisions it contains). The answer of the hook is
     * checked again like in require_item(). A record missing or outside the reach of the user leaves the same trace.
     *
     * @param int $userid User on whose behalf the consumer reads.
     * @param string $action action::SUBJECT_VIEW or action::SYLLABUS_VIEW.
     * @param string $entitytype target::SUBJECT or target::SYLLABUS_REVISION.
     * @param int $entityid Record received.
     * @param callable $items Returns the ids of the admitted items whose project contains the record, read only when the
     *     effective permission does not allow the reading.
     * @param array $trace What the history keeps for a record missing or out of reach, so that both leave the same trace
     *     (Codex S11-S12 H7): requestedid and further details; by default the id received.
     * @return target The record authorised.
     * @throws access_denied_exception If the record is missing or the user may not read it.
     * @throws \coding_exception If the type is not a record of context.
     */
    public static function require_context(
        int $userid,
        string $action,
        string $entitytype,
        int $entityid,
        callable $items,
        array $trace = []
    ): target {
        $loaders = [target::SUBJECT => 'subject', target::SYLLABUS_REVISION => 'syllabus_revision'];
        if (!isset($loaders[$entitytype])) {
            throw new \coding_exception('Not a record of context: ' . $entitytype);
        }
        $trace += ['requestedid' => $entityid];
        $requestedid = (int) $trace['requestedid'];
        unset($trace['requestedid']);
        try {
            $target = call_user_func([target::class, $loaders[$entitytype]], $entityid);
        } catch (access_denied_exception $e) {
            permission_service::deny_not_found($userid, $action, $entitytype, $requestedid, $trace);
        }
        $decision = permission_service::check_assigned($userid, $action, $target);
        if ($decision->allowed) {
            // The same single decision as in require_item(), never a second one that could grant by viewall.
            return $target;
        }
        if ($decision->reason !== decision::REASON_USER) {
            foreach ($items() as $itemid) {
                if (self::project_grants($userid, $action, (int) $itemid)) {
                    return $target;
                }
            }
        }
        if (in_array($decision->reason, decision::OUT_OF_SCOPE, true)) {
            permission_service::deny_not_found($userid, $action, $entitytype, $requestedid, $trace);
        }
        permission_service::deny($userid, $action, $target, $decision->reason);
    }

    /**
     * Whether the hook grants the project of an admitted item to an active user, checked again after its answer.
     *
     * @param int $userid User.
     * @param string $action Action read, for the history of a denial after the answer.
     * @param int $requestitemid Admitted item.
     * @return bool False if the hook does not grant it or the item is no longer admitted.
     * @throws access_denied_exception If the account became inactive while the hook answered.
     */
    private static function project_grants(int $userid, string $action, int $requestitemid): bool {
        $item = self::read($requestitemid);
        if (!$item || !self::admitted($item)) {
            return false;
        }
        $hook = new \local_syllabus\hook\project_access_requested($userid, $requestitemid);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);
        if (!$hook->is_granted()) {
            return false;
        }
        $after = self::read($requestitemid);
        if (!permission_service::is_active_user($userid)) {
            permission_service::deny($userid, $action, target::request((int) $item->requestid), decision::REASON_USER);
        }
        return $after && self::admitted($after);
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
