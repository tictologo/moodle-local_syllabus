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

namespace local_syllabus\output;

use local_syllabus\local\request\request_service;

/**
 * Marks of the manual exception of a request, shown only while they are true (D-029, D-088 f, AG-38).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class request_state {
    /**
     * Pill of the exception of a request: «Exception granted» while it waits for the submission it covers and «Sent by
     * exception» once the request was sent using it; nothing before the grant nor after a return, when it no longer holds.
     *
     * @param \stdClass $request Request with id, status and exceptionby.
     * @return string HTML, with a leading space, or an empty string.
     */
    public static function exception_mark(\stdClass $request): string {
        $state = request_service::exception_state($request);
        if ($state === request_service::EXCEPTION_USED) {
            return ' ' . page::badge(get_string('sol:exception:mark', 'local_syllabus'), 'warning');
        }
        if ($state === request_service::EXCEPTION_GRANTED) {
            return ' ' . page::badge(get_string('sol:exception:grantedmark', 'local_syllabus'), 'info');
        }
        return '';
    }
}
