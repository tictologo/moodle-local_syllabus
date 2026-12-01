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
 * An approved revision of a syllabus as syllabus::get_revision serves it (contract 1.3.0, section 4).
 *
 * Immutable value object. The blocks have the same structure as in the package: syllabus (with the objectives of
 * section 4.1), relations and evaluation.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syllabus_revision {
    /** @var string Version of the contract. */
    public readonly string $apiversion;

    /**
     * Constructor.
     *
     * @param int $syllabusrevid Revision.
     * @param string $subjectcode Code of the subject.
     * @param string $letter Curricular version (letter).
     * @param int $revnum Internal revision number.
     * @param string $status current or historic.
     * @param string $contenthash Fingerprint of the revision when it was submitted.
     * @param array $blocks syllabus, relations and evaluation.
     */
    public function __construct(
        /** @var int Revision. */
        public readonly int $syllabusrevid,
        /** @var string Code of the subject. */
        public readonly string $subjectcode,
        /** @var string Curricular version. */
        public readonly string $letter,
        /** @var int Internal revision number. */
        public readonly int $revnum,
        /** @var string current or historic. */
        public readonly string $status,
        /** @var string Fingerprint of the revision. */
        public readonly string $contenthash,
        /** @var array syllabus, relations and evaluation. */
        public readonly array $blocks,
    ) {
        $this->apiversion = \local_syllabus\api\version::CURRENT;
    }
}
