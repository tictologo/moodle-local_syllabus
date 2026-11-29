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

/**
 * Operations of the editor of a syllabus: create, delete, reorder and move components, withdraw a source from a topic.
 *
 * Every change needs the session key and is checked again by the service (CA-CAR-16.1).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\syllabus_move_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$do = required_param('do', PARAM_ALPHA);
$title = get_string('syllabus', 'local_syllabus');
$userid = (int) $USER->id;

/**
 * Runs an operation and redirects back with its result.
 *
 * @param callable $operation Operation.
 * @param \core\url $back Page to return to.
 */
function local_syllabus_syllabus_run(callable $operation, \core\url $back): never {
    try {
        $result = $operation();
        redirect(
            $result instanceof \core\url ? $result : $back,
            get_string('changessaved'),
            null,
            \core\output\notification::NOTIFY_SUCCESS
        );
    } catch (validation_exception $e) {
        redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

if ($do === 'create') {
    $subjectid = required_param('subjectid', PARAM_INT);
    page::setup('/syllabus_action.php', ['do' => $do, 'subjectid' => $subjectid], $title);
    require_sesskey();
    page::require_by_id(action::SYLLABUS_CREATE, target::SUBJECT, $subjectid);
    local_syllabus_syllabus_run(
        fn() => new \core\url('/local/syllabus/syllabus.php', ['id' => syllabus_service::create($userid, $subjectid)]),
        new \core\url('/local/syllabus/syllabus.php', ['subjectid' => $subjectid])
    );
}

if ($do === 'unlink') {
    $relid = required_param('relid', PARAM_INT);
    page::setup('/syllabus_action.php', ['do' => $do, 'relid' => $relid], $title);
    require_sesskey();
    $rel = $DB->get_record(item_service::RELATIONS, ['id' => $relid, 'kind' => item_service::REL_SOURCE_TOPIC]);
    if (!$rel) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    page::require_by_id(action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, (int) $rel->revid);
    local_syllabus_syllabus_run(
        fn() => item_service::unlink_source($userid, $relid),
        new \core\url('/local/syllabus/syllabus.php', ['id' => $rel->revid, 'section' => 9])
    );
}

$itemid = required_param('itemid', PARAM_INT);
$url = page::setup('/syllabus_action.php', ['do' => $do, 'itemid' => $itemid], $title);
$item = $DB->get_record(item_service::TABLE, ['id' => $itemid]);
if (!$item) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
page::require_by_id(action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, (int) $item->revid);
$sections = [
    item_service::OBJECTIVE => 3,
    item_service::COMPETENCE => 4,
    item_service::OUTCOME => 5,
    item_service::TOPIC => 6,
    item_service::STRATEGY => 8,
    item_service::SOURCE => 9,
];
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $item->revid, 'section' => $sections[$item->kind]]);
$revision = syllabus_service::get_revision((int) $item->revid);
$label = syllabus_service::label($revision, $revision->code);
$PAGE->navbar->add($label, $back);
$name = shorten_text((string) ($item->title ?? $item->description ?? ''), 80);

switch ($do) {
    case 'up':
    case 'down':
        require_sesskey();
        local_syllabus_syllabus_run(fn() => item_service::reorder($userid, $itemid, $do === 'up'), $back);
        break;
    case 'delete':
        if (optional_param('confirm', 0, PARAM_BOOL)) {
            require_sesskey();
            local_syllabus_syllabus_run(fn() => item_service::delete($userid, $itemid), $back);
        }
        if ($item->kind === item_service::OUTCOME) {
            $outcome = item_service::selected_outcomes((int) $item->revid);
            $outcome = array_filter($outcome, fn(\stdClass $o): bool => (int) $o->itemid === $itemid);
            $name = $outcome ? reset($outcome)->code : '';
        }
        $PAGE->navbar->add(get_string('delete'));
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('syl:confirmdelete', 'local_syllabus', s($name)),
            new \core\url('/local/syllabus/syllabus_action.php', ['do' => 'delete', 'itemid' => $itemid, 'confirm' => 1]),
            $back
        );
        echo $OUTPUT->footer();
        break;
    case 'move':
        $parents = [0 => get_string('syl:root', 'local_syllabus')];
        foreach (item_service::topic_tree((int) $item->revid) as $topicid => $topic) {
            if ((int) $topicid !== $itemid) {
                $parents[$topicid] = str_repeat('— ', (int) $topic->depth) . shorten_text($topic->title, 80);
            }
        }
        $form = new syllabus_move_form($url, ['itemid' => $itemid, 'parents' => $parents]);
        $form->set_data(['parentid' => $item->parentid]);
        if ($form->is_cancelled()) {
            redirect($back);
        }
        if ($data = $form->get_data()) {
            local_syllabus_syllabus_run(fn() => item_service::move_topic($userid, $itemid, (int) $data->parentid), $back);
        }
        $PAGE->navbar->add(get_string('syl:changeparent', 'local_syllabus'));
        echo $OUTPUT->header();
        echo $OUTPUT->heading(s($label . ' · ' . $name));
        $form->display();
        echo $OUTPUT->footer();
        break;
    default:
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
