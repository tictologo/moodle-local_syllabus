# Guía de diseño de interfaces · Syllabus

**Versión:** 0.1 · borrador para revisión de Alejandro
**Fecha:** 2026-11-28
**Alcance:** interfaces de `local_syllabus` dentro del campus virtual (Moodle 4.5 base, verificado en 5.3).
**Fuente:** tres capturas del campus compartidas por Alejandro (área personal, curso y página en blanco). Los datos de los ejemplos son **ficticios**.

| Archivo | Para qué sirve |
| --- | --- |
| `README.md` | Esta guía: reglas, tokens, componentes y su equivalente en Moodle. |
| `guia-visual.html` | Vista previa con todos los componentes en vivo. |
| `plantilla-base.html` | Header del campus sobre la página en blanco. Base de toda maqueta por módulo. |
| `estilos.css` | Tokens y clases. Bloque `.cv-*` = emulación del tema (solo maquetas). Bloque `.sy-*` = semilla del `styles.css` del plugin. |

Las maquetas por módulo empiezan después de la Puerta 1 (1 de diciembre), con reglas e historias depuradas. Cada maqueta copia `plantilla-base.html` a `docs/maquetas/<modulo>/<pantalla>.html` y solo cambia el contenido de `<main id="sy-contenido">`.

---

## 1. Principios

1. **Moodle primero.** Si existe un componente core (formslib, Report Builder, `core/modal`, `core/notification`, `core/action_menu`, `tabtree`), se usa. El plugin solo aporta tintes, estados y unas pocas plantillas propias.
2. **Blanco y aire.** Tarjetas blancas sobre el fondo cálido del tema, bordes casi invisibles, una sombra mínima. Un solo botón primario por pantalla.
3. **Estado siempre visible.** Todo registro con flujo muestra su estado con icono y texto, nunca solo con color (WCAG 1.4.1).
4. **Jerarquía tipográfica.** El orden lo dan el tamaño y el peso de Roboto Condensed; el color se reserva para significado.
5. **El plugin no pinta el campus.** Header, fuente, colores semánticos y botones los define el tema. El plugin hereda; no sobrescribe.

## 2. Color

Valores muestreados de las capturas. **Supuesto S1:** no hay manual de marca a la mano; se confirman con CREA o Comunicaciones antes de la Puerta 3.

### Marca y estructura

| Token | Valor | Uso | Contraste |
| --- | --- | --- | --- |
| `--sy-teal` | `#007898` | "Campus" del logo, enlaces de navegación, foco | 5,1:1 sobre blanco |
| `--sy-petroleo` | `#004458` | Títulos de página (como el saludo del área personal) | 10:1 sobre fondo |
| `--sy-naranja` | `#F39200` | Subrayado de navegación activa, detalles | 2,35:1 · **nunca texto** |
| `--sy-naranja-tab` | `#E47C20` | Borde superior de la pestaña activa | decorativo |
| `--sy-azul-accion` | `#5470B0` | Botón primario. **Supuesto S2:** es el `$primary` del tema | 4,9:1 con texto blanco |
| `--sy-noche` | `#143444` | Banda de la ficha de entidad | 13:1 con texto blanco |
| `--sy-amarillo` | `#FCDC78` | Badge de tipo sobre la banda oscura | 9,8:1 con `--sy-noche` |

### Neutros

| Token | Valor | Uso |
| --- | --- | --- |
| `--sy-fondo` | `#F8F8F6` | Fondo de página (lo pone el tema) |
| `--sy-superficie` | `#FFFFFF` | Tarjetas, tablas, formularios |
| `--sy-borde` / `--sy-borde-suave` | `#E6E5E0` / `#EFEEEA` | Separadores y contornos |
| `--sy-texto` | `#333333` | Texto principal |
| `--sy-texto-2` | `#6B6B66` | Descripciones y metadatos (5,4:1) |

### Familias de tinte

Salen de los círculos del área personal y de las franjas de recursos del curso. Cada familia tiene fondo claro y tinta AA (≥ 4,5:1) sobre ese fondo. La tinta de la captura se oscureció cuando no llegaba a AA.

| Familia | Fondo / tinta | Significado |
| --- | --- | --- |
| Ocre | `#FCF0C8` / `#8A5A00` | Pendiente, novedades, insumos |
| Lavanda | `#EEEEF8` / `#4F4F9A` | Solicitudes, envíos, alineación |
| Agua | `#E7F3F3` / `#1F6F73` | Cartas, documentos, CREA |
| Coral | `#FBE7E2` / `#A8402B` (vivo `#D85840` solo en iconos) | Devoluciones, avisos |
| Verde | `#E3F1EC` / `#1D6B5C` | Vigente, aprobado, completo |
| Gris | `#EFEFEC` / `#5C5C58` | Borrador, inactivo |

**Reglas:** los colores semánticos de Bootstrap (`primary`, `success`, `warning`, `danger`, `info`) vienen del tema y el plugin no los redefine. Los tintes van en el `styles.css` del plugin como variables bajo `.path-local-syllabus`, que es la clase que Moodle pone en el `body` de las páginas del plugin. No se escriben colores en línea en las plantillas.

## 3. Tipografía

Roboto Condensed en toda la interfaz. **Supuesto S3:** el tema ya la declara como fuente del sitio; el plugin no la carga. Si no fuera así, se corrige en el tema.

| Rol | Tamaño / peso | Ejemplo |
| --- | --- | --- |
| Título de página | 30 px (1,875 rem) / 600, petróleo | Cartas descriptivas |
| Título de sección | 24 px / 600 | Plan de estudios 2024 |
| Título de tarjeta o ficha | 20 px / 600 (ficha: 28 px / 700, mayúsculas) | Matemáticas básicas · 10103A |
| Navegación | 18 px / 400 | Área personal |
| Cuerpo | 16 px / 400 | Párrafos, celdas, campos |
| Etiqueta (eyebrow, cabecera de tabla, badge) | 13 px / 600, mayúsculas, tracking 0,05–0,08 em | DEPARTAMENTO DE CIENCIAS BÁSICAS |
| Metadatos | 13 px / 400, texto 2 | Actualizada el 13 de agosto de 2026 |

Códigos de versión y cifras en columnas con `font-variant-numeric: tabular-nums`. La versión curricular se escribe `10103A` y la revisión como sufijo menor `r2` (glosario: letra = versión, número = revisión). Nunca "v2.0".

## 4. Iconografía

Font Awesome 6 Free, el set que trae Moodle desde 4.3. Línea (*regular*) en la barra y en metadatos; sólido (*solid*) dentro de círculos, franjas y estados. Un concepto, un icono.

| Concepto | Clave pix | Icono FA |
| --- | --- | --- |
| Programa | `i/programa` | `fa-graduation-cap` |
| Departamento | `i/departamento` | `fa-building-columns` |
| Plan de estudios | `i/plan` | `fa-sitemap` |
| Asignatura | `i/asignatura` | `fa-book` |
| Carta descriptiva | `i/carta` | `fa-file-lines` |
| RAP / alineación curricular | `i/alineacion` | `fa-bullseye` |
| Insumos | `i/insumos` | `fa-layer-group` |
| Equipo académico | `i/equipo` | `fa-users` |
| Aprobación | `i/aprobacion` | `fa-stamp` |
| Solicitud a CREA | `i/solicitud` | `fa-paper-plane` |
| Versión curricular | `i/version` | `fa-code-branch` |
| Historial | `i/historial` | `fa-clock-rotate-left` |
| Devolver | `i/devolver` | `fa-rotate-left` |
| Fijado al paquete / bloqueado | `i/fijado` | `fa-lock` |
| Vigencia de asignación | `i/vigencia` | `fa-calendar` (regular) |

**En Moodle:** se registran en `local_syllabus_get_fontawesome_icon_map()` de `lib.php` (`'local_syllabus:i/carta' => 'fa-file-lines'`) y se pintan con `{{#pix}} i/carta, local_syllabus, alt {{/pix}}` o `$OUTPUT->pix_icon()`. Editar, borrar, descargar, buscar y "más acciones" usan iconos core. Icono decorativo con `aria-hidden`; si el icono es la única etiqueta, lleva texto accesible.

## 5. Espaciado y distribución

- **Escala:** la de Bootstrap con base 4 px: 4, 8, 16, 24, 48 (`1` a `5`). Relleno de tarjeta 24 px; separación entre tarjetas 16 px; entre secciones 48 px.
- **Radios:** tarjetas, ficha y modales 8 px; botones y campos 6 px; badges 4 px.
- **Sombra:** una sola, muy suave. Ninguna tarjeta flota más que otra.
- **Esquema de pantalla:** header del campus (tema) → migas → eyebrow + título + acciones → ficha de entidad (si la pantalla trata de un solo registro) → pestañas del módulo → contenido en tarjeta blanca.
- **Anchos:** tablas y tableros usan todo el ancho de la región principal; formularios y lectura de cartas se limitan a unos 960 px.
- **Rejilla:** la de Bootstrap. Tarjetas de acceso en 4 columnas (xl), 2 (sm), 1 (móvil). Tarjetas de recurso en 3 / 2 / 1.
- **Supuesto S6:** la captura de 1.890 px es la referencia de escritorio; todo debe funcionar también a 390 px.

## 6. Componentes

| Componente | Cuándo | En Moodle | Plantilla del plugin |
| --- | --- | --- | --- |
| Encabezado de página | Toda pantalla | `$PAGE->set_heading()`, navegación de página para migas; acciones con botones y `core/action_menu` | `local_syllabus/page_header` (si core no basta) |
| Ficha de entidad | Pantalla de un registro: asignatura, carta, entrega, solicitud | Plantilla propia con clases Bootstrap | `local_syllabus/entity_header` |
| Pestañas con icono | Apartados de un registro | `tabtree` / `core/tabtree`; en móvil, navegación terciaria con `\core\output\select_menu` | — |
| Tarjeta de acceso | Inicio del plugin, por módulo | `.card` + `stretched-link` | `local_syllabus/card_access` |
| Tarjeta de recurso | Insumos, archivos, recursos | `.card`; archivos con File API y `moodle_url::make_pluginfile_url()` | `local_syllabus/card_resource` |
| Barra de herramientas | Encima de listas | Búsqueda y filtros del Report Builder | — |
| Tabla | Listas de trabajo con estado | `\core_reportbuilder\system_report`; casos simples `flexible_table` / `html_table` con `generaltable`; `core/paging_bar` | — |
| Badge de estado | Todo registro con flujo | Equivale a `.badge`; el estado llega del servidor | `local_syllabus/status_badge` |
| Línea de flujo | Cabecera de carta, entrega o solicitud | Lista ordenada con clases propias | `local_syllabus/workflow_steps` |
| Formulario | Toda captura de datos | `moodleform` con `addRule`, `addHelpButton`, `add_action_buttons()`; en ventana, `core_form/modalform` | — (no se maquetan a mano) |
| Aviso | Resultado de una acción, advertencia | `\core\notification`, `redirect()` con mensaje; en JS `core/notification` | — |
| Anuncio | Avisos del periodo en el inicio | Lista con icono en círculo | `local_syllabus/notice_list` |
| Confirmación | Aprobar, devolver, enviar, revocar | `core/modal_save_cancel` o `core_form/modalform` | — |
| Rúbrica de suficiencia | Valoración de una entrega | `.table` | `local_syllabus/sufficiency_rubric` |
| Avance de temáticas | Entrega, tablero | `.progress` | `local_syllabus/progress_topics` |
| Estado vacío | Lista sin registros | Texto + acción (deshabilitada si no aplica) | `local_syllabus/empty_state` |

### Estados de flujo

Un estado, una familia de tinte, un icono y una palabra del glosario. El estado lo decide el servidor; la interfaz nunca lo infiere de los botones visibles (contratos v13, sección 01).

| Estado | Familia | Icono | Aplica a |
| --- | --- | --- | --- |
| Borrador | Gris | `fa-pen` | Carta, entrega, solicitud, plan |
| Pendiente | Ocre | `fa-hourglass-half` | Carta, entrega |
| Devuelta | Coral | `fa-rotate-left` | Carta, entrega, solicitud |
| Vigente | Verde | `fa-circle-check` | Carta (única revisión que rige) |
| Aprobada | Verde | `fa-circle-check` | Entrega |
| Enviada | Lavanda | `fa-paper-plane` | Solicitud |
| Aceptada por CREA | Agua | `fa-inbox` | Solicitud |
| Histórica | Contorno gris | `fa-box-archive` | Revisión anterior de carta |
| No disponible | Contorno punteado | `fa-plug-circle-xmark` | Estado externo de Virtualización sin respuesta (CA-16) |

### Reglas de interacción

- Una acción que el usuario no puede hacer por permiso o estado se muestra deshabilitada con la razón (tooltip o texto), o no se muestra si revelarla filtra información. El permiso se evalúa siempre en el servidor.
- Los botones dicen la acción: «Aprobar», «Devolver», «Remitir para aprobación». Nunca «Aceptar» ni «OK».
- Las decisiones que no se deshacen (aprobar, devolver, enviar a CREA) piden confirmación en modal y, si aplica, observaciones obligatorias.
- Fechas en formato largo del idioma de Moodle (`userdate()`), en la zona horaria institucional.
- Rúbrica de suficiencia: cinco criterios con Suficiente / Parcial / Insuficiente, dos críticos marcados, sin promedio (RN-INS-44, RN-INS-45). El avance muestra su denominador y no equivale a calidad (RN-INS-33, RN-INS-43).

## 7. Compatibilidad Bootstrap 4.5 → 5.3

**Supuesto S5:** Moodle 4.5 trae Bootstrap 4.6 con un puente de compatibilidad que acepta parte de la sintaxis de Bootstrap 5 (`data-bs-*` y varias utilidades); Moodle 5.x trae Bootstrap 5.3. Las maquetas usan Bootstrap 5.3. Antes de la Puerta 3 se verifica en el Moodle 4.5 local qué clases de esta guía funcionan y lo que no se registra en `docs/hoja-de-ruta-5.3.md`.

Clases a vigilar en 4.5: `text-bg-*`, `bg-*-subtle`, `progress-stacked`, `form-select`, `ms-*`/`me-*`, `visually-hidden`, `btn-close`. Por eso los estados usan clases propias (`.sy-estado`) y no `text-bg-*`: así se ven igual en ambas versiones.

## 8. CSS del plugin

El bloque `.sy-*` de `estilos.css` es la semilla del futuro `styles.css` (unas 150 líneas). Reglas:

- Solo variables CSS y clases planas. Sin SCSS propio, sin `!important`, sin selectores que toquen el tema.
- Todo bajo `.path-local-syllabus` cuando pase al plugin.
- Nada depende de la ruta física del plugin (sin `url()` a archivos).
- El bloque `.cv-*` no pasa al plugin: solo existe para que las maquetas se parezcan al campus.

## 9. Supuestos por confirmar

| ID | Supuesto | Cómo se confirma |
| --- | --- | --- |
| S1 | Los colores salen de capturas, no del manual de marca. | CREA o Comunicaciones |
| S2 | `#5470B0` es el `$primary` del tema del campus. | Configuración del tema en el Moodle local |
| S3 | El tema carga Roboto Condensed para todo el sitio. | Inspección del Moodle local |
| S4 | El plugin vive en el contexto del sistema con entrada propia en la navegación principal («Syllabus»). Pendiente de decidir entre `local_syllabus_extend_navigation` y un ítem de menú personalizado. | Decisión de diseño (fase 3) |
| S5 | Moodle 4.5 acepta la sintaxis BS5 usada aquí mediante su puente de compatibilidad. | Prueba en Moodle 4.5 y 5.3 |
| S6 | 1.890 px es la referencia de escritorio. | Alejandro |
| S7 | Las pestañas con icono de color del curso vienen del formato de curso del campus, no del core. | Inspección del Moodle local |
