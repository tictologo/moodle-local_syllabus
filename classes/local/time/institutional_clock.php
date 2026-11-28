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

namespace local_syllabus\local\time;

/**
 * Institutional clock: current time and whole-day boundaries in the institutional time zone (D-036).
 *
 * Every validity in Syllabus is evaluated with this clock, never with the time zone of the user's
 * profile nor with the default time zone of PHP. The current time comes from the Moodle clock
 * (\core\clock through \core\di), so tests freeze it with mock_clock_with_frozen().
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class institutional_clock {
    /** @var string Time zone used when the setting is empty or invalid. */
    public const DEFAULT_TIMEZONE = 'America/Bogota';

    /**
     * Current server time (epoch seconds).
     *
     * @return int
     */
    public static function now(): int {
        return \core\di::get(\core\clock::class)->time();
    }

    /**
     * Institutional time zone, from the plugin setting (by default America/Bogota).
     *
     * @return \DateTimeZone
     */
    public static function timezone(): \DateTimeZone {
        $name = (string) get_config('local_syllabus', 'timezone');
        if ($name !== '') {
            try {
                return new \DateTimeZone($name);
            } catch (\Exception $e) {
                debugging('Invalid local_syllabus/timezone setting, using ' . self::DEFAULT_TIMEZONE, DEBUG_DEVELOPER);
            }
        }
        return new \DateTimeZone(self::DEFAULT_TIMEZONE);
    }

    /**
     * Name of the institutional time zone for the interface, for example "hora de Colombia (America/Bogota)".
     *
     * Pages that show a validity or a deadline display it next to the time (CA-GEN-07.2).
     *
     * @return string
     */
    public static function label(): string {
        $name = self::timezone()->getName();
        if ($name === self::DEFAULT_TIMEZONE) {
            return get_string('timezone:bogota', 'local_syllabus');
        }
        return get_string('timezone:institutional', 'local_syllabus', $name);
    }

    /**
     * First second (00:00:00) of the institutional day that contains a timestamp.
     *
     * @param int $timestamp Epoch seconds.
     * @return int
     */
    public static function day_start(int $timestamp): int {
        $date = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(self::timezone());
        return $date->setTime(0, 0, 0)->getTimestamp();
    }

    /**
     * Last second (23:59:59) of the institutional day that contains a timestamp.
     *
     * Computed as the second before the next day starts, so it is right on days of any length.
     *
     * @param int $timestamp Epoch seconds.
     * @return int
     */
    public static function day_end(int $timestamp): int {
        $date = (new \DateTimeImmutable('@' . $timestamp))->setTimezone(self::timezone());
        return $date->setTime(0, 0, 0)->modify('+1 day')->getTimestamp() - 1;
    }

    /**
     * Timestamp of 00:00:00 of a calendar date in the institutional time zone.
     *
     * @param string $date Date as YYYY-MM-DD.
     * @return int
     * @throws \coding_exception If the date is not a valid YYYY-MM-DD date.
     */
    public static function date_start(string $date): int {
        $parsed = \DateTimeImmutable::createFromFormat('!Y-m-d', $date, self::timezone());
        if ($parsed === false || $parsed->format('Y-m-d') !== $date) {
            throw new \coding_exception('Invalid date, expected YYYY-MM-DD: ' . $date);
        }
        return $parsed->getTimestamp();
    }

    /**
     * Formats a timestamp in the institutional time zone, for history entries and messages.
     *
     * @param int $timestamp Epoch seconds.
     * @param string $format Format accepted by DateTimeInterface::format().
     * @return string
     */
    public static function format(int $timestamp, string $format = 'Y-m-d H:i:s'): string {
        return (new \DateTimeImmutable('@' . $timestamp))->setTimezone(self::timezone())->format($format);
    }
}
