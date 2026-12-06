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
 * Operations of a delivery without a page of their own: mark a topic as developed (HU-INS-06), delete a resource
 * (CA-INS-04.9), comment as disciplinary reviewer (HU-INS-10), start a new delivery from an approved one (HU-INS-11),
 * confirm the correspondence with a formal correction (HU-INS-12) and run the assistant of migration (HU-INS-13). Each
 * one after the session key and with the permission checked again by the service.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\comment_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\migration_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\validation_exception;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$do = required_param('do', PARAM_ALPHA);
$id = required_param('id', PARAM_INT);
$title = get_string('ins:title', 'local_syllabus');
$url = page::setup('/delivery_action.php', ['do' => $do, 'id' => $id], $title);
$userid = (int) $USER->id;

/**
 * Runs an operation and redirects back with its result.
 *
 * @param callable $operation Operation.
 * @param \core\url $back Page to return to.
 */
function local_syllabus_delivery_run(callable $operation, \core\url $back): never {
    try {
        $operation();
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

switch ($do) {
    case 'develop':
        require_sesskey();
        $row = page::require_delivery_part(
            delivery_service::TOPICS,
            ['id' => $id],
            delivery_service::ENTITY_TOPIC,
            action::DELIVERY_EDIT
        );
        page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $row->deliveryid);
        local_syllabus_delivery_run(
            fn() => delivery_service::mark_developed($userid, $id),
            new \core\url('/local/syllabus/delivery.php', ['id' => $row->deliveryid, 'topic' => $id])
        );
        break;
    case 'deleteresource':
        $resource = page::require_delivery_part(resource_service::TABLE, ['id' => $id], 'resource', action::DELIVERY_EDIT);
        page::require_by_id(action::DELIVERY_EDIT, target::DELIVERY, (int) $resource->deliveryid);
        $back = new \core\url('/local/syllabus/delivery.php', ['id' => $resource->deliveryid]);
        if (optional_param('confirm', 0, PARAM_BOOL)) {
            require_sesskey();
            local_syllabus_delivery_run(fn() => resource_service::delete($userid, $id), $back);
        }
        $label = delivery_target::label_of(delivery_service::get((int) $resource->deliveryid));
        $PAGE->navbar->add($label, $back);
        $PAGE->navbar->add(get_string('delete'));
        echo $OUTPUT->header();
        echo $OUTPUT->confirm(
            get_string('ins:res:confirmdelete', 'local_syllabus', s($resource->name)),
            new \core\url('/local/syllabus/delivery_action.php', ['do' => $do, 'id' => $id, 'confirm' => 1]),
            $back
        );
        echo $OUTPUT->footer();
        break;
    case 'comment':
        // A comment of the disciplinary review, general or on a topic (HU-INS-10).
        require_sesskey();
        page::require_by_id(action::DELIVERY_COMMENT, target::DELIVERY, $id);
        $topic = optional_param('topic', 0, PARAM_INT);
        $content = required_param('content', PARAM_TEXT);
        local_syllabus_delivery_run(
            fn() => comment_service::add($userid, $id, $topic, $content),
            new \core\url('/local/syllabus/delivery.php', ['id' => $id] + ($topic ? ['topic' => $topic] : []))
        );
        break;
    case 'derive':
    case 'migrate':
        // A new delivery from an approved one (HU-INS-11), or the assistant of migration (HU-INS-13).
        $derive = $do === 'derive';
        page::require_by_id(action::DELIVERY_VIEW, target::DELIVERY, $id);
        $delivery = delivery_service::get($id);
        if ($derive) {
            page::require_by_id(action::DELIVERY_START, target::SUBJECT, (int) $delivery->subjectid);
        } else {
            page::require_by_id(action::DELIVERY_MIGRATE, target::DELIVERY, $id);
        }
        $back = new \core\url('/local/syllabus/delivery.php', ['id' => $id]);
        $label = delivery_target::label_of($delivery);
        if (optional_param('confirm', 0, PARAM_BOOL)) {
            require_sesskey();
            // What the preview showed: the migration runs only against it (HU-APR-10).
            $seen = [
                'torevid' => required_param('torevid', PARAM_INT),
                'lockversion' => required_param('lockversion', PARAM_INT),
            ];
            try {
                $newid = $derive ? migration_service::derive($userid, $id, $seen) : migration_service::migrate($userid, $id, $seen);
                redirect(
                    new \core\url('/local/syllabus/delivery.php', ['id' => $newid]),
                    get_string($derive ? 'ins:derived' : 'ins:migrated', 'local_syllabus'),
                    null,
                    \core\output\notification::NOTIFY_SUCCESS
                );
            } catch (validation_exception $e) {
                redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
            } catch (access_denied_exception $e) {
                throw new \moodle_exception('error:accessdenied', 'local_syllabus');
            }
        }
        $preview = '';
        if (!$derive) {
            try {
                $classes = migration_service::preview($userid, $id);
            } catch (validation_exception $e) {
                redirect($back, implode(' ', $e->errors), null, \core\output\notification::NOTIFY_ERROR);
            } catch (access_denied_exception $e) {
                throw new \moodle_exception('error:accessdenied', 'local_syllabus');
            }
            // The preview writes nothing (CA-INS-13.1).
            $table = new html_table();
            $table->attributes['class'] = 'generaltable sy-tabla';
            $table->caption = get_string('ins:mig:preview', 'local_syllabus');
            $table->head = [get_string('ins:mig:class', 'local_syllabus'), get_string('ins:topics', 'local_syllabus')];
            foreach ($classes as $class => $entries) {
                $names = array_map(fn(array $entry): string => s($entry['number'] . ' ' . $entry['title']), $entries);
                // Each category with its own pill, so they read apart (RD-007).
                $variants = ['coincident' => 'success', 'affected' => 'warning', 'new' => 'info', 'deleted' => 'secondary'];
                $table->data[] = [
                    page::badge(
                        get_string('ins:mig:' . $class, 'local_syllabus') . ' (' . count($entries) . ')',
                        $variants[$class] ?? 'secondary'
                    ),
                    $names ? implode('<br>', $names) : '—',
                ];
            }
            $preview = html_writer::div(html_writer::table($table), 'table-responsive') . html_writer::tag(
                'p',
                s(get_string('ins:mig:note', 'local_syllabus')),
                ['class' => 'text-muted']
            );
        }
        $title = get_string($derive ? 'ins:derive' : 'ins:migrate', 'local_syllabus');
        $PAGE->navbar->add($label, $back);
        $PAGE->navbar->add($title);
        echo $OUTPUT->header();
        echo $OUTPUT->heading(s($label . ' · ' . $title));
        echo $preview;
        // The button names what it does instead of «Continue» (RD-007).
        $go = new \core\output\single_button(
            new \core\url('/local/syllabus/delivery_action.php', [
                'do' => $do,
                'id' => $id,
                'confirm' => 1,
                'torevid' => (int) $delivery->currentrevid,
                'lockversion' => (int) $delivery->lockversion,
            ]),
            get_string($derive ? 'ins:derivego' : 'ins:migratego', 'local_syllabus'),
            'post',
            \core\output\single_button::BUTTON_PRIMARY
        );
        echo $OUTPUT->confirm(
            s(get_string($derive ? 'ins:deriveconfirm' : 'ins:migrateconfirm', 'local_syllabus', $label)),
            $go,
            $back
        );
        echo $OUTPUT->footer();
        break;
    case 'relink':
        // Confirmation of the correspondence with a formal correction (HU-INS-12, CA-INS-12.5).
        page::require_by_id(action::DELIVERY_RELINK, target::DELIVERY, $id);
        $back = new \core\url('/local/syllabus/delivery.php', ['id' => $id]);
        $delivery = delivery_service::get($id);
        $label = delivery_target::label_of($delivery);
        $title = get_string('ins:relink', 'local_syllabus');
        $form = new \local_syllabus\form\note_form($url, [
            // What the confirmation showed; the posted values prevail over these (HU-APR-10).
            'hidden' => ['torevid' => (int) $delivery->currentrevid, 'lockversion' => (int) $delivery->lockversion],
            'message' => html_writer::tag('p', s(get_string('ins:relinkconfirm', 'local_syllabus', $label))),
            'label' => get_string('ins:relinknote', 'local_syllabus'),
            'required' => false,
            'submit' => $title,
        ]);
        if ($form->is_cancelled()) {
            redirect($back);
        }
        if ($data = $form->get_data()) {
            $seen = ['torevid' => (int) $data->torevid, 'lockversion' => (int) $data->lockversion];
            local_syllabus_delivery_run(
                fn() => migration_service::relink($userid, $id, (string) ($data->note ?? ''), $seen),
                $back
            );
        }
        $PAGE->navbar->add($label, $back);
        $PAGE->navbar->add($title);
        echo $OUTPUT->header();
        echo $OUTPUT->heading(s($label . ' · ' . $title));
        $form->display();
        echo $OUTPUT->footer();
        break;
    default:
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
