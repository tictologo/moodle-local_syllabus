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
use local_syllabus\local\history\recorder;
use local_syllabus\local\request\adoption;
use local_syllabus\local\request\package_builder;
use local_syllabus\local\request\request_service;

/**
 * Public API of the academic package for the Virtualization plugin (servicios-y-eventos.md section 2, CA-GEN-08.1).
 *
 * Serves a stored version exactly as it was fixed: identifiers, revisions and copies taken at the submission, equal
 * after a new revision or a formal correction (D-089). A version whose fingerprint no longer matches is not served
 * (Codex S11-S12 H5). The files fixed in a version are served through it, after the same authorisation, only while
 * their bytes match the fingerprint fixed (Codex S11-S12 H3, contract 1.3.0). adopt() creates the next version of an
 * admitted item with a new approved revision or delivery (HU-SEG-08).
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
     * @throws access_denied_exception If the user may not read it, the version does not exist or it is altered.
     */
    public static function get(int $requestitemid, int $version, int $userid): dto\package {
        [$item, $read] = self::require_version($requestitemid, $version, $userid, ['version' => $version]);
        $files = [];
        foreach (self::pinned_files($read['package']) as $pinned) {
            $files[] = $pinned + ['url' => self::file_url($requestitemid, $read['version'], $pinned)->out(false)];
        }
        return new dto\package(
            (int) $item->id,
            (string) $item->code,
            $read['version'],
            $read['contenthash'],
            $read['intact'],
            $read['package'],
            $read['timecreated'],
            $read['syllabusrevid'],
            $files
        );
    }

    /**
     * A file fixed in a version of the package, for its download (Codex S11-S12 H3).
     *
     * The authorisation is the one of the package: the effective permission by assignment or, for an admitted item, the
     * hook of the project. The file must be listed in the version asked for and its bytes must still match the
     * fingerprint fixed; a delivery replaced later still serves the files that the version fixed. A file outside the
     * package gets the generic denial, like a missing one.
     *
     * @param int $requestitemid Item.
     * @param int $version Version that lists the file; 0 for the latest.
     * @param string $area resource or topicdev.
     * @param int $itemid Item id of the area: the resource or the topic of the delivery.
     * @param string $filepath Path of the file.
     * @param string $filename Name of the file.
     * @param int $userid User on whose behalf the consumer reads.
     * @return \stored_file
     * @throws access_denied_exception If the user may not read the package, or the file is not in it or changed.
     */
    public static function get_file(
        int $requestitemid,
        int $version,
        string $area,
        int $itemid,
        string $filepath,
        string $filename,
        int $userid
    ): \stored_file {
        $asked = ['version' => $version, 'area' => $area, 'itemid' => $itemid, 'filename' => $filename];
        [$item, $read] = self::require_version($requestitemid, $version, $userid, $asked);
        $pinned = null;
        foreach (self::pinned_files($read['package']) as $candidate) {
            if (
                $candidate['area'] === $area && $candidate['itemid'] === $itemid
                && $candidate['filepath'] === $filepath && $candidate['filename'] === $filename
            ) {
                $pinned = $candidate;
                break;
            }
        }
        if (!$pinned) {
            // Not fixed in this version: the same trace as a missing item (Codex S11-S12 H7).
            access::deny_unreachable($userid, action::PACKAGE_VIEW, $requestitemid, $asked);
        }
        $file = get_file_storage()->get_file(
            \core\context\system::instance()->id,
            'local_syllabus',
            $area,
            $itemid,
            $filepath,
            $filename
        );
        $request = $item->request;
        if (!$file || $file->is_directory() || !hash_equals($pinned['contenthash'], $file->get_contenthash())) {
            // The bytes are gone or changed: never served as the evidence fixed; the history keeps the attempt.
            recorder::record(
                request_service::ENTITY,
                (int) $request->id,
                (int) $request->unitid,
                'package_file_altered',
                $userid,
                null,
                $asked + ['requestitemid' => (int) $item->id, 'stored' => $pinned['contenthash'],
                'computed' => $file ? $file->get_contenthash() : null]
            );
            throw new access_denied_exception();
        }
        recorder::record(
            request_service::ENTITY,
            (int) $request->id,
            (int) $request->unitid,
            'package_file_download',
            $userid,
            null,
            // The version asked for (0 is the latest) and the one served, each in its own field (Codex S15 H6).
            $asked + ['requestitemid' => (int) $item->id, 'servedversion' => $read['version']]
        );
        return $file;
    }

    /**
     * URL of a file fixed in a version of the package, served by pluginfile after get_file().
     *
     * @param int $requestitemid Item.
     * @param int $version Version.
     * @param array $pinned area, itemid, filepath and filename, as the package fixed them.
     * @return \core\url
     */
    public static function file_url(int $requestitemid, int $version, array $pinned): \core\url {
        return \core\url::make_pluginfile_url(
            \core\context\system::instance()->id,
            'local_syllabus',
            'package',
            $requestitemid,
            '/' . $version . '/' . $pinned['area'] . '/' . $pinned['itemid'] . $pinned['filepath'],
            $pinned['filename'],
            true
        );
    }

    /**
     * Adopts an approved revision or delivery for the project of an admitted item (HU-SEG-08, contract section 5.4).
     *
     * @param int $requestitemid Item.
     * @param int $syllabusrevid Approved revision of the syllabus of the same subject.
     * @param int|null $deliveryid Approved delivery on that revision; null keeps the inputs of the earlier version.
     * @param string $reason Why.
     * @param int $userid Actor with local/syllabus:adoptpackage, evaluated without doanything (D-052).
     * @return int Number of the new version.
     * @throws \dml_transaction_exception If called inside an open database transaction (contract section 5.4, Codex S15
     *     H8).
     * @throws access_denied_exception If the actor may not adopt or the item is not admitted.
     * @throws \local_syllabus\local\validation_exception If the revision or the delivery is not valid.
     */
    public static function adopt(int $requestitemid, int $syllabusrevid, ?int $deliveryid, string $reason, int $userid): int {
        return adoption::adopt($requestitemid, $syllabusrevid, $deliveryid, $reason, $userid);
    }

    /**
     * Files fixed in the inputs block of a package: the files of the resources and the images of the developments.
     *
     * @param array $package The seven blocks.
     * @return array[] area, itemid, filepath, filename, contenthash, filesize and mimetype of each; none before schema 2.
     */
    public static function pinned_files(array $package): array {
        $files = [];
        foreach ($package['inputs']['deliveries'] ?? [] as $delivery) {
            foreach ($delivery['topics'] ?? [] as $topic) {
                foreach ($topic['images'] ?? [] as $image) {
                    $files[] = $image;
                }
            }
            foreach ($delivery['resources'] ?? [] as $resource) {
                if (!empty($resource['file'])) {
                    $files[] = $resource['file'];
                }
            }
        }
        return $files;
    }

    /**
     * Authorises the reading of a version and reads it: missing, outside the reach of the user or altered, denied.
     *
     * @param int $requestitemid Item.
     * @param int $version Version; 0 for the latest.
     * @param int $userid User on whose behalf the consumer reads.
     * @param array $asked Details of the request for the history of a denial.
     * @return array The item (with its request) and the version read.
     * @throws access_denied_exception If denied.
     */
    private static function require_version(int $requestitemid, int $version, int $userid, array $asked): array {
        $item = access::require_item($userid, $requestitemid, action::PACKAGE_VIEW, $asked);
        // One bounded query for the version asked for, not the list of all of them (Codex S15 H7).
        $row = package_builder::version_row((int) $item->id, $version);
        if (!$row) {
            // A version that does not exist leaves the trace of a missing item: the same reason, entity and unit as an
            // item that does not exist or lies outside the reach of the user (D-090 f, Codex S11-S12 H7).
            access::deny_unreachable($userid, action::PACKAGE_VIEW, $requestitemid, $asked);
        }
        $read = package_builder::read((int) $row->id);
        if (!$read['intact']) {
            // An altered version is never served as operational content: the consumer gets the generic denial and the
            // history keeps the attempt (Codex S11-S12 H5). The diagnosis stays on the page of the package.
            package_builder::record_altered($userid, $item, $read, 'api');
            throw new access_denied_exception();
        }
        return [$item, $read];
    }
}
