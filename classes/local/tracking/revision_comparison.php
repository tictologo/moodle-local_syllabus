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

namespace local_syllabus\local\tracking;

/**
 * Comparison of the revision a project uses with the one a plan adopted and the current one (HU-SEG-05, RN-SEG-07 to 09).
 *
 * A difference of revision number inside the same curricular version (letter) is a formal correction; a difference of
 * letter is a substantive change, a new curricular version (D-024). The comparison only labels: it never changes the
 * state of the project, never marks it outdated and creates no request nor task (CA-SEG-05.3).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class revision_comparison {
    /** @var string The two revisions are the same. */
    public const NONE = 'none';

    /** @var string Same curricular version, another revision number. */
    public const FORMAL = 'formal';

    /** @var string Another curricular version (letter). */
    public const SUBSTANTIVE = 'substantive';

    /**
     * Difference between the revision of the project and another one.
     *
     * @param \stdClass $project Revision of the project with letter and revnum.
     * @param \stdClass|null $other Revision compared; null when there is none (no adoption, no current revision).
     * @return string|null NONE, FORMAL or SUBSTANTIVE; null when there is nothing to compare.
     */
    public static function difference(\stdClass $project, ?\stdClass $other): ?string {
        if (!$other) {
            return null;
        }
        if ((string) $project->letter !== (string) $other->letter) {
            return self::SUBSTANTIVE;
        }
        return (int) $project->revnum === (int) $other->revnum ? self::NONE : self::FORMAL;
    }

    /**
     * The three revisions of a project and their differences.
     *
     * @param \stdClass $project Revision of the project.
     * @param \stdClass|null $current Current revision of the subject.
     * @param \stdClass[] $adopted Revisions adopted by the plans that use the project, keyed by plan code; null values
     *     are plans that adopted none.
     * @return array{project: \stdClass, current: ?\stdClass, currentdiff: ?string, adopted: array<string, array>}
     *     where each adopted entry holds revision (?\stdClass) and diff (?string).
     */
    public static function compare(\stdClass $project, ?\stdClass $current, array $adopted): array {
        $plans = [];
        foreach ($adopted as $plancode => $revision) {
            $plans[(string) $plancode] = ['revision' => $revision, 'diff' => self::difference($project, $revision)];
        }
        return [
            'project' => $project,
            'current' => $current,
            'currentdiff' => self::difference($project, $current),
            'adopted' => $plans,
        ];
    }
}
