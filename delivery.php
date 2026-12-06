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
 * A delivery of academic inputs: its topics, the content of the one chosen, its resources, its sources, the last
 * return with its rubric, the comments of the disciplinary review and its decisions (HU-INS-02 to HU-INS-13, CA-INS-14).
 *
 * The three progress figures stay apart: elaboration, approval and sufficiency (CA-INS-06.6). The buttons are a guide
 * only: every operation checks the permission and the state again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\migration_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\delivery\rubric;
use local_syllabus\local\delivery\source_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\workflow\decision_service;
use local_syllabus\local\workflow\delivery_target;
use local_syllabus\output\delivery_review;
use local_syllabus\output\page;

require_once(__DIR__ . '/../../config.php');
require_login(null, false);

$id = required_param('id', PARAM_INT);
$topicid = optional_param('topic', 0, PARAM_INT);
$title = get_string('ins:title', 'local_syllabus');
$url = page::setup('/delivery.php', ['id' => $id] + ($topicid ? ['topic' => $topicid] : []), $title);
$target = page::require_by_id(action::DELIVERY_VIEW, target::DELIVERY, $id);
$delivery = delivery_service::get($id);
$label = delivery_target::label_of($delivery);
$canedit = page::can(action::DELIVERY_EDIT, $target);
$candownload = page::can(action::FILE_DOWNLOAD, $target);
$context = \core\context\system::instance();
$PAGE->set_title($label);
$list = new \core\url('/local/syllabus/deliveries.php', ['subjectid' => $delivery->subjectid]);
// The crumb of the list only links for whoever may open it: a disciplinary reviewer reads this delivery alone (AG-40).
try {
    $canlist = page::can(action::DELIVERY_VIEW, target::subject_deliveries((int) $delivery->subjectid));
} catch (\local_syllabus\local\access\access_denied_exception $e) {
    $canlist = false;
}
if ($canlist) {
    $PAGE->navbar->add(s($delivery->code) . ' · ' . $title, $list);
} else {
    $PAGE->navbar->add(get_string('mywork', 'local_syllabus'), new \core\url('/local/syllabus/mywork.php'));
}
$PAGE->navbar->add($label);

$topics = delivery_service::topics($id, (int) $delivery->syllabusrevid);
if ($topicid && !isset($topics[$topicid])) {
    $topicid = 0;
}
if (!$topicid && $topics) {
    $topicid = (int) array_key_first($topics);
}
$variants = [
    delivery_service::TOPIC_PENDING => 'secondary',
    delivery_service::TOPIC_INPROGRESS => 'warning',
    delivery_service::TOPIC_DEVELOPED => 'success',
];

echo $OUTPUT->header();
echo $OUTPUT->heading(s($label));
$status = page::badge(
    get_string('ins:status:' . $delivery->status, 'local_syllabus'),
    $delivery->status === delivery_service::APPROVED ? 'success' : 'secondary'
);
if ((int) $delivery->originid) {
    // Where it comes from: a new delivery of an approved one or a migration (CA-INS-11.1, CA-INS-13.2).
    $origin = html_writer::link(
        new \core\url('/local/syllabus/delivery.php', ['id' => $delivery->originid]),
        s(get_string('ins:origin', 'local_syllabus', (int) $delivery->originid))
    );
    $status .= ' ' . html_writer::span($origin, 'small');
}
if ((int) $delivery->syllabusrevid !== (int) $delivery->currentrevid) {
    // A delivery on a version that is no longer current is kept but neither submitted nor approved (Q-48).
    $status .= ' ' . page::badge(get_string('ins:revnotcurrent', 'local_syllabus'), 'warning');
}
// The line only holds the pills: each one draws its own outline (AG-22, AG-47).
echo html_writer::tag('p', $status, ['class' => 'sy-estado-linea']);
if (in_array($delivery->status, [delivery_service::APPROVED, delivery_service::SUPERSEDED], true)) {
    // The academic approval does not replace the pedagogical and didactic validation of CREA (RN-INS-40, CA-INS-08.7).
    echo $OUTPUT->notification(s(get_string('ins:approvalscope', 'local_syllabus')), 'info', false);
}
$topicmenu = [];
foreach ($topics as $dtid => $row) {
    $topicmenu[$dtid] = $row->number . ' ' . $row->title;
}
$return = $delivery->status === delivery_service::DRAFT ? rubric::last_return($id) : null;
$affected = [];
if ($return) {
    foreach ($return->rubric as $entry) {
        foreach ($entry['topics'] as $dtid) {
            $affected[$dtid] = true;
        }
    }
}

// Three figures that do not mix (CA-INS-06.5, 06.6).
$progress = delivery_service::progress($id);
$figures = [
    get_string('ins:elaboration', 'local_syllabus') => get_string('ins:progress', 'local_syllabus', (object) $progress),
    get_string('ins:approval', 'local_syllabus') => get_string(
        $delivery->status === delivery_service::APPROVED ? 'ins:approved' : 'ins:notapproved',
        'local_syllabus'
    ),
    get_string('ins:sufficiency', 'local_syllabus') => match (true) {
        in_array($delivery->status, [delivery_service::APPROVED, delivery_service::SUPERSEDED], true)
            => get_string('ins:sufficient', 'local_syllabus'),
        $return !== null => get_string('ins:cause', 'local_syllabus', get_string(
            'ins:cause:' . rubric::principal_cause($return->rubric),
            'local_syllabus'
        )),
        default => get_string('ins:notassessed', 'local_syllabus'),
    },
];
// Who reviews the delivery from the discipline, for whoever assigns the reviewers (HU-EQU-05, AG-41).
if (page::can(action::ASSIGNMENT_MANAGE_TEAM, target::unit((int) $delivery->unitid))) {
    $reviewers = assignment_service::delivery_reviewers($id);
    if ($reviewers) {
        $names = [];
        foreach ($reviewers as $reviewer) {
            $person = core_user::get_user((int) $reviewer->userid);
            $names[] = ($person ? fullname($person) : '—') . ' (' . institutional_clock::format((int) $reviewer->timestart, 'Y-m-d')
                . ' → ' . institutional_clock::format((int) $reviewer->timeend, 'Y-m-d') . ')';
        }
        $figures[get_string('role:reviewer', 'local_syllabus')] = implode('; ', $names);
    }
}
$pending = resource_service::pending_count($id);
if ($pending) {
    $figures[get_string('ins:res:pendingcount', 'local_syllabus')] = (string) $pending;
}
$items = '';
// The figures as compact cards, each apart so that they do not mix (RD-001, visual pass 1.1 H-11).
foreach ($figures as $name => $value) {
    $items .= html_writer::div(
        html_writer::div(s($name), 'sy-kpi-nombre small text-muted')
        . html_writer::div(s($value), 'sy-kpi-valor h6 mb-0'),
        'sy-kpi card card-body'
    );
}
echo html_writer::div($items, 'sy-kpis sy-avance mb-3');

$decisionurl = fn(string $do): \core\url => new \core\url(
    '/local/syllabus/decision.php',
    ['type' => delivery_target::TYPE, 'id' => $id, 'do' => $do]
);
$buttons = '';
if ($delivery->status === delivery_service::DRAFT && page::can(action::DELIVERY_SUBMIT, $target)) {
    $buttons .= $OUTPUT->single_button(
        $decisionurl('submit'),
        get_string('decision:submit', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
}
if ($delivery->status === delivery_service::PENDING && page::can(action::DELIVERY_DECIDE, $target)) {
    // Approve or return with the rubric of sufficiency (HU-INS-08, HU-INS-09).
    $buttons .= $OUTPUT->single_button(
        $decisionurl('approve'),
        get_string('decision:approve', 'local_syllabus'),
        'get',
        ['type' => \core\output\single_button::BUTTON_PRIMARY]
    );
    $buttons .= $OUTPUT->single_button($decisionurl('return'), get_string('decision:return', 'local_syllabus'), 'get');
}
if (decision_service::can_withdraw((int) $USER->id, delivery_target::TYPE, $id)) {
    $buttons .= $OUTPUT->single_button($decisionurl('withdraw'), get_string('decision:withdraw', 'local_syllabus'), 'get');
}
if ($canedit) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/delivery_resource.php', ['deliveryid' => $id]),
        get_string('ins:res:add', 'local_syllabus'),
        'get'
    );
}
$actionurl = fn(string $do): \core\url => new \core\url('/local/syllabus/delivery_action.php', ['do' => $do, 'id' => $id]);
$offer = migration_service::offer($delivery);
if (
    $delivery->status === delivery_service::APPROVED && $offer === ''
    && page::can(action::DELIVERY_START, target::subject((int) $delivery->subjectid))
) {
    $buttons .= $OUTPUT->single_button($actionurl('derive'), get_string('ins:derive', 'local_syllabus'), 'get');
}
if ($offer === 'migrate' && page::can(action::DELIVERY_MIGRATE, $target)) {
    $buttons .= $OUTPUT->single_button($actionurl('migrate'), get_string('ins:migrate', 'local_syllabus'), 'get');
}
if ($offer === 'relink' && page::can(action::DELIVERY_RELINK, $target)) {
    $buttons .= $OUTPUT->single_button($actionurl('relink'), get_string('ins:relink', 'local_syllabus'), 'get');
}
if (
    in_array($delivery->status, delivery_service::IN_PROGRESS, true)
    && page::can(action::ASSIGNMENT_MANAGE_TEAM, target::unit((int) $delivery->unitid))
) {
    // A disciplinary reviewer on this very delivery (HU-EQU-05).
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/assignment_edit.php', ['unitid' => $delivery->unitid, 'kind' => 'reviewer',
            'deliveryid' => $id]),
        get_string('assignment:addreviewer', 'local_syllabus'),
        'get'
    );
}
if (page::can(action::SYLLABUS_VIEW, target::syllabus_revision((int) $delivery->syllabusrevid))) {
    $buttons .= $OUTPUT->single_button(
        new \core\url('/local/syllabus/syllabus.php', ['id' => $delivery->syllabusrevid, 'section' => 6]),
        get_string('ins:syllabus', 'local_syllabus'),
        'get'
    );
}
if ($buttons) {
    echo html_writer::div($buttons, 'sy-acciones mb-3');
}
if ($delivery->status === delivery_service::DRAFT && !$canedit) {
    echo $OUTPUT->notification(get_string('ins:readonly', 'local_syllabus'), 'info', false);
}
if ($return) {
    echo delivery_review::returned($return, $topicmenu);
}

// Topics: those of the scope, and the other final topics of the revision greyed out, so that the full structure stays
// visible without being editable (CA-INS-01.5, CA-INS-03.9).
$inscope = [];
foreach ($topics as $row) {
    $inscope[(int) $row->topicid] = $row;
}
$nav = '';
foreach (delivery_service::final_topics((int) $delivery->syllabusrevid) as $finalid => $final) {
    $text = s($final->number . ' ' . $final->title);
    $row = $inscope[$finalid] ?? null;
    if (!$row) {
        $nav .= html_writer::tag('li', $text . ' ' . html_writer::span(
            s(get_string('ins:outofscope', 'local_syllabus')),
            'small'
        ), ['class' => 'list-group-item text-muted']);
        continue;
    }
    $pill = page::badge(get_string('ins:topic:' . $row->status, 'local_syllabus'), $variants[$row->status]);
    if (!empty($row->needsreview)) {
        // Affected or new after a migration (CA-INS-13.2).
        $pill .= ' ' . page::badge(get_string('ins:needsreview', 'local_syllabus'), 'info');
    }
    if (isset($affected[(int) $row->id])) {
        // Named by the last return (CA-INS-09.5).
        $pill .= ' ' . page::badge(get_string('ins:affected', 'local_syllabus'), 'warning');
    }
    $link = html_writer::link(new \core\url('/local/syllabus/delivery.php', ['id' => $id, 'topic' => $row->id]), $text);
    $nav .= html_writer::tag('li', $link . '<br>' . $pill, [
        'class' => 'list-group-item' . ((int) $row->id === $topicid ? ' font-weight-bold fw-bold' : ''),
        'aria-current' => (int) $row->id === $topicid ? 'true' : null,
    ]);
}
$main = '';
if ($topicid) {
    $row = $DB->get_record(delivery_service::TOPICS, ['id' => $topicid, 'deliveryid' => $id], '*', MUST_EXIST);
    $current = $topics[$topicid];
    $main .= $OUTPUT->heading(s($current->number . ' ' . $current->title), 3);
    $actions = '';
    if ($canedit) {
        $actions .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/delivery_topic.php', ['id' => $topicid]),
            get_string('ins:edittopic', 'local_syllabus'),
            'get'
        );
        $actions .= $OUTPUT->single_button(
            new \core\url('/local/syllabus/delivery_sources.php', ['id' => $topicid]),
            get_string('ins:src:edit', 'local_syllabus'),
            'get'
        );
        if ($row->status !== delivery_service::TOPIC_DEVELOPED) {
            $actions .= $OUTPUT->single_button(
                new \core\url('/local/syllabus/delivery_action.php', ['do' => 'develop', 'id' => $topicid]),
                get_string('ins:markdeveloped', 'local_syllabus'),
                'post',
                ['type' => \core\output\single_button::BUTTON_PRIMARY]
            );
        }
    }
    if ($actions) {
        $main .= html_writer::div($actions, 'sy-acciones mb-3');
    }
    if ($row->status !== delivery_service::TOPIC_DEVELOPED) {
        $missing = delivery_service::missing_minimums($row);
        if ($missing) {
            $names = array_map(fn(string $m): string => get_string('ins:min:' . $m, 'local_syllabus'), $missing);
            $main .= $OUTPUT->notification(s(get_string('ins:missing', 'local_syllabus', implode('; ', $names))), 'info', false);
        }
    }
    $sections = [
        'development' => ['development'],
        'context' => ['guidingquestion', 'contextualization', 'example', 'application'],
        'resources' => ['suggestedres'],
    ];
    foreach ($sections as $section => $fields) {
        $main .= $OUTPUT->heading(s(get_string('ins:section:' . $section, 'local_syllabus')), 4);
        if ($section === 'context') {
            // The application is a didactic hint, not a learning activity: CREA designs those (CA-INS-03.6).
            $main .= html_writer::tag('p', s(get_string('ins:applicationnote', 'local_syllabus')), ['class' => 'small']);
        }
        $dl = '';
        foreach ($fields as $field) {
            $text = (string) $row->$field;
            if ($field === 'development' && $candownload) {
                $text = file_rewrite_pluginfile_urls(
                    $text,
                    'pluginfile.php',
                    $context->id,
                    'local_syllabus',
                    delivery_service::DEVAREA,
                    $topicid
                );
            }
            $shown = delivery_service::filled($text)
                ? format_text($text, (int) $row->textformat, ['context' => $context])
                : html_writer::span('—', 'text-muted');
            $dl .= html_writer::tag('dt', s(get_string('ins:field:' . $field, 'local_syllabus')))
                . html_writer::tag('dd', $shown);
        }
        $main .= html_writer::tag('dl', $dl);
    }

    // Sources of the syllabus used in this topic, and the planned ones that did not fit (CA-INS-04.8).
    $sources = source_service::for_topic((int) $delivery->syllabusrevid, (int) $current->topicid, $topicid);
    $main .= $OUTPUT->heading(s(get_string('ins:src:title', 'local_syllabus')), 4);
    $lines = [];
    foreach ($sources as $source) {
        if (!$source->used && !$source->notpertinent && !$source->planned) {
            continue;
        }
        $state = $source->notpertinent ? get_string('ins:src:notpertinent', 'local_syllabus')
            : ($source->used ? get_string('ins:src:used', 'local_syllabus') : get_string('ins:src:unmarked', 'local_syllabus'));
        $line = s(shorten_text(trim(strip_tags((string) $source->description)), 200)) . ' · ' . s($state);
        if ($source->planned) {
            $line .= ' · ' . s(get_string('ins:src:planned', 'local_syllabus'));
        }
        if ($source->notpertinent) {
            $line .= '<br>' . html_writer::span(s($source->note), 'small');
        }
        $lines[] = html_writer::tag('li', $line);
    }
    $main .= $lines ? html_writer::tag('ul', implode('', $lines)) : html_writer::div(
        get_string('ins:src:empty', 'local_syllabus'),
        'sy-vacio'
    );
}
echo html_writer::start_div('row');
echo html_writer::div(
    $OUTPUT->heading(s(get_string('ins:topics', 'local_syllabus')), 3) . html_writer::tag('ul', $nav, ['class' => 'list-group']),
    'col-md-4 mb-3'
);
echo html_writer::div($main, 'col-md-8');
echo html_writer::end_div();

// Resources of the delivery, with their condition of use and their topics (HU-INS-04, HU-INS-05).
$resources = resource_service::for_delivery($id);
echo $OUTPUT->heading(s(get_string('ins:res:title', 'local_syllabus')), 3);
if (!$resources) {
    echo html_writer::div(get_string('ins:res:none', 'local_syllabus'), 'sy-vacio');
} else {
    $files = $candownload ? resource_service::files(array_keys($resources)) : [];
    $table = new html_table();
    $table->attributes['class'] = 'generaltable sy-tabla';
    $table->head = [
        get_string('ins:res:name', 'local_syllabus'),
        get_string('ins:res:type', 'local_syllabus'),
        get_string('ins:res:usecondition', 'local_syllabus'),
        get_string('ins:res:topics', 'local_syllabus'),
        get_string('ins:res:access', 'local_syllabus'),
    ];
    if ($canedit) {
        $table->head[] = get_string('actions');
    }
    foreach ($resources as $resource) {
        $numbers = [];
        foreach ($resource->topics as $dtid) {
            $numbers[] = isset($topics[$dtid]) ? $topics[$dtid]->number : '?';
        }
        sort($numbers, SORT_NATURAL);
        $condition = get_string('ins:cond:' . $resource->usecondition, 'local_syllabus');
        $condition = $resource->usecondition === resource_service::PENDING ? page::badge($condition, 'warning') : s($condition);
        $access = '—';
        $file = $files[(int) $resource->id] ?? null;
        if ($file) {
            $fileurl = \core\url::make_pluginfile_url(
                $context->id,
                'local_syllabus',
                resource_service::FILEAREA,
                (int) $resource->id,
                '/',
                $file->get_filename(),
                true
            );
            $access = html_writer::link($fileurl, s($file->get_filename())) . ' · ' . display_size($file->get_filesize());
        } else if ($resource->url !== null && $resource->url !== '') {
            $access = html_writer::link($resource->url, s(shorten_text($resource->url, 60)), [
                'target' => '_blank',
                'rel' => 'noopener noreferrer',
            ]);
        }
        $cells = [
            s($resource->name) . '<br>' . html_writer::span(s($resource->authorship), 'small'),
            s((string) $resource->typename),
            $condition,
            s(implode(', ', $numbers)),
            $access,
        ];
        if ($canedit) {
            $cells[] = page::row_action(
                new \core\url('/local/syllabus/delivery_resource.php', ['deliveryid' => $id, 'id' => $resource->id]),
                'i/editar',
                get_string('edit') . ' · ' . $resource->name
            ) . page::row_action(
                new \core\url('/local/syllabus/delivery_action.php', ['do' => 'deleteresource', 'id' => $resource->id]),
                'i/borrar',
                get_string('delete') . ' · ' . $resource->name,
                'rojo'
            );
        }
        $table->data[] = $cells;
    }
    echo html_writer::table($table);
}

// Decisions on the delivery (HU-INS-07).
echo delivery_review::comments($id, (int) $USER->id, $topicmenu);

$decisions = decision_service::decisions_of(delivery_target::TYPE, [$id], 100);
if ($decisions) {
    $actors = $DB->get_records_list('user', 'id', array_unique(array_column($decisions, 'actorid')));
    $history = new html_table();
    $history->attributes['class'] = 'generaltable sy-tabla';
    $history->caption = get_string('decision:history', 'local_syllabus');
    $history->head = [
        get_string('decision:when', 'local_syllabus'),
        get_string('decision:action', 'local_syllabus'),
        get_string('decision:actor', 'local_syllabus'),
        get_string('decision:reason', 'local_syllabus'),
    ];
    foreach ($decisions as $decision) {
        $actor = isset($actors[$decision->actorid]) ? s(fullname($actors[$decision->actorid])) : '—';
        $actor .= ' · ' . s(get_string('capacity:' . $decision->capacity, 'local_syllabus'));
        if ((int) $decision->selfapproval) {
            // Marked like the syllabi and the plans (D-060, AG-41).
            $actor .= ' ' . page::badge(get_string('decision:selfapproval', 'local_syllabus'), 'warning');
        }
        $history->data[] = [
            s(institutional_clock::format((int) $decision->timecreated, 'Y-m-d H:i')),
            s(get_string('decision:action' . $decision->action, 'local_syllabus')),
            $actor,
            page::text_or_dash($decision->reason),
        ];
    }
    echo html_writer::table($history);
}
echo $OUTPUT->footer();
