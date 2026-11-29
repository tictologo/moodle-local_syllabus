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

namespace local_syllabus\local\subject;

/**
 * Dedication of a subject: 48 hours per credit without exception (D-021, HU-PLA-06).
 *
 * Credits × 48 must equal the hours of direct accompaniment plus the hours of independent work. No ratio is imposed
 * (CA-PLA-06.2) and there is no "does not apply" (CA-PLA-06.4). An inconsistency lets the subject be saved, visible,
 * and blocks whatever confirms it: the approval of a plan that holds it (S6) and of its syllabus (S8).
 *
 * The breakdown of a virtual subject into synchronous and asynchronous hours belongs to the syllabus revision (D-058,
 * D-069): both count as direct accompaniment and do not change the calculation.
 *
 * Syllabus records the direct accompaniment as a datum of the subject; it never calculates contracts nor teaching
 * loads (CA-PLA-06.9).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class dedication {
    /** @var int Hours of student work per academic credit (Decreto 1075 de 2015, D-021). */
    public const HOURS_PER_CREDIT = 48;

    /**
     * Whether the hours match the credits.
     *
     * @param int|null $credits Credits; null in a continuing programme without credits (then nothing to compare).
     * @param int $hoursdirect Hours of direct accompaniment.
     * @param int $hoursindep Hours of independent work.
     * @return bool
     */
    public static function is_consistent(?int $credits, int $hoursdirect, int $hoursindep): bool {
        if ($credits === null) {
            return true;
        }
        return $credits * self::HOURS_PER_CREDIT === $hoursdirect + $hoursindep;
    }

    /**
     * Whether a subject record keeps the rule.
     *
     * @param \stdClass $subject Subject with credits, hoursdirect and hoursindep.
     * @return bool
     */
    public static function subject_is_consistent(\stdClass $subject): bool {
        $credits = $subject->credits === null ? null : (int) $subject->credits;
        return self::is_consistent($credits, (int) $subject->hoursdirect, (int) $subject->hoursindep);
    }

    /**
     * Message that shows an inconsistency, with the expected and the registered hours.
     *
     * @param int $credits Credits.
     * @param int $hoursdirect Hours of direct accompaniment.
     * @param int $hoursindep Hours of independent work.
     * @return string
     */
    public static function message(int $credits, int $hoursdirect, int $hoursindep): string {
        return get_string('subject:dedicationmismatch', 'local_syllabus', (object) [
            'credits' => $credits,
            'expected' => $credits * self::HOURS_PER_CREDIT,
            'registered' => $hoursdirect + $hoursindep,
        ]);
    }

    /**
     * Whether the breakdown of the direct accompaniment of a virtual subject adds up (D-058 b, CA-PLA-06.6).
     *
     * Asynchronous hours count as direct accompaniment (D-069, A8). The syllabus revision stores them (S7).
     *
     * @param int $hoursdirect Hours of direct accompaniment of the subject.
     * @param int|null $hourssync Synchronous hours; null if not given.
     * @param int|null $hoursasync Asynchronous hours; null if not given.
     * @return bool
     */
    public static function breakdown_is_complete(int $hoursdirect, ?int $hourssync, ?int $hoursasync): bool {
        if ($hourssync === null || $hoursasync === null || $hourssync < 0 || $hoursasync < 0) {
            return false;
        }
        return $hourssync + $hoursasync === $hoursdirect;
    }

    /**
     * Whether the distribution departs from the reference ratio the programme declared (D-044 a): a warning only.
     *
     * @param int $hoursdirect Hours of direct accompaniment.
     * @param int $hoursindep Hours of independent work.
     * @param int|null $ratiodirect Part of direct accompaniment of the programme; null if not declared.
     * @param int|null $ratioindep Part of independent work of the programme; null if not declared.
     * @return bool True when the programme declared a ratio and the subject does not follow it.
     */
    public static function departs_from_ratio(int $hoursdirect, int $hoursindep, ?int $ratiodirect, ?int $ratioindep): bool {
        if (!$ratiodirect || !$ratioindep) {
            return false;
        }
        return $hoursdirect * $ratioindep !== $hoursindep * $ratiodirect;
    }
}
