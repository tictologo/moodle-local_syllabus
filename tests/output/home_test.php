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

#[CoversClass(home::class)]
#[CoversClass(renderer::class)]
/**
 * Tests of the home page output and the icons of the design guide.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\output\home
 * @covers     \local_syllabus\output\renderer
 */
final class home_test extends \advanced_testcase {
    /**
     * The home page renders the introduction and the empty state.
     */
    public function test_render(): void {
        global $PAGE;

        $PAGE->set_url('/local/syllabus/index.php');
        $PAGE->set_context(\context_system::instance());
        $html = $PAGE->get_renderer('local_syllabus')->render(new home());

        $this->assertStringContainsString(get_string('homeintro', 'local_syllabus'), $html);
        $this->assertStringContainsString(get_string('homeempty', 'local_syllabus'), $html);
        $this->assertStringContainsString('fa-file-lines', $html);
    }

    /**
     * Every icon of the design guide resolves to a Font Awesome outline in this Moodle version.
     */
    public function test_icon_map(): void {
        require_once(\core_component::get_component_directory('local_syllabus') . '/lib.php');

        $map = \core\output\icon_system::instance(\core\output\icon_system::FONTAWESOME)->get_icon_name_map();
        foreach (\local_syllabus_get_fontawesome_icon_map() as $key => $icon) {
            $this->assertArrayHasKey($key, $map);
            $this->assertStringContainsString('fa-regular', $map[$key]);
            $this->assertStringContainsString(explode(' ', $icon)[1], $map[$key]);
        }
    }
}
