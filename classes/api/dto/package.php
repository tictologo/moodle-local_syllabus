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
 * A version of the academic package of a request item, as package::get serves it (contract 1.3.0, section 4).
 *
 * Immutable value object. The blocks are the fixed copy stored at the submission: a later revision, correction or
 * return never changes them (RN-SOL-20, D-089). intact tells whether the stored fingerprint still matches; the API
 * serves only intact versions (Codex S11-S12 H5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package {
    /** @var string Version of the contract. */
    public readonly string $apiversion;

    /**
     * Constructor.
     *
     * @param int $requestitemid Item, the integration key.
     * @param string $requestcode Code of the project (D-062).
     * @param int $version Version of the package.
     * @param string $contenthash Fingerprint SHA-256 of the blocks.
     * @param bool $intact Whether the fingerprint matches the blocks.
     * @param array $blocks context, syllabus, relations, evaluation, inputs, request and traceability.
     * @param int $timecreated When the version was fixed.
     * @param int $syllabusrevid Revision of the syllabus fixed by this version: the one sent or the one adopted (1.3.0).
     * @param array $files Files fixed in the inputs block, with their fingerprint and download URL (1.3.0).
     */
    public function __construct(
        /** @var int Item, the integration key. */
        public readonly int $requestitemid,
        /** @var string Code of the project (D-062). */
        public readonly string $requestcode,
        /** @var int Version of the package. */
        public readonly int $version,
        /** @var string Fingerprint of the blocks. */
        public readonly string $contenthash,
        /** @var bool Whether the fingerprint matches. */
        public readonly bool $intact,
        /** @var array The seven blocks. */
        public readonly array $blocks,
        /** @var int When the version was fixed. */
        public readonly int $timecreated,
        /** @var int Revision of the syllabus fixed by this version (contract 1.3.0). */
        public readonly int $syllabusrevid = 0,
        /** @var array Files fixed: area, itemid, filepath, filename, contenthash, filesize, mimetype and url (1.3.0). */
        public readonly array $files = [],
    ) {
        $this->apiversion = \local_syllabus\api\version::CURRENT;
    }
}
