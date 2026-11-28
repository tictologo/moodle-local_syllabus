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

namespace local_syllabus\hook;

use local_syllabus\api\dto\project_status;

/**
 * Asks the tracking provider for the project state of a set of request items.
 *
 * Dispatched once per page (tracking, plan view and indicators) with every request item shown,
 * so that providers answer in bulk instead of once per row. The real provider is the
 * Virtualization plugin; during the pilot the simulated provider answers when the
 * simulatedtracking setting is on. An item without an answer is shown as "not available"
 * (HU-SEG-03) and Syllabus never infers a state.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Asks the tracking provider for the project state of a set of Syllabus request items.')]
#[\core\attribute\tags('local_syllabus', 'virtualization')]
final class project_status_requested {
    /** @var int[] Request items asked for, keyed by themselves. */
    private array $requestitemids = [];

    /** @var project_status[] Answers keyed by request item. */
    private array $statuses = [];

    /**
     * Constructor.
     *
     * @param int[] $requestitemids Request items whose state is asked for.
     */
    public function __construct(array $requestitemids) {
        foreach ($requestitemids as $requestitemid) {
            $id = clean_param($requestitemid, PARAM_INT);
            if ($id <= 0) {
                throw new \coding_exception('Invalid request item id');
            }
            $this->requestitemids[$id] = $id;
        }
    }

    /**
     * Request items asked for.
     *
     * @return int[]
     */
    public function get_requestitemids(): array {
        return array_values($this->requestitemids);
    }

    /**
     * Records the state of one request item. A later answer for the same item replaces the earlier one.
     *
     * @param int $requestitemid Request item.
     * @param project_status $status State reported by the provider.
     */
    public function set_status(int $requestitemid, project_status $status): void {
        if (!isset($this->requestitemids[$requestitemid])) {
            throw new \coding_exception('The request item was not asked for: ' . $requestitemid);
        }
        $this->statuses[$requestitemid] = $status;
    }

    /**
     * State of one request item, or null when no provider answered ("not available").
     *
     * @param int $requestitemid Request item.
     * @return project_status|null
     */
    public function get_status(int $requestitemid): ?project_status {
        return $this->statuses[$requestitemid] ?? null;
    }

    /**
     * Every answer received, keyed by request item.
     *
     * @return project_status[]
     */
    public function get_statuses(): array {
        return $this->statuses;
    }
}
