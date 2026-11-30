# Revisión independiente de interfaces · S8 (`local_syllabus`)

- **Fecha:** 2026-11-30
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen
- **Tarea:** Verificación de correcciones S1–S7 (`AG-01` a `AG-17`, D-084) y revisión independiente de interfaces de S8 (cartas aprobadas, nuevas revisiones, adopción, contribución a RAP, matriz de articulación y notificaciones N5).
- **Versión y commit revisados:** `0.8.0` (`2026113001`) · commit en `main`: `96409bb` (`docs: informe de revisión de seguridad S7-S8 (#49)`), con actualización ejecutada vía `admin/cli/upgrade.php --non-interactive` sobre los datos piloto existentes.
- **Navegador y tamaños probados:** Navegador integrado (Chromium) sobre `https://localhost/moodle` (Moodle 4.5, tema `bambuco`). Resoluciones probadas: escritorio (`1280×800`) y móvil (`360×740`).
- **Datos existentes y creados en el sitio:** Escenario piloto base (`pilot_*`, unidades `101` y `104`, asignaturas `10106`, `10401`, `10402`), más datos ficticios creados desde la interfaz en esta sesión:
  - En `101`: `RAP-01` y `RAP-02` aprobados (`Acuerdo ficticio 001 de 2026`); plan `ADM-P2 · Plan de Administración P2 (ficticio)` aprobado con `acta-ficticia.pdf`, incluyendo `10106` (nivel 5) y `10401` (nivel 1).
  - En `104`: carta `10401A r1` diligenciada por completo, remitida, devuelta con observaciones, reenviada y aprobada con `acta-ficticia.pdf`; nueva revisión `10401B r1` (`Cambio sustantivo`) aprobada con `acta-ficticia.pdf`, adoptada en `ADM-P2`, y con contribución confirmada a `RAP-01`.

---

## 1. Comprobación de hallazgos previos (S1–S7)

| ID | Resumen | Estado | Ruta comprobada |
| --- | --- | --- | --- |
| AG-01 | Botones primarios sin `.sy-btn-principal` | **Persiste** | `unit.php?id=1`, `plans.php`, `plan.php`, `contribution.php`, `decision.php`, `rap_edit.php`, `syllabus_item.php` (usan `.btn.btn-primary` sin `.sy-btn-principal`) |
| AG-02 | Acciones de fila sin `.sy-acc-*` ni `aria-label`/`title` | **Corregido** | `subjects.php?unitid=1`, `plan.php?id=1`, `approvals.php` |
| AG-03 | Contraste insuficiente en badge `Programada` | **Corregido** | `mywork.php` (`pilot_carlos`: píldora blanca `.sy-estado` con icono) |
| AG-04 | Enlace activo en `mywork.php` para asignación `Programada` | **Corregido** | `mywork.php` (`pilot_carlos`: texto plano + `Disponible desde 2027-02-01`) |
| AG-05 | Estados `Verificado` y `Borrador` fuera de píldora blanca | **Parcial** | Corregido en `units.php`, `subjects.php`, `mywork.php`, `rap.php`, `plan.php`; en `syllabus.php` persiste doble píldora `.sy-estado` anidada (ver `AG-22`) |
| AG-06 | Insignia `Próximamente` ilegible y con salto de línea | **Persiste** | `index.php` (`pilot_laura`: texto claro sobre fondo claro y salto de línea) |
| AG-07 | Columnas `Acciones` sin `<th>` y tablas con `table-striped` | **Corregido** | `subjects.php`, `plan.php`, `approvals.php`, `mywork.php`, `rap.php`, `plans.php` |
| AG-08 | Pestañas con estilo Bootstrap azul en lugar de `.sy-tabs` | **Corregido** | `unit.php?id=1`, `referents.php?unitid=1` (subrayado naranja activo) |
| AG-09 | Áreas táctiles `< 44×44 px` en móvil | **No verificado** | En S8 solo se probó en `360 px` el selector de apartados de `syllabus.php` |
| AG-10 | Iconos de tarjeta pegados al título en `index.php` | **Persiste** | `index.php` (icono de *Planes de estudio* tocando la `P`) |
| AG-11 | Módulos S5–S7 marcados como `Próximamente` | **Corregido** | `index.php` (*Planes de estudio* y *Cartas descriptivas* ya enlazan) |
| AG-12 | Fila `<tr>` vacía en `unit.php?tab=history` sin datos | **No verificable** | `unit.php?id=1&tab=history` ya contenía 5 registros previos de `Intento denegado` |
| AG-13 | Ausencia de migas de pan en `syllabus.php` | **Corregido** | `syllabus.php?id=1`, `id=2`, `id=4` (en `mywork.php`, `approvals.php` y `catalogs.php` aplica D-084) |
| AG-14 | Título `h1` en grafito en lugar de petróleo `#004458` | **Parcial** | El `h2` del contenido usa petróleo `#004458`; el `h1` de Moodle (`Syllabus`) sigue en grafito |
| AG-15 | `data-toggle="popover"` en `moodleform` (core 4.5) | **Persiste (core)** | Formularios `moodleform`; 0 atributos `data-bs-*`/`data-toggle` en plantillas propias |
| AG-16 | `catalog_verify.php` / `catalog_edit.php` validan params antes de permisos | **No verificado** | Fuera del alcance S8 |
| AG-17 | Barra lateral de `syllabus.php` muy alta en móvil | **Corregido** | `syllabus.php?id=2` en `360 px` usa `<select>` agrupado (ver `AG-21`) |

---

## 2. Resumen de hallazgos nuevos (S8)

| Severidad | Cantidad |
| --- | --- |
| Bloqueante | 1 |
| Mayor | 6 |
| Menor | 7 |
| Sugerencia | 1 |
| **Total nuevos** | **15** |

**Cinco pantallas con más problemas:**
1. `local/syllabus/syllabus.php` (cadenas `[[history:*]]` sin traducir en apartado 11, `Planes que la incluyen: Sin definir` pese a adopción vigente, doble píldora `.sy-estado`, selector móvil sin `aria-label`, pluralización `"1 errores"`, botones de reordenamiento con 1 solo ítem).
2. `local/syllabus/plan.php` (inconsistencia visual `<h3>` vs `<caption>` en *Matriz de articulación*, no muestra la revisión adoptada tras adoptar, celda vacía sin `—` en *Decisiones*, acción `Contribución a los RAP` visible en lectura para `pilot_sofia`).
3. `local/syllabus/approvals.php` (botones `.sy-acc-*` apilados verticalmente en `Acciones`, sin filtros de búsqueda/tipo).
4. `local/syllabus/decision.php` (tuteo en `do=submit`, genérico masculino en `do=return`, migas cortas, botón `.btn-primary` sin `.sy-btn-principal`).
5. Formularios con `<select class="custom-select">` (`plan_edit.php`, `participation_edit.php`, `subject_edit.php`, `syllabus_item.php`, `syllabus_source.php`, `syllabus_revise.php`) por el triángulo gris desalineado bajo el control.

---

## 3. Hallazgos nuevos (`AG-18` a `AG-32`)

### AG-18 · Cadenas de idioma sin traducir (`[[history:*]]`) en Apartado 11 de la carta
- **Severidad:** Bloqueante
- **Ruta:** `syllabus.php?id=4&section=11` (desde `subjects.php?unitid=2` → `Carta descriptiva` → *11. Historial y aprobación*).
- **Rol:** `pilot_andres`, `pilot_marta`.
- **Captura:** [02-syllabus-historial-revise-andres.png](capturas/2026-11-30-s8/02-syllabus-historial-revise-andres.png)
- **Referencia incumplida:** Estándar de internacionalización de Moodle (`get_string`); criterio de glosario e idioma español sin claves crudas `[[...]]`.
- **Qué se vio frente a lo esperado:** La columna `Acción` de la tabla de historial muestra las claves literales `[[history:syllabus_revise]]`, `[[history:decision_submit]]` y `[[history:decision_approve]]`.
- **Recomendación:** Añadir en `lang/es/local_syllabus.php` y `lang/en/local_syllabus.php` las cadenas `history:syllabus_revise`, `history:decision_submit`, `history:decision_approve` (y demás acciones de decisión/revisión de carta) y purgar cachés de idioma.

### AG-19 · `Planes que la incluyen` muestra `Sin definir` tras aprobar y adoptar en `ADM-P2`
- **Severidad:** Mayor
- **Ruta:** `syllabus.php?id=2` y `syllabus.php?id=4` (apartados 1 y 12).
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado tras aprobar `ADM-P2` con `10401` y adoptar `10401B r1`).
- **Referencia incumplida:** Consistencia de datos entre planes (`ADM-P2`) y carta descriptiva común (`10401`).
- **Qué se vio frente a lo esperado:** Pese a que `ADM-P2` está aprobado y vigente e incluye `10401` con `10401B r1` adoptada, tanto el Apartado 1 (*Datos de la asignatura*) como el Apartado 12 (*Vista consolidada*) siguen mostrando `Planes que la incluyen: Sin definir`.
- **Recomendación:** Consultar la participación vigente de la asignatura en planes aprobados para listar los planes que la incluyen (p. ej. `ADM-P2`).

### AG-20 · Triángulo gris adicional desalineado en controles `.custom-select`
- **Severidad:** Mayor
- **Ruta:** `plan_edit.php`, `participation_edit.php`, `subject_edit.php`, `syllabus_item.php`, `syllabus_source.php`, `syllabus_revise.php`, selector móvil de `syllabus.php` y selector de licencia del File Picker.
- **Rol:** `pilot_laura`, `pilot_andres`.
- **Captura:** — (observado visualmente en todos los `<select class="custom-select">` bajo Boost/Bambuco).
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Formularios*); compatibilidad CSS Bootstrap 4.6 / tema Bambuco.
- **Qué se vio frente a lo esperado:** Todos los `<select class="custom-select">` muestran un pequeño triángulo gris (`▼`) flotando debajo de la esquina inferior izquierda del selector, además de las flechas nativas del control.
- **Recomendación:** Revisar la regla de `styles.css` o la interacción con `.custom-select` del tema Bambuco en Moodle 4.5 (especialmente el pseudo-elemento o `background-image` heredado).

### AG-21 · Selector móvil de apartados sin nombre accesible en `syllabus.php`
- **Severidad:** Mayor
- **Ruta:** `syllabus.php?id=2` en ancho `360 px` (`select.custom-select.urlselect`).
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado en árbol de accesibilidad a `360×740`).
- **Referencia incumplida:** WCAG 2.1 AA (4.1.2 Nombre, función, valor; 1.3.1 Información y relaciones).
- **Qué se vio frente a lo esperado:** Al ocultar el `<nav aria-label="Apartados de la carta">` en `360 px`, el `url_select` generado aparece en el árbol de accesibilidad como `combobox` sin `aria-label` ni `<label>` asociado.
- **Recomendación:** Pasar la etiqueta `"Apartados de la carta"` al componente `url_select` (parámetro `$label` con clase `sr-only` / `visually-hidden` o atributo `aria-label`).

### AG-22 · Doble píldora `.sy-estado` anidada en encabezado de `syllabus.php`
- **Severidad:** Mayor
- **Ruta:** `syllabus.php?id=1`, `syllabus.php?id=2`, `syllabus.php?id=4`.
- **Rol:** `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_sofia`.
- **Captura:** [02-syllabus-historial-revise-andres.png](capturas/2026-11-30-s8/02-syllabus-historial-revise-andres.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Estado de flujo*: una sola píldora blanca).
- **Qué se vio frente a lo esperado:** Un `<p class="sy-estado">` exterior envuelve al `<span class="sy-estado">` interior y al enlace de errores/advertencias, dibujando dos bordes redondeados concéntricos alrededor de `Borrador` o `Vigente`.
- **Recomendación:** Quitar la clase `.sy-estado` del `<p>` contenedor y dejarla únicamente en el `<span>` del estado.

### AG-23 · Icono roto `[X]` en popover de notificación N5 fuera del plugin
- **Severidad:** Mayor
- **Ruta:** Barra superior (`/my/` → campana de notificaciones) y `message/output/popup/notifications.php`.
- **Rol:** `pilot_laura`.
- **Captura:** — (verificado tras aprobar `10401A r1` y `10401B r1`).
- **Referencia incumplida:** Guía de diseño v0.5, sección 4 (*Iconografía*: FA6 `regular` registrada en `lib.php`); usabilidad de enlaces.
- **Qué se vio frente a lo esperado:** En el popover de la campana desde `/my/`, el icono `<i class="icon fa-solid fa-highlighter fa-fw">` se renderiza como caja con `[X]` (carácter faltante), aunque en `notifications.php` sí se dibuja. Además, `contexturlname` repite el texto largo del asunto completo en lugar de un texto de enlace breve (*"Ver plan ADM-P2"*).
- **Recomendación:** Usar un icono FA6 `regular` estándar disponible en todo el sitio (o registrado correctamente en el icon map) y acortar `contexturlname` a una etiqueta concisa.

### AG-24 · Botones `.sy-acc-*` apilados verticalmente en `approvals.php`
- **Severidad:** Mayor
- **Ruta:** `approvals.php` (desde `index.php` o barra superior).
- **Rol:** `pilot_laura`, `pilot_andres`.
- **Captura:** — (verificado con el plan `ADM-P2` y la carta `10401` pendientes en bandeja).
- **Referencia incumplida:** D-068; Guía de diseño v0.5, sección 2 (*Acciones de fila* alineadas en fila, como en `plan.php`).
- **Qué se vio frente a lo esperado:** En la columna `Acciones` de `approvals.php`, los botones `.sy-acc-azul` (*Revisar*) y `.sy-acc-rojo` (*Retirar*) se apilan uno encima del otro en dos líneas.
- **Recomendación:** Añadir `white-space: nowrap` (o clase `.text-nowrap`) a la celda de acciones de `approvals.php`, igual que en `plan.php`.

### AG-25 · Pluralización incorrecta en conteo de validación de `syllabus.php`
- **Severidad:** Menor
- **Ruta:** `syllabus.php?id=2` (con 1 error bloqueante o 1 advertencia).
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado antes de vincular la bibliografía a la temática).
- **Referencia incumplida:** Calidad de textos en español.
- **Qué se vio frente a lo esperado:** Muestra `"1 errores bloqueantes · 1 advertencias"` sin forma singular.
- **Recomendación:** Separar las cadenas singular/plural en `lang/es/local_syllabus.php` para `1 error bloqueante` / `N errores bloqueantes` y `1 advertencia` / `N advertencias`.

### AG-26 · Código de decisión interno `(D-023)` visible al usuario final
- **Severidad:** Menor
- **Ruta:** `rap_edit.php?unitid=1` (botón de ayuda de *Documento curricular citado*).
- **Rol:** `pilot_laura`.
- **Captura:** — (verificado en popover de ayuda).
- **Referencia incumplida:** Lenguaje orientado al usuario final (evitar referencias internas de diseño en la UI).
- **Qué se vio frente a lo esperado:** El texto de ayuda incluye literalmente `"(D-023)"`.
- **Recomendación:** Eliminar la referencia `(D-023)` del texto de ayuda para el usuario final.

### AG-27 · Botones de acción principal en `syllabus.php` y `rap.php` sin jerarquía primaria
- **Severidad:** Menor
- **Ruta:** `syllabus.php` (`Remitir a revisión`, `Editar apartado`, `Agregar objetivo`, `Nueva revisión`), `rap.php` (`Nueva revisión`, `Vincular RAI`).
- **Rol:** `pilot_laura`, `pilot_andres`.
- **Captura:** [02-syllabus-historial-revise-andres.png](capturas/2026-11-30-s8/02-syllabus-historial-revise-andres.png)
- **Referencia incumplida:** D-041; Guía de diseño v0.5, sección 6 (*Un solo botón primario por pantalla*).
- **Qué se vio frente a lo esperado:** En `syllabus.php` (estado borrador listo para remitir) y `rap.php` (aprobado), todas las acciones se muestran como `btn-secondary` gris, sin destacar la acción principal (`Remitir a revisión` o `Nueva revisión`).
- **Recomendación:** Aplicar `.btn.btn-primary.sy-btn-principal` a la acción principal de la pantalla cuando aplique (`Remitir a revisión` en `syllabus.php`).

### AG-28 · Migas de pan incompletas o con raíz `Programas` en departamentos
- **Severidad:** Menor
- **Ruta:** `referents.php`, `plan.php`, `plan_edit.php`, `participation_edit.php`, `contribution.php`, `plan_action.php`, `decision.php`, `syllabus_revise.php`, `syllabus_item.php`, `subjects.php?unitid=2`.
- **Rol:** `pilot_laura`, `pilot_andres`.
- **Captura:** [01-plan-aprobado-laura.png](capturas/2026-11-30-s8/01-plan-aprobado-laura.png)
- **Referencia incumplida:** Consistencia de navegación de Moodle y glosario (`Departamento` vs `Programa`).
- **Qué se vio frente a lo esperado:** Los formularios secundarios omiten los niveles superiores (`Programas / <unidad> / ...`), y `subjects.php?unitid=2` y `syllabus.php?id=4` muestran `Programas` como raíz para el Departamento `104` (cuando la lista `units.php` incluye programas y departamentos, o podría llamarse `Unidades`).
- **Recomendación:** Completar la jerarquía de migas en formularios hijos y valorar usar `"Unidades"` o `"Programas y departamentos"` como raíz cuando aplica a un departamento.

### AG-29 · Celdas y `<dd>` vacíos sin guion `—`
- **Severidad:** Menor
- **Ruta:** `unit.php?id=1` (*Código SNIES*, *Modalidades autorizadas*, columna `Calidad en que actuó` en Historial) y `plan.php?id=1` (columna `Motivo u observaciones` en *Decisiones*).
- **Rol:** `pilot_laura`.
- **Captura:** [03-plan-matriz-articulacion-laura.png](capturas/2026-11-30-s8/03-plan-matriz-articulacion-laura.png)
- **Referencia incumplida:** Consistencia visual de tablas y fichas.
- **Qué se vio frente a lo esperado:** En `plan.php` la columna `Acta en PDF` sí muestra `—` cuando está vacía, pero `Motivo u observaciones` queda en blanco; lo mismo ocurre en `unit.php`.
- **Recomendación:** Renderizar `—` de forma uniforme en toda celda o `<dd>` sin dato.

### AG-30 · Flechas de reordenamiento con un único elemento y apilamiento en `Acciones`
- **Severidad:** Menor
- **Ruta:** `syllabus.php?id=2` (apartados 3 *Objetivos* y 9 *Bibliografía* con 1 sola fila).
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado con 1 objetivo y 1 fuente bibliográfica).
- **Referencia incumplida:** Usabilidad y limpieza de columna `Acciones`.
- **Qué se vio frente a lo esperado:** Aun habiendo un único registro, se muestran los botones `Mover hacia arriba` y `Mover hacia abajo`; en Bibliografía los 5 botones `.sy-acc-*` se apilan en 3 filas (`2+2+1`).
- **Recomendación:** Deshabilitar u ocultar los botones de reordenamiento cuando la lista tiene un solo ítem (o el primero/último en su dirección).

### AG-31 · Detalles menores de tono, capitalización, filtros e información en `plan.php` / `approvals.php`
- **Severidad:** Menor
- **Ruta:** `mywork.php`, `plan.php?id=1`, `plan_action.php?do=adopt`, `approvals.php`, `decision.php`, notificación N5.
- **Rol:** `pilot_laura`, `pilot_andres`, `pilot_carlos`, `pilot_sofia`.
- **Captura:** [03-plan-matriz-articulacion-laura.png](capturas/2026-11-30-s8/03-plan-matriz-articulacion-laura.png), [04-mywork-corregido-carlos.png](capturas/2026-11-30-s8/04-mywork-corregido-carlos.png)
- **Referencia incumplida:** Guía de diseño v0.5, secciones 3 y 6; consistencia de voz (*usted* vs *tú*).
- **Qué se vio frente a lo esperado:**
  1. Roles en minúscula (`responsable académico`, `colaborador de cartas`) en `mywork.php` y `plan.php`.
  2. Mezcla de tuteo en `decision.php?do=submit` (`"retíralo"`) y en notificación N5 (`"Tu plan... hasta que adoptes"`) frente al trato formal de *"usted"* del resto del plugin.
  3. `approvals.php` no tiene barra de filtros (búsqueda/tipo).
  4. `plan.php` tras adoptar `10401B r1` no muestra en la fila de `10401` qué revisión adoptó actualmente, y `plan_action.php?do=adopt` no nombra `10401B r1` en la confirmación.
  5. En `plan.php`, `Matriz de articulación` usa `<h3>` negro mientras *Asignaturas por nivel* y *Decisiones* usan `<caption>` gris azulado, y la matriz muestra solo códigos (`RAP-01`, `10401`) sin enunciado/nombre ni los RAP sin aportes.
  6. En `plan.php` (solo lectura para `pilot_sofia`), la fila de `10401` muestra el botón `.sy-acc-azul` (`Contribución a los RAP · 10401`), aunque al abrir `contribution.php` sí restringe correctamente a solo lectura.
- **Recomendación:** Unificar el trato formal en *usted*, capitalizar los nombres de rol, mostrar la revisión adoptada en la fila de `plan.php` y el nombre de la revisión en la confirmación de `plan_action.php`, y alinear el encabezado de *Matriz de articulación*.

### AG-32 · Selector vacío sin aviso en Apartado 5 (`RAI y RAP`) de un departamento
- **Severidad:** Sugerencia
- **Ruta:** `syllabus_item.php?revid=2&kind=outcome` (desde `syllabus.php?id=2` apartado 5).
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado al no haber RAI institucionales en el catálogo).
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Estado vacío*).
- **Qué se vio frente a lo esperado:** Sin RAI institucionales verificados ni RAP en el departamento `104`, el formulario abre un `<select>` con únicamente `"Elegir..."`, sin explicar por qué no hay opciones disponibles.
- **Recomendación:** Mostrar un aviso informativo antes del formulario (o en lugar del botón) cuando no existan RAI institucionales ni RAP aprobados disponibles para la unidad.

---

## 4. Pantallas revisadas sin hallazgos nuevos relevantes

- `rap.php` y `rap_edit.php` (salvo `AG-26` en popover y `AG-27` en botones): creación, aprobación con documento citado y vista de revisión 1 funcionan de forma limpia.
- `decision.php?type=sylrev&do=approve`: la tabla *Estrategias de evaluación con sus objetivos y temáticas, para valorar su pertinencia*, la casilla `Autoaprobación` y la carga del acta PDF funcionan correctamente y sin errores de layout.
- `contribution.php`: flujo completo de propuesta, guardado, confirmación y cambio de píldora `.sy-estado.sy-atencion` → `.sy-estado.sy-avance` funciona limpiamente; permisos negativos verificados para `pilot_andres` (HTTP 404 `error:accessdenied`) y lectura sin acciones de edición para `pilot_sofia`.
- Permisos negativos en `plan.php?id=1` (`pilot_andres` → 404), `syllabus_revise.php?subjectid=2` (`pilot_marta` → 404) y lectura de `syllabus.php?id=4` (`pilot_marta` y `pilot_sofia` → solo lectura sin botones): todos responden correctamente sin romper el diseño.

---

## 5. No pude revisar

- **Administrador del sitio (`local/syllabus:viewall`, D-083):** No se disponía de credenciales de administrador del sitio en el conjunto `pilot_*` (ni `pilot_sofia` ni `pilot_tomas` tienen `moodle/site:config`), por lo que no se pudo comprobar la vista de lectura transversal de ese perfil.
- **`AG-09` (áreas táctiles `< 44 px` en móvil) y `AG-16` (`catalog_verify.php`):** No se revalidaron en esta pasada por estar centrada en el flujo S8.
- **`AG-12` (fila vacía en `unit.php?id=1&tab=history`):** La unidad `101` ya tenía 5 registros históricos de `Intento denegado`, por lo que no fue posible observar el estado vacío de esa pestaña.

---

## 6. Preguntas para Alejandro

1. **Lectura de `contribution.php` por `pilot_sofia`:** En `plan.php?id=1`, Sofía ve el botón de fila `Contribución a los RAP · 10401` y al entrar ve `contribution.php` en modo solo lectura (HTTP 200), mientras `pilot_andres` recibe 404 en ambos. ¿Es intencional que el gestor curricular pueda consultar `contribution.php` en lectura, o debería estar oculto el botón en `plan.php` si no puede editar?
2. **Matriz de articulación en `plan.php`:** ¿Conviene mostrar en la matriz únicamente los RAP con contribuciones confirmadas (estado actual) o incluir también los RAP aprobados del programa que aún tienen `0` asignaturas contribuyentes para detectar vacíos?
3. **Notificación N5 en asignaturas en borrador:** Cuando el plan `ADM-P2` tenía `10401` sin revisión adoptada previa, la notificación N5 igualmente dijo *"conserva la revisión que adoptó hasta que adoptes la nueva"*. ¿Se ajusta ese texto para distinguir si el plan ya tenía una revisión adoptada o aún no?
