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
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(permission_service::class)]
/**
 * Tests of the request cache of the effective permission for display (BD-04, S19).
 *
 * The cache only serves to decide which buttons and rows a page shows; an operation always evaluates against the
 * database. Every person, unit and date comes from the fictitious pilot case (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\access\permission_service
 */
final class display_cache_test extends \advanced_testcase {
    /** @var array Pilot records created by the generator. */
    private array $pilot;

    /**
     * Creates the pilot and freezes the clock on 2027-03-10 12:00:00 Bogota, when Carlos and Julián are active.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $when = new \DateTimeImmutable('2027-03-10 12:00:00', new \DateTimeZone('America/Bogota'));
        $this->mock_clock_with_frozen($when->getTimestamp());
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Pairs of action and target that the pages of the pilot evaluate to show their buttons.
     *
     * @return array[] Pairs of action and target.
     */
    private function probes(): array {
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $deliveryid = (int) $this->pilot['deliveries']['10401']->id;
        return [
            [action::UNIT_VIEW, target::unit((int) $this->pilot['units']['cba']->id)],
            [action::UNIT_VIEW, target::unit((int) $this->pilot['units']['adm']->id)],
            [action::SUBJECT_VIEW, target::subject((int) $this->pilot['subjects']['10401']->id)],
            [action::SUBJECT_VIEW, target::subject((int) $this->pilot['subjects']['10106']->id)],
            [action::SYLLABUS_VIEW, target::syllabus_revision($revid)],
            [action::SYLLABUS_EDIT, target::syllabus_revision($revid)],
            [action::SYLLABUS_EDIT, target::syllabus_revision((int) $this->pilot['revisions']['10106']->id)],
            [action::DELIVERY_VIEW, target::delivery($deliveryid)],
            [action::DELIVERY_EDIT, target::delivery($deliveryid)],
        ];
    }

    /**
     * For every person of the pilot, the administrator and an outsider, the display evaluation gives the same answer
     * as the evaluation of an operation, with the same reason and capacity.
     *
     * Criterios: CA-GEN-01.5, CA-GEN-01.6, CA-GEN-01.7
     */
    public function test_display_answers_like_check(): void {
        $users = array_map(fn(\stdClass $user): int => (int) $user->id, $this->pilot['users']);
        $users[] = (int) get_admin()->id;
        $users[] = (int) $this->getDataGenerator()->create_user()->id;
        foreach ($users as $userid) {
            foreach ($this->probes() as [$action, $target]) {
                $expected = permission_service::check($userid, $action, $target);
                // Twice: the second answer comes from the rows kept for display.
                foreach ([1, 2] as $round) {
                    $display = permission_service::check_for_display($userid, $action, $target);
                    $label = "user {$userid}, {$action}, round {$round}";
                    $this->assertSame($expected->allowed, $display->allowed, $label);
                    $this->assertSame($expected->reason, $display->reason, $label);
                    $this->assertSame($expected->capacity, $display->capacity, $label);
                }
            }
        }
    }

    /**
     * A page that shows the buttons of many rows reads the user and the assignments once per unit: the reads of
     * twenty rows are those of one row plus nothing per row, while the evaluation of an operation reads each time.
     *
     * Criterios: ninguno (medición de rendimiento de BD-04, D-098 b)
     */
    public function test_display_reads_once_per_unit(): void {
        global $DB;
        $userid = (int) $this->pilot['users']['andres']->id;
        // As in a page: the user who acts is the session user, whose capabilities Moodle already holds.
        $this->setUser($userid);
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);

        $start = $DB->perf_get_reads();
        permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target);
        $first = $DB->perf_get_reads() - $start;
        $start = $DB->perf_get_reads();
        for ($row = 0; $row < 20; $row++) {
            permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target);
            permission_service::check_for_display($userid, action::SYLLABUS_VIEW, $target);
        }
        $this->assertSame(0, $DB->perf_get_reads() - $start);
        $this->assertGreaterThan(0, $first);

        $start = $DB->perf_get_reads();
        for ($row = 0; $row < 20; $row++) {
            permission_service::check($userid, action::SYLLABUS_EDIT, $target);
        }
        $this->assertGreaterThanOrEqual(20 * 2, $DB->perf_get_reads() - $start);
    }

    /**
     * The evaluation of an operation never reads the rows kept for display: an assignment revoked between the moment
     * the page showed the button and the moment the operation runs is denied, even when the revocation did not go
     * through the service and the page would still show the button.
     *
     * Criterios: CA-GEN-01.9
     */
    public function test_operation_ignores_display_cache(): void {
        global $DB;
        $userid = (int) $this->pilot['users']['carlos']->id;
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $this->assertTrue(permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target)->allowed);

        // Revoked behind the back of the service: the rows kept for display still show the button.
        $DB->set_field('local_syllabus_assignment', 'timerevoked', \core\di::get(\core\clock::class)->time() - 60, [
            'id' => $this->pilot['assignments']['carlos']->id,
        ]);
        $this->assertTrue(permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target)->allowed);
        $this->assertFalse(permission_service::check($userid, action::SYLLABUS_EDIT, $target)->allowed);
        try {
            permission_service::require_access($userid, action::SYLLABUS_EDIT, $target);
            $this->fail('A revoked assignment must be denied');
        } catch (access_denied_exception $e) {
            $this->assertSame(1, $DB->count_records('local_syllabus_history', [
                'actorid' => $userid,
                'action' => permission_service::HISTORY_DENIED,
            ]));
        }
    }

    /**
     * A change of an assignment through the service empties the rows kept for display in the same request, so a page
     * that revokes and then shows its buttons shows them for the new state.
     *
     * Criterios: CA-EQU-06.4
     */
    public function test_revocation_empties_display_cache(): void {
        $userid = (int) $this->pilot['users']['carlos']->id;
        $target = target::syllabus_revision((int) $this->pilot['revisions']['10401']->id);
        $this->assertTrue(permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target)->allowed);

        $this->setAdminUser();
        $andres = (int) $this->pilot['users']['andres']->id;
        assignment_service::revoke($andres, (int) $this->pilot['assignments']['carlos']->id, 'Cambio de equipo (ficticio).');
        $this->assertFalse(permission_service::check_for_display($userid, action::SYLLABUS_EDIT, $target)->allowed);
    }
}
