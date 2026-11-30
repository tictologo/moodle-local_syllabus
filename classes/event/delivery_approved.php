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
 * A delivery of academic inputs was approved with the rubric of sufficiency (HU-INS-08, CA-INS-15.1).
 *
 * Public event of the contract with Virtualización (contrato-virtualizacion.md, section 4).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_approved extends delivery_decision_base {
    /** @var string Verb of the description. */
    protected const VERB = 'approved';

    /** @var string State after the transition. */
    protected const TO = 'approved';

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:delivery_approved', 'local_syllabus');
    }
}
