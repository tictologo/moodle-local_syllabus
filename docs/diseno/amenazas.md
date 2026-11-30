# Análisis de amenazas

Estado: **aprobado (D-046)**. Alcance: Syllabus en un sitio Moodle institucional con usuarios autenticados. Base: maestro §15 (seguridad, archivos, integridad), contratos §02, ADR-003, ADR-005, ADR-007.

| ID | Amenaza | Dónde | Control | Prueba |
| --- | --- | --- | --- | --- |
| T-01 | Acceso directo a un registro de otra unidad cambiando el `id` en la URL o en AJAX | Páginas, servicios externos | Todo acceso pasa por `permission_service` con el objetivo cargado del servidor; nunca se confía en ids de ámbito enviados por el cliente | Matriz negativa por actor (CA-GEN-02) |
| T-02 | Administrador del sitio actuando como autoridad académica o como Recepción CREA por `is_siteadmin` | Capabilities | `has_capability(..., false)` en toda escritura; la autoridad exige asignación. Desde D-083 lee en solo lectura con `viewall` y cada lectura queda como `admin_view` | CA de HU-EQU-14 |
| T-03 | Uso de una asignación vencida o retirada (sesión abierta, pestaña vieja, enlace de notificación) | Todas | Vigencia calculada en cada operación en America/Bogota; los enlaces reevalúan | Fronteras de fecha (CA-08, CA-GEN-06.7) |
| T-04 | Aprobar contenido distinto del revisado (edición durante la revisión) | Aprobaciones | Huella SHA-256 al remitir y al decidir, transacción y lock | CA-18, HU-APR-10 |
| T-05 | Doble aprobación, doble envío o códigos duplicados por concurrencia | Flujo, códigos | Lock por registro, índices únicos, idempotencia por estado | Prueba de concurrencia |
| T-06 | CSRF en acciones de estado | Formularios, AJAX | `sesskey` en todo POST; servicios externos con validación de sesión de Moodle | Behat y revisión de código |
| T-07 | XSS en textos enriquecidos (desarrollos temáticos, justificaciones) | Insumos, cartas | `format_text()` con contexto y `clean_text`; plantillas Mustache con escape por defecto (`{{ }}`, nunca `{{{ }}}` para datos de usuario) | phpcs, revisión de control de calidad |
| T-08 | Descarga de archivos sin permiso o de áreas ajenas | `pluginfile` | `local_syllabus_pluginfile` resuelve el dueño por `itemid` y aplica el permiso; `forcedownload` para actas | CA de HU-INS-05 |
| T-09 | Archivo malicioso subido como «acta PDF» | Aprobaciones | Validación de tipo MIME y extensión; se sirve como descarga, nunca en línea; antivirus del sitio si está activo | CA de HU-APR-04 |
| T-10 | Fuga de borradores a receptores o al DI | Seguimiento, API | RN-SEG-24 y D-035 en la matriz; el hook de acceso solo abre el paquete del proyecto asignado | CA-SEG-04.4, CA-GEN-08.2 |
| T-11 | Plugin de terceros que responde al hook de estado con datos falsos | Hooks | Solo el código instalado en el servidor registra callbacks; la interfaz muestra el origen; Syllabus no deriva decisiones del estado recibido | Revisión de código |
| T-12 | Escalada por autoasignación | Equipo académico | RN-EQU-28: el servicio rechaza asignaciones de autoridad hechas por el propio usuario | CA de HU-EQU-01 |
| T-13 | Pérdida de evidencia por purga de registros o borrado por privacidad | Historial, privacidad | Historial propio inmutable; proveedor de privacidad conforme a D-038 | Pruebas del proveedor de privacidad |
| T-14 | Envío de insumos a servicios externos (IA) sin autorización | Insumos | Ninguna integración externa en el plugin; la condición de uso no autoriza envíos (maestro §10) | Revisión de código |
