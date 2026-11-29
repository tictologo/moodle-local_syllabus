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

namespace local_syllabus\local\catalog;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\history\recorder;
use local_syllabus\local\unit\unit_service;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(catalog_service::class)]
#[CoversClass(defaults::class)]
/**
 * Tests of the loading of institutional catalogues (HU-PRO-07, D-070).
 *
 * RAI texts and names of faculties are fictitious (D-005); the campuses are the real ones.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\catalog\catalog_service
 * @covers     \local_syllabus\local\catalog\defaults
 */
final class catalog_service_test extends \advanced_testcase {
    /** @var \stdClass Technical administrator. */
    private \stdClass $techadmin;

    /**
     * Prepares a technical administrator.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->techadmin = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_techadmin();
    }

    /**
     * The installation creates the six types of academic programme with their derived level.
     *
     * Criterios: CA-PRO-07.1
     */
    public function test_programme_types_are_installed_with_level(): void {
        $levels = [];
        foreach (catalog_service::list_items(catalog_service::TYPE_PROGRAMTYPE) as $item) {
            $levels[$item->name] = $item->derivedlevel;
        }
        $this->assertSame([
            'Técnica profesional' => 'undergrad',
            'Tecnológica' => 'undergrad',
            'Profesional universitaria' => 'undergrad',
            'Especialización' => 'postgrad',
            'Maestría' => 'postgrad',
            'Doctorado' => 'postgrad',
        ], $levels);
        // Installed elements wait for the curriculum manager to verify them (D-023).
        $this->assertSame([], catalog_service::selectable(catalog_service::TYPE_PROGRAMTYPE));
    }

    /**
     * The derived level of a type is configurable by the technical administrator.
     *
     * Criterios: CA-PRO-07.1
     */
    public function test_derived_level_is_configurable(): void {
        $items = catalog_service::list_items(catalog_service::TYPE_PROGRAMTYPE);
        $item = $items[0];
        catalog_service::update_item((int) $this->techadmin->id, (int) $item->id, [
            'code' => $item->code, 'name' => $item->name, 'sourcedoc' => $item->sourcedoc, 'derivedlevel' => 'postgrad',
        ]);
        $this->assertSame('postgrad', catalog_service::get_item((int) $item->id)->derivedlevel);
    }

    /**
     * Modalities and campuses are installed; a new element does not alter the existing ones.
     *
     * Criterios: CA-PRO-07.7
     */
    public function test_modalities_and_campuses_are_installed(): void {
        $names = fn(string $type): array => array_map(fn($item) => $item->name, catalog_service::list_items($type));
        $this->assertSame(['Presencial', 'Virtual', 'Híbrida', 'A distancia', 'Dual'], $names(catalog_service::TYPE_MODALITY));
        $this->assertSame(['Medellín', 'Bogotá', 'Manizales', 'Apartadó', 'Montería'], $names(catalog_service::TYPE_PLACE));

        $before = catalog_service::list_items(catalog_service::TYPE_PLACE);
        catalog_service::create_item((int) $this->techadmin->id, catalog_service::TYPE_PLACE, [
            'code' => 'sedeficticia', 'name' => 'Sede ficticia', 'sourcedoc' => 'Acuerdo ficticio (D-005)',
        ]);
        $after = catalog_service::list_items(catalog_service::TYPE_PLACE);
        $this->assertCount(6, $after);
        $this->assertEquals($before, array_slice($after, 0, 5));
        $this->assertSame(5, defaults::install() + 5);
    }

    /**
     * A new RAI gets a stable identifier, revision 1 and stays unverified.
     *
     * Criterios: CA-PRO-07.2
     */
    public function test_rai_starts_unverified_with_revision_1(): void {
        $techadmin = (int) $this->techadmin->id;
        $id = catalog_service::create_rai($techadmin, 'RAI-01', 'Pensamiento crítico (ficticio).', 'Acuerdo ficticio 01');

        $revisions = catalog_service::rai_revisions($id);
        $this->assertCount(1, $revisions);
        $this->assertEquals(1, $revisions[0]->revnum);
        $this->assertEquals(catalog_service::UNVERIFIED, $revisions[0]->verification);
        $this->assertSame([], catalog_service::selectable_rai());
        $this->assertSame('rai_create', recorder::get_for_entity('outcome_rev', (int) $revisions[0]->id)[0]->action);
    }

    /**
     * Correcting a RAI used by an approved syllabus creates revision 2; the syllabus keeps revision 1.
     *
     * Criterios: CA-PRO-07.3
     */
    public function test_correction_creates_a_new_revision(): void {
        global $DB;
        $techadmin = (int) $this->techadmin->id;
        $id = catalog_service::create_rai($techadmin, 'RAI-02', 'Texto original (ficticio).', 'Acuerdo ficticio 02');
        $rev1 = catalog_service::rai_revisions($id)[0];
        // A relation of an approved syllabus revision points to revision 1.
        $relid = $DB->insert_record('local_syllabus_syllabus_rel', (object) [
            'revid' => 1, 'kind' => 'rai', 'fromitemid' => 0, 'toitemid' => 0, 'outcomerevid' => $rev1->id,
        ]);

        $rev2id = catalog_service::revise_rai($techadmin, $id, 'Texto corregido (ficticio).', 'Acuerdo ficticio 02');

        $revisions = catalog_service::rai_revisions($id);
        $this->assertCount(2, $revisions);
        $this->assertEquals(2, $revisions[0]->revnum);
        $this->assertEquals($rev2id, $revisions[0]->id);
        $original = $DB->get_field('local_syllabus_outcome_rev', 'description', ['id' => $rev1->id]);
        $this->assertSame('Texto original (ficticio).', $original);
        $this->assertEquals($rev1->id, $DB->get_field('local_syllabus_syllabus_rel', 'outcomerevid', ['id' => $relid]));
    }

    /**
     * An element in use is not deleted: it can be archived, and the record keeps it.
     *
     * Criterios: CA-PRO-07.4
     */
    public function test_element_in_use_is_archived_not_deleted(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $faculty = $generator->create_catalog_item(['catalogtype' => catalog_service::TYPE_ACADEMICUNIT, 'code' => 'fca']);
        $generator->create_unit(['unittype' => 'department', 'academicunitid' => $faculty->id]);

        try {
            catalog_service::delete_item((int) $this->techadmin->id, (int) $faculty->id);
            $this->fail('An element in use was deleted');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:catalogitemusedelete', $e->errorcode);
        }
        try {
            $changes = ['code' => 'fca', 'name' => 'Otro nombre'];
            catalog_service::update_item((int) $this->techadmin->id, (int) $faculty->id, $changes);
            $this->fail('An element in use was rewritten');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:catalogitemused', $e->errorcode);
        }
        catalog_service::archive_item((int) $this->techadmin->id, (int) $faculty->id);
        $status = $DB->get_field('local_syllabus_catalog_item', 'status', ['id' => $faculty->id]);
        $this->assertEquals(catalog_service::ARCHIVED, $status);
        $this->assertArrayNotHasKey((int) $faculty->id, catalog_service::selectable(catalog_service::TYPE_ACADEMICUNIT));

        $unused = $generator->create_catalog_item(['catalogtype' => catalog_service::TYPE_ACADEMICUNIT]);
        catalog_service::delete_item((int) $this->techadmin->id, (int) $unused->id);
        $this->assertFalse($DB->record_exists('local_syllabus_catalog_item', ['id' => $unused->id]));
    }

    /**
     * The curriculum manager, the academic lead and the supervisor cannot load nor change catalogues.
     *
     * Criterios: CA-PRO-07.5
     */
    public function test_only_the_technical_administrator_loads(): void {
        global $DB;
        $pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $item = catalog_service::list_items(catalog_service::TYPE_MODALITY)[0];
        $before = $DB->count_records('local_syllabus_catalog_item');

        foreach (['sofia', 'laura', 'marta'] as $name) {
            $userid = (int) $pilot['users'][$name]->id;
            $calls = [
                fn() => catalog_service::create_item(
                    $userid,
                    catalog_service::TYPE_MODALITY,
                    ['code' => 'nueva', 'name' => 'Nueva']
                ),
                fn() => catalog_service::update_item($userid, (int) $item->id, ['code' => $item->code, 'name' => 'Cambio']),
                fn() => catalog_service::archive_item($userid, (int) $item->id),
                fn() => catalog_service::create_rai($userid, 'RAI-09', 'Texto ficticio', 'Acuerdo ficticio'),
            ];
            foreach ($calls as $call) {
                try {
                    $call();
                    $this->fail("$name changed a catalogue");
                } catch (access_denied_exception $e) {
                    $this->assertInstanceOf(access_denied_exception::class, $e);
                }
            }
        }
        $this->assertSame($before, $DB->count_records('local_syllabus_catalog_item'));
        $this->assertSame('Presencial', catalog_service::get_item((int) $item->id)->name);
    }

    /**
     * Site administrators load catalogues without a role (D-070); the capacity is recorded.
     */
    public function test_site_administrator_loads_without_a_role(): void {
        $id = catalog_service::create_item((int) get_admin()->id, catalog_service::TYPE_COURSETYPE, [
            'code' => 'regular', 'name' => 'Regular', 'sourcedoc' => 'Reglamento ficticio',
        ]);
        $entry = recorder::get_for_entity(catalog_service::ENTITY_ITEM, $id)[0];
        $this->assertSame('techadmin', $entry->capacity);
        $this->assertEquals(catalog_service::UNVERIFIED, catalog_service::get_item($id)->verification);
    }

    /**
     * Forms choose a RAI by reference and never write its text: the programme record has no RAI field and
     * only the catalogue service writes revisions.
     */
    public function test_rai_is_only_selected(): void {
        $this->assertNotContains('rai', unit_service::PROGRAM_ONLY);
        $this->assertSame([], catalog_service::selectable_rai());
    }

    /**
     * Codes are unique inside a catalogue; the level belongs to types of programme only.
     */
    public function test_item_validation(): void {
        $this->assertArrayHasKey('code', catalog_service::validate_item(catalog_service::TYPE_MODALITY, [
            'code' => 'virtual', 'name' => 'Otra virtual',
        ]));
        $this->assertArrayHasKey('derivedlevel', catalog_service::validate_item(catalog_service::TYPE_PROGRAMTYPE, [
            'code' => 'nuevo', 'name' => 'Nuevo tipo',
        ]));
        $this->assertArrayHasKey('derivedlevel', catalog_service::validate_item(catalog_service::TYPE_PLACE, [
            'code' => 'nueva', 'name' => 'Nueva', 'derivedlevel' => 'undergrad',
        ]));
    }
}
