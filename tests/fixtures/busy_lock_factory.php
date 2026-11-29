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

namespace local_syllabus\tests;

/**
 * Lock factory that never grants a lock: another process holds it (CA-PRO-03.2).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class busy_lock_factory implements \core\lock\lock_factory {
    /**
     * Constructor required by lock_config.
     *
     * @param string $type Lock type.
     */
    public function __construct($type) {
        unset($type);
    }

    /**
     * Whether the factory works here.
     *
     * @return bool
     */
    public function is_available() {
        return true;
    }

    /**
     * Whether locks are released when the process ends.
     *
     * @return bool
     */
    public function supports_auto_release() {
        return true;
    }

    /**
     * Whether locks can time out.
     *
     * @return bool
     */
    public function supports_timeout() {
        return true;
    }

    /**
     * Never grants the lock.
     *
     * @param string $resource Resource.
     * @param int $timeout Timeout.
     * @param int $maxlifetime Maximum lifetime.
     * @return false
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        unset($resource, $timeout, $maxlifetime);
        return false;
    }

    /**
     * Releases a lock.
     *
     * @param \core\lock\lock $lock Lock.
     * @return bool
     */
    public function release_lock(\core\lock\lock $lock) {
        unset($lock);
        return true;
    }
}
