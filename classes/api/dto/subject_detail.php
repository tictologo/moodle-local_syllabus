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
 * A subject as subject::get serves it (contract 1.3.0, section 4): identity, owner unit, current revision and the plans
 * that take it.
 *
 * Immutable value object. The code of five digits is the identity of the subject (D-010).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class subject_detail {
    /** @var string Version of the contract. */
    public readonly string $apiversion;

    /**
     * Constructor.
     *
     * @param int $subjectid Subject.
     * @param string $code Code of five digits (D-010).
     * @param string $institutionalcode Code SUI (D-056).
     * @param string $name Name.
     * @param int|null $credits Credits; null only in continuing education without credits.
     * @param int $hoursdirect Hours of direct accompaniment.
     * @param int $hoursindep Hours of independent work.
     * @param int|null $totalhours Total hours when there are no credits.
     * @param bool $active Whether the subject is active (not archived).
     * @param array $unit Owner unit: id, code, name and type.
     * @param array|null $currentrevision Current revision: id, letter and revnum; null if none.
     * @param array $plans Plans that take it: planid, plancode, classification, unitcode and adoptedrevid.
     */
    public function __construct(
        /** @var int Subject. */
        public readonly int $subjectid,
        /** @var string Code of five digits. */
        public readonly string $code,
        /** @var string Code SUI. */
        public readonly string $institutionalcode,
        /** @var string Name. */
        public readonly string $name,
        /** @var int|null Credits. */
        public readonly ?int $credits,
        /** @var int Hours of direct accompaniment. */
        public readonly int $hoursdirect,
        /** @var int Hours of independent work. */
        public readonly int $hoursindep,
        /** @var int|null Total hours when there are no credits. */
        public readonly ?int $totalhours,
        /** @var bool Whether the subject is active. */
        public readonly bool $active,
        /** @var array Owner unit. */
        public readonly array $unit,
        /** @var array|null Current revision. */
        public readonly ?array $currentrevision,
        /** @var array Plans that take it. */
        public readonly array $plans,
    ) {
        $this->apiversion = \local_syllabus\api\version::CURRENT;
    }
}
