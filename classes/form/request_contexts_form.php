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

defined('MOODLE_INTERNAL') || die();

require_once($GLOBALS['CFG']->libdir . '/formslib.php');

/**
 * Contexts of use of a request: the receiving plans that admit requests, each with the modality of use and, when the
 * programme does not authorise it, the justification (HU-SOL-02, HU-SOL-04, D-030).
 *
 * Custom data: requestid, lockversion, contexts (participation id => label, already escaped), modalities (id => name) and
 * warnings (participation id => text of the warning, already escaped).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class request_contexts_form extends \moodleform {
    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $data = $this->_customdata;
        $mform->addElement('hidden', 'id', $data['requestid']);
        $mform->setType('id', PARAM_INT);
        $mform->addElement('hidden', 'lockversion', $data['lockversion']);
        $mform->setType('lockversion', PARAM_INT);
        $modalities = [0 => get_string('choosedots')] + $data['modalities'];
        foreach ($data['contexts'] as $participationid => $label) {
            $mform->addElement('header', 'ctx' . $participationid, $label);
            $mform->addElement(
                'advcheckbox',
                'include[' . $participationid . ']',
                get_string('sol:context:include', 'local_syllabus')
            );
            $mform->addElement(
                'select',
                'modality[' . $participationid . ']',
                get_string('sol:context:use', 'local_syllabus'),
                $modalities
            );
            $mform->setType('modality[' . $participationid . ']', PARAM_INT);
            $mform->hideIf('modality[' . $participationid . ']', 'include[' . $participationid . ']', 'notchecked');
            if (isset($data['warnings'][$participationid])) {
                $mform->addElement('static', 'warn' . $participationid, '', $data['warnings'][$participationid]);
            }
            $mform->addElement(
                'textarea',
                'justification[' . $participationid . ']',
                get_string('sol:context:justification', 'local_syllabus'),
                ['rows' => 2]
            );
            $mform->setType('justification[' . $participationid . ']', PARAM_TEXT);
            $mform->hideIf('justification[' . $participationid . ']', 'include[' . $participationid . ']', 'notchecked');
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Contexts chosen, for the service.
     *
     * @param \stdClass $data Submitted data.
     * @return array Keyed by participation: modalityid and justification.
     */
    public function chosen(\stdClass $data): array {
        $chosen = [];
        foreach ((array) ($data->include ?? []) as $participationid => $include) {
            if (!empty($include)) {
                $chosen[(int) $participationid] = [
                    'modalityid' => (int) ($data->modality[$participationid] ?? 0),
                    'justification' => (string) ($data->justification[$participationid] ?? ''),
                ];
            }
        }
        return $chosen;
    }
}
