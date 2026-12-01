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

namespace local_syllabus\form;

use local_syllabus\api\dto\project_status;
use local_syllabus\local\syllabus\syllabus_service;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Simulation of the provider of states: the state of a project, a novelty or the adoption of an updated package
 * (HU-SEG-02, HU-SEG-07, HU-SEG-08, Q-52). Only the
 * operator of the pilot sees it; the services check the capability again.
 *
 * Custom data: itemid, do (simulate, novelty or adopt).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tracking_simulate_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $do = $this->_customdata['do'];
        $mform->addElement('hidden', 'id', $this->_customdata['itemid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'do', $do);
        $mform->setType('do', PARAM_ALPHA);
        if ($do === 'simulate') {
            $states = [];
            foreach (project_status::STATES as $state) {
                $states[$state] = get_string('track:state:' . $state, 'local_syllabus');
            }
            $mform->addElement('select', 'state', get_string('track:state', 'local_syllabus'), $states);
            $mform->setType('state', PARAM_ALPHA);
            $mform->addElement('text', 'progress', get_string('track:progress', 'local_syllabus'), ['size' => 4]);
            $mform->setType('progress', PARAM_INT);
            $mform->setDefault('progress', 0);
            $mform->addElement('text', 'queueposition', get_string('track:queue', 'local_syllabus'), ['size' => 4]);
            $mform->setType('queueposition', PARAM_INT);
            $mform->setDefault('queueposition', 0);
            $dates = ['timeaccepted' => 'track:accepted', 'timestarted' => 'sol:date:production',
                'timecommitted' => 'sol:date:committed'];
            foreach ($dates as $field => $string) {
                $mform->addElement('date_selector', $field, get_string($string, 'local_syllabus'), ['optional' => true]);
            }
            $label = get_string('track:simulate', 'local_syllabus');
        } else if ($do === 'adopt') {
            // On behalf of Virtualización (CA-SEG-08.5): an approved revision and, optionally, a new approved delivery.
            $itemid = (int) $this->_customdata['itemid'];
            $mform->addElement('static', 'adoptnote', '', get_string('track:adopt:note', 'local_syllabus'));
            $mform->addElement(
                'select',
                'syllabusrevid',
                get_string('track:adopt:revision', 'local_syllabus'),
                $this->revisions($itemid, true)
            );
            $mform->setType('syllabusrevid', PARAM_INT);
            $mform->addElement(
                'select',
                'deliveryid',
                get_string('track:adopt:delivery', 'local_syllabus'),
                $this->deliveries($itemid)
            );
            $mform->setType('deliveryid', PARAM_INT);
            $mform->addElement('textarea', 'reason', get_string('track:adopt:reason', 'local_syllabus'), ['rows' => 3]);
            $mform->setType('reason', PARAM_TEXT);
            $mform->addRule('reason', null, 'required', null, 'client');
            $label = get_string('track:adopt', 'local_syllabus');
        } else {
            $mform->addElement('text', 'elementtype', get_string('track:novelty:element', 'local_syllabus'), ['size' => 30]);
            $mform->setType('elementtype', PARAM_TEXT);
            $mform->addRule('elementtype', null, 'required', null, 'client');
            $mform->addElement('text', 'elementkey', get_string('track:novelty:key', 'local_syllabus'), ['size' => 40]);
            $mform->setType('elementkey', PARAM_TEXT);
            $mform->addElement(
                'select',
                'syllabusrevid',
                get_string('track:novelty:revision', 'local_syllabus'),
                $this->revisions((int) $this->_customdata['itemid'])
            );
            $mform->setType('syllabusrevid', PARAM_INT);
            $mform->addElement('textarea', 'reason', get_string('track:novelty:reason', 'local_syllabus'), ['rows' => 3]);
            $mform->setType('reason', PARAM_TEXT);
            $mform->addRule('reason', null, 'required', null, 'client');
            $mform->addElement('text', 'responsible', get_string('track:responsible', 'local_syllabus'), ['size' => 30]);
            $mform->setType('responsible', PARAM_TEXT);
            $mform->addElement('advcheckbox', 'blocking', '', get_string('track:novelty:blockingcheck', 'local_syllabus'));
            $label = get_string('track:novelty:add', 'local_syllabus');
        }
        $this->add_action_buttons(true, $label);
    }

    /**
     * Revisions of the syllabus of the subject of the project, to say on which one the novelty was issued.
     *
     * @param int $itemid Item.
     * @param bool $approved Only the approved revisions (current or historic), without the option none.
     * @return string[] Label by revision; 0 is none.
     */
    private function revisions(int $itemid, bool $approved = false): array {
        global $DB;
        $options = $approved ? [] : [0 => get_string('none')];
        $subject = $DB->get_record_sql(
            "SELECT s.id, s.code
               FROM {local_syllabus_request_item} i
               JOIN {local_syllabus_subject} s ON s.id = i.subjectid
              WHERE i.id = :id",
            ['id' => $itemid]
        );
        if (!$subject) {
            return $options;
        }
        $revisions = $DB->get_records_sql(
            "SELECT v.id, v.letter, v.revnum
               FROM {" . syllabus_service::REVISIONS . "} v
               JOIN {local_syllabus_syllabus} y ON y.id = v.syllabusid
              WHERE y.subjectid = :subjectid" . ($approved ? " AND v.status IN (:current, :historic)" : '') . "
           ORDER BY v.id",
            ['subjectid' => $subject->id] + ($approved
                ? ['current' => syllabus_service::CURRENT, 'historic' => syllabus_service::HISTORIC] : [])
        );
        // In the curricular order: Z before AA (D-018).
        uasort($revisions, [syllabus_service::class, 'compare_revisions']);
        foreach ($revisions as $revision) {
            $options[(int) $revision->id] = syllabus_service::label($revision, (string) $subject->code);
        }
        return $options;
    }

    /**
     * Approved deliveries of the subject of the project, to adopt one; 0 keeps the inputs of the earlier version.
     *
     * @param int $itemid Item.
     * @return string[] Label by delivery.
     */
    private function deliveries(int $itemid): array {
        global $DB;
        $options = [0 => get_string('track:adopt:keepinputs', 'local_syllabus')];
        $rows = $DB->get_records_sql(
            "SELECT d.id, s.code, v.letter, v.revnum
               FROM {local_syllabus_request_item} i
               JOIN {local_syllabus_delivery} d ON d.subjectid = i.subjectid
               JOIN {local_syllabus_subject} s ON s.id = d.subjectid
               JOIN {" . syllabus_service::REVISIONS . "} v ON v.id = d.syllabusrevid
              WHERE i.id = :id AND d.status = :approved
           ORDER BY d.id",
            ['id' => $itemid, 'approved' => \local_syllabus\local\delivery\delivery_service::APPROVED]
        );
        foreach ($rows as $row) {
            $options[(int) $row->id] = get_string('track:adopt:deliverylabel', 'local_syllabus', (object) [
                'id' => (int) $row->id,
                'revision' => syllabus_service::label($row, (string) $row->code),
            ]);
        }
        return $options;
    }
}
