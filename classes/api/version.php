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

namespace local_syllabus\api;

/**
 * Version of the public API contract with the Virtualization plugin.
 *
 * Semantic versioning: a new optional field raises the minor version; removing a field or
 * changing its meaning raises the major version (docs/diseno/contrato-virtualizacion.md, section 8).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class version {
    /** @var string Current version of the contract. */
    public const CURRENT = '1.3.0';

    /**
     * Whether a consumer that was built against the given version can use the current API.
     *
     * The API is compatible when the major versions are equal and the current minor and patch
     * versions are not older than the requested ones.
     *
     * @param string $required Version the consumer needs, for example '1.1.0'.
     * @return bool
     */
    public static function is_compatible(string $required): bool {
        if (!preg_match('/^(\d+)\.(\d+)\.(\d+)$/', $required, $matches)) {
            return false;
        }
        [$currentmajor] = explode('.', self::CURRENT);
        return (int) $matches[1] === (int) $currentmajor && version_compare(self::CURRENT, $required, '>=');
    }
}
