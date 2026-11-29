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

namespace local_syllabus\local\unit;

/**
 * Atomic unit codes (HU-PRO-03, ADR-006, D-018, Q-43).
 *
 * A unit code has three digits. The automatic one is the first free code from 101; a manual one is
 * any free code from 100 to 999 (QN-PRO-1). A code is taken while a unit has it, active or archived,
 * and forever once retired by the deletion of its unit (RN-PRO-04, CA-PRO-03.3). The code is a
 * functional attribute: it is never the primary key nor a foreign key (CA-PRO-03.7).
 *
 * The code is chosen and the unit inserted while holding the lock code-unit, and the unique index on
 * local_syllabus_unit.code backs it, so two simultaneous creations never get the same code
 * (CA-PRO-03.2). The caller commits its transaction before releasing the lock.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class code_generator {
    /** @var int First automatic code (D-018). */
    public const FIRST_AUTOMATIC = 101;

    /** @var int Last possible code: three digits. */
    public const LAST = 999;

    /** @var string Resource of the lock. */
    public const LOCK_RESOURCE = 'code-unit';

    /** @var int Seconds to wait for the lock. */
    private const LOCK_TIMEOUT = 10;

    /**
     * Runs a callback while holding the lock of unit codes.
     *
     * Call it outside any transaction, so that the lock is released only after the work commits.
     *
     * @param callable $callback Work to do; it must commit its own transaction before returning.
     * @return mixed What the callback returns.
     * @throws \moodle_exception If the lock cannot be obtained in time.
     */
    public static function with_lock(callable $callback): mixed {
        $factory = \core\lock\lock_config::get_lock_factory('local_syllabus');
        $lock = $factory->get_lock(self::LOCK_RESOURCE, self::LOCK_TIMEOUT);
        if (!$lock) {
            throw new \moodle_exception('error:codebusy', 'local_syllabus');
        }
        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    /**
     * Next free automatic code: the lowest code from 101 not taken (CA-PRO-03.1, CA-PRO-03.4).
     *
     * Call it inside with_lock().
     *
     * @return string Three-digit code.
     * @throws \moodle_exception If every code is taken.
     */
    public static function next_automatic(): string {
        $taken = self::taken();
        for ($code = self::FIRST_AUTOMATIC; $code <= self::LAST; $code++) {
            if (!isset($taken[$code])) {
                return (string) $code;
            }
        }
        throw new \moodle_exception('error:codeexhausted', 'local_syllabus');
    }

    /**
     * Validates a manual code: format (QN-PRO-1) and availability (CA-PRO-03.3).
     *
     * @param string $code Code requested.
     * @return string|null Error message, null if the code can be used.
     */
    public static function validate_manual(string $code): ?string {
        if (!preg_match('/^[1-9][0-9]{2}$/', $code)) {
            return get_string('error:codeformat', 'local_syllabus');
        }
        if (isset(self::taken()[(int) $code])) {
            return get_string('error:codetaken', 'local_syllabus');
        }
        return null;
    }

    /**
     * Retires the code of a deleted unit so that it is never assigned again (CA-PRO-05.1).
     *
     * @param string $code Code of the unit.
     * @param int $unitid Id the unit had.
     */
    public static function retire(string $code, int $unitid): void {
        global $DB;
        $DB->insert_record('local_syllabus_retired_code', (object) [
            'code' => $code,
            'formerunitid' => $unitid,
            'timecreated' => \local_syllabus\local\time\institutional_clock::now(),
        ]);
    }

    /**
     * Whether a code was retired.
     *
     * @param string $code Code.
     * @return bool
     */
    public static function is_retired(string $code): bool {
        global $DB;
        return $DB->record_exists('local_syllabus_retired_code', ['code' => $code]);
    }

    /**
     * Codes taken: those of every unit and the retired ones (at most 900 short rows).
     *
     * @return array<int, true>
     */
    private static function taken(): array {
        global $DB;
        $codes = array_merge(
            $DB->get_fieldset_select('local_syllabus_unit', 'code', '1 = 1'),
            $DB->get_fieldset_select('local_syllabus_retired_code', 'code', '1 = 1')
        );
        return array_fill_keys(array_map('intval', $codes), true);
    }
}
