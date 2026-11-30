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
 * A request item with its request, contexts of use and admissibility, as request::get serves it (HU-SOL-10).
 *
 * Immutable value object. Dates are epoch seconds; the interface shows them in America/Bogota (D-036). The start of
 * production and the committed delivery belong to Virtualización and are not here (RN-SOL-28).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_detail {
    /** @var string Version of the contract. */
    public readonly string $apiversion;

    /**
     * Constructor.
     *
     * @param request_summary $summary Identification of the item; timereceived is 0 until it is admitted.
     * @param string $status State of the request: draft, sent, returned, admitted or cancelled.
     * @param string $admissibility pending, admitted or returned.
     * @param string|null $admissreason Reason of a return.
     * @param int $timecreated Start of the preparation (RN-GEN-13).
     * @param int $timesent Last submission.
     * @param int $desireddate Required delivery date of the programme; never a commitment of CREA.
     * @param int $syllabusrevid Revision of the syllabus fixed.
     * @param int $deliveryid Approved delivery fixed, 0 if the type needs none.
     * @param array $contexts Contexts of use: participationid, planid, modality, modalitywarning.
     */
    public function __construct(
        /** @var request_summary Identification of the item. */
        public readonly request_summary $summary,
        /** @var string State of the request. */
        public readonly string $status,
        /** @var string pending, admitted or returned. */
        public readonly string $admissibility,
        /** @var string|null Reason of a return. */
        public readonly ?string $admissreason,
        /** @var int Start of the preparation. */
        public readonly int $timecreated,
        /** @var int Last submission. */
        public readonly int $timesent,
        /** @var int Required delivery date of the programme. */
        public readonly int $desireddate,
        /** @var int Revision of the syllabus fixed. */
        public readonly int $syllabusrevid,
        /** @var int Approved delivery fixed. */
        public readonly int $deliveryid,
        /** @var array Contexts of use. */
        public readonly array $contexts,
    ) {
        $this->apiversion = \local_syllabus\api\version::CURRENT;
    }
}
