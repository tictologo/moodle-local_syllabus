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

namespace local_syllabus\local\access;

use local_syllabus\local\time\institutional_clock;

/**
 * Derives the validity state of an assignment (HU-EQU-06, docs/diseno/estados.md).
 *
 * The state is never stored: it is calculated at the instant of each check from timestart,
 * timeend and timerevoked, with whole inclusive days in the institutional time zone. It does not
 * depend on cron, on the session nor on the time zone of the user's profile (D-036, RN-EQU-21).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class validity_calculator {
    /** @var string Before the first day: no access yet. */
    public const SCHEDULED = 'scheduled';

    /** @var string From 00:00:00 of the first day to 23:59:59 of the last day, both included. */
    public const ACTIVE = 'active';

    /** @var string After 23:59:59 of the last day. */
    public const EXPIRED = 'expired';

    /** @var string Revoked: no access from the instant of the revocation (RN-EQU-13). */
    public const REVOKED = 'revoked';

    /**
     * State of an assignment at an instant.
     *
     * @param \stdClass $assignment Record with timestart, timeend (0 = open) and timerevoked (0 = not revoked).
     * @param int|null $now Instant to evaluate; null for the current institutional time.
     * @return string One of the class constants.
     */
    public static function state(\stdClass $assignment, ?int $now = null): string {
        $now = $now ?? institutional_clock::now();

        $revoked = (int) $assignment->timerevoked;
        if ($revoked > 0 && $now >= $revoked) {
            return self::REVOKED;
        }
        if ($now < institutional_clock::day_start((int) $assignment->timestart)) {
            return self::SCHEDULED;
        }
        $end = (int) $assignment->timeend;
        if ($end > 0 && $now > institutional_clock::day_end($end)) {
            return self::EXPIRED;
        }
        return self::ACTIVE;
    }

    /**
     * Whether an assignment gives access at an instant.
     *
     * @param \stdClass $assignment Record with timestart, timeend and timerevoked.
     * @param int|null $now Instant to evaluate; null for the current institutional time.
     * @return bool
     */
    public static function is_active(\stdClass $assignment, ?int $now = null): bool {
        return self::state($assignment, $now) === self::ACTIVE;
    }
}
