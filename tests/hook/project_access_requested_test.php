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

namespace local_syllabus\hook;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(project_access_requested::class)]
/**
 * Tests of the project access hook (contract 1.2.0, section 5.3).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\hook\project_access_requested
 */
final class project_access_requested_test extends \advanced_testcase {
    /**
     * Without any callback, access is denied.
     */
    public function test_denied_without_callback(): void {
        $this->redirectHook(project_access_requested::class, static function (): void {
        });

        $hook = new project_access_requested(10, 20);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        $this->assertFalse($hook->is_granted());
        $this->assertSame(10, $hook->userid);
        $this->assertSame(20, $hook->requestitemid);
    }

    /**
     * A callback that recognises the user's project grants access and stops propagation.
     */
    public function test_granted_by_callback(): void {
        $this->redirectHook(project_access_requested::class, static function (project_access_requested $hook): void {
            if ($hook->userid === 10 && $hook->requestitemid === 20) {
                $hook->grant();
            }
        });

        $granted = new project_access_requested(10, 20);
        \core\di::get(\core\hook\manager::class)->dispatch($granted);
        $this->assertTrue($granted->is_granted());
        $this->assertTrue($granted->isPropagationStopped());

        $denied = new project_access_requested(11, 20);
        \core\di::get(\core\hook\manager::class)->dispatch($denied);
        $this->assertFalse($denied->is_granted());
    }
}
