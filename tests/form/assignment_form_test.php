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

namespace local_syllabus\form;

use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(assignment_form::class)]
/**
 * Tests of the form of a new assignment: the search of people.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\form\assignment_form
 */
final class assignment_form_test extends \advanced_testcase {
    /**
     * Html of the form of a kind of assignment.
     *
     * @param string $kind Kind of assignment.
     * @return string
     */
    private function render(string $kind): string {
        global $PAGE;
        $this->resetAfterTest();
        $PAGE->set_url('/local/syllabus/assignment_edit.php');
        $PAGE->set_context(\core\context\system::instance());
        $custom = ['kind' => $kind, 'unitid' => 1, 'actorid' => 2, 'candidates' => [], 'subjects' => [], 'principal' => ''];
        if ($kind === 'reviewer') {
            $custom['deliveryid'] = 1;
        }
        return (new assignment_form(new \core\url('/local/syllabus/assignment_edit.php'), $custom))->render();
    }

    /**
     * The «Search» button does not run the client validation, so the people can be searched while the list of people is
     * still empty and required (AG-33).
     *
     * Criterios: CA-EQU-04.1, CA-EQU-05.1
     */
    public function test_search_button_skips_client_validation(): void {
        foreach (['team', 'reviewer', 'responsible'] as $kind) {
            $html = $this->render($kind);
            $this->assertSame(1, preg_match('/<input[^>]*name="dosearch"[^>]*>/', $html, $button), $kind);
            $this->assertStringContainsString('data-skip-validation', $button[0], $kind);
            $this->assertStringContainsString('skipClientValidation = true', $button[0], $kind);
            // The box of the criterion has a name of its own for assistive technology (AG-42).
            $this->assertSame(1, preg_match('/<input[^>]*name="search"[^>]*>/', $html, $box), $kind);
            $this->assertStringContainsString('aria-label', $box[0], $kind);
        }
    }
}
