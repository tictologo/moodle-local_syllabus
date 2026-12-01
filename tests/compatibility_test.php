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

namespace local_syllabus;

/**
 * Compatibility of the release with Moodle 4.5 and 5.3 (HU-GEN-10, D-008, D-045).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
#[\PHPUnit\Framework\Attributes\CoversNothing]
final class compatibility_test extends \basic_testcase {
    /**
     * The component is local_syllabus and it requires Moodle 4.5.
     *
     * Criterios: CA-GEN-10.1
     */
    public function test_version_requires_moodle_45(): void {
        $plugin = new \stdClass();
        require(\core_component::get_component_directory('local_syllabus') . '/version.php');
        $this->assertSame('local_syllabus', $plugin->component);
        $this->assertSame(2024100700, $plugin->requires);
        $this->assertSame([405, 503], $plugin->supported);
    }

    /**
     * No code depends on the physical path of the plugin (5.1 and later serve it from public/) and no template, script
     * or page hard-codes a data-toggle or data-bs-* attribute of Bootstrap: the renderer passes the prefix (ADR-012).
     *
     * Criterios: CA-GEN-10.4
     */
    public function test_no_physical_paths_nor_fixed_bootstrap_attributes(): void {
        $root = \core_component::get_component_directory('local_syllabus');
        $found = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            $skipped = preg_match('#^(tests|docs|vendor|node_modules|\.git)/#', $relative);
            if ($skipped || !preg_match('/\.(php|mustache|js)$/', $relative)) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            if (preg_match('#dirroot\s*\.\s*[\'"]/local/syllabus#', $content)) {
                $found[] = $relative . ': physical path';
            }
            // The PHP that explains or builds the prefix may name it; templates and scripts may not.
            $code = str_ends_with($relative, '.php') ? preg_replace('#(?<!:)//[^\n]*|/\*.*?\*/#s', '', $content) : $content;
            if (preg_match('/data-bs-[a-z-]+|data-(toggle|target|dismiss|parent)\b/', $code)) {
                $found[] = $relative . ': fixed Bootstrap attribute';
            }
        }
        $this->assertSame([], $found);
    }
}
