# Compatibilidad Moodle 4.5 → 5.3

Análisis de la fase 3 (28 nov 2026) para cumplir D-008. Cada fila marca si se **verificó en el código fuente** de Moodle (ramas `MOODLE_405_STABLE` y `MOODLE_503_STABLE` del repositorio oficial, 5.3.1+, compilación 20261124) o si queda **por verificar** en la CI de la fase 4. Lo que no funcione en 5.3 va a `../hoja-de-ruta-5.3.md`.

## 1. Plataforma

| Tema | Moodle 4.5 | Moodle 5.3 | Efecto en Syllabus | Fuente |
| --- | --- | --- | --- | --- |
| PHP | 8.1 a 8.3 | 8.3 mínimo | Sintaxis PHP 8.1; pruebas en 8.1 y 8.4. Tipos anulables explícitos (8.4 depreca el implícito). | Verificado: `public/admin/environment.xml` 5.3 |
| Base de datos | PG 13, MariaDB 10.6.7, MySQL 8.0 | PG 17, MariaDB 11.4, MySQL 8.4, SQL Server 15 | Solo XMLDB y DML; sin SQL propio de un motor. La CI usa PG y MariaDB. | Verificado: environment.xml 5.3 |
| Actualización | — | Solo desde 4.4 o superior | Un sitio en 4.5 con Syllabus puede pasar directo a 5.3. Los pasos de `db/upgrade.php` deben funcionar en ambos. | Verificado: `<MOODLE version="5.3" requires="4.4">` |
| Directorio `public/` | No | Sí (desde 5.1) | Plugin en `public/local/syllabus`. Nada de rutas físicas (ADR-001). | Verificado: estructura de `MOODLE_503_STABLE` |
| Oracle | Soportado | Retirado | Nombres de campo verificados contra palabras reservadas de Oracle por compatibilidad con 4.5 (se renombró `level` a `planlevel`). | Verificado: `lib/ddl/oracle_sql_generator.php` 4.5 |
| Longitud de nombres XMLDB | 53 (63 − prefijo 10) | Igual | Nombre más largo: `local_syllabus_subject_request` (30). | Verificado: `xmldb_table::NAME_MAX_LENGTH` |

## 2. APIs que usa el diseño

| API | 4.5 | 5.3 | Nota | Fuente |
| --- | --- | --- | --- | --- |
| Hooks: descubrimiento por `<componente>\hooks` con `discovery_agent` | Sí | Sí | Mismo mecanismo; Syllabus define dos hooks (contrato). | Verificado: `lib/classes/hook/manager.php` |
| `\core\hook\navigation\primary_extend` | Sí | Sí | Entrada en la navegación principal. | Verificado |
| Callback `render_navbar_output` | Sí | Sí | Accesos de cabecera (Equipo académico, Aprobaciones). Vigilar si se convierte en hook. | Verificado: `core_renderer::navbar_plugin_output()` 5.3 |
| Contenedor `\core\di` | Sí | Sí | Inyección de servicios y dobles en PHPUnit. | Verificado: `lib/classes/di.php` |
| `\core_external\external_api` | Sí | Sí | AJAX propio. | Verificado |
| `\core\router` | Existe | Existe | No se usa en el MVP (ADR-012). | Verificado: `lib/classes/router.php` |
| File API, `pluginfile`, Messaging, Task, Events, Privacy, Lock, DML | Sí | Sí | Sin cambios de firma conocidos que afecten al diseño. | Por verificar en CI |
| Bootstrap | 4.6.2 | 5.x con capa `bs4-compat` obsoleta desde 5.0 (retiro en 6.0, MDL-84465) | Ver alerta técnica 1. | Verificado: `theme/boost/thirdpartylibs.xml` 4.5; `theme_boost/bs4-compat` 5.3 |

## 3. Alertas técnicas

1. **Bootstrap 5 en una base 4.5.** `CLAUDE.md` pide «Bootstrap 5 (`data-bs-*`)», pero Moodle 4.5 trae Bootstrap 4.6.2, donde `data-bs-*` no funciona; en 5.x, `data-toggle` solo funciona por la capa obsoleta. **Propuesta (ADR-012):** usar componentes JS de Moodle (`core/modal_form`, `core/notification`) en lugar de atributos de Bootstrap y, donde haga falta uno, que el renderer pase el prefijo correcto según la rama. Clases CSS: usar las que existen en ambas versiones o las utilidades propias `sy-*` de la guía de diseño (D-041). **Resuelto:** Alejandro aprobó el ajuste (D-045) y la convención de `CLAUDE.md` quedó actualizada.
2. **Matriz de CI.** 4.5 con PHP 8.1 + PG 13 y 5.3 con PHP 8.4 + PG 17 y MariaDB 11.4 (memoria del proyecto, `docs/calidad/bateria-pruebas.md`). Las versiones mínimas de motor de 5.3 son más altas que las de 4.5: el sitio institucional debe actualizar la base antes de pasar a 5.3.
3. **Iconos.** La guía usa Font Awesome 6 `regular`; verificar en la fase 4 que el mapeo de iconos de Moodle (`\core\output\icon_system_fontawesome`) en 4.5 y 5.3 resuelve los mismos identificadores.

## 4. Pruebas de compatibilidad en la fase 4

Estado (esqueleto 0.1.0, 28 nov 2026): las tres primeras se cubren con la batería en las cuatro combinaciones de la matriz; la de actualización queda para la primera liberación con `db/upgrade.php`. La alerta técnica 3 (iconos) se verifica con `tests/output/home_test.php`, que resuelve los 15 iconos de la guía en el mapeo de Font Awesome de cada rama.

- Esqueleto del plugin (`version.php`, `db/install.xml` desde `xmldb/install.xml`, `db/access.php`, `lang/`) instalado en ambas ramas con la batería completa de moodle-plugin-ci.
- Prueba Behat de navegación (primary_extend y navbar) en 4.5 y 5.3.
- Prueba de despacho de hooks con un callback de prueba que simula a Virtualización.
- Prueba de actualización 4.5 → 5.3 de un sitio con datos ficticios (D-005).
