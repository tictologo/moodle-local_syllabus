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

use core\hook\navigation\primary_extend;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(hook_callbacks::class)]
/**
 * Tests of the core hook callbacks.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\hook_callbacks
 */
final class hook_callbacks_test extends \advanced_testcase {
    /**
     * Builds the primary navigation and returns whether it holds the Syllabus node.
     *
     * @return bool
     */
    private function primary_has_syllabus(): bool {
        global $PAGE;

        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());
        $primary = new \core\navigation\views\primary($PAGE);
        $primary->initialise();
        return $primary->get('local_syllabus') !== false;
    }

    /**
     * The callback is registered for the primary navigation hook.
     */
    public function test_callback_is_registered(): void {
        $callbacks = \core\di::get(\core\hook\manager::class)->get_callbacks_for_hook(primary_extend::class);
        $found = array_filter($callbacks, static fn(array $definition): bool => $definition['component'] === 'local_syllabus');
        $this->assertCount(1, $found);
        $this->assertSame(hook_callbacks::class . '::extend_primary_navigation', reset($found)['callback']);
    }

    /**
     * An authenticated user sees Syllabus in the primary navigation.
     */
    public function test_user_with_capability_sees_node(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertTrue($this->primary_has_syllabus());
    }

    /**
     * Without local/syllabus:view the node is not added.
     */
    public function test_user_without_capability_does_not_see_node(): void {
        global $DB;

        $this->resetAfterTest();
        $userrole = $DB->get_field('role', 'id', ['shortname' => 'user'], MUST_EXIST);
        assign_capability('local/syllabus:view', CAP_PROHIBIT, $userrole, \context_system::instance()->id, true);
        $this->setUser($this->getDataGenerator()->create_user());

        $this->assertFalse($this->primary_has_syllabus());
    }

    /**
     * Guests and visitors who are not logged in do not see the node.
     */
    public function test_guest_and_not_logged_in(): void {
        $this->resetAfterTest();

        $this->setUser(null);
        $this->assertFalse($this->primary_has_syllabus());

        $this->setGuestUser();
        $this->assertFalse($this->primary_has_syllabus());
    }

    /**
     * Once the access data is loaded, the callback adds no database query to the page.
     */
    public function test_callback_adds_no_queries(): void {
        global $DB, $PAGE;

        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $PAGE = new \moodle_page();
        $PAGE->set_url('/');
        $PAGE->set_context(\context_system::instance());

        // The first call loads the access data of the user, as any page does.
        hook_callbacks::extend_primary_navigation(new primary_extend(new \core\navigation\views\primary($PAGE)));

        $primary = new \core\navigation\views\primary($PAGE);
        $reads = $DB->perf_get_reads();
        hook_callbacks::extend_primary_navigation(new primary_extend($primary));
        $this->assertNotFalse($primary->get('local_syllabus'));
        $this->assertSame($reads, $DB->perf_get_reads());
    }
}
