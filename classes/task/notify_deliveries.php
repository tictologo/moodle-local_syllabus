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

namespace local_syllabus\task;

use local_syllabus\local\notification\revision_notifier;

/**
 * Ad hoc task: notices about the deliveries left on an earlier revision when a new one rules (CA-INS-12.2).
 *
 * Custom data: revid and after (cursor). Each run sends one batch and, if more deliveries remain, queues the next one
 * with the new cursor, so a syllabus with many deliveries never stops at the first batch (Codex S9-S10, H9).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class notify_deliveries extends \core\task\adhoc_task {
    /**
     * Name of the task.
     *
     * @return string
     */
    public function get_name() {
        return get_string('task:notifydeliveries', 'local_syllabus');
    }

    /**
     * Sends one batch and queues the next.
     */
    public function execute() {
        $data = $this->get_custom_data();
        [, $next] = revision_notifier::notify_deliveries((int) $data->revid, (int) $data->after);
        if ($next) {
            $task = new self();
            $task->set_custom_data(['revid' => (int) $data->revid, 'after' => $next]);
            \core\task\manager::queue_adhoc_task($task);
        }
    }
}
