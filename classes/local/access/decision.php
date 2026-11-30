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

namespace local_syllabus\local\access;

/**
 * Result of an effective permission check.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class decision {
    /** @var string The user does not exist, is deleted, suspended, a guest or cannot log in. */
    public const REASON_USER = 'user';

    /** @var string The user lacks the entry capability of every grant of the action. */
    public const REASON_CAPABILITY = 'capability';

    /** @var string No assignment of the user covers the unit, subject or delivery of the record. */
    public const REASON_SCOPE = 'scope';

    /** @var string The covering assignment has not started yet. */
    public const REASON_SCHEDULED = 'scheduled';

    /** @var string The covering assignment has expired. */
    public const REASON_EXPIRED = 'expired';

    /** @var string The covering assignment was revoked. */
    public const REASON_REVOKED = 'revoked';

    /** @var string The role of the current assignment does not allow the action. */
    public const REASON_ACTION = 'action';

    /** @var string The principal academic lead is displaced by a current substitute (D-015). */
    public const REASON_SUBSTITUTED = 'substituted';

    /** @var string The operation does not exist for this type of unit (D-042). */
    public const REASON_UNITTYPE = 'unittype';

    /** @var string The state of the record does not admit the action. */
    public const REASON_STATE = 'state';

    /** @var string The target is not of the entity type that the action expects (a programming error). */
    public const REASON_TARGET = 'target';

    /** @var string The record does not exist. The user gets the same generic denial as for any other reason. */
    public const REASON_NOTFOUND = 'notfound';

    /**
     * @var string[] Denials decided before the scope of the user is resolved, or by it: for a record received by id they
     * are answered as a missing one, not attributed to the real record (review of S7 and S8, finding 7).
     */
    public const OUT_OF_SCOPE = [
        self::REASON_TARGET, self::REASON_USER, self::REASON_UNITTYPE, self::REASON_CAPABILITY, self::REASON_SCOPE,
    ];

    /** @var string Denial: a collaborator acts on a submission of another person (D-034, CA-CAR-08.3). */
    public const REASON_AUTHOR = 'author';

    /**
     * Constructor.
     *
     * @param bool $allowed Whether the action is allowed.
     * @param string|null $reason Reason of a denial, one of the REASON_ constants; null when allowed.
     * @param string|null $capacity Capacity in which the user acts when allowed (see policy::capacity()).
     * @param int $onbehalfof User id of the principal academic lead a substitute replaces; 0 otherwise.
     */
    public function __construct(
        /** @var bool Whether the action is allowed. */
        public readonly bool $allowed,
        /** @var string|null Reason of a denial; null when allowed. */
        public readonly ?string $reason = null,
        /** @var string|null Capacity in which the user acts when allowed. */
        public readonly ?string $capacity = null,
        /** @var int Principal academic lead replaced by a substitute; 0 otherwise (CA-EQU-09.4). */
        public readonly int $onbehalfof = 0,
    ) {
    }

    /**
     * An allowed decision.
     *
     * @param string $capacity Capacity in which the user acts.
     * @param int $onbehalfof Principal academic lead a substitute replaces; 0 otherwise.
     * @return self
     */
    public static function allow(string $capacity, int $onbehalfof = 0): self {
        return new self(true, null, $capacity, $onbehalfof);
    }

    /**
     * Details of the history entry of an operation done with this decision.
     *
     * A substitute acts «en calidad de suplente» of the principal they replace: the history keeps who it was, so the
     * entry reads the same after the substitution ends (CA-EQU-09.4).
     *
     * @return array<string, int>
     */
    public function history_details(): array {
        return $this->onbehalfof ? ['onbehalfof' => $this->onbehalfof] : [];
    }

    /**
     * A denied decision.
     *
     * @param string $reason One of the REASON_ constants.
     * @return self
     */
    public static function deny(string $reason): self {
        return new self(false, $reason);
    }
}
