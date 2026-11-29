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

namespace local_syllabus\local\unit;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(code_generator::class)]
#[CoversClass(unit_service::class)]
/**
 * Tests of the atomic unit codes (HU-PRO-03, ADR-006).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\code_generator
 * @covers     \local_syllabus\local\unit\unit_service
 */
final class code_generator_test extends \advanced_testcase {
    /** @var int Curriculum manager. */
    private int $manager;

    /** @var int Faculty (fictitious). */
    private int $faculty;

    /**
     * Prepares the catalogues and a curriculum manager.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $catalogs = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot_catalogs();
        $this->faculty = (int) $catalogs[catalog_service::TYPE_ACADEMICUNIT]['fcb']->id;
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id);
        $this->manager = (int) $user->id;
    }

    /**
     * Creates a department (the simplest unit) and returns its code.
     *
     * @param string $code Manual code, empty for the automatic one.
     * @param int|null $userid Actor; the curriculum manager by default.
     * @return string
     */
    private function create(string $code = '', ?int $userid = null): string {
        global $DB;
        static $n = 0;
        $n++;
        $id = unit_service::create($userid ?? $this->manager, unit_service::TYPE_DEPARTMENT, [
            'name' => 'Departamento ficticio ' . $n,
            'academicunitid' => $this->faculty,
            'code' => $code,
        ]);
        return $DB->get_field('local_syllabus_unit', 'code', ['id' => $id]);
    }

    /**
     * Two units without manual code get 101 and 102.
     *
     * Criterios: CA-PRO-03.1
     */
    public function test_first_codes_are_101_and_102(): void {
        $this->assertSame('101', $this->create());
        $this->assertSame('102', $this->create());
    }

    /**
     * Two simultaneous creations confirm with distinct, consecutive codes: the second waits for the lock
     * and chooses its code after the first committed.
     *
     * Criterios: CA-PRO-03.2
     */
    public function test_simultaneous_creations_get_consecutive_codes(): void {
        global $CFG, $DB;
        $this->assertSame('101', $this->create());

        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        // While the second creation waits, the first one (another request) takes 102 and commits.
        \local_syllabus\tests\waiting_lock_factory::$whilewaiting = function () {
            $this->assertSame('102', $this->create());
        };
        try {
            $second = $this->create();
        } finally {
            $CFG->lock_factory = $previous;
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = null;
        }

        $this->assertSame('103', $second);
        $codes = $DB->get_fieldset_select('local_syllabus_unit', 'code', '1 = 1 ORDER BY code');
        $this->assertSame(['101', '102', '103'], array_values($codes));
    }

    /**
     * A creation that cannot get the lock fails without inserting, and the unique index rejects a duplicate
     * code that bypasses the service (part of CA-PRO-03.2).
     */
    public function test_simultaneous_creations_cannot_share_a_code(): void {
        global $CFG, $DB;
        $this->assertSame('101', $this->create());

        // Another process holds the lock: the creation fails cleanly and inserts nothing.
        require_once(__DIR__ . '/../../fixtures/busy_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\busy_lock_factory';
        try {
            $this->create();
            $this->fail('The unit was created without the lock');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:codebusy', $e->errorcode);
        } finally {
            $CFG->lock_factory = $previous;
        }
        $this->assertSame(1, $DB->count_records('local_syllabus_unit'));

        // A second insertion of the same code is rejected by the database itself.
        $this->expectException(\dml_write_exception::class);
        $DB->insert_record('local_syllabus_unit', (object) ['unittype' => 'department', 'code' => '101', 'name' => 'Duplicado']);
    }

    /**
     * Codes of archived and deleted units are never assigned again.
     *
     * Criterios: CA-PRO-03.3
     */
    public function test_archived_and_retired_codes_are_not_reused(): void {
        global $DB;
        $this->create();
        $this->create();
        $this->assertSame('103', $this->create());
        $archivedid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => '103']);
        unit_service::archive($this->manager, $archivedid);
        $this->assertSame('104', $this->create());
        $deletedid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => '104']);
        unit_service::delete($this->manager, $deletedid);

        $this->assertTrue(code_generator::is_retired('104'));
        $this->assertSame('105', $this->create());
        foreach (['103', '104'] as $code) {
            try {
                $this->create($code);
                $this->fail("The code $code was reused");
            } catch (validation_exception $e) {
                $this->assertSame(get_string('error:codetaken', 'local_syllabus'), $e->errors['code']);
            }
        }
    }

    /**
     * A free manual code is accepted and the next automatic code skips it.
     *
     * Criterios: CA-PRO-03.4
     */
    public function test_manual_code_is_skipped_by_automatic(): void {
        $this->assertSame('101', $this->create());
        $this->assertSame('102', $this->create());
        $this->assertSame('104', $this->create('104'));
        $this->assertSame('103', $this->create());
        $this->assertSame('105', $this->create());
    }

    /**
     * Manual codes outside three digits from 100 to 999 are rejected.
     *
     * Criterios: CA-PRO-03.5
     */
    public function test_manual_code_format(): void {
        foreach (['10A', '99', '1000', '099', ' 12'] as $code) {
            $this->assertSame(get_string('error:codeformat', 'local_syllabus'), code_generator::validate_manual($code), $code);
        }
        $this->assertNull(code_generator::validate_manual('100'));
        $this->assertNull(code_generator::validate_manual('999'));
    }

    /**
     * Without the capability of manual codes, a curriculum manager or an academic lead cannot assign one.
     *
     * Criterios: CA-PRO-03.6
     */
    public function test_manual_code_needs_the_capability(): void {
        global $DB;
        $managerrole = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $restricted = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign($managerrole, $restricted->id);
        $role = $this->getDataGenerator()->create_role(['shortname' => 'nomanualcode']);
        assign_capability('local/syllabus:setunitcode', CAP_PROHIBIT, $role, \core\context\system::instance()->id, true);
        $this->getDataGenerator()->role_assign($role, $restricted->id);

        $lead = $this->getDataGenerator()->create_user();
        $unitid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => $this->create()]);
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $lead->id, 'role' => 'responsible', 'unitid' => $unitid,
        ]);

        foreach ([(int) $restricted->id, (int) $lead->id] as $userid) {
            try {
                $this->create('150', $userid);
                $this->fail('A manual code was assigned without the capability');
            } catch (access_denied_exception $e) {
                $this->assertFalse($DB->record_exists('local_syllabus_unit', ['code' => '150']));
            }
        }
        // The same manager can still create units with the automatic code.
        $this->assertSame('102', $this->create('', (int) $restricted->id));
    }

    /**
     * The unit code is its own field: not the primary key, not the SNIES, and no foreign key points to it.
     *
     * Criterios: CA-PRO-03.7
     */
    public function test_code_is_a_functional_attribute(): void {
        global $CFG, $DB;
        $columns = $DB->get_columns('local_syllabus_unit');
        $this->assertArrayHasKey('code', $columns);
        $this->assertArrayHasKey('snies', $columns);
        $this->assertArrayHasKey('id', $columns);

        $file = new \xmldb_file($CFG->dirroot . '/local/syllabus/db/install.xml');
        $file->loadXMLStructure();
        foreach ($file->getStructure()->getTables() as $table) {
            foreach ($table->getKeys() as $key) {
                if ($key->getRefTable() === 'local_syllabus_unit') {
                    $this->assertSame(['id'], $key->getRefFields(), $table->getName() . '.' . $key->getName());
                }
            }
        }
    }
}
