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
use local_syllabus\local\history\recorder;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(unit_service::class)]
/**
 * Tests of the registration and correction of units (HU-PRO-01, HU-PRO-02, HU-PRO-04, HU-PRO-16).
 *
 * Every name, SNIES and code is fictitious (D-005); the five campuses are the real ones.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\unit_service
 */
final class unit_service_test extends \advanced_testcase {
    /** @var array<string, array<string, \stdClass>> Catalogue elements by type and code. */
    private array $cat;

    /** @var \stdClass Curriculum manager. */
    private \stdClass $manager;

    /**
     * Prepares the verified catalogues and a curriculum manager.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->manager = $this->getDataGenerator()->create_user(['username' => 'gestor_ficticio']);
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $this->manager->id);
    }

    /**
     * Id of a catalogue element.
     *
     * @param string $type Catalogue type.
     * @param string $code Code.
     * @return int
     */
    private function item(string $type, string $code): int {
        return (int) $this->cat[$type][$code]->id;
    }

    /**
     * Data of Administración de Empresas (fictitious): presential and virtual, Medellín and Apartadó.
     *
     * @param array $override Fields to replace.
     * @return array
     */
    private function programme(array $override = []): array {
        $m = fn(string $code): int => $this->item(catalog_service::TYPE_MODALITY, $code);
        $p = fn(string $code): int => $this->item(catalog_service::TYPE_PLACE, $code);
        return $override + [
            'name' => 'Administración de Empresas',
            'snies' => '000000',
            'academicunitid' => $this->item(catalog_service::TYPE_ACADEMICUNIT, 'fca'),
            'programtypeid' => $this->item(catalog_service::TYPE_PROGRAMTYPE, 'universitaria'),
            'adminplaceid' => $p('medellin'),
            'offers' => [
                ['modalityid' => $m('presencial'), 'placeid' => $p('medellin')],
                ['modalityid' => $m('presencial'), 'placeid' => $p('apartado')],
                ['modalityid' => $m('virtual'), 'placeid' => $p('medellin')],
            ],
        ];
    }

    /**
     * Data of the department of Ciencias Básicas (fictitious).
     *
     * @return array
     */
    private function department(): array {
        return ['name' => 'Ciencias Básicas', 'academicunitid' => $this->item(catalog_service::TYPE_ACADEMICUNIT, 'fcb')];
    }

    /**
     * Data of the Diplomado en Gestión Financiera (fictitious).
     *
     * @return array
     */
    private function continuing(): array {
        return [
            'name' => 'Diplomado en Gestión Financiera',
            'academicunitid' => $this->item(catalog_service::TYPE_ACADEMICUNIT, 'fca'),
            'adminplaceid' => $this->item(catalog_service::TYPE_PLACE, 'manizales'),
            'continuingcategoryid' => $this->item(catalog_service::TYPE_CONTINUINGCATEGORY, 'diplomado'),
            'description' => 'Programa de educación continua ficticio.',
        ];
    }

    /**
     * Asserts that a call is rejected by validation on a field.
     *
     * @param string $field Field expected among the errors.
     * @param callable $call Call.
     * @return validation_exception
     */
    private function assert_rejected(string $field, callable $call): validation_exception {
        try {
            $call();
        } catch (validation_exception $e) {
            $this->assertArrayHasKey($field, $e->errors);
            return $e;
        }
        $this->fail('Expected a validation error on ' . $field);
    }

    /**
     * A programme gets code 101, shows undergraduate and records the creation.
     *
     * Criterios: CA-PRO-01.1
     */
    public function test_programme_gets_code_and_undergraduate_level(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());

        $view = unit_service::describe($id);
        $this->assertSame('101', $view['unit']->code);
        $this->assertSame('program', $view['unit']->unittype);
        $this->assertSame('undergrad', $view['level']);
        $this->assertCount(2, $view['places']);
        $this->assertSame('unit_create', recorder::get_for_entity('unit', $id)[0]->action);
    }

    /**
     * The level follows the type of programme and has no field of its own.
     *
     * Criterios: CA-PRO-01.2
     */
    public function test_level_is_derived_from_the_type(): void {
        $data = $this->programme(['programtypeid' => $this->item(catalog_service::TYPE_PROGRAMTYPE, 'especializacion')]);
        $data['derivedlevel'] = 'undergrad';
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $data);

        $this->assertSame('postgrad', unit_service::describe($id)['level']);
        $this->assertObjectNotHasProperty('derivedlevel', unit_service::describe($id)['unit']);
    }

    /**
     * A SNIES already used by another programme is rejected.
     *
     * Criterios: CA-PRO-01.3
     */
    public function test_duplicate_snies_is_rejected(): void {
        unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $e = $this->assert_rejected('snies', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['name' => 'Otro programa'])
        ));
        $this->assertSame(get_string('error:sniesused', 'local_syllabus'), $e->errors['snies']);
    }

    /**
     * The correspondence modality-place is kept: virtual is not offered in Apartadó.
     *
     * Criterios: CA-PRO-01.4
     */
    public function test_modality_place_correspondence_is_recorded(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());

        $pairs = array_map(
            fn(array $offer): string => $offer['modality']->code . '@' . $offer['place']->code,
            unit_service::describe($id)['offers']
        );
        sort($pairs);
        $this->assertSame(['presencial@apartado', 'presencial@medellin', 'virtual@medellin'], $pairs);
    }

    /**
     * A virtual-only programme needs no physical place, but still needs its campus.
     *
     * Criterios: CA-PRO-01.5
     */
    public function test_virtual_only_programme_without_place(): void {
        $virtual = [['modalityid' => $this->item(catalog_service::TYPE_MODALITY, 'virtual'), 'placeid' => 0]];
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme(['offers' => $virtual]));
        $this->assertSame([], unit_service::describe($id)['places']);

        $this->assert_rejected('adminplaceid', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['snies' => '000001', 'offers' => $virtual, 'adminplaceid' => 0])
        ));
        $presential = [['modalityid' => $this->item(catalog_service::TYPE_MODALITY, 'presencial'), 'placeid' => 0]];
        $this->assert_rejected('offers', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['snies' => '000002', 'offers' => $presential])
        ));
    }

    /**
     * Only the curriculum manager creates units: the academic lead, the supervisor and the technical
     * administrator are denied, also through the service.
     *
     * Criterios: CA-PRO-01.6, CA-PRO-02.3, CA-PRO-16.6
     */
    public function test_only_the_curriculum_manager_creates_units(): void {
        global $DB;
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $pilot = $generator->create_pilot();
        $techadmin = $generator->create_techadmin();
        $data = [
            unit_service::TYPE_PROGRAM => $this->programme(['snies' => '000009']),
            unit_service::TYPE_DEPARTMENT => $this->department(),
            unit_service::TYPE_CONTINUING => $this->continuing(),
        ];
        $users = [$pilot['users']['laura'], $pilot['users']['andres'], $pilot['users']['marta'], $techadmin, get_admin()];
        $before = $DB->count_records('local_syllabus_unit');
        foreach ($users as $user) {
            foreach ($data as $type => $fields) {
                try {
                    unit_service::create((int) $user->id, $type, $fields);
                    $this->fail("{$user->username} created a $type");
                } catch (access_denied_exception $e) {
                    $this->assertInstanceOf(access_denied_exception::class, $e);
                }
            }
        }
        $this->assertSame($before, $DB->count_records('local_syllabus_unit'));
    }

    /**
     * An archived or unverified element cannot be chosen.
     *
     * Criterios: CA-PRO-01.7
     */
    public function test_archived_or_unverified_items_are_not_selectable(): void {
        global $DB;
        $dual = $this->item(catalog_service::TYPE_MODALITY, 'dual');
        $bogota = $this->item(catalog_service::TYPE_PLACE, 'bogota');
        $DB->set_field('local_syllabus_catalog_item', 'status', catalog_service::ARCHIVED, ['id' => $dual]);
        $DB->set_field('local_syllabus_catalog_item', 'verification', catalog_service::UNVERIFIED, ['id' => $bogota]);

        $this->assertArrayNotHasKey($dual, catalog_service::selectable(catalog_service::TYPE_MODALITY));
        $this->assertArrayNotHasKey($bogota, catalog_service::selectable(catalog_service::TYPE_PLACE));
        $this->assert_rejected('offers', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['offers' => [[
                'modalityid' => $dual,
                'placeid' => $this->item(catalog_service::TYPE_PLACE, 'medellin'),
            ]]])
        ));
        $this->assert_rejected('adminplaceid', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['adminplaceid' => $bogota])
        ));
    }

    /**
     * Formal programme data sent for another type of unit is rejected by the server.
     *
     * @return array
     */
    public static function formal_data_provider(): array {
        return [
            'department with SNIES' => [unit_service::TYPE_DEPARTMENT, 'snies', '000123'],
            'department with programme type' => [unit_service::TYPE_DEPARTMENT, 'programtypeid', 'universitaria'],
            'department with offers' => [unit_service::TYPE_DEPARTMENT, 'offers', 'virtual'],
            'department with graduate profile' => [unit_service::TYPE_DEPARTMENT, 'graduateprofile', 'Perfil ficticio'],
            'continuing with SNIES' => [unit_service::TYPE_CONTINUING, 'snies', '000123'],
            'continuing with programme type' => [unit_service::TYPE_CONTINUING, 'programtypeid', 'maestria'],
            'continuing with offers' => [unit_service::TYPE_CONTINUING, 'offers', 'virtual'],
            'continuing with purpose' => [unit_service::TYPE_CONTINUING, 'purpose', 'Propósito ficticio'],
            'continuing with curricular document' => [unit_service::TYPE_CONTINUING, 'curriculardoc', 'Documento ficticio'],
        ];
    }

    /**
     * Formal programme data only for academic programmes.
     *
     * Criterios: CA-PRO-01.8, CA-PRO-16.2
     *
     * @dataProvider formal_data_provider
     * @param string $type Unit type.
     * @param string $field Field sent.
     * @param string $value Value or catalogue code.
     */
    #[DataProvider('formal_data_provider')]
    public function test_formal_data_is_rejected_for_other_unit_types(string $type, string $field, string $value): void {
        $data = $type === unit_service::TYPE_DEPARTMENT ? $this->department() : $this->continuing();
        $data[$field] = match ($field) {
            'programtypeid' => $this->item(catalog_service::TYPE_PROGRAMTYPE, $value),
            'offers' => [['modalityid' => $this->item(catalog_service::TYPE_MODALITY, $value), 'placeid' => 0]],
            default => $value,
        };
        $e = $this->assert_rejected($field, fn() => unit_service::create((int) $this->manager->id, $type, $data));
        $this->assertSame(get_string('error:programonly', 'local_syllabus'), $e->errors[$field]);
    }

    /**
     * One SNIES, one campus and the places of development shown apart.
     *
     * Criterios: CA-PRO-01.9
     */
    public function test_campus_and_places_are_separate(): void {
        $p = fn(string $code): int => $this->item(catalog_service::TYPE_PLACE, $code);
        $m = $this->item(catalog_service::TYPE_MODALITY, 'presencial');
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme([
            'offers' => [['modalityid' => $m, 'placeid' => $p('medellin')], ['modalityid' => $m, 'placeid' => $p('manizales')]],
        ]));

        $view = unit_service::describe($id);
        $this->assertSame('medellin', $view['adminplace']->code);
        $this->assertEqualsCanonicalizing(['medellin', 'manizales'], array_map(fn($place) => $place->code, $view['places']));
        $this->assertSame('000000', $view['unit']->snies);
        $this->assert_rejected('adminplaceid', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['snies' => '000003', 'adminplaceid' => $this->item(catalog_service::TYPE_MODALITY, 'virtual')])
        ));
    }

    /**
     * A department gets its own code and no campus, SNIES nor modality.
     *
     * Criterios: CA-PRO-02.1, CA-PRO-02.5
     */
    public function test_department_without_formal_data(): void {
        unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $data = $this->department() + ['code' => '104'];
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_DEPARTMENT, $data);

        $view = unit_service::describe($id);
        $this->assertSame('104', $view['unit']->code);
        $this->assertSame('department', $view['unit']->unittype);
        $this->assertNull($view['unit']->snies);
        $this->assertNull($view['adminplace']);
        $this->assertSame([], $view['offers']);

        $e = $this->assert_rejected('adminplaceid', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_DEPARTMENT,
            $this->department() + ['adminplaceid' => $this->item(catalog_service::TYPE_PLACE, 'monteria')]
        ));
        $this->assertSame(get_string('error:departmentplace', 'local_syllabus'), $e->errors['adminplaceid']);
    }

    /**
     * A continuing programme is created with its own code, type and campus, without formal data.
     *
     * Criterios: CA-PRO-16.1, CA-PRO-16.7
     */
    public function test_continuing_programme(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_CONTINUING, $this->continuing());
        $view = unit_service::describe($id);
        $this->assertSame('continuing', $view['unit']->unittype);
        $this->assertSame('101', $view['unit']->code);
        $this->assertSame('manizales', $view['adminplace']->code);
        $this->assertSame('diplomado', $view['continuingcategory']->code);
        $this->assertNull($view['unit']->snies);
        $this->assertSame([], $view['offers']);

        $this->assert_rejected('adminplaceid', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_CONTINUING,
            ['adminplaceid' => 0] + $this->continuing()
        ));
    }

    /**
     * A hybrid modality must say which modalities it combines.
     *
     * Criterios: CA-PRO-07.8
     */
    public function test_hybrid_modality_records_its_components(): void {
        $m = fn(string $code): int => $this->item(catalog_service::TYPE_MODALITY, $code);
        $medellin = $this->item(catalog_service::TYPE_PLACE, 'medellin');
        $this->assert_rejected('offers', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['offers' => [['modalityid' => $m('hibrida'), 'placeid' => $medellin]]])
        ));

        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme([
            'offers' => [[
                'modalityid' => $m('hibrida'),
                'placeid' => $medellin,
                'components' => [$m('presencial'), $m('virtual')],
            ]],
        ]));
        $components = array_map(fn($item) => $item->code, unit_service::describe($id)['offers'][0]['components']);
        $this->assertEqualsCanonicalizing(['presencial', 'virtual'], $components);
    }

    /**
     * Changing the official name keeps the old and the new value in the history.
     *
     * Criterios: CA-PRO-04.1
     */
    public function test_name_change_is_recorded(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        unit_service::update((int) $this->manager->id, $id, $this->programme(['name' => 'Administración de Empresas Turísticas']));

        $this->assertSame('Administración de Empresas Turísticas', unit_service::describe($id)['unit']->name);
        $entries = recorder::get_for_entity('unit', $id);
        $last = end($entries);
        $this->assertSame('unit_update', $last->action);
        $this->assertSame(
            ['old' => 'Administración de Empresas', 'new' => 'Administración de Empresas Turísticas'],
            $last->details['changes']['name']
        );
    }

    /**
     * An element archived after being used keeps showing on the record, marked as archived, and the
     * unit can still be saved with it.
     *
     * Criterios: CA-PRO-04.2
     */
    public function test_archived_reference_is_kept(): void {
        global $DB;
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $apartado = $this->item(catalog_service::TYPE_PLACE, 'apartado');
        $DB->set_field('local_syllabus_catalog_item', 'status', catalog_service::ARCHIVED, ['id' => $apartado]);

        $places = unit_service::describe($id)['places'];
        $archived = array_values(array_filter($places, fn($place) => (int) $place->id === $apartado));
        $this->assertSame('Apartadó', $archived[0]->name);
        $this->assertEquals(catalog_service::ARCHIVED, $archived[0]->status);

        unit_service::update((int) $this->manager->id, $id, $this->programme(['name' => 'Administración de Empresas (ficticio)']));
        $this->assertCount(3, unit_service::describe($id)['offers']);
    }

    /**
     * The management state and the SNIES state are separate fields.
     *
     * Criterios: CA-PRO-04.3
     */
    public function test_management_state_is_not_the_snies_state(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $registrationid = unit_service::save_registration((int) $this->manager->id, $id, [
            'resolution' => '00000 (ficticia)',
            'resolutiondate' => '2024-05-20',
            'startdate' => '2024-06-01',
            'expirydate' => '2031-05-31',
            'sniesstatus' => 'active',
        ]);
        unit_service::archive((int) $this->manager->id, $id);

        $view = unit_service::describe($id);
        $this->assertEquals(unit_service::ARCHIVED, $view['unit']->status);
        $this->assertSame('active', $view['registrations'][0]->sniesstatus);
        $this->assertEquals($registrationid, $view['registrations'][0]->id);
    }

    /**
     * The academic lead cannot edit the unit; nobody edits an archived unit until it is reactivated.
     *
     * Criterios: CA-PRO-04.4, CA-PRO-04.5
     */
    public function test_lead_and_archived_unit_cannot_be_edited(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $lead = $this->getDataGenerator()->create_user();
        $generator->create_assignment(['userid' => $lead->id, 'role' => 'responsible', 'unitid' => $id]);

        try {
            unit_service::update((int) $lead->id, $id, $this->programme(['name' => 'Cambio no permitido']));
            $this->fail('The academic lead edited the unit');
        } catch (access_denied_exception $e) {
            $this->assertSame('Administración de Empresas', unit_service::describe($id)['unit']->name);
        }

        unit_service::archive((int) $this->manager->id, $id);
        $this->expectException(access_denied_exception::class);
        unit_service::update((int) $this->manager->id, $id, $this->programme(['name' => 'Cambio no permitido']));
    }

    /**
     * Correcting a SNIES needs a reason and is recorded with it.
     */
    public function test_snies_correction_needs_a_reason(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $this->assert_rejected('reason', fn() => unit_service::update(
            (int) $this->manager->id,
            $id,
            $this->programme(['snies' => '000010'])
        ));
        $data = $this->programme(['snies' => '000010', 'reason' => 'Error de digitación']);
        unit_service::update((int) $this->manager->id, $id, $data);
        $entries = recorder::get_for_entity('unit', $id);
        $this->assertSame('Error de digitación', end($entries)->details['reason']);
    }

    /**
     * The code of a unit is permanent.
     */
    public function test_code_cannot_change(): void {
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_DEPARTMENT, $this->department());
        $this->expectException(\moodle_exception::class);
        unit_service::update((int) $this->manager->id, $id, $this->department() + ['code' => '150']);
    }

    /**
     * The list of units shows each person only the units they may consult; the institutional capacity sees all.
     */
    public function test_visible_units_follow_the_permission(): void {
        $pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $codes = fn(string $name): array => array_values(array_map(
            fn(\stdClass $unit): string => $unit->code,
            unit_service::visible_units((int) $pilot['users'][$name]->id)
        ));

        $this->assertSame(['101', '104'], $codes('sofia'));
        $this->assertSame(['101'], $codes('laura'));
        $this->assertSame(['104'], $codes('marta'));
        // A syllabus collaborator works on a subject, not on the unit record.
        $this->assertSame([], $codes('carlos'));
        $this->assertCount(1, unit_service::visible_units((int) $pilot['users']['sofia']->id, 1));
    }

    /**
     * Two simultaneous registrations of the same SNIES: the one that gets the lock second is rejected (D-022).
     */
    public function test_snies_is_checked_again_under_the_lock(): void {
        global $CFG, $DB;
        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        \local_syllabus\tests\waiting_lock_factory::$whilewaiting = fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme()
        );
        try {
            $this->assert_rejected('snies', fn() => unit_service::create(
                (int) $this->manager->id,
                unit_service::TYPE_PROGRAM,
                $this->programme(['name' => 'Otro programa (ficticio)'])
            ));
        } finally {
            $CFG->lock_factory = $previous;
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = null;
        }
        $this->assertSame(1, $DB->count_records('local_syllabus_unit'));
    }

    /**
     * A hybrid modality combines a virtual component with another one.
     *
     * Criterios: CA-PRO-07.8
     */
    public function test_hybrid_modality_needs_a_virtual_component(): void {
        $m = fn(string $code): int => $this->item(catalog_service::TYPE_MODALITY, $code);
        $medellin = $this->item(catalog_service::TYPE_PLACE, 'medellin');
        $this->assert_rejected('offers', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['offers' => [[
                'modalityid' => $m('hibrida'),
                'placeid' => $medellin,
                'components' => [$m('presencial'), $m('distancia')],
            ]]])
        ));
    }

    /**
     * The number of offers is bounded on the server (Codex review, finding 5).
     */
    public function test_number_of_offers_is_bounded(): void {
        $offer = ['modalityid' => $this->item(catalog_service::TYPE_MODALITY, 'presencial'), 'placeid' => 0];
        $offers = [];
        for ($i = 0; $i <= unit_service::MAX_OFFERS; $i++) {
            $offers[] = $offer;
        }
        $this->assert_rejected('offers', fn() => unit_service::create(
            (int) $this->manager->id,
            unit_service::TYPE_PROGRAM,
            $this->programme(['offers' => $offers])
        ));
    }

    /**
     * An archived element stays where it already was; it cannot be chosen for another field or another offer.
     *
     * Criterios: CA-PRO-01.7, CA-PRO-04.2
     */
    public function test_archived_element_is_kept_only_where_it_was(): void {
        global $DB;
        $m = fn(string $code): int => $this->item(catalog_service::TYPE_MODALITY, $code);
        $apartado = $this->item(catalog_service::TYPE_PLACE, 'apartado');
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        $DB->set_field('local_syllabus_catalog_item', 'status', catalog_service::ARCHIVED, ['id' => $apartado]);

        // The offer that had it keeps it.
        unit_service::update((int) $this->manager->id, $id, $this->programme(['name' => 'Administración de Empresas (ficticio)']));
        // It cannot become the administrative campus.
        $this->assert_rejected('adminplaceid', fn() => unit_service::update(
            (int) $this->manager->id,
            $id,
            $this->programme(['adminplaceid' => $apartado])
        ));
        // Nor the place of a new offer.
        $offers = $this->programme()['offers'];
        $offers[] = ['modalityid' => $m('virtual'), 'placeid' => $apartado];
        $this->assert_rejected('offers', fn() => unit_service::update(
            (int) $this->manager->id,
            $id,
            $this->programme(['offers' => $offers])
        ));
    }

    /**
     * A stale form does not restore a SNIES that someone corrected meanwhile (Codex review, finding 2).
     *
     * Criterios: CA-PRO-04.5
     */
    public function test_stale_snies_is_not_restored_silently(): void {
        global $DB;
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        // Another manager corrects the SNIES while this form is open.
        $DB->set_field('local_syllabus_unit', 'snies', '111111', ['id' => $id]);

        $this->assert_rejected('reason', fn() => unit_service::update(
            (int) $this->manager->id,
            $id,
            $this->programme(['name' => 'Administración de Empresas (ficticio)'])
        ));
        $this->assertSame('111111', $DB->get_field('local_syllabus_unit', 'snies', ['id' => $id]));
    }

    /**
     * Archiving needs the lock that every write of units and catalogues takes: without it, nothing changes.
     */
    public function test_archiving_needs_the_write_lock(): void {
        global $CFG, $DB;
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        require_once(__DIR__ . '/../../fixtures/busy_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\busy_lock_factory';
        try {
            unit_service::archive((int) $this->manager->id, $id);
            $this->fail('The unit was archived without the lock');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:codebusy', $e->errorcode);
        } finally {
            $CFG->lock_factory = $previous;
        }
        $this->assertEquals(unit_service::ACTIVE, $DB->get_field('local_syllabus_unit', 'status', ['id' => $id]));
    }

    /**
     * A registration id that does not belong to the unit is denied like any missing record, and recorded.
     *
     * Criterios: CA-GEN-02.4
     */
    public function test_missing_registration_is_denied_and_recorded(): void {
        global $DB;
        $id = unit_service::create((int) $this->manager->id, unit_service::TYPE_PROGRAM, $this->programme());
        try {
            unit_service::save_registration((int) $this->manager->id, $id, [], 987654);
            $this->fail('A missing registration was accepted');
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            $this->assertInstanceOf(\local_syllabus\local\access\access_denied_exception::class, $e);
        }
        $denied = $DB->get_records('local_syllabus_history', ['action' => 'access_denied', 'actorid' => $this->manager->id]);
        $this->assertCount(1, $denied);
        $this->assertStringContainsString('notfound', (string) reset($denied)->details);
    }
}
