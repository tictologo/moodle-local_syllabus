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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(version::class)]
/**
 * Tests of the contract version.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\api\version
 */
final class version_test extends \basic_testcase {
    /**
     * The plugin publishes contract 1.3.0 (D-062, D-091).
     */
    public function test_current(): void {
        $this->assertSame('1.3.0', version::CURRENT);
    }

    /**
     * Compatibility follows semantic versioning.
     */
    public function test_is_compatible(): void {
        $this->assertTrue(version::is_compatible('1.0.0'));
        $this->assertTrue(version::is_compatible('1.2.0'));
        $this->assertTrue(version::is_compatible('1.3.0'));
        $this->assertFalse(version::is_compatible('1.4.0'));
        $this->assertFalse(version::is_compatible('2.0.0'));
        $this->assertFalse(version::is_compatible('0.9.0'));
        $this->assertFalse(version::is_compatible('1.2'));
    }
}
