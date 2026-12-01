# Revisión independiente de interfaces · S9 a S12 (`local_syllabus`)

- **Fecha:** 2026-11-30
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen
- **Tarea:** Revisión independiente de interfaces de Insumos académicos (S9–S10), Solicitud a CREA (S11) y Recepción CREA (S12).
- **Versión y commit revisados:** `0.8.4` (`2026113006`) · commit en `main`: `5fe9745` (`S12: cierre en la hoja de ruta (PR #58 fusionado) (#59)`), actualizado vía `admin/cli/upgrade.php --non-interactive`.
- **Navegador y tamaños probados:** Navegador integrado (Chromium) sobre `https://localhost/moodle` (Moodle 4.5, tema `bambuco`), resolución `1280×800`.
- **Datos existentes y creados en el sitio:** Escenario piloto base + `ADM-P2` y `10401B r1` de S8; usuarios ficticios creados en esta sesión: `pilot_ines` (*Inés Suárez (ficticio)*, revisor disciplinar de `10401` en entrega `#2`), `pilot_rocio` (*Rocío Castro (ficticio)*, rol de sistema `Recepción CREA (ficticio)` con `local/syllabus:receive` y `local/syllabus:view`), entrega `#2` (`10401B r1`, desarrollada con imagen y fuente usada, devuelta con rúbrica y aprobada), entrega `#3` derivada (`Borrador`), y solicitud `id=1` (`10401B`, enviada por excepción, devuelta, reenviada como paquete `Versión 2`, admitida y cerrada).

---

## Resumen

| Severidad | Cantidad |
| --- | --- |
| Bloqueante | 3 |
| Mayor | 9 |
| Menor | 3 |
| Sugerencia | 1 |
| **Total nuevos** | **16** |

*(Nota de persistencia previa: `AG-01`, `AG-06`, `AG-10` y `AG-20` siguen presentes en las nuevas pantallas de S9–S12, sin duplicar hallazgo.)*

**Cinco pantallas con más problemas:**
1. `local/syllabus/delivery_resource.php` (excepción PHP fatal al abrir `Agregar recurso`).
2. `local/syllabus/assignment_edit.php` (deadlock de validación cliente en `Buscar`, sin `kind=reviewer` desde `team.php`, `#id_userids` colapsado, etiquetas WCAG faltantes).
3. `local/syllabus/package.php` (imagen embebida rota `@@PLUGINFILE@@` 404, claves JSON/BD en inglés, timestamps Unix crudos, IDs numéricos y desbordamiento horizontal).
4. `local/syllabus/request.php` y `requests.php` (sin barra de progreso visual, botón `Enviar a CREA` habilitado con lista incompleta, badge `Enviada por excepción` activo antes de enviar y tras invalidez por devolución, estado omitido en `requests.php`).
5. `local/syllabus/delivery.php` (entrega parcial etiquetada como `Integral`, revisor disciplinar no visible en ficha, autoaprobación sin marca visible, miga de pan que lleva a 404 para revisor disciplinar).

---

## Hallazgos nuevos (`AG-33` a `AG-48`)

### AG-33 · Deadlock de validación cliente en `Buscar personas` de `assignment_edit.php`
- **Severidad:** Bloqueante
- **Ruta:** `team.php?unitid=2` → `assignment_edit.php?unitid=2&kind=team` y `delivery.php?id=2` → `assignment_edit.php?unitid=2&kind=reviewer&deliveryid=2`.
- **Rol:** `pilot_andres`.
- **Captura:** [01-team-andres.png](capturas/2026-11-30-s12/01-team-andres.png)
- **Referencia incumplida:** Usabilidad básica / bloqueo funcional de asignación.
- **Qué se vio frente a lo esperado:** El botón `Buscar` (`#id_dosearch`) no omite validación cliente (`registerNoSubmitButton` ausente), mientras `#id_userids` (*Personas*) inicia vacío con `aria-required="true"`. Al pulsar `Buscar` o `Enter`, el navegador bloquea el envío y no ejecuta `POST`, impidiendo buscar y asignar colaboradores o revisores disciplinares desde la interfaz.
- **Recomendación:** Registrar `dosearch` con `registerNoSubmitButton('dosearch')` en `assignment_form` y mantener el criterio de búsqueda al enviar.

### AG-34 · Excepción PHP fatal en `delivery_resource.php`
- **Severidad:** Bloqueante
- **Ruta:** `delivery.php?id=2` → `Agregar recurso` (`delivery_resource.php?deliveryid=2`).
- **Rol:** `pilot_andres`.
- **Captura:** — (error PHP fatal HTTP 500/404 con `Error code: generalexceptionmessage`).
- **Referencia incumplida:** Estándar PHP / Moodle File API; bloqueo funcional de S9.
- **Qué se vio frente a lo esperado:** Al abrir `delivery_resource.php?deliveryid=2` lanza `Excepción - Call to undefined function file_get_submitted_draft_itemid()` en la línea 63, impidiendo adjuntar recursos de archivo o enlace.
- **Recomendación:** Cargar `require_once($CFG->libdir . '/filelib.php')` en `delivery_resource.php` (o en el formulario).

### AG-35 · Rol `Administrador técnico` (`syllabustechadmin`) sin permisos para excepción manual
- **Severidad:** Bloqueante
- **Ruta:** `requests.php?subjectid=2`, `request.php?id=1`, `request_action.php?id=1&do=exception`.
- **Rol:** `pilot_tomas` (previo al ajuste temporal en Administración del sitio).
- **Captura:** — (verificado con `error:accessdenied` antes de habilitar las capabilities en `roleid=15`).
- **Referencia incumplida:** D-029 (*la excepción manual la concede solo el administrador técnico*).
- **Qué se vio frente a lo esperado:** En el sitio actualizado a `0.8.4`, el rol `syllabustechadmin` solo tenía permitida `local/syllabus:managecatalogs`, careciendo de `local/syllabus:grantexception`, `local/syllabus:viewall` y `local/syllabus:view`, lo que impedía a `pilot_tomas` abrir la solicitud y conceder excepciones manuales.
- **Recomendación:** Incluir `local/syllabus:grantexception` y el acceso de consulta necesario en la definición/actualización del rol `syllabustechadmin`.

### AG-36 · Imagen rota (`@@PLUGINFILE@@`), claves en inglés, timestamps crudos y desbordamiento en `package.php`
- **Severidad:** Mayor
- **Ruta:** `request.php?id=1` → `Versión 1` / `Versión 2` (`package.php?id=1`, `package.php?id=2`).
- **Rol:** `pilot_andres`, `pilot_rocio`, `pilot_tomas`.
- **Captura:** [04-package-andres.png](capturas/2026-11-30-s12/04-package-andres.png)
- **Referencia incumplida:** Guía de diseño v0.5; glosario (español); responsive/layout sin desbordamiento.
- **Qué se vio frente a lo esperado:**
  1. La imagen insertada en *Desarrollo disciplinar* conserva `src="@@PLUGINFILE@@/imagen-ficticia.png"`, generando `404 Not Found`.
  2. La vista muestra directamente claves técnicas en inglés (`ownerunit`, `contexts`, `hoursdirect`, `contenthash`, `classification: current`), timestamps Unix crudos (`1796095467`) e IDs numéricos de usuario (`by: 21`, `actorid: 16`).
  3. La tabla anidada desborda el ancho (`1074 px`) generando scroll horizontal en escritorio.
- **Recomendación:** Reescribir las URLs de archivos en el visor del paquete, traducir/etiquetar los campos en español, formatear fechas con `userdate()` y nombres de usuario, y ajustar el layout para evitar desbordamiento horizontal.

### AG-37 · Entrega iniciada como `Parcial` aparece etiquetada como `Integral`
- **Severidad:** Mayor
- **Ruta:** `delivery_start.php` → `deliveries.php?subjectid=2`, `delivery.php?id=2`, `delivery.php?id=3`, `decision.php`, `delivery_action.php`, `package.php`.
- **Rol:** `pilot_andres`, `pilot_ines`, `pilot_marta`.
- **Captura:** [02-delivery-remitida-andres.png](capturas/2026-11-30-s12/02-delivery-remitida-andres.png)
- **Referencia incumplida:** Maqueta `docs/maquetas/insumos/` (alcance integral vs parcial); consistencia de datos.
- **Qué se vio frente a lo esperado:** Aunque la entrega `#2` se creó seleccionando `Parcial: algunas temáticas finales` (1 temática), todas las pantallas y el paquete muestran `Integral` (`scope: full`).
- **Recomendación:** Corregir la persistencia o el cálculo del alcance al crear una entrega parcial.

### AG-38 · Inconsistencias del estado `Enviada por excepción` en `request.php` y `requests.php`
- **Severidad:** Mayor
- **Ruta:** `request.php?id=1`, `requests.php?subjectid=2`.
- **Rol:** `pilot_andres`, `pilot_tomas`.
- **Captura:** [05-request-cerrada.png](capturas/2026-11-30-s12/05-request-cerrada.png)
- **Referencia incumplida:** D-029; Guía de diseño v0.5, sección 6 (*Reglas de interacción*).
- **Qué se vio frente a lo esperado:**
  1. En estado `Borrador` (aún sin enviar), al conceder la excepción ya aparece la insignia `Enviada por excepción` y sigue visible el botón `Conceder excepción`.
  2. Tras devolver la solicitud y editarla (`Devuelta` → `Borrador`), el backend invalida la excepción previa pero la UI mantiene visible la insignia `Enviada por excepción` y el botón primario `Enviar a CREA`, fallando al confirmar el envío.
  3. En `requests.php?subjectid=2`, la columna `Estado` omite `Enviada por excepción`, `Lista de chequeo` muestra `—`, y el botón superior sigue diciendo `Retomar la solicitud 10401B` cuando ya está enviada.
- **Recomendación:** Distinguir en la UI el estado `Con excepción concedida` (en borrador) de `Enviada por excepción`, limpiar la marca visual cuando la excepción quede invalidada tras devolución/edición, y reflejarla en `requests.php`.

### AG-39 · `request.php` sin barra de progreso visual y botón `Enviar a CREA` activo con lista incompleta
- **Severidad:** Mayor
- **Ruta:** `request.php?id=1`.
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado en `request.php?id=1` con `6 de 7 (86 %)`).
- **Referencia incumplida:** Guía de diseño v0.5, sección 6 (*Avance de requisitos*: barra fina naranja mientras faltan requisitos, teal al cumplirlos todos); maqueta `solicitudes/`.
- **Qué se vio frente a lo esperado:** *Lista de chequeo* solo muestra texto plano `6 de 7 (86 %)` sin barra de progreso visual, y el botón `Enviar a CREA` aparece habilitado aunque falten requisitos (solo bloquea después en `request_action.php?do=send`).
- **Recomendación:** Renderizar la barra `.progress` naranja/teal de la guía v0.5 y deshabilitar `Enviar a CREA` (indicando el motivo) mientras existan criterios pendientes sin excepción.

### AG-40 · Miga de pan en `delivery.php` lleva a `error:accessdenied` para revisor disciplinar
- **Severidad:** Mayor
- **Ruta:** `delivery.php?id=2` → clic en miga `10401 · Insumos académicos` (`deliveries.php?subjectid=2`).
- **Rol:** `pilot_ines`.
- **Captura:** — (verificado HTTP 404 `error:accessdenied`).
- **Referencia incumplida:** Navegación coherente según permisos (D-028).
- **Qué se vio frente a lo esperado:** El enlace de la miga hacia `deliveries.php` es clicable para el revisor disciplinar, pero al abrirlo le deniega el acceso.
- **Recomendación:** Omitir el enlace hacia `deliveries.php` en las migas cuando el usuario solo tiene acceso a la entrega puntual (como revisor disciplinar) o redirigir a `mywork.php`.

### AG-41 · Revisor disciplinar asignado y marca de autoaprobación invisibles en `delivery.php`
- **Severidad:** Mayor
- **Ruta:** `delivery.php?id=2`.
- **Rol:** `pilot_andres`.
- **Captura:** [02-delivery-remitida-andres.png](capturas/2026-11-30-s12/02-delivery-remitida-andres.png)
- **Referencia incumplida:** Trazabilidad visible en ficha e historial (D-028, D-060).
- **Qué se vio frente a lo esperado:** Tras asignar a `pilot_ines` como revisor disciplinar en `delivery.php?id=2`, no se muestra en la ficha quién está asignado; y tras aprobar marcando `Autoaprobación` (D-060), no aparece marca visible de `autoaprobación` en la ficha ni en *Decisiones* (a diferencia de cartas/planes donde sí aparece).
- **Recomendación:** Mostrar el revisor disciplinar asignado en la ficha de la entrega y etiquetar `autoaprobación` en *Decisiones* cuando corresponda.

### AG-42 · Accesibilidad WCAG y layout en `assignment_edit.php` y `team.php`
- **Severidad:** Mayor
- **Ruta:** `assignment_edit.php` (`kind=team`, `kind=reviewer`), `team.php?unitid=2`.
- **Rol:** `pilot_andres`.
- **Captura:** [01-team-andres.png](capturas/2026-11-30-s12/01-team-andres.png)
- **Referencia incumplida:** WCAG 2.1 AA (1.3.1, 2.4.4, 4.1.2).
- **Qué se vio frente a lo esperado:**
  1. `#id_userids` vacío colapsa a `14 px` de ancho.
  2. `#id_search` carece de `<label>`/`aria-label`, los combos de fecha tienen `<label for="">` vacío, y el enlace de ayuda usa `aria-label="Ayuda"` genérico.
  3. En `kind=reviewer`, la miga hacia `delivery.php` dice `"Equipo académico"`, el aviso usa plural `"personas"` cuando es singular, y `&search=` en URL no repuebla `#id_search`.
  4. En `team.php`, las acciones de fila repiten `aria-label` idéntico sin identificar a la persona ni asignatura.
- **Recomendación:** Dar ancho mínimo a `#id_userids`, asociar etiquetas accesibles a búsqueda, fechas y botones de fila (con nombre de persona), y corregir la miga de `kind=reviewer`.

### AG-43 · Icono roto `[X]` en notificaciones N6 y N7 fuera del plugin y doble punto
- **Severidad:** Mayor
- **Ruta:** Campana de notificaciones (`/my/`) para N6 (excepción) y N7 (envío a CREA).
- **Rol:** `pilot_andres`, `pilot_rocio`.
- **Captura:** — (verificado en popover de campana en `/my/`).
- **Referencia incumplida:** Guía de diseño v0.5, sección 4 (*Iconografía*); calidad de texto.
- **Qué se vio frente a lo esperado:** En el popover de la campana fuera de las páginas del plugin aparece el icono roto `[X]` (mismo patrón de `AG-23` en N5), y el cuerpo de N6 concatena doble punto (`..`) si el motivo ya termina en punto.
- **Recomendación:** Corregir el icono de notificación en el proveedor de mensajes y recortar el punto final duplicado al interpolar el motivo.

### AG-44 · Campos sin etiqueta accesible y errata en `decision.php` (`do=return` de entregas)
- **Severidad:** Mayor
- **Ruta:** `decision.php?type=delivery&id=2&do=return`.
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado en árbol de accesibilidad).
- **Referencia incumplida:** WCAG 2.1 AA (1.3.1, 4.1.2).
- **Qué se vio frente a lo esperado:** El campo autocomplete *Temas afectados* carece de `<label>` asociado en DOM (y hereda `"Ítems seleccioandos:"`), y el `<textarea>` de *Observaciones* en `do=return` aparece sin nombre accesible en el árbol (a diferencia de `do=approve`).
- **Recomendación:** Asociar explícitamente las etiquetas `<label for="...">` a ambos controles en `decision.php`.

### AG-45 · Tarjetas `Próximamente` en `index.php` y ausencia de vista propia para Recepción CREA
- **Severidad:** Menor
- **Ruta:** `index.php`.
- **Rol:** `pilot_andres`, `pilot_ines`, `pilot_rocio`.
- **Captura:** — (verificado tras iniciar sesión con los tres perfiles).
- **Referencia incumplida:** Coherencia de navegación con módulos S9–S12 liberados.
- **Qué se vio frente a lo esperado:** `Solicitudes de virtualización` sigue marcada como `PRÓXIMAMENTE` para `pilot_andres`, `Insumos académicos` aparece como `PRÓXIMAMENTE` para `pilot_ines` (su acceso real está solo en `mywork.php`), y `pilot_rocio` (Recepción CREA) solo ve `Programas` sin acceso rápido a solicitudes recibidas.
- **Recomendación:** Habilitar acceso directo a solicitudes/insumos donde corresponda y valorar una bandeja o filtro de solicitudes para Recepción CREA en `index.php`.

### AG-46 · Etiquetas y campos en `request_edit.php`, `request_contexts.php` y `request_revision.php`
- **Severidad:** Menor
- **Ruta:** `request_edit.php?subjectid=2`, `request_contexts.php?id=1`, `request_revision.php?id=1`.
- **Rol:** `pilot_andres`.
- **Captura:** — (verificado al crear la solicitud `id=1`, añadir contexto `ADM-P2` con `Dual` y abrir cambio de revisión).
- **Referencia incumplida:** Glosario (`Modalidad` vs `Contexto de uso`); D-030; WCAG 1.3.1.
- **Qué se vio frente a lo esperado:**
  1. En `request_edit.php`, el fieldset *Insumos que exige el tipo de intervención* se renderiza vacío y los combos de fecha de *Entrega requerida* no tienen etiqueta individual.
  2. En `request_contexts.php` y en la tabla de `request.php`, el campo/columna de modalidad está etiquetado como `"Contexto de uso"` en vez de `"Modalidad"`; no se listan las modalidades autorizadas del plan ni se mostró advertencia al elegir `Dual`.
  3. En `request_revision.php`, el campo *Motivo para fijar una revisión no vigente* permanece siempre visible aunque esté seleccionada la revisión vigente.
- **Recomendación:** Etiquetar la columna/campo como `Modalidad`, mostrar las modalidades autorizadas del plan, revisar la regla de advertencia para `Dual` (D-030) y ocultar el motivo cuando se elige la revisión vigente.

### AG-47 · Detalles menores en `delivery.php`, `decision.php`, `delivery_action.php` y `request_action.php`
- **Severidad:** Menor
- **Ruta:** `delivery.php?id=1`, `delivery.php?id=2`, `delivery.php?id=3`, `decision.php`, `delivery_action.php`, `request_action.php?do=send`.
- **Rol:** `pilot_andres`.
- **Captura:** [03-delivery-migrate-andres.png](capturas/2026-11-30-s12/03-delivery-migrate-andres.png)
- **Referencia incumplida:** Guía de diseño v0.5, sección 6; consistencia de texto.
- **Qué se vio frente a lo esperado:**
  1. En `delivery.php`, el `<select>` *Sobre* (`#sy-comment-topic`) tiene clases duplicadas (`select custom-select custom-select form-select`), queda pegado a `"Sobre"` y trunca a 75 caracteres sin `...` (`"...lineale"`).
  2. En `delivery.php?id=1` y `id=3`, dos insignias consecutivas (`Borrador` + `revisión no vigente` / `procede de la entrega #2`) comparten un mismo borde redondeado.
  3. Falta separador `·` antes de `Integral` en encabezados de `decision.php` y `delivery_action.php`; persiste tuteo (`"tus observaciones"`, `"Apruebas"`, `"retíralo"`); y en `request_action.php?do=send` bajo excepción manual el checkbox sigue diciendo `"Confirmo que la solicitud está completa..."`.
- **Recomendación:** Separar cada píldora `.sy-estado`, corregir el truncado con `…`, ajustar el espaciado del selector `Sobre`, unificar el trato en *usted* y adaptar el texto de confirmación de envío cuando hay excepción manual.

### AG-48 · Acceso a `requests.php` por unidad (`unitid`)
- **Severidad:** Sugerencia
- **Ruta:** `requests.php?unitid=2`.
- **Rol:** `pilot_andres`.
- **Captura:** — (HTTP 404 `missingparam (subjectid)`).
- **Referencia incumplida:** Maqueta `docs/maquetas/solicitudes/` (lista de solicitudes de la unidad).
- **Qué se vio frente a lo esperado:** `requests.php` exige `subjectid` y falla con `missingparam` si se intenta abrir por `unitid`.
- **Recomendación:** Permitir que `requests.php` acepte `unitid` para listar todas las solicitudes de una unidad, alineándose con la maqueta.

---

## Pantallas revisadas sin hallazgos nuevos relevantes

- `delivery_topic.php` y `delivery_sources.php` (salvo `AG-20` en `<select>` de `delivery_sources.php`): edición con TinyMCE, carga de imagen y validación dinámica de motivo en fuentes no pertinentes funcionan correctamente.
- `delivery_action.php?do=derive` y `delivery_action.php?do=migrate` (vista previa): cálculo de temáticas coincidentes/nuevas/eliminadas y duplicación en borrador funcionan de forma clara.
- `request_action.php?do=return`, `do=admit` (6 verificaciones), `do=close` y fila de fechas/historial en `request.php`: flujo completo, trazabilidad y permisos negativos verificados sin romper el diseño (`pilot_laura` recibe `error:accessdenied` también al intentar abrir `pluginfile.php` directo; `pilot_marta` lee `104` sin acciones de edición/recepción; `pilot_sofia` recibe `error:accessdenied` en entregas y solicitudes de `104`).

---

## No pude revisar

- **Administrador del sitio (`local/syllabus:viewall`, D-083):** No se disponía de credenciales de administrador del sitio en el conjunto `pilot_*` (se probó la lectura transversal con `pilot_tomas` tras habilitarle temporalmente `viewall`).
- **Carga real de recursos en `delivery_resource.php`:** Bloqueada por `AG-34` (`Call to undefined function file_get_submitted_draft_itemid()`).
- **`delivery_action.php?do=relink` desde enlace visible:** No apareció botón visible al tratarse de una nueva letra (`10401B`) y no una corrección formal (`r2`), aunque la URL directa sí respondió HTTP 200.

---

## Preguntas para Alejandro

1. **Permisos de `syllabustechadmin` (`AG-35`):** ¿El rol `Administrador técnico` debe recibir automáticamente `local/syllabus:grantexception` y capacidad de lectura sobre solicitudes en la instalación/actualización del plugin para cumplir D-029?
2. **Excepción manual tras devolución (`AG-38`):** Cuando CREA devuelve una solicitud enviada por excepción o el responsable la edita, ¿la excepción anterior debe caducar automáticamente (exigiendo una nueva excepción de Tomás si sigue incompleta) y retirarse su marca visual de la ficha?
3. **Acceso de `pilot_sofia` (Gestor curricular) a `deliveries.php` / `request.php`:** En la prueba actual, Sofía recibió `error:accessdenied` en `deliveries.php?subjectid=2`, `delivery.php?id=2` y `request.php?id=1`. ¿Debe mantenerse así o el gestor curricular también consulta entregas y solicitudes en lectura?
