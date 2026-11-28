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

use core\hook\stoppable_trait;
use Psr\EventDispatcher\StoppableEventInterface;

/**
 * Asks the Virtualization plugin whether a user may read the package of a request item.
 *
 * Dispatched when the public API receives a query on behalf of a user that has neither an
 * assignment nor a capability in Syllabus. The answer is boolean (D-035, D-052): a callback grants
 * access only when the user has the project of the item assigned. Without any callback, or when no
 * callback grants it, access is denied.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\core\attribute\label('Asks whether a user without a Syllabus assignment has the project of a request item assigned.')]
#[\core\attribute\tags('local_syllabus', 'virtualization')]
final class project_access_requested implements StoppableEventInterface {
    use stoppable_trait;

    /** @var bool Whether a callback granted access. */
    private bool $granted = false;

    /**
     * Constructor.
     *
     * @param int $userid User on whose behalf the package is read.
     * @param int $requestitemid Request item, the integration key of the contract.
     */
    public function __construct(
        /** @var int User on whose behalf the package is read. */
        public readonly int $userid,
        /** @var int Request item, the integration key of the contract. */
        public readonly int $requestitemid,
    ) {
    }

    /**
     * Grants read access to the package and stops asking other callbacks.
     */
    public function grant(): void {
        $this->granted = true;
        $this->stop_propagation();
    }

    /**
     * Whether a callback granted access.
     *
     * @return bool
     */
    public function is_granted(): bool {
        return $this->granted;
    }
}
