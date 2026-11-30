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

namespace local_syllabus\local\workflow;

use local_syllabus\local\access\access_denied_exception;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\delivery\delivery_service;
use local_syllabus\local\delivery\resource_service;
use local_syllabus\local\history\recorder;

/**
 * Authorised access to the evidence files of the decisions (ADR-007, entry point pluginfile).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class file_access {
    /**
     * The act of a decision, if the user may read the record decided (CA-PLA-16.4, CA-APR-04.6).
     *
     * @param int $userid User who asks.
     * @param int $decisionid Decision (item id of the area act).
     * @param string $filename File name asked for.
     * @return \stored_file|null Null when missing or denied: the answer is the same (CA-GEN-02.4).
     */
    public static function act(int $userid, int $decisionid, string $filename): ?\stored_file {
        global $DB;
        $decision = $DB->get_record(decision_service::TABLE, ['id' => $decisionid], 'id, targettype, targetid');
        try {
            if (!$decision) {
                permission_service::deny_not_found($userid, 'act_download', 'decision', $decisionid);
            }
            try {
                $adapter = decision_service::adapter($decision->targettype);
            } catch (\coding_exception $e) {
                // A type this release does not know: the same uniform answer as a missing file.
                permission_service::deny_not_found($userid, 'act_download', 'decision', $decisionid);
            }
            $record = $adapter->load((int) $decision->targetid);
            if (!$record) {
                permission_service::deny_not_found($userid, 'act_download', $adapter->entity(), (int) $decision->targetid);
            }
            [$action, $target] = $adapter->access($record, decision_service::VIEW);
            permission_service::require_access($userid, $action, $target);
        } catch (access_denied_exception $e) {
            return null;
        }
        $file = decision_service::act_file($decisionid);
        return $file && $file->get_filename() === $filename ? $file : null;
    }

    /**
     * A file of a delivery of inputs, if the user may download the files of that delivery (HU-INS-05, CA-INS-05.2, 05.3).
     *
     * Area topicdev: item id = topic of the delivery; area resource: item id = resource (ADR-007). The owner delivery is
     * resolved on the server from the item id; a missing file and a denied one get the same answer, without its name or
     * size (CA-INS-05.3). Every download of CREA reception stays in the history (RN-EQU-29).
     *
     * @param int $userid User who asks.
     * @param string $area topicdev or resource.
     * @param int $itemid Item id of the area.
     * @param string $filepath Path of the file.
     * @param string $filename File name asked for.
     * @return \stored_file|null Null when missing or denied.
     */
    public static function delivery_file(
        int $userid,
        string $area,
        int $itemid,
        string $filepath,
        string $filename
    ): ?\stored_file {
        global $DB;
        $owner = match ($area) {
            delivery_service::DEVAREA => [delivery_service::TOPICS, delivery_service::ENTITY_TOPIC],
            resource_service::FILEAREA => [resource_service::TABLE, 'resource'],
            default => null,
        };
        if ($owner === null) {
            return null;
        }
        try {
            $deliveryid = (int) $DB->get_field($owner[0], 'deliveryid', ['id' => $itemid]);
            if (!$deliveryid) {
                permission_service::deny_not_found($userid, action::FILE_DOWNLOAD, $owner[1], $itemid);
            }
            $target = permission_service::require_access_by_id($userid, action::FILE_DOWNLOAD, target::DELIVERY, $deliveryid);
            $decision = permission_service::check($userid, action::FILE_DOWNLOAD, $target);
        } catch (access_denied_exception $e) {
            return null;
        }
        $file = get_file_storage()->get_file(
            \core\context\system::instance()->id,
            'local_syllabus',
            $area,
            $itemid,
            $filepath,
            $filename
        );
        if (!$file || $file->is_directory()) {
            return null;
        }
        if ($decision->capacity === 'crea') {
            recorder::record(target::DELIVERY, $deliveryid, $target->unitid, 'file_download', $userid, $decision->capacity, [
                'area' => $area,
                'itemid' => $itemid,
                'filename' => $filename,
            ]);
        }
        return $file;
    }
}
