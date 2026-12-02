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
 * Record of a unit: summary, qualified registration and history (HU-PRO-01 to 06, 16).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\history\recorder;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\unit\category_link;
use local_syllabus\local\unit\registration;
use local_syllabus\local\unit\registration_alert;
use local_syllabus\local\unit\unit_service;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$tab = optional_param('tab', 'summary', PARAM_ALPHA);

$title = get_string('units', 'local_syllabus');
$url = page::setup('/unit.php', ['id' => $id, 'tab' => $tab], $title);
$target = page::require_unit_action(action::UNIT_VIEW, $id);

$view = unit_service::describe($id);
$unit = $view['unit'];
$archived = (int) $unit->status === unit_service::ARCHIVED;
$isprogram = $unit->unittype === unit_service::TYPE_PROGRAM;
$PAGE->set_title($unit->code . ' · ' . $unit->name);
$PAGE->navbar->add($title, new \core\url('/local/syllabus/units.php'));
$PAGE->navbar->add($unit->code);

// Name of a catalogue element, marked when archived (CA-PRO-04.2).
$name = function (?stdClass $item): string {
    if (!$item) {
        return '—';
    }
    $text = s($item->name);
    if ((int) $item->status === catalog_service::ARCHIVED) {
        $text .= ' ' . page::badge(get_string('catalog:archived', 'local_syllabus'));
    }
    return $text;
};

echo $OUTPUT->header();
echo $OUTPUT->heading(s($unit->code . ' · ' . $unit->name));
if ($archived) {
    echo $OUTPUT->notification(get_string('unit:archivednotice', 'local_syllabus'), 'warning', false);
} else if (\local_syllabus\local\assignment\assignment_service::is_vacant($id)) {
    // Unit without academic authority: approvals and sendings wait until one is registered (D-017).
    echo $OUTPUT->notification(get_string('vacancy:alert', 'local_syllabus', s($unit->code . ' ' . $unit->name)), 'warning', false);
}
// The coming end of the recorded validity of the qualified registration (HU-PRO-15, step 3).
$expiry = registration_alert::notice($unit);
if ($expiry) {
    $a = registration_alert::texts($expiry->registration);
    $a->resolution = s($a->resolution);
    $key = $a->late ? 'registration:expirylate' : 'registration:expirysoon';
    // A reference to check, not a verdict: the general rule may not apply to the programme (D-099 c, Codex S16-S19 H7).
    echo $OUTPUT->notification(get_string($key, 'local_syllabus', $a), 'warning', false);
}

// Actions of the curriculum manager; the operation itself checks the permission again.
$buttons = '';
if (page::can(action::UNIT_MANAGE, $target)) {
    $buttons .= $OUTPUT->single_button(new \core\url('/local/syllabus/unit_edit.php', ['id' => $id]), get_string('edit'), 'get');
    foreach (['archive', 'delete'] as $do) {
        $buttons .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/unit_action.php', ['id' => $id, 'do' => $do]),
            get_string('unit:' . $do, 'local_syllabus'),
            'get'
        );
    }
}
// Academic team: for the academic lead and the curriculum manager, not for the supervisor (CA-EQU-12.1, 12.4).
if (page::can(action::TEAM_VIEW, $target)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/team.php', ['unitid' => $id]),
        get_string('team', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
// Curricular referents and RAP of the formal programme, in the header of the unit (RN-PRO-18, HU-PRO-09).
if ($isprogram && page::can(action::REFERENT_VIEW, $target)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/referents.php', ['unitid' => $id]),
        get_string('referents', 'local_syllabus'),
        'get'
    );
}
// Study plans of programmes and continuing programmes, and the subjects owned by any unit (S5).
$plantarget = new \local_syllabus\local\access\target(\local_syllabus\local\access\target::PLAN, 0, $id, $unit->unittype);
if (page::can(action::PLAN_VIEW, $plantarget)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/plans.php', ['unitid' => $id]),
        get_string('plans', 'local_syllabus'),
        'get'
    );
}
if (page::can(action::UNIT_VIEW, $target)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/subjects.php', ['unitid' => $id]),
        get_string('subjects', 'local_syllabus'),
        'get'
    );
}
if (page::can(action::UNIT_REACTIVATE, $target)) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/unit_action.php', ['id' => $id, 'do' => 'reactivate']),
        get_string('unit:reactivate', 'local_syllabus'),
        'get'
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}

$tabs = [
    new \core\output\tabobject('summary', new \core\url($url, ['tab' => 'summary']), get_string('unit:summary', 'local_syllabus')),
];
if ($isprogram) {
    $tabs[] = new \core\output\tabobject(
        'registration',
        new \core\url($url, ['tab' => 'registration']),
        get_string('registration', 'local_syllabus')
    );
}
$canhistory = page::can(action::HISTORY_VIEW, $target);
if ($canhistory) {
    $historyurl = new \core\url($url, ['tab' => 'history']);
    $tabs[] = new \core\output\tabobject('history', $historyurl, get_string('history', 'local_syllabus'));
}
$tab = in_array($tab, array_map(fn($t) => $t->id, $tabs), true) ? $tab : 'summary';
echo page::tabs($tabs, $tab, $title);

if ($tab === 'summary') {
    $rows = [
        get_string('unit:code', 'local_syllabus') => s($unit->code),
        get_string('unit:type', 'local_syllabus') => get_string('unittype:' . $unit->unittype, 'local_syllabus'),
        get_string('unit:academicunit', 'local_syllabus') => $name($view['academicunit']),
    ];
    if ($isprogram) {
        $rows[get_string('unit:snies', 'local_syllabus')] = page::text_or_dash($unit->snies);
        $level = $view['level'] ? get_string('level:' . $view['level'], 'local_syllabus') : '—';
        $rows[get_string('unit:programtype', 'local_syllabus')] = $name($view['programtype']) . ' · ' . $level;
    }
    if ($unit->unittype === unit_service::TYPE_DEPARTMENT) {
        $rows[get_string('unit:adminplace', 'local_syllabus')] = get_string('unit:centralcampus', 'local_syllabus');
        $rows[get_string('unit:owns', 'local_syllabus')] = get_string('unit:ownscommon', 'local_syllabus');
    } else {
        $rows[get_string('unit:adminplace', 'local_syllabus')] = $name($view['adminplace']);
    }
    if ($isprogram) {
        $rows[get_string('unit:places', 'local_syllabus')] = $view['places']
            ? implode(', ', array_map($name, $view['places']))
            : get_string('unit:noplaces', 'local_syllabus');
        $offers = [];
        foreach ($view['offers'] as $offer) {
            $place = $offer['place'] ? $name($offer['place']) : get_string('unit:noplace', 'local_syllabus');
            $text = $name($offer['modality']) . ' · ' . $place;
            if ($offer['components']) {
                $text .= ' (' . implode(' + ', array_map($name, $offer['components'])) . ')';
            }
            $offers[] = html_writer::tag('li', $text);
        }
        $rows[get_string('unit:offers', 'local_syllabus')] = $offers
            ? html_writer::tag('ul', implode('', $offers), ['class' => 'mb-0']) : '—';
    }
    if ($unit->unittype === unit_service::TYPE_CONTINUING) {
        $rows[get_string('unit:continuingcategory', 'local_syllabus')] = $name($view['continuingcategory']);
        $rows[get_string('description')] = $unit->description === null ? '—' : format_text($unit->description, FORMAT_PLAIN);
    }
    // Optional links with Moodle categories: they only help to find courses and grant nothing (HU-PRO-14).
    $canlink = page::can(action::UNIT_MANAGE, $target);
    $links = [];
    foreach (category_link::for_unit($id, (int) $USER->id) as $link) {
        // The name is already formatted for the reader; a category the reader may not see is not named (H2).
        $text = s(get_string('unitcat:purpose:' . $link->purpose, 'local_syllabus')) . ': '
            . ($link->name === null ? page::badge(get_string('unitcat:unavailable', 'local_syllabus')) : $link->name);
        if ($canlink) {
            $text .= ' ' . page::row_action(
                new \core\url('/local/syllabus/unit_category.php', ['unitid' => $id, 'remove' => $link->purpose]),
                'i/borrar',
                get_string('unitcat:remove', 'local_syllabus', get_string('unitcat:purpose:' . $link->purpose, 'local_syllabus')),
                'rojo'
            );
        }
        $links[] = html_writer::tag('li', $text);
    }
    $value = $links ? html_writer::tag('ul', implode('', $links), ['class' => 'mb-0'])
        : get_string('unitcat:none', 'local_syllabus');
    if ($canlink) {
        $value .= html_writer::div(html_writer::link(
            new \core\url('/local/syllabus/unit_category.php', ['unitid' => $id]),
            get_string('unitcat:add', 'local_syllabus')
        ), 'mt-1');
    }
    $rows[get_string('unitcat:title', 'local_syllabus')] = $value;
    $rows[get_string('unit:status', 'local_syllabus')] = $archived
        ? page::badge(get_string('unit:archived', 'local_syllabus'))
        : page::badge(get_string('unit:active', 'local_syllabus'), 'success');
    $html = '';
    foreach ($rows as $label => $value) {
        $html .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3']);
        $html .= html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
    }
    echo html_writer::tag('dl', $html, ['class' => 'row sy-ficha']);
}

if ($tab === 'registration') {
    echo $OUTPUT->notification(get_string('registration:legend', 'local_syllabus'), 'info', false);
    $canedit = page::can(action::UNIT_MANAGE, $target);
    if ($canedit) {
        echo html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/registration_edit.php', ['unitid' => $id]),
            get_string('registration:add', 'local_syllabus'),
            'get'
        ), 'sy-acciones mb-3');
    }
    if (!$view['registrations']) {
        echo html_writer::tag('p', get_string('registration:none', 'local_syllabus'));
    } else {
        $table = new html_table();
        $table->head = [
            get_string('registration:resolution', 'local_syllabus'),
            get_string('registration:resolutiondate', 'local_syllabus'),
            get_string('registration:validity', 'local_syllabus'),
            get_string('registration:state', 'local_syllabus'),
            get_string('registration:sniesstatus', 'local_syllabus'),
            get_string('registration:degreetitle', 'local_syllabus'),
            get_string('registration:notes', 'local_syllabus'),
            '',
        ];
        $table->attributes['class'] = 'generaltable sy-tabla';
        $day = fn(int $time): string => institutional_clock::format($time, 'Y-m-d');
        foreach ($view['registrations'] as $reg) {
            $validity = registration::validity($reg);
            $variant = $validity === registration::VALID ? 'success' : 'warning';
            $table->data[] = [
                s($reg->resolution),
                $day((int) $reg->resolutiondate),
                ((int) $reg->startdate === 0 ? get_string('registration:nodata', 'local_syllabus') : $day((int) $reg->startdate))
                    . ' – ' . $day((int) $reg->expirydate),
                page::badge(get_string('registration:' . $validity, 'local_syllabus'), $variant),
                get_string('sniesstatus:' . $reg->sniesstatus, 'local_syllabus'),
                s((string) $reg->degreetitle),
                $reg->notes === null ? '' : format_text($reg->notes, FORMAT_PLAIN),
                $canedit ? page::row_action(
                    new \core\url('/local/syllabus/registration_edit.php', ['unitid' => $id, 'id' => $reg->id]),
                    'i/editar',
                    get_string('edit')
                ) : '',
            ];
        }
        echo html_writer::table($table);
    }
}

if ($tab === 'history' && $canhistory) {
    $entries = recorder::get_for_unit($id, 0, 100);
    $actorids = array_map(fn($e) => (int) $e->actorid, $entries);
    foreach ($entries as $entry) {
        // A substitute acts on behalf of the principal it replaces (CA-EQU-09.4).
        if (!empty($entry->details['onbehalfof'])) {
            $actorids[] = (int) $entry->details['onbehalfof'];
        }
    }
    $actorids = array_unique($actorids);
    $userfields = 'id, ' . implode(', ', \core_user\fields::get_name_fields());
    $actors = $actorids ? $DB->get_records_list('user', 'id', $actorids, '', $userfields) : [];
    $table = new html_table();
    $table->head = [get_string('date'), get_string('history:action', 'local_syllabus'), get_string('user'),
        get_string('history:capacity', 'local_syllabus')];
    $table->attributes['class'] = 'generaltable sy-tabla';
    foreach ($entries as $entry) {
        $key = 'history:' . $entry->action;
        $table->data[] = [
            institutional_clock::format((int) $entry->timecreated, 'Y-m-d H:i'),
            get_string_manager()->string_exists($key, 'local_syllabus') ? s(get_string($key, 'local_syllabus')) : s($entry->action),
            isset($actors[$entry->actorid]) ? s(fullname($actors[$entry->actorid])) : '—',
            empty($entry->details['onbehalfof']) || !isset($actors[$entry->details['onbehalfof']])
                ? page::text_or_dash((string) $entry->capacity)
                : get_string('history:onbehalfof', 'local_syllabus', s(fullname($actors[$entry->details['onbehalfof']]))),
        ];
    }
    // Without movements, an empty state instead of an empty table (AG-12).
    echo $entries ? html_writer::table($table) : html_writer::div(get_string('history:empty', 'local_syllabus'), 'sy-vacio');
}

echo $OUTPUT->footer();
