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
use local_syllabus\local\access\policy;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\validator;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(catalog_service::class)]
/**
 * Institutional catalogue of evaluation strategies (HU-EVA-02): stable key, source, verification and retirement.
 *
 * Fictitious strategies EST-01 to EST-03 (D-005). The clock is frozen on 2026-12-10 12:00:00 America/Bogota.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\catalog\catalog_service
 */
final class strategy_catalog_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var int Technical administrator. */
    private int $techadmin;

    /**
     * Creates the pilot and a technical administrator.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2026-12-10 12:00:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->pilot = $generator->create_pilot();
        $this->techadmin = (int) $generator->create_techadmin()->id;
    }

    /**
     * Data of a strategy.
     *
     * @param array $override Fields to change.
     * @return array
     */
    private function data(array $override = []): array {
        return $override + [
            'code' => 'est-01',
            'name' => 'Estudio de caso (ficticio)',
            'description' => 'Análisis de un caso real o simulado.',
            'sourcedoc' => 'Lineamientos de evaluación ficticios, 2026',
        ];
    }

    /**
     * Asserts that a call is rejected by validation with a message for a field.
     *
     * @param string $field Field.
     * @param callable $call Call.
     */
    private function assert_rejected(string $field, callable $call): void {
        try {
            $call();
            $this->fail('Expected a validation_exception on ' . $field);
        } catch (validation_exception $e) {
            $this->assertArrayHasKey($field, $e->errors, implode(' | ', $e->errors));
        }
    }

    /**
     * The technical administrator creates a strategy with its source; the code is unique and stable and the source is
     * required.
     *
     * Criterios: CA-EVA-02.1, CA-EVA-02.2, CA-EVA-02.3
     */
    public function test_strategy_has_a_stable_key_and_source(): void {
        $id = catalog_service::create_item($this->techadmin, catalog_service::TYPE_EVALSTRATEGY, $this->data());
        $item = catalog_service::get_item($id);
        $this->assertSame(
            ['est-01', 'Estudio de caso (ficticio)', 'Lineamientos de evaluación ficticios, 2026'],
            [$item->code, $item->name, $item->sourcedoc]
        );
        $this->assertSame($this->techadmin, (int) $item->usermodified);
        $this->assertGreaterThan(0, (int) $item->timecreated);

        $this->assert_rejected('code', fn() => catalog_service::create_item(
            $this->techadmin,
            catalog_service::TYPE_EVALSTRATEGY,
            $this->data(['name' => 'Otro'])
        ));
        $this->assert_rejected(
            'code',
            fn() => catalog_service::update_item($this->techadmin, $id, $this->data(['code' => 'est-99']))
        );
        $this->assert_rejected('sourcedoc', fn() => catalog_service::create_item(
            $this->techadmin,
            catalog_service::TYPE_EVALSTRATEGY,
            $this->data(['code' => 'est-02', 'sourcedoc' => ''])
        ));
        // The name can still be corrected while the strategy is not in use.
        catalog_service::update_item($this->techadmin, $id, $this->data(['name' => 'Estudio de casos (ficticio)']));
        $this->assertSame('est-01', catalog_service::get_item($id)->code);
    }

    /**
     * The curriculum manager verifies the strategy: who, when and against which document are recorded.
     *
     * Criterios: CA-EVA-02.4
     */
    public function test_manager_verifies_the_strategy(): void {
        $id = catalog_service::create_item($this->techadmin, catalog_service::TYPE_EVALSTRATEGY, $this->data());
        $sofia = (int) $this->pilot['users']['sofia']->id;
        catalog_service::verify_item($sofia, $id);
        $item = catalog_service::get_item($id);
        $this->assertSame(catalog_service::VERIFIED, (int) $item->verification);
        $this->assertSame($sofia, (int) $item->verifiedby);
        $this->assertGreaterThan(0, (int) $item->timeverified);
        $this->assertSame('Lineamientos de evaluación ficticios, 2026', $item->sourcedoc);
    }

    /**
     * A retired strategy stays in the revisions that use it, with its name, and leaves the selector.
     *
     * Criterios: CA-EVA-02.5
     */
    public function test_retired_strategy_is_kept_where_used(): void {
        global $DB;
        $id = catalog_service::create_item($this->techadmin, catalog_service::TYPE_EVALSTRATEGY, $this->data(['code' => 'est-03',
            'name' => 'Prueba escrita (ficticio)']));
        catalog_service::verify_item((int) $this->pilot['users']['sofia']->id, $id);
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $itemid = item_service::add(
            (int) $this->pilot['users']['laura']->id,
            $revid,
            item_service::STRATEGY,
            ['catalogitemid' => $id]
        );
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'current', ['id' => $revid]);
        catalog_service::archive_item($this->techadmin, $id);
        $strategy = $DB->get_record('local_syllabus_syllabus_item', ['id' => $itemid]);
        $this->assertSame('est-03 · Prueba escrita (ficticio)', validator::strategy_name($strategy));
        $this->assertArrayNotHasKey($id, catalog_service::selectable(catalog_service::TYPE_EVALSTRATEGY));
        $this->assertArrayHasKey($id, catalog_service::selectable(catalog_service::TYPE_EVALSTRATEGY, [$id]));
    }

    /**
     * Neither the academic lead nor a syllabus collaborator manages the catalogue; the technical administrator does not
     * verify.
     *
     * Criterios: CA-EVA-02.6
     */
    public function test_catalogue_permissions(): void {
        $id = catalog_service::create_item($this->techadmin, catalog_service::TYPE_EVALSTRATEGY, $this->data());
        $collab = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment(['userid' => $collab,
            'role' => policy::ROLE_SYLLABUSCOLLAB, 'unitid' => $this->pilot['units']['adm']->id,
            'subjectid' => $this->pilot['subjects']['10106']->id, 'startdate' => '2026-12-01', 'enddate' => '2026-12-15']);
        foreach ([(int) $this->pilot['users']['laura']->id, $collab] as $userid) {
            $calls = [
                fn() => catalog_service::create_item(
                    $userid,
                    catalog_service::TYPE_EVALSTRATEGY,
                    $this->data(['code' => 'est-05'])
                ),
                fn() => catalog_service::update_item($userid, $id, $this->data(['name' => 'Cambio'])),
                fn() => catalog_service::archive_item($userid, $id),
            ];
            foreach ($calls as $call) {
                try {
                    $call();
                    $this->fail('Expected a denial');
                } catch (access_denied_exception $e) {
                    $this->assertSame('Estudio de caso (ficticio)', catalog_service::get_item($id)->name);
                }
            }
        }
        $this->expectException(access_denied_exception::class);
        catalog_service::verify_item($this->techadmin, $id);
    }
}
