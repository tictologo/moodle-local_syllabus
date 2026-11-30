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
 * Event: a delivery of academic inputs was submitted (HU-INS-07).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_submitted extends delivery_decision_base {
    /** @var string Verb of the description. */
    protected const VERB = 'submitted for review';

    /** @var string State after the transition. */
    protected const TO = 'pending';

    /**
     * Name of the event.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:delivery_submitted', 'local_syllabus');
    }
}
