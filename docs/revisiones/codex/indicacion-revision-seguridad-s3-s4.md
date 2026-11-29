# Indicación para Codex · revisión de seguridad de S3 y S4

**Estado:** LISTA para pegar en Codex (S3 en `main` por el PR #34 y S4 por el PR #36, 29 nov 2026). Alejandro la pega tal como queda. La sección «Evidencia de CI» al final resume la batería porque Codex puede no abrir GitHub Actions.

---

Eres revisor independiente de seguridad del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. S1 y S2 ya los revisaste (informe `docs/revisiones/codex/2026-11-29-seguridad-s1-s2.md`, respondido en `respuesta-seguridad-s1-s2.md` y corregido en 0.2.1, commit `d882908`). Ahora revisa **solo lo nuevo desde `d882908` hasta `main` (`b1e21e5`)**: S3 (versión 0.3.0, PR #34) y S4 (versión 0.4.0, PR #36). Tienes que confirmar además que las correcciones de tu revisión anterior siguen intactas. Hay código, así que la regla de «no escribir código» no aplica a esta revisión. Aun así, aquí solo revisas: no cambies código. Para ver el alcance exacto usa `git diff d882908 b1e21e5 -- . ':!docs'`.

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`
2. `docs/diseno/capabilities.md` (§1 a §5)
3. `docs/diseno/adr/ADR-003-autorizacion-hibrida.md`
4. `docs/diseno/amenazas.md`
5. En `docs/requisitos/decisiones.md`: D-015, D-017, D-023, D-042, D-047, D-060, D-069, D-076 y D-077 (aprobadas). La alerta A4 está resuelta en D-077: los RAP los aprueba un órgano colegiado y la evidencia de esa aprobación queda fuera del plugin.
6. `docs/requisitos/historias/equ.md` (HU-EQU-01 a 04, 07, 09 a 12), `pro.md` (HU-PRO-09 a 12) y `gen.md` (HU-GEN-06 base y HU-GEN-11).

**Alcance de S3 (equipo académico):**
- `classes/local/assignment/assignment_service.php` (asignar, prorrogar, revocar, suplencia, vacancia, «Mi trabajo»).
- Páginas: `team.php`, `assignment_edit.php`, `assignment_action.php`, `mywork.php`; formularios `assignment_form.php` y `assignment_change_form.php`; `classes/output/team_table.php`.
- Eventos `assignment_created`, `assignment_updated` y `assignment_revoked` (`classes/event/assignment_*.php`, `db/events.php`).
- Notificaciones y tarea diaria: `classes/local/notification/dispatcher.php` y `assignment_notifier.php`, `classes/task/send_assignment_reminders.php`, `db/messages.php`, `db/tasks.php`.
- Permisos: acciones nuevas en `action.php` y `policy.php`.

**Alcance de S4 (inicio y programas):**
- `classes/local/referent/referent_service.php` (revisiones inmutables de referentes) y `rap_service.php` (borrador, aprobación, nueva revisión, correspondencias RAI-RAP).
- `classes/local/navigation/landing_resolver.php`, `classes/output/home.php`, `templates/home.mustache`, `unit.php`.
- Páginas `referents.php`, `referent_edit.php`, `rap.php`, `rap_edit.php`, `rap_action.php`, `rap_map.php`; formularios `referent_form.php`, `rap_form.php`, `rap_map_form.php`.
- Cambios al evaluador: `permission_service.php` (reglas `rolestates` y `unitwide`, suplente con `onbehalfof`), `policy.php`, `target.php` (`OUTCOME_REVISION`, `outcome_revision()`), `decision.php` (`history_details()`), acciones `referent_view` y `referent_edit`.
- `db/`: `install.xml` (38 tablas: `local_syllabus_referent_rev`; campos `sourcedoc` y `usermodified` en `outcome_link`), `upgrade.php` y `upgradelib.php` (`local_syllabus_add_referent_revisions()`), `version.php` (0.4.0).
- Privacidad: `classes/privacy/provider.php` (`outcome_link` y `referent_rev`).
- Pruebas: `tests/local/assignment/`, `tests/local/notification/`, `tests/task/`, `tests/local/referent/`, `tests/local/navigation/`, `tests/local/access/team_criteria_test.php`, `tests/upgradelib_test.php` y los `.feature` de Behat (`team`, `referents`, `navigation`, `home`, `units`).

**Puntos que merecen atención especial:**
- **Asignaciones (S3):** un usuario no puede asignarse a sí mismo ni usar fechas pasadas (D-076); quién puede asignar a quién según su rol y su unidad; prórroga y revocación con carrera entre dos operaciones simultáneas; fronteras de día en America/Bogota y vencimiento; el suplente solo actúa durante la ausencia (D-015) y la vacancia asume la decanatura (D-017).
- **IDOR en `assignment_edit.php`, `assignment_action.php` y `team.php`:** ids de asignación o de unidad ajenos, inexistentes o de otra unidad; misma denegación en todos los casos (motivo `notfound`).
- **Notificaciones (S3):** el destinatario se filtra con `permission_service`; los textos no filtran datos de una unidad a quien no la ve; la tarea diaria no duplica avisos ni se rompe con asignaciones eliminadas.
- **`rolestates` y `unitwide` (S4):** que `unitwide` en `REFERENT_VIEW` no amplíe la lectura a quien no tiene asignación vigente en la unidad, y que `rolestates` limite de verdad al colaborador de insumos a cartas vigentes o históricas (RN-EQU-18, CA-EQU-04.2); busca cualquier ruta que lo evada con un id forzado.
- **RAP y correspondencias (S4):** solo el responsable académico registra; un RAP en borrador no es seleccionable; la aprobación exige `sourcedoc`; las revisiones son inmutables y la nueva revisión arrastra las correspondencias sin duplicarlas ni perder la autoría (`usermodified`); concurrencia bajo `code_generator::with_lock`.
- **Suplencia en el historial (S4):** `onbehalfof` guarda a quién sustituye; revisa que no permita hacerse pasar por otro ni quede mal registrado tras el retorno (CA-EQU-09.4).
- **Entrada (`landing_resolver`):** que cada rol vea solo sus unidades y módulos, sin filtrar la existencia de unidades ajenas; el estado vacío no revela nada.
- **Campos solo de programa (D-042, D-047):** referentes y RAP no aplican a departamentos ni a programas de educación continua; comprueba que una petición forzada se rechace en el servidor.
- **Migración 0.4.0:** `local_syllabus_add_referent_revisions()` (idempotencia, claves e índices, datos existentes).
- **Corregidos desde tu revisión anterior:** confirma que el bloqueo común de escrituras, el límite de ofertas y el tratamiento de archivados siguen vigentes y que S3 y S4 no los evaden.

**Comprueba como mínimo:**
1. **Evaluador único.** Toda operación protegida pasa por `permission_service::require_access()` antes de escribir. Ninguna página, formulario, tarea u observador decide solo con `has_capability` (CA-GEN-01.10).
2. **Capability:** `doanything = false` en todo, salvo `managecatalogs` (D-070). Busca cualquier otro camino por el que un administrador del sitio o un `manager` obtenga autoridad académica (T-02, HU-EQU-14).
3. **Objetivo e ids:** el objetivo se carga siempre del servidor; un id inexistente o ajeno recibe la misma denegación que un acceso no autorizado; sin IDOR entre unidades, asignaturas, asignaciones o revisiones.
4. **Vigencias:** fronteras de día en America/Bogota, revocación, suplencia y vacancia, regla del colaborador de insumos (D-060) y unidad de tipo departamento o educación continua en acciones solo de programa.
5. **Historial:** solo de inserción; cada denegación queda registrada sin datos sensibles; el mensaje al usuario no revela el registro.
6. **Entradas:** `required_param` / `optional_param` con el `PARAM_*` correcto; `sesskey` en cada escritura; validación en servidor; salida escapada en Mustache y en strings con `{$a}`; SQL solo con marcadores.
7. **Rendimiento y abuso:** consultas por comprobación y dentro de bucles (`visible_units`, «Mi trabajo», tabla de equipo), y si hace falta caché por petición antes de las bandejas (S6).
8. **Privacidad:** el proveedor cubre los datos personales nuevos (asignaciones, `usermodified`, `referent_rev`); exportación y borrado respetan D-038 y D-071.
9. **Compatibilidad:** Moodle 4.5 y 5.3, PHP 8.1 a 8.4, plantillas sin atributos `data-bs-*` ni `data-toggle` fijos, nada que dependa de la ruta física del plugin.

**Entrega:**
- **Informe:** `docs/revisiones/codex/AAAA-MM-DD-seguridad-s3-s4.md`, con el formato de `AGENTS.md`: hallazgos numerados con severidad (bloqueante, mayor, menor), archivo y línea, escenario de explotación o de fallo, y recomendación.
- **Preguntas para Alejandro:** al final del informe.
- **Normativa:** si algo choca con la normativa colombiana de educación superior, márcalo como `ALERTA NORMATIVA`.

---

## Evidencia de CI (para quien no pueda abrir GitHub Actions)

| Entrega | PR | Código en `main` | Batería (4.5 y 5.3; PostgreSQL y MariaDB) |
| --- | --- | --- | --- |
| S3 · 0.3.0 | #34 | `33ed183` | verde en las 4 combinaciones; 183 PHPUnit y 24 Behat en 4.5 |
| S4 · 0.4.0 | #36 | `b1e21e5` | verde en las 4 combinaciones (4.5 PHP 8.1 pgsql, 4.5 PHP 8.3 mariadb, 5.3 PHP 8.3 pgsql, 5.3 PHP 8.4 mariadb) |

Cada combinación ejecuta la batería completa: phplint, phpmd, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit y Behat.

**Local (Moodle 4.5, PHP 8.3, PostgreSQL 16, tras S4):** 221 pruebas PHPUnit con 1823 aserciones, 33 escenarios Behat y phpcs de Moodle sin avisos.

**Pendientes conocidos que no son hallazgos nuevos:** rendimiento de `visible_units` e `is_item_in_use` y de la lista de unidades (se aborda en S6); avisos N1 a N8 y N10 completos y asignación de revisores (S10); criterios sin prueba listados en `docs/hoja-de-ruta.md`.
