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
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(catalog_service::class)]
/**
 * Tests of the verification of catalogues against their source document (HU-PRO-08, D-023).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\catalog\catalog_service
 */
final class catalog_verification_test extends \advanced_testcase {
    /** @var int Technical administrator. */
    private int $techadmin;

    /** @var int Curriculum manager. */
    private int $manager;

    /**
     * Prepares a technical administrator and a curriculum manager.
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $this->techadmin = (int) $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_techadmin()->id;
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id);
        $this->manager = (int) $user->id;
    }

    /**
     * The curriculum manager verifies a RAI with its source: it becomes selectable and the history says who and when.
     *
     * Criterios: CA-PRO-08.1
     */
    public function test_verified_rai_becomes_selectable(): void {
        $clock = $this->mock_clock_with_frozen((new \DateTimeImmutable('2026-12-01 09:30:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $id = catalog_service::create_rai($this->techadmin, 'RAI-01', 'Pensamiento crítico (ficticio).', 'Acuerdo ficticio 01');
        $revid = (int) catalog_service::rai_revisions($id)[0]->id;

        catalog_service::verify_rai($this->manager, $revid);

        $this->assertArrayHasKey($revid, catalog_service::selectable_rai());
        $entries = recorder::get_for_entity(catalog_service::ENTITY_RAI, $revid);
        $last = end($entries);
        $this->assertSame('rai_verify', $last->action);
        $this->assertEquals($this->manager, $last->actorid);
        $this->assertEquals($clock->time(), $last->timecreated);

        // The same rule for the simple catalogues (QN-PRO-4).
        $itemid = catalog_service::create_item($this->techadmin, catalog_service::TYPE_ACADEMICUNIT, [
            'code' => 'fca', 'name' => 'Facultad de Ciencias Administrativas (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        $this->assertArrayNotHasKey($itemid, catalog_service::selectable(catalog_service::TYPE_ACADEMICUNIT));
        catalog_service::verify_item($this->manager, $itemid);
        $this->assertArrayHasKey($itemid, catalog_service::selectable(catalog_service::TYPE_ACADEMICUNIT));
        $this->assertEquals($this->manager, catalog_service::get_item($itemid)->verifiedby);
    }

    /**
     * An element without source document cannot be verified.
     *
     * Criterios: CA-PRO-08.2
     */
    public function test_element_without_source_cannot_be_verified(): void {
        $medellin = null;
        foreach (catalog_service::list_items(catalog_service::TYPE_PLACE) as $item) {
            $medellin = $item->code === 'medellin' ? $item : $medellin;
        }
        $this->assertNull($medellin->sourcedoc);
        try {
            catalog_service::verify_item($this->manager, (int) $medellin->id);
            $this->fail('An element without source was verified');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:verifynosource', $e->errorcode);
        }
        $this->assertEquals(catalog_service::UNVERIFIED, catalog_service::get_item((int) $medellin->id)->verification);
    }

    /**
     * Whoever loaded an element cannot verify it, not even holding both capabilities.
     *
     * Criterios: CA-PRO-08.3
     */
    public function test_loader_cannot_verify(): void {
        global $DB;
        $itemid = catalog_service::create_item($this->techadmin, catalog_service::TYPE_ACADEMICUNIT, [
            'code' => 'fcb', 'name' => 'Facultad de Ciencias Básicas e Ingeniería (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        try {
            catalog_service::verify_item($this->techadmin, $itemid);
            $this->fail('The technical administrator verified');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }

        // A person with both roles loads and then tries to verify their own element.
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $this->techadmin);
        $own = catalog_service::create_item($this->techadmin, catalog_service::TYPE_ACADEMICUNIT, [
            'code' => 'fed', 'name' => 'Facultad de Educación (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        try {
            catalog_service::verify_item($this->techadmin, $own);
            $this->fail('The loader verified their own element');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:verifyownitem', $e->errorcode);
        }
        $this->assertEquals(catalog_service::UNVERIFIED, catalog_service::get_item($own)->verification);

        // Someone else corrects it afterwards: whoever loaded it still cannot verify it.
        $other = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_techadmin([
            'username' => 'otro_tecnico',
            'email' => 'otro_tecnico@example.com',
        ]);
        catalog_service::update_item((int) $other->id, $own, [
            'code' => 'fed', 'name' => 'Facultad de Educación (ficticia, corregida)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        try {
            catalog_service::verify_item($this->techadmin, $own);
            $this->fail('The loader verified an element corrected by someone else');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:verifyownitem', $e->errorcode);
        }
    }

    /**
     * A correction made while the curriculum manager was reviewing the element is not verified unseen.
     */
    public function test_changed_element_is_not_verified_unseen(): void {
        $itemid = catalog_service::create_item($this->techadmin, catalog_service::TYPE_ACADEMICUNIT, [
            'code' => 'fcs', 'name' => 'Facultad de Ciencias Sociales (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        $seen = catalog_service::content_token(catalog_service::get_item($itemid));
        catalog_service::update_item($this->techadmin, $itemid, [
            'code' => 'fcs', 'name' => 'Facultad de Ciencias Sociales y Humanas (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        try {
            catalog_service::verify_item($this->manager, $itemid, $seen);
            $this->fail('A changed element was verified');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:catalogchanged', $e->errorcode);
        }
        $this->assertEquals(catalog_service::UNVERIFIED, catalog_service::get_item($itemid)->verification);

        catalog_service::verify_item($this->manager, $itemid, catalog_service::content_token(catalog_service::get_item($itemid)));
        $this->assertEquals(catalog_service::VERIFIED, catalog_service::get_item($itemid)->verification);
    }

    /**
     * A returned element shows the observation to the technical administrator and stays unverified.
     *
     * Criterios: CA-PRO-08.4
     */
    public function test_returned_element_keeps_the_observation(): void {
        $itemid = catalog_service::create_item($this->techadmin, catalog_service::TYPE_EVALSTRATEGY, [
            'code' => 'proyecto', 'name' => 'Proyecto integrador', 'sourcedoc' => 'Lineamiento ficticio',
        ]);
        try {
            catalog_service::return_item($this->manager, $itemid, ' ');
            $this->fail('Returned without observation');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('note', $e->errors);
        }
        catalog_service::return_item($this->manager, $itemid, 'El lineamiento citado no incluye esta estrategia.');

        $item = catalog_service::get_item($itemid);
        $this->assertEquals(catalog_service::RETURNED, $item->verification);
        $this->assertSame('El lineamiento citado no incluye esta estrategia.', $item->verificationnote);
        $this->assertArrayNotHasKey($itemid, catalog_service::selectable(catalog_service::TYPE_EVALSTRATEGY));

        // The correction clears the observation and waits for a new verification.
        catalog_service::update_item($this->techadmin, $itemid, [
            'code' => 'proyecto', 'name' => 'Proyecto integrador', 'sourcedoc' => 'Lineamiento ficticio, anexo 2',
        ]);
        $item = catalog_service::get_item($itemid);
        $this->assertEquals(catalog_service::UNVERIFIED, $item->verification);
        $this->assertNull($item->verificationnote);
    }

    /**
     * A verified revision 2 of a RAI becomes current and supersedes revision 1.
     */
    public function test_new_revision_becomes_current_once_verified(): void {
        global $DB;
        $id = catalog_service::create_rai($this->techadmin, 'RAI-02', 'Texto 1 (ficticio).', 'Acuerdo ficticio');
        $rev1 = (int) catalog_service::rai_revisions($id)[0]->id;
        catalog_service::verify_rai($this->manager, $rev1);
        $rev2 = catalog_service::revise_rai($this->techadmin, $id, 'Texto 2 (ficticio).', 'Acuerdo ficticio');

        $this->assertEquals($rev1, $DB->get_field('local_syllabus_outcome', 'currentrevid', ['id' => $id]));
        catalog_service::verify_rai($this->manager, $rev2);
        $this->assertEquals($rev2, $DB->get_field('local_syllabus_outcome', 'currentrevid', ['id' => $id]));
        $this->assertSame('superseded', $DB->get_field('local_syllabus_outcome_rev', 'status', ['id' => $rev1]));
        $this->assertSame('Texto 1 (ficticio).', $DB->get_field('local_syllabus_outcome_rev', 'description', ['id' => $rev1]));
    }

    /**
     * A correction that is committed while the verification waits for the lock is not verified unseen (finding 1).
     */
    public function test_correction_during_the_wait_is_not_verified(): void {
        global $CFG;
        $itemid = catalog_service::create_item($this->techadmin, catalog_service::TYPE_ACADEMICUNIT, [
            'code' => 'fct', 'name' => 'Facultad de Ciencias Técnicas (ficticia)', 'sourcedoc' => 'Acuerdo ficticio',
        ]);
        $seen = catalog_service::content_token(catalog_service::get_item($itemid));
        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        \local_syllabus\tests\waiting_lock_factory::$whilewaiting = fn() => catalog_service::update_item(
            $this->techadmin,
            $itemid,
            ['code' => 'fct', 'name' => 'Facultad de Ciencias Técnicas (ficticia, corregida)', 'sourcedoc' => 'Acuerdo ficticio']
        );
        try {
            catalog_service::verify_item($this->manager, $itemid, $seen);
            $this->fail('A correction made during the wait was verified');
        } catch (\moodle_exception $e) {
            $this->assertSame('error:catalogchanged', $e->errorcode);
        } finally {
            $CFG->lock_factory = $previous;
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = null;
        }
        $this->assertEquals(catalog_service::UNVERIFIED, catalog_service::get_item($itemid)->verification);
    }
}
