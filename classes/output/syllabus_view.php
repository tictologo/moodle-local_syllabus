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

use html_writer;
use local_syllabus\local\history\recorder;
use local_syllabus\local\syllabus\alignment;
use local_syllabus\local\syllabus\item_service;
use local_syllabus\local\syllabus\syllabus_service;
use local_syllabus\local\syllabus\validator;

/**
 * Sections of the editor of a syllabus revision (HU-CAR-01 to 06, HU-EVA-01, 03).
 *
 * Each section is rendered from the content loaded once. Links to change something appear only when the user may edit
 * the revision; the operation checks the permission again on the server (CA-CAR-16.1). The texts are plain and escaped.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syllabus_view {
    /** @var int Most decisions shown in the history of a syllabus, newest first. */
    public const MAX_HISTORY = 100;

    /** @var \stdClass Revision with its subject. */
    private \stdClass $revision;

    /** @var bool Whether the user may edit. */
    private bool $canedit;

    /** @var \stdClass[][] Components by kind. */
    private array $items = [];

    /** @var array Relations by kind and origin. */
    private array $from = [];

    /** @var \stdClass[] Topics in the order of the tree. */
    private array $tree;

    /** @var \stdClass[] Outcomes selected. */
    private array $outcomes;

    /**
     * Loads the content of a revision.
     *
     * @param int $revid Revision, already authorised for reading.
     * @param bool $canedit Whether the user may edit it.
     */
    public function __construct(int $revid, bool $canedit) {
        $this->revision = syllabus_service::get_revision($revid);
        $this->canedit = $canedit;
        foreach (item_service::KINDS as $kind) {
            $this->items[$kind] = [];
        }
        foreach (item_service::items($revid) as $item) {
            $this->items[$item->kind][(int) $item->id] = $item;
        }
        foreach (item_service::relations($revid) as $rel) {
            $this->from[$rel->kind][(int) $rel->fromitemid][] = $rel;
        }
        $this->tree = item_service::topic_tree($revid);
        $this->outcomes = item_service::selected_outcomes($revid);
    }

    /**
     * Navigation of the 12 sections in their four groups (CA-CAR-01.2).
     *
     * @param int $current Section shown.
     * @return string
     */
    public function navigation(int $current): string {
        global $OUTPUT;
        $out = '';
        $options = [];
        $selected = '';
        foreach (syllabus_service::GROUPS as $group => $sections) {
            $links = '';
            $grouplabel = get_string('syl:group:' . $group, 'local_syllabus');
            foreach ($sections as $number => $key) {
                $label = $number . '. ' . get_string('syl:section:' . $key, 'local_syllabus');
                $url = new \core\url('/local/syllabus/syllabus.php', ['id' => $this->revision->id, 'section' => $number]);
                $attributes = ['class' => 'list-group-item list-group-item-action' . ($number === $current ? ' active' : '')];
                if ($number === $current) {
                    $attributes['aria-current'] = 'page';
                }
                $links .= html_writer::link($url, s($label) . $this->section_state($number), $attributes);
                $filled = $this->section_filled($number);
                // The selector of narrow screens carries the state too, as plain text (H-08).
                $options[$grouplabel][$url->out(false)] = $label . ($filled === null ? ''
                    : ' · ' . get_string($filled ? 'syl:state:filled' : 'syl:state:empty', 'local_syllabus'));
                if ($number === $current) {
                    $selected = $url->out(false);
                }
            }
            $out .= html_writer::tag('h3', s(get_string('syl:group:' . $group, 'local_syllabus')), ['class' => 'h6 mt-3']);
            $out .= html_writer::div($links, 'list-group');
        }
        // Under 768 px the twelve sections become one selector above the content (AG-17).
        $select = new \core\output\url_select([$options], $selected, null);
        $select->set_label(get_string('syl:sections', 'local_syllabus'), ['class' => bootstrap::visually_hidden()]);
        $select->attributes['aria-label'] = get_string('syl:sections', 'local_syllabus');
        return html_writer::div($OUTPUT->render($select), 'd-md-none mb-3')
            . html_writer::tag('nav', $out, [
                'aria-label' => get_string('syl:sections', 'local_syllabus'),
                'class' => 'sy-apartados-lista',
            ]);
    }

    /**
     * Small state of a section beside its link: whether it already has content (RC-001). Sections of review have none.
     *
     * @param int $section Number from 1 to 12.
     * @return string Html, empty when the section has no state.
     */
    private function section_state(int $section): string {
        $filled = $this->section_filled($section);
        if ($filled === null) {
            return '';
        }
        return ' ' . html_writer::span(
            s(get_string($filled ? 'syl:state:filled' : 'syl:state:empty', 'local_syllabus')),
            'badge sy-apartado-estado ' . ($filled ? 'sy-con-contenido' : 'sy-sin-contenido')
        );
    }

    /**
     * Whether a section already has content; null for the sections of review, which have no state.
     *
     * @param int $section Number from 1 to 12.
     * @return bool|null
     */
    private function section_filled(int $section): ?bool {
        return match ($section) {
            1 => true,
            2 => trim((string) $this->revision->justification) !== '',
            3 => !empty($this->items[item_service::OBJECTIVE]),
            4 => !empty($this->items[item_service::COMPETENCE]),
            5 => !empty($this->outcomes),
            6 => !empty($this->items[item_service::TOPIC]),
            7 => trim((string) $this->revision->methodology) !== '',
            8 => !empty($this->items[item_service::STRATEGY]),
            9 => !empty($this->items[item_service::SOURCE]),
            default => null,
        };
    }

    /**
     * One section.
     *
     * @param int $section Number from 1 to 12.
     * @return string
     */
    public function section(int $section): string {
        $key = syllabus_service::sections()[$section];
        $heading = html_writer::tag(
            'h3',
            s($section . '. ' . get_string('syl:section:' . $key, 'local_syllabus')),
            ['class' => 'h4']
        );
        return $heading . $this->{'render_' . $key}();
    }

    /**
     * Section 1: identification and dedication, read from the identity (CA-CAR-02.1, 02.5, 02.6).
     *
     * @return string
     */
    private function render_identification(): string {
        $id = syllabus_service::identification((int) $this->revision->id);
        $na = get_string('syl:notdefined', 'local_syllabus');
        $rows = [
            get_string('subject:code', 'local_syllabus') => s($id->code),
            get_string('subject:name', 'local_syllabus') => s($id->name),
            get_string('subject:institutionalcode', 'local_syllabus') => s($id->sui),
            get_string('syl:ownerunit', 'local_syllabus') => s($id->unit->code . ' · ' . $id->unit->name),
            get_string('syl:coursetype', 'local_syllabus') => s($id->coursetype ?? $na),
            get_string('syl:modality', 'local_syllabus') => s($id->modality ?? $na),
            get_string('subject:credits', 'local_syllabus') => $id->credits === null ? '—' : (int) $id->credits,
            get_string('syl:hoursdirect', 'local_syllabus') => (int) $id->hoursdirect,
        ];
        if ($id->virtual) {
            // Only a virtual subject breaks down its direct accompaniment (D-058).
            $value = fn(?int $hours): string => $hours === null ? $na : (string) $hours;
            $rows[get_string('syl:hourssync', 'local_syllabus')] = $value($id->hourssync);
            $rows[get_string('syl:hoursasync', 'local_syllabus')] = $value($id->hoursasync);
        }
        $rows[get_string('syl:hoursindep', 'local_syllabus')] = (int) $id->hoursindep;
        $rows[get_string('syl:hourstotal', 'local_syllabus')] = (int) $id->total;
        $requisites = [];
        foreach ($id->requisites as $requisite) {
            $requisites[] = s($requisite['plan'] . ' · ' . get_string('syl:requisite:' . $requisite['kind'], 'local_syllabus')
                . ' · ' . $requisite['code'] . ' ' . $requisite['name']);
        }
        $rows[get_string('syl:requisites', 'local_syllabus')] = $requisites ? implode('<br>', $requisites)
            : s(get_string('syl:norequisites', 'local_syllabus'));
        $plans = [];
        foreach ($id->plans as $plan) {
            $plans[] = s($plan->code . ' · ' . $plan->name)
                . ($plan->planlevel ? ' · ' . get_string('participation:level', 'local_syllabus')
                . ' ' . (int) $plan->planlevel : '');
        }
        $rows[get_string('syl:context', 'local_syllabus')] = $plans ? implode('<br>', $plans) : s($na);
        if ($id->graduateprofile !== null) {
            $rows[get_string('syl:graduateprofile', 'local_syllabus')] = nl2br(s($id->graduateprofile));
        }
        $out = self::fields($rows);
        $note = $id->fixed ? 'syl:identificationfixed' : 'syl:identificationnote';
        $out .= html_writer::tag('p', s(get_string($note, 'local_syllabus')), ['class' => 'text-muted']);
        if ($id->virtual) {
            $out .= $this->edit_section_button(1, get_string('syl:editbreakdown', 'local_syllabus'));
        }
        return $out;
    }

    /**
     * Section 2: justification.
     *
     * @return string
     */
    private function render_justification(): string {
        return $this->text($this->revision->justification) . $this->edit_section_button(2);
    }

    /**
     * Section 3: objectives, essential or transversal, with their cognitive level (D-049, D-050).
     *
     * @return string
     */
    private function render_objectives(): string {
        $rows = [];
        foreach ($this->items[item_service::OBJECTIVE] as $id => $objective) {
            $type = get_string((int) $objective->essential ? 'syl:essential' : 'syl:transversal', 'local_syllabus');
            $level = $objective->cognitivelevel
                ? get_string('syl:level:' . $objective->cognitivelevel, 'local_syllabus')
                : page::badge(get_string('syl:unclassified', 'local_syllabus'), 'warning');
            $rows[] = [
                s($objective->title),
                s($type),
                $objective->cognitivelevel ? s($level) : $level,
                $this->outcome_labels($id),
                $this->item_actions($objective),
            ];
        }
        return $this->table(
            [
                get_string('syl:title:objective', 'local_syllabus'),
                get_string('syl:objectivetype', 'local_syllabus'),
                get_string('syl:cognitivelevel', 'local_syllabus'),
                get_string('syl:link:outcomes', 'local_syllabus'),
            ],
            $rows,
            'syl:noobjectives'
        ) . $this->add_button(item_service::OBJECTIVE);
    }

    /**
     * Section 4: competences, one per record, with their typology.
     *
     * @return string
     */
    private function render_competences(): string {
        $rows = [];
        foreach ($this->items[item_service::COMPETENCE] as $id => $competence) {
            $rows[] = [
                s($competence->title),
                s($this->catalog_name((int) $competence->catalogitemid)),
                $this->outcome_labels($id),
                $this->item_actions($competence),
            ];
        }
        return $this->table(
            [
                get_string('syl:title:competence', 'local_syllabus'),
                get_string('syl:catalog:competence', 'local_syllabus'),
                get_string('syl:link:outcomes', 'local_syllabus'),
            ],
            $rows,
            'syl:nocompetences'
        ) . $this->add_button(item_service::COMPETENCE);
    }

    /**
     * Section 5: RAI and RAP selected by reference, with the objectives and competences related to each (RN-CAR-13 to 16).
     *
     * @return string
     */
    private function render_outcomes(): string {
        $users = [];
        foreach ([item_service::OBJECTIVE, item_service::COMPETENCE, item_service::TOPIC] as $kind) {
            foreach ($this->items[$kind] as $id => $item) {
                foreach ($this->from[item_service::REL_ITEM_OUTCOME][$id] ?? [] as $rel) {
                    $users[(int) $rel->outcomerevid][] = s(get_string('syl:kind:' . $kind, 'local_syllabus') . ' · '
                        . shorten_text((string) $item->title, 60));
                }
            }
        }
        $rows = [];
        foreach ($this->outcomes as $outcomerevid => $outcome) {
            $item = $this->items[item_service::OUTCOME][(int) $outcome->itemid];
            $rows[] = [
                s(\core_text::strtoupper($outcome->kind) . ' · ' . $outcome->code . ' · '
                    . get_string('syl:revision', 'local_syllabus', (int) $outcome->revnum)),
                s($outcome->description),
                isset($users[$outcomerevid]) ? implode('<br>', $users[$outcomerevid]) : '—',
                $this->item_actions($item, false),
            ];
        }
        $out = html_writer::tag('p', s(get_string('syl:outcomesnote', 'local_syllabus')), ['class' => 'text-muted']);
        return $out . $this->table(
            [
                get_string('syl:outcome', 'local_syllabus'),
                get_string('syl:statement', 'local_syllabus'),
                get_string('syl:contributions', 'local_syllabus'),
            ],
            $rows,
            'syl:nooutcomes'
        ) . $this->add_button(item_service::OUTCOME, get_string('syl:selectoutcome', 'local_syllabus'));
    }

    /**
     * Section 6: thematic structure, topics and subtopics, with the objectives of each.
     *
     * @return string
     */
    private function render_topics(): string {
        $rows = [];
        foreach ($this->tree as $id => $topic) {
            $title = str_repeat('— ', (int) $topic->depth) . s($topic->title);
            if ($topic->final) {
                $title .= ' ' . page::badge(get_string('syl:finaltopic', 'local_syllabus'), 'info');
            }
            $rows[] = [
                $title,
                $this->target_labels($id, item_service::REL_TOPIC_OBJECTIVE),
                $this->outcome_labels($id),
                $this->item_actions($topic),
            ];
        }
        return $this->table(
            [
                get_string('syl:title:topic', 'local_syllabus'),
                get_string('syl:link:objectives', 'local_syllabus'),
                get_string('syl:link:outcomes', 'local_syllabus'),
            ],
            $rows,
            'syl:notopics'
        ) . $this->add_button(item_service::TOPIC);
    }

    /**
     * Section 7: methodology and special conditions, or their declared absence (RN-CAR-22, RN-CAR-54).
     *
     * @return string
     */
    private function render_methodology(): string {
        $conditions = (int) $this->revision->nospecialcond
            ? s(get_string('syl:nospecialcond', 'local_syllabus'))
            : $this->text($this->revision->specialconditions);
        return self::fields([
            get_string('syl:methodology', 'local_syllabus') => $this->text($this->revision->methodology),
            get_string('syl:specialconditions', 'local_syllabus') => $conditions,
        ]) . $this->edit_section_button(7);
    }

    /**
     * Section 8: horizon of evaluation and strategies of the catalogue with their objectives and topics (HU-EVA-01, 03).
     *
     * @return string
     */
    private function render_evaluation(): string {
        $out = self::fields([get_string('syl:evalhorizon', 'local_syllabus') => $this->text($this->revision->evalhorizon)]);
        $out .= $this->edit_section_button(8);
        $rows = [];
        foreach ($this->items[item_service::STRATEGY] as $id => $strategy) {
            $rows[] = [
                s(validator::strategy_name($strategy)) . ($strategy->description ? '<br>' . s($strategy->description) : ''),
                $this->target_labels($id, item_service::REL_STRATEGY_OBJECTIVE),
                $this->target_labels($id, item_service::REL_STRATEGY_TOPIC),
                $this->item_actions($strategy),
            ];
        }
        $out .= html_writer::tag('h4', s(get_string('syl:strategies', 'local_syllabus')), ['class' => 'h5 mt-3']);
        return $out . $this->table(
            [
                get_string('syl:catalog:strategy', 'local_syllabus'),
                get_string('syl:link:objectives', 'local_syllabus'),
                get_string('syl:link:topics', 'local_syllabus'),
            ],
            $rows,
            'syl:nostrategies'
        ) . $this->add_button(item_service::STRATEGY);
    }

    /**
     * Section 9: bibliography, basic or complementary, with the topics it supports and their locators (RN-CAR-26 to 28).
     *
     * @return string
     */
    private function render_bibliography(): string {
        $rows = [];
        foreach ($this->items[item_service::SOURCE] as $id => $source) {
            $topics = [];
            foreach ($this->from[item_service::REL_SOURCE_TOPIC][$id] ?? [] as $rel) {
                $topic = $this->tree[(int) $rel->toitemid] ?? null;
                $locators = array_filter([
                    $rel->chapters ? get_string('syl:chapters', 'local_syllabus') . ': ' . $rel->chapters : null,
                    $rel->pages ? get_string('syl:pages', 'local_syllabus') . ': ' . $rel->pages : null,
                    $rel->parts ? get_string('syl:parts', 'local_syllabus') . ': ' . $rel->parts : null,
                    $rel->notes ? get_string('syl:notes', 'local_syllabus') . ': ' . $rel->notes : null,
                ]);
                $label = s(($topic ? $topic->title : '?') . ($locators ? ' (' . implode(' · ', $locators) . ')' : ''));
                if ($this->canedit) {
                    $label .= ' ' . page::row_action(
                        new \core\url('/local/syllabus/syllabus_source.php', ['sourceid' => $id, 'relid' => $rel->id]),
                        'i/editar',
                        get_string('edit')
                    ) . page::row_action(
                        new \core\url(
                            '/local/syllabus/syllabus_action.php',
                            ['do' => 'unlink', 'relid' => $rel->id, 'sesskey' => sesskey()]
                        ),
                        'i/retirar',
                        get_string('syl:unlink', 'local_syllabus'),
                        'rojo'
                    );
                }
                $topics[] = $label;
            }
            $actions = $this->item_actions($source);
            if ($this->canedit) {
                $actions = page::row_action(
                    new \core\url('/local/syllabus/syllabus_source.php', ['sourceid' => $id]),
                    'i/vincular',
                    get_string('syl:linktopic', 'local_syllabus')
                ) . $actions;
            }
            $rows[] = [
                s($source->description) . ($source->url ? '<br>' . html_writer::link($source->url, s($source->url)) : ''),
                s(get_string((int) $source->essential ? 'syl:basic' : 'syl:complementary', 'local_syllabus')),
                $topics ? implode('<br>', $topics) : '—',
                $actions,
            ];
        }
        return $this->table(
            [
                get_string('syl:citation', 'local_syllabus'),
                get_string('syl:classification', 'local_syllabus'),
                get_string('syl:link:topics', 'local_syllabus'),
            ],
            $rows,
            'syl:nosources'
        ) . $this->add_button(item_service::SOURCE);
    }

    /**
     * Section 10: summary of the structural validations, by severity, with their section (CA-CAR-07.5).
     *
     * @return string
     */
    private function render_alignment(): string {
        $summary = alignment::compute((int) $this->revision->id);
        $out = html_writer::tag('h4', s(get_string('align:summary', 'local_syllabus')), ['class' => 'h6']);
        foreach ($summary['pairs'] as $relation => $pairs) {
            if (!$summary['applies'] && str_ends_with($relation, '_rap')) {
                continue;
            }
            [$from, $to] = explode('_', $relation);
            $out .= $this->plain_table(
                [get_string('align:' . $from, 'local_syllabus'), get_string('align:' . $to, 'local_syllabus')],
                array_map(fn(array $pair): array => [s($pair[0]), s($pair[1])], $pairs),
                'align:none',
                get_string('align:pairs:' . $relation, 'local_syllabus', count($pairs))
            );
        }
        $lists = ['notopic' => $summary['notopic']] + ($summary['applies'] ? ['norap' => $summary['norap']] : []);
        foreach ($lists as $key => $labels) {
            if ($labels) {
                $out .= html_writer::tag('p', s(get_string('align:' . $key, 'local_syllabus', implode('; ', $labels))));
            }
        }
        return $out . $this->render_findings();
    }

    /**
     * Derived coverage strategy → RAP, read only (HU-EVA-05); «no aplica» outside a programme (CA-EVA-05.7).
     *
     * @return string
     */
    private function render_coverage(): string {
        $summary = alignment::compute((int) $this->revision->id);
        $out = html_writer::tag('h4', s(get_string('align:coverage', 'local_syllabus')), ['class' => 'h6']);
        if (!$summary['applies']) {
            return $out . html_writer::tag('p', s(get_string('align:notapplicable', 'local_syllabus')));
        }
        $rows = [];
        foreach ($summary['coverage'] as $code => $strategies) {
            $rows[] = [
                s((string) $code),
                $strategies ? s(implode('; ', $strategies)) : s(get_string('align:nostrategy', 'local_syllabus')),
            ];
        }
        return $out . $this->plain_table(
            [get_string('align:rap', 'local_syllabus'), get_string('align:strategy', 'local_syllabus')],
            $rows,
            'align:noraps'
        );
    }

    /**
     * Findings of the structural validations, by severity, with their section (CA-CAR-07.5).
     *
     * @return string
     */
    private function render_findings(): string {
        $findings = validator::findings((int) $this->revision->id);
        if (!$findings) {
            return html_writer::tag('p', s(get_string('validation:none', 'local_syllabus')));
        }
        $variants = [validator::BLOCKING => 'danger', validator::WARNING => 'warning', validator::RECOMMENDATION => 'info'];
        $rows = [];
        foreach ($findings as $finding) {
            $key = syllabus_service::sections()[$finding->section];
            $rows[] = [
                page::badge(
                    get_string('validation:severity:' . $finding->severity, 'local_syllabus'),
                    $variants[$finding->severity]
                ),
                html_writer::link(
                    new \core\url('/local/syllabus/syllabus.php', ['id' => $this->revision->id, 'section' => $finding->section]),
                    s($finding->section . '. ' . get_string('syl:section:' . $key, 'local_syllabus'))
                ),
                s($finding->message),
            ];
        }
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $table->caption = get_string('validation:caption', 'local_syllabus');
        $table->head = [
            get_string('validation:severity', 'local_syllabus'),
            get_string('syl:sectionlabel', 'local_syllabus'),
            get_string('validation:message', 'local_syllabus'),
        ];
        $table->data = $rows;
        return html_writer::table($table);
    }

    /**
     * Section 11: history of the revision; the approval arrives in S8.
     *
     * @return string
     */
    private function render_history(): string {
        global $DB;
        $entries = recorder::get_for_entity(syllabus_service::ENTITY, (int) $this->revision->id, 0, 200);
        $entries = array_filter(
            $entries,
            fn(\stdClass $e): bool => $e->action !== \local_syllabus\local\access\permission_service::HISTORY_DENIED
        );
        if (!$entries) {
            return html_writer::tag('p', s(get_string('syl:nohistory', 'local_syllabus')));
        }
        $actors = array_unique(array_map(fn(\stdClass $e): int => (int) $e->actorid, $entries));
        // The id goes first: it is the key of the records returned.
        $names = \core_user\fields::for_name()->get_sql('', false, '', '', false)->selects;
        $users = $DB->get_records_list('user', 'id', $actors, '', 'id, ' . $names);
        $rows = [];
        foreach ($entries as $entry) {
            $rows[] = [
                \local_syllabus\local\time\institutional_clock::format((int) $entry->timecreated, 'Y-m-d H:i'),
                s(isset($users[$entry->actorid]) ? fullname($users[$entry->actorid]) : '—'),
                // An action without a string is shown as its code, never as a raw [[key]] (AG-18).
                get_string_manager()->string_exists('history:' . $entry->action, 'local_syllabus')
                    ? s(get_string('history:' . $entry->action, 'local_syllabus')) : s($entry->action),
            ];
        }
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $table->head = [
            get_string('date'),
            get_string('history:actor', 'local_syllabus'),
            get_string('history:action', 'local_syllabus'),
        ];
        $table->data = array_reverse($rows);
        return html_writer::table($table);
    }

    /**
     * Section 12: consolidated view of the sections 1 to 9, read only.
     *
     * @return string
     */
    private function render_consolidated(): string {
        $canedit = $this->canedit;
        $this->canedit = false;
        $out = '';
        foreach (array_slice(syllabus_service::sections(), 0, 9, true) as $number => $key) {
            $out .= html_writer::div($this->section($number), 'mb-4 sy-consolidada');
        }
        $this->canedit = $canedit;
        return $out . $this->render_coverage();
    }

    /**
     * Links to edit, move and delete a component, if the user may edit.
     *
     * @param \stdClass $item Component.
     * @param bool $editable Whether it has an edition form.
     * @return string
     */
    private function item_actions(\stdClass $item, bool $editable = true): string {
        if (!$this->canedit) {
            return '';
        }
        $links = [];
        if ($editable) {
            $links[] = page::row_action(
                new \core\url('/local/syllabus/syllabus_item.php', ['id' => $item->id]),
                'i/editar',
                get_string('edit')
            );
        }
        if ($item->kind !== item_service::OUTCOME) {
            // Only the directions with somewhere to go: a lone component or the first and last of its siblings (AG-30).
            $siblings = array_keys(array_filter(
                $this->items[$item->kind],
                fn(\stdClass $other): bool => (int) $other->parentid === (int) $item->parentid
            ));
            $position = array_search((int) $item->id, $siblings, true);
            $directions = [];
            if ($position > 0) {
                $directions['up'] = ['moveup', 'i/subir'];
            }
            if ($position !== false && $position < count($siblings) - 1) {
                $directions['down'] = ['movedown', 'i/bajar'];
            }
            foreach ($directions as $do => [$label, $icon]) {
                $links[] = page::row_action(
                    new \core\url(
                        '/local/syllabus/syllabus_action.php',
                        ['do' => $do, 'itemid' => $item->id, 'sesskey' => sesskey()]
                    ),
                    $icon,
                    get_string($label)
                );
            }
        }
        if ($item->kind === item_service::TOPIC) {
            $links[] = page::row_action(
                new \core\url('/local/syllabus/syllabus_action.php', ['do' => 'move', 'itemid' => $item->id]),
                'i/mover',
                get_string('syl:changeparent', 'local_syllabus'),
                'lila'
            );
        }
        $links[] = page::row_action(
            new \core\url('/local/syllabus/syllabus_action.php', ['do' => 'delete', 'itemid' => $item->id]),
            $item->kind === item_service::OUTCOME ? 'i/retirar' : 'i/borrar',
            $item->kind === item_service::OUTCOME ? get_string('syl:unselect', 'local_syllabus') : get_string('delete'),
            'rojo'
        );
        return implode('', $links);
    }

    /**
     * Labels of the outcomes a component links to.
     *
     * @param int $itemid Component.
     * @return string
     */
    private function outcome_labels(int $itemid): string {
        $labels = [];
        foreach ($this->from[item_service::REL_ITEM_OUTCOME][$itemid] ?? [] as $rel) {
            $outcome = $this->outcomes[(int) $rel->outcomerevid] ?? null;
            if ($outcome) {
                $labels[] = s($outcome->code);
            }
        }
        return $labels ? implode(', ', $labels) : '—';
    }

    /**
     * Labels of the components a component links to by a relation.
     *
     * @param int $itemid Component.
     * @param string $relation Kind of relation.
     * @return string
     */
    private function target_labels(int $itemid, string $relation): string {
        $labels = [];
        foreach ($this->from[$relation][$itemid] ?? [] as $rel) {
            foreach ($this->items as $items) {
                if (isset($items[(int) $rel->toitemid])) {
                    $labels[] = s(shorten_text((string) $items[(int) $rel->toitemid]->title, 60));
                }
            }
        }
        return $labels ? implode('<br>', $labels) : '—';
    }

    /**
     * Name of a catalogue element, kept even if retired.
     *
     * @param int $itemid Element.
     * @return string
     */
    private function catalog_name(int $itemid): string {
        global $DB;
        return (string) $DB->get_field('local_syllabus_catalog_item', 'name', ['id' => $itemid]);
    }

    /**
     * A text of a section, or a notice that it is empty.
     *
     * @param string|null $text Text.
     * @return string
     */
    private function text(?string $text): string {
        if ($text === null || trim($text) === '') {
            return html_writer::tag('p', s(get_string('syl:empty', 'local_syllabus')), ['class' => 'text-muted']);
        }
        return html_writer::div(nl2br(s($text)), 'sy-texto');
    }

    /**
     * A table of components, or a notice when there are none.
     *
     * @param string[] $head Column titles, without the column of actions.
     * @param array $rows Rows; the last cell holds the actions.
     * @param string $none String of the notice.
     * @return string
     */
    private function table(array $head, array $rows, string $none): string {
        if (!$rows) {
            return html_writer::tag('p', s(get_string($none, 'local_syllabus')), ['class' => 'text-muted']);
        }
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $table->head = $this->canedit ? array_merge($head, [get_string('actions')]) : $head;
        foreach ($rows as $row) {
            if (!$this->canedit) {
                array_pop($row);
            }
            $table->data[] = $row;
        }
        return html_writer::table($table);
    }

    /**
     * Read-only table with an optional caption, or a notice when it has no rows.
     *
     * @param string[] $head Headers.
     * @param array $rows Rows of escaped cells.
     * @param string $none String shown when there are no rows.
     * @param string|null $caption Caption.
     * @return string
     */
    private function plain_table(array $head, array $rows, string $none, ?string $caption = null): string {
        $out = $caption !== null ? html_writer::tag('p', s($caption), ['class' => 'mb-1 fw-bold font-weight-bold']) : '';
        if (!$rows) {
            return $out . html_writer::tag('p', s(get_string($none, 'local_syllabus')), ['class' => 'text-muted']);
        }
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $table->head = $head;
        $table->data = $rows;
        return $out . html_writer::table($table);
    }

    /**
     * Button to edit the fields of a section, if the user may edit.
     *
     * @param int $section Section.
     * @param string|null $label Label; Edit by default.
     * @return string
     */
    private function edit_section_button(int $section, ?string $label = null): string {
        global $OUTPUT;
        if (!$this->canedit) {
            return '';
        }
        return html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/syllabus_section.php', ['id' => $this->revision->id, 'section' => $section]),
            $label ?? get_string('syl:editsection', 'local_syllabus'),
            'get'
        ), 'sy-acciones mb-3');
    }

    /**
     * Button to add a component of a kind, if the user may edit.
     *
     * @param string $kind Kind.
     * @param string|null $label Label.
     * @return string
     */
    private function add_button(string $kind, ?string $label = null): string {
        global $OUTPUT;
        if (!$this->canedit) {
            return '';
        }
        return html_writer::div($OUTPUT->single_button(
            new \core\url('/local/syllabus/syllabus_item.php', ['revid' => $this->revision->id, 'kind' => $kind]),
            $label ?? get_string('syl:add:' . $kind, 'local_syllabus'),
            'get'
        ), 'sy-acciones mb-3');
    }

    /**
     * A list of labels and values.
     *
     * @param array $rows Values (HTML) keyed by label.
     * @return string
     */
    private static function fields(array $rows): string {
        $list = '';
        foreach ($rows as $label => $value) {
            $list .= html_writer::tag('dt', s($label), ['class' => 'col-sm-3'])
                . html_writer::tag('dd', $value, ['class' => 'col-sm-9']);
        }
        return html_writer::tag('dl', $list, ['class' => 'row sy-ficha']);
    }
}
