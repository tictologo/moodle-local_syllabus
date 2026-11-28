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

namespace local_syllabus\api\dto;

/**
 * Project state of a request item, as reported by the tracking provider (contract 1.2.0, section 5.1).
 *
 * Immutable value object. Syllabus only displays it: no decision is derived from it (T-11).
 * The "blocked" flag is derived from the novelties so that it can never contradict them.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class project_status {
    /** @var string[] Project states defined by the contract. */
    public const STATES = ['waiting', 'started', 'mediation', 'publication', 'validation', 'delivered'];

    /** @var string State reported by the Virtualization plugin. */
    public const ORIGIN_REAL = 'real';

    /** @var string State reported by the simulated provider of the pilot. */
    public const ORIGIN_SIMULATED = 'simulated';

    /** @var novelty[] Novelties reported for the project. */
    /** @var novelty[] Novelties reported for the project. */
    public readonly array $novelties;

    /**
     * Constructor.
     *
     * @param string $state One of self::STATES.
     * @param int $progress Progress from 0 to 100.
     * @param string $origin self::ORIGIN_REAL or self::ORIGIN_SIMULATED.
     * @param novelty[] $novelties Novelties reported for the project.
     * @param int|null $queueposition Position in the provider's queue.
     * @param int|null $timeaccepted Time the project was accepted.
     * @param int|null $timestarted Time the project started.
     * @param int|null $timecommitted Committed delivery time.
     * @param string|null $finalacceptance Final acceptance (outside the MVP).
     */
    public function __construct(
        /** @var string One of self::STATES. */
        public readonly string $state,
        /** @var int Progress from 0 to 100. */
        public readonly int $progress,
        /** @var string self::ORIGIN_REAL or self::ORIGIN_SIMULATED. */
        public readonly string $origin,
        array $novelties = [],
        /** @var int|null Position in the provider's queue. */
        public readonly ?int $queueposition = null,
        /** @var int|null Time the project was accepted. */
        public readonly ?int $timeaccepted = null,
        /** @var int|null Time the project started. */
        public readonly ?int $timestarted = null,
        /** @var int|null Committed delivery time. */
        public readonly ?int $timecommitted = null,
        /** @var string|null Final acceptance (outside the MVP). */
        public readonly ?string $finalacceptance = null,
    ) {
        if (!in_array($state, self::STATES, true)) {
            throw new \coding_exception('Unknown project state: ' . $state);
        }
        if ($progress < 0 || $progress > 100) {
            throw new \coding_exception('Progress must be between 0 and 100');
        }
        if ($origin !== self::ORIGIN_REAL && $origin !== self::ORIGIN_SIMULATED) {
            throw new \coding_exception('Unknown origin: ' . $origin);
        }
        foreach ($novelties as $novelty) {
            if (!$novelty instanceof novelty) {
                throw new \coding_exception('Novelties must be instances of ' . novelty::class);
            }
        }
        $this->novelties = array_values($novelties);
    }

    /**
     * Whether some novelty is active and blocking.
     *
     * @return bool
     */
    public function is_blocked(): bool {
        foreach ($this->novelties as $novelty) {
            if ($novelty->blocking && $novelty->is_active()) {
                return true;
            }
        }
        return false;
    }

    /**
     * The single novelty kept for consumers of contract 1.0.0 (field "novelty").
     *
     * Deterministic rule of section 5.2: the oldest active blocking novelty; if none blocks, the
     * oldest active novelty; ties are broken by the lowest id; null when no novelty is active.
     *
     * @return novelty|null
     */
    public function get_representative_novelty(): ?novelty {
        $active = array_filter($this->novelties, static fn(novelty $novelty): bool => $novelty->is_active());
        if (!$active) {
            return null;
        }
        usort($active, static function (novelty $a, novelty $b): int {
            return [$b->blocking, $a->timecreated, $a->id] <=> [$a->blocking, $b->timecreated, $b->id];
        });
        return reset($active);
    }
}
