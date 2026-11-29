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
 * Tests of the capability definitions (docs/diseno/capabilities.md, section 2).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class access_test extends \advanced_testcase {
    /** @var string[] Capabilities granted to every authenticated user: they only open the door. */
    private const USER_CAPABILITIES = [
        'local/syllabus:view',
        'local/syllabus:lead',
        'local/syllabus:contribute',
        'local/syllabus:supervise',
    ];

    /** @var string[] Capabilities granted to the manager archetype. */
    private const MANAGER_CAPABILITIES = [
        'local/syllabus:manageunits',
    ];

    /** @var string[] Capabilities without a default archetype (managecatalogs: D-070). */
    private const UNGRANTED_CAPABILITIES = [
        'local/syllabus:managecatalogs',
        'local/syllabus:receive',
        'local/syllabus:grantexception',
        'local/syllabus:viewindicators',
        'local/syllabus:simulatetracking',
        'local/syllabus:adoptpackage',
        'local/syllabus:readadmitted',
    ];

    /**
     * The twelve capabilities exist in the system context.
     */
    public function test_capabilities_are_defined(): void {
        $all = array_merge(self::USER_CAPABILITIES, self::MANAGER_CAPABILITIES, self::UNGRANTED_CAPABILITIES);
        $this->assertCount(12, $all);
        foreach ($all as $capability) {
            $info = get_capability_info($capability);
            $this->assertNotEmpty($info, $capability);
            $this->assertEquals(CONTEXT_SYSTEM, $info->contextlevel, $capability);
            $this->assertNotEmpty(get_capability_string($capability));
        }
    }

    /**
     * Default grants follow the design: any user enters, but nobody gets operational capabilities by default.
     */
    public function test_default_grants(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();

        foreach (self::USER_CAPABILITIES as $capability) {
            $this->assertTrue(has_capability($capability, $context, $user, false), $capability);
        }
        foreach (array_merge(self::MANAGER_CAPABILITIES, self::UNGRANTED_CAPABILITIES) as $capability) {
            $this->assertFalse(has_capability($capability, $context, $user, false), $capability);
        }
    }

    /**
     * The site administrator gets no operational capability unless it is granted (ADR-003, T-02).
     */
    public function test_site_admin_without_doanything(): void {
        $this->resetAfterTest();
        $admin = get_admin();
        $context = \context_system::instance();

        foreach (self::UNGRANTED_CAPABILITIES as $capability) {
            $this->assertTrue(has_capability($capability, $context, $admin), $capability);
            $this->assertFalse(has_capability($capability, $context, $admin, false), $capability);
        }
    }

    /**
     * A manager gets the institutional capabilities in the system context.
     */
    public function test_manager_archetype(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $context = \context_system::instance();
        $managerrole = $this->get_role_id('manager');
        role_assign($managerrole, $user->id, $context->id);

        foreach (self::MANAGER_CAPABILITIES as $capability) {
            $this->assertTrue(has_capability($capability, $context, $user, false), $capability);
        }
        $this->assertFalse(has_capability('local/syllabus:receive', $context, $user, false));
        $this->assertFalse(has_capability('local/syllabus:managecatalogs', $context, $user, false));
    }

    /**
     * Id of a standard role.
     *
     * @param string $shortname Role short name.
     * @return int
     */
    private function get_role_id(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }
}
