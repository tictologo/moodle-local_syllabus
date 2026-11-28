# ADR-012 · Interfaz con páginas clásicas, Mustache y módulos AMD

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Guía de diseño v0.4 (D-041) y prototipo v13. Verificado en el código fuente: Moodle 4.5 trae Bootstrap 4.6.2; Moodle 5.0+ usa Bootstrap 5 y mantiene una capa `theme_boost/bs4-compat` marcada como obsoleta desde 5.0, con retiro previsto en 6.0 (MDL-84465). Los atributos `data-bs-*` no funcionan en 4.5 y `data-toggle` solo funciona en 5.x por la capa obsoleta.

## Decisión

- Páginas PHP clásicas por módulo (`index.php`, `unit.php`, `plan.php`, `syllabus.php`, `delivery.php`, `request.php`, `team.php`, `approvals.php`, `tracking.php`), con `$PAGE->set_context(context_system::instance())`.
- Plantillas Mustache y módulos AMD; formularios con `moodleform` y, en ventanas modales, `\core_form\dynamic_form`.
- Componentes interactivos con los módulos de Moodle (`core/modal_form`, `core/notification`, `core/ajax`), no con atributos de Bootstrap. Si hace falta un atributo de Bootstrap, el renderer pasa a la plantilla el prefijo correcto según la rama (`data-` en 4.5, `data-bs-` en 5.x). **Ajusta la convención de CLAUDE.md** («Bootstrap 5, `data-bs-*`»), que no funcionaría en 4.5.
- Entrada en la navegación principal con el hook `\core\hook\navigation\primary_extend` (presente en 4.5 y 5.3); accesos de cabecera (Equipo académico, Aprobaciones) con el callback `local_syllabus_render_navbar_output` (presente en 5.3).
- No se usa el enrutador `\core\router` en el MVP; se reevalúa en la hoja de ruta 5.3.

## Alternativas descartadas

- Aplicación de una sola página con framework externo: prohibido por las restricciones del maestro y difícil de probar con Behat.

## Consecuencias

- Las maquetas por módulo (frente paralelo) se traducen directamente a plantillas.
- Requiere decisión de Alejandro sobre el ajuste de la convención Bootstrap (ver la alerta técnica en `compatibilidad-5.3.md`).
