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

namespace local_syllabus\local\tracking;

use local_syllabus\local\notification\dispatcher;
use local_syllabus\local\request\reception;
use local_syllabus\local\request\request_service;
use local_syllabus\local\syllabus\update_alert;
use local_syllabus\local\validation_exception;
use PHPUnit\Framework\Attributes\CoversClass;

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/../../fixtures/tracking_fixture.php');

#[CoversClass(indicators::class)]
#[CoversClass(update_alert::class)]
#[CoversClass(observation_service::class)]
#[CoversClass(simulated_provider::class)]
#[CoversClass(reception::class)]
#[CoversClass(plan_indicators::class)]
/**
 * Tests of the alerts and indicators of S18: notices of the attention of an observation and of a block (N10),
 * operational indicators, revision used in the view by plan, alert of need of update of a syllabus and the requests of
 * archived units (HU-SEG-06, 09, 13; CA-CAR-13.4; D-096).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_syllabus\local\tracking\indicators
 * @covers     \local_syllabus\local\syllabus\update_alert
 */
final class tracking_alerts_test extends \advanced_testcase {
    use \local_syllabus\fixtures\tracking_fixture;

    /**
     * Builds the scenario.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->preventResetByRollback();
        $this->build_tracking();
    }

    /**
     * The author of an observation is told when CREA responds, with a link to the project.
     *
     * Criterios: CA-SEG-06.2, CA-SEG-06.7
     */
    public function test_author_is_told_of_the_attention(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        $id = observation_service::add($this->andres, $itemid, 'Pedimos ajustar el módulo 2 (ficticio).');
        $sink = $this->redirectMessages();
        observation_service::respond($this->operator, $id, 'Ajustado en la mediación (ficticio).');
        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
        $this->assertSame($this->andres, (int) $messages[0]->useridto);
        $this->assertSame(dispatcher::PROVIDER_ATTENDED, $messages[0]->eventtype);
        $this->assertStringContainsString('10401A', $messages[0]->subject);
        $this->assertStringContainsString('/local/syllabus/tracking_project.php?id=' . $itemid, $messages[0]->fullmessage);
    }

    /**
     * A blocking novelty tells the academic lead of the owner unit (N10); a novelty that does not block, nobody.
     *
     * Criterios: CA-GEN-06.9, CA-SEG-07.1
     */
    public function test_block_notifies_the_lead(): void {
        $itemid = $this->request_item('10401', 'admitted');
        $this->simulate($itemid, 'mediation', 40);
        $sink = $this->redirectMessages();
        simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic', 'reason' => 'Ajuste (ficticio).']);
        $this->assertSame([], $sink->get_messages());
        simulated_provider::add_novelty($this->operator, $itemid, ['elementtype' => 'topic', 'reason' => 'Cambio (ficticio).',
            'blocking' => 1]);
        $messages = $sink->get_messages();
        $sink->close();
        $this->assertCount(1, $messages);
        $this->assertSame($this->andres, (int) $messages[0]->useridto);
        $this->assertSame(dispatcher::PROVIDER_BLOCKED, $messages[0]->eventtype);
    }

    /**
     * A request sent by an archived unit, or with an archived subject, is returned and never admitted (D-096 a).
     *
     * Criterios: CA-SOL-09.2
     */
    public function test_archived_request_is_only_returned(): void {
        global $DB;
        $itemid = $this->request_item('10402', 'sent');
        $requestid = (int) $DB->get_field('local_syllabus_request_item', 'requestid', ['id' => $itemid]);
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $this->pilot['subjects']['10402']->id]);
        $this->assertTrue(reception::archived(request_service::get($requestid)));
        try {
            reception::admit($this->crea, $requestid, 0, reception::CHECKS, false);
            $this->fail('A request of an archived subject must not be admitted');
        } catch (validation_exception $e) {
            $this->assertArrayHasKey('status', $e->errors);
        }
        reception::return($this->crea, $requestid, 0, 'La asignatura está archivada (ficticio).');
        $this->assertSame(request_service::RETURNED, request_service::get($requestid)->status);

        // The same with the unit archived and the subject active.
        $DB->set_field('local_syllabus_subject', 'status', 1, ['id' => $this->pilot['subjects']['10402']->id]);
        $other = $this->request_item('10401', 'sent');
        $otherid = (int) $DB->get_field('local_syllabus_request_item', 'requestid', ['id' => $other]);
        $this->assertFalse(reception::archived(request_service::get($otherid)));
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->pilot['units']['cba']->id]);
        $this->assertTrue(reception::archived(request_service::get($otherid)));
    }

    /**
     * Times of preparation and admissibility in calendar days of Bogotá, from the history.
     *
     * Criterios: CA-SEG-13.1, CA-SEG-13.3
     */
    public function test_times_in_calendar_days(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        // A: created late on 1 March, sent just after midnight on the 4th (3 days), admitted on the 6th (2 days).
        $a = $this->request_at($cba, '2027-03-01 23:30:00');
        $this->history($a, $cba, 'request_send', '2027-03-04 00:30:00');
        $this->history($a, $cba, 'request_admit', '2027-03-06 09:00:00');
        // B: sent on the 2nd (1 day), returned on the 5th (3 days), sent again on the 7th and admitted on the 8th (1 day).
        $b = $this->request_at($cba, '2027-03-01 08:00:00');
        $this->history($b, $cba, 'request_send', '2027-03-02 10:00:00');
        $this->history($b, $cba, 'request_return', '2027-03-05 10:00:00');
        $this->history($b, $cba, 'request_resend', '2027-03-07 10:00:00');
        $this->history($b, $cba, 'request_admit', '2027-03-08 10:00:00');
        // C: in preparation, never sent: it does not count.
        $this->request_at($cba, '2027-03-01 08:00:00');

        $data = indicators::compute([$cba]);
        $this->assertSame(2, $data->requests);
        $this->assertSame(2, $data->preparation->count);
        $this->assertEquals(2.0, $data->preparation->average);
        $this->assertSame(1, $data->preparation->min);
        $this->assertSame(3, $data->preparation->max);
        $this->assertSame(3, $data->admissibility->count);
        $this->assertEquals(2.0, $data->admissibility->average);
        $this->assertEquals(2, $data->admissibility->median);
        $this->assertSame(3, $data->decisions);
        $this->assertSame(1, $data->returned);
        $this->assertSame(2, $data->admitted);
        // Queue and production are of Virtualización: never computed by Syllabus.
        $this->assertNull($data->queue);
        $this->assertNull($data->production);
        $this->assertSame(1, indicators::days(
            $this->epoch('2027-03-01') + 11 * HOURSECS,
            $this->epoch('2027-03-02') - 11 * HOURSECS
        ));
    }

    /**
     * Within a period, a request counts its preparation only if its first sending falls in it, and each decision in it
     * counts its admissibility; a delivery return counts by the date of its decision (Codex S16-S19, H10).
     *
     * Criterios: CA-SEG-13.1, CA-SEG-13.2
     */
    public function test_indicators_of_a_period(): void {
        global $DB;
        $cba = (int) $this->pilot['units']['cba']->id;
        $a = $this->request_at($cba, '2027-03-01 23:30:00');
        $this->history($a, $cba, 'request_send', '2027-03-04 00:30:00');
        $this->history($a, $cba, 'request_admit', '2027-03-06 09:00:00');
        $b = $this->request_at($cba, '2027-03-01 08:00:00');
        $this->history($b, $cba, 'request_send', '2027-03-02 10:00:00');
        $this->history($b, $cba, 'request_return', '2027-03-05 10:00:00');
        $this->history($b, $cba, 'request_resend', '2027-03-07 10:00:00');
        $this->history($b, $cba, 'request_admit', '2027-03-08 10:00:00');

        $day = fn(string $date): int => (new \DateTimeImmutable($date, new \DateTimeZone('America/Bogota')))->getTimestamp();
        $data = indicators::compute([$cba], $day('2027-03-05'));
        $this->assertSame(0, $data->requests);
        $this->assertSame(0, $data->preparation->count);
        $this->assertSame(3, $data->decisions);
        $this->assertSame(1, $data->returned);
        $this->assertSame(3, $data->admissibility->count);

        $data = indicators::compute([$cba], $day('2027-03-06'));
        $this->assertSame(2, $data->decisions);
        $this->assertSame(0, $data->returned);
        $this->assertSame(2, $data->admitted);
        $this->assertSame(0, indicators::compute([$cba], $day('2027-03-09'))->decisions);

        $this->delivery_return($cba, ['coverage' => 1, 'rigor' => 2, 'coherence' => 2, 'intention' => 2, 'grounding' => 2]);
        $this->delivery_return($cba, ['coverage' => 2, 'rigor' => 2, 'coherence' => 1, 'intention' => 2, 'grounding' => 2]);
        $old = (int) $DB->get_field_sql('SELECT MIN(id) FROM {local_syllabus_decision}');
        $DB->set_field('local_syllabus_decision', 'timecreated', $this->epoch('2026-01-10'), ['id' => $old]);
        $returns = indicators::compute([$cba], indicators::since(12, $this->epoch('2027-03-10')))->deliveryreturns;
        $this->assertSame(1, $returns->total);
        $this->assertSame(0, $returns->critical);
        $this->assertSame(1, $returns->noncritical);
        $this->assertSame(2, indicators::compute([$cba])->deliveryreturns->total);
        $this->assertSame($day('2026-03-10'), indicators::since(12, $this->epoch('2027-03-10') + 10 * HOURSECS));
    }

    /**
     * The returns of inputs by insufficiency in a critical criterion are reported apart from the other returns.
     *
     * Criterios: CA-SEG-13.2, CA-INS-09.4
     */
    public function test_critical_returns_apart(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $this->delivery_return($cba, ['coverage' => 1, 'rigor' => 2, 'coherence' => 2, 'intention' => 2, 'grounding' => 2]);
        $this->delivery_return($cba, ['coverage' => 2, 'rigor' => 0, 'coherence' => 1, 'intention' => 2, 'grounding' => 2]);
        $this->delivery_return($cba, ['coverage' => 2, 'rigor' => 2, 'coherence' => 1, 'intention' => 2, 'grounding' => 2]);
        $this->delivery_return((int) $this->pilot['units']['adm']->id, ['coverage' => 0, 'rigor' => 2, 'coherence' => 2,
            'intention' => 2, 'grounding' => 2]);
        $returns = indicators::compute([$cba])->deliveryreturns;
        $this->assertSame(3, $returns->total);
        $this->assertSame(2, $returns->critical);
        $this->assertSame(1, $returns->noncritical);
        $this->assertSame(4, indicators::compute(null)->deliveryreturns->total);
    }

    /**
     * The lead and the supervisor of 104 read only 104, and its figures leave out those of other units; whoever holds the
     * capability of indicators reads every unit.
     *
     * Criterios: CA-SEG-13.4
     */
    public function test_scope_of_the_indicators(): void {
        $cba = (int) $this->pilot['units']['cba']->id;
        $adm = (int) $this->pilot['units']['adm']->id;
        $this->assertSame([$cba], array_keys(indicators::readable_units($this->andres)));
        $this->assertSame([$cba], array_keys(indicators::readable_units($this->marta)));
        $this->assertSame([$adm], array_keys(indicators::readable_units($this->laura)));
        $this->assertSame([], indicators::readable_units($this->carlos));
        $this->assertSame([], indicators::readable_units($this->crea));
        $reception = $this->user_with(['local/syllabus:receive', 'local/syllabus:viewindicators']);
        $this->assertNull(indicators::readable_units($reception));
        $this->assertTrue(indicators::reads_some_unit($this->andres));
        $this->assertTrue(indicators::reads_some_unit($reception));
        $this->assertFalse(indicators::reads_some_unit($this->carlos));
        $this->assertFalse(indicators::reads_some_unit($this->crea));

        // The figures of one unit never include the history of another.
        $request = $this->request_at($cba, '2027-03-01 08:00:00');
        $this->history($request, $cba, 'request_send', '2027-03-02 10:00:00');
        $this->history($request, $cba, 'request_return', '2027-03-03 10:00:00');
        $this->assertSame(1, indicators::compute([$cba])->decisions);
        $other = indicators::compute([$adm]);
        $this->assertSame(0, $other->requests);
        $this->assertSame(0, $other->decisions);
        $this->assertSame(0, $other->returned);
        $this->assertSame(0, $other->preparation->count);
    }

    /**
     * The view by plan shows the revision used by the project, and a common subject with its owner and no actions.
     *
     * Criterios: CA-SEG-09.1, CA-SEG-09.2, CA-SEG-09.3
     */
    public function test_revision_used_in_the_plan(): void {
        global $DB;
        $itemid = $this->request_item('10401', 'admitted', ['context' => $this->participationid]);
        $this->simulate($itemid, 'delivered', 100);
        $plan = $DB->get_record('local_syllabus_plan', ['id' => $this->planid]);
        $entries = [(object) ['participationid' => $this->participationid,
            'subjectid' => (int) $this->pilot['subjects']['10401']->id]];
        $row = plan_indicators::for_entries($plan, $entries)->rows[(int) $this->pilot['subjects']['10401']->id];
        $this->assertSame('10401A r1', \local_syllabus\local\syllabus\syllabus_service::label($row->item, $row->item->subjectcode));
        $this->assertTrue($row->counted);
        // A reference only: the class exposes reading, never a transition between plans (D-022).
        $methods = array_map(
            fn(\ReflectionMethod $m): string => $m->getName(),
            (new \ReflectionClass(plan_indicators::class))->getMethods(\ReflectionMethod::IS_PUBLIC)
        );
        $this->assertSame(['for_entries'], $methods);
    }

    /**
     * The lead records a need of update on the current syllabus: it stays current, and the alert shows its reason,
     * author and date; nobody else records it, nor on a revision that is not current.
     *
     * Criterios: CA-CAR-13.4
     */
    public function test_need_of_update(): void {
        global $DB;
        $revid = (int) $this->pilot['revisions']['10401']->id;
        $id = update_alert::add($this->andres, $revid, 'Cambió la norma de referencia (ficticio).');
        $this->assertSame('current', $DB->get_field('local_syllabus_syllabus_rev', 'status', ['id' => $revid]));
        $alerts = update_alert::for_revision($revid);
        $this->assertCount(1, $alerts);
        $this->assertSame($id, (int) $alerts[0]->id);
        $this->assertSame('Cambió la norma de referencia (ficticio).', $alerts[0]->reason);
        $this->assertSame('Andrés Ruiz', $alerts[0]->author);
        $this->assertSame($this->epoch('2027-03-01'), (int) $alerts[0]->timecreated);
        $this->assertSame('principal', $alerts[0]->capacity);

        foreach ([$this->marta, $this->carlos, $this->laura, $this->crea, $this->sofia] as $userid) {
            $this->assert_denied(fn() => update_alert::add($userid, $revid, 'No (ficticio).'));
        }
        $draft = $this->revision('10401', 'B', 1, 'draft');
        $this->assert_denied(fn() => update_alert::add($this->andres, $draft, 'No (ficticio).'));
        $this->assert_rejected('reason', fn() => update_alert::add($this->andres, $revid, '   '));
        $subjectid = (int) $this->pilot['subjects']['10401']->id;
        $this->assertTrue(update_alert::writable($subjectid));
        $DB->set_field('local_syllabus_subject', 'status', 0, ['id' => $subjectid]);
        // The button, the form and the operation share the condition (Codex S16-S19, H8), while the lead still reads it.
        $this->assertFalse(update_alert::writable($subjectid));
        $this->assertTrue(\local_syllabus\local\access\permission_service::check(
            $this->andres,
            \local_syllabus\local\access\action::SYLLABUS_VIEW,
            \local_syllabus\local\access\target::syllabus_revision($revid)
        )->allowed);
        $this->assertCount(1, update_alert::for_revision($revid));
        $this->assert_rejected('reason', fn() => update_alert::add($this->andres, $revid, 'Archivada (ficticio).'));
        $DB->set_field('local_syllabus_subject', 'status', 1, ['id' => $subjectid]);
        $DB->set_field('local_syllabus_unit', 'status', 0, ['id' => $this->pilot['units']['cba']->id]);
        $this->assertFalse(update_alert::writable($subjectid));
        $this->assertSame(1, $DB->count_records(update_alert::TABLE));
    }

    /**
     * A request of a unit created at a local time.
     *
     * @param int $unitid Unit.
     * @param string $when Local time of Bogotá.
     * @return int Request id.
     */
    private function request_at(int $unitid, string $when): int {
        global $DB;
        $time = (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp();
        return (int) $DB->insert_record('local_syllabus_request', (object) [
            'unitid' => $unitid, 'interventiontype' => 'full', 'grouped' => 0, 'status' => 'draft',
            'timecreated' => $time, 'timemodified' => $time, 'usermodified' => 0,
        ]);
    }

    /**
     * An entry of the history of a request at a local time.
     *
     * @param int $requestid Request.
     * @param int $unitid Unit.
     * @param string $action Action.
     * @param string $when Local time of Bogotá.
     */
    private function history(int $requestid, int $unitid, string $action, string $when): void {
        global $DB;
        $DB->insert_record('local_syllabus_history', (object) [
            'entitytype' => request_service::ENTITY, 'entityid' => $requestid, 'unitid' => $unitid, 'action' => $action,
            'actorid' => $this->crea, 'capacity' => 'crea', 'details' => '{}',
            'timecreated' => (new \DateTimeImmutable($when, new \DateTimeZone('America/Bogota')))->getTimestamp(),
        ]);
    }

    /**
     * A return of a delivery of a unit with the given rubric.
     *
     * @param int $unitid Unit.
     * @param array $rubric Rating by criterion.
     */
    private function delivery_return(int $unitid, array $rubric): void {
        global $DB;
        $decisionid = $DB->insert_record('local_syllabus_decision', (object) [
            'targettype' => 'delivery', 'targetid' => 1, 'unitid' => $unitid, 'action' => 'return',
            'actorid' => $this->andres, 'capacity' => 'principal', 'timecreated' => time(),
        ]);
        foreach ($rubric as $criterion => $rating) {
            $DB->insert_record('local_syllabus_rubric_rating', (object) ['decisionid' => $decisionid,
                'criterion' => $criterion, 'rating' => $rating]);
        }
    }
}
