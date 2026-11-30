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

/**
 * Bootstrap differences between Moodle 4.5 (Bootstrap 4.6) and Moodle 5.x (Bootstrap 5).
 *
 * Templates never hard-code data-toggle or data-bs-* attributes (D-045, ADR-012). Interactive
 * components use Moodle JS modules; when a Bootstrap attribute is unavoidable, the renderer passes
 * this prefix to the template, which writes {{bsprefix}}toggle="collapse".
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class bootstrap {
    /**
     * Prefix of Bootstrap data attributes for the running Moodle branch.
     *
     * @param int|null $branch Moodle branch, for example 405 or 503; null for the running site.
     * @return string 'data-' on Moodle 4.x, 'data-bs-' on Moodle 5.0 and later.
     */
    public static function data_prefix(?int $branch = null): string {
        global $CFG;
        $branch = $branch ?? (int) $CFG->branch;
        return $branch >= 500 ? 'data-bs-' : 'data-';
    }

    /**
     * Utility class for an end margin, which Bootstrap 5 renamed from mr-* to me-*.
     *
     * Moodle 5.x flags mr-* as deprecated, so the class is chosen per branch instead of writing both.
     *
     * @param int $size Spacing size, 0 to 5.
     * @param int|null $branch Moodle branch, for example 405 or 503; null for the running site.
     * @return string 'mr-N' on Moodle 4.x, 'me-N' on Moodle 5.0 and later.
     */
    public static function margin_end(int $size, ?int $branch = null): string {
        global $CFG;
        $branch = $branch ?? (int) $CFG->branch;
        return ($branch >= 500 ? 'me-' : 'mr-') . $size;
    }

    /**
     * Utility class that hides a text but keeps it for screen readers, which Bootstrap 5 renamed from sr-only to
     * visually-hidden; Moodle 5.x flags sr-only as deprecated.
     *
     * @param int|null $branch Moodle branch, for example 405 or 503; null for the running site.
     * @return string 'sr-only' on Moodle 4.x, 'visually-hidden' on Moodle 5.0 and later.
     */
    public static function visually_hidden(?int $branch = null): string {
        global $CFG;
        $branch = $branch ?? (int) $CFG->branch;
        return $branch >= 500 ? 'visually-hidden' : 'sr-only';
    }
}
