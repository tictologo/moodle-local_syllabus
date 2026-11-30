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

use local_syllabus\local\delivery\rubric;

/**
 * Fields of the rubric of sufficiency in the decision of a delivery (HU-INS-08, HU-INS-09, CA-INS-08.1).
 *
 * Five criteria, the first two marked critical, each with sufficient, partial or insufficient and its observations;
 * when returning, a critical criterion names the affected topics. No average and no total. The server checks it all
 * again (rubric::normalise()).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
trait rubric_elements {
    /**
     * Adds the rubric to the form.
     *
     * @param \MoodleQuickForm $mform Form.
     * @param array $topics Topics of the delivery, id => number and title; empty to leave out the affected topics.
     */
    protected function add_rubric(\MoodleQuickForm $mform, array $topics): void {
        $mform->addElement('header', 'rubrichdr', get_string('ins:rubric', 'local_syllabus'));
        $mform->setExpanded('rubrichdr');
        $mform->addElement('static', 'rubricnote', '', s(get_string('ins:rubric:note', 'local_syllabus')));
        $options = [
            '' => get_string('choosedots'),
            rubric::SUFFICIENT => get_string('ins:rating:2', 'local_syllabus'),
            rubric::PARTIAL => get_string('ins:rating:1', 'local_syllabus'),
            rubric::INSUFFICIENT => get_string('ins:rating:0', 'local_syllabus'),
        ];
        foreach (rubric::CRITERIA as $criterion) {
            $name = get_string('ins:criterion:' . $criterion, 'local_syllabus');
            $label = $name;
            if (in_array($criterion, rubric::CRITICAL, true)) {
                $label .= ' (' . get_string('ins:critical', 'local_syllabus') . ')';
            }
            $mform->addElement('select', 'rubric_' . $criterion, $label, $options);
            $mform->addRule('rubric_' . $criterion, null, 'required', null, 'client');
            $notes = get_string('ins:rubric:notesof', 'local_syllabus', $name);
            $mform->addElement('textarea', 'rubricnotes_' . $criterion, $notes, ['rows' => 2, 'cols' => 60]);
            $mform->setType('rubricnotes_' . $criterion, PARAM_TEXT);
            if ($topics && in_array($criterion, rubric::CRITICAL, true)) {
                $mform->addElement(
                    'autocomplete',
                    'rubrictopics_' . $criterion,
                    get_string('ins:rubric:topicsof', 'local_syllabus', $name),
                    $topics,
                    ['multiple' => true]
                );
                $mform->hideIf('rubrictopics_' . $criterion, 'rubric_' . $criterion, 'in', ['', (string) rubric::SUFFICIENT]);
            }
        }
    }

    /**
     * Rubric posted, in the shape that rubric::normalise() expects.
     *
     * @param \stdClass $data Submitted data.
     * @return array
     */
    public function rubric_data(\stdClass $data): array {
        $rubric = [];
        foreach (rubric::CRITERIA as $criterion) {
            $rating = $data->{'rubric_' . $criterion} ?? '';
            $rubric[$criterion] = [
                'rating' => $rating === '' ? null : (int) $rating,
                'notes' => (string) ($data->{'rubricnotes_' . $criterion} ?? ''),
                'topics' => array_map('intval', (array) ($data->{'rubrictopics_' . $criterion} ?? [])),
            ];
        }
        return $rubric;
    }
}
