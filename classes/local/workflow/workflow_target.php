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

namespace local_syllabus\local\workflow;

use local_syllabus\local\access\target;

/**
 * Adapter of one type of record to the common engine of submission and decision (ADR-005).
 *
 * The engine owns the order of the steps (lock, permission at the instant, state, fingerprint, act, acknowledgements,
 * decision row, history, event, notification); the adapter says what the record is, who may act on it, what blocks
 * or warns and what each transition writes. The record returned by load() always carries id, status, lockversion,
 * contenthash, unitid, unittype and revnum.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
interface workflow_target {
    /**
     * Type of the record in local_syllabus_decision.targettype (max 20 characters).
     *
     * @return string
     */
    public function type(): string;

    /**
     * Entity type of the record in the history and in the permission service.
     *
     * @return string
     */
    public function entity(): string;

    /**
     * Table of the record: it holds status, contenthash, lockversion, timemodified and usermodified.
     *
     * @return string
     */
    public function table(): string;

    /**
     * Status of the record after an operation (docs/diseno/estados.md).
     *
     * @param string $operation Operation.
     * @return string
     */
    public function status_after(string $operation): string;

    /**
     * Loads the record from the server.
     *
     * @param int $id Record id.
     * @return \stdClass|null Null if it does not exist.
     */
    public function load(int $id): ?\stdClass;

    /**
     * Resource of the lock under which every write of the record runs (ADR-005).
     *
     * @param \stdClass $record Record.
     * @return string
     */
    public function lock_resource(\stdClass $record): string;

    /**
     * Action of the permission service that an operation requires, and the target it is evaluated on.
     *
     * @param \stdClass $record Record.
     * @param string $operation One of the decision_service operations.
     * @return array{0: string, 1: target}
     */
    public function access(\stdClass $record, string $operation): array;

    /**
     * Content presented for the decision, with logical keys only, for the fingerprint.
     *
     * @param \stdClass $record Record.
     * @return array
     */
    public function content(\stdClass $record): array;

    /**
     * Blocking validations: while any fails, the record is neither submitted nor approved (RN-APR-21).
     *
     * @param \stdClass $record Record.
     * @return string[] Messages, empty when nothing blocks.
     */
    public function blockers(\stdClass $record): array;

    /**
     * Current warnings: each one must be acknowledged to approve (D-025).
     *
     * @param \stdClass $record Record.
     * @return array<string, string> Text keyed by a stable key.
     */
    public function warnings(\stdClass $record): array;

    /**
     * Whether approving needs the PDF of the act (D-016, extended by Q-32 to plans).
     *
     * @param \stdClass $record Record.
     * @return bool
     */
    public function requires_act(\stdClass $record): bool;

    /**
     * Writes the domain side of a transition, inside the transaction of the decision.
     *
     * The engine has already written the new status and lockversion of the record.
     *
     * @param \stdClass $record Record as it was before the transition.
     * @param string $operation Operation.
     * @param int $userid User who acted.
     * @param int $now Instant.
     */
    public function transition(\stdClass $record, string $operation, int $userid, int $now): void;

    /**
     * Moodle event of an operation, triggered after the commit (HU-APR-12, CA-APR-12.4).
     *
     * @param \stdClass $record Record as it was before the transition.
     * @param string $operation Operation.
     * @param int $decisionid Decision row.
     * @param int $userid User who acted.
     * @return \core\event\base|null
     */
    public function event(\stdClass $record, string $operation, int $decisionid, int $userid): ?\core\event\base;

    /**
     * Name of the record for lists and notifications, not escaped.
     *
     * @param \stdClass $record Record.
     * @return string
     */
    public function label(\stdClass $record): string;

    /**
     * Page of the record, which checks the permission again.
     *
     * @param \stdClass $record Record.
     * @return \core\url
     */
    public function url(\stdClass $record): \core\url;

    /**
     * Pending records of some units, oldest submission first, bounded.
     *
     * @param int[] $unitids Units.
     * @return \stdClass[] Records as load() returns them.
     */
    public function pending(array $unitids): array;
}
