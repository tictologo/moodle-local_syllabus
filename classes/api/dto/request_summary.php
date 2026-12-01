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
 * Admitted request item as request::get_admitted serves it (contract 1.3.0, section 4).
 *
 * Immutable value object. The integration key is requestitemid; requestcode is a readable label (D-062). There is no
 * queue position nor priority: Virtualización orders its queue by timereceived (D-031).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_summary {
    /** @var string Version of the contract. */
    public readonly string $apiversion;

    /**
     * Constructor.
     *
     * @param int $requestitemid Item, the integration key.
     * @param int $requestid Request.
     * @param string $requestcode Code of the project (D-062).
     * @param int $unitid Owner unit.
     * @param string $subjectcode Code of the subject.
     * @param string $interventiontype Type of intervention.
     * @param int $timereceived Time of complete reception (D-031).
     * @param int $packageversion Current version of the package.
     * @param int $admissioncursor Technical cursor of the admission, for the reconciliation only (1.3.0, D-091 b).
     */
    public function __construct(
        /** @var int Item, the integration key. */
        public readonly int $requestitemid,
        /** @var int Request. */
        public readonly int $requestid,
        /** @var string Code of the project (D-062). */
        public readonly string $requestcode,
        /** @var int Owner unit. */
        public readonly int $unitid,
        /** @var string Code of the subject. */
        public readonly string $subjectcode,
        /** @var string Type of intervention. */
        public readonly string $interventiontype,
        /** @var int Time of complete reception (D-031). */
        public readonly int $timereceived,
        /** @var int Current version of the package. */
        public readonly int $packageversion,
        /** @var int Technical cursor of the admission; never an order of the queue (contract 1.3.0, D-091 b). */
        public readonly int $admissioncursor = 0,
    ) {
        $this->apiversion = \local_syllabus\api\version::CURRENT;
    }
}
