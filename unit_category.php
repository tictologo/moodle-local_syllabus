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
 * Link a unit with a Moodle category for a purpose, or remove a link (HU-PRO-14).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\unit_category_form;
use local_syllabus\local\access\action;
use local_syllabus\local\unit\category_link;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$unitid = required_param('unitid', PARAM_INT);
$remove = optional_param('remove', '', PARAM_ALPHA);

$title = get_string('unitcat:title', 'local_syllabus');
$url = page::setup('/unit_category.php', array_filter(['unitid' => $unitid, 'remove' => $remove]), $title);
page::require_unit_action(action::UNIT_MANAGE, $unitid);
$unit = $DB->get_record('local_syllabus_unit', ['id' => $unitid], 'id, code, name', MUST_EXIST);
$back = new \core\url('/local/syllabus/unit.php', ['id' => $unitid]);
$PAGE->navbar->add(get_string('units', 'local_syllabus'), new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code, $back);
$PAGE->navbar->add($title);
$userid = (int) $USER->id;

if ($remove !== '') {
    if (!in_array($remove, category_link::PURPOSES, true)) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
    if (optional_param('confirm', 0, PARAM_BOOL) && confirm_sesskey()) {
        try {
            category_link::unlink($userid, $unitid, $remove);
            redirect($back, get_string('unitcat:removed', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
        } catch (validation_exception $e) {
            redirect($back, implode(' ', array_map('s', $e->errors)), null, \core\output\notification::NOTIFY_ERROR);
        } catch (\local_syllabus\local\access\access_denied_exception $e) {
            throw new \moodle_exception('error:accessdenied', 'local_syllabus');
        }
    }
    echo $OUTPUT->header();
    echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name));
    echo $OUTPUT->confirm(
        get_string('unitcat:confirmremove', 'local_syllabus', get_string('unitcat:purpose:' . $remove, 'local_syllabus')),
        new \core\url($url, ['confirm' => 1, 'sesskey' => sesskey()]),
        $back
    );
    echo $OUTPUT->footer();
    die;
}

$form = new unit_category_form($url, ['categories' => category_link::options()]);
$form->set_data(['unitid' => $unitid]);
if ($form->is_cancelled()) {
    redirect($back);
}
if ($submitted = $form->get_data()) {
    try {
        category_link::link($userid, $unitid, (string) $submitted->purpose, (int) $submitted->categoryid);
        redirect($back, get_string('unitcat:saved', 'local_syllabus'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', array_map('s', $e->errors)));
    } catch (\local_syllabus\local\access\access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name . ' · ' . $title));
$form->display();
echo $OUTPUT->footer();
