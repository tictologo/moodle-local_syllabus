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

use core\output\renderable;
use core\output\renderer_base;
use core\output\templatable;
use local_syllabus\local\access\action;
use local_syllabus\local\access\permission_service;
use local_syllabus\local\access\target;
use local_syllabus\local\assignment\assignment_service;
use local_syllabus\local\catalog\catalog_service;
use local_syllabus\local\navigation\landing_resolver;
use local_syllabus\local\request\request_inbox;
use local_syllabus\local\time\institutional_clock;
use local_syllabus\local\tracking\indicators;
use local_syllabus\local\unit\registration_alert;

/**
 * Home page of Syllabus.
 *
 * The page shows the modules the user can reach, decided by the permission service; with none it
 * shows the empty state. Each module page checks the permission again.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class home implements renderable, templatable {
    /** @var array<string, string> Icon of each module of a unit (guía de diseño). */
    private const ICONS = [
        landing_resolver::PLANS => 'i/plan',
        landing_resolver::COMMONSUBJECTS => 'i/asignatura',
        landing_resolver::SYLLABI => 'i/carta',
        landing_resolver::INPUTS => 'i/insumos',
        landing_resolver::REQUESTS => 'i/solicitud',
        landing_resolver::TRACKING => 'i/historial',
    ];

    /**
     * Exports the data for the template.
     *
     * @param renderer_base $output Renderer.
     * @return array
     */
    public function export_for_template(renderer_base $output): array {
        $entry = $this->entry();
        return [
            'emptystate' => get_string('homeempty', 'local_syllabus'),
            'modules' => $entry['modules'],
            'contexts' => $entry['contexts'],
            'alerts' => $this->alerts(),
        ];
    }

    /**
     * Modules of the user, worked out on the server from their current assignments (HU-PRO-12, HU-GEN-11).
     *
     * @return array{modules: array[], contexts: array[]}
     */
    private function entry(): array {
        global $USER;
        $userid = (int) ($USER->id ?? 0);
        if ($userid <= 0 || isguestuser($userid)) {
            return ['modules' => [], 'contexts' => []];
        }
        $entry = landing_resolver::resolve($userid);
        $modules = [];
        if ($entry['units']) {
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/units.php'))->out(false),
                'name' => get_string('units', 'local_syllabus'),
                'description' => get_string('units:description', 'local_syllabus'),
                'icon' => 'i/programa',
            ];
        }
        if (assignment_service::has_any($userid)) {
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/mywork.php'))->out(false),
                'name' => get_string('mywork', 'local_syllabus'),
                'description' => get_string('mywork:description', 'local_syllabus'),
                'icon' => 'i/vigencia',
            ];
        }
        if (request_inbox::reads_every_unit($userid)) {
            // CREA reception and the other institutional readers have their own inbox of requests (AG-45, D-095 b).
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/requests.php'))->out(false),
                'name' => get_string('sol:inbox', 'local_syllabus'),
                'description' => get_string('sol:inbox:description', 'local_syllabus'),
                'icon' => 'i/solicitud',
            ];
        }
        if (indicators::reads_some_unit($userid)) {
            // Operational indicators of the requests, within the scope of the user (HU-SEG-13).
            $modules[] = [
                'url' => (new \core\url('/local/syllabus/indicators.php'))->out(false),
                'name' => get_string('ind:title', 'local_syllabus'),
                'description' => get_string('ind:description', 'local_syllabus'),
                'icon' => 'i/estadoavance',
            ];
        }
        $probe = new target(catalog_service::ENTITY_ITEM, 0, 0, '');
        foreach ([action::CATALOG_MANAGE, action::CATALOG_VERIFY] as $catalogaction) {
            if (permission_service::check_for_display($userid, $catalogaction, $probe)->allowed) {
                $modules[] = [
                    'url' => (new \core\url('/local/syllabus/catalogs.php'))->out(false),
                    'name' => get_string('catalogs', 'local_syllabus'),
                    'description' => get_string('catalogs:description', 'local_syllabus'),
                    'icon' => 'i/alineacion',
                ];
                break;
            }
        }
        $contexts = [];
        foreach ($entry['contexts'] as $context) {
            $contexts[] = $this->context($userid, $context, $entry['landing'] === $context->unit->id);
        }
        return ['modules' => $modules, 'contexts' => $contexts];
    }

    /**
     * One unit as the context of work: its header (referents, academic team, approvals) and its modules.
     *
     * Modules of later sessions are listed without a link, marked as coming, so the user knows where they will be.
     *
     * @param int $userid User.
     * @param \stdClass $context Context from landing_resolver.
     * @param bool $landing Whether it is the only unit of full scope of the user.
     * @return array
     */
    private function context(int $userid, \stdClass $context, bool $landing): array {
        $unit = $context->unit;
        $label = $unit->code . ' · ' . $unit->name;
        $urls = [
            landing_resolver::REFERENTS => new \core\url('/local/syllabus/referents.php', ['unitid' => $unit->id]),
            landing_resolver::TEAM => new \core\url('/local/syllabus/team.php', ['unitid' => $unit->id]),
            landing_resolver::APPROVALS => new \core\url('/local/syllabus/approvals.php', ['unitid' => $unit->id]),
        ];
        // The ficha of the unit is for full scope; collaborators work from their assignment (CA-PRO-12.5).
        $unitpage = $context->fullscope ? (new \core\url('/local/syllabus/unit.php', ['id' => $unit->id]))->out(false) : null;
        $header = [];
        foreach ($context->header as $key) {
            $name = get_string('nav:' . $key, 'local_syllabus');
            if ($key === landing_resolver::TEAM) {
                // Same label as in S3, so the button keeps its accessible name (CA-EQU-12.1).
                $name = get_string('team', 'local_syllabus') . ' · ' . $unit->code;
            }
            $header[] = [
                'name' => $name,
                'url' => isset($urls[$key]) ? $urls[$key]->out(false) : null,
            ];
        }
        // Modules released so far link to their page, only for whom the page lets in; collaborators reach their
        // subject from «My work» (AG-11, CA-PRO-12.5). The rest stay as «coming soon».
        $moduleurls = [];
        $unittarget = target::unit((int) $unit->id);
        if ($context->fullscope && permission_service::check_for_display($userid, action::UNIT_VIEW, $unittarget)->allowed) {
            $subjects = (new \core\url('/local/syllabus/subjects.php', ['unitid' => $unit->id]))->out(false);
            $moduleurls = [
                landing_resolver::COMMONSUBJECTS => $subjects,
                landing_resolver::SYLLABI => $subjects,
                landing_resolver::INPUTS => $subjects,
                landing_resolver::REQUESTS => $subjects,
            ];
            // The requests of the unit have their own list for whom reads them (AG-48); the rest reach them by subject.
            $request = new target(target::REQUEST, 0, (int) $unit->id, (string) $unit->unittype, 0, 0, 'sent');
            if (permission_service::check_for_display($userid, action::REQUEST_VIEW, $request)->allowed) {
                $list = new \core\url('/local/syllabus/requests.php', ['unitid' => $unit->id]);
                $moduleurls[landing_resolver::REQUESTS] = $list->out(false);
            }
            // Tracking opens only for whom the permission service lets in (the deanery sees alerts, not tracking).
            if (permission_service::check_for_display($userid, action::TRACKING_VIEW, $unittarget)->allowed) {
                $tracking = new \core\url('/local/syllabus/tracking.php', ['unitid' => $unit->id]);
                $moduleurls[landing_resolver::TRACKING] = $tracking->out(false);
            }
            $plan = new target(target::PLAN, 0, (int) $unit->id, (string) $unit->unittype);
            if (permission_service::check_for_display($userid, action::PLAN_VIEW, $plan)->allowed) {
                $plans = new \core\url('/local/syllabus/plans.php', ['unitid' => $unit->id]);
                $moduleurls[landing_resolver::PLANS] = $plans->out(false);
            }
        }
        $modules = [];
        foreach ($context->modules as $key) {
            $modules[] = [
                'url' => $moduleurls[$key] ?? null,
                'name' => get_string('nav:' . $key, 'local_syllabus'),
                'description' => get_string('nav:' . $key . ':description', 'local_syllabus'),
                'icon' => self::ICONS[$key],
            ];
        }
        return [
            'label' => $label,
            'url' => $unitpage,
            'landing' => $landing,
            'header' => $header,
            'modules' => $modules,
            'soon' => get_string('nav:soon', 'local_syllabus'),
        ];
    }

    /**
     * Alerts of the units where the user works and that have no academic authority now (D-017, CA-EQU-10.1).
     *
     * @return string[] Texts.
     */
    private function alerts(): array {
        global $USER;
        $userid = (int) ($USER->id ?? 0);
        if ($userid <= 0 || isguestuser($userid)) {
            return [];
        }
        $alerts = [];
        foreach (assignment_service::vacant_units_of($userid) as $unit) {
            $alert = ['text' => get_string('vacancy:alert', 'local_syllabus', $unit->code . ' ' . $unit->name)];
            // A quick way to fill the vacancy, only for who may grant it; the page checks the permission again (RE-013).
            if (page::can(action::ASSIGNMENT_MANAGE_INSTITUTIONAL, target::unit((int) $unit->id))) {
                $alert['linkurl'] = (new \core\url(
                    '/local/syllabus/assignment_edit.php',
                    ['unitid' => (int) $unit->id, 'kind' => 'responsible']
                ))->out(false);
                $alert['linklabel'] = get_string('assignment:addresponsible', 'local_syllabus');
            }
            $alerts[] = $alert;
        }
        // The coming end of the qualified registration of the programmes the user leads (HU-PRO-15).
        $led = assignment_service::led_units($userid);
        if ($led) {
            global $DB;
            $fields = 'id, code, name, unittype, status';
            $units = $DB->get_records_list('local_syllabus_unit', 'id', array_keys($led), 'code', $fields);
            foreach ($units as $unit) {
                $notice = registration_alert::notice($unit);
                if ($notice) {
                    // The deadline first and in bold (RE-013); the text is escaped here and shown as trusted html.
                    $alerts[] = ['html' => get_string('registration:homealert', 'local_syllabus', (object) [
                        'unit' => s($unit->code . ' ' . $unit->name),
                        'date' => '<strong>'
                            . s(institutional_clock::format((int) $notice->registration->expirydate, 'Y-m-d')) . '</strong>',
                    ])];
                }
            }
        }
        return $alerts;
    }
}
