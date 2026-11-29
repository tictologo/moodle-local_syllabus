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
 * Spanish strings for local_syllabus.
 *
 * @package    local_syllabus
 * @category   string
 * @copyright  2026 Universidad Católica Luis Amigó
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['error:accessdenied'] = 'No puede realizar esta operación. Si cree que debería poder hacerlo, pida a quien gestiona su asignación o su rol en Syllabus que lo revise.';
$string['error:numberlist'] = 'Escriba números enteros positivos separados por comas, sin repetir, por ejemplo 7,1.';
$string['homeempty'] = 'Aquí aparecerán los módulos de Syllabus a medida que se liberen.';
$string['homeintro'] = 'El programa prepara y aprueba; CREA transforma y produce.';
$string['pluginname'] = 'Syllabus';
$string['privacy:metadata:assignment'] = 'Asignaciones de un usuario a un rol, un ámbito y una vigencia. Son la fuente de la autoridad académica y se conservan como evidencia.';
$string['privacy:metadata:catalog_item'] = 'Elementos de los catálogos institucionales, con el último usuario que los modificó.';
$string['privacy:metadata:comment'] = 'Comentarios sobre entregas e ítems de solicitud. Los comentarios privados que nunca se compartieron se borran a solicitud; los demás se conservan como evidencia.';
$string['privacy:metadata:contribution'] = 'Contribuciones de un programa receptor a sus RAP, con el usuario que las confirmó.';
$string['privacy:metadata:core_files'] = 'Syllabus guarda actas, imágenes de desarrollos temáticos, recursos y documentos curriculares con la API de archivos.';
$string['privacy:metadata:decision'] = 'Remisiones, retiros, devoluciones, aprobaciones y decisiones de admisibilidad, con el usuario que las tomó. Se conservan como evidencia.';
$string['privacy:metadata:delivery'] = 'Entregas de insumos académicos, con el último usuario que las modificó.';
$string['privacy:metadata:delivery_topic'] = 'Desarrollos de temáticas de una entrega, con el último usuario que los modificó.';
$string['privacy:metadata:field:actorid'] = 'Usuario que realizó la acción.';
$string['privacy:metadata:field:adoptedby'] = 'Usuario que adoptó la revisión de la carta.';
$string['privacy:metadata:field:confirmedby'] = 'Usuario que confirmó la contribución.';
$string['privacy:metadata:field:createdby'] = 'Usuario que creó el registro.';
$string['privacy:metadata:field:exceptionby'] = 'Usuario que concedió la excepción manual.';
$string['privacy:metadata:field:revokedby'] = 'Usuario que retiró la asignación.';
$string['privacy:metadata:field:userid'] = 'Usuario al que pertenece el registro.';
$string['privacy:metadata:field:usermodified'] = 'Último usuario que modificó el registro.';
$string['privacy:metadata:history'] = 'Historial inmutable de cambios y transiciones, con el usuario que los hizo. Se conserva como evidencia.';
$string['privacy:metadata:outcome_rev'] = 'Revisiones de resultados de aprendizaje, con el último usuario que las modificó.';
$string['privacy:metadata:package'] = 'Versiones del paquete académico, con el usuario que las creó.';
$string['privacy:metadata:participation'] = 'Asignaturas en planes de estudio, con el usuario que adoptó la revisión de la carta.';
$string['privacy:metadata:plan'] = 'Planes de estudio, con el último usuario que los modificó.';
$string['privacy:metadata:plan_rev'] = 'Revisiones de planes de estudio, con el último usuario que las modificó.';
$string['privacy:metadata:registration'] = 'Registros calificados de los programas, con el último usuario que los modificó.';
$string['privacy:metadata:reminder'] = 'Recordatorios ya enviados a un usuario, para no repetirlos. Se borran a solicitud.';
$string['privacy:metadata:request'] = 'Solicitudes de virtualización, con los usuarios que concedieron una excepción manual o las modificaron por última vez.';
$string['privacy:metadata:request_item'] = 'Asignaturas de una solicitud de virtualización, con el último usuario que las modificó.';
$string['privacy:metadata:resource'] = 'Recursos complementarios de una entrega, con el último usuario que los modificó.';
$string['privacy:metadata:sim_state'] = 'Estados simulados de proyectos del piloto, con el último usuario que los modificó.';
$string['privacy:metadata:subject'] = 'Asignaturas, con el último usuario que las modificó.';
$string['privacy:metadata:subject_request'] = 'Solicitudes de asignatura nueva, con el último usuario que las modificó.';
$string['privacy:metadata:syllabus_rev'] = 'Revisiones de cartas descriptivas, con el último usuario que las modificó.';
$string['privacy:metadata:unit'] = 'Unidades académicas, con el último usuario que las modificó.';
$string['settingmaxactsize'] = 'Tamaño máximo de las actas';
$string['settingmaxactsize_desc'] = 'Tamaño máximo del acta en PDF que se adjunta a una aprobación. Por defecto, el límite del sitio.';
$string['settingregistrationalertmonths'] = 'Alertas del registro calificado (meses)';
$string['settingregistrationalertmonths_desc'] = 'Meses antes del vencimiento del registro calificado en que se envía la alerta, separados por comas.';
$string['settingreminderdays'] = 'Recordatorios de asignación (días)';
$string['settingreminderdays_desc'] = 'Días antes del inicio y del fin de una asignación en que se envía el recordatorio, separados por comas.';
$string['settingsimulatedtracking'] = 'Seguimiento simulado';
$string['settingsimulatedtracking_desc'] = 'Usar el proveedor de seguimiento simulado del piloto. Todo estado que muestra se rotula como simulado. Desactívelo al instalar el plugin Virtualización.';
$string['settingtimezone'] = 'Zona horaria';
$string['settingtimezone_desc'] = 'Zona horaria con la que se calcula la vigencia de las asignaciones y las fechas de los recordatorios. Las asignaciones empiezan a las 00:00:00 de su primer día y terminan a las 23:59:59 de su último día en esta zona, sin importar la zona horaria del perfil de cada usuario.';
$string['syllabus:adoptpackage'] = 'Adoptar un paquete académico actualizado';
$string['syllabus:contribute'] = 'Colaborar en cartas descriptivas e insumos dentro de una asignación';
$string['syllabus:grantexception'] = 'Conceder una excepción manual a la lista de chequeo de la solicitud';
$string['syllabus:lead'] = 'Actuar como responsable académico dentro de una asignación';
$string['syllabus:managecatalogs'] = 'Gestionar catálogos';
$string['syllabus:manageunits'] = 'Gestionar unidades y asignaciones institucionales';
$string['syllabus:readadmitted'] = 'Leer solicitudes admitidas';
$string['syllabus:receive'] = 'Recibir solicitudes de virtualización (Recepción CREA)';
$string['syllabus:simulatetracking'] = 'Cambiar los estados del seguimiento simulado';
$string['syllabus:supervise'] = 'Supervisar una unidad';
$string['syllabus:view'] = 'Ver Syllabus';
$string['syllabus:viewindicators'] = 'Ver indicadores operativos';
$string['timezone:bogota'] = 'hora de Colombia (America/Bogota)';
$string['timezone:institutional'] = 'hora institucional ({$a})';
$string['upgrade:managecatalogskept'] = 'El rol {$a} conserva local/syllabus:managecatalogs porque la concesión no se escribió al instalar Syllabus y puede ser deliberada. Revísela en Administración del sitio, Usuarios, Definir roles (D-070).';
