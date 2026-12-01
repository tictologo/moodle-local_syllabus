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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../lib/behat/behat_base.php');

/**
 * Steps of Syllabus that prepare fictitious scenarios (D-005).
 *
 * @package    local_syllabus
 * @category   test
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_local_syllabus extends behat_base {
    /**
     * Loads the catalogues of the pilot (installed defaults, fictitious faculties and categories) already verified.
     *
     * @Given /^the Syllabus pilot catalogues are verified$/
     */
    public function the_syllabus_pilot_catalogues_are_verified(): void {
        \testing_util::get_data_generator()->get_plugin_generator('local_syllabus')->create_pilot_catalogs();
    }

    /**
     * Creates the fictitious pilot case: units 101 and 104, their subjects, the pilot_ users and their assignments.
     *
     * @Given /^the Syllabus pilot case exists$/
     */
    public function the_syllabus_pilot_case_exists(): void {
        $pilot = \testing_util::get_data_generator()->get_plugin_generator('local_syllabus')->create_pilot();
        // The login step of Behat uses the username as password.
        foreach ($pilot['users'] as $user) {
            update_internal_user_password($user, $user->username);
        }
    }

    /**
     * Creates assignments with dates relative to today in the institutional time zone.
     *
     * Columns: user (username), role, unit (code), subject (code, optional), start and end (days from today, for
     * example -30 or 10; end empty for an open assignment).
     *
     * @Given /^the following Syllabus assignments exist:$/
     * @param \Behat\Gherkin\Node\TableNode $table Assignments.
     */
    public function the_following_syllabus_assignments_exist(\Behat\Gherkin\Node\TableNode $table): void {
        global $DB;
        $generator = \testing_util::get_data_generator()->get_plugin_generator('local_syllabus');
        $clock = \local_syllabus\local\time\institutional_clock::class;
        $day = function (string $offset) use ($clock): int {
            $today = (new \DateTimeImmutable('@' . $clock::now()))->setTimezone($clock::timezone())->setTime(0, 0, 0);
            return $today->modify(((int) $offset >= 0 ? '+' : '') . (int) $offset . ' days')->getTimestamp();
        };
        foreach ($table->getHash() as $row) {
            $code = trim($row['subject'] ?? '');
            $subject = $code === '' ? 0 : $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
            // A disciplinary reviewer is assigned to the latest delivery of its subject (column delivery = yes).
            $delivery = trim($row['delivery'] ?? '') === 'yes' ? $this->latest_delivery((int) $subject) : 0;
            $generator->create_assignment([
                'userid' => $DB->get_field('user', 'id', ['username' => $row['user']], MUST_EXIST),
                'role' => $row['role'],
                'unitid' => $DB->get_field('local_syllabus_unit', 'id', ['code' => $row['unit']], MUST_EXIST),
                'subjectid' => $subject,
                'deliveryid' => $delivery,
                'timestart' => $day($row['start']),
                'timeend' => trim($row['end'] ?? '') === '' ? 0 : $day($row['end']),
            ]);
        }
    }

    /**
     * Ends yesterday the current assignments of a user in a unit, as if their final date had passed (D-017).
     *
     * @Given /^the Syllabus assignments of "(?P<username>[^"]+)" in "(?P<code>\d{3})" ended yesterday$/
     * @param string $username Username.
     * @param string $code Code of the unit.
     */
    public function the_syllabus_assignments_ended_yesterday(string $username, string $code): void {
        global $DB;
        $clock = \local_syllabus\local\time\institutional_clock::class;
        $today = (new \DateTimeImmutable('@' . $clock::now()))->setTimezone($clock::timezone())->setTime(0, 0, 0);
        $userid = $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        foreach ($DB->get_records('local_syllabus_assignment', ['userid' => $userid, 'unitid' => $unitid]) as $assignment) {
            $DB->update_record('local_syllabus_assignment', (object) [
                'id' => $assignment->id,
                'timestart' => $today->modify('-60 days')->getTimestamp(),
                'timeend' => $today->modify('-1 day')->getTimestamp(),
            ]);
        }
    }

    /**
     * Creates an institutional learning outcome whose revision 1 is verified, as if the technical administrator had
     * loaded it and the curriculum manager had verified it (HU-PRO-07, HU-PRO-08).
     *
     * @Given /^the Syllabus RAI "(?P<code>[^"]+)" "(?P<text>[^"]+)" is verified$/
     * @param string $code Code of the RAI.
     * @param string $text Statement.
     */
    public function the_syllabus_rai_is_verified(string $code, string $text): void {
        global $DB;
        $now = \local_syllabus\local\time\institutional_clock::now();
        $outcomeid = $DB->insert_record('local_syllabus_outcome', (object) [
            'kind' => 'rai', 'unitid' => 0, 'code' => $code, 'currentrevid' => 0, 'status' => 1, 'timecreated' => $now,
        ]);
        $revid = $DB->insert_record('local_syllabus_outcome_rev', (object) [
            'outcomeid' => $outcomeid, 'revnum' => 1, 'description' => $text, 'sourcedoc' => 'Acuerdo institucional ficticio',
            'status' => 'approved', 'verification' => 1, 'timeverified' => $now, 'timecreated' => $now, 'timemodified' => $now,
        ]);
        $DB->set_field('local_syllabus_outcome', 'currentrevid', $revid, ['id' => $outcomeid]);
    }

    /**
     * Opens the syllabus of a subject, found by its code: the revision shown or the offer to create it.
     *
     * @Given /^I am on the Syllabus syllabus of "(?P<code>\d{5})"$/
     * @param string $code Code of the subject.
     */
    public function i_am_on_the_syllabus_syllabus_of(string $code): void {
        global $DB;
        $subjectid = $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/syllabus.php?subjectid=' . $subjectid]);
    }

    /**
     * Fills the working revision of a pilot subject as its academic lead, so that it passes every validation.
     *
     * @Given /^the Syllabus syllabus of "(?P<code>\d{5})" is complete for "(?P<username>[^"]+)"$/
     * @param string $code Code of the subject.
     * @param string $username Academic lead of the owner unit.
     */
    public function the_syllabus_syllabus_is_complete(string $code, string $username): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $revid = (int) \local_syllabus\local\syllabus\syllabus_service::shown_revision($subjectid)->id;
        $service = \local_syllabus\local\syllabus\syllabus_service::class;
        $items = \local_syllabus\local\syllabus\item_service::class;
        $service::save_section($userid, $revid, 2, ['justification' => 'Justificación ficticia.']);
        $service::save_section($userid, $revid, 7, ['methodology' => 'Proyectos (ficticio).', 'nospecialcond' => 1]);
        $service::save_section($userid, $revid, 8, ['evalhorizon' => 'Evaluación formativa (ficticia).']);
        $objective = $items::add($userid, $revid, $items::OBJECTIVE, [
            'title' => 'Planear un proyecto (ficticio)',
            'objectivetype' => $items::ESSENTIAL,
            'cognitivelevel' => 'apply',
        ]);
        $topic = $items::add($userid, $revid, $items::TOPIC, ['title' => 'Planeación (ficticia)', 'parentid' => 0]);
        $items::set_links($userid, $topic, $items::LINK_OBJECTIVES, [$objective]);
        $source = $items::add($userid, $revid, $items::SOURCE, [
            'description' => 'Autor ficticio (2020). Gestión de proyectos. Editorial ficticia.',
            'classification' => $items::BASIC,
        ]);
        $items::link_source($userid, $source, $topic, ['chapters' => '1']);
        $strategy = $items::add($userid, $revid, $items::STRATEGY, [
            'catalogitemid' => (int) $DB->get_field('local_syllabus_catalog_item', 'id', ['code' => 'est-01'], MUST_EXIST),
        ]);
        $items::set_links($userid, $strategy, $items::LINK_OBJECTIVES, [$objective]);
    }

    /**
     * Opens the RAP tab of the referents of a programme, found by its code.
     *
     * @Given /^I am on the Syllabus RAP tab of "(?P<code>\d{3})"$/
     * @param string $code Code of the unit.
     */
    public function i_am_on_the_syllabus_rap_tab_of(string $code): void {
        global $DB;
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/referents.php?unitid=' . $unitid . '&tab=rap']);
    }

    /**
     * Opens a page of a unit found by its code: the unit, its study plans, its subjects or its tracking.
     *
     * @Given /^I am on the Syllabus (?P<page>unit|plans|subjects|tracking) page of "(?P<code>\d{3})"$/
     * @param string $page unit, plans, subjects or tracking.
     * @param string $code Code of the unit.
     */
    public function i_am_on_the_syllabus_page_of(string $page, string $code): void {
        global $DB;
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        $path = $page === 'unit' ? '/local/syllabus/unit.php?id=' . $unitid : '/local/syllabus/' . $page . '.php?unitid=' . $unitid;
        $this->execute('behat_general::i_visit', [$path]);
    }

    /**
     * Opens the inbox of approvals.
     *
     * @Given /^I open the Syllabus approvals inbox$/
     */
    public function i_am_on_the_syllabus_approvals_page(): void {
        $this->execute('behat_general::i_visit', ['/local/syllabus/approvals.php']);
    }

    /**
     * Another session decides on the pending revision of a plan while the page of this one is open (HU-APR-10).
     *
     * The decision goes through the service, with a fictitious act in the draft area of the decider.
     *
     * @Given /^the pending Syllabus plan "(?P<code>[^"]+)" is approved by "(?P<username>[^"]+)" in another session$/
     * @param string $code Code of the plan.
     * @param string $username Decider.
     */
    public function the_pending_plan_is_approved_in_another_session(string $code, string $username): void {
        global $DB;
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $planid = (int) $DB->get_field('local_syllabus_plan', 'id', ['code' => $code], MUST_EXIST);
        $revision = $DB->get_record('local_syllabus_plan_rev', ['planid' => $planid, 'status' => 'pending'], '*', MUST_EXIST);
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-otra-sesion.pdf',
        ], "%PDF-1.4\n% acta ficticia\n");
        \local_syllabus\local\workflow\decision_service::approve(
            $userid,
            \local_syllabus\local\workflow\plan_revision_target::TYPE,
            (int) $revision->id,
            ['contenthash' => $revision->contenthash, 'lockversion' => (int) $revision->lockversion],
            ['actdraftitemid' => $draftid, 'selfapproval' => true]
        );
    }

    /**
     * Approves, with a fictitious act in PDF, the pending revision of a study plan (by its code) or of the syllabus of a
     * subject (by its code), as the given academic lead and confirming the self-approval (HU-APR-04, HU-CAR-10).
     *
     * The upload of the act needs JavaScript; this step lets a recorrido without JavaScript reach the approval through
     * the same service as the page.
     *
     * @Given /^the pending Syllabus (plan|syllabus) of "([^"]+)" is approved by "([^"]+)" with a fictitious act$/
     * @param string $kind plan or syllabus.
     * @param string $code Code of the plan or of the subject.
     * @param string $username Decider.
     */
    public function the_pending_record_is_approved_with_a_fictitious_act(string $kind, string $code, string $username): void {
        global $DB;
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        if ($kind === 'plan') {
            $planid = (int) $DB->get_field('local_syllabus_plan', 'id', ['code' => $code], MUST_EXIST);
            $type = \local_syllabus\local\workflow\plan_revision_target::TYPE;
            $revision = $DB->get_record('local_syllabus_plan_rev', ['planid' => $planid, 'status' => 'pending'], '*', MUST_EXIST);
        } else {
            $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
            $type = \local_syllabus\local\workflow\syllabus_revision_target::TYPE;
            $revision = \local_syllabus\local\syllabus\syllabus_service::shown_revision($subjectid);
        }
        $draftid = file_get_unused_draft_itemid();
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($userid)->id,
            'component' => 'user',
            'filearea' => 'draft',
            'itemid' => $draftid,
            'filepath' => '/',
            'filename' => 'acta-ficticia.pdf',
        ], "%PDF-1.4\n% acta ficticia\n");
        \local_syllabus\local\workflow\decision_service::approve(
            $userid,
            $type,
            (int) $revision->id,
            ['contenthash' => (string) $revision->contenthash, 'lockversion' => (int) $revision->lockversion],
            ['actdraftitemid' => $draftid, 'selfapproval' => true, 'acknowledged' => [],
                'formalconfirm' => ($kind === 'syllabus' && ($revision->classification ?? '') === 'formal')]
        );
    }

    /**
     * Makes the working revision of a subject current, as if it had been approved with its act (HU-CAR-10).
     *
     * @Given /^the Syllabus syllabus of "(?P<code>\d{5})" is current$/
     * @param string $code Code of the subject.
     */
    public function the_syllabus_syllabus_is_current(string $code): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $revision = \local_syllabus\local\syllabus\syllabus_service::shown_revision($subjectid);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'current', ['id' => $revision->id]);
        $DB->set_field('local_syllabus_syllabus', 'currentrevid', $revision->id, ['id' => $revision->syllabusid]);
    }

    /**
     * Starts, as the academic lead, a full delivery of the current revision of a subject with one resource that holds
     * a fictitious text file (HU-INS-01, HU-INS-04, HU-INS-05).
     *
     * @Given /^the Syllabus delivery of "(?P<code>\d{5})" started by "(?P<username>[^"]+)" has the file "(?P<filename>[^"]+)"$/
     * @param string $code Code of the subject.
     * @param string $username Academic lead of the owner unit.
     * @param string $filename Name of the file.
     */
    public function the_syllabus_delivery_has_the_file(string $code, string $username, string $filename): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $revid = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subjectid], MUST_EXIST);
        $service = \local_syllabus\local\delivery\delivery_service::class;
        $deliveryid = $service::start($userid, $subjectid, $revid, $service::FULL);
        $now = \local_syllabus\local\time\institutional_clock::now();
        $resourceid = $DB->insert_record('local_syllabus_resource', (object) [
            'deliveryid' => $deliveryid,
            'name' => 'Guía de estudio (ficticia)',
            'typeid' => (int) $DB->get_field('local_syllabus_catalog_item', 'id', ['code' => 'documento'], MUST_EXIST),
            'authorship' => 'Autor ficticio',
            'usecondition' => 'own',
            'intention' => 'Orientar el estudio (ficticio).',
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => $userid,
        ]);
        foreach ($DB->get_fieldset_select($service::TOPICS, 'id', 'deliveryid = ?', [$deliveryid]) as $dtid) {
            $DB->insert_record('local_syllabus_resource_topic', (object) ['resourceid' => $resourceid, 'deliverytopicid' => $dtid]);
        }
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\system::instance()->id,
            'component' => 'local_syllabus',
            'filearea' => \local_syllabus\local\delivery\resource_service::FILEAREA,
            'itemid' => $resourceid,
            'filepath' => '/',
            'filename' => $filename,
        ], 'Contenido ficticio de la guía de estudio.');
    }

    /**
     * Starts, as the academic lead, a full delivery of the current revision of a subject; the inputs collaborator
     * develops every topic with its minimums and submits it, so that it waits for the decision (HU-INS-07).
     *
     * @Given /^the Syllabus delivery of "(?P<code>\d{5})" started by "(?P<lead>[^"]+)" is submitted by "(?P<collab>[^"]+)"$/
     * @param string $code Code of the subject.
     * @param string $lead Academic lead of the owner unit.
     * @param string $collab Inputs collaborator of the subject.
     */
    public function the_syllabus_delivery_is_submitted(string $code, string $lead, string $collab): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $leadid = (int) $DB->get_field('user', 'id', ['username' => $lead], MUST_EXIST);
        $collabid = (int) $DB->get_field('user', 'id', ['username' => $collab], MUST_EXIST);
        $revid = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subjectid], MUST_EXIST);
        $service = \local_syllabus\local\delivery\delivery_service::class;
        $deliveryid = $service::start($leadid, $subjectid, $revid, $service::FULL);
        $minimums = [
            'guidingquestion' => '<p>¿Cómo se planea un proyecto? (ficticia)</p>',
            'development' => '<p>Desarrollo disciplinar ficticio.</p>',
            'example' => '<p>Ejemplo ficticio.</p>',
        ];
        foreach ($DB->get_fieldset_select($service::TOPICS, 'id', 'deliveryid = ?', [$deliveryid]) as $dtid) {
            $version = (int) $DB->get_field($service::TOPICS, 'lockversion', ['id' => $dtid]);
            $service::save_topic($collabid, (int) $dtid, $minimums, $version);
            $service::mark_developed($collabid, (int) $dtid);
        }
        \local_syllabus\local\workflow\decision_service::submit(
            $collabid,
            \local_syllabus\local\workflow\delivery_target::TYPE,
            $deliveryid
        );
    }

    /**
     * Opens the latest delivery of academic inputs of a subject, found by its code.
     *
     * @Given /^I am on the Syllabus delivery of "(?P<code>\d{5})"$/
     * @param string $code Code of the subject.
     */
    public function i_am_on_the_syllabus_delivery_of(string $code): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/delivery.php?id=' . $this->latest_delivery($subjectid)]);
    }

    /**
     * Latest delivery of a subject.
     *
     * @param int $subjectid Subject.
     * @return int
     */
    private function latest_delivery(int $subjectid): int {
        global $DB;
        $ids = $DB->get_fieldset_select('local_syllabus_delivery', 'id', 'subjectid = ? ORDER BY id DESC', [$subjectid]);
        if (!$ids) {
            throw new \coding_exception('No delivery of the subject ' . $subjectid);
        }
        return (int) $ids[0];
    }

    /**
     * Opens the deliveries of academic inputs of a subject, found by its code.
     *
     * @Given /^I am on the Syllabus inputs of "(?P<code>\d{5})"$/
     * @param string $code Code of the subject.
     */
    public function i_am_on_the_syllabus_inputs_of(string $code): void {
        global $DB;
        $subjectid = $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/deliveries.php?subjectid=' . $subjectid]);
    }

    /**
     * Requests the direct link of a file of a resource with the session of the current user, as if the link had been
     * copied from somewhere else, and checks whether the file is served. The request bypasses the page, so that the
     * answer for a denied file (not found) is checked rather than reported as an error of the page (HU-INS-05).
     *
     * @Then /^the direct link of the Syllabus resource file "(?P<filename>[^"]+)" (?P<should>should|should not) serve it$/
     * @param string $filename Name of the file.
     * @param string $should should or should not.
     */
    public function the_direct_link_of_the_resource_file_serves_it(string $filename, string $should): void {
        global $DB;
        $file = $DB->get_record('files', [
            'component' => 'local_syllabus',
            'filearea' => \local_syllabus\local\delivery\resource_service::FILEAREA,
            'filename' => $filename,
        ], '*', MUST_EXIST);
        $url = \core\url::make_pluginfile_url(
            $file->contextid,
            'local_syllabus',
            $file->filearea,
            $file->itemid,
            '/',
            $filename,
            true
        );
        $headers = ['Cookie' => 'MoodleSession=' . $this->getSession()->getCookie('MoodleSession')];
        $response = download_file_content($url->out(false), $headers, null, true);
        $content = get_file_storage()->get_file_by_hash($file->pathnamehash)->get_content();
        $served = $response && (int) $response->status === 200 && $response->results === $content;
        if ($served !== ($should === 'should')) {
            throw new \Behat\Mink\Exception\ExpectationException('The file ' . $filename . ' was '
                . ($served ? '' : 'not ') . 'served (status ' . ($response->status ?? '?') . ')', $this->getSession());
        }
    }

    /**
     * Approves the latest delivery of a subject, pending its decision, with the five criteria of the rubric in sufficient
     * (HU-INS-09), as the academic lead.
     *
     * @Given /^the pending Syllabus delivery of "(?P<code>\d{5})" is approved by "(?P<username>[^"]+)"$/
     * @param string $code Code of the subject.
     * @param string $username Academic lead of the owner unit.
     */
    public function the_pending_syllabus_delivery_is_approved(string $code, string $username): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $userid = (int) $DB->get_field('user', 'id', ['username' => $username], MUST_EXIST);
        $deliveryid = $this->latest_delivery($subjectid);
        $record = $DB->get_record('local_syllabus_delivery', ['id' => $deliveryid], 'contenthash, lockversion', MUST_EXIST);
        $rubric = [];
        foreach (\local_syllabus\local\delivery\rubric::CRITERIA as $criterion) {
            $rubric[$criterion] = ['rating' => \local_syllabus\local\delivery\rubric::SUFFICIENT, 'notes' => '', 'topics' => []];
        }
        \local_syllabus\local\workflow\decision_service::approve(
            $userid,
            \local_syllabus\local\workflow\delivery_target::TYPE,
            $deliveryid,
            ['contenthash' => (string) $record->contenthash, 'lockversion' => (int) $record->lockversion],
            ['rubric' => $rubric, 'acknowledged' => []]
        );
    }

    /**
     * Creates a current study plan of a programme, verified and approved, that takes a subject (HU-PLA-01, 04, 05).
     *
     * @Given /^the Syllabus plan "(?P<plan>[^"]+)" of "(?P<unit>\d{3})" takes "(?P<code>\d{5})"$/
     * @param string $plan Code of the plan.
     * @param string $unit Code of the programme.
     * @param string $code Code of the subject.
     */
    public function the_syllabus_plan_takes(string $plan, string $unit, string $code): void {
        global $DB;
        $unitid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => $unit], MUST_EXIST);
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $now = \local_syllabus\local\time\institutional_clock::now();
        $planid = (int) $DB->insert_record('local_syllabus_plan', (object) [
            'unitid' => $unitid,
            'code' => $plan,
            'name' => 'Plan ' . $plan . ' (ficticio)',
            'actref' => 'Acuerdo ficticio',
            'structureid' => (int) $DB->get_field('local_syllabus_catalog_item', 'id', ['code' => 'semestres'], MUST_EXIST),
            'levels' => 10,
            'classification' => 'current',
            'verification' => 1,
            'currentrevid' => 0,
            'timecreated' => $now,
            'timemodified' => $now,
            'usermodified' => 0,
        ]);
        $revid = (int) $DB->insert_record('local_syllabus_plan_rev', (object) ['planid' => $planid, 'revnum' => 1,
            'status' => 'approved', 'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0]);
        $DB->set_field('local_syllabus_plan', 'currentrevid', $revid, ['id' => $planid]);
        $adopted = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subjectid]);
        $participationid = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $planid,
            'subjectid' => $subjectid, 'adoptedrevid' => $adopted, 'timecreated' => $now]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $revid,
            'participationid' => $participationid, 'planlevel' => 1, 'mandatory' => 1]);
    }

    /**
     * Adds a subject to the approved revision of a plan created with the step above, at a level (HU-PLA-07, 08).
     *
     * @Given /^the Syllabus plan "(?P<plan>[^"]+)" also takes "(?P<code>\d{5})" at level (?P<level>\d+)$/
     * @param string $plan Code of the plan.
     * @param string $code Code of the subject.
     * @param string $level Level.
     */
    public function the_syllabus_plan_also_takes(string $plan, string $code, string $level): void {
        global $DB;
        $record = $DB->get_record('local_syllabus_plan', ['code' => $plan], 'id, currentrevid', MUST_EXIST);
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $adopted = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subjectid]);
        $participationid = (int) $DB->insert_record('local_syllabus_participation', (object) ['planid' => $record->id,
            'subjectid' => $subjectid, 'adoptedrevid' => $adopted,
            'timecreated' => \local_syllabus\local\time\institutional_clock::now()]);
        $DB->insert_record('local_syllabus_plan_entry', (object) ['planrevid' => $record->currentrevid,
            'participationid' => $participationid, 'planlevel' => (int) $level, 'mandatory' => 1]);
    }

    /**
     * Opens the requests to CREA of a subject, found by its code.
     *
     * @Given /^I am on the Syllabus requests of "(?P<code>\d{5})"$/
     * @param string $code Code of the subject.
     */
    public function i_am_on_the_syllabus_requests_of(string $code): void {
        global $DB;
        $subjectid = $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/requests.php?subjectid=' . $subjectid]);
    }

    /**
     * Opens the requests to CREA of a unit, found by its code (AG-48).
     *
     * @Given /^I am on the Syllabus requests of the unit "(?P<code>\d{3})"$/
     * @param string $code Code of the unit.
     */
    public function i_am_on_the_syllabus_requests_of_the_unit(string $code): void {
        global $DB;
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/requests.php?unitid=' . $unitid]);
    }

    /**
     * Opens a request to CREA, found by its project code (D-062).
     *
     * @Given /^I visit the Syllabus request "(?P<code>[0-9A-Z-]+)"$/
     * @param string $code Project code of the request, e.g. 10401A.
     */
    public function i_visit_the_syllabus_request(string $code): void {
        global $DB;
        $requestid = $DB->get_field('local_syllabus_request_item', 'requestid', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/request.php?id=' . $requestid]);
    }

    /**
     * Checks that the public API serves an admitted request to a service user of Virtualización (D-052, HU-SOL-10).
     *
     * @Then /^the Syllabus public API (?P<should>should|should not) serve the admitted request "(?P<code>[0-9A-Z-]+)"$/
     * @param string $should should or should not.
     * @param string $code Project code of the request.
     */
    public function the_syllabus_public_api_serves_the_admitted_request(string $should, string $code): void {
        global $DB;
        $user = $DB->get_record('user', ['username' => 'syllabus_service']);
        if (!$user) {
            $generator = \testing_util::get_data_generator();
            $user = $generator->create_user(['username' => 'syllabus_service']);
            $roleid = $generator->create_role(['shortname' => 'syllabusservice']);
            $systemid = \core\context\system::instance()->id;
            assign_capability('local/syllabus:readadmitted', CAP_ALLOW, $roleid, $systemid, true);
            role_assign($roleid, $user->id, $systemid);
        }
        $codes = array_map(
            fn(\local_syllabus\api\dto\request_summary $summary): string => $summary->requestcode,
            \local_syllabus\api\request::get_admitted(0, (int) $user->id)
        );
        if (in_array($code, $codes, true) !== ($should === 'should')) {
            throw new \Behat\Mink\Exception\ExpectationException(
                "The public API {$should} serve {$code}; it serves: " . implode(', ', $codes),
                $this->getSession()
            );
        }
    }

    /**
     * Opens a study plan, found by its code.
     *
     * @Given /^I am on the Syllabus plan "(?P<code>[^"]+)"$/
     * @param string $code Code of the plan.
     */
    public function i_am_on_the_syllabus_plan(string $code): void {
        global $DB;
        $planid = $DB->get_field('local_syllabus_plan', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/plan.php?id=' . $planid]);
    }

    /**
     * Writes a request of a subject straight into the tables, on its current revision, with the state that the step
     * names; an admitted one may be a context of use of a plan (HU-SEG-01, S13). It does not repeat the flow of S11.
     *
     * @Given /^the Syllabus request of "(?P<code>\d{5})" is (?P<status>draft|sent|admitted)$/
     * @param string $code Code of the subject.
     * @param string $status draft, sent or admitted.
     */
    public function the_syllabus_request_is(string $code, string $status): void {
        $this->insert_request($code, $status, '');
    }

    /**
     * Same as the previous step, with the plan of the programme as context of use of the project.
     *
     * @Given /^the Syllabus request of "(?P<code>\d{5})" is admitted for the plan "(?P<plan>[^"]+)"$/
     * @param string $code Code of the subject.
     * @param string $plan Code of the plan.
     */
    public function the_syllabus_request_is_admitted_for_the_plan(string $code, string $plan): void {
        $this->insert_request($code, 'admitted', $plan);
    }

    /**
     * Inserts the request and its item.
     *
     * @param string $code Code of the subject.
     * @param string $status Status of the request.
     * @param string $plan Plan that is a context of use, or empty.
     */
    private function insert_request(string $code, string $status, string $plan): void {
        global $DB;
        $subject = $DB->get_record('local_syllabus_subject', ['code' => $code], '*', MUST_EXIST);
        $revid = (int) $DB->get_field('local_syllabus_syllabus', 'currentrevid', ['subjectid' => $subject->id], MUST_EXIST);
        $letter = (string) $DB->get_field('local_syllabus_syllabus_rev', 'letter', ['id' => $revid], MUST_EXIST);
        $now = \local_syllabus\local\time\institutional_clock::now();
        $requestid = (int) $DB->insert_record('local_syllabus_request', (object) [
            'unitid' => $subject->unitid, 'interventiontype' => 'full', 'grouped' => 0, 'status' => $status,
            'description' => 'Descripción ficticia', 'desireddate' => 0, 'timesent' => $status === 'draft' ? 0 : $now,
            'timereceived' => $status === 'admitted' ? $now : 0, 'exceptionby' => 0, 'lockversion' => 0,
            'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
        // A later request of the same subject and version takes the next consecutive (D-062).
        $projectcode = $code . $letter;
        if ($DB->record_exists('local_syllabus_request_item', ['code' => $projectcode])) {
            $projectcode .= '-2';
        }
        $itemid = (int) $DB->insert_record('local_syllabus_request_item', (object) [
            'requestid' => $requestid, 'subjectid' => $subject->id, 'code' => $projectcode, 'syllabusrevid' => $revid,
            'deliveryid' => 0, 'nonewinputs' => 0, 'disciplinary' => 0,
            'admissibility' => $status === 'admitted' ? 'admitted' : 'pending',
            'timecreated' => $now, 'timemodified' => $now, 'usermodified' => 0,
        ]);
        if ($plan !== '') {
            $planid = (int) $DB->get_field('local_syllabus_plan', 'id', ['code' => $plan], MUST_EXIST);
            $participationid = (int) $DB->get_field('local_syllabus_participation', 'id', ['planid' => $planid,
                'subjectid' => $subject->id], MUST_EXIST);
            $DB->insert_record('local_syllabus_request_context', (object) ['requestitemid' => $itemid,
                'participationid' => $participationid, 'usemodalityid' => 0, 'modalitywarning' => 0]);
        }
    }

    /**
     * The simulated provider of the pilot registers a state of an admitted project, as its operator does (HU-SEG-02).
     *
     * @Given /^the Syllabus simulated state of "(?P<code>[0-9A-Z-]+)" is "(?P<state>[a-z]+)" at (?P<progress>\d+) percent$/
     * @param string $code Code of the project.
     * @param string $state State of the contract.
     * @param string $progress Percentage.
     */
    public function the_syllabus_simulated_state_is(string $code, string $state, string $progress): void {
        global $DB;
        $itemid = (int) $DB->get_field('local_syllabus_request_item', 'id', ['code' => $code], MUST_EXIST);
        \local_syllabus\local\tracking\simulated_provider::set_state($this->simulation_operator(), $itemid, [
            'state' => $state, 'progress' => (int) $progress,
        ]);
    }

    /**
     * The simulated provider registers a blocking novelty on an admitted project (D-033, HU-SEG-07).
     *
     * @Given /^the Syllabus simulated provider blocks "(?P<code>[0-9A-Z-]+)" because "(?P<reason>[^"]+)"$/
     * @param string $code Code of the project.
     * @param string $reason Reason of the novelty.
     */
    public function the_syllabus_simulated_provider_blocks(string $code, string $reason): void {
        global $DB;
        $item = $DB->get_record('local_syllabus_request_item', ['code' => $code], 'id, syllabusrevid', MUST_EXIST);
        // The novelty names the revision of the project, so that the adoption of a later one attends it (D-092 b).
        \local_syllabus\local\tracking\simulated_provider::add_novelty($this->simulation_operator(), (int) $item->id, [
            'elementtype' => 'topic', 'elementkey' => 'funciones-lineales', 'syllabusrevid' => (int) $item->syllabusrevid,
            'reason' => $reason, 'blocking' => true, 'responsible' => 'Responsable ficticio',
        ]);
    }

    /**
     * Fixes the first version of the academic package of an admitted project, as the admission does (HU-SOL-10).
     *
     * @Given /^the Syllabus package of "(?P<code>[0-9A-Z-]+)" is fixed$/
     * @param string $code Code of the project.
     */
    public function the_syllabus_package_is_fixed(string $code): void {
        global $DB;
        $requestid = (int) $DB->get_field('local_syllabus_request_item', 'requestid', ['code' => $code], MUST_EXIST);
        \local_syllabus\local\request\package_builder::store($requestid, (int) get_admin()->id);
    }

    /**
     * Makes a new revision of the syllabus of a subject its current one, as if it had been approved (HU-SEG-05).
     *
     * @Given /^the Syllabus syllabus of "(?P<code>\d{5})" has the current revision "(?P<letter>[A-Z])" r(?P<revnum>\d+)$/
     * @param string $code Code of the subject.
     * @param string $letter Curricular version.
     * @param string $revnum Revision.
     */
    public function the_syllabus_syllabus_has_the_current_revision(string $code, string $letter, string $revnum): void {
        global $DB;
        $subjectid = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => $code], MUST_EXIST);
        $syllabusid = (int) $DB->get_field('local_syllabus_syllabus', 'id', ['subjectid' => $subjectid], MUST_EXIST);
        $DB->set_field('local_syllabus_syllabus_rev', 'status', 'historic', ['syllabusid' => $syllabusid, 'status' => 'current']);
        $generator = \testing_util::get_data_generator()->get_plugin_generator('local_syllabus');
        $generator->create_syllabus_revision(['subjectid' => $subjectid, 'letter' => $letter, 'revnum' => (int) $revnum,
            'status' => 'current']);
    }

    /**
     * Opens the page of a project of tracking, found by its code, for its owner unit.
     *
     * @Given /^I visit the Syllabus project "(?P<code>[0-9A-Z-]+)"$/
     * @param string $code Code of the project.
     */
    public function i_visit_the_syllabus_project(string $code): void {
        global $DB;
        $itemid = $DB->get_field('local_syllabus_request_item', 'id', ['code' => $code], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/tracking_project.php?id=' . $itemid]);
    }

    /**
     * Opens the page of a project of tracking from a receiving programme, found by its code.
     *
     * @Given /^I visit the Syllabus project "(?P<code>[0-9A-Z-]+)" as the programme "(?P<unit>\d{3})"$/
     * @param string $code Code of the project.
     * @param string $unit Code of the receiving programme.
     */
    public function i_visit_the_syllabus_project_as_the_programme(string $code, string $unit): void {
        global $DB;
        $itemid = $DB->get_field('local_syllabus_request_item', 'id', ['code' => $code], MUST_EXIST);
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $unit], MUST_EXIST);
        $this->execute('behat_general::i_visit', ['/local/syllabus/tracking_project.php?id=' . $itemid . '&unitid=' . $unitid]);
    }

    /**
     * User of the simulated provider: it holds only the capability to simulate, like the operator of the pilot.
     *
     * @return int User id.
     */
    private function simulation_operator(): int {
        global $DB;
        $user = $DB->get_record('user', ['username' => 'syllabus_operator']);
        if (!$user) {
            $generator = \testing_util::get_data_generator();
            $user = $generator->create_user(['username' => 'syllabus_operator']);
            $roleid = $generator->create_role(['shortname' => 'syllabusoperator']);
            $systemid = \core\context\system::instance()->id;
            assign_capability('local/syllabus:simulatetracking', CAP_ALLOW, $roleid, $systemid, true);
            role_assign($roleid, $user->id, $systemid);
        }
        return (int) $user->id;
    }

    /**
     * Checks that the address of a project is denied (or not) to the current user, requesting it with the session as a
     * copied link would be: the denial of the page is checked, not reported as an error of the step (HU-SEG-01, 04).
     *
     * @Then /^the Syllabus address of the project "(?P<code>[0-9A-Z-]+)" (?P<should>should|should not) be denied$/
     * @param string $code Code of the project.
     * @param string $should should or should not.
     */
    public function the_syllabus_address_of_the_project_is_denied(string $code, string $should): void {
        global $DB;
        $itemid = $DB->get_field('local_syllabus_request_item', 'id', ['code' => $code], MUST_EXIST);
        $this->check_denied('/local/syllabus/tracking_project.php?id=' . $itemid, $should === 'should');
    }

    /**
     * Same as the previous step, from a receiving programme.
     *
     * @Then /^the Syllabus address of the project "([0-9A-Z-]+)" as the programme "(\d{3})" (should|should not) be denied$/
     * @param string $code Code of the project.
     * @param string $unit Code of the receiving programme.
     * @param string $should should or should not.
     */
    public function the_syllabus_address_of_the_project_as_a_programme_is_denied(
        string $code,
        string $unit,
        string $should
    ): void {
        global $DB;
        $itemid = $DB->get_field('local_syllabus_request_item', 'id', ['code' => $code], MUST_EXIST);
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $unit], MUST_EXIST);
        $this->check_denied('/local/syllabus/tracking_project.php?id=' . $itemid . '&unitid=' . $unitid, $should === 'should');
    }

    /**
     * Checks that the tracking page of a unit is denied (or not) to the current user.
     *
     * @Then /^the Syllabus address of the tracking of "(?P<unit>\d{3})" (?P<should>should|should not) be denied$/
     * @param string $unit Code of the unit.
     * @param string $should should or should not.
     */
    public function the_syllabus_address_of_the_tracking_is_denied(string $unit, string $should): void {
        global $DB;
        $unitid = $DB->get_field('local_syllabus_unit', 'id', ['code' => $unit], MUST_EXIST);
        $this->check_denied('/local/syllabus/tracking.php?unitid=' . $unitid, $should === 'should');
    }

    /**
     * Checks whether a page of the plugin, by its path under local/syllabus, answers the user with the generic denial.
     *
     * @Then /^the Syllabus page "(?P<path>[a-z_]+\.php)" (?P<should>should|should not) be denied$/
     * @param string $path Script of the plugin, e.g. supervisors.php.
     * @param string $should should or should not.
     */
    public function the_syllabus_page_is_denied(string $path, string $should): void {
        $this->check_denied('/local/syllabus/' . $path, $should === 'should');
    }

    /**
     * Requests an address of the site with the session of the current user and compares the answer with the denial.
     *
     * @param string $path Path from the site root.
     * @param bool $expected Whether the address should be denied.
     */
    private function check_denied(string $path, bool $expected): void {
        global $CFG;
        $headers = ['Cookie' => 'MoodleSession=' . $this->getSession()->getCookie('MoodleSession')];
        $response = download_file_content($CFG->wwwroot . $path, $headers, null, true);
        $body = $response ? (string) $response->results : '';
        $denied = str_contains($body, get_string('error:accessdenied', 'local_syllabus'));
        if ($denied !== $expected) {
            throw new \Behat\Mink\Exception\ExpectationException(
                'The address ' . $path . ' was ' . ($denied ? '' : 'not ') . 'denied (status ' . ($response->status ?? '?') . ')',
                $this->getSession()
            );
        }
    }

    /**
     * Records, as reference data, a qualified registration of a programme whose validity ends some months after today
     * in the institutional time zone (HU-PRO-15).
     *
     * @Given /^the Syllabus programme "(?P<code>\d{3})" has a qualified registration that ends in (?P<months>\d+) months$/
     * @param string $code Code of the programme.
     * @param string $months Months from today.
     */
    public function the_syllabus_programme_has_a_registration(string $code, string $months): void {
        global $DB;
        $unitid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        $clock = \local_syllabus\local\time\institutional_clock::class;
        $today = (new \DateTimeImmutable('@' . $clock::now()))->setTimezone($clock::timezone())->setTime(0, 0, 0);
        $DB->insert_record('local_syllabus_registration', (object) [
            'unitid' => $unitid,
            'resolution' => '00000 (ficticia)',
            'resolutiondate' => $today->modify('-6 years')->getTimestamp(),
            'startdate' => $today->modify('-6 years')->getTimestamp(),
            'expirydate' => $today->modify('+' . (int) $months . ' months')->getTimestamp(),
            'sniesstatus' => 'active',
            'timecreated' => $clock::now(),
            'timemodified' => $clock::now(),
            'usermodified' => 0,
        ]);
    }

    /**
     * Checks whether a page of the plugin about a unit (unitid) answers the user with the generic denial.
     *
     * @Then /^the Syllabus page "(?P<path>[a-z_]+\.php)" of the unit "(?P<code>\d{3})" (?P<should>should|should not) be denied$/
     * @param string $path Script of the plugin.
     * @param string $code Code of the unit.
     * @param string $should should or should not.
     */
    public function the_syllabus_unit_page_is_denied(string $path, string $code, string $should): void {
        global $DB;
        $unitid = (int) $DB->get_field('local_syllabus_unit', 'id', ['code' => $code], MUST_EXIST);
        $this->check_denied('/local/syllabus/' . $path . '?unitid=' . $unitid, $should === 'should');
    }
}
