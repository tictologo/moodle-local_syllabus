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
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\policy;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(rap_service::class)]
/**
 * RAP of a programme and their correspondences with RAI (HU-PRO-10, HU-PRO-11).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\referent\rap_service
 */
final class rap_service_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var int Programme 101. */
    private int $unitid;

    /** @var string Curricular document cited. */
    private const DOC = 'Proyecto educativo del programa (ficticio) 2026';

    /**
     * Creates the pilot on 2027-03-10 12:00 Bogota.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-03-10 12:00:00', institutional_clock::timezone()))
            ->getTimestamp());
        $this->pilot = $this->generator()->create_pilot();
        $this->unitid = (int) $this->pilot['units']['adm']->id;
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
     * Id of a pilot user.
     *
     * @param string $name Short name.
     * @return int
     */
    private function user(string $name): int {
        return (int) $this->pilot['users'][$name]->id;
    }

    /**
     * An approved RAP of 101.
     *
     * @param string $code Code.
     * @return int Revision id.
     */
    private function approved_rap(string $code = 'RAP-01'): int {
        $revid = rap_service::create($this->user('laura'), $this->unitid, $code, 'Formula proyectos ficticios.', self::DOC);
        rap_service::approve($this->user('laura'), $revid);
        return $revid;
    }

    /**
     * A RAI loaded by the technical administrator and, if asked, verified by the curriculum manager.
     *
     * @param string $code Code.
     * @param bool $verify Whether the manager verifies it.
     * @return int Id of the outcome.
     */
    private function rai(string $code, bool $verify = true): int {
        global $DB;
        $techadmin = $this->generator()->create_techadmin(['username' => 'tomas_' . strtolower($code)]);
        $outcomeid = catalog_service::create_rai(
            (int) $techadmin->id,
            $code,
            'Comunica ideas con claridad (ficticio).',
            'Acuerdo institucional ficticio 01'
        );
        if ($verify) {
            $revid = (int) $DB->get_field('local_syllabus_outcome_rev', 'id', ['outcomeid' => $outcomeid, 'revnum' => 1]);
            catalog_service::verify_rai($this->user('sofia'), $revid);
        }
        return $outcomeid;
    }

    /**
     * Current revision of an outcome.
     *
     * @param int $outcomeid Outcome.
     * @return int
     */
    private function current(int $outcomeid): int {
        global $DB;
        return (int) $DB->get_field('local_syllabus_outcome', 'currentrevid', ['id' => $outcomeid]);
    }

    /**
     * The academic lead registers RAP-01 citing the curricular document and approves it.
     *
     * Criterios: CA-PRO-10.1
     */
    public function test_lead_registers_and_approves(): void {
        $revid = rap_service::create($this->user('laura'), $this->unitid, 'RAP-01', 'Formula proyectos ficticios.', self::DOC);
        $this->assertFalse(rap_service::is_selectable($revid, $this->unitid));
        rap_service::approve($this->user('laura'), $revid);

        $revision = rap_service::get_revision($revid);
        $this->assertSame(rap_service::APPROVED, $revision->status);
        $this->assertSame(1, (int) $revision->revnum);
        $this->assertSame($revid, (int) $revision->currentrevid);
        $this->assertTrue(rap_service::is_selectable($revid, $this->unitid));
        $this->assertFalse(rap_service::is_selectable($revid, (int) $this->pilot['units']['cba']->id));
        $actions = array_map(fn($e) => [$e->action, (int) $e->actorid], recorder::get_for_entity(target::OUTCOME_REVISION, $revid));
        $this->assertSame([['rap_create', $this->user('laura')], ['rap_approve', $this->user('laura')]], $actions);
    }

    /**
     * A RAP in draft is not selectable, and one without the curricular document is not approved.
     *
     * Criterios: CA-PRO-10.2
     */
    public function test_draft_or_uncited_rap_is_not_approved_nor_selectable(): void {
        $revid = rap_service::create($this->user('laura'), $this->unitid, 'RAP-02', 'Analiza mercados ficticios.', '');
        $this->assertArrayNotHasKey($revid, rap_service::selectable($this->unitid));
        try {
            rap_service::approve($this->user('laura'), $revid);
            $this->fail('A RAP without citation was approved');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('sourcedoc', $e->errors);
        }
        $this->assertSame(rap_service::DRAFT, rap_service::get_revision($revid)->status);
    }

    /**
     * Approving revision 2 supersedes revision 1, which keeps its text for whoever used it.
     *
     * Criterios: CA-PRO-10.3
     */
    public function test_new_revision_keeps_the_used_one(): void {
        $first = $this->approved_rap();
        $before = rap_service::get_revision($first);
        $second = rap_service::new_revision($this->user('laura'), $first);
        $this->assertSame($second, rap_service::new_revision($this->user('laura'), $first), 'Only one draft per RAP');
        rap_service::update_draft($this->user('laura'), $second, 'Formula y evalúa proyectos ficticios.', self::DOC);
        $this->assertTrue(rap_service::is_selectable($first, $this->unitid), 'Revision 1 stays current until 2 is approved');
        rap_service::approve($this->user('laura'), $second);

        $after = rap_service::get_revision($first);
        $this->assertSame(rap_service::SUPERSEDED, $after->status);
        $this->assertSame($before->description, $after->description);
        $this->assertSame($before->contenthash, $after->contenthash);
        $this->assertSame(2, (int) rap_service::get_revision($second)->revnum);
        $this->assertSame([$second], array_keys(rap_service::selectable($this->unitid)));
    }

    /**
     * The text of an approved RAP cannot be edited: only a new revision changes it (C-14, RN-PRO-14).
     *
     * Criterios: CA-PRO-10.4
     */
    public function test_approved_text_is_immutable(): void {
        $revid = $this->approved_rap();
        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('error:rapnotdraft', 'local_syllabus'));
        rap_service::update_draft($this->user('laura'), $revid, 'Texto cambiado.', self::DOC);
    }

    /**
     * The curriculum manager, the technical administrator, a supervisor and the lead of another programme cannot
     * register or approve RAP of 101.
     *
     * Criterios: CA-PRO-10.5
     */
    public function test_others_cannot_register_or_approve(): void {
        $draft = rap_service::create($this->user('laura'), $this->unitid, 'RAP-01', 'Formula proyectos ficticios.', self::DOC);
        $techadmin = $this->generator()->create_techadmin();
        $this->generator()->create_assignment(['userid' => $this->user('marta'), 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->unitid, 'startdate' => '2027-01-01']);
        $other = $this->generator()->create_unit(['code' => '102', 'unittype' => 'program', 'name' => 'Contaduría (ficticio)']);
        $lead = $this->getDataGenerator()->create_user();
        $this->generator()->create_assignment(['userid' => $lead->id, 'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $other->id, 'startdate' => '2027-01-01']);

        foreach (
            ['sofia' => $this->user('sofia'), 'tomas' => (int) $techadmin->id, 'marta' => $this->user('marta'),
                'otherlead' => (int) $lead->id] as $name => $userid
        ) {
            try {
                rap_service::create($userid, $this->unitid, 'RAP-9' . strlen($name), 'Texto ficticio.', self::DOC);
                $this->fail($name . ' registered a RAP');
            } catch (access_denied_exception $e) {
                $decision = permission_service::check($userid, action::OUTCOME_EDIT, target::new_outcome($this->unitid));
                $this->assertFalse($decision->allowed);
            }
            try {
                rap_service::approve($userid, $draft);
                $this->fail($name . ' approved a RAP');
            } catch (access_denied_exception $e) {
                $this->assertSame(rap_service::DRAFT, rap_service::get_revision($draft)->status);
            }
        }
        // The supervisor and the curriculum manager read them (capabilities.md, matrix).
        $unit = target::unit($this->unitid);
        $this->assertTrue(permission_service::check($this->user('marta'), action::REFERENT_VIEW, $unit)->allowed);
        $this->assertTrue(permission_service::check($this->user('sofia'), action::REFERENT_VIEW, $unit)->allowed);
    }

    /**
     * Two RAP with the same code in the same programme are rejected; in another programme the code is free.
     *
     * Criterios: CA-PRO-10.6
     */
    public function test_code_is_unique_in_the_programme(): void {
        $this->approved_rap();
        try {
            rap_service::create($this->user('laura'), $this->unitid, 'RAP-01', 'Otro texto ficticio.', self::DOC);
            $this->fail('A duplicate code was accepted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('code', $e->errors);
        }
        $other = $this->generator()->create_unit(['code' => '102', 'unittype' => 'program', 'name' => 'Contaduría (ficticio)']);
        $this->generator()->create_assignment(['userid' => $this->user('laura'), 'role' => policy::ROLE_RESPONSIBLE,
            'unitid' => $other->id, 'startdate' => '2027-01-01']);
        $this->assertGreaterThan(0, rap_service::create($this->user('laura'), (int) $other->id, 'RAP-01', 'Texto.', self::DOC));
    }

    /**
     * The lead approves the correspondence of RAP-01 revision 1 with a verified RAI revision 1, citing the document.
     *
     * Criterios: CA-PRO-11.1
     */
    public function test_lead_approves_a_correspondence(): void {
        $rap = $this->approved_rap();
        $rai = $this->rai('RAI-01');
        $this->assertSame(1, rap_service::map($this->user('laura'), $rap, [$this->current($rai)], self::DOC));

        $mappings = rap_service::mappings($rap);
        $this->assertCount(1, $mappings);
        $this->assertSame('RAI-01', $mappings[0]->code);
        $this->assertSame(1, (int) $mappings[0]->revnum);
        $this->assertSame(self::DOC, $mappings[0]->sourcedoc);
        $this->assertSame($this->user('laura'), (int) $mappings[0]->usermodified);
        $this->assertGreaterThan(0, (int) $mappings[0]->timecreated);
        $this->assertFalse($mappings[0]->later);
        $entries = recorder::get_for_entity(target::OUTCOME_REVISION, $rap);
        $this->assertSame('rap_map', end($entries)->action);
    }

    /**
     * A RAI without verification or archived does not appear in the selector and the service rejects it.
     *
     * Criterios: CA-PRO-11.2
     */
    public function test_unverified_or_archived_rai_is_rejected(): void {
        global $DB;
        $rap = $this->approved_rap();
        $unverified = $this->rai('RAI-02', false);
        $archived = $this->rai('RAI-03');
        $techadmin = $DB->get_field('user', 'id', ['username' => 'tomas_rai-03']);
        catalog_service::set_rai_archived((int) $techadmin, $archived, true);
        $unverifiedrev = (int) $DB->get_field('local_syllabus_outcome_rev', 'id', ['outcomeid' => $unverified]);
        $archivedrev = $this->current($archived);

        $this->assertArrayNotHasKey($unverifiedrev, catalog_service::selectable_rai());
        $this->assertArrayNotHasKey($archivedrev, catalog_service::selectable_rai());
        foreach ([$unverifiedrev, $archivedrev] as $rairevid) {
            try {
                rap_service::map($this->user('laura'), $rap, [$rairevid], self::DOC);
                $this->fail('A RAI that cannot be chosen was linked');
            } catch (validation_exception $e) {
                $this->assertArrayHasKey('rai', $e->errors);
            }
        }
        $this->assertSame([], rap_service::mappings($rap));
    }

    /**
     * When the RAI passes to revision 2, the correspondence keeps revision 1 and is marked.
     *
     * Criterios: CA-PRO-11.3
     */
    public function test_correspondence_keeps_the_rai_revision(): void {
        global $DB;
        $rap = $this->approved_rap();
        $rai = $this->rai('RAI-01');
        $first = $this->current($rai);
        rap_service::map($this->user('laura'), $rap, [$first], self::DOC);

        $techadmin = (int) $DB->get_field('user', 'id', ['username' => 'tomas_rai-01']);
        $second = catalog_service::revise_rai(
            $techadmin,
            $rai,
            'Comunica ideas con claridad y evidencia (ficticio).',
            'Acuerdo institucional ficticio 02'
        );
        catalog_service::verify_rai($this->user('sofia'), $second);

        $mappings = rap_service::mappings($rap);
        $this->assertSame($first, (int) $mappings[0]->rairevid);
        $this->assertTrue($mappings[0]->later);
        // A new revision of the RAP carries the correspondence with the same RAI revision.
        $next = rap_service::new_revision($this->user('laura'), $rap);
        rap_service::approve($this->user('laura'), $next);
        $this->assertSame([$first], array_map(fn($m) => (int) $m->rairevid, rap_service::mappings($next)));
    }

    /**
     * The curriculum manager, the technical administrator and a supervisor cannot register correspondences, and no
     * operation changes the text of a RAI.
     *
     * Criterios: CA-PRO-11.4
     */
    public function test_others_cannot_map_and_rai_text_is_untouched(): void {
        global $DB;
        $rap = $this->approved_rap();
        $rai = $this->rai('RAI-01');
        $rairev = $this->current($rai);
        $before = $DB->get_record('local_syllabus_outcome_rev', ['id' => $rairev]);
        $this->generator()->create_assignment(['userid' => $this->user('marta'), 'role' => policy::ROLE_SUPERVISOR,
            'unitid' => $this->unitid, 'startdate' => '2027-01-01']);
        $techadmin = (int) $DB->get_field('user', 'id', ['username' => 'tomas_rai-01']);
        foreach ([$this->user('sofia'), $techadmin, $this->user('marta')] as $userid) {
            try {
                rap_service::map($userid, $rap, [$rairev], self::DOC);
                $this->fail('A correspondence was registered by ' . $userid);
            } catch (access_denied_exception $e) {
                $this->assertSame([], rap_service::mappings($rap));
            }
        }
        rap_service::map($this->user('laura'), $rap, [$rairev], self::DOC);
        $this->assertEquals($before, $DB->get_record('local_syllabus_outcome_rev', ['id' => $rairev]));
    }

    /**
     * RAP exist only in the formal programme (D-042), and an archived programme is read only.
     */
    public function test_department_and_archived_programme(): void {
        global $DB;
        $department = (int) $this->pilot['units']['cba']->id;
        $this->assertFalse(permission_service::check(
            $this->user('andres'),
            action::OUTCOME_EDIT,
            target::new_outcome($department)
        )->allowed);
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->unitid]);
        $this->expectException(\moodle_exception::class);
        rap_service::create($this->user('laura'), $this->unitid, 'RAP-01', 'Texto ficticio.', self::DOC);
    }
}
