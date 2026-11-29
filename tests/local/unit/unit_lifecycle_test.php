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
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(unit_service::class)]
/**
 * Tests of archiving, deleting and reactivating units (HU-PRO-05).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\unit_service
 */
final class unit_lifecycle_test extends \advanced_testcase {
    /** @var int Curriculum manager. */
    private int $manager;

    /** @var array<string, array<string, \stdClass>> Catalogue elements. */
    private array $cat;

    /**
     * Prepares the catalogues and a curriculum manager.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->cat = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot_catalogs();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id);
        $this->manager = (int) $user->id;
    }

    /**
     * Creates the programme 101 Administración de Empresas (fictitious), presential in Medellín.
     *
     * @return int
     */
    private function programme(): int {
        return unit_service::create($this->manager, unit_service::TYPE_PROGRAM, [
            'name' => 'Administración de Empresas',
            'snies' => '000000',
            'academicunitid' => $this->cat['academicunit']['fca']->id,
            'programtypeid' => $this->cat['programtype']['universitaria']->id,
            'adminplaceid' => $this->cat['place']['medellin']->id,
            'offers' => [[
                'modalityid' => $this->cat['modality']['presencial']->id,
                'placeid' => $this->cat['place']['medellin']->id,
            ]],
        ]);
    }

    /**
     * A unit created by mistake, without dependencies, is deleted and its code is retired.
     *
     * Criterios: CA-PRO-05.1
     */
    public function test_unit_without_dependencies_is_deleted(): void {
        global $DB;
        $id = $this->programme();
        $this->assertSame([], unit_service::dependencies($id));

        unit_service::delete($this->manager, $id);

        $this->assertFalse($DB->record_exists('local_syllabus_unit', ['id' => $id]));
        $this->assertFalse($DB->record_exists('local_syllabus_unit_offer', ['unitid' => $id]));
        $this->assertTrue(code_generator::is_retired('101'));
        $entries = recorder::get_for_entity('unit', $id);
        $this->assertSame('unit_delete', end($entries)->action);
    }

    /**
     * A programme with a study plan is not deleted: the dependencies are listed and it can be archived.
     *
     * Criterios: CA-PRO-05.2
     */
    public function test_unit_with_plan_is_not_deleted(): void {
        global $DB;
        $id = $this->programme();
        $DB->insert_record('local_syllabus_plan', (object) [
            'unitid' => $id, 'code' => 'PLAN-2026', 'name' => 'Plan 2026 (ficticio)', 'actref' => 'Acuerdo ficticio',
            'structureid' => 0, 'levels' => 10, 'classification' => 'initial', 'verification' => 0, 'currentrevid' => 0,
        ]);

        $this->assertContains('plans', unit_service::dependencies($id));
        try {
            unit_service::delete($this->manager, $id);
            $this->fail('A unit with a plan was deleted');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:unithasdependencies', $e->errorcode);
            $this->assertStringContainsString(get_string('dependency:plans', 'local_syllabus'), $e->getMessage());
        }
        $this->assertTrue($DB->record_exists('local_syllabus_unit', ['id' => $id]));
        unit_service::archive($this->manager, $id);
        $this->assertEquals(unit_service::ARCHIVED, $DB->get_field('local_syllabus_unit', 'status', ['id' => $id]));
    }

    /**
     * An archived unit stays readable for its supervisor, with its history, and becomes read only.
     */
    public function test_archived_unit_is_read_only(): void {
        $id = $this->programme();
        $supervisor = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $supervisor->id, 'role' => 'supervisor', 'unitid' => $id,
        ]);
        unit_service::archive($this->manager, $id, 'Programa en cierre (ficticio)');

        $this->assertTrue(permission_service::check((int) $supervisor->id, action::UNIT_VIEW, target::unit($id))->allowed);
        $this->assertTrue(permission_service::check((int) $supervisor->id, action::HISTORY_VIEW, target::unit($id))->allowed);
        $this->assertFalse(permission_service::check($this->manager, action::UNIT_MANAGE, target::unit($id))->allowed);
        $this->assertCount(2, recorder::get_for_entity('unit', $id));
    }

    /**
     * The academic lead and the technical administrator cannot archive nor delete.
     *
     * Criterios: CA-PRO-05.4
     */
    public function test_only_the_manager_archives_or_deletes(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $id = $this->programme();
        $lead = $this->getDataGenerator()->create_user();
        $generator->create_assignment(['userid' => $lead->id, 'role' => 'responsible', 'unitid' => $id]);
        $techadmin = $generator->create_techadmin();

        foreach ([(int) $lead->id, (int) $techadmin->id, (int) get_admin()->id] as $userid) {
            foreach (['archive', 'delete'] as $operation) {
                try {
                    unit_service::$operation($userid, $id);
                    $this->fail("$operation was allowed to user $userid");
                } catch (access_denied_exception $e) {
                    $this->assertEquals(unit_service::ACTIVE, $DB->get_field('local_syllabus_unit', 'status', ['id' => $id]));
                }
            }
        }
    }

    /**
     * A reactivation needs a reason, which the history records.
     *
     * Criterios: CA-PRO-05.5
     */
    public function test_reactivation_records_the_reason(): void {
        global $DB;
        $id = $this->programme();
        unit_service::archive($this->manager, $id);

        try {
            unit_service::reactivate($this->manager, $id, '  ');
            $this->fail('Reactivated without a reason');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('reason', $e->errors);
        }
        unit_service::reactivate($this->manager, $id, 'Se reabre la oferta (ficticio)');

        $this->assertEquals(unit_service::ACTIVE, $DB->get_field('local_syllabus_unit', 'status', ['id' => $id]));
        $entries = recorder::get_for_entity('unit', $id);
        $last = end($entries);
        $this->assertSame('unit_reactivate', $last->action);
        $this->assertSame('Se reabre la oferta (ficticio)', $last->details['reason']);

        $this->expectException(access_denied_exception::class);
        unit_service::reactivate($this->manager, $id, 'Ya está activa');
    }

    /**
     * Each change of a unit triggers its event after the commit.
     */
    public function test_events_are_triggered(): void {
        $sink = $this->redirectEvents();
        $id = $this->programme();
        unit_service::archive($this->manager, $id);
        unit_service::reactivate($this->manager, $id, 'Motivo ficticio');
        // The archived unit has history beyond its creation, so a new unit is the one deleted.
        $other = unit_service::create($this->manager, unit_service::TYPE_DEPARTMENT, [
            'name' => 'Departamento ficticio',
            'academicunitid' => $this->cat['academicunit']['fcb']->id,
        ]);
        unit_service::delete($this->manager, $other);
        $names = array_map(fn($event) => $event->eventname, $sink->get_events());
        $this->assertSame([
            '\\local_syllabus\\event\\unit_created',
            '\\local_syllabus\\event\\unit_archived',
            '\\local_syllabus\\event\\unit_reactivated',
            '\\local_syllabus\\event\\unit_created',
            '\\local_syllabus\\event\\unit_deleted',
        ], $names);
        $this->assertSame('102', $sink->get_events()[4]->other['code']);
    }
}
