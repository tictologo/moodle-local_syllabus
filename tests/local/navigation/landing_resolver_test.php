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

namespace local_syllabus\local\navigation;

use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\unit_service;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(landing_resolver::class)]
/**
 * Entry to Syllabus by scope (HU-PRO-12, HU-GEN-11, HU-EQU-12).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\navigation\landing_resolver
 */
final class landing_resolver_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /**
     * Creates the pilot on 2027-03-10 12:00 Bogota, when Carlos and Julián are active.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-03-10 12:00:00', institutional_clock::timezone()))
            ->getTimestamp());
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Id of a pilot user.
     *
     * @param string $name Short name.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * Id of a pilot unit.
     *
     * @param string $key adm or cba.
     * @return int
     */
    private function unit(string $key): int {
        return (int) $this->pilot['units'][$key]->id;
    }

    /**
     * The curriculum manager sees Programmes with its actions even with a single programme registered.
     *
     * Criterios: CA-PRO-12.1
     */
    public function test_manager_sees_programmes_with_actions(): void {
        global $DB;
        $DB->delete_records('local_syllabus_unit', ['id' => $this->unit('cba')]);
        $entry = landing_resolver::resolve($this->user('sofia'));
        $this->assertTrue($entry['units']);
        $this->assertTrue($entry['manager']);
        $this->assertNull($entry['landing']);
        $target = target::unit($this->unit('adm'));
        foreach ([action::UNIT_MANAGE, action::ASSIGNMENT_MANAGE_INSTITUTIONAL] as $action) {
            $this->assertTrue(permission_service::check($this->user('sofia'), $action, $target)->allowed, $action);
        }
    }

    /**
     * The academic lead only of 101 works in its context: no Programmes, with the academic team and the referents.
     *
     * Criterios: CA-PRO-12.2, CA-GEN-11.1, CA-GEN-11.2
     */
    public function test_lead_of_one_programme_enters_its_context(): void {
        $entry = landing_resolver::resolve($this->user('laura'));
        $this->assertFalse($entry['units']);
        $this->assertSame($this->unit('adm'), $entry['landing']);
        $this->assertSame([$this->unit('adm')], array_keys($entry['contexts']));
        $context = $entry['contexts'][$this->unit('adm')];
        $this->assertSame([landing_resolver::REFERENTS, landing_resolver::TEAM, landing_resolver::APPROVALS], $context->header);
        $this->assertSame(landing_resolver::PLANS, $context->modules[0]);
        // Nothing of the unit 104 appears (CA-GEN-11.2).
        $this->assertArrayNotHasKey($this->unit('cba'), $entry['contexts']);
        $this->assertSame([], unit_service::visible_units($this->user('laura'), 0) === [] ? [] :
            array_diff(array_keys(unit_service::visible_units($this->user('laura'))), [$this->unit('adm')]));
    }

    /**
     * The academic lead only of the department 104 enters Common subjects, without referents.
     *
     * Criterios: CA-PRO-12.3
     */
    public function test_lead_of_one_department_enters_common_subjects(): void {
        $entry = landing_resolver::resolve($this->user('andres'));
        $this->assertSame($this->unit('cba'), $entry['landing']);
        $context = $entry['contexts'][$this->unit('cba')];
        $this->assertSame(landing_resolver::COMMONSUBJECTS, $context->modules[0]);
        $this->assertNotContains(landing_resolver::PLANS, $context->modules);
        $this->assertSame([landing_resolver::TEAM, landing_resolver::APPROVALS], $context->header);
    }

    /**
     * A supervisor of 101 and 104 sees Programmes with both units, without actions; direct calls are denied.
     *
     * Criterios: CA-PRO-12.4
     */
    public function test_supervisor_of_two_units_reads_programmes(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_assignment(['userid' => $this->user('marta'), 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->unit('adm'), 'startdate' => '2027-01-01', 'enddate' => '2027-03-31']);
        $entry = landing_resolver::resolve($this->user('marta'));
        $this->assertTrue($entry['units']);
        $this->assertFalse($entry['manager']);
        $this->assertNull($entry['landing']);
        $this->assertEqualsCanonicalizing(
            [$this->unit('adm'), $this->unit('cba')],
            array_keys(unit_service::visible_units($this->user('marta')))
        );
        $target = target::unit($this->unit('adm'));
        foreach ([action::UNIT_MANAGE, action::UNIT_CREATE] as $action) {
            $decision = permission_service::check(
                $this->user('marta'),
                $action,
                $action === action::UNIT_CREATE ? target::new_unit('program') : $target
            );
            $this->assertSame(decision::REASON_CAPABILITY, $decision->reason, $action);
        }

        // When the second assignment ends, the rule of a single unit applies on the next entry (E1).
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-04-01 08:00:00', institutional_clock::timezone()))
            ->getTimestamp());
        $entry = landing_resolver::resolve($this->user('marta'));
        $this->assertFalse($entry['units']);
        $this->assertSame($this->unit('cba'), $entry['landing']);
    }

    /**
     * A syllabus collaborator sees neither the institutional list of units nor the units page, only their context.
     *
     * Criterios: CA-PRO-12.5, CA-EQU-12.3
     */
    public function test_syllabus_collaborator_enters_by_assignment(): void {
        $entry = landing_resolver::resolve($this->user('carlos'));
        $this->assertFalse($entry['units']);
        $this->assertNull($entry['landing']);
        $this->assertSame([], unit_service::visible_units($this->user('carlos')));
        $context = $entry['contexts'][$this->unit('cba')];
        $this->assertSame([landing_resolver::SYLLABI], $context->modules);
        $this->assertSame([], $context->header);
        $this->assertFalse($context->fullscope);
        $this->assertFalse(permission_service::check(
            $this->user('carlos'),
            action::UNIT_VIEW,
            target::unit($this->unit('cba'))
        )->allowed);
    }

    /**
     * The inputs collaborator sees Academic inputs and the consultation of Syllabi, without the academic team,
     * Programmes or Tracking.
     *
     * Criterios: CA-EQU-12.2
     */
    public function test_inputs_collaborator_sees_inputs_and_syllabi(): void {
        $entry = landing_resolver::resolve($this->user('julian'));
        $this->assertFalse($entry['units']);
        $context = $entry['contexts'][$this->unit('cba')];
        $this->assertSame([landing_resolver::SYLLABI, landing_resolver::INPUTS], $context->modules);
        $this->assertNotContains(landing_resolver::TRACKING, $context->modules);
        $this->assertNotContains(landing_resolver::TEAM, $context->header);
    }

    /**
     * Without a current assignment the user has no units and no records; ended assignments do not count.
     *
     * Criterios: CA-GEN-11.3
     */
    public function test_user_without_assignment_has_no_units(): void {
        $nobody = $this->getDataGenerator()->create_user();
        $entry = landing_resolver::resolve((int) $nobody->id);
        $this->assertSame([], $entry['contexts']);
        $this->assertFalse($entry['units']);
        $this->assertNull($entry['landing']);

        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-07-01 00:00:00', institutional_clock::timezone()))
            ->getTimestamp());
        $this->assertSame([], landing_resolver::contexts($this->user('julian')));
    }

    /**
     * The names of the modules in Spanish are the ones of RN-GEN-15 and the glossary; the root of the units is
     * «Programas y departamentos» (D-093 h).
     *
     * Criterios: CA-GEN-11.4
     */
    public function test_module_names_follow_the_glossary(): void {
        global $CFG;
        $string = [];
        include($CFG->dirroot . '/local/syllabus/lang/es/local_syllabus.php');
        $expected = [
            'units' => 'Programas y departamentos',
            'nav:plans' => 'Planes de estudio',
            'nav:syllabi' => 'Cartas descriptivas',
            'nav:inputs' => 'Insumos académicos',
            'nav:requests' => 'Solicitudes de virtualización',
            'nav:tracking' => 'Seguimiento',
            'nav:team' => 'Equipo académico',
            'team' => 'Equipo académico',
            'nav:approvals' => 'Aprobaciones',
            'nav:commonsubjects' => 'Asignaturas comunes',
        ];
        foreach ($expected as $key => $name) {
            $this->assertSame($name, $string[$key], $key);
        }
    }
}
