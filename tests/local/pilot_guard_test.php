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

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(pilot_guard::class)]
/**
 * Tests of the locks of the script of the fictitious pilot (review of S7 and S8, finding 6).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\pilot_guard
 */
final class pilot_guard_test extends \basic_testcase {
    /**
     * The pilot loads only with the setting set to the boolean true and the short name of the site confirmed.
     *
     * Criterios: CA-GEN-02.1
     */
    public function test_refusal(): void {
        $this->assertSame('notallowed', pilot_guard::refusal(null, 'campus', 'campus'));
        $this->assertSame('notallowed', pilot_guard::refusal('1', 'campus', 'campus'));
        $this->assertSame('notallowed', pilot_guard::refusal(1, 'campus', 'campus'));
        $this->assertSame('noconfirm', pilot_guard::refusal(true, '', 'campus'));
        $this->assertSame('noconfirm', pilot_guard::refusal(true, 'otro', 'campus'));
        $this->assertNull(pilot_guard::refusal(true, 'campus', 'campus'));
    }
}
