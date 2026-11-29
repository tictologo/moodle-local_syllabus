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

namespace local_syllabus\local\access;

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\navigation\landing_resolver;
use local_syllabus\local\referent\rap_service;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(permission_service::class)]
#[CoversClass(policy::class)]
#[CoversClass(decision::class)]
#[CoversClass(assignment_service::class)]
/**
 * Criteria of the academic team (S3) that needed a read or an approval of later modules, covered at the start of S4.
 *
 * Syllabi, deliveries and approvals arrive in S6 to S10; their rules already live in the permission matrix, so the
 * criteria are checked there, and approvals through the approval of a RAP (HU-PRO-10), the first decision with
 * authority that exists. Every person, unit, subject and date comes from the fictitious pilot case (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\access\permission_service
 */
final class team_criteria_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /** @var \core\clock|\incrementing_clock|\frozen_clock Frozen clock. */
    private $clock;

    /**
     * Creates the pilot and freezes the clock on 2027-03-10 12:00:00 Bogota.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->clock = $this->mock_clock_with_frozen($this->bogota('2027-03-10 12:00:00'));
        $this->pilot = $this->generator()->create_pilot();
    }

    /**
     * Generator of the plugin.
     *
     * @return \local_syllabus_generator
     */
    private function generator(): \local_syllabus_generator {
        return $this->getDataGenerator()->get_plugin_generator('local_syllabus');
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
     * Id of a pilot user.
     *
     * @param string $name Short name in the pilot.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * Id of a pilot unit.
     *
     * @param string $key adm (101) or cba (104).
     * @return int
     */
    private function unit(string $key): int {
        return (int) $this->pilot['units'][$key]->id;
    }

    /**
     * Target of the syllabus revision of a pilot subject, after setting its state.
     *
     * @param string $code Subject code.
     * @param string $status State.
     * @return target
     */
    private function revision(string $code, string $status = 'draft'): target {
        global $DB;
        $id = (int) $this->pilot['revisions'][$code]->id;
        $DB->set_field('local_syllabus_syllabus_rev', 'status', $status, ['id' => $id]);
        return target::syllabus_revision($id);
    }

    /**
     * Target of the delivery of 10401, after setting its state.
     *
     * @param string $status State.
     * @return target
     */
    private function delivery(string $status): target {
        global $DB;
        $id = (int) $this->pilot['deliveries']['10401']->id;
        $DB->set_field('local_syllabus_delivery', 'status', $status, ['id' => $id]);
        return target::delivery($id);
    }

    /**
     * Asserts the decision of an action.
     *
     * @param string|null $reason Expected reason of the denial; null if allowed.
     * @param string $name Pilot user.
     * @param string $action Action.
     * @param target $target Target.
     * @return decision
     */
    private function assert_check(?string $reason, string $name, string $action, target $target): decision {
        $decision = permission_service::check($this->user($name), $action, $target);
        $this->assertSame($reason, $decision->reason, $name . ' ' . $action);
        $this->assertSame($reason === null, $decision->allowed, $name . ' ' . $action);
        return $decision;
    }

    /**
     * A RAP of 101 in draft, registered by its academic lead, ready to be approved.
     *
     * @param string $code Code of the RAP.
     * @return int Revision id.
     */
    private function rap_draft(string $code = 'RAP-01'): int {
        return rap_service::create(
            $this->user('laura'),
            $this->unit('adm'),
            $code,
            'Formula proyectos ficticios.',
            'Documento curricular ficticio 2026'
        );
    }

    /**
     * Andrés Ruiz substitutes Laura Gómez in 101 from 2027-02-01 to 2027-02-15 (CA-EQU-09.1).
     */
    private function substitution(): void {
        $this->generator()->create_assignment([
            'userid' => $this->user('andres'),
            'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->unit('adm'),
            'principalid' => $this->pilot['assignments']['laura']->id,
            'startdate' => '2027-02-01',
            'enddate' => '2027-02-15',
        ]);
    }

    /**
     * The supervisor reads draft syllabi, history and tracking of her unit, and cannot edit, approve, return,
     * assign or request.
     *
     * Criterios: CA-EQU-03.1
     */
    public function test_supervisor_reads_without_actions(): void {
        $draft = $this->revision('10401');
        $pending = $this->revision('10402', 'pending');
        $unit = target::unit($this->unit('cba'));
        $this->assert_check(null, 'marta', action::SYLLABUS_VIEW, $draft);
        $this->assert_check(null, 'marta', action::HISTORY_VIEW, $draft);
        $this->assert_check(null, 'marta', action::TRACKING_VIEW, $unit);
        $this->assert_check(null, 'marta', action::UNIT_VIEW, $unit);

        $this->assert_check(decision::REASON_ACTION, 'marta', action::SYLLABUS_EDIT, $draft);
        $this->assert_check(decision::REASON_ACTION, 'marta', action::SYLLABUS_DECIDE, $pending);
        $this->assert_check(decision::REASON_ACTION, 'marta', action::DELIVERY_DECIDE, $this->delivery('pending'));
        $this->assert_check(decision::REASON_ACTION, 'marta', action::ASSIGNMENT_MANAGE_TEAM, $unit);
        $this->assert_check(decision::REASON_CAPABILITY, 'marta', action::ASSIGNMENT_MANAGE_INSTITUTIONAL, $unit);
        $this->assert_check(decision::REASON_ACTION, 'marta', action::TEAM_VIEW, $unit);
        $request = new target('request', 1, $this->unit('cba'), 'department', 0, 0, 'draft');
        $this->assert_check(decision::REASON_ACTION, 'marta', action::REQUEST_EDIT, $request);
        $this->assert_check(decision::REASON_ACTION, 'marta', action::REQUEST_SEND, $request);

        // The entry of the supervisor offers no academic team nor approvals (RN-EQU-27).
        $context = landing_resolver::contexts($this->user('marta'))[$this->unit('cba')];
        $this->assertSame([], array_intersect([landing_resolver::TEAM, landing_resolver::APPROVALS], $context->header));
    }

    /**
     * A supervisor of 104 asking for a syllabus of 101 by its id is denied, and the attempt is recorded.
     *
     * Criterios: CA-EQU-03.3
     */
    public function test_supervisor_outside_her_unit_is_denied(): void {
        $id = (int) $this->pilot['revisions']['10106']->id;
        $this->assert_check(decision::REASON_SCOPE, 'marta', action::SYLLABUS_VIEW, target::syllabus_revision($id));
        try {
            permission_service::require_access_by_id($this->user('marta'), action::SYLLABUS_VIEW, target::SYLLABUS_REVISION, $id);
            $this->fail('The supervisor of 104 read a syllabus of 101');
        } catch (access_denied_exception $e) {
            $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, $id);
            $this->assertSame('access_denied', end($entries)->action);
            $this->assertSame(decision::REASON_SCOPE, end($entries)->details['reason']);
        }
    }

    /**
     * The inputs collaborator reads the current syllabus complete, without editing it, and no drafts.
     *
     * Criterios: CA-EQU-04.2
     */
    public function test_inputs_collaborator_reads_the_current_syllabus_only(): void {
        $this->assert_check(null, 'julian', action::SYLLABUS_VIEW, $this->revision('10401', 'current'));
        $this->assert_check(null, 'julian', action::SYLLABUS_VIEW, $this->revision('10401', 'historic'));
        $this->assert_check(decision::REASON_ACTION, 'julian', action::SYLLABUS_EDIT, $this->revision('10401', 'draft'));
        $this->assert_check(decision::REASON_STATE, 'julian', action::SYLLABUS_VIEW, $this->revision('10401', 'draft'));
        $this->assert_check(decision::REASON_STATE, 'julian', action::SYLLABUS_VIEW, $this->revision('10401', 'pending'));
        // The syllabus collaborator, who writes the draft, still reads it.
        $this->assert_check(null, 'carlos', action::SYLLABUS_VIEW, $this->revision('10401', 'draft'));
    }

    /**
     * An inputs collaborator of two subjects cannot reach a third one of the unit: there is no grant by position.
     *
     * Criterios: CA-EQU-04.4
     */
    public function test_collaborator_reaches_only_the_subjects_assigned(): void {
        global $DB;
        $generator = $this->generator();
        $expert = $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Castro']);
        $subjects = $this->pilot['subjects'];
        $third = $generator->create_subject(['unitid' => $this->unit('cba'), 'code' => '10403', 'name' => 'Física ficticia',
            'institutionalcode' => 'CBA 403']);
        foreach (['10401', '10402'] as $code) {
            $generator->create_assignment(['userid' => $expert->id, 'role' => policy::ROLE_INPUTCOLLAB,
                'unitid' => $this->unit('cba'), 'subjectid' => $subjects[$code]->id, 'startdate' => '2027-03-01']);
        }
        $rev = $generator->create_syllabus_revision(['subjectid' => $third->id, 'status' => 'current']);
        $delivery = $generator->create_delivery(['subjectid' => $third->id, 'syllabusrevid' => $rev->id]);
        // A Moodle role of «secretary» or «expert» at site level adds nothing (RN-EQU-10).
        $roleid = $this->getDataGenerator()->create_role(['shortname' => 'expertoficticio']);
        assign_capability('moodle/site:config', CAP_ALLOW, $roleid, \core\context\system::instance()->id);
        $this->getDataGenerator()->role_assign($roleid, $expert->id, \core\context\system::instance()->id);

        $own = $DB->get_field('local_syllabus_delivery', 'id', ['subjectid' => $subjects['10401']->id]);
        $decision = permission_service::check((int) $expert->id, action::DELIVERY_VIEW, target::delivery((int) $own));
        $this->assertTrue($decision->allowed);
        foreach ([action::DELIVERY_VIEW, action::DELIVERY_EDIT] as $action) {
            $decision = permission_service::check((int) $expert->id, $action, target::delivery((int) $delivery->id));
            $this->assertSame(decision::REASON_SCOPE, $decision->reason, $action);
        }
        $decision = permission_service::check((int) $expert->id, action::SYLLABUS_VIEW, target::syllabus_revision((int) $rev->id));
        $this->assertSame(decision::REASON_SCOPE, $decision->reason);
    }

    /**
     * The syllabus collaborator cannot approve the syllabus they wrote.
     *
     * Criterios: CA-EQU-04.5
     */
    public function test_collaborator_cannot_approve_their_syllabus(): void {
        $pending = $this->revision('10401', 'pending');
        $this->assert_check(decision::REASON_ACTION, 'carlos', action::SYLLABUS_DECIDE, $pending);
        try {
            permission_service::require_access($this->user('carlos'), action::SYLLABUS_DECIDE, $pending);
            $this->fail('The collaborator approved');
        } catch (access_denied_exception $e) {
            $this->assertSame('access_denied', recorder::get_for_entity(target::SYLLABUS_REVISION, $pending->entityid)[0]->action);
        }
    }

    /**
     * After the assignment of Carlos ends, his work, the assignment and the history stay readable for the unit.
     *
     * Criterios: CA-EQU-07.2
     */
    public function test_work_of_an_ended_assignment_stays_visible(): void {
        $draft = $this->revision('10401');
        permission_service::require_access($this->user('carlos'), action::SYLLABUS_EDIT, $draft);
        recorder::record(
            target::SYLLABUS_REVISION,
            $draft->entityid,
            $this->unit('cba'),
            'syllabus_save',
            $this->user('carlos'),
            'collaborator'
        );

        $this->clock->set_to($this->bogota('2027-04-01 00:00:00'));
        $this->assert_check(decision::REASON_EXPIRED, 'carlos', action::SYLLABUS_EDIT, $draft);
        foreach (['andres', 'marta'] as $reader) {
            $this->assert_check(null, $reader, action::SYLLABUS_VIEW, $draft);
            $this->assert_check(null, $reader, action::HISTORY_VIEW, $draft);
        }
        $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, $draft->entityid);
        $this->assertSame($this->user('carlos'), (int) $entries[0]->actorid);
        $team = array_filter(
            assignment_service::unit_team($this->unit('cba')),
            fn(\stdClass $row): bool => (int) $row->id === (int) $this->pilot['assignments']['carlos']->id
        );
        $this->assertCount(1, $team);
    }

    /**
     * The academic lead sees the incomplete draft of an ended collaborator and assigns it to someone else.
     *
     * Criterios: CA-EQU-07.3
     */
    public function test_lead_reassigns_the_draft_of_an_ended_collaborator(): void {
        $draft = $this->revision('10401');
        $this->clock->set_to($this->bogota('2027-04-01 09:00:00'));
        $this->assert_check(null, 'andres', action::SYLLABUS_VIEW, $draft);
        $this->assert_check(null, 'andres', action::ASSIGNMENT_MANAGE_TEAM, target::unit($this->unit('cba')));

        $other = $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Castro']);
        $ids = assignment_service::assign_team($this->user('andres'), $this->unit('cba'), [
            'userids' => [(int) $other->id],
            'subjectids' => [(int) $this->pilot['subjects']['10401']->id],
            'components' => ['syllabus'],
            'timestart' => $this->day('2027-04-01'),
            'timeend' => $this->day('2027-05-31'),
        ]);
        $this->assertCount(1, $ids);
        $this->assertTrue(permission_service::check((int) $other->id, action::SYLLABUS_EDIT, $draft)->allowed);
    }

    /**
     * A delivery remitted by a collaborator whose assignment ends while pending is decided by the lead, whose own
     * authority is checked at that instant.
     *
     * Criterios: CA-EQU-07.4
     */
    public function test_lead_decides_a_delivery_whose_author_ended(): void {
        $pending = $this->delivery('pending');
        $this->clock->set_to($this->bogota('2027-07-01 08:00:00'));
        $this->assert_check(decision::REASON_EXPIRED, 'julian', action::DELIVERY_WITHDRAW, $pending);
        $this->assert_check(null, 'andres', action::DELIVERY_DECIDE, $pending);

        // A substitution current at that instant displaces the principal: the authority is the one of the moment.
        $this->generator()->create_assignment(['userid' => $this->user('laura'), 'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->unit('cba'), 'principalid' => $this->pilot['assignments']['andres']->id,
            'startdate' => '2027-07-01', 'enddate' => '2027-07-10']);
        $this->assert_check(decision::REASON_SUBSTITUTED, 'andres', action::DELIVERY_DECIDE, $pending);
        $this->assert_check(null, 'laura', action::DELIVERY_DECIDE, $pending);
    }

    /**
     * A decision of the substitute is recorded «en calidad de suplente» of the principal, and stays so after the return.
     *
     * Criterios: CA-EQU-09.4
     */
    public function test_substitute_decision_names_the_principal(): void {
        $this->clock->set_to($this->bogota('2027-01-20 10:00:00'));
        $revid = $this->rap_draft();
        $this->substitution();
        $this->clock->set_to($this->bogota('2027-02-10 10:00:00'));
        rap_service::approve($this->user('andres'), $revid);

        $this->clock->set_to($this->bogota('2027-02-20 10:00:00'));
        $entries = array_values(array_filter(
            recorder::get_for_entity(target::OUTCOME_REVISION, $revid),
            fn(\stdClass $entry): bool => $entry->action === 'rap_approve'
        ));
        $this->assertCount(1, $entries);
        $this->assertSame($this->user('andres'), (int) $entries[0]->actorid);
        $this->assertSame('substitute', $entries[0]->capacity);
        $this->assertSame($this->user('laura'), (int) $entries[0]->details['onbehalfof']);
        $this->assertSame('Laura', \core_user::get_user($entries[0]->details['onbehalfof'])->firstname);
    }

    /**
     * Two sessions opened before midnight of the last day of a substitution: at 00:00:01 only the principal approves.
     *
     * Criterios: CA-EQU-09.7
     */
    public function test_only_the_principal_approves_after_the_last_day(): void {
        $this->clock->set_to($this->bogota('2027-01-20 10:00:00'));
        $revid = $this->rap_draft();
        $this->substitution();
        $this->clock->set_to($this->bogota('2027-02-15 23:59:50'));
        $target = target::outcome_revision($revid);
        $this->assert_check(null, 'andres', action::OUTCOME_APPROVE, $target);
        $this->assert_check(decision::REASON_SUBSTITUTED, 'laura', action::OUTCOME_APPROVE, $target);

        $this->clock->set_to($this->bogota('2027-02-16 00:00:01'));
        try {
            rap_service::approve($this->user('andres'), $revid);
            $this->fail('The substitute approved after the last day');
        } catch (access_denied_exception $e) {
            $this->assertSame(rap_service::DRAFT, target::outcome_revision($revid)->status);
        }
        rap_service::approve($this->user('laura'), $revid);
        $this->assertSame(rap_service::APPROVED, target::outcome_revision($revid)->status);
    }

    /**
     * In a vacancy the syllabus collaborator still writes and submits, and the record waits with nobody able to decide.
     *
     * Criterios: CA-EQU-10.2
     */
    public function test_vacancy_keeps_the_record_pending(): void {
        global $DB;
        $this->vacancy_in_101();
        $draft = $this->revision('10106');
        $this->assertTrue(assignment_service::is_vacant($this->unit('adm')));
        $this->assert_check(null, 'carlos', action::SYLLABUS_EDIT, $draft);
        $this->assert_check(null, 'carlos', action::SYLLABUS_SUBMIT, $draft);

        $pending = $this->revision('10106', 'pending');
        foreach (['laura', 'carlos', 'sofia', 'andres'] as $name) {
            $this->assertFalse(permission_service::check($this->user($name), action::SYLLABUS_DECIDE, $pending)->allowed, $name);
        }
        $this->assertSame('pending', $DB->get_field('local_syllabus_syllabus_rev', 'status', ['id' => $pending->entityid]));
    }

    /**
     * When the curriculum manager registers the dean as academic lead, the vacancy ends, the dean decides the records
     * waiting, and the earlier decisions of Laura stay in the history.
     *
     * Criterios: CA-EQU-10.4
     */
    public function test_new_lead_ends_the_vacancy(): void {
        $this->clock->set_to($this->bogota('2027-05-20 10:00:00'));
        $revid = rap_service::create(
            $this->user('laura'),
            $this->unit('adm'),
            'RAP-01',
            'Formula proyectos ficticios.',
            'Documento curricular ficticio 2026'
        );
        rap_service::approve($this->user('laura'), $revid);
        $this->vacancy_in_101();
        $pending = $this->revision('10106', 'pending');

        $dean = $this->getDataGenerator()->create_user(['firstname' => 'Beatriz', 'lastname' => 'Salazar']);
        assignment_service::assign_institutional($this->user('sofia'), $this->unit('adm'), policy::ROLE_RESPONSIBLE, [
            'userids' => [(int) $dean->id],
            'timestart' => $this->day('2027-06-01'),
            'timeend' => 0,
        ]);
        $this->assertFalse(assignment_service::is_vacant($this->unit('adm')));
        $this->assertSame([], assignment_service::vacant_units_of($this->user('carlos')));
        $this->assertTrue(permission_service::check((int) $dean->id, action::SYLLABUS_DECIDE, $pending)->allowed);

        $approvals = array_filter(
            recorder::get_for_unit($this->unit('adm')),
            fn(\stdClass $entry): bool => $entry->action === 'rap_approve'
        );
        $this->assertCount(1, $approvals);
        $this->assertSame($this->user('laura'), (int) reset($approvals)->actorid);
    }

    /**
     * Only the technical administrator changes the institutional reminder days: a collaborator is denied.
     *
     * Criterios: CA-EQU-11.4
     */
    public function test_collaborator_cannot_change_reminder_days(): void {
        global $CFG;
        require_once($CFG->libdir . '/adminlib.php');
        $this->setUser($this->pilot['users']['carlos']);
        // Without moodle/site:config the settings of the plugin are not even built for the user.
        $page = \admin_get_root(true, false)->locate('local_syllabus');
        $this->assertTrue($page === null || !$page->check_access());
        $this->assertFalse(has_capability('moodle/site:config', \core\context\system::instance()));
        $this->setAdminUser();
        $page = \admin_get_root(true, true)->locate('local_syllabus');
        $this->assertTrue($page->check_access());
        $names = array_map(fn($setting): string => $setting->plugin . '/' . $setting->name, (array) $page->settings);
        $this->assertContains('local_syllabus/reminderdays', $names, implode(', ', $names));
    }

    /**
     * Start of a day in America/Bogota, as the services store it.
     *
     * @param string $date YYYY-MM-DD.
     * @return int
     */
    private function day(string $date): int {
        return \local_syllabus\local\time\institutional_clock::date_start($date);
    }

    /**
     * Laura leaves 101 on 2027-05-31 without replacement; Carlos writes the syllabus of 10106 until 2027-06-30.
     */
    private function vacancy_in_101(): void {
        global $DB;
        $DB->set_field(
            'local_syllabus_assignment',
            'timeend',
            $this->day('2027-05-31'),
            ['id' => $this->pilot['assignments']['laura']->id]
        );
        $this->generator()->create_assignment(['userid' => $this->user('carlos'), 'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $this->unit('adm'), 'subjectid' => $this->pilot['subjects']['10106']->id,
            'startdate' => '2027-05-01', 'enddate' => '2027-06-30']);
        $this->clock->set_to($this->bogota('2027-06-01 00:00:00'));
    }
}
