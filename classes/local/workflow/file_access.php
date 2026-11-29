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
use local_syllabus\local\access\permission_service;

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
}
