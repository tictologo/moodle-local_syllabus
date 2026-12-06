# Hoja de ruta de ajustes tras el recorrido guiado (propuesta)

Estado: **aprobada por Alejandro el 5 dic 2026 (D-102), con las recomendaciones de la sección 4.** Siguiente: bloque L. Fuentes: informes de Antigravity A a F (`docs/revisiones/antigravity/`), D-100 y D-101, y el registro consolidado de `docs/pruebas/hoja-de-ruta-revision-humana.md`.

## 1. Qué dejó el recorrido

- 43 pantallas y 11 de 12 pruebas negativas revisadas, sin bloqueantes. N9 (usuario sin asignaciones) queda para la pasada final.
- **Vocabulario** (aprobado casi todo): nuevo nombre, fuera el lema, «curso» en lugar de «asignatura» (también en inglés), «Resultados de aprendizaje del programa», trato de «usted», pestañas de catálogos (RA-006 a RA-012), estado vacío de solicitudes por unidad. Falta definir cómo llamar a «Revisión fijada» (RE-003).
- **Lógica**: un solo cambio de fondo, el desarrollo temático de P-081 (RD-003 a RD-005). El resto son correcciones pequeñas (sección 3, bloque L).
- **Interfaz**: unas 50 mejoras aceptadas, todas de presentación. Las de mayor peso: paquete académico (P-093), matriz de articulación y pestañas del plan (P-051), editor de carta con estado por apartado, tablas con filtros y buscador, tarjetas de indicadores, inicio con tarjetas y fondo transparente.

## 2. Un agente o varios

Recomiendo **una sola línea de trabajo, en sesiones secuenciales con traspaso** (no en paralelo). Los bloques comparten `lang/es`, `lang/en`, `styles.css` y plantillas, así que dos sesiones a la vez producirían conflictos, y cada una necesitaría la misma lectura de contexto. Reparto de modelos para cuidar los tokens:

| Tipo de trabajo | Modelo y esfuerzo |
| --- | --- |
| Cadenas, vocabulario, glosario, estados vacíos | Sonnet, medio |
| Plantillas Mustache, renderer y CSS acotado a `.local-syllabus .sy-*` | Sonnet, medio |
| Cambio de lógica y esquema de insumos, permisos del paquete, pruebas de permisos | Opus, alto |
| Revisión de cada PR (`control-calidad`) | Opus, alto |

## 3. Bloques, orden y dependencias

| Bloque | Contenido | Depende de | Esfuerzo | Modelo |
| --- | --- | --- | --- | --- |
| **L · Decisiones y lógica menor** | Registrar D-102 (insumos, ver sección 4); alertas pendientes de D-100; nombre de «Revisión fijada»; sembrar un RAI verificado en `seed_pilot`; criterio de `approvals.php?unitid=` ajeno; nota en la aprobación en lote; confirmar si marcar fuente o agregar recurso revierte «Desarrollada»; filtros y buscador faltantes de `units.php` y `team.php` si se aprueban | Aprobación de esta hoja | 0,5 sesión | Sonnet, con revisión Opus de lo que toque permisos |
| **V · Vocabulario** | `lang/es` y `lang/en`: nombre, lema, curso, RAP, usted, pestañas de catálogos, estados vacíos, ajustes, notificaciones; glosario y `glosario-visible.md`; textos de Behat | L (nombre de «Revisión fijada») | 1 sesión | Sonnet, medio |
| **I · Insumos (P-081)** | Reordenar desarrollo disciplinar, sección opcional de contexto y aplicación, pregunta orientadora obligatoria, retirar la justificación de ausencia, campo «Recursos educativos sugeridos»; paso de actualización, privacidad, paquete CREA y contrato con Virtualización; PHPUnit y Behat | D-102 aprobada | 1 sesión | Opus, alto |
| **U1 · Inicio, catálogos, unidades y equipo** | P-001 a P-031: tarjetas con sombra y fondo transparente, pestañas de catálogos en una fila, columna de acciones vacía, filtros y buscadores | V | 1 sesión | Sonnet, medio |
| **U2 · Programa, plan, cursos y carta** | P-040 a P-073: pestañas del plan, matriz sin solapamiento, casillas de RAP en la tabla de objetivos, editor con estado por apartado, bandeja con píldoras, acta, lote, vista previa al duplicar | V, I | 1 a 1,5 sesiones | Sonnet, medio |
| **U3 · Insumos, CREA, seguimiento, indicadores y alertas** | P-080 a P-121: paquete académico en secciones de ancho completo, metadatos colapsables, descarga directa autorizada, tarjetas KPI, filtros, compactar «No disponible», botones rápidos | V, I | 1,5 sesiones | Sonnet, medio; paquete y descarga con revisión Opus |
| **Q · Cierre** | Segunda pasada de Antigravity solo visual (H9), N9, revisión en Moodle 5.3 (H10), hoja de ruta 5.3, versión 1.1.0, ZIP | Todos | 1 sesión | Sonnet para la bitácora, Opus para la revisión final |

Orden: **L → V → I → U1 → U2 → U3 → Q.** Total estimado: 7 a 8 sesiones de unas 5 horas. V e I no dependen entre sí, pero conviene hacer V primero para que los bloques visuales ya salgan con el vocabulario final y no haya que tocar cada plantilla dos veces.

Reglas de cada bloque: un PR por bloque, batería oficial en verde en 4.5 y 5.3 antes de fusionar (nada de desactivar pruebas), cada prueba nueva cita sus criterios, versión menor `1.0.x` por bloque y `1.1.0` al cerrar, traspaso al terminar cada sesión. Los bloques U cumplen la guía de diseño v0.5 (cuatro colores, Roboto Condensed, iconos de silueta), el CSS queda acotado y no usa `data-bs-*` ni `min()` (lo rechaza stylelint de 5.3).

### Resultado del bloque L (5 dic 2026)

- Hecho: D-102 registrada; `cli/seed_pilot.php` siembra dos RAI verificados (RAI-1 y RAI-2) para poder relacionar un resultado del programa; «Revisión fijada» pasa a «Versión de la carta enviada» (se aplica en el bloque V).
- `approvals.php?unitid=` ajeno: se deja como está. El filtro solo acota la vista, no filtra datos de otras unidades ni es un permiso; se ignora sin denegar.
- La nota de la aprobación en lote, los filtros de `units.php` y `team.php` y la regla de «Desarrollada» pasan a los bloques U2, U1 e I, donde se toca esa pantalla.

### Resultado del bloque I (5 dic 2026)

- Desarrollo temático (P-081) según D-102: «Desarrollo disciplinar» arriba y obligatorio; «Contexto y aplicación (opcional)» con «Pregunta orientadora» obligatoria y contextualización, ejemplificación y aplicación opcionales; se retira la justificación de ausencia (la columna `absencejustif` se conserva, oculta y sin exportar); campo nuevo «Recursos educativos sugeridos» (`suggestedres`, esquema 2026120501, versión 1.0.4). Los mínimos para marcar «Desarrollada» pasan a ser solo pregunta orientadora y desarrollo disciplinar; las temáticas ya desarrolladas conservan su estado.

### Resultado del bloque U1 (5 dic 2026)

- Inicio: fondo del contenido transparente y unidades como tarjetas con sombra sutil (RA-004, RA-005). Catálogos: pestañas en una sola fila con desplazamiento horizontal y columna «Acciones» oculta cuando no hay acciones (RA-013, RA-014). Unidades y equipo: búsqueda y filtro por tipo (`page::filter_bar`), solo como vista. Versión 1.0.5, sin cambios de esquema.
- Queda para la pasada visual con Antigravity: selector compacto por unidad en el inicio (opción de F), márgenes y contenedor de los formularios (RA-015 a RA-020) y el ancho del nombre largo en el menú principal.

### Resultado del bloque U2 (6 dic 2026)

- Plan: pestañas «Malla y cursos», «Matriz de articulación» y «Aprobación y verificación» (`?tab=`); «Sin contribución» deja de usar el recuadro de estado vacío y ya no se superpone en la matriz (RB-007, RB-008). Contribución a los RAP: casillas visibles por objetivo, con su estado, en lugar de la tabla duplicada y el selector (RC-005).
- Carta: estado «Con contenido» / «Pendiente» por apartado en la navegación del editor (RC-001); resumen de lo que se remite (RC-002); bloque enmarcado de estrategias en la aprobación (RC-004); código resultante según la clasificación al abrir una revisión (RC-006); conteos por carta de origen al crear desde otra (RC-007). Tuteo restante pasa a «usted» (C-1).
- Bandeja: píldora de advertencias y nota de que la aprobación agrupada solo cubre entregas (RC-003, RC-008; D-095, D-102).
- Pendiente para la pasada visual con Antigravity: vista previa dinámica sin recargar (hoy es una tabla/lista estática), acceso directo a solicitudes desde la malla, nivel junto al código en el buscador de requisitos, resumen numérico en la cabecera del plan, separación de acciones de flujo y mantenimiento (RB-003 a RB-006, RB-009). Verificar con un caso concreto el posible cambio de tipo en requisitos (técnico 2): el código y las pruebas lo mapean bien.
- Versión 1.0.6, sin cambios de esquema.

### Resultado del bloque U3 (6 dic 2026)

- Paquete académico: cada bloque es una tarjeta de ancho completo; identificadores, huellas y referencias de archivo quedan plegados en «Datos técnicos»; los archivos de los recursos se descargan con enlace directo por el mismo camino autorizado del paquete (versión fijada, permiso de descarga y huella; no se abre ninguna ruta nueva) (RE-005, RE-006, hallazgo técnico 1 de E).
- Indicadores en tarjetas (RE-012). Seguimiento con buscador, filtro por etapa y una sola celda «No disponible» cuando CREA no reporta (RE-010, RE-011). Lista de verificación con enlace a los insumos del curso (RE-004). Alertas del inicio con la fecha en negrita y atajo «Asignar responsable académico» para quien puede otorgarlo (RE-013). Asistente de migración con píldoras por categoría y botón «Migrar entrega» (RD-007). Etiqueta de solo lectura institucional en la lista de unidades (RF-002).
- Pendiente para la pasada con Antigravity (bloque Q): tarjetas de métricas y entrega activa resaltada en insumos (RD-001), pestañas de recursos, fuentes y comentarios y botones directos de fuente (RD-002), tabla de la rúbrica (RD-006), lista dinámica de insumos exigidos en la solicitud (RE-002), enlace a la versión 2 del paquete desde la admisión, tarjetas de verificaciones y de excepción (RE-008, RE-009), resaltar diferencia sustantiva en el proyecto (RE-011).
- Versión 1.0.7, sin cambios de esquema.

### Resultado del bloque Q (6 dic 2026)

- Pasada visual de Antigravity en 4.5 y 5.3 (informe de 11 hallazgos, PR #102). Aplicado en 1.1.0: N9 en `units.php` ahora da la denegación genérica sin asignaciones ni permiso de lectura (H-01); la etiqueta de solo lectura institucional incluye al administrador del sitio (H-02); filtros sin separar etiqueta y control, con `form-select` o `custom-select` por rama (H-03, H-04); sin desborde en móvil de la ficha y del asistente de migración, y tablas de catálogos con desplazamiento propio (H-05, H-06); `tracking.php` sin unidad ofrece la unidad única o la lista (H-07); el selector móvil de apartados lleva el estado y la píldora no se desalinea (H-08); cuatro cadenas de vocabulario y concordancia (H-09); métricas de la entrega como tarjetas (H-11, RD-001).
- Queda para una iteración posterior (sin decidir con Alejandro): tabla de la rúbrica, pestañas de recursos, fuentes y comentarios, entrega activa resaltada, lista dinámica de insumos exigidos, selector compacto de unidad en el inicio, resumen numérico del plan, y el acceso de `pilot_sofia` a `indicators.php` (H-10: CA-SEG-13.4 solo nombra a los responsables de unidad y a Recepción CREA; hace falta decidir si el gestor curricular también lee indicadores).
- Versión 1.1.0, sin cambios de esquema.

## 4. Decisiones que necesitaron a Alejandro (resueltas en D-102)

1. **Aprobar esta hoja de ruta** (orden, un solo agente por sesiones).
2. **D-102, desarrollo temático.** Propuesta tomada de RD-003 a RD-005: «Desarrollo disciplinar» obligatorio arriba; «Contexto y aplicación (opcional)» con «Pregunta orientadora» obligatoria y «Contextualización», «Ejemplificación» y «Aplicación» opcionales; se elimina «Justificación académica de la ausencia de ejemplificación y aplicación»; campo nuevo «Recursos educativos sugeridos». Preguntas que cambian el resultado:
   - ¿Qué pasa con los textos de justificación ya guardados? Propongo conservarlos en la base, ocultos en la interfaz, y no exportarlos.
   - Si la pregunta orientadora pasa a obligatoria, ¿las temáticas ya «Desarrolladas» sin ella se vuelven «En desarrollo»? Propongo que no cambien de estado y que la regla rija desde la nueva versión.
   - ¿«Recursos educativos sugeridos» viaja en el paquete a CREA? Propongo que sí, como contexto del insumo.
3. **Nombre de «Revisión fijada»** (RE-003). Opciones: «Versión de la carta enviada», «Versión de carta enviada a CREA» o «Revisión enviada». Recomiendo «Versión de la carta enviada», porque coincide con el vocabulario de versión y revisión del glosario.
4. **Alertas de D-100 aún abiertas:** D-010 y D-011 (identidad de la asignatura por código de cinco dígitos) hablan de «asignatura»; el glosario y los casos de Behat que buscan texto cambian con «curso»; «curso» puede confundirse con el curso de Moodle (se resuelve con «entorno virtual»). Propongo cerrarlas en el bloque V actualizando el glosario.
5. **Aprobación en lote de cartas** (RC): hoy solo cubre entregas. ¿Es lo diseñado (D-095) o se quiere extender? Propongo mantenerlo y añadir la nota.

## 5. Verificación normativa

Ningún ajuste cambia reglas con base en el Decreto 1330/2019 ni en el 0529/2024. Sí conviene anotar en el glosario que «curso» sustituye a «asignatura» solo en la interfaz, mientras la normativa del MEN usa «asignatura» y «actividad académica» en los registros y documentos oficiales; los textos que citan norma o van a documentos del MEN no deben cambiar sin revisión. El campo «Recursos educativos sugeridos» no toca normativa. No se inventan datos oficiales.

## 6. Qué no se hace

- No se implementa nada antes de la aprobación.
- No se cambia el nombre interno `local_syllabus`, las tablas ni el contrato con Virtualización (D-100).
- Las mejoras visuales que Antigravity dejó «como opción» (por ejemplo, selector compacto por unidad en el inicio) se presentan a Alejandro al empezar el bloque correspondiente, no antes.
