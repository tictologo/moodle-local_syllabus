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

namespace local_syllabus\local\request;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\code_generator;
use local_syllabus\local\validation_exception;

/**
 * Explicit adoption of an updated academic package (HU-SEG-08, RN-SEG-21, RN-SOL-20, D-033, D-052).
 *
 * Virtualización asks, with a reason, that the project of an admitted item take a new approved revision of the syllabus
 * of the same subject, a new approved delivery of inputs, or both. Syllabus checks them, creates the next version of the
 * package and keeps the earlier ones unchanged: an approved revision alone never changes the package (CA-SEG-08.3). The
 * actor needs local/syllabus:adoptpackage in the system context, evaluated without doanything, so a site administrator
 * does not adopt by being one (CA-SEG-08.4). In the MVP the simulated provider adopts on behalf of Virtualización, marked
 * as simulated (CA-SEG-08.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class adoption {
    /** @var string Capability of the adopter (D-052). No default archetype. */
    public const CAPABILITY = 'local/syllabus:adoptpackage';

    /** @var string Action recorded in the history, also on a denial. */
    public const ACTION = 'package_adopt';

    /** @var string Origin of an adoption by Virtualización. */
    public const ORIGIN_REAL = 'real';

    /** @var string Origin of an adoption by the simulated provider of the MVP (CA-SEG-08.5). */
    public const ORIGIN_SIMULATED = 'simulated';

    /** @var int Longest reason accepted. */
    public const MAX_REASON = 2000;

    /**
     * Adopts an approved revision, a new approved delivery, or both, for the project of an admitted item.
     *
     * @param int $requestitemid Item, the integration key.
     * @param int $syllabusrevid Approved revision (current or historic) of the syllabus of the same subject.
     * @param int|null $deliveryid Approved delivery of inputs of the same subject on that revision; null keeps the inputs
     *     of the earlier version.
     * @param string $reason Why, required.
     * @param int $userid Actor that Virtualización reports.
     * @param string $origin ORIGIN_REAL or ORIGIN_SIMULATED.
     * @param callable|null $within Called inside the lock and the transaction of the adoption, with the item, the revision
     *     adopted and the new row, so that what follows from it (the simulated provider resolving its blocks) commits or
     *     rolls back with the version.
     * @return int The number of the new version.
     * @throws access_denied_exception If the actor lacks the capability or is inactive, or the item is missing or not
     *     admitted.
     * @throws validation_exception If the reason is empty, the latest version is missing or altered, the revision or the
     *     delivery is not approved or of another subject, or nothing new would be fixed.
     */
    public static function adopt(
        int $requestitemid,
        int $syllabusrevid,
        ?int $deliveryid,
        string $reason,
        int $userid,
        string $origin = self::ORIGIN_REAL,
        ?callable $within = null
    ): int {
        global $DB;
        if (!in_array($origin, [self::ORIGIN_REAL, self::ORIGIN_SIMULATED], true)) {
            throw new \coding_exception('Unknown origin of an adoption: ' . $origin);
        }
        // The lock of Syllabus guards the numbering only until the commit: inside a transaction of the caller it would be
        // released before the version is visible to another process (Codex S15 H8, contract section 5.4).
        $DB->transactions_forbidden();
        self::require_adopter($userid);
        $reason = trim($reason);
        if ($reason === '' || \core_text::strlen($reason) > self::MAX_REASON) {
            throw new validation_exception(['reason' => get_string('seg:adopt:error:reason', 'local_syllabus')]);
        }
        [$request, $item, $row] = code_generator::with_lock(
            function () use ($DB, $requestitemid, $syllabusrevid, $deliveryid, $reason, $userid, $origin, $within): array {
                $item = $DB->get_record(request_service::ITEMS, ['id' => $requestitemid]);
                if (!$item) {
                    permission_service::deny_not_found($userid, self::ACTION, 'request_item', $requestitemid);
                }
                $request = request_service::get((int) $item->requestid);
                $target = target::request((int) $request->id);
                // Only an admitted item has a project in Virtualización (CA-SOL-10.6).
                if ($request->status !== request_service::ADMITTED || $item->admissibility !== 'admitted') {
                    permission_service::deny($userid, self::ACTION, $target, decision::REASON_STATE);
                }
                $revision = self::approved_revision($syllabusrevid, (int) $item->subjectid);
                // The version adopted from must be intact: an altered one is never carried into a new fingerprint (Codex
                // S11-S12 H5). The refusal stays in the history, outside the transaction.
                $versions = package_builder::versions((int) $item->id);
                $latest = reset($versions);
                $earlier = $latest ? package_builder::read((int) $latest->id) : null;
                if (!$earlier || !$earlier['intact']) {
                    package_builder::record_altered($userid, $item, $earlier, 'adopt');
                    throw new validation_exception(['package' => get_string(
                        $earlier ? 'sol:error:packagealtered' : 'sol:error:packagemissing',
                        'local_syllabus'
                    )]);
                }
                $earlierdeliveries = array_map('intval', $earlier['package']['traceability']['deliveryids'] ?? []);
                if ($deliveryid !== null) {
                    self::approved_delivery($deliveryid, (int) $item->subjectid, (int) $revision->id);
                    $deliveries = [$deliveryid];
                    $inputs = null;
                } else {
                    $deliveries = $earlierdeliveries;
                    $inputs = $earlier['package']['inputs'];
                }
                // Inputs carried from a version of schema 1 have no pinned files: the new version keeps that schema.
                $schema = $inputs === null ? package_builder::SCHEMA
                    : min(package_builder::SCHEMA, (int) $earlier['schemaversion']);
                $samerevision = (int) $revision->id === (int) $latest->syllabusrevid;
                $samedeliveries = $deliveries == $earlierdeliveries;
                if ($samerevision && $samedeliveries) {
                    throw new validation_exception(['syllabusrevid' => get_string('seg:adopt:error:nothingnew', 'local_syllabus')]);
                }
                $now = institutional_clock::now();
                $basis = [
                    'syllabusrevid' => (int) $revision->id,
                    'schemaversion' => $schema,
                    'deliveries' => $deliveries,
                    'inputs' => $inputs,
                    'earlier' => $earlier['package'],
                    'adoption' => [
                        'by' => $userid,
                        'time' => $now,
                        'reason' => $reason,
                        'origin' => $origin,
                        'fromversion' => (int) $latest->version,
                        'fromsyllabusrevid' => (int) $latest->syllabusrevid,
                        'syllabusrevid' => (int) $revision->id,
                        'deliveryid' => $deliveryid,
                    ],
                ];
                $transaction = $DB->start_delegated_transaction();
                try {
                    $row = self::write($request, $item, $latest, $revision, $basis, $deliveryid, $reason, $userid, $origin);
                    if ($within !== null) {
                        $within($item, $revision, $row);
                    }
                    $transaction->allow_commit();
                } catch (\Throwable $e) {
                    // Nothing of the adoption stays: neither the version, nor its history, nor what the simulation
                    // resolved (Codex S15 H8).
                    $transaction->rollback($e);
                }
                return [$request, $item, $row];
            }
        );
        \local_syllabus\event\package_version_created::create_from_package($request, $item, $row, $userid)->trigger();
        return (int) $row->version;
    }

    /**
     * Requires an active account and the capability of adopting, without doanything, before anything of the item is
     * read; a denial stays in the history (CA-SEG-08.4, Codex S15 H6).
     *
     * @param int $userid Actor.
     * @throws \local_syllabus\local\access\access_denied_exception If the actor may not adopt.
     */
    public static function require_adopter(int $userid): void {
        $nobody = new target(target::REQUEST, 0, 0, '');
        if (!permission_service::is_active_user($userid)) {
            permission_service::deny($userid, self::ACTION, $nobody, decision::REASON_USER);
        }
        if (!has_capability(self::CAPABILITY, \core\context\system::instance(), $userid, false)) {
            permission_service::deny($userid, self::ACTION, $nobody, decision::REASON_CAPABILITY);
        }
    }

    /**
     * Writes the new version and its entry in the history, inside the transaction of the adoption.
     *
     * @param \stdClass $request Request.
     * @param \stdClass $item Item.
     * @param \stdClass $latest Version adopted from.
     * @param \stdClass $revision Revision adopted.
     * @param array $basis Basis of package_builder::build().
     * @param int|null $deliveryid Delivery adopted.
     * @param string $reason Why.
     * @param int $userid Adopter.
     * @param string $origin real or simulated.
     * @return \stdClass The package row.
     */
    private static function write(
        \stdClass $request,
        \stdClass $item,
        \stdClass $latest,
        \stdClass $revision,
        array $basis,
        ?int $deliveryid,
        string $reason,
        int $userid,
        string $origin
    ): \stdClass {
        // The item adopted, also inside a grouped request (HU-SOL-05).
        $row = package_builder::store((int) $request->id, $userid, $reason, $basis, (int) $item->id);
        recorder::record(request_service::ENTITY, (int) $request->id, (int) $request->unitid, self::ACTION, $userid, null, [
            'code' => (string) $item->code,
            'requestitemid' => (int) $item->id,
            'origin' => $origin,
            'fromversion' => (int) $latest->version,
            'version' => (int) $row->version,
            'fromsyllabusrevid' => (int) $latest->syllabusrevid,
            'syllabusrevid' => (int) $revision->id,
            'revision' => syllabus_service::label($revision, (string) $revision->code),
            'deliveryid' => $deliveryid,
            'reason' => $reason,
        ], (string) $latest->contenthash, (string) $row->contenthash);
        return $row;
    }

    /**
     * An approved revision of the syllabus of the subject (CA-SEG-08.2).
     *
     * @param int $revid Revision.
     * @param int $subjectid Subject of the item.
     * @return \stdClass The revision with code.
     * @throws validation_exception If it does not exist, is not approved or belongs to another subject.
     */
    private static function approved_revision(int $revid, int $subjectid): \stdClass {
        global $DB;
        $exists = $DB->record_exists(syllabus_service::REVISIONS, ['id' => $revid]);
        $revision = $exists ? syllabus_service::get_revision($revid) : null;
        if (!$revision || (int) $revision->subjectid !== $subjectid) {
            throw new validation_exception(['syllabusrevid' => get_string('seg:adopt:error:revision', 'local_syllabus')]);
        }
        if (!in_array($revision->status, [syllabus_service::CURRENT, syllabus_service::HISTORIC], true)) {
            throw new validation_exception(['syllabusrevid' => get_string('seg:adopt:error:notapproved', 'local_syllabus')]);
        }
        return $revision;
    }

    /**
     * An approved delivery of the subject on the revision adopted.
     *
     * @param int $deliveryid Delivery.
     * @param int $subjectid Subject of the item.
     * @param int $revid Revision adopted.
     * @throws validation_exception If it does not exist, is not approved or is of another subject or revision.
     */
    private static function approved_delivery(int $deliveryid, int $subjectid, int $revid): void {
        global $DB;
        $delivery = $DB->get_record(delivery_service::TABLE, ['id' => $deliveryid], 'id, subjectid, syllabusrevid, status');
        if (!$delivery || (int) $delivery->subjectid !== $subjectid || (int) $delivery->syllabusrevid !== $revid) {
            throw new validation_exception(['deliveryid' => get_string('seg:adopt:error:delivery', 'local_syllabus')]);
        }
        if ($delivery->status !== delivery_service::APPROVED) {
            throw new validation_exception(['deliveryid' => get_string('seg:adopt:error:notapproved', 'local_syllabus')]);
        }
    }
}
