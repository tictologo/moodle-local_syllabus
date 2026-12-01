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
 * Adds or edits a component of a working revision and its links (HU-CAR-03 to 06, HU-EVA-03).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\form\syllabus_item_form;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\validation_exception;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = optional_param('id', 0, PARAM_INT);
$item = null;
if ($id) {
    $item = page::require_component(item_service::TABLE, ['id' => $id], 'syllabus_item');
    $revid = (int) $item->revid;
    $kind = $item->kind;
} else {
    $revid = required_param('revid', PARAM_INT);
    $kind = required_param('kind', PARAM_ALPHA);
}
if (!in_array($kind, item_service::KINDS, true) || ($item && $kind === item_service::OUTCOME)) {
    throw new \moodle_exception('error:accessdenied', 'local_syllabus');
}
$title = get_string(($item ? 'syl:edit:' : 'syl:add:') . $kind, 'local_syllabus');
$url = page::setup('/syllabus_item.php', $item ? ['id' => $id] : ['revid' => $revid, 'kind' => $kind], $title);
page::require_by_id(action::SYLLABUS_EDIT, target::SYLLABUS_REVISION, $revid);
$revision = syllabus_service::get_revision($revid);
$sections = [
    item_service::OBJECTIVE => 3,
    item_service::COMPETENCE => 4,
    item_service::OUTCOME => 5,
    item_service::TOPIC => 6,
    item_service::STRATEGY => 8,
    item_service::SOURCE => 9,
];
$back = new \core\url('/local/syllabus/syllabus.php', ['id' => $revid, 'section' => $sections[$kind]]);
$label = syllabus_service::label($revision, $revision->code);
page::add_subject_crumbs((int) $revision->unitid);
$PAGE->navbar->add($label, $back);
$PAGE->navbar->add($title);

// Choices offered; the service checks each one again.
$tree = item_service::topic_tree($revid);
$topics = [];
foreach ($tree as $topicid => $topic) {
    if ($item && (int) $topicid === (int) $item->id) {
        continue;
    }
    $topics[$topicid] = str_repeat('— ', (int) $topic->depth) . shorten_text($topic->title, 80);
}
$objectives = [];
foreach (item_service::items($revid, item_service::OBJECTIVE) as $objectiveid => $objective) {
    $objectives[$objectiveid] = shorten_text($objective->title, 80);
}
$selected = array_map(
    fn(\stdClass $o): string => $o->code . ' · ' . shorten_text($o->description, 70),
    item_service::selected_outcomes($revid)
);
$options = [
    'objectives' => $objectives,
    'topics' => $topics,
    'parents' => [0 => get_string('syl:root', 'local_syllabus')] + $topics,
    item_service::LINK_OUTCOMES => $selected,
    'outcomes' => $kind === item_service::OUTCOME
        ? array_diff_key(item_service::selectable_outcomes($revision), $selected)
        : $selected,
    'catalogue' => [],
];
if ($kind === item_service::COMPETENCE || $kind === item_service::STRATEGY) {
    $type = $kind === item_service::COMPETENCE ? catalog_service::TYPE_COMPETENCETYPE : catalog_service::TYPE_EVALSTRATEGY;
    $options['catalogue'] = catalog_service::selectable($type, $item ? [(int) $item->catalogitemid] : []);
}

$form = new syllabus_item_form($url, ['revid' => $revid, 'kind' => $kind, 'item' => $item, 'options' => $options]);
if ($item) {
    $values = (array) $item;
    $values['objectivetype'] = (int) $item->essential ? item_service::ESSENTIAL : item_service::TRANSVERSAL;
    $values['classification'] = (int) $item->essential ? item_service::BASIC : item_service::COMPLEMENTARY;
    foreach (item_service::LINKS[$kind] ?? [] as $link => $relation) {
        $field = $link === item_service::LINK_OUTCOMES ? 'outcomerevid' : 'toitemid';
        $values['link_' . $link] = array_values($DB->get_fieldset_select(
            item_service::RELATIONS,
            $field,
            'fromitemid = :id AND kind = :kind',
            ['id' => $id, 'kind' => $relation]
        ));
    }
    $form->set_data($values);
}
if ($form->is_cancelled()) {
    redirect($back);
}
if ($data = $form->get_data()) {
    $received = (array) $data;
    try {
        // One edit, one operation: fields and every group of links together (review of S5 to S7, finding 2).
        $links = [];
        foreach (array_keys(item_service::LINKS[$kind] ?? []) as $link) {
            $links[$link] = $received['link_' . $link] ?? [];
        }
        $id = item_service::save((int) $USER->id, $revid, $item ? $id : 0, $kind, $received, $links);
        redirect($back, get_string('changessaved'), null, \core\output\notification::NOTIFY_SUCCESS);
    } catch (validation_exception $e) {
        \core\notification::error(implode(' ', $e->errors));
    } catch (access_denied_exception $e) {
        throw new \moodle_exception('error:accessdenied', 'local_syllabus');
    }
}

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label . ' · ' . $title));
if ($kind === item_service::OUTCOME && !$options['outcomes']) {
    // Nothing to choose: said instead of an empty selector (AG-32).
    echo $OUTPUT->notification(get_string('syl:nooutcomesavailable', 'local_syllabus'), 'info', false);
}
$form->display();
echo $OUTPUT->footer();
