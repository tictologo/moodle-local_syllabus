# Indicación para Codex · revisión de contrato y seguridad de S15

**Estado:** LISTA para pegar en Codex. La sesión toca permisos de la API y la descarga de archivos, así que se revisa antes de fusionar (protocolo de revisión externa). Si el PR de S15 aún no está fusionado, Codex revisa la rama `claude/project-thread-a8yur8`. Alejandro la pega tal como queda.

---

Eres revisor independiente de seguridad del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. Ya revisaste S11 y S12 (`docs/revisiones/codex/2026-11-30-seguridad-s11-s12.md`); la respuesta, con lo resuelto en S15, está en `respuesta-seguridad-s11-s12.md`. Ahora revisa **solo lo nuevo de S15 · Contrato con Virtualización 1.3** (0.9.3, 2026120106).

Aquí solo revisas: no cambies código.

Alcance exacto: `git diff origin/main...origin/claude/project-thread-a8yur8 -- . ':!docs'` (la rama ya trae S16 de main; si S15 ya está fusionada, revisa su commit en main).

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`.
2. `docs/diseno/contrato-virtualizacion.md` (versión 1.3.0: «Quién lee por la API», «Lecturas de contexto», «Conciliación incremental», «Archivos fijados», §5.4 y §6).
3. `docs/diseno/capabilities.md` (`adoptpackage`, `readadmitted`, `viewall`).
4. Las decisiones D-052, D-054, D-083, D-090, D-091 y D-092 (decididas) de `docs/requisitos/decisiones.md`.
5. HU-SEG-07 y HU-SEG-08 en `docs/requisitos/historias/seg.md`.

**Alcance:**
- Permiso de la API sin lectura global: `permission_service::check_assigned()`, `api\access::require_item()` y el nuevo `api\access::require_context()` (hook por proyecto de cualquier ítem admitido de la asignatura o de la revisión).
- Cursor de admisión: `request_item.admissionseq`, `reception::admit()`, `api\request::get_admissions()`, `request_summary::admissioncursor` y la migración 2026120106 (numeración de las admisiones anteriores).
- Archivos fijados: esquema 2 del paquete (`delivery_service::pinned()`, `package()`), `api\package::get_file()`, `file_url()` y la rama `package` de `local_syllabus_pluginfile()` en `lib.php`.
- Adopción: `local\request\adoption`, `package_builder::store()/build()` con `basis`, `api\package::adopt()`, `simulated_provider::adopt()` (resuelve solo las novedades bloqueantes que la adopción atiende, D-092 b), `tracking_action.php`, `tracking_project.php` y `tracking_simulate_form.php`.
- Lecturas de contexto: `api\subject::get()`, `api\syllabus::get_revision()` y sus DTO.

**Puntos que merecen atención especial:**
- **IDOR en `get_file` y en `pluginfile`:** el archivo debe estar en el manifiesto de esa versión de ese ítem; un ítem, versión, área, id, ruta o nombre ajeno recibe la denegación genérica. ¿Se puede leer un archivo de otra entrega cambiando el `itemid` de la ruta? ¿Y la huella: qué pasa si el archivo se reemplaza con el mismo nombre?
- **Hook por proyecto en las lecturas de contexto:** ¿basta con el proyecto de un ítem admitido de la asignatura para leer su ficha (planes que la toman) y una revisión que algún paquete fijó? ¿Se filtra información de otra unidad?
- **Adopción:** `doanything = false`; cuenta activa antes de leer nada del ítem; ítem admitido; revisión aprobada de la misma asignatura; entrega aprobada de esa asignatura y revisión; motivo; bloqueo y transacción comunes; nada se escribe si algo falla; las versiones anteriores no cambian. ¿Puede un operador con solo `simulatetracking` adoptar?
- **Cursor:** monotonía bajo el bloqueo común (dos admisiones simultáneas), y huecos o duplicados tras la migración.
- **Historial:** cada denegación y cada descarga del paquete quedan registradas, sin contenido.

**Comprueba como mínimo:** evaluador único antes de escribir, ids cargados del servidor, misma denegación para ajeno e inexistente, SQL con marcadores, consultas en bucles (manifiesto de imágenes, `require_context` con muchos ítems), privacidad de los datos nuevos (autor de la adopción) y compatibilidad 4.5 y 5.3 (PHP 8.1 a 8.4).

**Entrega:** `docs/revisiones/codex/AAAA-MM-DD-seguridad-s15.md`, con el formato de `AGENTS.md`: hallazgos numerados con severidad (bloqueante, mayor o menor), archivo y línea, escenario y recomendación; preguntas para Alejandro al final; `ALERTA NORMATIVA` para lo que choque con la normativa colombiana de educación superior.

---

## Evidencia (para quien no pueda abrir GitHub Actions)

**Resultados locales de S15** (Moodle 4.5, PHP 8.3, PostgreSQL 16): 516 pruebas PHPUnit del plugin en verde, 66 escenarios Behat del plugin con Chrome en verde (incluida la adopción simulada) y phpcs `moodle-extra` sin avisos en los archivos cambiados. La batería completa quedó en verde en las cuatro combinaciones (4.5 y 5.3) en el commit 52abeaf del PR #66.
