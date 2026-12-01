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

use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\time\institutional_clock;

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * New assignment of the academic team: lead, supervisors, substitute, deanery or collaborators (HU-EQU-01 to 04, 09, 10).
 *
 * People are found on the server with a search (button «Search»), among active users only. Moodle roles never
 * grant anything: the list is a suggestion and the service validates whatever is sent (CA-EQU-01.3).
 *
 * Custom data: kind (responsible, supervisor, substitute, deanery, team or reviewer, with deliveryid), unitid, actorid,
 * candidates (labels by user id), subjects (labels by subject id, for team), principal (label of the current principal
 * or '').
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assignment_form extends \moodleform {
    /**
     * Whether the kind of assignment takes a list of people (team, supervisors, deanery) or a single person.
     *
     * @param string $kind Kind of assignment.
     * @return bool
     */
    public static function is_multiple(string $kind): bool {
        return in_array($kind, ['team', 'supervisor', 'deanery'], true);
    }

    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $kind = $this->_customdata['kind'];
        $team = $kind === 'team';
        $several = self::is_multiple($kind);

        $mform->addElement('hidden', 'unitid', $this->_customdata['unitid']);
        $mform->setType('unitid', PARAM_INT);
        $mform->addElement('hidden', 'kind', $kind);
        $mform->setType('kind', PARAM_ALPHA);
        if ($kind === 'reviewer') {
            $mform->addElement('hidden', 'deliveryid', (int) $this->_customdata['deliveryid']);
            $mform->setType('deliveryid', PARAM_INT);
        }

        if (!empty($this->_customdata['principal'])) {
            $mform->addElement(
                'static',
                'principal',
                get_string('assignment:currentprincipal', 'local_syllabus'),
                s($this->_customdata['principal'])
            );
        }

        // Registered before the button is created: only then does Moodle mark it to skip the client validation, so the
        // search works while the list of people is still empty (AG-33).
        $mform->registerNoSubmitButton('dosearch');
        $search = [
            $mform->createElement('text', 'search', get_string('assignment:search', 'local_syllabus'), [
                'size' => 30,
                'aria-label' => get_string('assignment:search', 'local_syllabus'),
            ]),
            $mform->createElement('submit', 'dosearch', get_string('search')),
        ];
        $mform->addGroup($search, 'searchgroup', get_string('assignment:search', 'local_syllabus'), ' ', false);
        $mform->setType('search', PARAM_TEXT);
        $mform->addHelpButton('searchgroup', 'assignment:search', 'local_syllabus');

        $label = get_string($several ? 'assignment:people' : 'assignment:person', 'local_syllabus');
        // A plain list: the server search keeps it short, and it works without JavaScript.
        $people = $mform->addElement('select', 'userids', $label, $this->_customdata['candidates'], ['size' => $several ? 8 : 1]);
        $people->setMultiple($several);
        $mform->setType('userids', PARAM_INT);
        $mform->addRule('userids', null, 'required', null, 'client');

        if ($team) {
            $subjects = $mform->addElement(
                'select',
                'subjectids',
                get_string('assignment:subjects', 'local_syllabus'),
                $this->_customdata['subjects'],
                ['size' => 8]
            );
            $subjects->setMultiple(true);
            $mform->setType('subjectids', PARAM_INT);
            $mform->addRule('subjectids', null, 'required', null, 'client');
            $components = [];
            foreach (array_keys(assignment_service::COMPONENT_ROLES) as $component) {
                $components[] = $mform->createElement(
                    'advcheckbox',
                    $component,
                    '',
                    get_string('component:' . $component, 'local_syllabus')
                );
            }
            $mform->addGroup($components, 'components', get_string('assignment:components', 'local_syllabus'), ' ', true);
        }

        // Dates in the institutional time zone, whatever the time zone of the profile (D-036, CA-EQU-06.3).
        $timezone = institutional_clock::timezone()->getName();
        $mform->addElement(
            'date_selector',
            'timestart',
            get_string('assignment:timestart', 'local_syllabus'),
            ['timezone' => $timezone]
        );
        $endrequired = $team || $kind === 'substitute' || $kind === 'reviewer';
        $mform->addElement(
            'date_selector',
            'timeend',
            get_string('assignment:timeend', 'local_syllabus'),
            ['timezone' => $timezone, 'optional' => !$endrequired]
        );
        $mform->addElement('static', 'timezonenote', '', s(get_string(
            'assignment:timezonenote',
            'local_syllabus',
            institutional_clock::label()
        )));

        if ($kind === 'responsible' && !empty($this->_customdata['principal'])) {
            $mform->addElement('advcheckbox', 'replace', '', get_string('assignment:replace', 'local_syllabus'));
        }
        $this->add_action_buttons(true, get_string('assignment:confirm', 'local_syllabus'));
    }

    /**
     * Validates with the domain service, which checks again on saving.
     *
     * @param array $data Submitted data.
     * @param array $files Files.
     * @return array Errors keyed by element.
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        $kind = $this->_customdata['kind'];
        $values = self::to_service($data);
        if ($kind === 'team') {
            $found = assignment_service::validate_team($this->_customdata['actorid'], $this->_customdata['unitid'], $values);
        } else if ($kind === 'reviewer') {
            $found = assignment_service::validate_reviewer(
                $this->_customdata['actorid'],
                (int) $this->_customdata['deliveryid'],
                $values
            );
        } else {
            $found = assignment_service::validate_institutional(
                $this->_customdata['actorid'],
                $this->_customdata['unitid'],
                self::role($kind),
                $values
            );
        }
        foreach ($found as $field => $message) {
            $element = match ($field) {
                'timestart', 'timeend', 'subjectids', 'components', 'replace' => $field,
                default => 'userids',
            };
            $errors[$element] = $message;
        }
        return $errors;
    }

    /**
     * Role of a kind of form other than team.
     *
     * @param string $kind responsible, supervisor, substitute or deanery.
     * @return string
     */
    public static function role(string $kind): string {
        if (!in_array($kind, assignment_service::INSTITUTIONAL_ROLES, true)) {
            throw new \coding_exception('Unknown kind of assignment form: ' . $kind);
        }
        return $kind;
    }

    /**
     * Data of the form as the service expects it.
     *
     * @param array|\stdClass $data Submitted data.
     * @return array
     */
    public static function to_service(array|\stdClass $data): array {
        $data = (array) $data;
        $components = [];
        foreach ((array) ($data['components'] ?? []) as $component => $checked) {
            if ($checked) {
                $components[] = $component;
            }
        }
        return [
            'userids' => (array) ($data['userids'] ?? []),
            'subjectids' => (array) ($data['subjectids'] ?? []),
            'components' => $components,
            'timestart' => (int) ($data['timestart'] ?? 0),
            'timeend' => (int) ($data['timeend'] ?? 0),
            'replace' => !empty($data['replace']),
        ];
    }
}
