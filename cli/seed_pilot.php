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
 * Loads the fictitious pilot scenario (D-005) into a TEST site for manual and UI reviews.
 *
 * Usage: php local/syllabus/cli/seed_pilot.php --confirm [--password=Pilot.2026!]
 * Never run it on a production site: it creates users pilot_* and fictitious units.
 *
 * @package    local_syllabus
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');
require_once($CFG->libdir . '/testing/generator/lib.php');
require_once(__DIR__ . '/../tests/generator/lib.php');

[$options, $unrecognised] = cli_get_params(['confirm' => false, 'password' => 'Pilot.2026!', 'help' => false], ['h' => 'help']);
if ($options['help'] || $unrecognised || !$options['confirm']) {
    cli_writeln("Carga el escenario piloto FICTICIO (usuarios pilot_*, unidades 101 y 104, asignaturas, cartas).\n" .
        "Solo para sitios de PRUEBA.\n" .
        "Uso: php local/syllabus/cli/seed_pilot.php --confirm [--password=...]");
    exit($options['help'] ? 0 : 1);
}
if ($DB->record_exists('user', ['username' => 'pilot_laura']) || $DB->record_exists('local_syllabus_unit', ['code' => '101'])) {
    cli_error('El escenario piloto ya existe (pilot_laura o unidad 101). No se carga de nuevo.');
}

\core\session\manager::set_user(get_admin());
$generator = new local_syllabus_generator(new testing_data_generator());
$generator->create_pilot_catalogs();
$generator->create_pilot();
$generator->create_techadmin();

$users = ['pilot_laura', 'pilot_andres', 'pilot_marta', 'pilot_carlos', 'pilot_julian', 'pilot_sofia', 'pilot_tomas'];
foreach ($users as $username) {
    $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
    update_internal_user_password($user, $options['password']);
}
cli_writeln('Escenario piloto cargado. Usuarios: ' . implode(', ', $users));
cli_writeln('Contraseña de todos: ' . $options['password']);
cli_writeln('Nota: Carlos y Julián tienen asignaciones con vigencia feb-jun 2027; fuera de esas fechas no operan.');
