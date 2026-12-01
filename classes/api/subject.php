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

namespace local_syllabus\api;

use local_syllabus\api\dto\subject_detail;
use local_syllabus\local\access\action;
use local_syllabus\local\access\target;
use local_syllabus\local\request\request_service;
use local_syllabus\local\subject\subject_service;
use local_syllabus\local\syllabus\syllabus_service;

/**
 * Public API of subjects for the Virtualization plugin: reading of context (servicios-y-eventos.md section 2, contract
 * 1.3.0).
 *
 * The identity of a subject, its owner unit, its current revision and the plans that take it. Read with the effective
 * permission by grant or assignment, never the global reading of site administrators (D-091 a), or with the hook of the
 * project of one of its admitted items (D-035).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class subject {
    /**
     * A subject by its code (D-010: the five digits are its identity).
     *
     * @param string $code Code of the subject.
     * @param int $userid User on whose behalf the consumer reads.
     * @return subject_detail
     * @throws \local_syllabus\local\access\access_denied_exception If it is missing or the user may not read it.
     */
    public static function get(string $code, int $userid): subject_detail {
        global $DB;
        // A code missing and a subject out of reach leave the same trace: the code received, never the id found.
        $trace = ['requestedid' => 0, 'code' => \core_text::substr(trim($code), 0, 10)];
        $id = (int) $DB->get_field('local_syllabus_subject', 'id', ['code' => trim($code)]);
        if (!$id) {
            \local_syllabus\local\access\permission_service::deny_not_found(
                $userid,
                action::SUBJECT_VIEW,
                target::SUBJECT,
                0,
                ['code' => $trace['code']]
            );
        }
        $items = fn(): array => $DB->get_fieldset_sql(
            "SELECT i.id
               FROM {" . request_service::ITEMS . "} i
               JOIN {" . request_service::TABLE . "} r ON r.id = i.requestid
              WHERE i.subjectid = :subjectid AND i.admissibility = :admissible AND r.status = :admitted
           ORDER BY i.id",
            ['subjectid' => $id, 'admissible' => 'admitted', 'admitted' => request_service::ADMITTED]
        );
        access::require_context($userid, action::SUBJECT_VIEW, target::SUBJECT, $id, $items, $trace);
        $subject = $DB->get_record_sql(
            "SELECT s.id, s.code, s.institutionalcode, s.name, s.credits, s.hoursdirect, s.hoursindep, s.totalhours, s.status,
                    u.id AS unitid, u.code AS unitcode, u.name AS unitname, u.unittype
               FROM {local_syllabus_subject} s
               JOIN {local_syllabus_unit} u ON u.id = s.unitid
              WHERE s.id = :id",
            ['id' => $id],
            MUST_EXIST
        );
        $syllabus = syllabus_service::for_subject($id);
        $current = $syllabus && (int) $syllabus->currentrevid
            ? $DB->get_record(syllabus_service::REVISIONS, ['id' => $syllabus->currentrevid], 'id, letter, revnum') : null;
        $plans = [];
        foreach (subject_service::receiving_plans($id) as $plan) {
            $plans[] = [
                'planid' => (int) $plan->planid,
                'plancode' => (string) $plan->plancode,
                'classification' => (string) $plan->classification,
                'unitcode' => (string) $plan->unitcode,
                'adoptedrevid' => (int) $plan->adoptedrevid ?: null,
            ];
        }
        return new subject_detail(
            (int) $subject->id,
            (string) $subject->code,
            (string) $subject->institutionalcode,
            (string) $subject->name,
            $subject->credits === null ? null : (int) $subject->credits,
            (int) $subject->hoursdirect,
            (int) $subject->hoursindep,
            $subject->totalhours === null ? null : (int) $subject->totalhours,
            (int) $subject->status === 1,
            ['id' => (int) $subject->unitid, 'code' => (string) $subject->unitcode, 'name' => (string) $subject->unitname,
                'type' => (string) $subject->unittype],
            $current ? ['id' => (int) $current->id, 'letter' => (string) $current->letter, 'revnum' => (int) $current->revnum]
                : null,
            $plans
        );
    }
}
