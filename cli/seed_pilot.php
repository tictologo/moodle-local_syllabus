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
 * Three locks keep it away from a real site (review of S7 and S8, finding 6):
 * 1. config.php of the test site must say so: $CFG->local_syllabus_allowpilot = true;
 * 2. --confirm must repeat the short name of the site;
 * 3. no fixed password: each pilot_* user gets a random one, written only to a file readable by the owner in the
 *    data directory of the site, never to the screen or the logs.
 *
 * Usage: php local/syllabus/cli/seed_pilot.php --confirm=<short name of the site>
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

[$options, $unrecognised] = cli_get_params(['confirm' => '', 'help' => false], ['h' => 'help']);
$usage = "Carga el escenario piloto FICTICIO (usuarios pilot_*, unidades 101 y 104, asignaturas, cartas).\n" .
    "Solo para sitios de PRUEBA. Requisitos:\n" .
    "  1. En config.php del sitio de prueba: \$CFG->local_syllabus_allowpilot = true;\n" .
    "  2. --confirm con el nombre corto del sitio.\n" .
    "Las contraseñas son aleatorias y se escriben en un archivo del directorio de datos, nunca en pantalla.\n" .
    "Uso: php local/syllabus/cli/seed_pilot.php --confirm=<nombre corto del sitio>";
if ($options['help'] || $unrecognised) {
    cli_writeln($usage);
    exit($options['help'] ? 0 : 1);
}
$refusal = \local_syllabus\local\pilot_guard::refusal(
    // Read from config.php itself: once the site is installed, $CFG normalises the true to "1" (get_config()).
    $CFG->config_php_settings['local_syllabus_allowpilot'] ?? null,
    (string) $options['confirm'],
    (string) get_site()->shortname
);
if ($refusal === 'notallowed') {
    cli_error("Este sitio no habilita el piloto: falta \$CFG->local_syllabus_allowpilot = true; en config.php.\n" . $usage);
} else if ($refusal === 'noconfirm') {
    cli_error("--confirm debe repetir el nombre corto de este sitio.\n" . $usage);
}
if ($DB->record_exists('user', ['username' => 'pilot_laura']) || $DB->record_exists('local_syllabus_unit', ['code' => '101'])) {
    cli_error('El escenario piloto ya existe (pilot_laura o unidad 101). No se carga de nuevo.');
}

\core\session\manager::set_user(get_admin());
$generator = new local_syllabus_generator(new testing_data_generator());
$generator->create_pilot_catalogs();
$generator->create_pilot();
$generator->create_techadmin();
// Two verified institutional learning outcomes (RAI) so that a programme outcome can be related to one (RB técnico 4).
$generator->create_outcome('rai', 'RAI-1', 0, 'Resultado de aprendizaje institucional ficticio 1 (D-005)');
$generator->create_outcome('rai', 'RAI-2', 0, 'Resultado de aprendizaje institucional ficticio 2 (D-005)');

$users = ['pilot_laura', 'pilot_andres', 'pilot_marta', 'pilot_carlos', 'pilot_julian', 'pilot_sofia', 'pilot_tomas'];
$lines = [];
foreach ($users as $username) {
    $user = $DB->get_record('user', ['username' => $username], '*', MUST_EXIST);
    // A random password per user, with every character class the default policy asks for.
    $password = 'Py' . random_string(14) . '-' . random_int(10, 99);
    update_internal_user_password($user, $password);
    $lines[] = $username . "\t" . $password;
}
$file = $CFG->dataroot . '/local_syllabus_pilot_credentials.txt';
$umask = umask(0077);
file_put_contents($file, implode("\n", $lines) . "\n");
umask($umask);
chmod($file, 0600);
cli_writeln('Escenario piloto cargado. Usuarios: ' . implode(', ', $users));
cli_writeln('Contraseñas: en ' . $file . ' (solo lectura del propietario). Bórralo cuando ya no lo necesites.');
cli_writeln('Nota: Carlos y Julián tienen asignaciones con vigencia feb-jun 2027; fuera de esas fechas no operan.');
