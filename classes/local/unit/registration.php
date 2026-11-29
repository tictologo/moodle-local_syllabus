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

use local_syllabus\local\time\institutional_clock;

/**
 * Qualified registration of a programme, recorded as a reference (HU-PRO-06, RN-PRO-10, RN-PRO-11).
 *
 * Syllabus never queries the MEN nor the SNIES (CA-PRO-06.5): the data is what the curriculum manager
 * recorded and the record says so. Validity is computed in the institutional time zone with inclusive
 * dates: valid from 00:00:00 of the first day to 23:59:59 of the last day (CA-PRO-06.2). The SNIES state
 * is a field of its own, separate from the management state of the unit (RN-PRO-11, CA-PRO-04.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class registration {
    /** @var string Validity: today is between the start and the end recorded. */
    public const VALID = 'valid';

    /** @var string Validity: the end recorded has passed. */
    public const EXPIRED = 'expired';

    /** @var string Validity: the start recorded has not arrived. */
    public const NOTSTARTED = 'notstarted';

    /** @var string Validity: the start was not recorded (rows migrated from 0.1.x), so it cannot be computed. */
    public const UNKNOWN = 'unknown';

    /** @var string[] SNIES states recorded; 'unknown' is a registration migrated without that data. */
    public const SNIES_STATES = ['active', 'inprocess', 'inactive', 'unknown'];

    /** @var string[] Date fields, stored as 00:00:00 of the day in the institutional time zone. */
    private const DATES = ['resolutiondate', 'startdate', 'expirydate'];

    /**
     * Validates the data of a registration.
     *
     * @param array $data Fields: resolution, resolutiondate, startdate, expirydate, sniesstatus, degreetitle, notes.
     * @return array<string, string> Messages keyed by field.
     */
    public static function validate(array $data): array {
        $errors = [];
        $resolution = trim((string) ($data['resolution'] ?? ''));
        if ($resolution === '' || \core_text::strlen($resolution) > 100) {
            $errors['resolution'] = get_string('required');
        }
        $dates = [];
        foreach (self::DATES as $field) {
            $dates[$field] = self::to_day($data[$field] ?? null);
            if ($dates[$field] === null) {
                $errors[$field] = get_string('required');
            }
        }
        if ($dates['startdate'] !== null && $dates['expirydate'] !== null && $dates['expirydate'] < $dates['startdate']) {
            // The end of the validity cannot be before its start (CA-PRO-06.3).
            $errors['expirydate'] = get_string('error:registrationdates', 'local_syllabus');
        }
        if (!in_array($data['sniesstatus'] ?? '', self::SNIES_STATES, true)) {
            $errors['sniesstatus'] = get_string('required');
        }
        if (\core_text::strlen(trim((string) ($data['degreetitle'] ?? ''))) > 255) {
            $errors['degreetitle'] = get_string('maximumchars', '', 255);
        }
        return $errors;
    }

    /**
     * Cleans the data of a registration already validated.
     *
     * @param array $data Raw data.
     * @return array
     */
    public static function clean(array $data): array {
        $record = [
            'resolution' => trim((string) $data['resolution']),
            'sniesstatus' => $data['sniesstatus'],
            'degreetitle' => trim((string) ($data['degreetitle'] ?? '')) ?: null,
            'notes' => trim((string) ($data['notes'] ?? '')) ?: null,
        ];
        foreach (self::DATES as $field) {
            $record[$field] = self::to_day($data[$field]);
        }
        return $record;
    }

    /**
     * Validity of a registration at an instant, according to the dates recorded.
     *
     * @param \stdClass $registration Registration.
     * @param int|null $now Instant; null for now.
     * @return string VALID, EXPIRED, NOTSTARTED or UNKNOWN.
     */
    public static function validity(\stdClass $registration, ?int $now = null): string {
        $now = $now ?? institutional_clock::now();
        if ((int) $registration->startdate === 0) {
            // Migrated without a start: the validity is indeterminate until someone records it (Codex review, A13).
            return self::UNKNOWN;
        }
        if ($now > institutional_clock::day_end((int) $registration->expirydate)) {
            return self::EXPIRED;
        }
        if ($now < (int) $registration->startdate) {
            return self::NOTSTARTED;
        }
        return self::VALID;
    }

    /**
     * 00:00:00 of the institutional day of a date given as a timestamp or as YYYY-MM-DD.
     *
     * @param mixed $value Timestamp or date.
     * @return int|null Null if empty or invalid.
     */
    private static function to_day(mixed $value): ?int {
        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            try {
                return institutional_clock::date_start($value);
            } catch (\coding_exception $e) {
                return null;
            }
        }
        if (is_numeric($value) && (int) $value > 0) {
            return institutional_clock::day_start((int) $value);
        }
        return null;
    }
}
