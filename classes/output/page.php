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

namespace local_syllabus\output;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;

/**
 * Common set-up of the pages of Syllabus and their protected operations.
 *
 * Every page requires a logged-in user other than the guest and the capability to enter
 * (local/syllabus:view, doanything = false). Each operation is then authorised by the permission
 * service with a target loaded from the server (ADR-003).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /**
     * Sets up the page and returns its URL.
     *
     * @param string $path Path from the plugin directory, for example /units.php.
     * @param array $params URL parameters.
     * @param string $title Title and heading.
     * @return \core\url
     */
    public static function setup(string $path, array $params, string $title): \core\url {
        global $PAGE;
        require_login(null, false);
        if (isguestuser()) {
            redirect(get_login_url());
        }
        $context = \core\context\system::instance();
        require_capability('local/syllabus:view', $context, null, false);

        $url = new \core\url('/local/syllabus' . $path, $params);
        $PAGE->set_context($context);
        $PAGE->set_url($url);
        $PAGE->set_pagelayout('standard');
        $PAGE->set_title($title);
        $PAGE->set_heading(get_string('pluginname', 'local_syllabus'));
        $PAGE->add_body_class('local-syllabus');
        $PAGE->navbar->add(get_string('pluginname', 'local_syllabus'), new \core\url('/local/syllabus/index.php'));
        return $url;
    }

    /**
     * Requires an action or ends the page with the generic denial (the attempt stays in the history).
     *
     * @param string $action Action.
     * @param target $target Target loaded from the server.
     * @return \local_syllabus\local\access\decision
     */
    public static function require_action(string $action, target $target): \local_syllabus\local\access\decision {
        global $USER;
        try {
            return permission_service::require_access((int) $USER->id, $action, $target);
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /**
     * Whether the current user may perform an action, to decide which buttons to show.
     *
     * @param string $action Action.
     * @param target $target Target loaded from the server.
     * @return bool
     */
    public static function can(string $action, target $target): bool {
        global $USER;
        return permission_service::check((int) $USER->id, $action, $target)->allowed;
    }

    /**
     * Requires an action on a unit loaded from the server by its id, or ends the page with the generic denial.
     *
     * A unit that does not exist is denied the same way and the attempt stays in the history (ADR-003).
     *
     * @param string $action Action.
     * @param int $unitid Unit id received by the page.
     * @return target The unit target.
     */
    public static function require_unit_action(string $action, int $unitid): target {
        global $USER;
        try {
            return permission_service::require_access_by_id((int) $USER->id, $action, target::UNIT, $unitid);
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /**
     * Requires an action on a record loaded from the server by the id the page received, or ends the page with the
     * generic denial; a missing record is denied the same way (ADR-003).
     *
     * @param string $action Action.
     * @param string $entitytype Entity type with a loader (target:: constant).
     * @param int $entityid Id received by the page.
     * @return target
     */
    public static function require_by_id(string $action, string $entitytype, int $entityid): target {
        global $USER;
        try {
            return permission_service::require_access_by_id((int) $USER->id, $action, $entitytype, $entityid);
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /**
     * Loads a component or relation of a syllabus received by id, before any other use of it.
     *
     * A missing id, one of another kind and one outside the scope of the user, or of a user without the capability,
     * get the same answer and the same trace: a denial for «notfound» not attributed to the real record (review of S5
     * to S7, finding 3, and of S7 and S8, finding 7; CA-GEN-02.4). Any other refusal, such as the state of the revision,
     * is left to the call that requires the action.
     *
     * @param string $table Table of the record.
     * @param array $conditions Conditions with its id, and its kind when it is fixed.
     * @param string $entitytype Entity type for the history.
     * @return \stdClass The record, with its revid.
     * @throws \moodle_exception With the generic message when it is not found or outside the scope.
     */
    public static function require_component(string $table, array $conditions, string $entitytype): \stdClass {
        global $DB, $USER;
        $userid = (int) $USER->id;
        $id = (int) $conditions['id'];
        try {
            $record = $DB->get_record($table, $conditions);
            if (!$record) {
                permission_service::deny_not_found($userid, action::SYLLABUS_EDIT, $entitytype, $id);
            }
            $decision = permission_service::check($userid, action::SYLLABUS_EDIT, target::syllabus_revision((int) $record->revid));
            if (!$decision->allowed && in_array($decision->reason, decision::OUT_OF_SCOPE, true)) {
                permission_service::deny_not_found($userid, action::SYLLABUS_EDIT, $entitytype, $id);
            }
            return $record;
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /**
     * Loads a part of a delivery received by id (a topic or a resource) before any other use of it, with the same
     * answer and trace for a missing one and one outside the scope of the user (CA-GEN-02.4, CA-INS-14.7). Any other
     * refusal, such as the state of the delivery, is left to the call that requires the action.
     *
     * @param string $table Table of the record, with a deliveryid field.
     * @param array $conditions Conditions with its id.
     * @param string $entitytype Entity type for the history.
     * @param string $action Action about to be required on the delivery.
     * @return \stdClass The record.
     * @throws \moodle_exception With the generic message when it is not found or outside the scope.
     */
    public static function require_delivery_part(string $table, array $conditions, string $entitytype, string $action): \stdClass {
        global $DB, $USER;
        $userid = (int) $USER->id;
        $id = (int) $conditions['id'];
        try {
            $record = $DB->get_record($table, $conditions);
            if (!$record) {
                permission_service::deny_not_found($userid, $action, $entitytype, $id);
            }
            $decision = permission_service::check($userid, $action, target::delivery((int) $record->deliveryid));
            if (!$decision->allowed && in_array($decision->reason, decision::OUT_OF_SCOPE, true)) {
                permission_service::deny_not_found($userid, $action, $entitytype, $id);
            }
            return $record;
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /** @var array Tone of a state pill by variant: class and icon (guide v0.5, section 6). */
    private const PILLS = [
        'success' => ['sy-avance', 'i/estadoavance'],
        'warning' => ['sy-atencion', 'i/estadoatencion'],
        'danger' => ['sy-atencion', 'i/estadoatencion'],
        'info' => ['', 'i/estadoneutro'],
        'secondary' => ['sy-inactivo', 'i/estadoinactivo'],
    ];

    /**
     * State pill of the design guide: white, thin outline, silhouette icon and graphite text; colour only in the
     * icon (teal advanced, orange needs attention, grey neutral). Same look with Bootstrap 4.6 and 5 (AG-03, AG-05).
     *
     * @param string $text Text, escaped here.
     * @param string $variant success, warning, danger, info or secondary.
     * @return string HTML.
     */
    public static function badge(string $text, string $variant = 'secondary'): string {
        global $OUTPUT;
        [$tone, $icon] = self::PILLS[$variant] ?? self::PILLS['secondary'];
        return \html_writer::span(
            $OUTPUT->pix_icon($icon, '', 'local_syllabus') . s($text),
            trim('sy-estado ' . $tone)
        );
    }

    /**
     * Row action as a pastel icon button with an accessible name (D-068, AG-02).
     *
     * @param \core\url $url Destination.
     * @param string $icon Pix key of local_syllabus.
     * @param string $label Accessible name and tooltip, escaped here.
     * @param string $tone azul (neutral), lila (state change) or rojo (removal).
     * @return string HTML.
     */
    public static function row_action(\core\url $url, string $icon, string $label, string $tone = 'azul'): string {
        global $OUTPUT;
        return \html_writer::link($url, $OUTPUT->pix_icon($icon, '', 'local_syllabus'), [
            'class' => 'sy-acc sy-acc-' . $tone,
            'title' => $label,
            'aria-label' => $label,
        ]);
    }

    /**
     * Tabs of the guide: the tab tree on a wide screen and a native selector under 768 px, so that a long set of
     * tabs does not push the content out of the first screen (AG-08).
     *
     * @param \core\output\tabobject[] $tabs Tabs.
     * @param string $selected Id of the selected tab.
     * @param string $label Accessible label of the selector.
     * @return string HTML.
     */
    public static function tabs(array $tabs, string $selected, string $label): string {
        global $OUTPUT;
        $urls = [];
        $current = null;
        foreach ($tabs as $tab) {
            $key = $tab->link->out(false);
            $urls[$key] = $tab->text;
            if ($tab->id === $selected) {
                $current = $key;
            }
        }
        $select = new \core\output\url_select($urls, (string) $current, null);
        $select->set_label($label, ['class' => bootstrap::visually_hidden()]);
        return \html_writer::div($OUTPUT->render(new \core\output\tabtree($tabs, $selected)), 'sy-tabs d-none d-md-block')
            . \html_writer::div($OUTPUT->render($select), 'sy-tabs-movil d-md-none mb-3');
    }
}
