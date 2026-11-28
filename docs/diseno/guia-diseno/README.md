# Guía de diseño de interfaces · Syllabus

**Versión:** 0.5 · aprobada por Alejandro (28 nov 2026)
**Fecha:** 2026-11-27
**Alcance:** interfaces de `local_syllabus` dentro del campus virtual (Moodle 4.5 base, verificado en 5.3).
**Fuente:** tres capturas del campus compartidas por Alejandro (área personal, curso y página en blanco). Los datos de los ejemplos son **ficticios**.

| Archivo | Para qué sirve |
| --- | --- |
| `README.md` | Esta guía: reglas, tokens, componentes y su equivalente en Moodle. |
| `guia-visual.html` | Vista previa con todos los componentes en vivo. |
| `plantilla-base.html` | Header del campus sobre la página en blanco. Base de toda maqueta por módulo. |
| `estilos.css` | Tokens y clases. Bloque `.cv-*` = emulación del tema (solo maquetas). Bloque `.sy-*` = semilla del `styles.css` del plugin. |

Las maquetas por módulo empiezan después de la Puerta 1 (1 de diciembre), con reglas e historias depuradas. Cada maqueta copia `plantilla-base.html` a `docs/maquetas/<modulo>/<pantalla>.html` y solo cambia el contenido de `<main id="sy-contenido">`.

### Cambios de la v0.5 (D-068)

- Excepción de color: los **botones de icono de las acciones de fila** usan pasteles. Requisitos y Revisar (con ojo) en azul, RAP en lila, Retirar y Eliminar en rojo. Tokens en la sección 2 y clases `.sy-acc-*` en `estilos.css`. Solo para acciones de fila: siempre icono con nombre accesible, nunca solo color; el primario sigue teal y el naranja sigue siendo solo indicador. La barra de avance de requisitos de la solicitud (CA-SOL-01.9) es naranja mientras faltan requisitos y teal al completarse, con texto.

### Cambios de la v0.4 (D-041)

- El botón principal del plugin es teal, con la clase propia `sy-btn-principal`. El primario del tema (azul `#5470B0`) no se toca. Resuelve el supuesto S2.

### Cambios de la v0.3 (Alejandro, 27 nov)

- Iconos de entidad y módulo en **silueta teal, sin círculo ni fondo**, y más grandes (22 a 40 px). Los iconos de metadatos y acciones siguen en gris.
- Durante el prototipado se podrán sumar color e iconos de forma intencionada; cualquier excepción se registra aquí.

### Cambios de la v0.2 (Alejandro, 27 nov)

- La referencia es el **header del campus**, no los cursos. Se retiran la banda oscura del curso, los tintes por módulo (ocre, lavanda, coral, verde) y los iconos sólidos de color.
- Paleta reducida a **cuatro colores**: blanco, grafito, teal (con petróleo y agua) y naranja (solo indicador).
- **Iconos solo de silueta** (Font Awesome `regular`) y en gris, como los del header.
- Estados de flujo en píldora blanca; el color queda solo en el icono.

---

## 1. Principios

1. **El header manda.** La paleta, los iconos y el subrayado activo salen de la barra superior del campus.
2. **Color con propósito.** Teal para actuar y para lo terminado; naranja para lo activo o lo que requiere atención. Nada más se colorea.
3. **Siluetas sin relleno.** Iconos de trazo, como la campana y el sobre del header: teal para identificar módulos y registros, gris para metadatos y acciones. Sin círculos ni fondos.
4. **Moodle primero.** Si existe un componente core (formslib, Report Builder, `core/modal`, `core/notification`, `core/action_menu`, `tabtree`), se usa. El plugin solo aporta estados y unas pocas plantillas.
5. **Estado siempre legible.** Todo registro con flujo muestra su estado con icono y texto, nunca solo con color (WCAG 1.4.1).

## 2. Color

Cuatro colores, todos presentes en el header. Cada uno trae su escala para que no haga falta un quinto. **Supuesto S1:** valores muestreados de las capturas; se confirman con el manual de marca.

| Color | Tokens | Uso |
| --- | --- | --- |
| **Blanco** | `--sy-superficie #FFFFFF` · `--sy-fondo #F8F8F6` | Casi toda la pantalla: tarjetas, tablas y formularios sobre el fondo cálido del tema. |
| **Grafito** | `--sy-texto #333333` · `--sy-texto-2 #6B6B66` · `--sy-texto-3 #9A9993` · `--sy-borde #E3E2DD` · `--sy-gris-bg #F3F3F0` | Texto, iconos, bordes. Es el color del menú y de los iconos del header. |
| **Teal** | `--sy-petroleo #004458` · `--sy-teal #007898` · `--sy-agua #E7F3F3` | El «Campus» del logo. Único acento de interacción: enlaces, botón primario, foco, completado. Petróleo solo en títulos de página; agua para selección y «en desarrollo». |
| **Naranja** | `--sy-naranja #F39200` · `--sy-naranja-icono #C77700` | El «virtual» del logo y el subrayado del menú. Solo indicador: pestaña activa, «requiere atención». Nunca texto ni fondo (2,35:1 sobre blanco). La variante oscura existe para que el icono llegue a 3:1 (WCAG 1.4.11). |

**Proporción aproximada:** blanco casi toda la pantalla, grafito en texto e iconos, teal en pocas piezas, naranja puntual.

### Acciones de fila (excepción D-068)

| Acción | Fondo | Símbolo | Hover | Contraste |
| --- | --- | --- | --- | --- |
| Requisitos · Revisar (ojo) | `--sy-acc-azul-bg #E3EDF9` | `--sy-acc-azul #2B5C94` | `#CFE0F4` | 5,8:1 |
| RAP | `--sy-acc-lila-bg #EDE6F6` | `--sy-acc-lila #5B3F8C` | `#E0D5F0` | 6,8:1 |
| Retirar · Eliminar | `--sy-acc-rojo-bg #FBE4E4` | `--sy-acc-rojo #A33232` | `#F6CFCF` | 5,7:1 |

No hay leyenda de convenciones: el icono y su nombre accesible bastan (D-059). Las acciones destructivas (Retirar, Eliminar) piden confirmación.

**Lo que se deja fuera:** la banda oscura del curso, el amarillo de sus badges, los tintes por módulo y los iconos sólidos de color.

**Reglas en Moodle:** el plugin no redefine colores del tema. El rojo de error de Moodle (validación, `\core\notification` de error) se conserva porque es del sistema, no de la paleta. **Botón principal (D-041):** teal, solo dentro de las páginas del plugin. Se marca con la clase propia `sy-btn-principal` junto a `btn btn-primary` (en PHP, `new single_button(..., single_button::BUTTON_PRIMARY)` más la clase; en Mustache, la clase en el botón). El `$primary` del tema sigue siendo el azul `#5470B0` en el resto del campus y el plugin no lo redefine. La clase usa colores explícitos para verse igual en Bootstrap 4.6 (Moodle 4.5) y 5.3.

## 3. Tipografía

Roboto Condensed en toda la interfaz, pesos 400, 500 y 600. **Supuesto S3:** el tema ya la declara como fuente del sitio; el plugin no la carga.

| Rol | Tamaño / peso | Ejemplo |
| --- | --- | --- |
| Título de página | 30 px (1,875 rem) / 600, petróleo | Cartas descriptivas |
| Título de sección | 24 px / 600, grafito | Plan de estudios 2024 |
| Título de tarjeta o ficha | 20–24 px / 600, grafito | 10103A r2 · Matemáticas básicas |
| Navegación | 18 px / 400 | Área personal |
| Cuerpo | 16 px / 400 | Párrafos, celdas, campos |
| Etiqueta (eyebrow, cabecera de tabla) | 12–13 px / 600, mayúsculas, tracking 0,06 em, grafito 2 | DEPARTAMENTO DE CIENCIAS BÁSICAS |
| Metadatos | 13 px / 400, grafito 2 | Actualizada el 13 de agosto de 2026 |

Códigos de versión y cifras en columnas con `font-variant-numeric: tabular-nums`. La versión curricular se escribe `10103A` y la revisión como sufijo menor `r2` (glosario). Nunca "v2.0".

## 4. Iconografía

Solo siluetas, sin círculos ni fondos: Font Awesome 6 Free en estilo `regular`, el mismo trazo de la campana y el sobre del header. Un concepto, un icono.

| Uso | Color | Tamaño | Clase |
| --- | --- | --- | --- |
| Identifica un módulo o registro: tarjeta de acceso, ficha, tarjeta de recurso, estado vacío, pestaña activa | Teal `#007898` | 22–40 px | `.sy-icono` (`.sm`, `.lg`) |
| Acompaña un dato o una acción: metadatos, botones, pestañas inactivas | Gris `#6B6B66` | tamaño del texto | `.sy-ico` |
| Estado de flujo | Teal, naranja o gris según el estado | tamaño del texto | `.sy-estado` | Las únicas excepciones son la lupa y los tres puntos (`fa-solid`), que no tienen versión de silueta, igual que en el header.

| Concepto | Clave pix | Icono |
| --- | --- | --- |
| Programa | `i/programa` | `fa-regular fa-bookmark` |
| Departamento | `i/departamento` | `fa-regular fa-building` |
| Plan de estudios | `i/plan` | `fa-regular fa-map` |
| Asignatura | `i/asignatura` | `fa-regular fa-folder` |
| Carta descriptiva | `i/carta` | `fa-regular fa-file-lines` |
| RAP y alineación curricular | `i/alineacion` | `fa-regular fa-circle-dot` |
| Insumos | `i/insumos` | `fa-regular fa-clipboard` |
| Equipo académico | `i/equipo` | `fa-regular fa-address-book` |
| Aprobación | `i/aprobacion` | `fa-regular fa-square-check` |
| Solicitud a CREA | `i/solicitud` | `fa-regular fa-paper-plane` |
| Versión curricular | `i/version` | `fa-regular fa-copy` |
| Historial | `i/historial` | `fa-regular fa-clock` |
| Devolver | `i/devolver` | `fa-regular fa-circle-left` |
| Vigencia de asignación | `i/vigencia` | `fa-regular fa-calendar` |
| Observaciones | `i/observaciones` | `fa-regular fa-comments` |
| Editar | core | `fa-regular fa-pen-to-square` |

La versión gratuita de Font Awesome no trae en silueta iconos como birrete, diana, sello o usuarios; por eso se eligieron equivalentes que sí existen. Se verificó contra los metadatos de Font Awesome 6.5.2.

**En Moodle:** se registran en `local_syllabus_get_fontawesome_icon_map()` de `lib.php` con el estilo incluido (`'local_syllabus:i/carta' => 'fa-regular fa-file-lines'`) y se pintan con `{{#pix}} i/carta, local_syllabus, alt {{/pix}}`. El color lo ponen las clases de la tabla anterior, no el icono. Icono decorativo con `aria-hidden`; si el icono es la única etiqueta, lleva texto accesible.

## 5. Espaciado y distribución

- **Escala:** la de Bootstrap con base 4 px: 4, 8, 16, 24, 48. Relleno de tarjeta 24 px; separación entre tarjetas 16 px; entre secciones 48 px.
- **Radios:** tarjetas y modales 8 px; botones y campos 6 px; estados en píldora.
- **Líneas:** bordes de 1 px en grafito claro; sombra casi imperceptible. Tablas sin rayas ni fondos de cabecera.
- **Esquema de pantalla:** header del campus (tema) → migas → etiqueta + título + acciones → ficha del registro (opcional) → pestañas del módulo → contenido en tarjeta blanca.
- **Anchos:** tablas y tableros usan todo el ancho de la región principal; formularios y lectura de cartas se limitan a unos 960 px.
- **Rejilla:** la de Bootstrap. Tarjetas de acceso en 4 / 2 / 1 columnas; de recurso en 3 / 2 / 1.
- **Supuesto S6:** la captura de 1.890 px es la referencia de escritorio; todo funciona también a 390 px.

## 6. Componentes

| Componente | Cómo se ve | En Moodle | Plantilla del plugin |
| --- | --- | --- | --- |
| Encabezado de página | Migas, etiqueta gris, título petróleo, acciones a la derecha | `$PAGE->set_heading()`, navegación de página; `core/action_menu` | `local_syllabus/page_header` (si core no basta) |
| Ficha del registro | Tarjeta blanca: silueta teal grande, etiquetas con contorno, código + nombre, datos en gris, estado a la derecha | `.card` | `local_syllabus/entity_header` |
| Pestañas | Texto grafito con silueta gris; la activa, con silueta teal y subrayado naranja, como el menú del header | `tabtree`; en móvil, navegación terciaria con `\core\output\select_menu` | — |
| Tarjeta de acceso | Blanca, silueta teal grande sin círculo; al pasar el cursor, borde teal | `.card` + `stretched-link` | `local_syllabus/card_access` |
| Tarjeta de recurso | Blanca, silueta teal según el tipo de archivo, metadatos en gris | `.card`; File API y `moodle_url::make_pluginfile_url()` | `local_syllabus/card_resource` |
| Barra de herramientas | Búsqueda, filtro, secundario con contorno, primario teal al final | Búsqueda y filtros del Report Builder | — |
| Tabla | Líneas finas, cabecera en mayúsculas grises, estados en píldora | `\core_reportbuilder\system_report`; `flexible_table` / `html_table` con `generaltable`; `core/paging_bar` | — |
| Estado de flujo | Píldora blanca, contorno gris, silueta, palabra del glosario | Recibe el estado del servidor | `local_syllabus/status_badge` |
| Línea de flujo | Puntos de contorno; hechos en teal, actual con aro naranja | Lista ordenada | `local_syllabus/workflow_steps` |
| Formulario | El de Moodle | `moodleform` con `addRule`, `addHelpButton`, `add_action_buttons()`; `core_form/modalform` | — (no se maquetan a mano) |
| Aviso informativo | Blanco con contorno; silueta teal (logro), naranja (atención) o gris | — | `local_syllabus/notice` |
| Error | Aviso rojo del sistema | `\core\notification`, `redirect()` con mensaje | — |
| Anuncios del periodo | Título con subrayado naranja corto, lista con siluetas | — | `local_syllabus/notice_list` |
| Confirmación | Modal blanco; botón primario con el nombre de la acción | `core/modal_save_cancel` o `core_form/modalform` | — |
| Rúbrica de suficiencia | Tabla; tres puntos por criterio; críticos con etiqueta de contorno | `.table` | `local_syllabus/sufficiency_rubric` |
| Avance de requisitos de la solicitud | Barra fina: naranja mientras faltan requisitos (atención), teal al cumplirlos todos; siempre con texto «4 de 6» | `.progress` | `local_syllabus/progress_requirements` |
| Avance de temáticas | Barra fina: teal (desarrollada), agua (en desarrollo), vacío (pendiente) | `.progress` | `local_syllabus/progress_topics` |
| Estado vacío | Silueta teal grande, texto, acción deshabilitada si no aplica | — | `local_syllabus/empty_state` |

### Estados de flujo

Todos con la misma forma. El color está solo en el icono y tiene tres valores. El estado lo decide el servidor; la interfaz nunca lo infiere de los botones visibles (contratos v13, sección 01).

| Estado | Icono | Color del icono | Aplica a |
| --- | --- | --- | --- |
| Borrador | `fa-pen-to-square` | Gris | Carta, entrega, solicitud, plan |
| Pendiente | `fa-hourglass-half` | Naranja | Carta, entrega |
| Devuelta | `fa-circle-left` | Naranja | Carta, entrega, solicitud |
| Vigente | `fa-circle-check` | Teal | Carta (única revisión que rige) |
| Aprobada | `fa-circle-check` | Teal | Entrega |
| Enviada | `fa-paper-plane` | Teal | Solicitud |
| Aceptada por CREA | `fa-envelope-open` | Teal | Solicitud |
| Histórica | `fa-clock` | Gris claro, texto gris | Revisión anterior de carta |
| No disponible | `fa-eye-slash` | Gris, contorno punteado | Estado externo de Virtualización sin respuesta (CA-16) |

### Reglas de interacción

- Una acción que el usuario no puede hacer por permiso o estado se muestra deshabilitada con la razón, o no se muestra si revelarla filtra información. El permiso se evalúa siempre en el servidor.
- Los botones dicen la acción: «Aprobar», «Devolver», «Remitir para aprobación». Nunca «Aceptar» ni «OK». Un solo botón primario por pantalla.
- Las decisiones que no se deshacen (aprobar, devolver, enviar a CREA) piden confirmación en modal y, si aplica, observaciones obligatorias.
- Fechas con `userdate()`, en la zona horaria institucional.
- Rúbrica de suficiencia: cinco criterios con Suficiente / Parcial / Insuficiente, dos críticos marcados, sin promedio (RN-INS-44, RN-INS-45). El avance muestra su denominador y no equivale a calidad (RN-INS-33, RN-INS-43).

## 7. Compatibilidad Bootstrap 4.5 → 5.3

**Supuesto S5:** Moodle 4.5 trae Bootstrap 4.6 con una capa de compatibilidad que acepta parte de la sintaxis de Bootstrap 5; Moodle 5.x trae Bootstrap 5.3. Las maquetas usan Bootstrap 5.3. Antes de la Puerta 3 se verifica en el Moodle 4.5 local qué clases de esta guía funcionan y lo que no se registra en `docs/hoja-de-ruta-5.3.md`.

Clases a vigilar en 4.5: `text-bg-*`, `progress-stacked`, `form-select`, `ms-*`/`me-*`, `visually-hidden`, `btn-close`, `text-body-secondary`. Los estados y avisos usan clases propias (`.sy-estado`, `.sy-aviso`) para verse igual en ambas versiones.

## 8. CSS del plugin

El bloque `.sy-*` de `estilos.css` es la semilla del futuro `styles.css` (unas 130 líneas). Reglas:

- Solo variables CSS y clases planas. Sin SCSS propio, sin `!important`, sin selectores que toquen el tema. El botón principal se colorea con su clase propia (`.btn.sy-btn-principal`), nunca reescribiendo `.btn-primary`.
- Todo bajo `.path-local-syllabus` cuando pase al plugin.
- Nada depende de la ruta física del plugin (sin `url()` a archivos).
- El bloque `.cv-*` no pasa al plugin: solo existe para que las maquetas se parezcan al campus.

## 9. Supuestos por confirmar

| ID | Supuesto | Cómo se confirma |
| --- | --- | --- |
| S1 | Los colores salen de capturas, no del manual de marca. | CREA o Comunicaciones |
| S2 | ~~El botón primario sería teal; hoy el `$primary` del tema es azul `#5470B0`.~~ | Resuelto en D-041 |
| S3 | El tema carga Roboto Condensed para todo el sitio. | Inspección del Moodle local |
| S4 | El plugin tiene entrada propia en el menú principal («Syllabus»): `local_syllabus_extend_navigation` o ítem de menú personalizado. | Decisión de diseño (fase 3) |
| S5 | Moodle 4.5 acepta la sintaxis BS5 usada aquí mediante su capa de compatibilidad. | Prueba en Moodle 4.5 y 5.3 |
| S6 | 1.890 px es la referencia de escritorio. | Alejandro |
