# Respuesta a la revisión de interfaces S8 a S12 (Antigravity)

- **Informes respondidos:** `2026-11-30-interfaces-s8.md` (AG-18 a AG-32 y persistentes) y `2026-11-30-interfaces-s9-s12.md` (AG-33 a AG-48).
- **Versión:** 0.8.5 (`2026120100`). Sin cambios en `db/`, `db/access.php`, política ni arquetipos.
- **Criterio:** se corrigió lo que era defecto o ajuste pequeño o mediano; lo grande o de decisión de negocio queda diferido o como pregunta abierta. Las pruebas citan sus criterios.

## Tabla por hallazgo

| ID | Estado | Detalle |
| --- | --- | --- |
| AG-01 | Sin cambio | D-084 d ya pinta `.btn-primary` y `.sy-btn-principal` con una regla de `styles.css`; no se añade la clase a cada botón. Probable caché de tema en la revisión: verificar tras purgar cachés. |
| AG-06, AG-10, AG-14 | Sin cambio | Reglas de `styles.css` ya presentes (`.sy-etiqueta`, `.sy-modulo-enlace`, `#page-header h1`). Verificar tras purgar cachés; si el h1 del tema Bambuco los pisa, se trata en S15+ con el tema real. |
| AG-18 | Corregido | Cadenas `history:decision_*`, `syllabus_revise`, `syllabus_reclassify` y de planes, participaciones y asignaturas (en y es); el historial de la carta cae al código si falta una cadena. Prueba `page_test::test_history_actions_have_strings`. |
| AG-19 | Corregido | La identificación lista también los planes aprobados de otras unidades que incluyen la asignatura común (no los borradores ajenos). Prueba en `revision_adoption_test`. |
| AG-20 | Diferido (S15+) | Triángulo del `custom-select` bajo Bambuco: no reproducible sin ese tema ni verificable sin navegador; revisar con el tema real. |
| AG-21 | Corregido | `aria-label` además de la etiqueta oculta del `url_select`. |
| AG-22 | Corregido | La línea de estado ya no es `.sy-estado` (`syllabus.php` y `delivery.php`). |
| AG-23, AG-43 (icono) | Sin cambio | El popover de notificaciones de Moodle usa `i/marker` del núcleo para todo componente que no es `mod_*` (`popup_notification.php`); no es corregible desde el plugin. Se acorta el texto del enlace (`notify:linkname`). |
| AG-24 | Corregido | Regla CSS: la celda con acciones `.sy-acc` no se parte en líneas. |
| AG-25 | Corregido | Singular y plural en el conteo (`validator::summary`). Prueba. |
| AG-26 | Corregido | Sin «(D-023)» en la ayuda del documento curricular. |
| AG-27 | Corregido | Botón primario único: Remitir a revisión, o Nueva revisión si nada está pendiente (carta y RAP). |
| AG-28 | Corregido en parte | Migas completas en planes, participaciones, contribución, acciones del plan, y en ítem y nueva revisión de la carta (`page::add_plan_crumbs` y `add_subject_crumbs`). Pendiente la raíz «Programas» para un departamento: ver pregunta 4. |
| AG-29 | Corregido | Guion en SNIES, modalidades, calidad y motivo de decisiones (`page::text_or_dash`). |
| AG-30 | Corregido | Se ocultan «subir» al primero y «bajar» al último; un solo elemento no tiene flechas; acciones en una línea. |
| AG-31 | Corregido en parte | Roles con mayúscula inicial en la tabla del equipo y Mi trabajo; revisión adoptada visible en la fila del plan; la confirmación de adopción nombra la revisión; la matriz usa `caption` como las demás tablas; N5 en «usted». Filtros de Aprobaciones: diferido (S15+, nueva función, filtros por tipo y búsqueda, alcance medio). Tuteo del resto de cadenas: pregunta 5. Botón de contribución en lectura: se mantiene (pregunta 1). |
| AG-32 | Corregido | Aviso informativo cuando no hay RAI ni RAP para seleccionar. |
| N5 | Corregido | Texto condicional: sin revisión adoptada previa no dice «conserva». Prueba. |
| AG-33 | Corregido | `registerNoSubmitButton` se registra antes de crear el botón (después no tenía efecto: Moodle marca el botón al crearlo); el criterio de búsqueda se conserva también desde la dirección. Prueba `assignment_form_test`. Sin escenario `@javascript` (no hay WebDriver aquí): queda para la batería con JS del PR. |
| AG-34 | Corregido | `require_once filelib.php` en `delivery_resource.php`. Behat `inputs.feature` abre el formulario. |
| AG-35 | Corregido (datos piloto) | `create_techadmin()` concede `grantexception` y `view` al rol. Si el sitio piloto ya tenía el rol, volver a ejecutar el generador no basta (el usuario existe): conceder la capability en Administración del sitio. Prueba `generator_test`. No se tocó `db/access.php`. |
| AG-36 | Corregido | Visor del paquete (`package_view`): etiquetas en español, fechas con `userdate` en hora institucional, personas por nombre, valores cerrados traducidos, listas simples en una línea, imágenes `@@PLUGINFILE@@` con la dirección del archivo (solo con permiso de descarga) y sin desbordamiento. Prueba `package_view_test`. |
| AG-37 | Sin cambio de lógica; aclarado | Elegir todas las temáticas finales es alcance integral por diseño (el servicio lo fuerza); la entrega lo dice al crearla y el formulario lo advierte. Prueba de servicio. |
| AG-38 | Corregido | «Enviada por excepción» solo tras un envío hecho con ella; «Excepción concedida» entre la concesión y el envío; nada tras devolución y corrección (D-088 f). El botón «Conceder excepción» desaparece si la concedida ya cubre lo incumplido. `requests.php` muestra la marca y «Abrir» en lugar de «Retomar» si ya se envió. Pruebas PHPUnit y Behat. |
| AG-39 | Corregido | Barra de progreso naranja o verde en `request.php` y `requests.php`; «Enviar a CREA» deshabilitado con el motivo mientras haya criterios sin cubrir (el servidor sigue validando; Behat ajustado). |
| AG-40 | Corregido | La miga hacia la lista de entregas solo enlaza a quien puede abrirla; el revisor disciplinar ve «Mi trabajo». |
| AG-41 | Corregido | Revisor disciplinar visible (para quien asigna) y marca de autoaprobación en Decisiones de la entrega. Prueba. |
| AG-42 | Corregido en parte | Ancho mínimo de la lista de personas, `aria-label` de la búsqueda y de las acciones de fila con el nombre de la persona, miga correcta y singular en el aviso del revisor, búsqueda repoblada. Etiquetas vacías de los selectores de fecha: son del núcleo (`date_selector`), sin cambio. |
| AG-44 | Sin cambio | Los controles ya llevan `<label>` de formslib; el texto «seleccioandos» es del núcleo. Reconfirmar con el navegador. |
| AG-45 | Corregido en parte | La tarjeta de Solicitudes enlaza a la lista de asignaturas para quien tiene alcance completo. Bandeja propia de Recepción CREA y acceso del revisor a insumos: diferido (S15+, función nueva, alcance medio: lista transversal con permisos propios). |
| AG-46 | Corregido en parte | Motivo de revisión no vigente oculto al elegir la vigente. «Contexto de uso» se conserva (término de D-030). Modalidades autorizadas junto al contexto: diferido (S15+, pequeño, tras decisión sobre la advertencia de «Dual»). |
| AG-47 | Corregido en parte | Selector «Sobre» sin clases duplicadas; píldoras con separación; confirmación de envío distinta si hay excepción. Separador de «Integral» no reproducible (el rótulo ya lleva «·»). Tuteo: pregunta 5. |
| AG-48 | Diferido (S15+) | `requests.php` por unidad es una vista nueva (lista transversal de solicitudes de una unidad), alcance medio. |

## Preguntas abiertas para Alejandro

1. **Lectura de `contribution.php` por el gestor curricular:** hoy puede leerla y ve el botón; se mantuvo así. ¿Se oculta el botón si no puede editar?
2. **Matriz de articulación:** hoy solo muestra RAP con contribuciones confirmadas. ¿Se añaden los RAP aprobados sin contribución para ver vacíos?
3. **Gestor curricular en entregas y solicitudes:** hoy recibe «acceso denegado». ¿Debe leerlas?
4. **Raíz de las migas:** ¿«Programas» pasa a «Programas y departamentos» (afecta glosario y varias pruebas)?
5. **Registro de las cadenas en español:** hay tuteo («Adjunta», «tus unidades») y «usted» mezclados en unas 60 cadenas. ¿Se unifica y en cuál?
6. **Contexto de uso y modalidad (AG-46):** ¿se renombra el campo «Contexto de uso» a «Modalidad»?

Nota de control de calidad (PR #62): AG-19 se interpreta como «planes aprobados vigentes de programas receptores que incluyen la asignatura en su revisión vigente» (interpretación pendiente de confirmar por Alejandro). El rechazo de envío en servidor quedó cubierto en PHPUnit (`request_service_test`).
