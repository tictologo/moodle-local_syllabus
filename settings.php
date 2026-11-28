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

/**
 * Administration settings of local_syllabus (docs/diseno/servicios-y-eventos.md, section 8).
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_syllabus', new lang_string('pluginname', 'local_syllabus'));
    $ADMIN->add('localplugins', $settings);

    // Build the setting objects only when the page is shown, not on every admin tree load.
    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configselect(
            'local_syllabus/timezone',
            new lang_string('settingtimezone', 'local_syllabus'),
            new lang_string('settingtimezone_desc', 'local_syllabus'),
            'America/Bogota',
            core_date::get_list_of_timezones(null, false)
        ));

        $settings->add(new admin_setting_configtext(
            'local_syllabus/reminderdays',
            new lang_string('settingreminderdays', 'local_syllabus'),
            new lang_string('settingreminderdays_desc', 'local_syllabus'),
            '7,1',
            PARAM_SEQUENCE
        ));

        $settings->add(new admin_setting_configtext(
            'local_syllabus/registrationalertmonths',
            new lang_string('settingregistrationalertmonths', 'local_syllabus'),
            new lang_string('settingregistrationalertmonths_desc', 'local_syllabus'),
            '18,13',
            PARAM_SEQUENCE
        ));

        $settings->add(new admin_setting_configcheckbox(
            'local_syllabus/simulatedtracking',
            new lang_string('settingsimulatedtracking', 'local_syllabus'),
            new lang_string('settingsimulatedtracking_desc', 'local_syllabus'),
            1
        ));

        $settings->add(new admin_setting_configselect(
            'local_syllabus/maxactsize',
            new lang_string('settingmaxactsize', 'local_syllabus'),
            new lang_string('settingmaxactsize_desc', 'local_syllabus'),
            0,
            get_max_upload_sizes($CFG->maxbytes)
        ));
    }
}
