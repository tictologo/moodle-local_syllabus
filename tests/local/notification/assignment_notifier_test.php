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

namespace local_syllabus\local\notification;

use local_syllabus\local\access\policy;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\time\institutional_clock;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(assignment_notifier::class)]
#[CoversClass(dispatcher::class)]
/**
 * Tests of the notification N9 and of the dispatcher of the catalogue (HU-EQU-11, HU-GEN-06 base).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\notification\assignment_notifier
 * @covers     \local_syllabus\local\notification\dispatcher
 */
final class assignment_notifier_test extends \advanced_testcase {
    /** @var array Pilot records. */
    private array $pilot;

    /**
     * Creates the pilot on 2027-01-10.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->mock_clock_with_frozen((new \DateTimeImmutable('2027-01-10 12:00:00', new \DateTimeZone('America/Bogota')))
            ->getTimestamp());
        $this->pilot = $this->getDataGenerator()->get_plugin_generator('local_syllabus')->create_pilot();
    }

    /**
     * Creating, extending and revoking an assignment notify the person assigned, and nobody else.
     *
     * Criterios: CA-EQU-11.1
     */
    public function test_person_assigned_is_notified(): void {
        $rosa = $this->getDataGenerator()->create_user(['firstname' => 'Rosa', 'lastname' => 'Mejía', 'lang' => 'en']);
        $andres = (int) $this->pilot['users']['andres']->id;
        $sink = $this->redirectMessages();
        [$id] = assignment_service::assign_team($andres, (int) $this->pilot['units']['cba']->id, [
            'userids' => [$rosa->id],
            'subjectids' => [$this->pilot['subjects']['10402']->id],
            'components' => ['inputs'],
            'timestart' => institutional_clock::date_start('2027-02-01'),
            'timeend' => institutional_clock::date_start('2027-03-31'),
        ]);
        assignment_service::extend($andres, $id, institutional_clock::date_start('2027-04-30'));
        assignment_service::revoke($andres, $id, 'Cambio de equipo (ficticio)');
        $messages = $sink->get_messages();
        $sink->close();

        $this->assertCount(3, $messages);
        foreach ($messages as $message) {
            $this->assertSame((int) $rosa->id, (int) $message->useridto);
            $this->assertSame('local_syllabus', $message->component);
            $this->assertSame('assignment', $message->eventtype);
            $this->assertStringContainsString('/local/syllabus/mywork.php', $message->fullmessage);
        }
        // In the language of the recipient.
        $this->assertStringContainsString('inputs collaborator', $messages[0]->subject);
        $this->assertStringContainsString('2027-04-30', $messages[1]->fullmessage);
        $this->assertStringContainsString('Cambio de equipo', $messages[2]->fullmessage);
    }

    /**
     * An inactive recipient gets nothing.
     *
     * Partial coverage of HU-GEN-06 (recipients filtered when sending).
     */
    public function test_inactive_recipient_gets_nothing(): void {
        global $DB;
        $DB->set_field('user', 'suspended', 1, ['id' => $this->pilot['users']['carlos']->id]);
        $sink = $this->redirectMessages();
        $this->assertFalse(assignment_notifier::notify((int) $this->pilot['assignments']['carlos']->id, 'updated'));
        $this->assertTrue(assignment_notifier::notify((int) $this->pilot['assignments']['julian']->id, 'updated'));
        $this->assertCount(1, $sink->get_messages());
        $sink->close();
    }

    /**
     * Every provider of db/messages.php is in the dispatcher, has an event of origin and a name in English and Spanish.
     *
     * Criterios: CA-GEN-06.8
     */
    public function test_providers_are_declared_and_named(): void {
        global $CFG;
        $messageproviders = [];
        require($CFG->dirroot . '/local/syllabus/db/messages.php');
        $this->assertSame(dispatcher::PROVIDERS, array_keys($messageproviders));
        $strings = get_string_manager();
        foreach (array_keys($messageproviders) as $provider) {
            foreach (['en', 'es'] as $lang) {
                $this->assertArrayHasKey('messageprovider:' . $provider, $strings->load_component_strings('local_syllabus', $lang));
            }
        }
        $providers = array_column(get_message_providers(), 'name', 'name');
        $this->assertArrayHasKey('assignment', $providers);
        $this->assertContains(policy::ROLE_SYLLABUSCOLLAB, assignment_service::COMPONENT_ROLES);
    }
}
