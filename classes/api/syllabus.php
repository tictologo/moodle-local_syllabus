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

use local_syllabus\api\dto\syllabus_revision;
use local_syllabus\local\access\action;
use local_syllabus\local\access\decision;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\request\package_builder;
use local_syllabus\local\request\request_service;
use local_syllabus\local\syllabus\syllabus_service;

/**
 * Public API of syllabi for the Virtualization plugin: the exact revision a project works on (servicios-y-eventos.md
 * section 2, contract 1.3.0).
 *
 * Only an approved revision, current or historic, is served, with the same blocks of the syllabus, relations and
 * evaluation as the package. Read with the effective permission by grant or assignment, never the global reading of site
 * administrators (D-091 a), or with the hook of a project whose package contains the revision (D-035).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class syllabus {
    /**
     * An approved revision of a syllabus.
     *
     * @param int $syllabusrevid Revision.
     * @param int $userid User on whose behalf the consumer reads.
     * @return syllabus_revision
     * @throws \local_syllabus\local\access\access_denied_exception If it is missing, not approved or the user may not
     *     read it.
     */
    public static function get_revision(int $syllabusrevid, int $userid): syllabus_revision {
        $target = access::require_context(
            $userid,
            action::SYLLABUS_VIEW,
            target::SYLLABUS_REVISION,
            $syllabusrevid,
            fn(): array => self::fixing_items($syllabusrevid, $userid)
        );
        $revision = syllabus_service::get_revision($syllabusrevid);
        if (!in_array($revision->status, [syllabus_service::CURRENT, syllabus_service::HISTORIC], true)) {
            // A revision in elaboration is not a base for a project: the same generic denial, the reason in the history.
            permission_service::deny($userid, action::SYLLABUS_VIEW, $target, decision::REASON_STATE);
        }
        return new syllabus_revision(
            (int) $revision->id,
            (string) $revision->code,
            (string) $revision->letter,
            (int) $revision->revnum,
            (string) $revision->status,
            (string) $revision->contenthash,
            package_builder::syllabus_blocks((int) $revision->id)
        );
    }

    /**
     * Admitted items whose project fixed the revision in an intact version of its package (Codex S15 H2).
     *
     * The column of the version only selects the candidates: the fingerprint, the revision written in the snapshot and
     * the subject of the item confirm each one. A version that does not confirm it is skipped and recorded, never used
     * to authorise.
     *
     * @param int $revid Revision asked for, already loaded.
     * @param int $userid User on whose behalf the consumer reads, for the history of an incoherent version.
     * @return int[] Items, in order of id.
     */
    private static function fixing_items(int $revid, int $userid): array {
        global $DB;
        $subjectid = (int) $DB->get_field_sql(
            "SELECT y.subjectid
               FROM {" . syllabus_service::REVISIONS . "} v
               JOIN {local_syllabus_syllabus} y ON y.id = v.syllabusid
              WHERE v.id = :revid",
            ['revid' => $revid]
        );
        $candidates = $DB->get_recordset_sql(
            "SELECT p.id, p.requestitemid, i.requestid, i.subjectid
               FROM {" . package_builder::TABLE . "} p
               JOIN {" . request_service::ITEMS . "} i ON i.id = p.requestitemid
               JOIN {" . request_service::TABLE . "} r ON r.id = i.requestid
              WHERE p.syllabusrevid = :revid AND i.admissibility = :admissible AND r.status = :admitted
           ORDER BY i.id, p.version DESC",
            ['revid' => $revid, 'admissible' => 'admitted', 'admitted' => request_service::ADMITTED]
        );
        $items = [];
        foreach ($candidates as $candidate) {
            $itemid = (int) $candidate->requestitemid;
            if (isset($items[$itemid])) {
                continue;
            }
            $read = package_builder::read((int) $candidate->id);
            $fixed = (int) ($read['package']['traceability']['syllabusrevid'] ?? 0);
            if ($read['intact'] && $fixed === $revid && (int) $candidate->subjectid === $subjectid) {
                $items[$itemid] = $itemid;
                continue;
            }
            $item = (object) ['id' => $itemid, 'requestid' => (int) $candidate->requestid];
            if (!$read['intact']) {
                package_builder::record_altered($userid, $item, $read, 'context');
            } else {
                package_builder::record_mismatch($userid, $item, $read, $revid);
            }
        }
        $candidates->close();
        return array_values($items);
    }
}
