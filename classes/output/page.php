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
     * A missing id, one of another kind and one outside the scope of the user get the same answer and the same trace:
     * a denial for «notfound» not attributed to the real record (review of S5 to S7, finding 3; CA-GEN-02.4). Any
     * other refusal, such as the state of the revision, is left to the call that requires the action.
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
            if (!$decision->allowed && $decision->reason === decision::REASON_SCOPE) {
                permission_service::deny_not_found($userid, action::SYLLABUS_EDIT, $entitytype, $id);
            }
            return $record;
        } catch (access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }

    /**
     * Badge compatible with Bootstrap 4.6 (Moodle 4.5) and Bootstrap 5 (Moodle 5.x).
     *
     * @param string $text Text, escaped here.
     * @param string $variant secondary, success, warning, info or danger.
     * @return string HTML.
     */
    public static function badge(string $text, string $variant = 'secondary'): string {
        $classes = 'badge bg-' . $variant . ($variant === 'warning' || $variant === 'info' ? ' text-dark' : ' text-white');
        return \html_writer::span(s($text), $classes);
    }
}
