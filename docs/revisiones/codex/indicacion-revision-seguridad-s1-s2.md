# Indicación para Codex · revisión de seguridad de S1 y S2

**Estado:** borrador preparado al cerrar S1 (29 nov 2026). La sesión S2 lo completa con sus archivos y lo entrega a Alejandro al cerrar (D-070, hoja de ruta). Alejandro lo pega en Codex tal como queda.

---

Eres revisor independiente de seguridad del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. Las sesiones S1 y S2 ya tienen código en `main`, así que la regla de «no escribir código» no aplica a esta revisión. Aun así, aquí solo revisas: no cambies código.

**Lee primero, en este orden:**
1. `docs/contexto-proyecto.md`
2. `docs/diseno/capabilities.md` (§1 a §5)
3. `docs/diseno/adr/ADR-003-autorizacion-hibrida.md`
4. `docs/diseno/amenazas.md`
5. En `docs/requisitos/decisiones.md`: D-015, D-017, D-023, D-029, D-042, D-060 y D-070.

**Alcance de S1 (permiso efectivo, historial y reloj):**
- `classes/local/access/`: `permission_service`, `policy`, `target`, `decision`, `validity_calculator`, `action` y `access_denied_exception`.
- `classes/local/history/recorder.php`
- `classes/local/time/institutional_clock.php`
- `classes/admin/setting_numberlist.php`, `settings.php`, `index.php` y `db/access.php`
- Las pruebas de `tests/local/` y `tests/generator/lib.php`

**Alcance de S2 (catálogos y unidades):** *[S2 completa esta lista con sus clases, formularios, páginas, servicios externos, `db/` y pruebas]*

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
