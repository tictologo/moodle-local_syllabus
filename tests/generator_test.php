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
