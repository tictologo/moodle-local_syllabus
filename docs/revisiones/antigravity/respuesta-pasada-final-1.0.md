# Respuesta a la pasada final 1.0.0 (Antigravity)

- **Informe respondido:** `2026-12-01-pasada-final-1.0.md` (AG-49 a AG-59 y AG-20 persistente; PR #79).
- **Versión:** 1.0.1 (`2026120200`), en la misma rama que la corrección de Codex S16-S19 (`claude/project-thread-1x1edi`, PR #78). Sin cambios en `db/`, `db/access.php`, política ni arquetipos.
- **Moodle 5.3:** Antigravity no tenía instancia 5.3; esta versión se verifica en 5.3 solo con la batería de CI (PHPUnit y Behat). Lo visual pendiente en 5.3 queda en `docs/hoja-de-ruta-5.3.md`.

## Tabla por hallazgo

| ID | Severidad | Estado | Detalle |
| --- | --- | --- | --- |
| AG-49 | Mayor | Corregido (aviso) · sin cambio en el piloto | El piloto del sitio 1 se sembró antes de la 0.8.1; `seed_pilot.php` crea desde esa versión tres tipologías de recurso verificadas y ficticias (documento, video, simulador), como en la instalación limpia del sitio 2. Volver a sembrar el sitio 1 lo resuelve. Además, `delivery_resource.php` advierte cuando no hay tipologías verificadas: el recurso no se puede guardar hasta que el administrador de la plataforma agregue una al catálogo (D-070). No se precargan tipologías en la instalación: son datos institucionales (regla 6, D-005). |
| AG-50 | Mayor | Corregido | La huella SHA-256 del paquete se parte con `overflow-wrap: anywhere` (`.sy-huella`). Las listas de personas y de asignaturas ocupan el ancho de la tarjeta en pantallas de menos de 576 px, así que no la rebasan a 360 px. |
| AG-51 | Mayor | Corregido (etiqueta) | D-096 d define el indicador sobre las decisiones de Recepción CREA, no sobre solicitudes únicas: el denominador correcto es el de las decisiones (1 / 2 en el caso revisado). La etiqueta pasa a «Decisiones de Recepción CREA que devuelven la solicitud», que coincide con lo que mide y con el número de mediciones de la admisibilidad. |
| AG-52 | Mayor | Corregido | Con menos de dos asignaturas elegibles, `request_group.php` muestra solo el aviso y el botón «Atrás»; no hay formulario que enviar. Behat `batches.feature` (CA-SOL-05.1, AG-52). |
| AG-53 | Menor | Corregido en parte | La lista de unidades mide lo que ofrece (de 2 a 10 filas), se deshabilita mientras se marca «Todas las unidades existentes», y el error del servidor explica las dos salidas («Elija al menos una unidad o marque…»). No lleva el indicador rojo de obligatorio porque no siempre lo es (la casilla la reemplaza). Las etiquetas de los selectores de día, mes y año las pone el elemento `date_selector` del núcleo: no se modifican desde el plugin. |
| AG-54 | Menor | Corregido | El filtro «solo virtualizadas» sin resultados muestra «Ninguna asignatura de este plan está virtualizada todavía.» El indicador separa el conteo del estado con «·». |
| AG-55 | Menor | Corregido | En `tracking.php`, la tabla de asignaturas comunes conserva su `caption` solo para lectores de pantalla (el encabezado ya la titula). El historial vacío de `tracking_project.php` dice «Aún no hay cambios de estado registrados.» |
| AG-56 | Menor | Corregido | Si el programa no tiene modalidades autorizadas registradas, el aviso dice «El programa … no tiene modalidades autorizadas registradas en Syllabus: justifique el contexto de uso.» Un solo texto para la solicitud, sus contextos y el paquete (`request_service::modality_warning_text`). Prueba en `request_service_test::test_modality_warning`. |
| AG-57 | Menor | Corregido | `units.php` muestra «—» en la sede y en el registro cuando no aplica o no hay dato. Los indicadores dicen «(1 medido)» en singular. |
| AG-58 | Menor | Corregido | «Atrás» en `syllabus_compare.php` es un botón secundario. `indicators.php` con unidad muestra las migas «Programas y departamentos › código › Indicadores» a quien lee la unidad. |
| AG-59 | Menor | Corregido | Los iconos de la página de inicio tienen una caja mínima de 2,25 rem y 0,75 rem de separación del título. |
| AG-20 | Menor (persistente) | Sin cambio en 4.5 · por verificar en 5.3 | El triángulo de `.custom-select` lo pinta el tema Bambuco sobre Bootstrap 4.6; el plugin no estiliza el selector. Se revisa en 5.3 (Bootstrap 5, `form-select`) y con el tema real. |

## Preguntas de Antigravity

1. **Denominador de AG-51:** sobre las decisiones de Recepción CREA, según D-096 d. Se cambió la etiqueta, no el cálculo.
2. **Tipologías de recurso en el piloto (AG-49):** `seed_pilot.php` ya las incluye desde la 0.8.1 (ficticias y verificadas). En una instalación real no se precargan: las agrega el administrador de la plataforma, y la página ahora lo advierte.
3. **Validación en 5.3:** sí. Cuando haya sitio 5.3, repetir las diferencias de Bootstrap 5 y de `public/` (menús, modales, pestañas, `visually-hidden`, `.custom-select`/`form-select`), la descarga del área `package` por `pluginfile` y la subida real de un recurso en `delivery_resource.php`. Queda en `docs/hoja-de-ruta-5.3.md`.

## Verificaciones aprobadas

Se toman como evidencia de la 1.0.0 en 4.5: descarga protegida del paquete (Recepción CREA 200, sin permiso 404, sin sesión al login), botones y acceso tras revocar una asignación, e instalación limpia desde el ZIP con el piloto.
