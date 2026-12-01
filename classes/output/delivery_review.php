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
use local_syllabus\local\delivery\comment_service;
use local_syllabus\local\delivery\rubric;
use local_syllabus\local\time\institutional_clock;

/**
 * Pieces of the review of a delivery: the rubric of a return and the comments of the disciplinary review
 * (HU-INS-09, HU-INS-10). Every text is escaped here.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class delivery_review {
    /**
     * The rubric, the observations and the affected topics of the last return, for who corrects it (CA-INS-09.5).
     *
     * @param \stdClass $return Decision with reason, timecreated and rubric (rubric::last_return()).
     * @param array $topicmenu Topics of the delivery, id => number and title.
     * @return string HTML.
     */
    public static function returned(\stdClass $return, array $topicmenu): string {
        global $OUTPUT;
        $out = $OUTPUT->heading(s(get_string('ins:returned', 'local_syllabus')), 3);
        $cause = rubric::principal_cause($return->rubric);
        $out .= html_writer::tag('p', s(get_string(
            'ins:cause',
            'local_syllabus',
            get_string('ins:cause:' . $cause, 'local_syllabus')
        )) . ' · '
            . s(institutional_clock::format((int) $return->timecreated, 'Y-m-d H:i')));
        $out .= html_writer::tag('p', nl2br(s((string) $return->reason)));
        $out .= self::rubric_table($return->rubric, $topicmenu);
        return html_writer::div($out, 'sy-devolucion mb-3');
    }

    /**
     * Table of a rubric: criterion, rating, affected topics and observations, without any total (CA-INS-08.1).
     *
     * @param array $rubric Ratings keyed by criterion.
     * @param array $topicmenu Topics of the delivery, id => number and title.
     * @return string HTML.
     */
    public static function rubric_table(array $rubric, array $topicmenu): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $table->caption = get_string('ins:rubric', 'local_syllabus');
        $table->head = [
            get_string('ins:rubric:criterion', 'local_syllabus'),
            get_string('ins:rubric:rating', 'local_syllabus'),
            get_string('ins:rubric:topics', 'local_syllabus'),
            get_string('ins:rubric:notes', 'local_syllabus'),
        ];
        foreach (rubric::CRITERIA as $criterion) {
            if (!isset($rubric[$criterion])) {
                continue;
            }
            $entry = $rubric[$criterion];
            $name = get_string('ins:criterion:' . $criterion, 'local_syllabus');
            if (in_array($criterion, rubric::CRITICAL, true)) {
                $name .= ' (' . get_string('ins:critical', 'local_syllabus') . ')';
            }
            $topics = array_map(fn(int $id): string => s($topicmenu[$id] ?? '#' . $id), $entry['topics']);
            $variant = $entry['rating'] === rubric::SUFFICIENT ? 'success' : 'warning';
            $table->data[] = [
                s($name),
                page::badge(get_string('ins:rating:' . $entry['rating'], 'local_syllabus'), $variant),
                $topics ? implode('<br>', $topics) : '—',
                $entry['notes'] === null ? '' : nl2br(s($entry['notes'])),
            ];
        }
        return html_writer::table($table);
    }

    /**
     * Comments of the disciplinary review, for who reads them, and the form to add one, for who may comment.
     *
     * @param int $deliveryid Delivery, already authorised for reading.
     * @param int $userid User.
     * @param array $topicmenu Topics of the delivery, id => number and title.
     * @param bool $form Whether to offer the form.
     * @return string HTML; empty when the user neither reads nor writes comments.
     */
    public static function comments(int $deliveryid, int $userid, array $topicmenu, bool $form = true): string {
        global $DB, $OUTPUT;
        $canread = comment_service::can_read($userid, $deliveryid);
        $canwrite = $form && comment_service::can_comment($userid, $deliveryid);
        if (!$canread && !$canwrite) {
            return '';
        }
        $out = $OUTPUT->heading(s(get_string('ins:comments', 'local_syllabus')), 3);
        $comments = comment_service::for_delivery($userid, $deliveryid);
        if (!$comments) {
            $out .= html_writer::div(s(get_string('ins:comments:none', 'local_syllabus')), 'sy-vacio');
        } else {
            $authors = $DB->get_records_list('user', 'id', array_unique(array_column($comments, 'userid')));
            $items = '';
            foreach ($comments as $comment) {
                $where = $comment->deliverytopicid
                    ? ($topicmenu[$comment->deliverytopicid] ?? '#' . $comment->deliverytopicid)
                    : get_string('ins:comments:general', 'local_syllabus');
                $who = isset($authors[$comment->userid]) ? fullname($authors[$comment->userid]) : '—';
                $meta = $who . ' · ' . institutional_clock::format((int) $comment->timecreated, 'Y-m-d H:i') . ' · ' . $where;
                $items .= html_writer::tag('li', html_writer::div(s($meta), 'small text-muted')
                    . html_writer::div(nl2br(s($comment->content))), ['class' => 'list-group-item']);
            }
            $out .= html_writer::tag('ul', $items, ['class' => 'list-group mb-3']);
        }
        if ($canwrite) {
            $action = new \core\url('/local/syllabus/delivery_action.php', ['do' => 'comment', 'id' => $deliveryid]);
            $fields = html_writer::empty_tag('input', ['type' => 'hidden', 'name' => 'sesskey', 'value' => sesskey()]);
            $options = [0 => get_string('ins:comments:general', 'local_syllabus')] + $topicmenu;
            $fields .= html_writer::div(
                html_writer::label(
                    get_string('ins:comments:where', 'local_syllabus'),
                    'sy-comment-topic',
                    true,
                    ['class' => 'd-block']
                )
                // The select adds the class of the theme itself: repeating it printed it twice (AG-47).
                . html_writer::select($options, 'topic', 0, false, ['id' => 'sy-comment-topic']),
                'mb-2'
            );
            $fields .= html_writer::div(
                html_writer::label(get_string('ins:comments:add', 'local_syllabus'), 'sy-comment-content')
                . html_writer::tag('textarea', '', ['name' => 'content', 'id' => 'sy-comment-content', 'rows' => 3,
                    'class' => 'form-control', 'required' => 'required', 'maxlength' => comment_service::MAX_TEXT]),
                'mb-2'
            );
            $fields .= html_writer::empty_tag('input', ['type' => 'submit', 'class' => 'btn btn-secondary',
                'value' => get_string('ins:comments:submit', 'local_syllabus')]);
            $out .= html_writer::tag('form', $fields, ['method' => 'post', 'action' => $action->out(false)]);
        }
        return html_writer::div($out, 'sy-comentarios mb-3');
    }
}
