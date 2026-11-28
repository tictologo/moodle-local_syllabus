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

namespace local_syllabus\api\dto;

/**
 * Academic novelty reported by the tracking provider (contract 1.2.0, section 5.2, D-053).
 *
 * Immutable value object. The provider owns the life cycle of the novelty; "resolved" is the only
 * inactive status.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class novelty {
    /** @var string The only inactive status. */
    public const STATUS_RESOLVED = 'resolved';

    /**
     * Constructor.
     *
     * @param string $id Identity of the novelty, defined by the provider.
     * @param string $elementtype Type of the affected element (objective, topic, resource...).
     * @param string $reason Reason.
     * @param string $status Status defined by the provider.
     * @param bool $blocking Whether the novelty blocks the project (RN-SEG-22).
     * @param int $timecreated Time the novelty was issued.
     * @param string|null $elementkey Logical key of the affected element.
     * @param int|null $syllabusrevid Syllabus revision on which the novelty was issued.
     * @param string|null $responsible Who has to attend it.
     */
    public function __construct(
        /** @var string Identity of the novelty, defined by the provider. */
        public readonly string $id,
        /** @var string Type of the affected element (objective, topic, resource...). */
        public readonly string $elementtype,
        /** @var string Reason. */
        public readonly string $reason,
        /** @var string Status defined by the provider. */
        public readonly string $status,
        /** @var bool Whether the novelty blocks the project (RN-SEG-22). */
        public readonly bool $blocking,
        /** @var int Time the novelty was issued. */
        public readonly int $timecreated,
        /** @var string|null Logical key of the affected element. */
        public readonly ?string $elementkey = null,
        /** @var int|null Syllabus revision on which the novelty was issued. */
        public readonly ?int $syllabusrevid = null,
        /** @var string|null Who has to attend it. */
        public readonly ?string $responsible = null,
    ) {
        if ($id === '' || $elementtype === '' || $status === '') {
            throw new \coding_exception('A novelty needs an id, an element type and a status');
        }
    }

    /**
     * Whether the novelty is still active.
     *
     * @return bool
     */
    public function is_active(): bool {
        return $this->status !== self::STATUS_RESOLVED;
    }
}
