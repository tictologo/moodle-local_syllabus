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

namespace local_syllabus\event;

/**
 * Event: Request admitted by CREA reception (HU-SOL-09, HU-SOL-10; docs/diseno/servicios-y-eventos.md section 4).
 *
 * Besides the data of every request event, other carries timereceived and packageversion.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_admitted extends request_base {
    /** @var string Verb of the description. */
    protected const VERB = 'admitted';

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:request_admitted', 'local_syllabus');
    }

    /**
     * Validates the other data: the admission carries the time of complete reception (contrato section 4).
     *
     * @throws \coding_exception If a key is missing.
     */
    protected function validate_data() {
        parent::validate_data();
        foreach (['timereceived', 'packageversion'] as $key) {
            if (!isset($this->other[$key])) {
                throw new \coding_exception("The '$key' value must be set in other.");
            }
        }
    }
}
