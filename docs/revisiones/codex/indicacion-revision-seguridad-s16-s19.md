# Indicación para Codex · revisión de seguridad y rendimiento de S16 a S19 (1.0.0)

**Estado:** LISTA para pegar en Codex. Cierre de la versión 1.0.0 (2 dic 2026): revisión posterior a la liberación, antes de la instalación en producción de enero. S15 ya la revisó Codex antes de fusionar (`2026-12-01-seguridad-s15.md`). Alejandro la pega tal como queda.

---

Eres revisor independiente de seguridad y rendimiento del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. Ya revisaste S15 (`docs/revisiones/codex/2026-12-01-seguridad-s15.md`; respuesta en `respuesta-seguridad-s15.md`). Ahora revisa **lo nuevo de S16 a S19**, que llevó el plugin a la versión **1.0.0** (2026120109, estable), etiqueta `v1.0.0` en `main` (commit 91dfc1a).

Aquí solo revisas: no cambies código.

**Alcance exacto** (sin documentación):
- S16: `git diff 750f9bb 87dc0d9 -- . ':!docs'` (requisitos del plan, solicitud de asignatura nueva, comparación y duplicado de cartas).
- S17 a S19: `git diff bf00d50 91dfc1a -- . ':!docs'` (bandejas y lotes; indicadores, unidades y alertas; preparación para producción).

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`.
2. `docs/diseno/notas-bd-produccion.md` (en especial §3, revisión de S19: BD-04, BD-12 a BD-14 y las mediciones).
3. `docs/diseno/capabilities.md`.
4. Las decisiones D-093, D-095, D-096, D-097 y D-098 de `docs/requisitos/decisiones.md`.
5. Las historias HU-PLA-08, HU-PLA-10, HU-CAR-13, HU-CAR-14 (S16), HU-APR-08, HU-SOL-05, HU-PRO-13 (S17), HU-PRO-14, HU-PRO-15, HU-SEG-09, HU-SEG-13 (S18).

**Puntos que merecen atención especial:**
- **Caché de petición `displayaccess` (BD-04, D-098 b):** `permission_service::check_for_display()`, `remembered()` y `forget_display()`, y `db/caches.php`. La regla es que solo decide qué botones y filas muestra una página; `check()` y `require_access()` nunca la leen. Busca cualquier ruta en la que una operación (escritura, descarga, decisión o API) llegue a usar la evaluación para mostrar, o una página que muestre una acción o un dato que la evaluación de la operación negaría. ¿Hay alguna escritura de asignaciones, suplencias, colaboración de insumos o entregas que no vacíe la caché en la misma petición? ¿Qué ve una página después de suspender a un usuario en la misma petición?
- **Lotes (S17):** `decision_service::batch_preview`, `batch_labels` y la aprobación agrupada (hasta 50 registros): permiso por registro, estado y versión (`lockversion`) evaluados de nuevo al ejecutar, un registro ajeno o cambiado no se aprueba, rúbrica en suficiente (D-095 a). Solicitud agrupada: `admissionseq` por ítem y sin excepción manual.
- **Lectura del gestor curricular de solicitudes de cualquier unidad (D-095 b):** solo lectura; ninguna acción ni descarga de paquetes.
- **Duplicado y comparación de cartas (S16):** `syllabus_service::copy_sources` y `syllabus_compare.php`: ¿se puede copiar o comparar una carta de otra unidad o una revisión no visible cambiando ids?
- **Vínculo de la unidad con categorías Moodle (S18, `unit_category.php`):** no concede permisos en Moodle; ids de categoría validados; ¿se filtran nombres de categorías ocultas?
- **Indicadores (`indicators.php`) y alertas del registro calificado** (`send_registration_alerts`): ámbito de lo que cuenta cada persona y destinatarios de los avisos.
- **Rendimiento:** consultas por fila en bandejas y listas (`request_inbox` hasta 200 filas, `batch_preview` hasta 50, `home`, `indicators`), el envío a CREA (`checklist::evaluate_with_deliveries` y `package_builder` con las entregas recibidas, H8 de Codex S11-S12) y las lecturas de contexto por proyecto (2 lecturas y un hook por proyecto). Contrasta con las mediciones de §3.
- **Actualización desde 0.9.0:** el paso «Upgrade from 0.9.0 with the pilot» de `.github/workflows/moodle-plugin-ci.yml` y la guarda de `cli/seed_pilot.php`, que ahora lee `$CFG->config_php_settings` (D-098 f): ¿puede abrirse en un sitio de producción sin la línea en `config.php`?

**Comprueba como mínimo:** evaluador único antes de escribir, ids cargados del servidor, misma denegación para ajeno e inexistente, `sesskey` y `require_login` en cada página nueva, SQL con marcadores, salidas escapadas en las plantillas nuevas, privacidad de los datos nuevos (lotes, vínculos de categoría, alertas) y compatibilidad 4.5 y 5.3 (PHP 8.1 a 8.4, `public/` en 5.1+).

**Entrega:** `docs/revisiones/codex/AAAA-MM-DD-seguridad-s16-s19.md`, con el formato de `AGENTS.md`: hallazgos numerados con severidad (bloqueante, mayor o menor), archivo y línea, escenario y recomendación; preguntas para Alejandro al final; `ALERTA NORMATIVA` para lo que choque con la normativa colombiana de educación superior.

---

## Evidencia (para quien no pueda abrir GitHub Actions)

Batería moodle-plugin-ci en verde en las cuatro combinaciones (4.5 con PHP 8.1 y PostgreSQL, 4.5 con PHP 8.3 y MariaDB, 5.3 con PHP 8.3 y PostgreSQL, 5.3 con PHP 8.4 y MariaDB) en el commit 7d43422 del PR #74, incluida la actualización real desde 0.9.0 con el piloto. Local en 4.5 (PostgreSQL 16): PHPUnit 598 pruebas en verde, Behat sin JavaScript 74 escenarios en verde, phpcs `moodle-extra` sin avisos.
