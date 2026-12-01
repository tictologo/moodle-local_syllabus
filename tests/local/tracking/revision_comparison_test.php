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

namespace local_syllabus\local\tracking;

use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(revision_comparison::class)]
/**
 * Tests of the comparison of the revision of the project, the adopted one and the current one (HU-SEG-05; S13).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\revision_comparison
 */
final class revision_comparison_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->build_tracking();
    }

    /**
     * A revision as the comparison reads it.
     *
     * @param string $letter Curricular version.
     * @param int $revnum Revision.
     * @return \stdClass
     */
    private function rev(string $letter, int $revnum): \stdClass {
        return (object) ['letter' => $letter, 'revnum' => $revnum];
    }

    /**
     * Same revision, another number of the same version, another version, nothing to compare.
     *
     * Criterios: CA-SEG-05.4
     */
    public function test_difference(): void {
        $this->assertSame(revision_comparison::NONE, revision_comparison::difference($this->rev('B', 2), $this->rev('B', 2)));
        $this->assertSame(revision_comparison::FORMAL, revision_comparison::difference($this->rev('B', 1), $this->rev('B', 2)));
        $this->assertSame(
            revision_comparison::SUBSTANTIVE,
            revision_comparison::difference($this->rev('B', 2), $this->rev('C', 1))
        );
        $this->assertNull(revision_comparison::difference($this->rev('B', 2), null));
    }

    /**
     * A project on B r1, a plan that adopted B r2 and the current B r2: the three are shown and the difference is a
     * formal correction. With the three equal, no difference.
     *
     * Criterios: CA-SEG-05.1, CA-SEG-05.4
     */
    public function test_formal_correction(): void {
        global $DB;
        $b1 = $this->revision('10401', 'B', 1);
        $b2 = $this->revision('10401', 'B', 2, 'current');
        $this->set_current('10401', $b2);
        $DB->set_field('local_syllabus_participation', 'adoptedrevid', $b2, ['id' => $this->participationid]);
        $itemid = $this->request_item('10401', 'admitted', ['revid' => $b1, 'context' => $this->participationid]);
        $this->simulate($itemid, 'mediation', 40);

        $comparison = tracking_service::project($this->andres, $itemid)->revisions;
        $this->assertSame($b1, (int) $comparison['project']->id);
        $this->assertSame($b2, (int) $comparison['current']->id);
        $this->assertSame(revision_comparison::FORMAL, $comparison['currentdiff']);
        $this->assertSame($b2, (int) $comparison['adopted']['PADM']['revision']->id);
        $this->assertSame(revision_comparison::FORMAL, $comparison['adopted']['PADM']['diff']);

        // The three coincide: no difference.
        $DB->set_field('local_syllabus_request_item', 'syllabusrevid', $b2, ['id' => $itemid]);
        $comparison = tracking_service::project($this->andres, $itemid)->revisions;
        $this->assertSame(revision_comparison::NONE, $comparison['currentdiff']);
        $this->assertSame(revision_comparison::NONE, $comparison['adopted']['PADM']['diff']);
    }

    /**
     * A project on B r2 and the current C r1 is a substantive change; the state of the project does not change, it is
     * not marked outdated and no request nor task is created.
     *
     * Criterios: CA-SEG-05.2, CA-SEG-05.3
     */
    public function test_substantive_change_does_nothing_else(): void {
        global $DB;
        $b2 = $this->revision('10401', 'B', 2);
        $itemid = $this->request_item('10401', 'admitted', ['revid' => $b2, 'context' => $this->participationid]);
        $this->simulate($itemid, 'mediation', 40);
        $before = tracking_service::statuses([$itemid])[$itemid];
        $requests = $DB->count_records('local_syllabus_request');
        $items = $DB->count_records('local_syllabus_request_item');
        $tasks = $DB->count_records('task_adhoc');

        $c1 = $this->revision('10401', 'C', 1, 'current');
        $this->set_current('10401', $c1);
        $data = tracking_service::project($this->andres, $itemid);

        $this->assertSame(revision_comparison::SUBSTANTIVE, $data->revisions['currentdiff']);
        $this->assertSame('C', $data->revisions['current']->letter);
        $this->assertEquals($before, $data->status);
        $this->assertSame(tracking_service::STAGE_PROCESS, $data->stage);
        $this->assertSame($requests, $DB->count_records('local_syllabus_request'));
        $this->assertSame($items, $DB->count_records('local_syllabus_request_item'));
        $this->assertSame($tasks, $DB->count_records('task_adhoc'));
        // The label in the page.
        $this->assertSame('Substantive change (new curricular version)', get_string('track:diff:substantive', 'local_syllabus'));
    }
}
