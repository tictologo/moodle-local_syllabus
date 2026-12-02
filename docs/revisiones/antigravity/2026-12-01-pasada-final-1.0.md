# Pasada final de interfaces y pruebas exploratorias · `local_syllabus` 1.0.0

- **Fecha:** 2026-12-01
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen
- **Tarea:** Pasada final de revisión de interfaces y pruebas exploratorias de la versión `1.0.0` (`2026120109`), cubriendo S16–S18, contraste de indicadores (`indicators.php`), botones según permiso y revocación (S19), descarga protegida de archivos del paquete (`pluginfile`) y pruebas responsive (`< 768 px`).
- **Sitios probados:**
  1. **Sitio 1 (Moodle 4.5 actualizado desde 0.8.4 con piloto):** `https://localhost/moodle` · Moodle `4.5.12+ (Build: 20260616)` (`2024100712.01`) · PHP `8.3.30` · MySQL `8.4.3` (`mysqli`) · `local_syllabus` `1.0.0` (`2026120109`, `main` `0b70841`). Actualización vía `admin/cli/upgrade.php --non-interactive` sin errores ni advertencias.
  2. **Sitio 2 (Moodle 4.5 instalación limpia desde ZIP 1.0.0 + `seed_pilot.php`):** `https://pruebasmoodle.test` · Moodle `4.5.12+ (Build: 20260616)` (`2024100712.01`) · PHP `8.3.30` · MySQL `8.4.3` (`mysqli`) · `local_syllabus` `1.0.0` (`2026120109`) extraído de paquete limpio `git archive` (`411` entradas, `0` archivos de `docs/`, `.claude/` o `.github/`). Instalación con las 5 configuraciones por defecto nuevas y carga exitosa de `seed_pilot.php` (deshabilitando `local_syllabus_allowpilot` al finalizar).
  3. **Moodle 5.3:** No disponible en el entorno local Laragon (acordado con Alejandro proceder con Opción A y registrar 5.3 en *No pude revisar*).
- **Navegador y tamaños probados:** Navegador integrado (Chromium), escritorio (`1280×800`) y móvil/tableta (`360×800`, `767×800`).

---

## Resumen

| Severidad | Cantidad |
| --- | --- |
| Bloqueante | 0 |
| Mayor | 4 |
| Menor | 7 |
| **Total nuevos** | **11** |

*(Nota de regresiones previas: `AG-01`, `AG-06`, `AG-10` (mejorado, pero con dos iconos pegados en `index.php`), `AG-18` y `AG-34` quedaron resueltos; persiste `AG-20` — triángulo negro suelto bajo `.custom-select` en `requisites.php`, `unit_category.php`, `supervisors.php`, `syllabus_compare.php`, `request_group.php`, `indicators.php`, `delivery_resource.php` — sobre el tema `bambuco`.)*

---

## Hallazgos (`AG-49` a `AG-59`)

### AG-49 · Catálogo `Tipologías de recurso` vacío en el piloto impide guardar recursos en `delivery_resource.php`
- **Severidad:** Mayor
- **Ubicación:** `delivery_resource.php?deliveryid=3` · `pilot_andres` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado al intentar subir `recurso-ficticio.pdf`).
- **Descripción:** Aunque `AG-34` (error PHP fatal `file_get_submitted_draft_itemid`) quedó corregido y el *filepicker* ya sube archivos al borrador, el selector obligatorio `Tipo de recurso` (`#id_typeid`) solo contiene `"Elegir..."` porque el catálogo `resourcetype` viene vacío en el piloto, impidiendo guardar cualquier recurso de archivo o enlace.
- **Recomendación:** Precargar o sembrar al menos un tipo de recurso verificado en `seed_pilot.php` (o advertir en `delivery_resource.php` cuando el catálogo `resourcetype` está vacío).

### AG-50 · Desbordamiento horizontal en `360 px` en `package.php` y `request_group.php`
- **Severidad:** Mayor
- **Ubicación:** `package.php?id=3` y `request_group.php?unitid=2` en `360×800` · `pilot_andres` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado con barra de scroll horizontal de `15 px` en el viewport).
- **Descripción:** En `360 px`:
  1. En `package.php?id=3`, el hash SHA-256 de 64 caracteres junto a `Huella verificada` no hace salto de línea (`overflow-wrap`/`word-break`) y rebasa el contenedor derecho.
  2. En `request_group.php?unitid=2`, el selector `<select id="id_subjectids">` tiene ancho fijo de `320 px` empezando en `x = 44,8 px` (`364,8 px > 345 px` útiles), sobresaliendo de la tarjeta.
- **Recomendación:** Aplicar `overflow-wrap: anywhere` / `word-break: break-all` al hash SHA-256 en `package_view` y `max-width: 100%` a `#id_subjectids`.

### AG-51 · Discrepancia de denominador en `Solicitudes devueltas por Recepción CREA` en `indicators.php`
- **Severidad:** Mayor
- **Ubicación:** `indicators.php` e `indicators.php?unitid=2` · `pilot_andres` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** [02-indicators-andres-45.png](capturas/2026-12-01-final/02-indicators-andres-45.png)
- **Descripción:** Al contrastar `indicators.php?unitid=2` con `requests.php?unitid=2`:
  - En `requests.php?unitid=2` existe **1 única solicitud** (`10401B`), que tuvo 2 envíos (1 devuelto y 1 admitido).
  - `indicators.php` muestra `Tiempo de preparación: 0,0 días (1 medidos)` y `Tiempo de admisibilidad: 0,0 días (2 medidos)`, pero rotula **`Solicitudes devueltas por Recepción CREA: 1 / 2 (50 %)`** usando como denominador los 2 envíos/evaluaciones en lugar de las solicitudes únicas (`1 / 1 = 100 %`).
  - Las devoluciones de insumos sí aparecen separadas correctamente (`1 / 1 (100 %)` por criterio crítico vs `0 / 1 (0 %)` demás devoluciones), y `Espera en cola` / `Tiempo de producción` muestran correctamente `No disponible · Lo calcula Virtualización`.
- **Recomendación:** Cambiar la etiqueta a *"Envíos devueltos por Recepción CREA"* (si el denominador son ciclos de envío) o calcular sobre solicitudes únicas devueltas al menos una vez.

### AG-52 · `request_group.php` mantiene activo el formulario completo cuando la unidad no tiene 2 cartas vigentes
- **Severidad:** Mayor
- **Ubicación:** `request_group.php?unitid=2` · `pilot_andres` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado enviando `Crear borrador` sin 2 asignaturas).
- **Descripción:** Aunque muestra el aviso *"La unidad tiene menos de dos asignaturas con carta vigente: aún no es posible una solicitud agrupada"*, mantiene habilitados todos los campos y el botón `Crear borrador`. Al enviarlo falla en servidor (`Una solicitud agrupada lleva al menos dos asignaturas.`), redirige perdiendo `?unitid=2` en la URL y no marca `aria-invalid="true"`.
- **Recomendación:** Deshabilitar u ocultar el formulario de creación cuando existan menos de 2 asignaturas elegibles y conservar `unitid` en la redirección/validación.

### AG-53 · `supervisors.php`: inconsistencias de validación, tamaño del selector y accesibilidad en fechas
- **Severidad:** Menor
- **Ubicación:** `supervisors.php` · `pilot_sofia` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** [01-supervisors-sofia-45.png](capturas/2026-12-01-final/01-supervisors-sofia-45.png)
- **Descripción:**
  1. `Unidades` (`#id_unitids`) no muestra el icono rojo `!` de campo obligatorio (solo `?` de ayuda) y su error de servidor (`"Obligatorio"`) difiere de la validación cliente (`"Debe suministrar un valor aquí."`).
  2. La casilla `"Todas las unidades existentes"` no limpia el estado de error ni deshabilita `#id_unitids`, y el selector usa `size="10"` para solo 2 unidades.
  3. Los 6 `<select>` de fecha (`timestart`/`timeend`) carecen de `aria-label` individual en el árbol de accesibilidad.
- **Recomendación:** Alinear el indicador de obligatoriedad, ajustar `size` dinámicamente al número de unidades y mejorar la interacción con la casilla global.

### AG-54 · `plan.php?id=1&virtualised=1`: sin estado vacío al filtrar y falta separador en indicador
- **Severidad:** Menor
- **Ubicación:** `plan.php?id=1` y `plan.php?id=1&virtualised=1` · `pilot_laura` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado con `0` asignaturas virtualizadas en `ADM-P2`).
- **Descripción:** Al filtrar por `virtualised=1` con `0` resultados, omite la sección `Asignaturas por nivel` sin mostrar un mensaje de estado vacío; además, el indicador superior muestra `0 / 2 No disponible` sin separador entre el conteo y la píldora/estado.
- **Recomendación:** Mostrar un aviso de estado vacío cuando el filtro no arroje filas y añadir separador (`·` o espacio/badge) entre `0 / 2` y `No disponible`.

### AG-55 · `tracking.php?unitid=1` y `tracking_project.php?id=1`: título duplicado y sección vacía
- **Severidad:** Menor
- **Ubicación:** `tracking.php?unitid=1` (`pilot_laura`), `tracking_project.php?id=1` (`pilot_andres`) · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado en ambos sitios de seguimiento).
- **Descripción:** En `tracking.php?unitid=1` se repite `"Asignaturas comunes"` como `<h3>` y `<caption>` de la tabla; en `tracking_project.php?id=1`, el encabezado final `Historial de los estados del proyecto` aparece sin contenido ni mensaje de estado vacío debajo.
- **Recomendación:** Eliminar el `<h3>` redundante sobre la tabla de `tracking.php` y mostrar *"Aún no hay cambios de estado registrados."* en el historial vacío de `tracking_project.php`.

### AG-56 · Mensaje de modalidad autorizada con espacio vacío antes de `:`
- **Severidad:** Menor
- **Ubicación:** `request.php?id=2` y `package.php?id=3` · `pilot_andres`, `pilot_rocio` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** — (verificado cuando el programa `101` no tiene modalidades registradas).
- **Descripción:** Muestra `"El programa Administración de Empresas tiene autorizada la modalidad : justifique el contexto de uso."` (con un espacio vacío antes de los dos puntos porque la lista de modalidades autorizadas está vacía).
- **Recomendación:** Usar un mensaje específico cuando el programa receptor no tenga modalidades registradas aún.

### AG-57 · `units.php`: celda `Sede` vacía en programas sin sede y pluralización en `indicators.php`
- **Severidad:** Menor
- **Ubicación:** `units.php` (`pilot_laura` en Sitios 1 y 2) e `indicators.php?unitid=2` (`pilot_andres`) · Sitios 1 y 2.
- **Captura:** — (verificado en `units.php` de ambos sitios).
- **Descripción:** La fila `101 · Administración de Empresas` muestra la celda `Sede` en blanco en lugar de `—`, y `indicators.php` muestra `(1 medidos)` en plural cuando hay una sola medición.
- **Recomendación:** Aplicar `page::text_or_dash()` en la columna `Sede` y forma singular `(1 medido)` cuando la cantidad sea `1`.

### AG-58 · Enlace `Atrás` en `syllabus_compare.php` y falta de migas en `indicators.php`
- **Severidad:** Menor
- **Ubicación:** `syllabus_compare.php?id=4` e `indicators.php?unitid=2` · `pilot_andres` · Sitio 1 (`https://localhost/moodle`).
- **Captura:** [02-indicators-andres-45.png](capturas/2026-12-01-final/02-indicators-andres-45.png)
- **Descripción:** `syllabus_compare.php` presenta `Atrás` como enlace plano de texto en lugar de botón secundario `.btn-secondary`, e `indicators.php` no incluye migas de pan al entrar por unidad.
- **Recomendación:** Estilizar `Atrás` como botón secundario y añadir la ruta en migas de pan cuando `unitid` está presente.

### AG-59 · `AG-10` parcial en `index.php`: dos iconos pegados al título
- **Severidad:** Menor
- **Ubicación:** `index.php` · `pilot_laura`, `pilot_andres` · Sitios 1 y 2.
- **Captura:** [03-pruebasmoodle-limpio-andres-45.png](capturas/2026-12-01-final/03-pruebasmoodle-limpio-andres-45.png)
- **Descripción:** Todos los iconos ya renderizan, pero en `Planes de estudio` (`fa-map`) y `Solicitudes de virtualización` (`fa-paper-plane`) el trazo del icono sigue muy pegado a la primera letra del título.
- **Recomendación:** Aumentar ligeramente el `gap` o margen derecho de `.sy-modulo-icono` en `index.php`.

---

## Verificaciones clave aprobadas (S19, descarga protegida e instalación limpia)

1. **Descarga protegida de archivos del paquete (`pluginfile`):**
   - El archivo embebido en el paquete `package.php?id=3` (`10401B-2`, admitido) apuntó a `https://localhost/moodle/pluginfile.php/1/local_syllabus/topicdev/2/imagen-ficticia.png` (mientras `/package/3/...` respondió 404 al no haber recursos de archivo por `AG-49`).
   - **`pilot_rocio` (Recepción CREA):** **HTTP 200 OK** (`Content-Disposition: attachment; filename="imagen-ficticia.png"`, `271 bytes`).
   - **`pilot_laura` (sin permiso sobre 104):** **Denegado** (`HTTP 404 Not Found`, `filenotfound`).
   - **Usuario sin sesión:** **Denegado** (redirección a `login/index.php`).
2. **Botones según permiso y revocación de asignación (S19):**
   - `pilot_julian` veía `10106` en `mywork.php` y todos los botones de edición en `delivery.php?id=4`.
   - Tras revocar su asignación desde `team.php?unitid=1` (`pilot_laura`), `mywork.php` de `pilot_julian` mostró `Retirada` sin enlace ni botones, y `delivery.php?id=4` respondió `error:accessdenied`.
   - En `unit.php?id=1`, `pilot_laura` no ve enlace a `unit_category.php` (correcto; sí lo ve `pilot_sofia`).
3. **Instalación limpia desde ZIP 1.0.0 (`https://pruebasmoodle.test`):**
   - Paquete `local_syllabus-1.0.0.zip` sin `docs/`, `.claude/` ni `.github/`.
   - Piloto sembrado y verificado con `pilot_laura` y `pilot_andres` sin errores PHP ni cadenas `[[...]]` (`index.php`, `units.php`, `unit.php`, `subjects.php`, `mywork.php`, `tracking.php`, `indicators.php`).

---

## No pude revisar / Exclusivo de Moodle 5.3

- **Moodle 5.3 (Bootstrap 5.3 y estructura `public/`):** No existe una instancia de Moodle 5.3 instalada en el entorno local Laragon (`moodle` y `pruebasmoodle` corren ambos sobre Moodle `4.5.12+`). Por acuerdo con Alejandro (Opción A), queda pendiente verificar en Moodle 5.3: menús, modales, pestañas, `visually-hidden`, comportamiento de `.custom-select` (`AG-20`) sin Bootstrap 4.6/Bambuco, y rutas bajo `public/local/syllabus`.
- **Subida real en `delivery_resource.php` y descarga directa desde área `package`:** Bloqueada por `AG-49` (`resourcetype` vacío en el piloto), aunque la protección de descarga del archivo fijado del paquete sí se validó sobre `topicdev/2/imagen-ficticia.png` incluido en `package.php?id=3`.
- **Duplicación de carta (`syllabus_copy.php`) con vista previa activa:** En `104`, tanto `10401` como `10402` ya tenían carta creada (`10402A r1` en borrador), por lo que solo se verificó la redirección protectora.

---

## Preguntas para Alejandro

1. **Denominador de `Solicitudes devueltas por Recepción CREA` (`AG-51`):** ¿El porcentaje debe calcularse sobre solicitudes únicas devueltas al menos una vez (`1 / 1 = 100 %`) o sobre ciclos de envío evaluados (`1 / 2 = 50 %`, ajustando la etiqueta a *"Envíos devueltos"*)?
2. **Catálogo `Tipologías de recurso` en el piloto (`AG-49`):** ¿Se incluyen tipologías de recurso verificadas por defecto en `seed_pilot.php` (o en la instalación) para que `delivery_resource.php` sea usable de inmediato en sitios nuevos?
3. **Validación en Moodle 5.3:** Cuando esté montado el sitio Moodle 5.3, ¿repetimos únicamente la verificación de diferencias Bootstrap 5 / `public/` y el área `package` de `pluginfile`?
