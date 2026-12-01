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

use PHPUnit\Framework\Attributes\CoversNothing;

#[CoversNothing]
/**
 * Tests of the fictitious data generator of the pilot (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @coversNothing
 */
final class generator_test extends \advanced_testcase {
    /**
     * The pilot holds Administración de Empresas (101) and Ciencias Básicas (104) with coherent subjects.
     */
    public function test_pilot_case(): void {
        global $DB;
        $this->resetAfterTest();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $pilot = $generator->create_pilot();

        $this->assertSame('program', $pilot['units']['adm']->unittype);
        $this->assertSame('101', $pilot['units']['adm']->code);
        $this->assertSame('department', $pilot['units']['cba']->unittype);
        $this->assertSame('104', $pilot['units']['cba']->code);
        $this->assertSame(2, (int) $DB->get_field('local_syllabus_unit', 'lastsubjectseq', ['id' => $pilot['units']['cba']->id]));

        foreach ($pilot['subjects'] as $code => $subject) {
            $code = (string) $code;
            $this->assertSame($code, $subject->code);
            $this->assertStringStartsWith($code === '10106' ? '101' : '104', $subject->code);
            // 48 hours per credit (D-021).
            $this->assertEquals(48 * $subject->credits, $subject->hoursdirect + $subject->hoursindep);
            $this->assertSame('draft', $pilot['revisions'][$code]->status);
        }
        foreach ($pilot['users'] as $user) {
            $this->assertStringEndsWith('@example.com', $user->email);
        }
        $this->assertSame(5, $DB->count_records('local_syllabus_assignment'));
        $this->assertSame('syllabuscollab', $pilot['assignments']['carlos']->role);
        $this->assertEquals($pilot['subjects']['10401']->id, $pilot['assignments']['carlos']->subjectid);
    }

    /**
     * The technical administrator of the pilot holds the manual exception of the checklist and the plain reading to open
     * the request (D-029, AG-35); another user with no role does not, and the plugin defaults are not touched.
     *
     * Criterios: CA-SOL-07.1, CA-SOL-07.3
     */
    public function test_techadmin_can_grant_the_exception(): void {
        $this->resetAfterTest();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $techadmin = $generator->create_techadmin();
        $plain = $this->getDataGenerator()->create_user();
        $system = \core\context\system::instance();
        foreach (['managecatalogs', 'grantexception', 'view'] as $capability) {
            $this->assertTrue(has_capability('local/syllabus:' . $capability, $system, $techadmin), $capability);
            // The plain reading is granted to every authenticated user by default; the others are not.
            $expected = $capability === 'view';
            $this->assertSame($expected, has_capability('local/syllabus:' . $capability, $system, $plain), $capability);
        }
        // Neither reception nor the reading of the whole plugin: the exception gives no more than it must.
        $this->assertFalse(has_capability('local/syllabus:receive', $system, $techadmin));
        $this->assertFalse(has_capability('local/syllabus:viewall', $system, $techadmin));
        // The role already existing is completed, not left as it was.
        global $DB;
        $roleid = (int) $DB->get_field('role', 'id', ['shortname' => 'syllabustechadmin']);
        unassign_capability('local/syllabus:grantexception', $roleid, $system->id);
        accesslib_clear_all_caches_for_unit_testing();
        $other = $generator->create_techadmin(['username' => 'pilot_tomas_2', 'email' => 'pilot_tomas_2@example.com']);
        $this->assertTrue(has_capability('local/syllabus:grantexception', $system, $other));
    }

    /**
     * Units and subjects get consecutive codes when none is given.
     */
    public function test_consecutive_codes(): void {
        $this->resetAfterTest();
        /** @var \local_syllabus_generator $generator */
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $first = $generator->create_unit();
        $second = $generator->create_unit(['unittype' => 'department']);
        $this->assertSame(['101', '102'], [$first->code, $second->code]);
        $this->assertSame('10201', $generator->create_subject(['unitid' => $second->id])->code);
        $this->assertSame('10202', $generator->create_subject(['unitid' => $second->id])->code);
    }
}
