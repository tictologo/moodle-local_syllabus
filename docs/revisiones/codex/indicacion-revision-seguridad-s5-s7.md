# Indicación para Codex · revisión de seguridad y concurrencia de S5, S6 y S7

**Estado:** LISTA para pegar en Codex cuando el PR #42 (S7) esté fusionado en `main`. Si se pega antes, Codex revisa la rama `claude/project-thread-58ao8n` en lugar de `main`. Alejandro la pega tal como queda. La sección «Evidencia de CI» al final resume la batería porque Codex puede no abrir GitHub Actions.

---

Eres revisor independiente de seguridad del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. Ya revisaste S1 a S4: los informes son `docs/revisiones/codex/2026-11-29-seguridad-s1-s2.md` y `2026-11-29-seguridad-s3-s4.md`, con sus respuestas, y las correcciones están en 0.4.1, commit `4df849b`, PR #39. Ahora revisa **solo lo nuevo desde `4df849b` hasta `main`**, que abarca tres sesiones:

| Sesión | Versión | PR | Commit |
| --- | --- | --- | --- |
| S5 · Planes y asignaturas | 0.5.0 | #40 | `f7c7a5f` |
| S6 · Aprobaciones | 0.6.0 | #41 | `693e262` |
| S7 · Carta: edición | 0.7.0 | #42 | — |

Confirma además que tus correcciones anteriores siguen intactas.

Tus instrucciones prohíben escribir código, pero esa regla no aplica a esta revisión porque ya hay código. Aun así, aquí solo revisas: no cambies código.

Para ver el alcance exacto: `git diff 4df849b main -- . ':!docs'`. Si S7 aún no está fusionada, usa `git diff 4df849b origin/claude/project-thread-58ao8n -- . ':!docs'`.

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`.
2. `docs/diseno/capabilities.md` (§1 a §5).
3. Los ADR:
   - `docs/diseno/adr/ADR-003-autorizacion-hibrida.md`
   - `docs/diseno/adr/ADR-005-flujo-de-aprobacion.md`
4. `docs/diseno/amenazas.md`.
5. Las decisiones de `docs/requisitos/decisiones.md`:
   - Aprobadas: D-011, D-016, D-020, D-021, D-025, D-040, D-042, D-047, D-049, D-050, D-058, D-078 y D-079.
   - Propuesta de S7, que también se revisa: D-080.
6. Las historias de `docs/requisitos/historias/`:
   - `pla.md`: HU-PLA-01, 02, 05 a 07, 09, 15 y 16.
   - `apr.md`: HU-APR-01 a 07 y 09 a 12.
   - `car.md`: HU-CAR-01 a 06, 16 y 17.
   - `eva.md`: HU-EVA-01 a 03.

**Alcance de S5 (planes y asignaturas):**
- Servicios:
  - `classes/local/subject/subject_service.php`
  - `classes/local/subject/dedication.php`, el validador de 48 h por crédito (D-021).
  - `classes/local/plan/plan_service.php`
  - `classes/local/plan/participation_service.php`
- Páginas: `plans.php`, `plan.php`, `plan_edit.php`, `subjects.php`, `subject_edit.php` y `subject_action.php`, con sus formularios.

**Alcance de S6 (aprobaciones):**
- El motor común `classes/local/workflow/`:
  - `decision_service`: remitir, retirar, devolver y aprobar.
  - `hasher`: huella SHA-256 canónica.
  - `workflow_target` y `plan_revision_target`.
  - `file_access`: el acta en PDF, que se sirve por `pluginfile` en `lib.php`.
- Páginas: `approvals.php` y `decision.php`.
- `plan_service::verify`.
- Eventos `plan_revision_*` y `approval_with_warnings`.
- `approval_notifier`.

**Alcance de S7 (edición de la carta):**
- Servicios de `classes/local/syllabus/`:
  - `syllabus_service`: crear, guardar apartados, identificación, contenido canónico.
  - `item_service`: componentes, relaciones, árbol temático, RAI y RAP por referencia, bibliografía.
  - `validator`.
- Páginas:
  - `syllabus.php`, `syllabus_section.php`, `syllabus_item.php`, `syllabus_source.php` y `syllabus_action.php`.
  - Los formularios `classes/form/syllabus_*`.
  - `classes/output/syllabus_view.php`.
- Permisos: la acción `syllabus_create` y los cambios de `policy.php` y `target.php`. Ahora la carta de una asignatura o unidad archivada se carga como `archived`.
- Catálogos: `competencetype`, más el código estable y el respaldo obligatorio de estrategias y tipologías.
- Datos: el evento `syllabus_revision_created`, `db/upgrade.php` 2026112910 y `install.xml`.

**Puntos que merecen atención especial:**
- **Concurrencia (foco de esta revisión):** todas las escrituras pasan por el bloqueo global `code_generator::with_lock`, que no es reentrante.
  - Busca llamadas anidadas.
  - Busca escrituras fuera del bloqueo.
  - Busca carreras entre dos decisiones sobre la misma revisión (HU-APR-10): huella y `lockversion` vista.
  - Busca carreras entre editar la carta y cambiar la asignatura: créditos y horas, archivo.
  - Revisa el reordenamiento y el movimiento de temáticas, con ciclos y profundidad 6.
- **Motor de decisiones:**
  - La autoridad se evalúa en el instante y bajo transacción.
  - El acta solo se acepta en PDF real: extensión, MIME y firma `%PDF-`.
  - Cada advertencia exige su acuse, y la autoaprobación su confirmación.
  - Las decisiones solo se insertan, nunca se actualizan ni se borran (CA-APR-11.4).
  - Mientras una revisión está pendiente, el plan no cambia.
  - Un fallo de notificación no deshace la decisión.
- **Descarga del acta:** `pluginfile` exige el permiso efectivo de lectura del plan y registra la denegación. Busca un IDOR por `itemid` o por `contextid`.
- **IDOR en la carta:**
  - Todo id que entra (revid, itemid, relid, sourceid, topicid, outcomerevid, catalogitemid y los destinos de los vínculos) se carga en el servidor y debe pertenecer a la misma revisión.
  - Un id ajeno o inexistente recibe la misma denegación.
  - Revisa especialmente `item_service::set_links` y `link_source`, y `syllabus_action.php` con `do=unlink`.
- **Lista blanca de campos:** `save_section` ignora los campos de identidad (créditos, horas); el desglose sincrónico y asincrónico solo existe en asignaturas virtuales. Comprueba que una petición forzada no los cambie.
- **RAI y RAP:**
  - Solo se seleccionan RAI verificados y RAP aprobados del programa propietario, nunca de otra unidad ni en borrador.
  - En departamentos y programas de educación continua no hay RAP (D-042, D-047).
  - Una estrategia nunca se vincula a un RAP (D-040).
- **Roles de la carta:**
  - El colaborador de cartas solo actúa dentro de las fechas de su asignación (CA-CAR-03.6).
  - El colaborador de insumos lee solo revisiones vigentes o históricas.
  - El principal no edita durante una suplencia (D-078).
  - El gestor curricular solo lee.
- **Entradas y salida:**
  - Textos con límite (`MAX_TEXT`).
  - URL de la bibliografía con `PARAM_URL` o una validación equivalente.
  - Escape en `syllabus_view` y en los strings con `{$a}`.
  - `sesskey` en cada escritura, también en los enlaces de subir, bajar y retirar.
- **Migración 2026112910:** debe ser idempotente y tener sus `field_exists`.

**Comprueba como mínimo:**
1. **Evaluador único.** Toda operación protegida pasa por `permission_service::require_access()` antes de escribir. Ninguna página, formulario, tarea u observador decide solo con `has_capability` (CA-GEN-01.10).
2. **Capability.** `doanything = false` en todo, salvo `managecatalogs` (D-070). Busca cualquier otro camino por el que un administrador del sitio o un `manager` obtenga autoridad académica.
3. **Objetivo e ids.** El objetivo se carga siempre del servidor. Un id inexistente o ajeno recibe la misma denegación, con el motivo `notfound`. No hay IDOR entre unidades, asignaturas, planes, revisiones, decisiones, archivos ni componentes.
4. **Estados.**
   - Un plan en transición o histórico no se aprueba (D-020).
   - Solo la revisión en borrador se edita (CA-CAR-17.2).
   - Lo archivado solo se lee.
5. **Historial.**
   - Solo admite inserciones.
   - Cada denegación queda registrada sin datos sensibles.
   - El mensaje al usuario no revela el registro.
6. **Entradas.**
   - `required_param` y `optional_param` con el `PARAM_*` correcto.
   - Validación en el servidor.
   - SQL solo con marcadores.
7. **Rendimiento y abuso.**
   - Revisa las consultas por comprobación, las consultas dentro de bucles y el N+1. Ya se sabe que hay uno en el historial de decisiones de `plan.php` y otro en la bandeja, con una verificación por unidad.
   - Revisa los límites de componentes por tipo (`MAX_PER_KIND`) y el tamaño del validador.
8. **Privacidad.** El proveedor debe cubrir los datos personales nuevos: autor de decisiones y del acta, `usermodified` de componentes y de revisiones de carta. La exportación y el borrado deben respetar D-038 y D-071.
9. **Compatibilidad.**
   - Moodle 4.5 y 5.3, PHP 8.1 a 8.4.
   - Sin atributos `data-bs-*` ni `data-toggle` fijos.
   - Sin clases `mr-*` o `ml-*` fijas: se usa `bootstrap::margin_end()`.
   - Nada que dependa de la ruta física del plugin.

**Entrega:**
- **Informe:** `docs/revisiones/codex/AAAA-MM-DD-seguridad-s5-s7.md`, con el formato de `AGENTS.md`. Numera los hallazgos y da para cada uno:
  - la severidad (bloqueante, mayor o menor);
  - el archivo y la línea;
  - el escenario de explotación o de fallo;
  - la recomendación.
- **Preguntas para Alejandro:** van al final del informe.
- **Normativa:** marca como `ALERTA NORMATIVA` todo lo que choque con la normativa colombiana de educación superior: Ley 30/1992, Ley 1188/2008, Decreto 1075/2015 modificado por el 1330/2019, y guías del MEN.

---

## Evidencia de CI (para quien no pueda abrir GitHub Actions)

| Entrega | PR | Código | Batería (4.5 y 5.3; PostgreSQL y MariaDB) |
| --- | --- | --- | --- |
| S5 · 0.5.0 | #40 | `f7c7a5f` | Verde en las 4 combinaciones. |
| S6 · 0.6.0 | #41 | `693e262` | Verde en las 4 combinaciones: 4.5 con PHP 8.1 y pgsql, 4.5 con PHP 8.3 y mariadb, 5.3 con PHP 8.3 y pgsql, 5.3 con PHP 8.4 y mariadb. |
| S7 · 0.7.0 | #42 | (completar al fusionar) | (completar con el resultado de la CI del PR #42) |

Cada combinación ejecuta la batería completa: phplint, phpmd, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit y Behat.

**Resultados locales tras S7** (Moodle 4.5, PHP 8.3, PostgreSQL 16):
- 371 pruebas PHPUnit.
- 43 escenarios Behat con Chrome.
- phpcs `moodle-extra` sin avisos.

**Pendientes conocidos que no son hallazgos nuevos:**
- De S6, sin corregir:
  - el N+1 del historial de decisiones de `plan.php`;
  - la doble evaluación en `plan_service::verify`;
  - `maxbytes` del acta sin validar en el servidor;
  - el rollback ante un fallo de `transition()`, sin prueba.
- Para S8: la remisión y la aprobación de la carta, la fotografía al aprobar, la comparación de revisiones, las revisiones nuevas y las correcciones formales.
- Los criterios sin prueba listados en `docs/hoja-de-ruta.md`.
