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

namespace local_syllabus\local\referent;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(referent_service::class)]
/**
 * Curricular referents of a programme, as revisions (HU-PRO-09, D-077).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\referent\referent_service
 */
final class referent_service_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /**
     * Creates the pilot on 2027-03-10 12:00 Bogota.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-03-10 12:00:00', institutional_clock::timezone()))
            ->getTimestamp());
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Data of a revision of the fictitious referents of 101.
     *
     * @param string $profile Graduate profile.
     * @return array
     */
    private function data(string $profile = 'Administrador ficticio con visión estratégica.'): array {
        return [
            'graduateprofile' => $profile,
            'purpose' => 'Formar administradores ficticios.',
            'curriculardoc' => 'Proyecto educativo del programa (ficticio) 2026',
            'docdate' => institutional_clock::date_start('2026-11-15'),
            'provenance' => 'Comité curricular, acta 12 de 2026 (ficticia)',
            'applicability' => 'Plan 2027 (ficticio)',
        ];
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
     * The academic lead records the referents of 101 as revision 1, applicable to the plans indicated.
     *
     * Criterios: CA-PRO-09.1
     */
    public function test_lead_records_revision_one(): void {
        global $DB;
        $unitid = (int) $this->pilot['units']['adm']->id;
        $revid = referent_service::record($this->user('laura'), $unitid, $this->data());

        $revision = referent_service::get_revision($revid);
        $this->assertSame(1, (int) $revision->revnum);
        $this->assertSame('Plan 2027 (ficticio)', $revision->applicability);
        $this->assertSame('Comité curricular, acta 12 de 2026 (ficticia)', $revision->provenance);
        $this->assertSame($this->user('laura'), (int) $revision->usermodified);
        $this->assertSame($revid, (int) referent_service::current($unitid)->id);
        // The header of the programme reads the copy kept in the unit.
        $unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid]);
        $this->assertSame($revision->graduateprofile, $unit->graduateprofile);
        $entries = recorder::get_for_entity(referent_service::ENTITY, $revid);
        $this->assertSame('referent_record', $entries[0]->action);
        $this->assertSame('principal', $entries[0]->capacity);
    }

    /**
     * A package that pinned revision 1 keeps showing it after revision 2 is recorded.
     *
     * Criterios: CA-PRO-09.2
     */
    public function test_new_revision_keeps_the_previous_one(): void {
        $unitid = (int) $this->pilot['units']['adm']->id;
        $first = referent_service::record($this->user('laura'), $unitid, $this->data());
        $pinned = referent_service::get_revision($first);
        $second = referent_service::record($this->user('laura'), $unitid, $this->data('Perfil ficticio actualizado.'));

        $this->assertEquals($pinned, referent_service::get_revision($first));
        $this->assertSame(2, (int) referent_service::get_revision($second)->revnum);
        $this->assertSame($second, (int) referent_service::current($unitid)->id);
        $this->assertCount(2, referent_service::revisions($unitid));
    }

    /**
     * The academic lead of 101 cannot record referents of another programme, nor of a department.
     *
     * Criterios: CA-PRO-09.3
     */
    public function test_lead_of_another_programme_is_denied(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $other = $generator->create_unit(['code' => '102', 'unittype' => 'program', 'name' => 'Contaduría (ficticio)']);
        $decision = permission_service::check($this->user('laura'), action::REFERENT_EDIT, target::unit((int) $other->id));
        $this->assertSame(decision::REASON_SCOPE, $decision->reason);
        try {
            referent_service::record($this->user('laura'), (int) $other->id, $this->data());
            $this->fail('Referents of another programme were recorded');
        } catch (access_denied_exception $e) {
            $this->assertSame([], referent_service::revisions((int) $other->id));
        }
        // A department has no referents (D-042, E1).
        $decision = permission_service::check(
            $this->user('andres'),
            action::REFERENT_EDIT,
            target::unit((int) $this->pilot['units']['cba']->id)
        );
        $this->assertSame(decision::REASON_UNITTYPE, $decision->reason);
    }

    /**
     * A supervisor and a syllabus collaborator of 101 cannot record referents; both read them.
     *
     * Criterios: CA-PRO-09.4
     */
    public function test_supervisor_and_collaborator_only_read(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $unit = $this->pilot['units']['adm'];
        $generator->create_assignment(['userid' => $this->user('marta'), 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $unit->id, 'startdate' => '2027-01-01']);
        $generator->create_assignment(['userid' => $this->user('carlos'), 'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $unit->id, 'subjectid' => $this->pilot['subjects']['10106']->id, 'startdate' => '2027-03-01',
            'enddate' => '2027-04-30']);
        $target = target::unit((int) $unit->id);
        foreach (['marta' => decision::REASON_ACTION, 'carlos' => decision::REASON_SCOPE] as $name => $reason) {
            $this->assertSame(
                $reason,
                permission_service::check($this->user($name), action::REFERENT_EDIT, $target)->reason,
                $name
            );
            $this->assertTrue(permission_service::check($this->user($name), action::REFERENT_VIEW, $target)->allowed, $name);
            try {
                referent_service::record($this->user($name), (int) $unit->id, $this->data());
                $this->fail($name . ' recorded referents');
            } catch (access_denied_exception $e) {
                $this->assertNull(referent_service::current((int) $unit->id));
            }
        }
        // The syllabus collaborator of 10401 has nothing in 101.
        $this->assertSame(
            decision::REASON_SCOPE,
            permission_service::check($this->user('julian'), action::REFERENT_VIEW, $target)->reason
        );
    }

    /**
     * Every field is required on the server, and the document cannot be dated after today.
     */
    public function test_validation(): void {
        $unitid = (int) $this->pilot['units']['adm']->id;
        $data = $this->data();
        $data['provenance'] = '  ';
        $data['docdate'] = institutional_clock::date_start('2027-03-11');
        try {
            referent_service::record($this->user('laura'), $unitid, $data);
            $this->fail('Invalid referents were recorded');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('provenance', $e->errors);
            $this->assertArrayHasKey('docdate', $e->errors);
        }
    }
}
