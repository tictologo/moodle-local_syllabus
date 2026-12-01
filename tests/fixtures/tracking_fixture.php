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

namespace local_syllabus\fixtures;

use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\tracking\simulated_provider;

/**
 * Fictitious scenario of the tests of tracking (S13): the pilot case plus the programme 103, a plan of 101 that takes
 * 10401, a user of CREA reception and an operator of the simulated provider (D-005). The clock is frozen on 2027-03-01
 * 12:00:00 America/Bogota. Requests and items are written straight into the tables: the tests of tracking do not repeat
 * the flow of S11 and S12.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait tracking_fixture {
    /** @var array Pilot records. */
    protected array $pilot;

    /** @var array Catalogue elements by type and code. */
    protected array $cat;

    /** @var int Academic lead of 104 (owner of 10401 and 10402). */
    protected int $andres;

    /** @var int Supervisor of 104. */
    protected int $marta;

    /** @var int Academic lead of 101 (receiving programme). */
    protected int $laura;

    /** @var int Syllabus collaborator of 10401. */
    protected int $carlos;

    /** @var int Inputs collaborator of 10401. */
    protected int $julian;

    /** @var int Curriculum manager. */
    protected int $sofia;

    /** @var int User of CREA reception. */
    protected int $crea;

    /** @var int Operator of the simulated provider. */
    protected int $operator;

    /** @var int Plan of 101 that takes 10401. */
    protected int $planid;

    /** @var int Participation of 10401 in that plan. */
    protected int $participationid;

    /**
     * Builds the scenario.
     */
    protected function build_tracking(): void {
        $this->resetAfterTest();
        $when = new \DateTimeImmutable('2027-03-01 12:00:00', new \DateTimeZone('America/Bogota'));
        $this->mock_clock_with_frozen($when->getTimestamp());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $this->cat = $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        foreach (['andres', 'marta', 'laura', 'carlos', 'julian', 'sofia'] as $name) {
            $this->$name = (int) $this->pilot['users'][$name]->id;
        }
        $this->crea = $this->user_with(['local/syllabus:receive']);
        $this->operator = $this->user_with(['local/syllabus:simulatetracking']);
        set_config('simulatedtracking', 1, 'local_syllabus');
        // The current revision of every subject is A1; the plan of 101 adopted the one of 10401.
        foreach (['10401', '10402', '10106'] as $code) {
            $this->set_current($code, (int) $this->pilot['revisions'][$code]->id);
        }
        $this->plan_with_subject('PADM', (int) $this->pilot['units']['adm']->id, '10401', 'current');
    }

    /**
     * A user with some capabilities in the system context.
     *
     * @param string[] $capabilities Capabilities to allow.
     * @return int User id.
     */
    protected function user_with(array $capabilities): int {
        $user = $this->getDataGenerator()->create_user();
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, \core\context\system::instance()->id, true);
        }
        $this->getDataGenerator()->role_assign($roleid, $user->id, \core\context\system::instance()->id);
        return (int) $user->id;
    }

    /**
     * Marks a revision as the current one of its subject.
     *
     * @param string $code Subject code.
     * @param int $revid Revision.
     */
    protected function set_current(string $code, int $revid): void {
        global $DB;
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'current', ['id' => $revid]);
        $subjectid = $this->pilot['subjects'][$code]->id;
        $DB->set_field('local_syllabus_syllabus', 'currentrevid', $revid, ['subjectid' => $subjectid]);
    }

    /**
     * A new revision of a subject.
     *
     * @param string $code Subject code.
     * @param string $letter Curricular version.
     * @param int $revnum Revision.
     * @param string $status Status.
     * @return int Revision id.
     */
    protected function revision(string $code, string $letter, int $revnum, string $status = 'historic'): int {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        return (int) $generator->create_syllabus_revision([
            'subjectid' => $this->pilot['subjects'][$code]->id,
            'letter' => $letter,
            'revnum' => $revnum,
            'status' => $status,
        ])->id;
    }

    /**
     * A plan with an approved revision that takes a subject, adopting its current revision.
     *
     * @param string $code Plan code.
     * @param int $unitid Programme.
     * @param string $subjectcode Subject.
     * @param string $classification current, transition or historic.
     * @param int $level Level of the subject in the plan.
     * @return array{plan: int, participation: int}
     */
    protected function plan_with_subject(
        string $code,
        int $unitid,
        string $subjectcode,
        string $classification,
        int $level = 1
    ): array {
        global $DB;
        $now = time();
        $planid = (int) $DB->insert_record('local_syllabus_plan', (object) [
            'unitid' => $unitid, 'code' => $code, 'name' => 'Plan ' . $code . ' (ficticio)', 'actref' => 'Acuerdo ficticio',
            'structureid' => (int) $this->cat[catalog_service::TYPE_PLANSTRUCTURE]['semestres']->id, 'levels' => 10,
            'classification' => $classification, 'verification' => 1, 'currentrevid' => 0, 'timecreated' => $now,
            'timemodified' => $now, 'usermodified' => 0,
        ]);
        $planrevid = (int) $DB->insert_record('local_syllabus_plan_rev', (object) ['planid' => $planid, 'revnum' => 1,
            'status' => 'approved', 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0]);
        $DB->set_field('local_syllabus_plan', 'currentrevid', $planrevid, ['id' => $planid]);
        $subject = $this->pilot['subjects'][$subjectcode];
        $adopted = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subject->id]);
        $participationid = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $planid,
            'subjectid' => $subject->id, 'adoptedrevid' => $adopted, 'timecreated' => $now]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $planrevid,
            'participationid' => $participationid, 'planlevel' => $level, 'mandatory' => 1]);
        if ($code === 'PADM') {
            $this->planid = $planid;
            $this->participationid = $participationid;
        }
        return ['plan' => $planid, 'participation' => $participationid];
    }

    /**
     * A request with its item, written straight into the tables.
     *
     * @param string $subjectcode Subject.
     * @param string $status Status of the request: draft, returned, sent, admitted or cancelled.
     * @param array $options revid (revision fixed), code (project code), desireddate, nonew, context (participation id).
     * @return int Id of the item (the project).
     */
    protected function request_item(string $subjectcode, string $status, array $options = []): int {
        global $DB;
        $now = time();
        $subject = $this->pilot['subjects'][$subjectcode];
        $current = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subject->id]);
        $revid = $options['revid'] ?? $current;
        $letter = (string) $DB->get_field('local_syllabus_syllabus_rev', 'letter', ['id' => $revid]);
        $requestid = (int) $DB->insert_record('local_syllabus_request', (object) [
            'unitid' => $subject->unitid, 'interventiontype' => 'full', 'grouped' => 0, 'status' => $status,
            'description' => 'Descripción ficticia', 'desireddate' => $options['desireddate'] ?? 0,
            'timesent' => in_array($status, ['sent', 'admitted'], true) ? $now : 0,
            'timereceived' => $status === 'admitted' ? $now : 0, 'exceptionby' => 0, 'lockversion' => 0,
            'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
        $default = $status === 'admitted' ? 'admitted' : ($status === 'returned' ? 'returned' : 'pending');
        $admissibility = $options['admissibility'] ?? $default;
        $itemid = (int) $DB->insert_record('local_syllabus_request_item', (object) [
            'requestid' => $requestid, 'subjectid' => $subject->id,
            'code' => $options['code'] ?? ($subjectcode . $letter . ($options['suffix'] ?? '')),
            'syllabusrevid' => $revid, 'deliveryid' => 0, 'nonewinputs' => 0, 'disciplinary' => 0,
            'admissibility' => $admissibility, 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
        if (isset($options['context'])) {
            $DB->insert_record('local_syllabus_request_context', (object) ['requestitemid' => $itemid,
                'participationid' => $options['context'], 'usemodalityid' => 0, 'modalitywarning' => 0]);
        }
        return $itemid;
    }

    /**
     * Registers a simulated state as the operator.
     *
     * @param int $itemid Item.
     * @param string $state State.
     * @param int $progress Progress.
     * @param array $more Further data: queueposition, timeaccepted, timestarted, timecommitted.
     */
    protected function simulate(int $itemid, string $state, int $progress, array $more = []): void {
        simulated_provider::set_state($this->operator, $itemid, ['state' => $state, 'progress' => $progress] + $more);
    }

    /**
     * Asserts that a call is denied by the permission service, with the generic exception.
     *
     * @param callable $call Call.
     */
    protected function assert_denied(callable $call): void {
        try {
            $call();
            $this->fail('Access should have been denied.');
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            $this->assertInstanceOf(\local_syllabus\local\access\access_denied_exception::class, $e);
        }
    }

    /**
     * Asserts that a call is rejected by validation for a field.
     *
     * @param string $field Field.
     * @param callable $call Call.
     */
    protected function assert_rejected(string $field, callable $call): void {
        try {
            $call();
            $this->fail('The call should have been rejected.');
        } catch (\local_syllabus\local\validation_exception $e) {
            $this->assertArrayHasKey($field, $e->errors);
        }
    }

    /**
     * Epoch of a day, at noon, in the institutional time zone.
     *
     * @param string $date Date, YYYY-MM-DD.
     * @return int
     */
    protected function epoch(string $date): int {
        return (new \DateTimeImmutable($date . ' 12:00:00', new \DateTimeZone('America/Bogota')))->getTimestamp();
    }

    /**
     * Moves the frozen clock.
     *
     * @param string $when Local time in America/Bogota.
     */
    protected function clock_at(string $when): void {
        $this->mock_clock_with_frozen((new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp());
    }
}
