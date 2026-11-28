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

namespace local_syllabus\api\dto;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(project_status::class)]
#[CoversClass(novelty::class)]
/**
 * Tests of the project status and novelty value objects (contract 1.2.0, sections 5.1 and 5.2).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\api\dto\project_status
 * @covers     \local_syllabus\api\dto\novelty
 */
final class project_status_test extends \basic_testcase {
    /**
     * Builds a novelty.
     *
     * @param string $id Id.
     * @param bool $blocking Blocking.
     * @param int $timecreated Time created.
     * @param string $status Status.
     * @return novelty
     */
    private function novelty(string $id, bool $blocking, int $timecreated, string $status = 'open'): novelty {
        return new novelty($id, 'objective', 'Fictitious reason', $status, $blocking, $timecreated);
    }

    /**
     * Without active novelties there is no representative novelty and the project is not blocked.
     */
    public function test_without_active_novelties(): void {
        $status = new project_status('started', 10, project_status::ORIGIN_REAL, [
            $this->novelty('a', true, 100, novelty::STATUS_RESOLVED),
        ]);

        $this->assertFalse($status->is_blocked());
        $this->assertNull($status->get_representative_novelty());
    }

    /**
     * The oldest active blocking novelty represents the project, ties broken by the lowest id.
     */
    public function test_blocking_novelty_wins(): void {
        $status = new project_status('mediation', 50, project_status::ORIGIN_SIMULATED, [
            $this->novelty('n1', false, 10),
            $this->novelty('n3', true, 30),
            $this->novelty('n2', true, 30),
            $this->novelty('n0', true, 5, novelty::STATUS_RESOLVED),
        ]);

        $this->assertTrue($status->is_blocked());
        $this->assertSame('n2', $status->get_representative_novelty()->id);
    }

    /**
     * When no novelty blocks, the oldest active one represents the project.
     */
    public function test_oldest_active_novelty(): void {
        $status = new project_status('validation', 90, project_status::ORIGIN_REAL, [
            $this->novelty('b', false, 20),
            $this->novelty('a', false, 15),
        ]);

        $this->assertFalse($status->is_blocked());
        $this->assertSame('a', $status->get_representative_novelty()->id);
    }

    /**
     * Invalid values are rejected.
     */
    public function test_invalid_values(): void {
        $cases = [
            'unknown state' => ['approved', 0, project_status::ORIGIN_REAL],
            'negative progress' => ['started', -1, project_status::ORIGIN_REAL],
            'progress over 100' => ['started', 101, project_status::ORIGIN_REAL],
            'unknown origin' => ['started', 10, 'inferred'],
        ];
        foreach ($cases as $name => [$state, $progress, $origin]) {
            try {
                new project_status($state, $progress, $origin);
                $this->fail('No exception for ' . $name);
            } catch (\coding_exception $e) {
                $this->assertInstanceOf(\coding_exception::class, $e, $name);
            }
        }
    }
}
