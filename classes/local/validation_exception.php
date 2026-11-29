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

namespace local_syllabus\local;

/**
 * Data rejected by a domain service: a business rule of the record, not a permission.
 *
 * Services validate on the server whatever the client sends (forms, AJAX, web services). Forms call
 * the same validation first, so the user sees the message next to the field.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class validation_exception extends \moodle_exception {
    /** @var array<string, string> Messages keyed by field. */
    public readonly array $errors;

    /**
     * Builds the exception from the messages of every rejected field.
     *
     * @param array<string, string> $errors Messages keyed by field; the first one is the message of the exception.
     */
    public function __construct(array $errors) {
        $this->errors = $errors;
        parent::__construct('error:validation', 'local_syllabus', '', reset($errors) ?: '');
    }

    /**
     * Throws if there is any error.
     *
     * @param array<string, string> $errors Messages keyed by field.
     * @throws self
     */
    public static function throw_if(array $errors): void {
        if ($errors) {
            throw new self($errors);
        }
    }
}
