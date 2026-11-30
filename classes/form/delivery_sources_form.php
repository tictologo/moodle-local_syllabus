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
 * Sources of the syllabus used in a topic, or pointed out as not pertinent with a reason (HU-INS-04, CA-INS-04.8).
 *
 * Custom data: id (topic of the delivery) and sources (as source_service::for_topic returns them).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class delivery_sources_form extends \moodleform {
    /** @var string Use: none. */
    public const NONE = '';

    /** @var string Use: used. */
    public const USED = 'used';

    /** @var string Use: not pertinent. */
    public const NOTPERTINENT = 'notpertinent';

    /**
     * Defines the fields.
     */
    protected function definition() {
        $mform = $this->_form;
        $mform->addElement('hidden', 'id', $this->_customdata['id']);
        $mform->setType('id', PARAM_INT);
        $choices = [
            self::NONE => get_string('ins:src:none', 'local_syllabus'),
            self::USED => get_string('ins:src:used', 'local_syllabus'),
            self::NOTPERTINENT => get_string('ins:src:notpertinent', 'local_syllabus'),
        ];
        if (!$this->_customdata['sources']) {
            $mform->addElement('static', 'nosources', '', s(get_string('ins:src:empty', 'local_syllabus')));
        }
        foreach ($this->_customdata['sources'] as $source) {
            $id = (int) $source->id;
            $label = shorten_text(trim(strip_tags((string) $source->description)), 200);
            if ($source->planned) {
                $label .= ' · ' . get_string('ins:src:planned', 'local_syllabus');
            }
            $mform->addElement('select', 'use[' . $id . ']', s($label), $choices);
            $mform->setType('use[' . $id . ']', PARAM_ALPHA);
            $mform->setDefault('use[' . $id . ']', $source->notpertinent ? self::NOTPERTINENT
                : ($source->used ? self::USED : self::NONE));
            $mform->addElement('text', 'note[' . $id . ']', get_string('ins:src:reason', 'local_syllabus'), ['size' => 60]);
            $mform->setType('note[' . $id . ']', PARAM_TEXT);
            $mform->setDefault('note[' . $id . ']', $source->note);
            $mform->hideIf('note[' . $id . ']', 'use[' . $id . ']', 'neq', self::NOTPERTINENT);
        }
        $this->add_action_buttons(true, get_string('savechanges'));
    }

    /**
     * Uses for the service, keyed by source id.
     *
     * @param \stdClass $data Submitted data.
     * @return array
     */
    public function uses(\stdClass $data): array {
        $uses = [];
        foreach ((array) ($data->use ?? []) as $sourceid => $use) {
            $uses[(int) $sourceid] = [
                'used' => $use === self::USED,
                'notpertinent' => $use === self::NOTPERTINENT,
                'note' => (string) (((array) ($data->note ?? []))[$sourceid] ?? ''),
            ];
        }
        return $uses;
    }
}
