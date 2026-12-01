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

#[CoversClass(page::class)]
/**
 * Tests of the small helpers of the pages: blank values and the history of the syllabus.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\output\page
 */
final class page_test extends \advanced_testcase {
    /**
     * A value without text is a dash and any other is escaped (AG-29).
     */
    public function test_text_or_dash(): void {
        $this->assertSame('—', page::text_or_dash(null));
        $this->assertSame('—', page::text_or_dash(''));
        $this->assertSame('—', page::text_or_dash("  \n"));
        $this->assertSame('a &lt;b&gt;', page::text_or_dash('a <b>'));
    }

    /**
     * The bar of the checklist is orange while criteria are missing and teal when all are met (AG-39).
     *
     * Criterios: CA-SOL-03.8
     */
    public function test_progress_bar(): void {
        $this->resetAfterTest();
        $partial = page::progress_bar(6, 7, 86);
        $this->assertStringContainsString('width: 86%', $partial);
        $this->assertStringContainsString('aria-valuenow="86"', $partial);
        $this->assertStringNotContainsString('sy-completo', $partial);
        $this->assertStringContainsString('6 of 7 (86 %)', $partial);
        $this->assertStringContainsString('sy-completo', page::progress_bar(7, 7, 100));
    }

    /**
     * Every action that the history of a syllabus records has its string in English and Spanish, so that no raw
     * «[[history:...]]» is ever shown (AG-18).
     */
    public function test_history_actions_have_strings(): void {
        $manager = get_string_manager();
        $actions = ['decision_submit', 'decision_withdraw', 'decision_return', 'decision_approve', 'decision_approvewarn',
            'syllabus_create', 'syllabus_revise', 'syllabus_reclassify', 'syllabus_section', 'syllabus_item_add',
            'syllabus_item_update', 'syllabus_item_delete', 'syllabus_item_move', 'syllabus_links'];
        foreach ($actions as $action) {
            foreach (['en', 'es'] as $lang) {
                $this->assertTrue($manager->string_exists('history:' . $action, 'local_syllabus'), $action);
                $text = $manager->get_string('history:' . $action, 'local_syllabus', null, $lang);
                $this->assertStringNotContainsString('[[', $text, $lang . ' ' . $action);
            }
        }
    }
}
