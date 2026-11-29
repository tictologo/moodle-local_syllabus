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
use local_syllabus\local\history\recorder;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(registration::class)]
#[CoversClass(unit_service::class)]
/**
 * Tests of the qualified registration recorded as a reference (HU-PRO-06).
 *
 * The resolution, dates and title are fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\registration
 * @covers     \local_syllabus\local\unit\unit_service
 */
final class accreditation_test extends \advanced_testcase {
    /** @var int Curriculum manager. */
    private int $manager;

    /** @var int Programme 101. */
    private int $programme;

    /**
     * Prepares the programme 101 (fictitious).
     */
    protected function setUp(): void {
        global $DB;
        parent::setUp();
        $this->resetAfterTest();
        $cat = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot_catalogs();
        $user = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->role_assign((int) $DB->get_field('role', 'id', ['shortname' => 'manager']), $user->id);
        $this->manager = (int) $user->id;
        $this->programme = unit_service::create($this->manager, unit_service::TYPE_PROGRAM, [
            'name' => 'Administración de Empresas',
            'snies' => '000000',
            'academicunitid' => $cat['academicunit']['fca']->id,
            'programtypeid' => $cat['programtype']['universitaria']->id,
            'adminplaceid' => $cat['place']['medellin']->id,
            'offers' => [['modalityid' => $cat['modality']['virtual']->id, 'placeid' => 0]],
        ]);
    }

    /**
     * Data of the fictitious resolution.
     *
     * @param array $override Fields to replace.
     * @return array
     */
    private function resolution(array $override = []): array {
        return $override + [
            'resolution' => '00000 (ficticia)',
            'resolutiondate' => '2024-05-20',
            'startdate' => '2024-06-01',
            'expirydate' => '2031-05-31',
            'sniesstatus' => 'active',
            'degreetitle' => 'Administrador de Empresas',
            'notes' => 'Dato ficticio del piloto.',
        ];
    }

    /**
     * Epoch of a Bogota local time.
     *
     * @param string $datetime YYYY-MM-DD HH:MM:SS in America/Bogota.
     * @return int
     */
    private function bogota(string $datetime): int {
        return (new \DateTimeImmutable($datetime, new \DateTimeZone('America/Bogota')))->getTimestamp();
    }

    /**
     * The registration is stored with its dates in the institutional day and recorded in the history.
     *
     * Criterios: CA-PRO-06.1
     */
    public function test_registration_is_recorded(): void {
        $id = unit_service::save_registration($this->manager, $this->programme, $this->resolution());

        $registration = unit_service::describe($this->programme)['registrations'][0];
        $this->assertEquals($id, $registration->id);
        $this->assertSame('00000 (ficticia)', $registration->resolution);
        $this->assertEquals($this->bogota('2024-06-01 00:00:00'), $registration->startdate);
        $this->assertEquals($this->bogota('2031-05-31 00:00:00'), $registration->expirydate);
        $this->assertSame('Administrador de Empresas', $registration->degreetitle);
        $entries = recorder::get_for_entity('unit', $this->programme);
        $this->assertSame('registration_create', end($entries)->action);
    }

    /**
     * Valid until 23:59:59 of the last day in Bogota; expired from 00:00:00 of the next day.
     *
     * Criterios: CA-PRO-06.2
     */
    public function test_validity_boundary(): void {
        unit_service::save_registration($this->manager, $this->programme, $this->resolution());
        $registration = unit_service::describe($this->programme)['registrations'][0];

        $this->assertSame(registration::VALID, registration::validity($registration, $this->bogota('2031-05-31 23:59:59')));
        $this->assertSame(registration::EXPIRED, registration::validity($registration, $this->bogota('2031-06-01 00:00:00')));
        $this->assertSame(registration::NOTSTARTED, registration::validity($registration, $this->bogota('2024-05-31 23:59:59')));
        $this->assertSame(registration::VALID, registration::validity($registration, $this->bogota('2024-06-01 00:00:00')));
    }

    /**
     * A registration migrated without a start date has an indeterminate validity, not an invented one (Codex review).
     */
    public function test_migrated_registration_has_unknown_validity(): void {
        unit_service::save_registration($this->manager, $this->programme, $this->resolution());
        $registration = unit_service::describe($this->programme)['registrations'][0];
        $registration->startdate = 0;
        $this->assertSame(registration::UNKNOWN, registration::validity($registration, $this->bogota('2026-12-01 10:00:00')));
    }

    /**
     * An end of validity before its start is rejected.
     *
     * Criterios: CA-PRO-06.3
     */
    public function test_end_before_start_is_rejected(): void {
        try {
            unit_service::save_registration($this->manager, $this->programme, $this->resolution(['expirydate' => '2024-05-31']));
            $this->fail('A registration ending before it starts was saved');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('expirydate', $e->errors);
        }
        $this->assertSame([], unit_service::describe($this->programme)['registrations']);
    }

    /**
     * The academic lead reads the registration but cannot change it.
     *
     * Criterios: CA-PRO-06.4
     */
    public function test_lead_reads_but_cannot_change(): void {
        $id = unit_service::save_registration($this->manager, $this->programme, $this->resolution());
        $lead = $this->getDataGenerator()->create_user();
        $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_assignment([
            'userid' => $lead->id, 'role' => 'responsible', 'unitid' => $this->programme,
        ]);

        $this->assertTrue(permission_service::check((int) $lead->id, action::UNIT_VIEW, target::unit($this->programme))->allowed);
        $this->expectException(access_denied_exception::class);
        unit_service::save_registration((int) $lead->id, $this->programme, $this->resolution(['resolution' => '11111']), $id);
    }

    /**
     * Syllabus never queries the MEN nor the SNIES: no PHP code of the plugin opens an outbound connection.
     *
     * Criterios: CA-PRO-06.5
     */
    public function test_no_outbound_queries(): void {
        $forbidden = '/\\b(curl|download_file_content|file_get_contents|fsockopen|stream_socket_client|SoapClient)\\b/i';
        $root = \core_component::get_component_directory('local_syllabus');
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS));
        $checked = 0;
        foreach ($files as $file) {
            $relative = substr($file->getPathname(), strlen($root) + 1);
            // The tests read files themselves; vendor code, if any, is not Syllabus code.
            if ($file->getExtension() !== 'php' || preg_match('#^(tests|vendor|node_modules)/#', $relative)) {
                continue;
            }
            $this->assertDoesNotMatchRegularExpression($forbidden, file_get_contents($file->getPathname()), $relative);
            $checked++;
        }
        $this->assertGreaterThan(20, $checked);
    }

    /**
     * A correction keeps the old and new values; a department or a continuing programme has no registration.
     */
    public function test_correction_and_other_unit_types(): void {
        $id = unit_service::save_registration($this->manager, $this->programme, $this->resolution());
        unit_service::save_registration($this->manager, $this->programme, $this->resolution(['sniesstatus' => 'inprocess']), $id);
        $entries = recorder::get_for_entity('unit', $this->programme);
        $this->assertSame(['old' => 'active', 'new' => 'inprocess'], end($entries)->details['changes']['sniesstatus']);

        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $department = $generator->create_unit(['unittype' => 'department', 'code' => '104']);
        try {
            unit_service::save_registration($this->manager, (int) $department->id, $this->resolution());
            $this->fail('A department got a qualified registration');
        } catch (validation_exception $e) {
            $this->assertSame(get_string('error:programonly', 'local_syllabus'), $e->errors['resolution']);
        }
    }
}
