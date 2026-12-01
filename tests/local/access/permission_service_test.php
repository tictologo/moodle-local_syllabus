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

use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(permission_service::class)]
#[CoversClass(policy::class)]
#[CoversClass(target::class)]
#[CoversClass(decision::class)]
/**
 * Tests of the effective permission service (HU-GEN-01, HU-GEN-02, HU-GEN-03, HU-EQU-08, HU-EQU-14).
 *
 * Every person, unit, subject and date comes from the fictitious pilot case (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\access\permission_service
 * @covers     \local_syllabus\local\access\policy
 * @covers     \local_syllabus\local\access\target
 * @covers     \local_syllabus\local\access\decision
 */
final class permission_service_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /** @var \core\clock|\incrementing_clock|\frozen_clock Frozen clock. */
    private $clock;

    /**
     * Creates the pilot and freezes the clock on 2027-03-10 12:00:00 Bogota, when Carlos and Julián are active.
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
     * @param string $name Short name in the pilot (laura, andres, marta, carlos, julian, sofia).
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * Target of the syllabus revision of a pilot subject, after setting its state.
     *
     * @param string $code Subject code.
     * @param string $status State of the revision.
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
     * @param string $status State of the delivery.
     * @return target
     */
    private function delivery(string $status = 'draft'): target {
        global $DB;
        $id = (int) $this->pilot['deliveries']['10401']->id;
        $DB->set_field('local_syllabus_delivery', 'status', $status, ['id' => $id]);
        return target::delivery($id);
    }

    /**
     * Target of a request of the department 104 (requests arrive in S11; the target is built directly).
     *
     * @param string $status State of the request.
     * @return target
     */
    private function request(string $status): target {
        $unit = $this->pilot['units']['cba'];
        return new target('request', 1, (int) $unit->id, $unit->unittype, 0, 0, $status);
    }

    /**
     * Target of a type that has no loader yet, scoped to a pilot unit (built directly, like requests).
     *
     * @param string $entitytype Entity type.
     * @param string $unit Key of the pilot unit: adm or cba.
     * @param string|null $status State of the record.
     * @return target
     */
    private function scoped(string $entitytype, string $unit, ?string $status = null): target {
        $record = $this->pilot['units'][$unit];
        return new target($entitytype, 1, (int) $record->id, $record->unittype, 0, 0, $status);
    }

    /**
     * Target of a catalogue item, institutional (no unit); id 0 as when it is created.
     *
     * @return target
     */
    private function catalogue(): target {
        return new target('catalog_item', 0, 0, '');
    }

    /**
     * Creates a user with a system role that holds some capabilities.
     *
     * @param string[] $capabilities Capabilities granted.
     * @return int User id.
     */
    private function user_with(array $capabilities): int {
        $generator = $this->getDataGenerator();
        $context = \core\context\system::instance();
        $roleid = $generator->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id);
        }
        $user = $generator->create_user();
        $generator->role_assign($roleid, $user->id, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        return (int) $user->id;
    }

    /**
     * Asserts a denial with its reason.
     *
     * @param string $reason Expected reason.
     * @param decision $decision Decision.
     */
    private function assert_denied(string $reason, decision $decision): void {
        $this->assertFalse($decision->allowed);
        $this->assertSame($reason, $decision->reason);
    }

    /**
     * Checks an action and asserts the result.
     *
     * @param string|null $reason Expected reason of the denial, or null if the action must be allowed.
     * @param int $userid User.
     * @param string $action Action.
     * @param target $target Target.
     * @return decision
     */
    private function assert_check(?string $reason, int $userid, string $action, target $target): decision {
        $decision = permission_service::check($userid, $action, $target);
        $this->assertSame($reason === null, $decision->allowed, $action . ': ' . $decision->reason);
        $this->assertSame($reason, $decision->reason, $action);
        return $decision;
    }

    /**
     * The syllabus collaborator with an active assignment saves a draft of 10401.
     *
     * Criterios: CA-GEN-01.1
     */
    public function test_collaborator_edits_the_draft_of_their_subject(): void {
        $decision = permission_service::require_access($this->user('carlos'), action::SYLLABUS_EDIT, $this->revision('10401'));
        $this->assertTrue($decision->allowed);
        $this->assertSame('collaborator', $decision->capacity);
    }

    /**
     * Suspended, deleted, nologin and guest users are denied even with a current assignment.
     *
     * Criterios: CA-GEN-01.2, CA-EQU-08.2
     */
    public function test_inactive_accounts_are_denied(): void {
        global $DB;
        $carlos = $this->user('carlos');
        $target = $this->revision('10401');

        $DB->set_field('user', 'suspended', 1, ['id' => $carlos]);
        $this->assert_check(decision::REASON_USER, $carlos, action::SYLLABUS_EDIT, $target);
        $this->assert_check(decision::REASON_USER, $carlos, action::SYLLABUS_VIEW, $target);

        $DB->set_field('user', 'suspended', 0, ['id' => $carlos]);
        $DB->set_field('user', 'auth', 'nologin', ['id' => $carlos]);
        $this->assert_check(decision::REASON_USER, $carlos, action::SYLLABUS_EDIT, $target);

        $DB->set_field('user', 'auth', 'manual', ['id' => $carlos]);
        $DB->set_field('user', 'deleted', 1, ['id' => $carlos]);
        $this->assert_check(decision::REASON_USER, $carlos, action::SYLLABUS_EDIT, $target);

        $this->assert_check(decision::REASON_USER, (int) guest_user()->id, action::SYLLABUS_VIEW, $target);
        $this->assert_check(decision::REASON_USER, 0, action::SYLLABUS_VIEW, $target);
    }

    /**
     * Without the entry capability of the role the assignment does not suffice.
     *
     * Criterios: CA-GEN-01.3
     */
    public function test_missing_capability_denies_despite_the_assignment(): void {
        global $CFG;
        $systemid = \core\context\system::instance()->id;
        assign_capability('local/syllabus:contribute', CAP_PROHIBIT, $CFG->defaultuserroleid, $systemid, true);
        accesslib_clear_all_caches_for_unit_testing();

        $decision = permission_service::check($this->user('carlos'), action::SYLLABUS_EDIT, $this->revision('10401'));
        $this->assert_denied(decision::REASON_CAPABILITY, $decision);
    }

    /**
     * An assignment from 2027-02-01 to 2027-03-15 authorises from 00:00:00 of the first day to 23:59:59 of the last one.
     *
     * Criterios: CA-GEN-01.4, CA-GEN-07.2, CA-EQU-06.1, CA-EQU-06.2, CA-EQU-06.3
     */
    public function test_date_boundaries_in_bogota(): void {
        $user = $this->getDataGenerator()->create_user(['timezone' => 'Europe/Madrid']);
        $this->generator()->create_assignment([
            'userid' => $user->id,
            'role' => policy::ROLE_SYLLABUSCOLLAB,
            'unitid' => $this->pilot['units']['cba']->id,
            'subjectid' => $this->pilot['subjects']['10402']->id,
            'startdate' => '2027-02-01',
            'enddate' => '2027-03-15',
        ]);
        $target = $this->revision('10402');
        $expected = [
            '2027-01-31 23:59:59' => decision::REASON_SCHEDULED,
            '2027-02-01 00:00:00' => null,
            '2027-03-15 23:59:59' => null,
            '2027-03-16 00:00:00' => decision::REASON_EXPIRED,
        ];
        foreach ($expected as $instant => $reason) {
            $this->clock->set_to($this->bogota($instant));
            $decision = permission_service::check((int) $user->id, action::SYLLABUS_EDIT, $target);
            $this->assertSame($reason === null, $decision->allowed, $instant);
            $this->assertSame($reason, $decision->reason, $instant);
        }
    }

    /**
     * The collaborator of 10401 cannot edit another subject of 104 nor a subject of 101.
     *
     * Criterios: CA-GEN-01.5, CA-EQU-08.5
     */
    public function test_scope_of_the_assignment(): void {
        $carlos = $this->user('carlos');
        $this->assert_check(decision::REASON_SCOPE, $carlos, action::SYLLABUS_EDIT, $this->revision('10402'));
        $this->assert_check(decision::REASON_SCOPE, $carlos, action::SYLLABUS_EDIT, $this->revision('10106'));

        // The inputs collaborator of 10401 asks for the draft syllabus of 10402.
        $julian = $this->user('julian');
        $this->assert_check(decision::REASON_SCOPE, $julian, action::SYLLABUS_VIEW, $this->revision('10402'));
        $this->assert_check(null, $julian, action::SYLLABUS_VIEW, $this->revision('10401', 'current'));
    }

    /**
     * A pending syllabus cannot be edited by its collaborator: the state decides, not the buttons.
     *
     * Criterios: CA-GEN-01.6
     */
    public function test_state_of_the_record(): void {
        $decision = permission_service::check($this->user('carlos'), action::SYLLABUS_EDIT, $this->revision('10401', 'pending'));
        $this->assert_denied(decision::REASON_STATE, $decision);
        $this->assert_check(null, $this->user('carlos'), action::SYLLABUS_WITHDRAW, $this->revision('10401', 'pending'));
    }

    /**
     * The supervisor reads drafts and history but cannot edit, submit, approve nor send.
     *
     * Criterios: CA-GEN-01.7, CA-GEN-03.2
     */
    public function test_supervisor_only_reads(): void {
        $marta = $this->user('marta');
        $this->assert_check(decision::REASON_ACTION, $marta, action::SYLLABUS_EDIT, $this->revision('10401'));
        $this->assert_check(decision::REASON_ACTION, $marta, action::SYLLABUS_SUBMIT, $this->revision('10401'));
        $this->assert_denied(
            decision::REASON_ACTION,
            permission_service::check($marta, action::SYLLABUS_DECIDE, $this->revision('10401', 'pending'))
        );
        $this->assert_check(decision::REASON_ACTION, $marta, action::REQUEST_SEND, $this->request('draft'));

        $decision = $this->assert_check(null, $marta, action::SYLLABUS_VIEW, $this->revision('10401'));
        $this->assertSame('supervisor', $decision->capacity);
        $this->assert_check(null, $marta, action::HISTORY_VIEW, $this->revision('10401'));
    }

    /**
     * Moodle roles in the linked category, the curriculum manager and the site administrator gain no academic authority.
     *
     * Criterios: CA-GEN-01.8, CA-GEN-03.2, CA-EQU-14.1, CA-EQU-14.2
     */
    public function test_moodle_roles_grant_no_academic_authority(): void {
        global $DB;
        $generator = $this->getDataGenerator();
        $category = $generator->create_category(['name' => 'Facultad ficticia']);
        $catcontext = \core\context\coursecat::instance($category->id);
        $target = $this->revision('10401');
        $pending = $this->revision('10106', 'pending');

        foreach (['manager', 'editingteacher'] as $shortname) {
            $user = $generator->create_user();
            $generator->role_assign((int) $DB->get_field('role', 'id', ['shortname' => $shortname]), $user->id, $catcontext->id);
            $this->assert_check(decision::REASON_SCOPE, (int) $user->id, action::SYLLABUS_VIEW, $target);
            $this->assert_check(decision::REASON_SCOPE, (int) $user->id, action::SYLLABUS_EDIT, $target);
        }

        $admin = (int) get_admin()->id;
        $this->assert_check(decision::REASON_SCOPE, $admin, action::SYLLABUS_DECIDE, $pending);
        $this->assert_check(decision::REASON_CAPABILITY, $admin, action::REQUEST_DECIDE, $this->request('sent'));

        $sofia = $this->user('sofia');
        $this->assert_check(decision::REASON_SCOPE, $sofia, action::SYLLABUS_DECIDE, $pending);
        $this->assert_check(decision::REASON_SCOPE, $sofia, action::DELIVERY_DECIDE, $this->delivery('pending'));
        $programme = target::unit((int) $this->pilot['units']['adm']->id);
        $this->assertSame('manager', $this->assert_check(null, $sofia, action::UNIT_MANAGE, $programme)->capacity);
    }

    /**
     * A revocation between opening the approval form and sending it denies the approval, with no decision.
     *
     * Partial, permission only (story HU-GEN-01, criterion 9); the decision itself arrives with the approval service (S6).
     */
    public function test_revocation_between_opening_and_sending(): void {
        global $DB;
        $andres = $this->user('andres');
        $target = $this->revision('10401', 'pending');
        $this->assert_check(null, $andres, action::SYLLABUS_DECIDE, $target);

        $assignmentid = $this->pilot['assignments']['andres']->id;
        $DB->set_field('local_syllabus_assignment', 'timerevoked', institutional_clock::now(), ['id' => $assignmentid]);
        $this->clock->bump(1);

        try {
            permission_service::require_access($andres, action::SYLLABUS_DECIDE, $target);
            $this->fail('The approval should be denied');
        } catch (access_denied_exception $e) {
            $this->assertSame(0, $DB->count_records('local_syllabus_decision'));
            $this->assertSame('pending', $DB->get_field('local_syllabus_syllabus_rev', 'status', ['id' => $target->entityid]));
            $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, $target->entityid);
            $this->assertSame(decision::REASON_REVOKED, end($entries)->details['reason']);
        }
    }

    /**
     * Saving from a form loaded before the end of the assignment is rejected after midnight.
     *
     * Criterios: CA-EQU-08.1
     */
    public function test_open_session_after_expiry(): void {
        $carlos = $this->user('carlos');
        $this->clock->set_to($this->bogota('2027-03-31 23:59:00'));
        $target = $this->revision('10401');
        $this->assert_check(null, $carlos, action::SYLLABUS_EDIT, $target);

        $this->clock->set_to($this->bogota('2027-04-01 00:00:05'));
        $this->expectException(access_denied_exception::class);
        permission_service::require_access($carlos, action::SYLLABUS_EDIT, $target);
    }

    /**
     * Downloads of the files of a delivery are denied to an expired collaborator and to users of other units.
     *
     * Partial, permission only (HU-GEN-02 criterion 3, HU-EQU-08 criterion 3); the pluginfile entry point arrives in S9.
     */
    public function test_file_download_needs_a_current_assignment(): void {
        $target = $this->delivery();
        $julian = $this->user('julian');
        $this->assert_check(null, $julian, action::FILE_DOWNLOAD, $target);

        $this->clock->set_to($this->bogota('2027-07-01 00:00:00'));
        $this->assert_check(decision::REASON_EXPIRED, $julian, action::FILE_DOWNLOAD, $target);
        $this->assert_check(decision::REASON_SCOPE, $this->user('laura'), action::FILE_DOWNLOAD, $target);

        // An instructional designer has no capability nor assignment in Syllabus (D-035).
        $designer = (int) $this->getDataGenerator()->create_user()->id;
        $this->assert_check(decision::REASON_SCOPE, $designer, action::FILE_DOWNLOAD, $target);
    }

    /**
     * Only the academic lead of the owner unit approves, and the decision is in their name.
     *
     * Criterios: CA-GEN-03.3
     */
    public function test_approval_is_reserved_to_the_academic_lead(): void {
        $target = $this->revision('10401', 'pending');
        $decision = permission_service::require_access($this->user('andres'), action::SYLLABUS_DECIDE, $target);
        $this->assertSame('principal', $decision->capacity);

        $this->assert_check(decision::REASON_SCOPE, $this->user('laura'), action::SYLLABUS_DECIDE, $target);
        $this->assert_check(decision::REASON_ACTION, $this->user('carlos'), action::SYLLABUS_DECIDE, $target);
    }

    /**
     * During a current substitution the principal keeps reading but cannot approve; the substitute can (D-015).
     */
    public function test_substitution_displaces_the_principal(): void {
        $substitute = $this->getDataGenerator()->create_user(['firstname' => 'Elena', 'lastname' => 'Castro']);
        $this->generator()->create_assignment([
            'userid' => $substitute->id,
            'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->pilot['units']['cba']->id,
            'principalid' => $this->pilot['assignments']['andres']->id,
            'startdate' => '2027-03-01',
            'enddate' => '2027-03-20',
        ]);
        $andres = $this->user('andres');
        $target = $this->revision('10401', 'pending');

        $this->assert_check(decision::REASON_SUBSTITUTED, $andres, action::SYLLABUS_DECIDE, $target);
        $this->assert_check(decision::REASON_SUBSTITUTED, $andres, action::REQUEST_SEND, $this->request('draft'));
        $this->assert_check(null, $andres, action::SYLLABUS_VIEW, $target);
        $decision = $this->assert_check(null, (int) $substitute->id, action::SYLLABUS_DECIDE, $target);
        $this->assertSame('substitute', $decision->capacity);

        // The authority returns to the principal on its own when the substitution ends.
        $this->clock->set_to($this->bogota('2027-03-21 00:00:00'));
        $this->assert_check(null, $andres, action::SYLLABUS_DECIDE, $target);
        $this->assert_check(decision::REASON_EXPIRED, (int) $substitute->id, action::SYLLABUS_DECIDE, $target);
    }

    /**
     * Without an academic lead nobody approves, while collaborators with a current assignment keep writing (D-017).
     */
    public function test_vacancy_keeps_collaborators_writing(): void {
        global $DB;
        $assignmentid = $this->pilot['assignments']['andres']->id;
        $DB->set_field('local_syllabus_assignment', 'timerevoked', institutional_clock::now() - 1, ['id' => $assignmentid]);

        $this->assert_check(null, $this->user('carlos'), action::SYLLABUS_EDIT, $this->revision('10401'));
        $pending = $this->revision('10402', 'pending');
        foreach (['andres', 'marta', 'carlos', 'sofia'] as $name) {
            $this->assertFalse(permission_service::check($this->user($name), action::SYLLABUS_DECIDE, $pending)->allowed, $name);
        }
    }

    /**
     * The academic lead writes inputs only when the subject has no inputs collaborator with a current assignment (D-060).
     */
    public function test_lead_edits_inputs_only_without_a_current_collaborator(): void {
        $andres = $this->user('andres');
        $this->assert_check(decision::REASON_ACTION, $andres, action::DELIVERY_EDIT, $this->delivery());

        $this->clock->set_to($this->bogota('2027-07-01 00:00:00'));
        $this->assert_check(null, $andres, action::DELIVERY_EDIT, $this->delivery());
    }

    /**
     * Operations of the formal programme do not exist in a department (D-042).
     */
    public function test_programme_operations_by_unit_type(): void {
        $laura = $this->user('laura');
        $andres = $this->user('andres');
        $programmeactions = [
            action::OUTCOME_EDIT,
            action::OUTCOME_APPROVE,
            action::PLAN_EDIT,
            action::PLAN_APPROVE,
            action::PARTICIPATION_ADOPT,
            action::CONTRIBUTION_CONFIRM,
            action::SUBJECTREQUEST_CREATE,
        ];
        $in = fn(string $action, string $unit): target => $this->scoped(
            policy::rule($action)['targets'][0],
            $unit,
            policy::rule($action)['states'][0] ?? null
        );
        foreach ($programmeactions as $action) {
            $this->assertTrue(permission_service::check($laura, $action, $in($action, 'adm'))->allowed, $action);
            $this->assert_check(decision::REASON_UNITTYPE, $andres, $action, $in($action, 'cba'));
        }
        $attend = action::SUBJECTREQUEST_ATTEND;
        $this->assert_check(null, $andres, $attend, $in($attend, 'cba'));
        $this->assert_check(decision::REASON_UNITTYPE, $laura, $attend, $in($attend, 'adm'));
        $this->assert_check(null, $this->user('sofia'), action::PLAN_VERIFY, $in(action::PLAN_VERIFY, 'adm'));
    }

    /**
     * No capability granted by archetype suffices on its own for an authority action.
     *
     * Criterios: CA-EQU-14.3
     */
    public function test_capabilities_alone_never_approve(): void {
        global $DB;
        $everything = $this->user_with($DB->get_fieldset_select('capabilities', 'name', 'component = ?', ['local_syllabus']));
        $authority = [
            action::ASSIGNMENT_MANAGE_TEAM => target::unit((int) $this->pilot['units']['cba']->id),
            action::SYLLABUS_DECIDE => $this->revision('10401', 'pending'),
            action::DELIVERY_DECIDE => $this->delivery('pending'),
            action::REQUEST_SEND => $this->request('draft'),
            action::PLAN_APPROVE => $this->scoped('plan_rev', 'adm'),
            action::OUTCOME_APPROVE => $this->scoped('outcome_rev', 'adm'),
        ];
        foreach ($authority as $action => $target) {
            $this->assert_check(decision::REASON_SCOPE, $everything, $action, $target);
        }
    }

    /**
     * The collaborator of 10401 cannot read the history of 10402, nor the supervisor of 104 the history of 101.
     *
     * Criterios: CA-GEN-04.6
     */
    public function test_history_view_scope(): void {
        $this->assert_check(null, $this->user('carlos'), action::HISTORY_VIEW, $this->revision('10401'));
        $this->assert_check(decision::REASON_SCOPE, $this->user('carlos'), action::HISTORY_VIEW, $this->revision('10402'));
        $programme = target::unit((int) $this->pilot['units']['adm']->id);
        $this->assert_check(decision::REASON_SCOPE, $this->user('marta'), action::HISTORY_VIEW, $programme);
    }

    /**
     * Closing test of S1: a collaborator with an expired assignment tries to edit; it is denied and recorded.
     *
     * Criterios: CA-EQU-08.1, CA-GEN-01.4
     */
    public function test_closing_expired_collaborator_is_denied_and_recorded(): void {
        global $DB;
        $carlos = $this->user('carlos');
        $target = $this->revision('10401');
        $this->clock->set_to($this->bogota('2027-04-01 00:00:00'));
        $before = $DB->get_record('local_syllabus_syllabus_rev', ['id' => $target->entityid]);

        try {
            permission_service::require_access($carlos, action::SYLLABUS_EDIT, $target);
            $this->fail('The edit should be denied');
        } catch (access_denied_exception $e) {
            $this->assertSame(get_string('error:accessdenied', 'local_syllabus'), $e->getMessage());
            $this->assertStringNotContainsString('10401', $e->getMessage() . $e->debuginfo);
        }

        $this->assertEquals($before, $DB->get_record('local_syllabus_syllabus_rev', ['id' => $target->entityid]));
        $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, $target->entityid);
        $this->assertCount(1, $entries);
        $entry = $entries[0];
        $this->assertSame(permission_service::HISTORY_DENIED, $entry->action);
        $this->assertEquals($carlos, $entry->actorid);
        $this->assertEquals($this->pilot['units']['cba']->id, $entry->unitid);
        $this->assertEquals($this->bogota('2027-04-01 00:00:00'), $entry->timecreated);
        $expected = ['attempted' => action::SYLLABUS_EDIT, 'reason' => decision::REASON_EXPIRED, 'status' => 'draft'];
        $this->assertSame($expected, $entry->details);
        $this->assertSame('2027-04-01 00:00:00', institutional_clock::format((int) $entry->timecreated));
    }

    /**
     * A missing id gets the same denial as an unauthorised one, and allowed checks write nothing.
     *
     * Criterios: CA-GEN-02.4
     */
    public function test_missing_records_are_denied_like_unauthorised_ones(): void {
        global $DB;
        foreach (['unit', 'subject', 'syllabus_revision', 'delivery'] as $loader) {
            try {
                call_user_func([target::class, $loader], 999999);
                $this->fail($loader);
            } catch (access_denied_exception $e) {
                $this->assertSame(get_string('error:accessdenied', 'local_syllabus'), $e->getMessage());
            }
        }
        permission_service::require_access($this->user('carlos'), action::SYLLABUS_VIEW, $this->revision('10401'));
        $this->assertSame(0, $DB->count_records('local_syllabus_history'));
    }

    /**
     * Targets carry the owner unit, subject and state from the database.
     */
    public function test_targets_are_loaded_from_the_server(): void {
        $revision = $this->revision('10401', 'pending');
        $this->assertSame((int) $this->pilot['units']['cba']->id, $revision->unitid);
        $this->assertSame('department', $revision->unittype);
        $this->assertSame((int) $this->pilot['subjects']['10401']->id, $revision->subjectid);
        $this->assertSame('pending', $revision->status);

        $delivery = $this->delivery();
        $this->assertSame((int) $this->pilot['deliveries']['10401']->id, $delivery->deliveryid);
        $this->assertSame('draft', $delivery->status);

        $subject = target::subject((int) $this->pilot['subjects']['10106']->id);
        $this->assertSame('program', $subject->unittype);
        $this->assertSame(target::STATUS_ACTIVE, $subject->status);
    }

    /**
     * An unknown action is a programming error.
     */
    public function test_unknown_action(): void {
        $this->expectException(\coding_exception::class);
        permission_service::check($this->user('carlos'), 'syllabus_delete', $this->revision('10401'));
    }

    /**
     * Permission matrix of docs/diseno/capabilities.md, section 4, on the department 104 and the subject 10401.
     *
     * One user per column: RA (Andrés), SU (Marta), DE, CC (Carlos), CI (Julián), RD, CR, GC (Sofía), AT.
     * While Julián is a current inputs collaborator, the academic lead does not write inputs (D-060).
     *
     * Supports the explicit reviews of HU-GEN-01 (criterion 10) and HU-EQU-08 (criterion 4), which are made on each pull request.
     */
    public function test_permission_matrix(): void {
        $deanery = (int) $this->getDataGenerator()->create_user()->id;
        $this->generator()->create_assignment([
            'userid' => $deanery,
            'role' => policy::ROLE_DEANERY,
            'unitid' => $this->pilot['units']['cba']->id,
            'startdate' => '2026-01-01',
        ]);
        $reviewer = (int) $this->getDataGenerator()->create_user()->id;
        $this->generator()->create_assignment([
            'userid' => $reviewer,
            'role' => policy::ROLE_REVIEWER,
            'unitid' => $this->pilot['units']['cba']->id,
            'subjectid' => $this->pilot['subjects']['10401']->id,
            'deliveryid' => $this->pilot['deliveries']['10401']->id,
            'startdate' => '2027-02-01',
            'enddate' => '2027-04-30',
        ]);
        $actors = [
            'RA' => $this->user('andres'),
            'SU' => $this->user('marta'),
            'DE' => $deanery,
            'CC' => $this->user('carlos'),
            'CI' => $this->user('julian'),
            'RD' => $reviewer,
            'CR' => $this->user_with(['local/syllabus:receive']),
            'GC' => $this->user('sofia'),
            'AT' => $this->user_with(['local/syllabus:managecatalogs', 'local/syllabus:grantexception']),
        ];
        $unit = fn(): target => target::unit((int) $this->pilot['units']['cba']->id);
        $subject = fn(): target => target::subject((int) $this->pilot['subjects']['10401']->id);
        $rev = fn(string $status): \Closure => fn(): target => $this->revision('10401', $status);
        $del = fn(string $status): \Closure => fn(): target => $this->delivery($status);
        $req = fn(string $status): \Closure => fn(): target => $this->request($status);

        // Sofía holds the manager archetype: manageunits, but not managecatalogs (D-070).
        $matrix = [
            action::UNIT_MANAGE => [$unit, ['GC']],
            action::ASSIGNMENT_MANAGE_INSTITUTIONAL => [$unit, ['GC']],
            action::ASSIGNMENT_MANAGE_TEAM => [$unit, ['RA']],
            action::TEAM_VIEW => [$unit, ['RA', 'GC']],
            action::CATALOG_MANAGE => [fn(): target => $this->catalogue(), ['AT']],
            action::CATALOG_VERIFY => [fn(): target => $this->catalogue(), ['GC']],
            action::SUBJECT_CREATE => [$unit, ['RA']],
            action::SUBJECT_VIEW => [$subject, ['RA', 'SU', 'DE', 'CC', 'CI', 'RD', 'CR', 'GC']],
            action::SUBJECT_MANAGE => [$subject, ['RA']],
            action::SUBJECTREQUEST_ATTEND => [fn(): target => $this->scoped('subject_request', 'cba', 'sent'), ['RA']],
            // The inputs collaborator reads the applicable syllabus, not drafts (RN-EQU-18): see test_inputs_collaborator_*.
            action::SYLLABUS_CREATE => [$subject, ['RA']],
            // The curriculum manager reads syllabi by capability (matrix of HU-CAR-16, S7).
            action::SYLLABUS_VIEW => [$rev('draft'), ['RA', 'SU', 'CC', 'CR', 'GC']],
            action::SYLLABUS_EDIT => [$rev('draft'), ['RA', 'CC']],
            action::SYLLABUS_SUBMIT => [$rev('draft'), ['RA', 'CC']],
            action::SYLLABUS_WITHDRAW => [$rev('pending'), ['RA', 'CC']],
            action::SYLLABUS_DECIDE => [$rev('pending'), ['RA']],
            action::SYLLABUS_COPY => [$subject, ['RA']],
            action::SYLLABUS_ALERT => [$rev('current'), ['RA']],
            action::DELIVERY_VIEW => [$del('draft'), ['RA', 'SU', 'CI', 'RD', 'CR']],
            action::DELIVERY_START => [$subject, ['RA']],
            action::DELIVERY_EDIT => [$del('draft'), ['CI']],
            action::DELIVERY_COMMENT => [$del('pending'), ['RA', 'RD']],
            action::DELIVERY_SUBMIT => [$del('draft'), ['CI']],
            // The lead withdraws even with a current inputs collaborator: D-034 prevails over note 13 of the matrix.
            action::DELIVERY_WITHDRAW => [$del('pending'), ['RA', 'CI']],
            action::DELIVERY_DECIDE => [$del('pending'), ['RA']],
            action::DELIVERY_MIGRATE => [$del('approved'), ['RA', 'CI']],
            action::DELIVERY_RELINK => [$del('approved'), ['RA']],
            action::FILE_DOWNLOAD => [$del('approved'), ['RA', 'SU', 'CI', 'RD', 'CR']],
            action::REQUEST_CREATE => [$subject, ['RA']],
            action::REQUEST_VIEW => [$req('draft'), ['RA', 'SU', 'CR', 'GC', 'AT']],
            action::REQUEST_EDIT => [$req('draft'), ['RA']],
            action::REQUEST_SEND => [$req('draft'), ['RA']],
            action::REQUEST_WITHDRAW => [$req('sent'), ['RA']],
            action::REQUEST_CANCEL => [$req('returned'), ['RA']],
            action::REQUEST_EXCEPTION => [$req('draft'), ['AT']],
            action::REQUEST_DECIDE => [$req('sent'), ['CR']],
            action::PACKAGE_VIEW => [fn(): target => $this->scoped('package', 'cba'), ['RA', 'SU', 'CR']],
            action::TRACKING_VIEW => [$unit, ['RA', 'SU', 'CR']],
            action::TRACKING_VIEW_RECEIVED => [$unit, ['RA', 'SU']],
            action::ALERTS_VIEW => [$unit, ['RA', 'SU', 'DE']],
            action::HISTORY_VIEW => [$rev('draft'), ['RA', 'SU', 'CC', 'CI', 'CR', 'GC']],
            action::INDICATORS_VIEW => [$unit, ['RA', 'SU']],
            action::TRACKING_SIMULATE => [$req('sent'), []],
            action::TRACKING_OBSERVE => [$req('admitted'), ['RA']],
        ];

        $programmeonly = [
            action::OUTCOME_EDIT, action::OUTCOME_APPROVE, action::PLAN_VIEW, action::PLAN_EDIT, action::PLAN_APPROVE,
            action::PLAN_VERIFY, action::PARTICIPATION_ADOPT, action::CONTRIBUTION_CONFIRM, action::SUBJECTREQUEST_CREATE,
        ];
        $this->assertEqualsCanonicalizing(action::all(), array_merge(array_keys($matrix), $programmeonly));

        foreach ($matrix as $action => [$factory, $allowed]) {
            $target = $factory();
            foreach ($actors as $column => $userid) {
                $decision = permission_service::check($userid, $action, $target);
                $this->assertSame(in_array($column, $allowed, true), $decision->allowed, "$action / $column: " . $decision->reason);
            }
        }
    }

    /**
     * Site administrators manage catalogues without a role (D-070) and read the rest read-only (D-083); nothing else.
     *
     * The curriculum manager (manager archetype) no longer manages catalogues by default.
     * The catalogue service of S2 adds the criteria of HU-PRO-07 on top of this grant.
     */
    public function test_site_administrator_holds_only_the_catalogue_grant(): void {
        $admin = (int) get_admin()->id;
        $unit = target::unit((int) $this->pilot['units']['cba']->id);

        $catalogue = permission_service::check($admin, action::CATALOG_MANAGE, $this->catalogue());
        $this->assertTrue($catalogue->allowed);
        $this->assertSame(policy::CAPACITY_TECHADMIN, $catalogue->capacity);
        $this->assert_check(decision::REASON_CAPABILITY, $admin, action::REQUEST_EXCEPTION, $this->request('draft'));

        $this->assert_check(decision::REASON_CAPABILITY, $admin, action::CATALOG_VERIFY, $this->catalogue());
        foreach ([action::UNIT_MANAGE, action::ASSIGNMENT_MANAGE_TEAM] as $action) {
            $this->assertFalse(permission_service::check($admin, $action, $unit)->allowed, $action);
        }
        // Reading opens through the read-only view of D-083; acting still needs an assignment.
        foreach ([action::SYLLABUS_VIEW, action::HISTORY_VIEW] as $action) {
            $decision = permission_service::check($admin, $action, $this->revision('10401'));
            $this->assertSame(policy::CAPACITY_ADMINVIEW, $decision->capacity, $action);
        }
        foreach ([action::SYLLABUS_EDIT, action::SYLLABUS_SUBMIT, action::SYLLABUS_DECIDE] as $action) {
            $this->assertFalse(permission_service::check($admin, $action, $this->revision('10401'))->allowed, $action);
        }

        $this->assert_check(decision::REASON_CAPABILITY, $this->user('sofia'), action::CATALOG_MANAGE, $this->catalogue());
    }

    /**
     * Each reading of a site administrator is recorded as admin_view; a user granted no view does not get it, and
     * the read-only view never covers a write nor the files of a delivery (D-083).
     *
     * Criterios: CA-GEN-01.4, CA-GEN-02.4
     */
    public function test_site_administrator_readings_are_recorded(): void {
        global $DB;
        $admin = (int) get_admin()->id;
        $target = $this->revision('10401');
        $decision = permission_service::require_access($admin, action::SYLLABUS_VIEW, $target);
        $this->assertSame(policy::CAPACITY_ADMINVIEW, $decision->capacity);
        $entry = $DB->get_record('local_syllabus_history', ['action' => 'admin_view', 'actorid' => $admin], '*', MUST_EXIST);
        $this->assertEquals($target->entityid, $entry->entityid);
        $this->assertEquals($target->unitid, $entry->unitid);
        $this->assertSame(policy::CAPACITY_ADMINVIEW, $entry->capacity);
        $this->assertSame(action::SYLLABUS_VIEW, json_decode($entry->details)->attempted);

        // A reading by assignment is not recorded as admin_view.
        permission_service::require_access($this->user('andres'), action::SYLLABUS_VIEW, $target);
        $this->assertSame(1, $DB->count_records('local_syllabus_history', ['action' => 'admin_view']));

        // Somebody without the capability is not let through, and a write stays denied for the administrator.
        $nobody = (int) $this->getDataGenerator()->create_user()->id;
        $this->assertFalse(permission_service::check($nobody, action::SYLLABUS_VIEW, $target)->allowed);
        // The files of a delivery are not a reading of viewall: the administrator downloads none (capabilities.md).
        $this->assertTrue(permission_service::check($admin, action::DELIVERY_VIEW, $this->delivery())->allowed);
        $this->assertFalse(permission_service::check($admin, action::FILE_DOWNLOAD, $this->delivery())->allowed);
        $this->expectException(access_denied_exception::class);
        permission_service::require_access($admin, action::SYLLABUS_EDIT, $target);
    }

    /**
     * Every action declares the entity type it expects, and a target of another type is denied.
     *
     * A wrong type is a programming error of the entry point: it is denied, never evaluated (ADR-003).
     */
    public function test_target_type_is_checked(): void {
        foreach (action::all() as $action) {
            $this->assertArrayHasKey('targets', policy::rule($action), $action);
        }
        $carlos = $this->user('carlos');
        $decision = permission_service::check($carlos, action::SYLLABUS_EDIT, $this->delivery());
        $this->assertDebuggingCalled();
        $this->assertFalse($decision->allowed);
        $this->assertSame(decision::REASON_TARGET, $decision->reason);

        $decision = permission_service::check($this->user('sofia'), action::UNIT_MANAGE, $this->catalogue());
        $this->assertDebuggingCalled();
        $this->assertSame(decision::REASON_TARGET, $decision->reason);
        $this->assertTrue(permission_service::check($carlos, action::HISTORY_VIEW, $this->revision('10401'))->allowed);
    }

    /**
     * A missing id is denied with the generic message and recorded in the history like any other denial.
     *
     * Criterios: CA-GEN-02.4
     */
    public function test_missing_target_is_recorded(): void {
        global $DB;
        $carlos = $this->user('carlos');
        try {
            permission_service::require_access_by_id($carlos, action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, 999999);
            $this->fail('A missing revision must be denied');
        } catch (access_denied_exception $e) {
            $this->assertSame(get_string('error:accessdenied', 'local_syllabus'), $e->getMessage());
        }
        // Recorded without attributing it to an entity or unit that was never verified.
        $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, 0);
        $this->assertCount(1, $entries);
        $this->assertSame(permission_service::HISTORY_DENIED, $entries[0]->action);
        $this->assertEquals($carlos, $entries[0]->actorid);
        $this->assertEquals(0, $entries[0]->unitid);
        $expected = [
            'attempted' => action::SYLLABUS_EDIT,
            'reason' => decision::REASON_NOTFOUND,
            'status' => null,
            'requestedid' => 999999,
        ];
        $this->assertSame($expected, $entries[0]->details);
        $this->assertSame([], recorder::get_for_entity(target::SYLLABUS_REVISION, 999999));

        // A record out of scope gives the same message and is recorded on the real record.
        $other = (int) $this->pilot['revisions']['10402']->id;
        try {
            permission_service::require_access_by_id($carlos, action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, $other);
            $this->fail('A revision out of scope must be denied');
        } catch (access_denied_exception $e) {
            $this->assertSame(get_string('error:accessdenied', 'local_syllabus'), $e->getMessage());
        }
        $entries = recorder::get_for_entity(target::SYLLABUS_REVISION, $other);
        $this->assertCount(1, $entries);
        $this->assertSame(decision::REASON_SCOPE, $entries[0]->details['reason']);

        // An existing record goes through the same evaluator and comes back loaded.
        $id = (int) $this->pilot['revisions']['10401']->id;
        $target = permission_service::require_access_by_id($carlos, action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, $id);
        $this->assertSame($id, $target->entityid);
        $this->assertSame(2, $DB->count_records('local_syllabus_history'));

        // An entry point that passes a type the action does not accept is a programming error.
        $this->expectException(\coding_exception::class);
        permission_service::require_access_by_id($carlos, action::SYLLABUS_EDIT, target::DELIVERY, $id);
    }
}
