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

#[\PHPUnit\Framework\Attributes\CoversNothing]
/**
 * Tests of the installed database schema.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class install_test extends \advanced_testcase {
    /**
     * Loads the plugin's XMLDB schema.
     *
     * @return \xmldb_structure
     */
    private function load_schema(): \xmldb_structure {
        $file = new \xmldb_file(\core_component::get_component_directory('local_syllabus') . '/db/install.xml');
        $this->assertTrue($file->loadXMLStructure());
        return $file->getStructure();
    }

    /**
     * The 42 tables of the model (36 of D-046, retired_code in S2, referent_rev in S4, observation in S13, batch in S17,
     * unit_category and update_alert in S18) are created with every column and index.
     */
    public function test_schema_matches_install_xml(): void {
        global $DB;

        $schema = $this->load_schema();
        $this->assertCount(42, $schema->getTables());

        $errors = $DB->get_manager()->check_database_schema($schema, ['extratables' => false]);
        $this->assertSame([], $errors);
    }

    /**
     * Every table uses the plugin prefix and fits the XMLDB name limit.
     */
    public function test_table_names(): void {
        foreach ($this->load_schema()->getTables() as $table) {
            $this->assertStringStartsWith('local_syllabus_', $table->getName());
            $this->assertLessThanOrEqual(\xmldb_table::NAME_MAX_LENGTH, \core_text::strlen($table->getName()));
        }
    }
}
