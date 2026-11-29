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
 * Lock factory that makes the caller wait while another process finishes its work (CA-PRO-03.2).
 *
 * Before granting the lock it runs $whilewaiting once: what the process that held the lock did and
 * committed in the meantime, for instance creating a unit.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class waiting_lock_factory implements \core\lock\lock_factory {
    /** @var callable|null Work of the other process, run once before the lock is granted. */
    public static $whilewaiting = null;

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
     * Grants the lock once the other process has finished.
     *
     * @param string $resource Resource.
     * @param int $timeout Timeout.
     * @param int $maxlifetime Maximum lifetime.
     * @return \core\lock\lock
     */
    public function get_lock($resource, $timeout, $maxlifetime = 86400) {
        unset($timeout, $maxlifetime);
        if (self::$whilewaiting) {
            $work = self::$whilewaiting;
            self::$whilewaiting = null;
            $work();
        }
        return new \core\lock\lock($resource, $this);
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
