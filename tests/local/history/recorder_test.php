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

namespace local_syllabus\local\history;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(recorder::class)]
/**
 * Tests of the immutable history (HU-GEN-04).
 *
 * Records are fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\history\recorder
 */
final class recorder_test extends \advanced_testcase {
    /**
     * An entry keeps actor, capacity, unit, action, fingerprints, details and the instant of the clock.
     */
    public function test_record_and_read(): void {
        $this->resetAfterTest();
        $this->mock_clock_with_frozen(1804136400);
        $user = $this->getDataGenerator()->create_user();

        $first = recorder::record('syllabus_rev', 7, 3, 'return', (int) $user->id, 'substitute', [
            'revision' => 'A1',
            'observations' => 'Ajustar la bibliografía (ficticio)',
        ], str_repeat('a', 64), str_repeat('b', 64));
        $second = recorder::record('syllabus_rev', 7, 3, 'submit', (int) $user->id);
        recorder::record('syllabus_rev', 8, 4, 'submit', (int) $user->id);

        $entries = recorder::get_for_entity('syllabus_rev', 7);
        $this->assertSame([$first, $second], array_map(fn($entry): int => (int) $entry->id, $entries));
        $this->assertSame('return', $entries[0]->action);
        $this->assertSame('substitute', $entries[0]->capacity);
        $this->assertSame(['revision' => 'A1', 'observations' => 'Ajustar la bibliografía (ficticio)'], $entries[0]->details);
        $this->assertSame(str_repeat('b', 64), $entries[0]->newhash);
        $this->assertEquals(1804136400, $entries[0]->timecreated);
        $this->assertSame([], $entries[1]->details);

        $this->assertCount(2, recorder::get_for_unit(3));
        $this->assertSame($second, (int) recorder::get_for_unit(3, 0, 1)[0]->id);
    }

    /**
     * The internal API only exposes insertion and consultation, and no external function touches the history.
     *
     * Criterios: CA-GEN-04.3
     */
    public function test_history_cannot_be_edited_nor_deleted(): void {
        global $DB;
        $methods = array_map(
            fn(\ReflectionMethod $method): string => $method->getName(),
            (new \ReflectionClass(recorder::class))->getMethods(\ReflectionMethod::IS_PUBLIC)
        );
        sort($methods);
        $this->assertSame(['get_for_entity', 'get_for_unit', 'record'], $methods);
        $this->assertSame(0, $DB->count_records('external_functions', ['component' => 'local_syllabus']));
    }

    /**
     * The cleanup of the Moodle log store does not touch the history.
     *
     * Criterios: CA-GEN-04.5
     */
    public function test_logstore_cleanup_keeps_the_history(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        recorder::record('syllabus_rev', 7, 3, 'approve', (int) $user->id);
        $DB->insert_record('logstore_standard_log', (object) [
            'eventname' => '\\core\\event\\user_loggedin', 'component' => 'core', 'action' => 'loggedin', 'target' => 'user',
            'crud' => 'r', 'edulevel' => 0, 'contextid' => 1, 'contextlevel' => CONTEXT_SYSTEM, 'contextinstanceid' => 0,
            'userid' => $user->id, 'anonymous' => 0, 'timecreated' => time() - 10 * DAYSECS,
        ]);
        recorder::record('syllabus_rev', 7, 3, 'submit', (int) $user->id);
        $DB->set_field('local_syllabus_history', 'timecreated', time() - 10 * DAYSECS, []);
        set_config('loglifetime', 1, 'logstore_standard');

        $task = new \logstore_standard\task\cleanup_task();
        ob_start();
        $task->execute();
        ob_end_clean();

        $this->assertSame(0, $DB->count_records('logstore_standard_log', ['userid' => $user->id]));
        $this->assertSame(2, $DB->count_records('local_syllabus_history'));
    }

    /**
     * An entry written inside a transaction that fails is rolled back with it.
     *
     * Criterios: CA-GEN-04.7
     */
    public function test_failed_transaction_leaves_no_entry(): void {
        global $DB;
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $user = $this->getDataGenerator()->create_user();
        $transaction = $DB->start_delegated_transaction();
        recorder::record('syllabus_rev', 7, 3, 'return', (int) $user->id);
        try {
            $transaction->rollback(new \moodle_exception('error'));
        } catch (\moodle_exception $e) {
            $this->assertSame('error', $e->errorcode);
        }
        $this->assertSame(0, $DB->count_records('local_syllabus_history'));
    }

    /**
     * Values longer than the columns are a programming error, not a silent truncation.
     */
    public function test_too_long_values_are_rejected(): void {
        $this->expectException(\coding_exception::class);
        recorder::record('syllabus_rev', 7, 3, 'approve', 2, 'a_capacity_too_long');
    }
}
