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

namespace local_syllabus\local\workflow;

/**
 * Fingerprint of the content presented for a decision (ADR-005, ADR-20 of the stories).
 *
 * SHA-256 of a canonical JSON serialisation: keys sorted at every level, UTF-8 without escaped slashes or
 * characters, no row ids (logical keys only). The serialisation is an internal contract: changing it invalidates
 * the fingerprints of pending records, so it carries a version.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class hasher {
    /** @var int Version of the canonical serialisation. */
    public const VERSION = 1;

    /**
     * Fingerprint of a content.
     *
     * @param array $content Content with logical keys; scalars, nulls and nested arrays only.
     * @return string 64 hexadecimal characters.
     */
    public static function hash(array $content): string {
        return hash('sha256', self::canonical(['v' => self::VERSION, 'content' => $content]));
    }

    /**
     * Canonical JSON of a content.
     *
     * Lists (sequential keys) keep their order, which the caller fixes; maps are sorted by key.
     *
     * @param array $content Content.
     * @return string
     */
    public static function canonical(array $content): string {
        return json_encode(self::sort($content), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    /**
     * Sorts the maps of a value recursively.
     *
     * @param mixed $value Value.
     * @return mixed
     */
    private static function sort(mixed $value): mixed {
        if (!is_array($value)) {
            if (is_object($value) || is_resource($value)) {
                throw new \coding_exception('Only scalars and arrays are fingerprinted');
            }
            return $value;
        }
        if (!array_is_list($value)) {
            ksort($value, SORT_STRING);
        }
        return array_map([self::class, 'sort'], $value);
    }
}
