# Indicación para Codex · revisión de seguridad de S1 y S2

**Estado:** LISTA para pegar en Codex (S2 cerrada en el PR #31, 29 nov 2026). Alejandro la pega tal como queda. La sección «Evidencia de CI» al final resume la batería porque Codex puede no abrir GitHub Actions.

---

Eres revisor independiente de seguridad del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. S1 ya está en `main` (PR #26) con las correcciones de tu primera revisión (PR #30, informe `docs/revisiones/codex/2026-11-29-seguridad-s1.md`); S2 está en la rama `claude/project-thread-lc9sj6` (PR #31). Hay código, así que la regla de «no escribir código» no aplica a esta revisión. Aun así, aquí solo revisas: no cambies código.

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`
2. `docs/diseno/capabilities.md` (§1 a §5)
3. `docs/diseno/adr/ADR-003-autorizacion-hibrida.md`
4. `docs/diseno/amenazas.md`
5. En `docs/requisitos/decisiones.md`: D-015, D-017, D-023, D-029, D-042, D-047, D-055, D-060, D-069, D-070, D-071 (decidida) y las propuestas D-072 y D-073.
6. `docs/requisitos/historias/pro.md`: HU-PRO-01 a 08 y HU-PRO-16.

**Alcance de S1 (permiso efectivo, historial y reloj):**
- `classes/local/access/`: `permission_service`, `policy`, `target`, `decision`, `validity_calculator`, `action` y `access_denied_exception`.
- `classes/local/history/recorder.php`
- `classes/local/time/institutional_clock.php`
- `classes/admin/setting_numberlist.php`, `settings.php`, `index.php` y `db/access.php`
- Las pruebas de `tests/local/` y `tests/generator/lib.php`

**Correcciones de S1 que debes confirmar (PR #30):** migración de `managecatalogs` (`db/upgrade.php`, `db/upgradelib.php`), exportación minimizada de denegaciones (`classes/privacy/provider.php`), `permission_service::require_access_by_id()` con el motivo `notfound`, y `policy::TARGETS` con el motivo `target`.

**Alcance de S2 (catálogos y unidades):**
- Servicios: `classes/local/catalog/catalog_service.php` y `defaults.php`; `classes/local/unit/unit_service.php`, `code_generator.php` y `registration.php`; `classes/local/validation_exception.php`.
- Permisos nuevos: acciones `unit_create`, `unit_reactivate`, `unit_view` y `unit_code_assign` en `action.php` y `policy.php` (reglas y `TARGETS`); estados `active` y `archived` y `target::new_unit()` en `target.php`; capability `local/syllabus:setunitcode` en `db/access.php`.
- Páginas: `units.php`, `unit.php`, `unit_edit.php`, `unit_action.php`, `registration_edit.php`, `catalogs.php`, `catalog_edit.php`, `catalog_verify.php`; `classes/output/page.php` y `home.php`; `templates/home.mustache`.
- Formularios: `classes/form/unit_form.php`, `registration_form.php`, `catalog_item_form.php`, `note_form.php`.
- Eventos: `classes/event/unit_base.php` y `unit_created`, `unit_updated`, `unit_archived`, `unit_reactivated`, `unit_deleted`.
- `db/`: `install.xml` (37 tablas; campos de verificación, registro calificado, `retired_code`), `install.php`, `upgrade.php` (paso 2026112902), `version.php` (0.2.0).
- Privacidad: `classes/privacy/provider.php` (`verifiedby` en `catalog_item` y `outcome_rev`).
- Pruebas: `tests/local/catalog/`, `tests/local/unit/`, `tests/fixtures/busy_lock_factory.php`, `tests/generator/lib.php`, `tests/behat/units.feature`, `catalogs.feature`, `registration.feature` y `behat_local_syllabus.php`. S2 no añade servicios externos, `pluginfile`, tareas ni observadores.

**Puntos de S2 que merecen atención especial:**
- Separación carga y verificación (D-023): quien cargó o corrigió un elemento no lo verifica, ni con ambos roles; sin documento de origen no se verifica.
- Selectores: un elemento sin verificar o archivado no se acepta en el servidor aunque se fuerce su id en la petición; solo se conservan los que la unidad ya referenciaba.
- Códigos de unidad: carrera entre dos creaciones simultáneas (bloqueo `code-unit` más índice único), formato del código manual y no reutilización de códigos archivados o retirados.
- Campos solo de programa (D-042, D-047): una petición que fuerce SNIES, oferta o registro calificado en un departamento o un programa de educación continua.
- Borrado de unidades: las dependencias que lo impiden y lo que queda en el historial.
- `catalog_verify.php` y `catalog_edit.php` construyen el objetivo con el id recibido (el tipo `catalog_item` o `outcome_rev` no tiene cargador en `require_access_by_id`); comprueba si un id inexistente debería registrarse también con el motivo `notfound`.

**Comprueba como mínimo:**
1. **Evaluador único.** Toda operación protegida pasa por `permission_service::require_access()` antes de escribir. Ninguna página, formulario, servicio externo, `pluginfile`, tarea u observador decide solo con `has_capability` (CA-GEN-01.10).
2. **Comprobación de capability:** debe usar `doanything = false` en todo, salvo `managecatalogs` (D-070). Busca cualquier otro camino por el que un administrador del sitio o un `manager` obtenga autoridad académica (T-02, HU-EQU-14).
3. **Objetivo e ids:**
   - el objetivo se carga siempre del servidor;
   - un id inexistente o ajeno recibe la misma denegación que un acceso no autorizado;
   - no hay IDOR entre unidades, asignaturas o entregas.
4. **Vigencias:**
   - fronteras de día en America/Bogota y revocación;
   - suplencia (D-015) y vacancia (D-017);
   - regla del colaborador de insumos (D-060);
   - unidad de tipo departamento o educación continua en acciones solo de programa (D-042).
5. **Historial:**
   - es solo de inserción;
   - cada denegación queda registrada sin datos sensibles;
   - el mensaje al usuario no revela el registro.
6. **Entradas:**
   - `required_param` / `optional_param` con el tipo `PARAM_*` correcto;
   - `sesskey` en cada escritura;
   - formularios con validación en servidor;
   - salida escapada en Mustache y en strings con `{$a}`;
   - SQL solo con marcadores.
7. **Rendimiento y abuso:** consultas por comprobación, consultas dentro de bucles y si hace falta caché por petición antes de las bandejas (S6).
8. **Privacidad:** el proveedor de privacidad cubre los datos personales nuevos de S2 (D-038).
9. **Compatibilidad:** Moodle 4.5 y 5.3, PHP 8.1 a 8.4, y nada que dependa de la ruta física del plugin.

**Entrega:**
- **Informe:** `docs/revisiones/codex/AAAA-MM-DD-seguridad-s1-s2.md`, con el formato de `AGENTS.md`: hallazgos numerados con severidad (bloqueante, mayor, menor), archivo y línea, escenario de explotación o de fallo, y recomendación.
- **Preguntas para Alejandro:** al final del informe.
- **Normativa:** si algo choca con la normativa colombiana de educación superior, márcalo como `ALERTA NORMATIVA`.

---

## Evidencia de CI (para quien no pueda abrir GitHub Actions)

**Pull request de S2:** https://github.com/tictologo/moodle-local_syllabus/pull/31, sin fusionar.
**Código revisado:** rama `claude/project-thread-lc9sj6`, SHA `5a537a9841c8dea3fbc5bbffe0173eb5776c1008`. Los commits posteriores solo tocan `docs/`.
**Corrida:** https://github.com/tictologo/moodle-local_syllabus/actions/runs/46213314044

| Combinación | Resultado | Pruebas |
| --- | --- | --- |
| Moodle 4.5 · PHP 8.1 · PostgreSQL | verde | PHPUnit 150, Behat 18 escenarios |
| Moodle 4.5 · PHP 8.3 · MariaDB | verde | PHPUnit 150, Behat 18 escenarios |
| Moodle 5.3 · PHP 8.3 · PostgreSQL | verde | PHPUnit 150, Behat 18 escenarios |
| Moodle 5.3 · PHP 8.4 · MariaDB | verde | PHPUnit 150, Behat 18 escenarios |

Cada combinación ejecuta la batería completa: phplint, phpmd, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit y Behat. La corrida anterior falló en `phpdoc` por un tipo de `@param` en `validation_exception`; ya está corregido.

**Local (Moodle 4.5.16, PHP 8.3, PostgreSQL 16):** 150 pruebas PHPUnit con 1354 aserciones, 18 escenarios Behat con 198 pasos, phpcs y PHPDoc sin avisos. Actualización real 0.1.1 a 0.2.0 correcta: `check_database_schema` sin diferencias y `managecatalogs` retirada del rol `manager`.

## Hallazgos de la revisión de calidad ya corregidos (compáralos con los tuyos)

- SNIES: se comprueba de nuevo bajo el bloqueo al crear y al cambiarlo, porque su índice no es único.
- Verificación de catálogos: la decisión valida el contenido que el gestor revisó (`content_token`). Quien cargó o corrigió un elemento no lo verifica, tampoco si lo corrigió otra persona después.
- CA-PRO-03.2: prueba de concurrencia con una fábrica de bloqueos que espera (`tests/fixtures/waiting_lock_factory.php`).
- Borrado de unidades: las dependencias se comprueban dentro de la transacción.
- Las páginas de catálogo ya no capturan errores de base de datos.

**Decisiones de diseño que aún no aprobó Alejandro:** D-072 (capability `setunitcode`) y D-073 (solo la modalidad virtual sin lugar físico), con las alertas normativas A11 a A14 en `docs/requisitos/cotejo-normativo-fase2.md`.

**Pendientes conocidos que no son hallazgos nuevos:** rendimiento de `visible_units` e `is_item_in_use` (se aborda en S6); si la sede administrativa debe distinguirse de otros lugares del catálogo; si las denegaciones deben verse en el historial de la unidad (ADR-010); `catalog_edit.php` y `catalog_verify.php` construyen el objetivo con el id recibido, porque `catalog_item` y `outcome_rev` no tienen cargador en `require_access_by_id`.
