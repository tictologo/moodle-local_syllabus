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

use local_syllabus\api\dto\project_status;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(project_status_requested::class)]
/**
 * Tests of the project status hook (contract 1.2.0, section 5.1).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\hook\project_status_requested
 */
final class project_status_requested_test extends \advanced_testcase {
    /**
     * Items without an answer stay "not available"; answered items keep the provider's state.
     */
    public function test_dispatch(): void {
        $this->redirectHook(project_status_requested::class, static function (project_status_requested $hook): void {
            $hook->set_status(7, new project_status('mediation', 40, project_status::ORIGIN_SIMULATED));
        });

        $hook = new project_status_requested([7, 8, 7]);
        \core\di::get(\core\hook\manager::class)->dispatch($hook);

        $this->assertSame([7, 8], $hook->get_requestitemids());
        $this->assertSame('mediation', $hook->get_status(7)->state);
        $this->assertNull($hook->get_status(8));
        $this->assertCount(1, $hook->get_statuses());
    }

    /**
     * A provider cannot answer for an item that was not asked for.
     */
    public function test_unknown_item(): void {
        $hook = new project_status_requested([7]);

        $this->expectException(\coding_exception::class);
        $hook->set_status(9, new project_status('waiting', 0, project_status::ORIGIN_REAL));
    }

    /**
     * Invalid ids are rejected.
     */
    public function test_invalid_ids(): void {
        $this->expectException(\coding_exception::class);
        new project_status_requested([0]);
    }
}
