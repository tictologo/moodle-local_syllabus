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
 * Tests of the shared interface pieces of the guide v0.5: state pills, row actions and tabs (Antigravity S1-S7).
 *
 * Criterios: CA-GEN-11.1, D-041, D-068 (AG-02, AG-03, AG-05, AG-08).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\output\page
 */
final class page_test extends \advanced_testcase {
    /**
     * A state is a white pill with a silhouette icon, never a coloured Bootstrap badge, and the text is escaped.
     */
    public function test_state_pill(): void {
        $this->resetAfterTest();
        $html = page::badge('Programada <b>', 'info');
        $this->assertStringContainsString('class="sy-estado"', $html);
        $this->assertStringNotContainsString('badge', $html);
        $this->assertStringContainsString('Programada &lt;b&gt;', $html);
        $this->assertStringContainsString('fa-circle-dot', $html);
        $this->assertStringContainsString('sy-estado sy-avance', page::badge('Vigente', 'success'));
        $this->assertStringContainsString('sy-estado sy-atencion', page::badge('Vencida', 'warning'));
        $this->assertStringContainsString('sy-estado sy-inactivo', page::badge('Archivada'));
    }

    /**
     * A row action is a pastel icon button whose accessible name and tooltip name the action.
     */
    public function test_row_action_has_an_accessible_name(): void {
        $this->resetAfterTest();
        $url = new \core\url('/local/syllabus/subject_edit.php', ['id' => 3]);
        $html = page::row_action($url, 'i/borrar', 'Borrar · 10106', 'rojo');
        $this->assertStringContainsString('sy-acc sy-acc-rojo', $html);
        $this->assertStringContainsString('aria-label="Borrar · 10106"', $html);
        $this->assertStringContainsString('title="Borrar · 10106"', $html);
        $this->assertStringContainsString('fa-trash-can', $html);
    }

    /**
     * The tabs come as a tab tree for wide screens and as a native selector, with the selected tab, under 768 px.
     */
    public function test_tabs_with_a_selector_for_small_screens(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $tabs = [
            new \core\output\tabobject('a', new \core\url('/local/syllabus/catalogs.php', ['type' => 'a']), 'Tipo A'),
            new \core\output\tabobject('b', new \core\url('/local/syllabus/catalogs.php', ['type' => 'b']), 'Tipo B'),
        ];
        $html = page::tabs($tabs, 'b', 'Catálogos');
        $this->assertStringContainsString('sy-tabs d-none d-md-block', $html);
        $this->assertStringContainsString('d-md-none', $html);
        $this->assertMatchesRegularExpression('/<option[^>]*selected[^>]*>Tipo B<\/option>|<option[^>]*>Tipo B/', $html);
        $this->assertStringContainsString('<select', $html);
    }

    /**
     * Under 768 px the twelve sections of a syllabus are one selector grouped like the list (AG-17).
     */
    public function test_sections_of_a_syllabus_as_one_selector(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $pilot = $generator->create_pilot();
        $view = new syllabus_view((int) $pilot['revisions']['10106']->id, false);
        $html = $view->navigation(3);
        $this->assertSame(12, substr_count($html, '<option'));
        $this->assertSame(4, substr_count($html, '<optgroup'));
        $this->assertStringContainsString('sy-apartados-lista', $html);
        $this->assertStringContainsString('aria-current="page"', $html);
    }
}
