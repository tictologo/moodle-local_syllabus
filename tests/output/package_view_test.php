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

#[CoversClass(package_view::class)]
/**
 * Tests of the readable presentation of an academic package.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\output\package_view
 */
final class package_view_test extends \advanced_testcase {
    /**
     * The fields have names in the language of the user, not the keys of the snapshot; the instants are dates in the
     * institutional time zone and the people are names, not numbers (AG-36).
     *
     * Criterios: CA-SOL-08.1, CA-SOL-11.1
     */
    public function test_names_dates_and_people(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user(['firstname' => 'Andrés', 'lastname' => 'Ruiz (ficticio)']);
        // 2027-03-01 12:00:00 America/Bogota.
        $time = (new \DateTimeImmutable('2027-03-01 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
        $package = [
            'ownerunit' => ['code' => '104', 'name' => 'Ciencias Básicas', 'type' => 'department'],
            'contexts' => [],
        ];
        $view = new package_view();
        $html = $view->block('context', $package);
        $this->assertStringContainsString(package_view::label('ownerunit'), $html);
        $this->assertStringContainsString(get_string('unittype:department', 'local_syllabus'), $html);
        $this->assertStringNotContainsString('ownerunit', $html);

        $trace = ['sentby' => (int) $user->id, 'timesent' => $time, 'packageversion' => 2, 'syllabushash' => str_repeat('a', 64)];
        $html = $view->block('traceability', $trace);
        $this->assertStringContainsString('Andrés Ruiz (ficticio)', $html);
        $this->assertStringContainsString(package_view::format_time($time), $html);
        $this->assertStringNotContainsString((string) $time, $html);
        $this->assertStringContainsString(str_repeat('a', 64), $html);
        $this->assertStringNotContainsString('sentby', $html);
    }

    /**
     * Closed values are translated, lists of plain values read as one line and the HTML of the developments is cleaned.
     *
     * Criterios: CA-SOL-08.1, CA-SOL-11.1
     */
    public function test_values_lists_and_html(): void {
        $this->resetAfterTest();
        $view = new package_view();
        $request = [
            'type' => 'full',
            'scope' => 'Todas las unidades (ficticio).',
            'disciplinarychange' => true,
            'topics' => ['1.1', '1.2'],
            'exception' => null,
        ];
        $html = $view->block('request', $request);
        $this->assertStringContainsString(get_string('sol:type:full', 'local_syllabus'), $html);
        $this->assertStringContainsString('Todas las unidades (ficticio).', $html);
        $this->assertStringContainsString(get_string('yes'), $html);
        $this->assertStringContainsString('1.1, 1.2', $html);

        $dirty = ['deliveries' => [['deliveryid' => 0, 'scope' => 'partial', 'status' => 'approved',
            'topics' => [['number' => '1.1', 'title' => 'Tema', 'development' => '<p>Texto</p><script>alert(1)</script>']]]]];
        $html = $view->block('inputs', $dirty);
        $this->assertStringContainsString(get_string('ins:scope:partial', 'local_syllabus'), $html);
        $this->assertStringContainsString('Texto', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    /**
     * A field without name keeps its key, an instant without value is a dash.
     *
     * Criterios: CA-SOL-08.1
     */
    public function test_unknown_keys_and_empty_times(): void {
        $this->assertSame('campo_nuevo', package_view::label('campo_nuevo'));
        $this->assertSame('—', package_view::format_time(0));
    }

    /**
     * The files of a development are served by the plugin to whoever may download them; without permission the images
     * are left out and the links keep only their text.
     *
     * Criterios: CA-SOL-08.1
     */
    public function test_development_files_follow_the_download_permission(): void {
        $this->resetAfterTest();
        $html = '<p><img src="@@PLUGINFILE@@/grafica.png" alt="Gráfica"> <a href="@@PLUGINFILE@@/guia.pdf">Guía</a></p>';

        $allowed = package_view::development_html($html, true, 77);
        $this->assertStringNotContainsString('@@PLUGINFILE@@', $allowed);
        $this->assertStringContainsString('pluginfile.php', $allowed);
        $this->assertStringContainsString('/local_syllabus/topicdev/77/grafica.png', $allowed);
        $this->assertStringContainsString('<img', $allowed);

        $denied = package_view::development_html($html, false, 77);
        $this->assertStringNotContainsString('@@PLUGINFILE@@', $denied);
        $this->assertStringNotContainsString('<img', $denied);
        $this->assertStringNotContainsString('<a ', $denied);
        $this->assertStringContainsString('Guía', $denied);
    }
}
