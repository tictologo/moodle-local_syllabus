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

use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/upgradelib.php');
require_once($CFG->dirroot . '/local/syllabus/db/upgradelib.php');

#[\PHPUnit\Framework\Attributes\CoversFunction('local_syllabus_remove_inherited_managecatalogs')]
/**
 * Tests of the upgrade from 0.1.1: the manager archetype loses the inherited managecatalogs (D-070).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     ::local_syllabus_remove_inherited_managecatalogs
 */
final class upgradelib_test extends \advanced_testcase {
    /** @var string Capability withdrawn from the manager archetype. */
    private const CAPABILITY = 'local/syllabus:managecatalogs';

    /** @var int Moment of the simulated installation of 0.1.1. */
    private const INSTALLED = 1764374400;

    /**
     * Rebuilds the state of a site installed with 0.1.1: install log and the grant that the archetype gave.
     *
     * @param bool $withlog Whether the upgrade log still holds the installation.
     * @return int Id of the manager role.
     */
    private function site_installed_with_0_1_1(bool $withlog = true): int {
        global $DB;
        $DB->delete_records('upgrade_log', ['plugin' => 'local_syllabus']);
        if ($withlog) {
            foreach (['Starting plugin installation' => 0, 'Plugin installed' => 5] as $info => $offset) {
                $DB->insert_record('upgrade_log', (object) [
                    'type' => UPGRADE_LOG_NORMAL,
                    'plugin' => 'local_syllabus',
                    'version' => '2026112900',
                    'info' => $info,
                    'userid' => 0,
                    'timemodified' => self::INSTALLED + $offset,
                ]);
            }
        }
        $managerid = (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
        $this->grant($managerid, self::INSTALLED + 2);
        return $managerid;
    }

    /**
     * Grants the capability to a role in the system context, written at a given moment.
     *
     * @param int $roleid Role.
     * @param int $time Moment of the grant.
     */
    private function grant(int $roleid, int $time): void {
        global $DB;
        $context = \context_system::instance();
        assign_capability(self::CAPABILITY, CAP_ALLOW, $roleid, $context->id, true);
        $DB->set_field('role_capabilities', 'timemodified', $time, [
            'roleid' => $roleid,
            'contextid' => $context->id,
            'capability' => self::CAPABILITY,
        ]);
        $context->mark_dirty();
    }

    /**
     * Whether a user may manage catalogues, through the single evaluator.
     *
     * @param int $userid User.
     * @return bool
     */
    private function manages_catalogues(int $userid): bool {
        accesslib_clear_all_caches_for_unit_testing();
        return permission_service::check($userid, action::CATALOG_MANAGE, new target('catalog_item', 0, 0, ''))->allowed;
    }

    /**
     * The inherited grant goes; explicit grants of technical roles and the site administrator stay.
     */
    public function test_upgrade_from_0_1_1(): void {
        $this->resetAfterTest();
        $generator = $this->getDataGenerator();
        $context = \context_system::instance();
        $managerid = $this->site_installed_with_0_1_1();

        // A technical administrator role created by the institution, granted on purpose.
        $technicalid = $generator->create_role(['shortname' => 'techadmin', 'archetype' => '']);
        $this->grant($technicalid, self::INSTALLED + DAYSECS);

        $manager = (int) $generator->create_user()->id;
        role_assign($managerid, $manager, $context->id);
        $technical = (int) $generator->create_user()->id;
        role_assign($technicalid, $technical, $context->id);
        $this->assertTrue($this->manages_catalogues($manager));

        $result = local_syllabus_remove_inherited_managecatalogs();

        $this->assertSame(['removed' => ['manager'], 'kept' => []], $result);
        $this->assertFalse($this->manages_catalogues($manager));
        $this->assertTrue($this->manages_catalogues($technical));
        $this->assertTrue($this->manages_catalogues((int) get_admin()->id));
        // The curriculum manager keeps the rest of the manager archetype.
        $this->assertTrue(has_capability('local/syllabus:manageunits', $context, $manager, false));

        // Running it again changes nothing.
        $this->assertSame(['removed' => [], 'kept' => []], local_syllabus_remove_inherited_managecatalogs());
    }

    /**
     * A grant to a manager-archetype role written after the installation may be deliberate: it is kept and reported.
     */
    public function test_later_grant_to_a_manager_role_is_kept(): void {
        $this->resetAfterTest();
        $this->site_installed_with_0_1_1();
        $copyid = $this->getDataGenerator()->create_role(['shortname' => 'managercopy', 'archetype' => 'manager']);
        $this->grant($copyid, self::INSTALLED + DAYSECS);

        $result = local_syllabus_remove_inherited_managecatalogs();

        $this->assertSame(['removed' => ['manager'], 'kept' => ['managercopy']], $result);
    }

    /**
     * Without the installation in the upgrade log nothing can be told apart, so nothing is removed.
     */
    public function test_without_install_log_nothing_is_removed(): void {
        $this->resetAfterTest();
        $managerid = $this->site_installed_with_0_1_1(false);

        $this->assertSame(['removed' => [], 'kept' => ['manager']], local_syllabus_remove_inherited_managecatalogs());
        $this->assertNotEmpty(get_capability_info(self::CAPABILITY));
        $this->assertSame(1, count(get_roles_with_capability(self::CAPABILITY, CAP_ALLOW, \context_system::instance())));
        $this->assertArrayHasKey($managerid, get_roles_with_capability(self::CAPABILITY, CAP_ALLOW, \context_system::instance()));
    }

    /**
     * The upgrade of S4 creates the referent revisions and the citation fields, and leaves the schema as installed.
     */
    public function test_upgrade_adds_referent_revisions(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $dbman->drop_table(new \xmldb_table('local_syllabus_referent_rev'));
        $link = new \xmldb_table('local_syllabus_outcome_link');
        foreach (['sourcedoc', 'usermodified'] as $name) {
            $field = new \xmldb_field($name);
            if ($name === 'usermodified') {
                $dbman->drop_key($link, new \xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']));
            }
            $dbman->drop_field($link, $field);
        }
        $this->assertFalse($dbman->table_exists('local_syllabus_referent_rev'));

        local_syllabus_add_referent_revisions();
        local_syllabus_add_referent_revisions();

        $this->assertTrue($dbman->table_exists('local_syllabus_referent_rev'));
        $this->assertTrue($dbman->field_exists('local_syllabus_outcome_link', 'sourcedoc'));
        $this->assertTrue($dbman->field_exists('local_syllabus_outcome_link', 'usermodified'));
        $file = new \xmldb_file(\core_component::get_component_directory('local_syllabus') . '/db/install.xml');
        $this->assertTrue($file->loadXMLStructure());
        $this->assertSame([], $dbman->check_database_schema($file->getStructure(), ['extratables' => false]));
    }

    /**
     * A correspondence recorded before 0.4.0 is kept as legacy without evidence, attributed to nobody.
     *
     * Criterios: CA-PRO-11.1
     */
    public function test_upgrade_keeps_existing_correspondences_as_legacy(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $link = new \xmldb_table('local_syllabus_outcome_link');
        $dbman->drop_key($link, new \xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']));
        foreach (['sourcedoc', 'usermodified'] as $name) {
            $dbman->drop_field($link, new \xmldb_field($name));
        }
        // A fictitious row of a 0.3 site: only the revisions and the date.
        $DB->insert_record('local_syllabus_outcome_link', (object) ['raprevid' => 901, 'rairevid' => 902, 'timecreated' => 1]);

        $this->assertSame(1, local_syllabus_add_referent_revisions());

        $row = $DB->get_record('local_syllabus_outcome_link', ['raprevid' => 901]);
        $this->assertNull($row->sourcedoc);
        $this->assertEquals(0, $row->usermodified);
    }

    /**
     * An upgrade interrupted after adding the approver field still creates its key when it runs again.
     */
    public function test_interrupted_upgrade_creates_the_key(): void {
        global $DB;
        $this->resetAfterTest();
        $dbman = $DB->get_manager();
        $link = new \xmldb_table('local_syllabus_outcome_link');
        $index = new \xmldb_index('usermodified', XMLDB_INDEX_NOTUNIQUE, ['usermodified']);
        $dbman->drop_key($link, new \xmldb_key('usermodified', XMLDB_KEY_FOREIGN, ['usermodified'], 'user', ['id']));
        $this->assertFalse($dbman->index_exists($link, $index));
        $this->assertTrue($dbman->field_exists($link, 'usermodified'));

        local_syllabus_add_referent_revisions();

        $this->assertTrue($dbman->index_exists($link, $index));
        $file = new \xmldb_file(\core_component::get_component_directory('local_syllabus') . '/db/install.xml');
        $this->assertTrue($file->loadXMLStructure());
        $this->assertSame([], $dbman->check_database_schema($file->getStructure(), ['extratables' => false]));
    }
}
