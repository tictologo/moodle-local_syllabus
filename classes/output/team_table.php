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

use local_syllabus\local\access\validity_calculator;
use local_syllabus\local\time\institutional_clock;

/**
 * Table of assignments for the team view and for «My work» (HU-EQU-12).
 *
 * The links to extend or revoke are only a shortcut: the operation checks the permission again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class team_table {
    /** @var array<string, string> Badge variant of each validity state. */
    private const VARIANTS = [
        validity_calculator::SCHEDULED => 'info',
        validity_calculator::ACTIVE => 'success',
        validity_calculator::EXPIRED => 'warning',
        validity_calculator::REVOKED => 'secondary',
    ];

    /**
     * Renders the rows.
     *
     * @param \stdClass[] $rows Rows of assignment_service::unit_team() or user_work().
     * @param bool $team True for the team view (column of the person and actions), false for «My work» (column of the unit).
     * @param callable|null $canmanage Whether the current user may manage a row, for the team view.
     * @return string HTML.
     */
    public static function render(array $rows, bool $team, ?callable $canmanage): string {
        $table = new \html_table();
        $table->attributes['class'] = 'generaltable sy-tabla';
        $head = $team
            ? [get_string('assignment:person', 'local_syllabus')]
            : [get_string('assignment:unit', 'local_syllabus')];
        $table->head = array_merge($head, [
            get_string('assignment:role', 'local_syllabus'),
            get_string('assignment:subject', 'local_syllabus'),
            get_string('assignment:timestart', 'local_syllabus'),
            get_string('assignment:timeend', 'local_syllabus'),
            get_string('assignment:state', 'local_syllabus'),
        ]);
        if ($team) {
            $table->head[] = get_string('actions');
        }
        $day = fn(int $time): string => institutional_clock::format($time, 'Y-m-d');
        foreach ($rows as $row) {
            // The name of the role starts a cell: capitalised there, lower case inside a sentence (AG-31).
            $role = \core_text::strtoupper(\core_text::substr(get_string('role:' . $row->role, 'local_syllabus'), 0, 1))
                . \core_text::substr(get_string('role:' . $row->role, 'local_syllabus'), 1);
            if ($row->principalname !== '') {
                $role .= ' · ' . get_string('assignment:substituting', 'local_syllabus', $row->principalname);
            }
            $cells = [
                $team ? s($row->fullname) : s($row->unitcode . ' ' . $row->unitname),
                s($role),
                self::subject_cell($row, $team),
                $day((int) $row->timestart),
                (int) $row->timeend === 0 ? get_string('assignment:open', 'local_syllabus') : $day((int) $row->timeend),
                page::badge(get_string('state:' . $row->state, 'local_syllabus'), self::VARIANTS[$row->state]),
            ];
            if ($team) {
                $links = [];
                if ($canmanage && $canmanage($row)) {
                    if ($row->state !== validity_calculator::REVOKED) {
                        $links[] = page::row_action(
                            new \core\url('/local/syllabus/assignment_action.php', ['id' => $row->id, 'do' => 'extend']),
                            'i/ampliar',
                            get_string('assignment:extend', 'local_syllabus') . ' · ' . $row->fullname
                        );
                    }
                    if ($row->state === validity_calculator::ACTIVE || $row->state === validity_calculator::SCHEDULED) {
                        $links[] = page::row_action(
                            new \core\url('/local/syllabus/assignment_action.php', ['id' => $row->id, 'do' => 'revoke']),
                            'i/retirar',
                            get_string('assignment:revoke', 'local_syllabus') . ' · ' . $row->fullname,
                            'rojo'
                        );
                    }
                }
                $cells[] = implode('', $links);
            }
            $table->data[] = $cells;
        }
        return \html_writer::table($table);
    }

    /**
     * Cell of the subject; in «My work», a syllabus collaborator opens the syllabus of the subject from it (HU-CAR-03),
     * an inputs collaborator its deliveries and a disciplinary reviewer its delivery (HU-INS-10).
     *
     * @param \stdClass $row Row with role, subjectid, subjectcode and subjectname.
     * @param bool $team Whether it is the team view.
     * @return string HTML.
     */
    private static function subject_cell(\stdClass $row, bool $team): string {
        if ($row->subjectcode === null) {
            return '—';
        }
        $label = s($row->subjectcode . ' ' . $row->subjectname);
        $pages = [
            \local_syllabus\local\access\policy::ROLE_SYLLABUSCOLLAB => '/local/syllabus/syllabus.php',
            \local_syllabus\local\access\policy::ROLE_INPUTCOLLAB => '/local/syllabus/deliveries.php',
            \local_syllabus\local\access\policy::ROLE_REVIEWER => '/local/syllabus/delivery.php',
        ];
        if ($team || !isset($pages[$row->role]) || empty($row->subjectid)) {
            return $label;
        }
        if ($row->state === validity_calculator::SCHEDULED) {
            // A scheduled assignment does not open the syllabus yet: no link that ends in a denial (AG-04).
            $from = get_string('mywork:opensfrom', 'local_syllabus', institutional_clock::format((int) $row->timestart, 'Y-m-d'));
            return $label . ' ' . \html_writer::span(s($from), 'small text-muted');
        }
        if ($row->state !== validity_calculator::ACTIVE) {
            return $label;
        }
        if ($row->role === \local_syllabus\local\access\policy::ROLE_REVIEWER) {
            // A disciplinary reviewer opens only its delivery (HU-INS-10).
            return \html_writer::link(new \core\url('/local/syllabus/delivery.php', ['id' => $row->deliveryid]), $label);
        }
        return \html_writer::link(new \core\url($pages[$row->role], ['subjectid' => $row->subjectid]), $label);
    }
}
