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

#[CoversClass(category_link::class)]
/**
 * Tests of the optional link of a unit with Moodle categories (HU-PRO-14; S18).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\unit\category_link
 */
final class category_link_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /** @var int Programme 101. */
    private int $unitid;

    /** @var int Curriculum manager. */
    private int $sofia;

    /**
     * Pilot.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
        $this->unitid = (int) $this->pilot['units']['adm']->id;
        $this->sofia = (int) $this->pilot['users']['sofia']->id;
    }

    /**
     * A unit without links works as always: nothing requires a link.
     *
     * Criterios: CA-PRO-14.1
     */
    public function test_nothing_requires_a_link(): void {
        $this->assertSame([], category_link::for_unit($this->unitid, $this->sofia));
        // The pilot units have subjects and syllabi without any link, and the lead reads them.
        $laura = (int) $this->pilot['users']['laura']->id;
        $this->assertTrue(permission_service::check($laura, action::UNIT_VIEW, target::unit($this->unitid))->allowed);
        $this->assertTrue(permission_service::check(
            $laura,
            action::SYLLABUS_VIEW,
            target::syllabus_revision((int) $this->pilot['revisions']['10106']->id)
        )->allowed);
    }

    /**
     * The curriculum manager links «Diseño 101» as design: it appears in the record and in the history; it can be
     * replaced and removed, a hidden category is refused, and a deleted category shows as not available.
     *
     * Criterios: CA-PRO-14.2
     */
    public function test_manager_links_and_history(): void {
        $design = $this->getDataGenerator()->create_category(['name' => 'Diseño 101 (ficticia)']);
        $offer = $this->getDataGenerator()->create_category(['name' => 'Oferta 101 (ficticia)']);
        category_link::link($this->sofia, $this->unitid, 'design', (int) $design->id);
        category_link::link($this->sofia, $this->unitid, 'offer', (int) $offer->id);
        $links = category_link::for_unit($this->unitid, $this->sofia);
        $this->assertSame(['offer', 'design'], array_column($links, 'purpose'));
        $this->assertSame('Diseño 101 (ficticia)', $links[1]->name);
        $actions = array_column(recorder::get_for_unit($this->unitid), 'action');
        $this->assertContains('category_link', $actions);

        // A hidden category that the manager does not see is refused.
        global $DB;
        $hidden = $this->getDataGenerator()->create_category(['name' => 'Oculta (ficticia)', 'visible' => 0]);
        $hiddencontext = \core\context\coursecat::instance((int) $hidden->id);
        assign_capability(
            'moodle/category:viewhiddencategories',
            CAP_PROHIBIT,
            (int) $DB->get_field('role', 'id', ['shortname' => 'manager']),
            $hiddencontext->id
        );
        try {
            category_link::link($this->sofia, $this->unitid, 'seed', (int) $hidden->id);
            $this->fail('A hidden category was linked.');
        } catch (\local_syllabus\local\validation_exception $e) {
            $this->assertArrayHasKey('categoryid', $e->errors);
        }

        // One per purpose: linking another category replaces it.
        category_link::link($this->sofia, $this->unitid, 'design', (int) $offer->id);
        $this->assertCount(2, category_link::for_unit($this->unitid, $this->sofia));
        category_link::unlink($this->sofia, $this->unitid, 'offer');
        $this->assertContains('category_unlink', array_column(recorder::get_for_unit($this->unitid), 'action'));

        // A category deleted in Moodle keeps the link, shown as not available (E1).
        \core_course_category::get($offer->id, MUST_EXIST, true)->delete_full(false);
        $links = category_link::for_unit($this->unitid, $this->sofia);
        $this->assertCount(1, $links);
        $this->assertNull($links[0]->name);

        try {
            category_link::link($this->sofia, $this->unitid, 'nopurpose', (int) $design->id);
            $this->fail('An unknown purpose must be refused');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('purpose', $e->errors);
        }
    }

    /**
     * The record names a linked category only to a reader who may see it in Moodle: a category hidden after the link,
     * or never visible to the reader, shows as not available, like a deleted one (Codex S16-S19, H2).
     *
     * Criterios: CA-PRO-14.2, CA-PRO-14.4
     */
    public function test_hidden_category_is_not_named(): void {
        $category = $this->getDataGenerator()->create_category(['name' => 'Diseño 101 reservada (ficticia)']);
        category_link::link($this->sofia, $this->unitid, 'design', (int) $category->id);
        $laura = (int) $this->pilot['users']['laura']->id;
        $this->assertTrue(permission_service::check($laura, action::UNIT_VIEW, target::unit($this->unitid))->allowed);
        $this->assertSame('Diseño 101 reservada (ficticia)', category_link::for_unit($this->unitid, $laura)[0]->name);

        // Hidden in Moodle after the link: the lead reads the unit but not the category.
        \core_course_category::get((int) $category->id, MUST_EXIST, true)->hide();
        $links = category_link::for_unit($this->unitid, $laura);
        $this->assertCount(1, $links);
        $this->assertSame((int) $category->id, $links[0]->categoryid);
        $this->assertNull($links[0]->name);
        // The site administrator, who sees hidden categories, still reads its name.
        $admin = (int) get_admin()->id;
        $this->assertSame('Diseño 101 reservada (ficticia)', category_link::for_unit($this->unitid, $admin)[0]->name);
    }

    /**
     * The academic lead and the supervisor cannot create or remove a link.
     *
     * Criterios: CA-PRO-14.3
     */
    public function test_lead_cannot_link(): void {
        $category = $this->getDataGenerator()->create_category();
        category_link::link($this->sofia, $this->unitid, 'seed', (int) $category->id);
        foreach (['laura', 'marta'] as $name) {
            $userid = (int) $this->pilot['users'][$name]->id;
            foreach (
                [
                fn() => category_link::link($userid, $this->unitid, 'history', (int) $category->id),
                fn() => category_link::unlink($userid, $this->unitid, 'seed'),
                ] as $call
            ) {
                try {
                    $call();
                    $this->fail('The link is only for the curriculum manager');
                } catch (access_denied_exception $e) {
                    $this->assertInstanceOf(access_denied_exception::class, $e);
                }
            }
        }
        $this->assertCount(1, category_link::for_unit($this->unitid, $this->sofia));
    }

    /**
     * A user with a Moodle role in the linked category gets no permission on the unit.
     *
     * Criterios: CA-PRO-14.4, CA-GEN-01.8
     */
    public function test_role_in_category_grants_nothing(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_category();
        category_link::link($this->sofia, $this->unitid, 'design', (int) $category->id);
        $user = $this->getDataGenerator()->create_user();
        $manager = (int) $DB->get_field('role', 'id', ['shortname' => 'manager']);
        $this->getDataGenerator()->role_assign($manager, $user->id, \context_coursecat::instance($category->id)->id);
        foreach ([action::UNIT_VIEW, action::UNIT_MANAGE, action::TEAM_VIEW, action::INDICATORS_VIEW] as $act) {
            $this->assertFalse(permission_service::check((int) $user->id, $act, target::unit($this->unitid))->allowed, $act);
        }
    }
}
