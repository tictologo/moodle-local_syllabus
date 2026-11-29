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

namespace local_syllabus\local\syllabus;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(\local_syllabus\local\access\permission_service::class)]
#[CoversClass(syllabus_service::class)]
/**
 * Effective permission on the syllabus, with the matrix of HU-CAR-16 (CA-CAR-16.1 to 16.5).
 *
 * Fictitious data (D-005). The clock is frozen on 2026-12-10 12:00:00 America/Bogota. The receiving programme reads only
 * approved revisions (QN-CAR-6, closed by D-043): its reading of the current revision arrives with the consolidated view
 * (S8), so here only its denial on the draft is checked.
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\access\permission_service
 * @covers     \local_syllabus\local\syllabus\syllabus_service
 */
final class syllabus_permission_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var array<string, int> Users by actor of the matrix. */
    private array $actors = [];

    /**
     * Creates the pilot and one user per actor of the matrix.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2026-12-10 12:00:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $generator->create_pilot_catalogs();
        $this->pilot = $generator->create_pilot();
        $adm = (int) $this->pilot['units']['adm']->id;
        $subject = (int) $this->pilot['subjects']['10106']->id;
        $assigned = function (string $role, int $subjectid = 0) use ($generator, $adm): int {
            $userid = (int) $this->getDataGenerator()->create_user()->id;
            $generator->create_assignment(['userid' => $userid, 'role' => $role, 'unitid' => $adm, 'subjectid' => $subjectid,
                'startdate' => '2026-12-01', 'enddate' => '2026-12-15']);
            return $userid;
        };
        $this->actors = [
            'lead' => (int) $this->pilot['users']['laura']->id,
            'collab' => $assigned(policy::ROLE_SYLLABUSCOLLAB, $subject),
            'supervisor' => $assigned(policy::ROLE_SUPERVISOR),
            'inputcollab' => $assigned(policy::ROLE_INPUTCOLLAB, $subject),
            'crea' => $this->user_with(['local/syllabus:receive']),
            'manager' => (int) $this->pilot['users']['sofia']->id,
            'techadmin' => (int) $generator->create_techadmin()->id,
            'receiving' => (int) $this->pilot['users']['andres']->id,
        ];
    }

    /**
     * A user with a system role that holds the capabilities.
     *
     * @param string[] $capabilities Capabilities.
     * @return int
     */
    private function user_with(array $capabilities): int {
        $context = \core\context\system::instance();
        $roleid = $this->getDataGenerator()->create_role();
        foreach ($capabilities as $capability) {
            assign_capability($capability, CAP_ALLOW, $roleid, $context->id);
        }
        $userid = (int) $this->getDataGenerator()->create_user()->id;
        $this->getDataGenerator()->role_assign($roleid, $userid, $context->id);
        accesslib_clear_all_caches_for_unit_testing();
        return $userid;
    }

    /**
     * Matrix of HU-CAR-16 on the syllabus of 10106: actor, state of the revision, action and expected result.
     *
     * «receiving» is the lead of 104 on the own subject 10106 of 101: a unit that does not own it.
     *
     * @return array
     */
    public static function matrix_provider(): array {
        $rows = [
            'lead' => ['view' => true, 'edit' => true, 'submit' => true, 'decide' => true],
            'collab' => ['view' => true, 'edit' => true, 'submit' => true, 'decide' => false],
            'supervisor' => ['view' => true, 'edit' => false, 'submit' => false, 'decide' => false],
            'inputcollab' => ['view' => false, 'edit' => false, 'submit' => false, 'decide' => false],
            'crea' => ['view' => true, 'edit' => false, 'submit' => false, 'decide' => false],
            'manager' => ['view' => true, 'edit' => false, 'submit' => false, 'decide' => false],
            'techadmin' => ['view' => false, 'edit' => false, 'submit' => false, 'decide' => false],
            'receiving' => ['view' => false, 'edit' => false, 'submit' => false, 'decide' => false],
        ];
        $actions = [
            'view' => [action::SYLLABUS_VIEW, 'draft'],
            'edit' => [action::SYLLABUS_EDIT, 'draft'],
            'submit' => [action::SYLLABUS_SUBMIT, 'draft'],
            'decide' => [action::SYLLABUS_DECIDE, 'pending'],
        ];
        $cases = [];
        foreach ($rows as $actor => $expected) {
            foreach ($actions as $name => [$action, $status]) {
                $cases[$actor . ' ' . $name] = [$actor, $action, $status, $expected[$name]];
            }
        }
        return $cases;
    }

    /**
     * Each actor gets on each action the result of the matrix.
     *
     * Criterios: CA-CAR-16.1
     *
     * @dataProvider matrix_provider
     * @param string $actor Actor.
     * @param string $action Action.
     * @param string $status State of the revision.
     * @param bool $expected Expected result.
     */
    #[DataProvider('matrix_provider')]
    public function test_matrix(string $actor, string $action, string $status, bool $expected): void {
        global $DB;
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $DB->set_field(syllabus_service::REVISIONS, 'status', $status, ['id' => $revid]);
        $decision = permission_service::check($this->actors[$actor], $action, target::syllabus_revision($revid));
        $this->assertSame($expected, $decision->allowed, $actor . ' ' . $action . ' ' . $decision->reason);
    }

    /**
     * The lead of 101 is denied every write on the common 10401; the lead of 104 may.
     *
     * Criterios: CA-CAR-16.2
     */
    public function test_common_subject_belongs_to_the_department(): void {
        global $DB;
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $laura = (int) $this->pilot['users']['laura']->id;
        $andres = (int) $this->pilot['users']['andres']->id;
        foreach ([action::SYLLABUS_EDIT, action::SYLLABUS_SUBMIT] as $action) {
            $this->assertFalse(permission_service::check($laura, $action, target::syllabus_revision($revid))->allowed);
            $this->assertTrue(permission_service::check($andres, $action, target::syllabus_revision($revid))->allowed);
        }
        $DB->set_field(syllabus_service::REVISIONS, 'status', 'pending', ['id' => $revid]);
        foreach ([action::SYLLABUS_WITHDRAW, action::SYLLABUS_DECIDE] as $action) {
            $this->assertFalse(permission_service::check($laura, $action, target::syllabus_revision($revid))->allowed);
            $this->assertTrue(permission_service::check($andres, $action, target::syllabus_revision($revid))->allowed);
        }
    }

    /**
     * A suspended lead with a current assignment writes nothing.
     *
     * Criterios: CA-CAR-16.3
     */
    public function test_suspended_user_writes_nothing(): void {
        global $DB;
        $laura = (int) $this->pilot['users']['laura']->id;
        $DB->set_field('user', 'suspended', 1, ['id' => $laura]);
        $revid = (int) $this->pilot['revisions']['10106']->id;
        $this->expectException(access_denied_exception::class);
        syllabus_service::save_section($laura, $revid, 2, ['justification' => 'No']);
    }

    /**
     * A collaborator without a current assignment on the subject cannot open its working revision by direct link, and
     * the attempt is recorded.
     *
     * Criterios: CA-CAR-16.4
     */
    public function test_collaborator_without_assignment(): void {
        $revid = (int) $this->pilot['revisions']['10106']->id;
        // Carlos collaborates on 10401 from 2027-02-01: he has nothing on 10106.
        $carlos = (int) $this->pilot['users']['carlos']->id;
        try {
            syllabus_service::require_view($carlos, $revid);
            $this->fail('Expected a denial');
        } catch (access_denied_exception $e) {
            $entries = \local_syllabus\local\history\recorder::get_for_entity(syllabus_service::ENTITY, $revid);
            $this->assertSame(permission_service::HISTORY_DENIED, end($entries)->action);
        }
        $this->expectException(access_denied_exception::class);
        syllabus_service::require_view($carlos, (int) $this->pilot['revisions']['10401']->id);
    }

    /**
     * CREA reception reads a draft of any unit without editing it.
     *
     * Criterios: CA-CAR-16.5
     */
    public function test_crea_reads_drafts_only(): void {
        foreach (['10106', '10401'] as $code) {
            $revid = (int) $this->pilot['revisions'][$code]->id;
            syllabus_service::require_view($this->actors['crea'], $revid);
            try {
                item_service::add($this->actors['crea'], $revid, item_service::TOPIC, ['title' => 'No']);
                $this->fail('Expected a denial');
            } catch (access_denied_exception $e) {
                $this->assertEmpty(item_service::items($revid, item_service::TOPIC));
            }
        }
    }

    /**
     * The principal lead displaced by a current substitute only reads; the substitute edits (D-015, D-078).
     */
    public function test_substitution_moves_the_edition(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('local_syllabus');
        $substitute = (int) $this->getDataGenerator()->create_user()->id;
        $generator->create_assignment(['userid' => $substitute, 'role' => policy::ROLE_SUBSTITUTE,
            'unitid' => $this->pilot['units']['adm']->id, 'startdate' => '2026-12-01', 'enddate' => '2026-12-20']);
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10106']->id);
        $this->assertTrue(permission_service::check($this->actors['lead'], action::SYLLABUS_VIEW, $target)->allowed);
        $this->assertFalse(permission_service::check($this->actors['lead'], action::SYLLABUS_EDIT, $target)->allowed);
        $this->assertTrue(permission_service::check($substitute, action::SYLLABUS_EDIT, $target)->allowed);
    }

    /**
     * A draft of an archived subject is read only.
     */
    public function test_archived_subject_is_read_only(): void {
        global $DB;
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->pilot['subjects']['10106']->id]);
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10106']->id);
        $this->assertTrue(permission_service::check($this->actors['lead'], action::SYLLABUS_VIEW, $target)->allowed);
        $this->assertFalse(permission_service::check($this->actors['lead'], action::SYLLABUS_EDIT, $target)->allowed);
    }
}
