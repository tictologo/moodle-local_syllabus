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

use local_syllabus\local\access\action;
use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\request\package_builder;

/**
 * Public API of the academic package for the Virtualization plugin (servicios-y-eventos.md section 2, CA-GEN-08.1).
 *
 * Serves a stored version exactly as it was fixed: identifiers, revisions and copies taken at the submission, equal
 * after a new revision or a formal correction (D-089). package::adopt belongs to tracking (HU-SEG-08), outside the MVP.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class package {
    /**
     * A version of the package of an item.
     *
     * @param int $requestitemid Item.
     * @param int $version Version; 0 for the latest.
     * @param int $userid User on whose behalf the consumer reads.
     * @return dto\package
     * @throws access_denied_exception If the user may not read it or the version does not exist.
     */
    public static function get(int $requestitemid, int $version, int $userid): dto\package {
        $item = access::require_item($userid, $requestitemid, action::PACKAGE_VIEW);
        $versions = package_builder::versions((int) $item->id);
        $row = null;
        foreach ($versions as $candidate) {
            if ($version === 0 || (int) $candidate->version === $version) {
                $row = $candidate;
                break;
            }
        }
        if (!$row) {
            // A version that does not exist is recorded like any missing record (D-090 f).
            permission_service::deny_not_found(
                $userid,
                action::PACKAGE_VIEW,
                'package',
                $version,
                ['requestitemid' => $requestitemid]
            );
        }
        $read = package_builder::read((int) $row->id);
        return new dto\package(
            (int) $item->id,
            (string) $item->code,
            $read['version'],
            $read['contenthash'],
            $read['intact'],
            $read['package'],
            $read['timecreated']
        );
    }
}
