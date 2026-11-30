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

namespace local_syllabus\output;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(bootstrap::class)]
/**
 * Tests of the Bootstrap attribute prefix (D-045).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\output\bootstrap
 */
final class bootstrap_test extends \advanced_testcase {
    /**
     * Moodle 4.5 uses Bootstrap 4.6 attributes and Moodle 5.x uses Bootstrap 5 attributes.
     */
    public function test_data_prefix(): void {
        global $CFG;

        $this->assertSame('data-', bootstrap::data_prefix(405));
        $this->assertSame('data-bs-', bootstrap::data_prefix(500));
        $this->assertSame('data-bs-', bootstrap::data_prefix(503));
        $this->assertSame((int) $CFG->branch >= 500 ? 'data-bs-' : 'data-', bootstrap::data_prefix());
    }

    /**
     * The end margin class follows the Bootstrap version of the branch.
     */
    public function test_margin_end(): void {
        global $CFG;

        $this->assertSame('mr-2', bootstrap::margin_end(2, 405));
        $this->assertSame('me-2', bootstrap::margin_end(2, 500));
        $this->assertSame((int) $CFG->branch >= 500 ? 'me-3' : 'mr-3', bootstrap::margin_end(3));
    }

    /**
     * The class for a text only for screen readers follows the branch (sr-only is deprecated in Moodle 5.x).
     */
    public function test_visually_hidden(): void {
        $this->assertSame('sr-only', bootstrap::visually_hidden(405));
        $this->assertSame('visually-hidden', bootstrap::visually_hidden(503));
    }
}
