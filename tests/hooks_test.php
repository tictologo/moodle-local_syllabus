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

namespace local_syllabus;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(hooks::class)]
/**
 * Tests of the hook discovery agent.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\hooks
 */
final class hooks_test extends \advanced_testcase {
    /**
     * The agent lists the two hooks of the contract, with their description.
     */
    public function test_discover_hooks(): void {
        $hooks = hooks::discover_hooks();

        $this->assertEqualsCanonicalizing(
            [hook\project_access_requested::class, hook\project_status_requested::class],
            array_keys($hooks)
        );
        foreach ($hooks as $hook) {
            $this->assertNotEmpty($hook['description']);
            $this->assertContains('local_syllabus', $hook['tags']);
        }
    }

    /**
     * Moodle's hook manager knows the hooks of Syllabus.
     */
    public function test_hooks_are_known_to_moodle(): void {
        $known = \core\hook\manager::discover_known_hooks();

        $this->assertArrayHasKey(hook\project_access_requested::class, $known);
        $this->assertArrayHasKey(hook\project_status_requested::class, $known);
    }
}
