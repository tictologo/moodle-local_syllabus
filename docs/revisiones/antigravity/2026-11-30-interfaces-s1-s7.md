# Revisión independiente de interfaces · S1 a S7 (`local_syllabus`)

- **Fecha:** 2026-11-30 (sesión ejecutada 2026-11-29 en horario local América/Bogotá)
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen
- **Tarea:** Revisión independiente de interfaz, accesibilidad, diseño responsive, vocabulario y permisos por perfil del plugin `local_syllabus` (S1–S7).
- **Versión y commit revisados:** `0.7.0` (`2026112910`) · commit en `main`: `d6ccfe6d74888e1bc7c80a195dfa998ebb4d6e2c` (`docs: reportar revision de seguridad S5-S7 (#43)`), con los datos piloto cargados desde `local/syllabus/cli/seed_pilot.php --confirm`.
- **Navegador y tamaños probados:** Navegador integrado (Chromium) sobre `https://localhost/moodle` (Moodle 4.5, tema `bambuco`). Resoluciones probadas: escritorio (`1280×800` / `1450×1277`) y móvil/tableta (`767×800`, `414×800`, `360×800`).
- **Datos existentes en el sitio:** Escenario piloto `create_pilot()` completo: los 7 usuarios `pilot_*` (`pilot_sofia`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_carlos`, `pilot_julian`, `pilot_tomas`), unidades `101 · Administración de Empresas` (programa) y `104 · Ciencias Básicas` (departamento), asignaturas `10106 · Gestión de proyectos`, `10401 · Matemáticas básicas` y `10402 · Estadística`, cartas descriptivas en borrador `10106A r1` y `10401A r1`, y catálogos precargados en estado `Verificado / Activa`. Sin referentes curriculares, RAP, planes de estudio ni aprobaciones pendientes en la base inicial.

---

## Resumen

| Severidad | Cantidad |
| --- | --- |
| Bloqueante | 0 |
| Mayor | 9 |
| Menor | 7 |
| Sugerencia | 1 |
| **Total** | **17** |

**Cinco pantallas con más problemas:**
1. `local/syllabus/index.php` (iconos pegados al texto, badge `Próximamente` ilegible, módulos S5–S7 aún marcados como `Próximamente`, sin migas de pan).
2. `local/syllabus/catalogs.php` (sin `.sy-btn-principal`, sin botones `.sy-acc-*` ni `aria-label`/`title`, columna de acciones sin `<th>`, tabla rayada, badge verde sólido, pestañas `nav-tabs` altas en móvil).
3. `local/syllabus/team.php` (sin `.sy-btn-principal`, acciones de fila en texto plano sin `.sy-acc-*` ni nombre accesible, columna de acciones sin `<th>`, áreas táctiles `< 44 px`).
4. `local/syllabus/mywork.php` (badge `Programada` con bajo contraste, enlace activo a `syllabus.php` que lleva a 404 en `pilot_carlos`, sin migas de pan).
5. `local/syllabus/syllabus.php` (sin migas de pan, estado `Borrador` sin icono de silueta, barra lateral de 12 apartados muy alta en móvil antes del contenido).

---

## Hallazgos

### AG-01 · Ausencia de clase `.sy-btn-principal` en botones primarios
- **Severidad:** Mayor
- **Ruta:** Transversal en `units.php`, `unit_edit.php`, `unit.php`, `team.php`, `assignment_edit.php`, `referents.php`, `referent_edit.php`, `rap_edit.php`, `plans.php`, `plan_edit.php`, `subjects.php`, `subject_edit.php`, `registration_edit.php`, `syllabus_section.php`, `syllabus_item.php`, `catalogs.php`, `catalog_edit.php` (navegación desde `index.php`).
- **Rol:** Todos los roles con botones primarios (`pilot_sofia`, `pilot_laura`, `pilot_andres`, `pilot_tomas`).
- **Captura:** [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png)
- **Referencia incumplida:** D-041; Guía de diseño v0.5, secciones 2 y 8.
- **Qué se vio frente a lo esperado:** Todos los botones principales del plugin usan únicamente `.btn.btn-primary` sin la clase `.sy-btn-principal`, y `styles.css` tampoco define `.sy-btn-principal`. En el sitio local se ven teal porque el tema `bambuco` ya estiliza `.btn-primary` en teal, pero en Boost estándar o Moodle 5.3 se pintarían en el azul del tema (`#5470B0`).
- **Recomendación:** Definir `.local-syllabus .btn.sy-btn-principal` en `styles.css` según `estilos.css` y añadir `sy-btn-principal` al botón primario único de cada pantalla.

### AG-02 · Acciones de fila sin botones pastel `.sy-acc-*` ni nombre accesible
- **Severidad:** Mayor
- **Ruta:** `team.php?unitid=2`, `subjects.php?unitid=1`, `subjects.php?unitid=2`, `catalogs.php` (navegación desde `unit.php` e `index.php`).
- **Rol:** `pilot_sofia`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_tomas`.
- **Captura:** [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png)
- **Referencia incumplida:** D-068; Guía de diseño v0.5, sección 2; WCAG 2.1 AA (4.1.2 Nombre, función, valor).
- **Qué se vio frente a lo esperado:** Las acciones de fila (`Ampliar o cambiar el fin`, `Retirar`, `Carta descriptiva`, `Editar`, `Archivar`, `Borrar`) se muestran como enlaces de texto plano con `class="mr-2"` o sin clase, sin los botones de icono pastel (`.sy-acc-*`) ni `aria-label` / `title` (aunque las clases `.sy-acc` ya existen parcialmente en `styles.css`).
- **Recomendación:** Renderizar las acciones de fila con los botones de icono de silueta y fondo pastel definidos en D-068, incluyendo `aria-label` y `title` descriptivos.

### AG-03 · Badge `Programada` en `mywork.php` con contraste insuficiente
- **Severidad:** Mayor
- **Ruta:** `mywork.php` (desde tarjeta *Mi trabajo* en `index.php`).
- **Rol:** `pilot_carlos`, `pilot_julian`.
- **Captura:** [07-mywork-carlos.png](capturas/2026-11-30/07-mywork-carlos.png)
- **Referencia incumplida:** WCAG 2.1 AA (1.4.3 Contraste mínimo); Guía de diseño v0.5, sección 6 (*Estados de flujo*).
- **Qué se vio frente a lo esperado:** La insignia `Programada` usa `badge bg-info text-dark`, lo que produce texto oscuro sobre fondo azul/teal oscuro (`bg-info`), resultando difícil de leer e incumpliendo el formato de píldora blanca con contorno gris e icono de silueta.
- **Recomendación:** Reemplazar por la píldora blanca estándar con contorno gris, icono de silueta y texto oscuro (`#333333`) definido en la guía v0.5.

### AG-04 · Enlace activo a `syllabus.php` en asignación `Programada` lleva a error 404
- **Severidad:** Mayor
- **Ruta:** `mywork.php` → clic en `10401 Matemáticas básicas` (`syllabus.php?subjectid=2`).
- **Rol:** `pilot_carlos` (frente a `pilot_julian`, donde es texto plano).
- **Captura:** [07-mywork-carlos.png](capturas/2026-11-30/07-mywork-carlos.png), [08-acceso-denegado-julian.png](capturas/2026-11-30/08-acceso-denegado-julian.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Reglas de interacción*: una acción no disponible por estado se deshabilita o no se enlaza).
- **Qué se vio frente a lo esperado:** En `mywork.php` de `pilot_carlos`, cuya asignación está `Programada` (`2027-02-01` a `2027-03-31`), la asignatura `10401 Matemáticas básicas` aparece como enlace azul clicable, pero al abrirla devuelve HTTP 404 `error:accessdenied`. En `pilot_julian` (también `Programada`) se muestra como texto plano sin enlace.
- **Recomendación:** Mostrar el nombre de la asignatura sin enlace mientras la asignación esté `Programada` o vencida, o indicar claramente que estará disponible al iniciar la vigencia.

### AG-05 · Estados `Verificado` y `Borrador` no siguen el patrón de píldora blanca con silueta
- **Severidad:** Mayor
- **Ruta:** `catalogs.php` (`Verificado`), `syllabus.php` (`Borrador`).
- **Rol:** `pilot_sofia`, `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta`.
- **Captura:** [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png), [04-syllabus-edicion-laura.png](capturas/2026-11-30/04-syllabus-edicion-laura.png)
- **Referencia incumplida:** Guía de diseño v0.5, secciones 1, 2 y 6 (*Estados de flujo*); WCAG 2.1 AA (1.4.1 Uso del color).
- **Qué se vio frente a lo esperado:** En `catalogs.php`, `Verificado` usa un badge verde sólido con texto blanco (color fuera de la paleta de cuatro colores); en `syllabus.php`, `Borrador` es una píldora gris sin icono de silueta. La guía exige píldora blanca, contorno gris, icono de silueta (en teal, naranja o gris) y palabra del glosario.
- **Recomendación:** Unificar todos los estados de flujo con un componente/helper común de píldora blanca, contorno grafito claro e icono FA6 `regular`.

### AG-06 · Insignia `Próximamente` ilegible y con salto de línea en `index.php`
- **Severidad:** Mayor
- **Ruta:** `index.php` (inicio).
- **Rol:** `pilot_laura`, `pilot_andres`, `pilot_marta`.
- **Captura:** [06-index-andres.png](capturas/2026-11-30/06-index-andres.png)
- **Referencia incumplida:** WCAG 2.1 AA (1.4.3 Contraste mínimo); D-045 / ADR-012 (compatibilidad Bootstrap 4.6 y 5).
- **Qué se vio frente a lo esperado:** `templates/home.mustache` usa `badge bg-secondary text-white`. En Bootstrap 4.6 (Moodle 4.5), `bg-secondary` sin `badge-secondary` aplica un fondo gris muy claro sobre texto blanco, volviendo casi ilegible la palabra `Próximamente`. Además, en títulos largos como `Solicitudes de virtualización`, la insignia salta a la segunda línea.
- **Recomendación:** Usar una clase propia `.sy-etiqueta` (contorno grafito, texto `#6B6B66` sobre blanco) en lugar de `bg-secondary text-white`, y evitar que el título y la etiqueta queden apretados.

### AG-07 · Columnas de acciones sin cabecera `<th>` y tablas con rayas alternas
- **Severidad:** Mayor
- **Ruta:** `team.php?unitid=2` (6 `<th>` para 7 columnas), `catalogs.php` (columna de acciones sin texto en `<th>` y filas alternas rayadas).
- **Rol:** `pilot_sofia`, `pilot_andres`, `pilot_tomas`.
- **Captura:** [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 5 (*Tablas sin rayas ni fondos de cabecera*); WCAG 2.1 AA (1.3.1 Información y relaciones).
- **Qué se vio frente a lo esperado:** En `team.php?unitid=2` falta el `<th>` de la 7.ª columna (Acciones); en `catalogs.php` el último `<th>` está vacío y la tabla muestra franjas grises alternas (`table-striped`).
- **Recomendación:** Añadir `<th>Acciones</th>` en todas las tablas con acciones de fila y retirar `table-striped` (o sus estilos alternos) para dejar líneas finas sobre fondo blanco.

### AG-08 · Pestañas con estilo Bootstrap azul por defecto y bloque muy alto en móvil (`catalogs.php`)
- **Severidad:** Mayor
- **Ruta:** `unit.php?id=1`, `catalogs.php`.
- **Rol:** `pilot_sofia`, `pilot_laura`, `pilot_tomas`.
- **Captura:** [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Pestañas*: texto grafito, activa con silueta teal y subrayado naranja; en móvil, `\core\output\select_menu`).
- **Qué se vio frente a lo esperado:** Las pestañas usan el estilo estándar de Bootstrap (texto azul en la pestaña activa, sin subrayado naranja ni iconos). En `catalogs.php` a `360 px` de ancho, las 11 pestañas envueltas ocupan `400 px` de alto y empujan la tabla fuera del primer pantallazo.
- **Recomendación:** Aplicar la clase `.sy-tabs` de la guía en escritorio y usar `\core\output\select_menu` en móvil (`< 768 px`) para catálogos y pestañas extensas.

### AG-09 · Áreas táctiles menores a `44×44 px` en vistas móviles (`360`, `414` y `767 px`)
- **Severidad:** Mayor
- **Ruta:** `units.php`, `unit.php?id=1`, `team.php?unitid=2`, `subjects.php?unitid=1`, `catalogs.php`, `syllabus.php?id=2`.
- **Rol:** `pilot_sofia` (revisión responsive).
- **Captura:** [03-team-responsive-360-sofia.png](capturas/2026-11-30/03-team-responsive-360-sofia.png)
- **Referencia incumplida:** Criterio responsive del proyecto (botones táctiles de al menos `44 px`); WCAG 2.1 AA/AAA (2.5.5 Tamaño del objetivo).
- **Qué se vio frente a lo esperado:** Todos los botones `.btn` en móvil miden `36 px` de alto, las pestañas miden `36–40 px`, y los enlaces de acción en tablas miden `19 px` de alto (p. ej., `Retirar` mide `42×19 px` en `team.php`).
- **Recomendación:** Aumentar el área táctil mínima (`min-height: 44px; min-width: 44px`) en botones de acción, pestañas y enlaces de fila bajo `@media (max-width: 767.98px)`.

### AG-10 · Iconos de tarjeta pegados al título y subrayado continuo en `index.php`
- **Severidad:** Menor
- **Ruta:** `index.php` (inicio).
- **Rol:** Todos (`pilot_sofia`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_carlos`, `pilot_julian`, `pilot_tomas`).
- **Captura:** [01-index-sofia.png](capturas/2026-11-30/01-index-sofia.png), [06-index-andres.png](capturas/2026-11-30/06-index-andres.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Tarjeta de acceso*).
- **Qué se vio frente a lo esperado:** En `templates/home.mustache`, `.sy-modulo-enlace` envuelve el icono y el título sin separación (`gap` ni `margin-right`), por lo que el icono toca la primera letra del título (`Catálogos institucionales`, `Mi trabajo`, `Asignaturas comunes`, etc.) y el subrayado del enlace cruza por debajo del icono.
- **Recomendación:** Dar `display: inline-flex; align-items: center; gap: .5rem` a `.sy-modulo-enlace` y aplicar `text-decoration: underline` únicamente sobre `.sy-modulo-nombre` al hacer hover.

### AG-11 · Módulos ya implementados en S5–S7 siguen marcados como `Próximamente` en `index.php`
- **Severidad:** Menor
- **Ruta:** `index.php` (inicio).
- **Rol:** `pilot_laura`, `pilot_andres`, `pilot_marta`.
- **Captura:** [06-index-andres.png](capturas/2026-11-30/06-index-andres.png)
- **Referencia incumplida:** Consistencia funcional de S5–S7.
- **Qué se vio frente a lo esperado:** En el bloque de la unidad de `index.php`, las tarjetas *Planes de estudio*, *Asignaturas comunes* y *Cartas descriptivas* aparecen deshabilitadas con `Próximamente`, aunque todas existen y son accesibles desde `unit.php`.
- **Recomendación:** Habilitar los enlaces directos hacia `plans.php?unitid=...`, `subjects.php?unitid=...` (y mantener `Próximamente` solo para *Insumos académicos*, *Solicitudes de virtualización* y *Seguimiento*).

### AG-12 · Fila `<tr>` vacía en tabla de Historial sin registros
- **Severidad:** Menor
- **Ruta:** `unit.php?id=1&tab=history` y `unit.php?id=2&tab=history` (antes de tener eventos).
- **Rol:** `pilot_sofia`, `pilot_laura`.
- **Captura:** — (verificado en DOM sobre `unit.php?id=1&tab=history` e `id=2&tab=history`).
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Estado vacío*).
- **Qué se vio frente a lo esperado:** Cuando no hay registros en el historial de la unidad, la tabla renderiza las 4 cabeceras y una fila `<tr>` completamente vacía en `<tbody>`, en lugar de mostrar un estado vacío informativo.
- **Recomendación:** Mostrar un aviso o componente de estado vacío (*"Aún no hay movimientos registrados."*) cuando no existan filas en el historial.

### AG-13 · Ausencia de migas de pan en pantallas principales del plugin
- **Severidad:** Menor
- **Ruta:** `index.php`, `syllabus.php`, `approvals.php`, `mywork.php`, `catalogs.php`.
- **Rol:** Todos los perfiles.
- **Captura:** [02-syllabus-consolidado-sofia.png](capturas/2026-11-30/02-syllabus-consolidado-sofia.png), [04-syllabus-edicion-laura.png](capturas/2026-11-30/04-syllabus-edicion-laura.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 5 (*Esquema de pantalla*: header → migas → título) y estándares de navegación de Moodle.
- **Qué se vio frente a lo esperado:** A diferencia de `unit.php`, `team.php`, `subjects.php` y los subformularios `syllabus_section.php` / `syllabus_item.php` (que sí muestran migas de pan), `syllabus.php`, `approvals.php`, `mywork.php` y `catalogs.php` no muestran migas de pan para volver a la unidad o a Syllabus.
- **Recomendación:** Añadir `$PAGE->navbar->add(...)` en esas pantallas (por ejemplo, en `syllabus.php`: `Programas / 104 / Asignaturas / 10401`).

### AG-14 · Título principal `Syllabus` (`h1`) en grafito en lugar de petróleo `#004458`
- **Severidad:** Menor
- **Ruta:** Todas las pantallas de `local/syllabus/` (encabezado de página).
- **Rol:** Todos los perfiles.
- **Captura:** [01-index-sofia.png](capturas/2026-11-30/01-index-sofia.png), [05-catalogs-tomas.png](capturas/2026-11-30/05-catalogs-tomas.png)
- **Referencia incumplida:** Guía de diseño v0.5, secciones 2 y 3 (*Título de página: 30 px / 600, petróleo `#004458`*).
- **Qué se vio frente a lo esperado:** El `h1` superior de Moodle (`Syllabus`) hereda el color grafito del tema (`#333333`) en lugar del color petróleo institucional.
- **Recomendación:** Verificar si se aplica `.sy-titulo` o regla específica bajo `.local-syllabus` para el título de página según la guía v0.5.

### AG-15 · Atributos `data-toggle="popover"` en formularios `moodleform`
- **Severidad:** Menor
- **Ruta:** `unit_edit.php`, `assignment_edit.php`, `referent_edit.php`, `rap_edit.php`, `plan_edit.php`, `subject_edit.php`, `syllabus_section.php`, `syllabus_item.php`, `catalog_edit.php`.
- **Rol:** `pilot_sofia`, `pilot_laura`, `pilot_tomas`.
- **Captura:** — (verificado en DOM).
- **Referencia incumplida:** D-045 / ADR-012 (observación de compatibilidad).
- **Qué se vio frente a lo esperado:** Las vistas y plantillas propias de `local_syllabus` están limpias (0 atributos `data-bs-*` o `data-toggle`). Los únicos `data-toggle="popover"` detectados provienen de `addHelpButton()` del core de Moodle 4.5 (`moodleform`), por lo que en Moodle 5.3 dependerán del renderizador del core de 5.3.
- **Recomendación:** Confirmar en la futura prueba de Moodle 5.3 que el core de `moodleform` resuelve sus propios popovers sin intervención del plugin.

### AG-16 · `catalog_verify.php` y `catalog_edit.php` validan parámetros antes que permisos
- **Severidad:** Menor
- **Ruta:** `catalog_verify.php`, `catalog_verify.php?type=programtype`, `catalog_edit.php` (sin parámetros completos).
- **Rol:** `pilot_sofia`, `pilot_tomas`.
- **Captura:** — (verificado por HTTP 404 `missingparam`).
- **Referencia incumplida:** Consistencia de control de acceso y mensajes de error (`error:accessdenied`).
- **Qué se vio frente a lo esperado:** Al acceder sin alguno de los parámetros requeridos (`type`, `id`, `do`), Moodle lanza `missingparam` antes de ejecutar `require_action()`. Si se pasan todos los parámetros, sí responde correctamente con `error:accessdenied` sin romper el diseño.
- **Recomendación:** Evaluar la autorización general de la página antes de exigir parámetros de ítem concreto cuando el usuario no tiene permiso para operar en el módulo.

### AG-17 · Barra lateral de `syllabus.php` muy alta en pantallas pequeñas (`≤ 767 px`)
- **Severidad:** Sugerencia
- **Ruta:** `syllabus.php?id=2` en `767 px`, `414 px` y `360 px`.
- **Rol:** `pilot_sofia` (revisión responsive).
- **Captura:** — (medido en DOM: el apartado activo inicia en `y=1107 px` en `767 px` y `y=1174 px` en `360 px`).
- **Referencia incumplida:** Mejora de usabilidad móvil (Guía de diseño v0.5, sección 6: `\core\output\select_menu` en móvil).
- **Qué se vio frente a lo esperado:** Aunque no hay desbordamiento horizontal, los 12 botones de apartados apilados encima del contenido obligan a desplazarse casi 1.200 px hacia abajo en cada cambio de apartado.
- **Recomendación:** En `< 768 px`, colapsar o sustituir la lista lateral de 12 apartados por un selector desplegable compacto arriba del contenido.

---

## Pantallas revisadas sin hallazgos funcionales ni de layout

- `unit.php?id=1&tab=registration` y `unit.php?id=2` (pestaña Resumen): estructura limpia, datos coherentes y ocultamiento correcto de secciones de programa en el departamento `104`.
- `referents.php?unitid=1` (pestañas Referentes y RAP) y `plans.php?unitid=1`: estados vacíos claros y diferenciación correcta entre roles de lectura (`pilot_sofia`) y edición (`pilot_laura`).
- `approvals.php`: estado vacío claro para `pilot_laura` y `pilot_andres`, y denegación limpia (`error:accessdenied`) para `pilot_sofia`, `pilot_tomas`, `pilot_marta`, `pilot_carlos` y `pilot_julian`.
- `syllabus.php?id=1` y `syllabus.php?id=2` (apartados 1–12): lectura consolidada, validación estructural (6 errores bloqueantes) y separación correcta entre edición (`pilot_laura` en 101, `pilot_andres` en 104), solo lectura (`pilot_sofia`, `pilot_marta`) y denegación (`pilot_laura` en 104, `pilot_andres` en 101, `pilot_carlos` y `pilot_julian` fuera de vigencia).
- Todas las pantallas de error `error:accessdenied` probadas mantienen íntegro el diseño del campus sin romper el layout.

---

## No pude revisar

- **`referent_edit.php` (con datos), `rap.php`, `rap_edit.php` (con datos), `rap_map.php`, `plan.php`, `decision.php`:** Por falta de datos en el escenario piloto inicial (sin referentes, RAP, planes de estudio ni registros remitidos pendientes de aprobación).
- **`catalog_verify.php` (flujo de verificación/devolución):** Por falta de datos pendientes; los elementos precargados en `catalogs.php` ya figuraban como `Verificado / Activa`.
- **`syllabus_source.php`:** En `syllabus.php` sección 9 (*Bibliografía*), el botón `Agregar referencia` enlaza a `syllabus_item.php?revid=1&kind=source`, sin enlace visible hacia `syllabus_source.php`.
- **`settings.php` (`admin/settings.php?section=local_syllabus`):** Por falta de permisos; ni `pilot_sofia` (`manager`) ni `pilot_tomas` (`syllabustechadmin`) tienen acceso (`sectionerror`), ya que requiere cuenta de administrador del sitio (`moodle/site:config`).
- **Usuario normal sin asignación alguna en el sitio:** No había un usuario adicional fuera de los siete `pilot_*` documentados (no obstante, `pilot_tomas`, `pilot_carlos` y `pilot_julian` en `units.php` y `pilot_sofia` en `mywork.php` confirmaron los avisos de estado vacío sin error).

---

## Preguntas para Alejandro

1. **Enlace en `mywork.php` para asignaciones `Programada`:** En `pilot_carlos` (`colaborador de cartas`, vigencia `2027-02-01` a `2027-03-31`), `10401 Matemáticas básicas` aparece como enlace activo que lleva a 404, mientras que en `pilot_julian` (`colaborador de insumos`) aparece como texto plano. ¿Se debe ocultar siempre el enlace cuando la asignación está `Programada` (solo texto), o debería permitirse lectura previa?
2. **Tarjetas `Próximamente` en `index.php`:** Ahora que S5–S7 están implementadas, ¿se habilitan las tarjetas *Planes de estudio*, *Asignaturas comunes* y *Cartas descriptivas* en `index.php` para que enlacen directamente en lugar de mostrar `Próximamente`?
3. **Destino inicial de `index.php` con una sola unidad (`pilot_laura`):** `index.php` mantuvo a Laura en la vista de inicio con el bloque de `101 · Administración de Empresas` en lugar de redirigir automáticamente a `unit.php?id=1`. ¿Se mantiene ese tablero de inicio o se prefiere redirección directa?
