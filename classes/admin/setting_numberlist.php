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

namespace local_syllabus\admin;

/**
 * Admin setting for a list of positive whole numbers without repetitions, such as "7,1" (HU-GEN-07).
 *
 * Used for the reminder days of assignments and the alert months of the qualified registration.
 * Values such as "7,-1", "0", "7,7" or "a" are not saved (CA-GEN-07.5).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_numberlist extends \admin_setting_configtext {
    /**
     * Constructor.
     *
     * @param string $name Setting name, for example local_syllabus/reminderdays.
     * @param string|\lang_string $visiblename Visible name.
     * @param string|\lang_string $description Description.
     * @param string $defaultsetting Default value.
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_RAW_TRIMMED, 20);
    }

    /**
     * Validates the list.
     *
     * @param string $data Submitted value.
     * @return true|string True if valid, otherwise the error message.
     */
    public function validate($data) {
        $values = self::parse((string) $data);
        if ($values === null) {
            return get_string('error:numberlist', 'local_syllabus');
        }
        return true;
    }

    /**
     * Parses a list such as "7,1" into whole numbers.
     *
     * @param string $data Text of the list.
     * @return int[]|null The numbers in the given order, or null if the list is empty or invalid.
     */
    public static function parse(string $data): ?array {
        $parts = array_map('trim', explode(',', $data));
        $values = [];
        foreach ($parts as $part) {
            if (!preg_match('/^[1-9][0-9]{0,3}$/', $part)) {
                return null;
            }
            $values[] = (int) $part;
        }
        if (count($values) !== count(array_unique($values))) {
            return null;
        }
        return $values;
    }
}
