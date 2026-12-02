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

namespace local_syllabus\local\subject;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(subject_request_service::class)]
/**
 * Request of a programme to a department for a new subject (HU-PLA-10, D-011, Q-39).
 *
 * Every unit, subject and person is fictitious (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\subject\subject_request_service
 */
final class subject_request_service_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array Catalogue elements by type and code. */
    private array $cat;

    /**
     * Creates the pilot with its catalogues and freezes the clock.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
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
     * Request of 101 to 104 for a version of 10401 with 4 credits.
     *
     * @param bool $origin Whether it names 10401 as origin.
     * @return int Request.
     */
    private function send(bool $origin = true): int {
        return subject_request_service::create($this->user('laura'), (int) $this->pilot['units']['adm']->id, [
            'depunitid' => (int) $this->pilot['units']['cba']->id,
            'reason' => 'El plan exige matemáticas con más horas de práctica (ficticio).',
            'credits' => 4,
            'hoursdirect' => 64,
            'hoursindep' => 128,
            'purposes' => 'Modelación aplicada a la gestión (ficticio).',
            'originsubjectid' => $origin ? (int) $this->pilot['subjects']['10401']->id : 0,
        ]);
    }

    /**
     * Identity of the new subject that the department creates.
     *
     * @return array
     */
    private function identity(): array {
        return [
            'name' => 'Matemáticas para la gestión (ficticio)',
            'institutionalcode' => 'CBA 403',
            'coursetypeid' => (int) $this->cat['coursetype']['regular']->id,
            'credits' => 4,
            'hoursdirect' => 64,
            'hoursindep' => 128,
        ];
    }

    /**
     * The programme sends the request to the department, which is notified; the subject of origin does not change.
     *
     * Criterios: CA-PLA-10.1
     */
    public function test_request_is_sent_and_origin_unchanged(): void {
        global $DB;
        $before = $DB->get_record('local_syllabus_subject', ['id' => $this->pilot['subjects']['10401']->id]);
        $sink = $this->redirectMessages();
        $id = $this->send();
        $request = $DB->get_record(subject_request_service::TABLE, ['id' => $id]);
        $this->assertSame(subject_request_service::SENT, $request->status);
        $this->assertEquals($this->pilot['units']['cba']->id, $request->depunitid);
        $this->assertEquals(4, $request->credits);
        $this->assertEquals($before, $DB->get_record('local_syllabus_subject', ['id' => $before->id]));
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($this->user('andres'), $messages[0]->useridto);
        $this->assertSame(dispatcher::PROVIDER_SUBMITTED, $messages[0]->eventtype);
        $this->assertTrue($DB->record_exists('local_syllabus_history', [
            'entitytype' => subject_request_service::ENTITY,
            'entityid' => $id,
            'action' => 'subjectrequest_send',
        ]));
    }

    /**
     * Attended, the department creates a subject with a new code of 104, no syllabus nor participations of the origin,
     * the link «comes from 10401» and the request closed as attended; the programme is notified.
     *
     * Criterios: CA-PLA-10.2
     */
    public function test_attended_with_new_subject_and_origin_link(): void {
        global $DB;
        $id = $this->send();
        $sink = $this->redirectMessages();
        $subjectid = subject_request_service::attend($this->user('andres'), $id, $this->identity());
        $subject = $DB->get_record('local_syllabus_subject', ['id' => $subjectid]);
        $this->assertSame('10403', $subject->code);
        $this->assertEquals($this->pilot['units']['cba']->id, $subject->unitid);
        $this->assertEquals($this->pilot['subjects']['10401']->id, $subject->originsubjectid);
        $this->assertEquals(4, $subject->credits);
        $this->assertFalse($DB->record_exists('local_syllabus_participation', ['subjectid' => $subjectid]));
        $this->assertFalse($DB->record_exists('local_syllabus_syllabus', ['subjectid' => $subjectid]));
        $request = $DB->get_record(subject_request_service::TABLE, ['id' => $id]);
        $this->assertSame(subject_request_service::ATTENDED, $request->status);
        $this->assertEquals($subjectid, $request->resultsubjectid);
        $messages = $sink->get_messages();
        $this->assertCount(1, $messages);
        $this->assertEquals($this->user('laura'), $messages[0]->useridto);
        $this->assertSame(dispatcher::PROVIDER_RESULT, $messages[0]->eventtype);
        // Attended once: a second attention is refused by state.
        $this->expectException(access_denied_exception::class);
        subject_request_service::attend($this->user('andres'), $id, $this->identity());
    }

    /**
     * Without a subject of origin, the new subject has no link and the request is closed as attended.
     *
     * Criterios: CA-PLA-10.3
     */
    public function test_attended_without_origin(): void {
        global $DB;
        $id = $this->send(false);
        $subjectid = subject_request_service::attend($this->user('andres'), $id, $this->identity());
        $this->assertEquals(0, $DB->get_field('local_syllabus_subject', 'originsubjectid', ['id' => $subjectid]));
        $status = $DB->get_field(subject_request_service::TABLE, 'status', ['id' => $id]);
        $this->assertSame(subject_request_service::ATTENDED, $status);
    }

    /**
     * The programme never creates the subject in the department nor closes its own request; a department does not
     * request, and a supervisor of the department does not attend.
     *
     * Criterios: CA-PLA-10.4
     */
    public function test_only_the_department_attends(): void {
        global $DB;
        $id = $this->send();
        foreach (['laura', 'marta'] as $name) {
            $calls = [
                fn() => subject_request_service::attend($this->user($name), $id, $this->identity()),
                fn() => subject_request_service::reject($this->user($name), $id, 'Sin motivo real (ficticio).'),
                fn() => subject_service::create($this->user($name), (int) $this->pilot['units']['cba']->id, $this->identity()),
            ];
            foreach ($calls as $call) {
                try {
                    $call();
                    $this->fail($name . ' acted on behalf of the department');
                } catch (access_denied_exception $e) {
                    $this->assertInstanceOf(access_denied_exception::class, $e);
                }
            }
        }
        $this->assertSame(subject_request_service::SENT, $DB->get_field(subject_request_service::TABLE, 'status', ['id' => $id]));
        $this->assertFalse($DB->record_exists('local_syllabus_subject', ['code' => '10403']));
        try {
            subject_request_service::create($this->user('andres'), (int) $this->pilot['units']['cba']->id, [
                'depunitid' => (int) $this->pilot['units']['cba']->id,
                'reason' => 'Un departamento no solicita (ficticio).',
            ]);
            $this->fail('A department sent a request');
        } catch (access_denied_exception $e) {
            $this->assertInstanceOf(access_denied_exception::class, $e);
        }
    }

    /**
     * A rejection needs a reason; with it, the request is closed as rejected and the programme is notified.
     *
     * Criterios: CA-PLA-10.5
     */
    public function test_rejection_needs_reason(): void {
        global $DB;
        $id = $this->send();
        try {
            subject_request_service::reject($this->user('andres'), $id, '  ');
            $this->fail('A rejection without reason was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('response', $e->errors);
        }
        $this->assertSame(subject_request_service::SENT, $DB->get_field(subject_request_service::TABLE, 'status', ['id' => $id]));
        $sink = $this->redirectMessages();
        subject_request_service::reject($this->user('andres'), $id, 'La asignatura 10401 ya cubre el propósito (ficticio).');
        $request = $DB->get_record(subject_request_service::TABLE, ['id' => $id]);
        $this->assertSame(subject_request_service::REJECTED, $request->status);
        $this->assertSame('La asignatura 10401 ya cubre el propósito (ficticio).', $request->response);
        $this->assertCount(1, $sink->get_messages());
    }

    /**
     * The request is validated: an active department, a reason, bounded values and a common subject as origin.
     *
     * Criterios: CA-PLA-10.1
     */
    public function test_request_is_validated(): void {
        $laura = $this->user('laura');
        $unitid = (int) $this->pilot['units']['adm']->id;
        $valid = [
            'depunitid' => (int) $this->pilot['units']['cba']->id,
            'reason' => 'Motivo ficticio.',
        ];
        $cases = [
            'depunitid' => ['depunitid' => $unitid],
            'reason' => ['reason' => ''],
            'credits' => ['credits' => 0],
            'hoursdirect' => ['hoursdirect' => -1],
            'originsubjectid' => ['originsubjectid' => (int) $this->pilot['subjects']['10106']->id],
        ];
        foreach ($cases as $field => $override) {
            try {
                subject_request_service::create($laura, $unitid, $override + $valid);
                $this->fail('Accepted an invalid ' . $field);
            } catch (validation_exception $e) {
                $this->assertArrayHasKey($field, $e->errors);
            }
        }
    }

    /**
     * A second identical request while the first is still sent is a double submission; another origin is a new one.
     *
     * Criterios: CA-PLA-10.1
     */
    public function test_double_submission_is_refused(): void {
        global $DB;
        $this->send();
        try {
            $this->send();
            $this->fail('A double submission was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('depunitid', $e->errors);
        }
        $this->send(false);
        $this->assertSame(2, $DB->count_records(subject_request_service::TABLE));
    }

    /**
     * An archived department only reads: it neither attends nor rejects the requests it received (D-078).
     *
     * Criterios: CA-PLA-10.4
     */
    public function test_archived_department_does_not_attend(): void {
        global $DB;
        $id = $this->send();
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->pilot['units']['cba']->id]);
        $calls = [
            fn() => subject_request_service::attend($this->user('andres'), $id, $this->identity()),
            fn() => subject_request_service::reject($this->user('andres'), $id, 'Motivo ficticio.'),
        ];
        foreach ($calls as $call) {
            try {
                $call();
                $this->fail('An archived department acted on a request');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        }
        $this->assertSame(subject_request_service::SENT, $DB->get_field(subject_request_service::TABLE, 'status', ['id' => $id]));
    }

    /**
     * What changes while the request waits for the lock is seen: an archived department or an actor that lost the
     * permission in the meantime sends nothing (Codex S16-S19, H5).
     *
     * Criterios: CA-PLA-10.1, CA-PLA-10.4
     */
    public function test_conditions_checked_under_the_lock(): void {
        global $CFG, $DB;
        require_once(__DIR__ . '/../../fixtures/waiting_lock_factory.php');
        $previous = $CFG->lock_factory ?? null;
        $CFG->lock_factory = '\\local_syllabus\\tests\\waiting_lock_factory';
        $department = (int) $this->pilot['units']['cba']->id;
        try {
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = fn() => $DB->set_field(
                'local_syllabus_unit',
                'status',
                0,
                ['id' => $department]
            );
            try {
                $this->send();
                $this->fail('A request was sent to a department archived while waiting');
            } catch (validation_exception $e) {
                $this->assertArrayHasKey('depunitid', $e->errors);
            }
            $DB->set_field('local_syllabus_unit', 'status', 1, ['id' => $department]);

            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = fn() => $DB->set_field(
                'user',
                'suspended',
                1,
                ['id' => $this->user('laura')]
            );
            try {
                $this->send();
                $this->fail('A request was sent by an actor suspended while waiting');
            } catch (access_denied_exception $e) {
                $this->assertInstanceOf(access_denied_exception::class, $e);
            }
        } finally {
            $CFG->lock_factory = $previous;
            \local_syllabus\tests\waiting_lock_factory::$whilewaiting = null;
        }
        $this->assertSame(0, $DB->count_records(subject_request_service::TABLE));
    }
}
