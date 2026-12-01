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

namespace local_syllabus\output;

use local_syllabus\api\dto\project_status;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\tracking\tracking_service;

/**
 * Texts and pills of Tracking: every state of the provider carries its origin, and what the provider did not report is
 * "not available" (HU-SEG-03, RN-SEG-18, D-003). A simulated state never looks like a real one: the label "Simulated" is
 * written next to the state and the percentage, in the list, in the page of the project and in the plan (CA-SEG-03.1,
 * CA-SEG-03.4). Percentages and dates are never worked out here, only shown.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tracking_presenter {
    /** @var array<string, string> Pill variant of each stage. */
    private const STAGE_VARIANTS = [
        tracking_service::STAGE_NONE => 'secondary',
        tracking_service::STAGE_PREPARATION => 'secondary',
        tracking_service::STAGE_RECEIVED => 'info',
        tracking_service::STAGE_QUEUE => 'info',
        tracking_service::STAGE_PROCESS => 'warning',
        tracking_service::STAGE_DELIVERED => 'success',
        tracking_service::STAGE_CLOSED => 'secondary',
        tracking_service::STAGE_UNAVAILABLE => 'secondary',
    ];

    /**
     * The text "not available".
     *
     * @return string HTML.
     */
    public static function unavailable(): string {
        return \html_writer::span(s(get_string('track:unavailable', 'local_syllabus')), 'text-muted sy-nodisponible');
    }

    /**
     * Text of the origin of a state: "Simulated" for the simulated provider, the name of the plugin for the real one.
     *
     * @param project_status $status State reported.
     * @return string Plain text, to escape.
     */
    public static function origin_text(project_status $status): string {
        $simulated = $status->origin === project_status::ORIGIN_SIMULATED;
        return get_string($simulated ? 'track:simulated' : 'track:origin:real', 'local_syllabus');
    }

    /**
     * Pill of the origin of a state: "Simulated" for the simulated provider, the name of the plugin for the real one.
     *
     * @param project_status $status State reported.
     * @return string HTML.
     */
    public static function origin(project_status $status): string {
        return page::badge(self::origin_text($status), 'info');
    }

    /**
     * Pill of the stage of a project (D-066), with the origin when the provider reported the state.
     *
     * @param string $stage One of the STAGE_ constants of tracking_service.
     * @param project_status|null $status State reported.
     * @return string HTML.
     */
    public static function stage(string $stage, ?project_status $status): string {
        $html = page::badge(get_string('track:stage:' . $stage, 'local_syllabus'), self::STAGE_VARIANTS[$stage]);
        $reported = $status && in_array($stage, [
            tracking_service::STAGE_QUEUE, tracking_service::STAGE_PROCESS, tracking_service::STAGE_DELIVERED], true);
        return $reported ? $html . ' ' . self::origin($status) : $html;
    }

    /**
     * State of the project with its origin; an unreported state is "not available".
     *
     * @param project_status|null $status State reported.
     * @return string HTML.
     */
    public static function state(?project_status $status): string {
        if (!$status) {
            return self::unavailable();
        }
        $simulated = $status->origin === project_status::ORIGIN_SIMULATED;
        // The delivered state is never an academic acceptance nor the opening of the course (D-003, CA-SEG-11.3).
        $text = $status->state === 'delivered' && $simulated
            ? get_string('track:state:delivered:simulated', 'local_syllabus')
            : get_string('track:state:' . $status->state, 'local_syllabus');
        return s($text) . ' ' . self::origin($status);
    }

    /**
     * Percentage reported with its origin; without it, "not available" (CA-SEG-03.3).
     *
     * @param project_status|null $status State reported.
     * @return string HTML.
     */
    public static function progress(?project_status $status): string {
        return $status ? s($status->progress . ' %') . ' ' . self::origin($status) : self::unavailable();
    }

    /**
     * Mark of a block by academic novelty, as a mark over the stage and not a stage of its own (D-066).
     *
     * @param project_status|null $status State reported.
     * @return string HTML, empty when the project is not blocked.
     */
    public static function blocked(?project_status $status): string {
        if (!$status || !$status->is_blocked()) {
            return '';
        }
        $simulated = $status->origin === project_status::ORIGIN_SIMULATED;
        return page::badge(get_string($simulated ? 'track:blocked:simulated' : 'track:blocked', 'local_syllabus'), 'warning');
    }

    /**
     * Indicator of the committed delivery against the one the programme required: a green flag when it meets it, an
     * orange clock with the required date when it is later; informative, it never changes the queue (CA-SEG-01.8, D-065).
     *
     * @param project_status|null $status State reported.
     * @param int $desireddate Required delivery of the request, 0 if none.
     * @return string HTML, empty when either date is missing.
     */
    public static function flag(?project_status $status, int $desireddate): string {
        if (!$status || !$status->timecommitted || !$desireddate) {
            return '';
        }
        if ($status->timecommitted <= $desireddate) {
            return page::badge(get_string('track:flag:ok', 'local_syllabus'), 'success');
        }
        $required = get_string('track:flag:required', 'local_syllabus', self::date($desireddate));
        return \html_writer::span(
            page::badge(get_string('track:flag:late', 'local_syllabus'), 'warning'),
            '',
            ['title' => $required]
        ) . ' ' . \html_writer::span(s($required), 'small text-muted');
    }

    /**
     * A date in the institutional time zone, or the empty mark.
     *
     * @param int|null $time Epoch; null or 0 for none.
     * @return string Plain text, to escape.
     */
    public static function date(?int $time): string {
        return $time ? userdate($time, get_string('strftimedate', 'langconfig'), institutional_clock::timezone()->getName()) : '—';
    }

    /**
     * A date reported by the provider: the date, or "not available" when it did not report one.
     *
     * @param int|null $time Epoch reported.
     * @return string HTML.
     */
    public static function reported_date(?int $time): string {
        return $time ? s(self::date($time)) : self::unavailable();
    }
}
