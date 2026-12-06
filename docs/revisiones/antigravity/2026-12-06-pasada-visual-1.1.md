# Pasada visual de los ajustes (1.0.3 a 1.0.7) en Moodle 4.5 y 5.3

- **Fecha:** 2026-12-06
- **Herramienta:** Antigravity (revisión visual y exploratoria en navegador, sin cambios de código)
- **Plugin:** `local_syllabus` `1.0.7` (`2026120602`, rama `main`, commit `c55d138`)
- **Sitio 1 (Moodle 4.5):** `https://localhost/moodle` · Moodle `4.5.12+ (Build: 20260616)` (`2024100712.01`, tema `bambuco`) · PHP `8.3.30` · MySQL `8.4.3` (`mdl45`) · Actualizado desde `1.0.0` con `admin/cli/upgrade.php --non-interactive` sin avisos ni errores (`2026120501` y `2026120602` con éxito).
- **Sitio 2 (Moodle 5.3):** `http://127.0.0.1:8085` · Moodle `5.3.2 (Build: 20261207)` (`2026100502.00`, tema `boost`) · PHP `8.3.30` · MySQL `8.4.3` (`mdl53`) · Instalación limpia + `cli/seed_pilot.php --confirm=mdl53` (línea `$CFG->local_syllabus_allowpilot = true;` retirada de `config.php` al terminar el sembrado).
- **Resoluciones probadas:** `1280×800` (escritorio) y `390×844` (móvil, `< 768 px`).
- **Usuarios usados:** únicamente `pilot_*` (`pilot_sofia`, `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_carlos`, `pilot_julian`, `pilot_rocio`), `admin` (en 5.3 para verificar la etiqueta de solo lectura institucional) y el usuario ficticio `pilot_sinrol` (sin asignaciones ni roles de Syllabus, para N9).
- **Capturas:** `docs/revisiones/antigravity/capturas/2026-12-06-pasada-visual-1.1/`

---

## Resumen de cobertura por punto

1. **Inicio y catálogos (U1):** Verificado en 4.5 y 5.3 a `1280×800` y `390×844`. Tarjetas con sombra sutil y fondo transparente, pestañas de catálogos en una fila con desplazamiento horizontal en escritorio y `<select>` en móvil, y barra de filtros en `units.php` y `team.php`.
2. **Plan (U2):** Verificado en 4.5 (`plan.php?id=1` y `contribution.php?participationid=2`) y en 5.3 (plan mínimo de prueba `P-TEST`, `plan.php?id=1`). Las tres pestañas («Malla y cursos», «Matriz de articulación» y «Aprobación y verificación») funcionan sin superposición ni columnas ocultas en la matriz. Guardar y confirmar en `contribution.php` siguen funcionando en 4.5 (restaurado al estado inicial).
3. **Carta (U2):** Verificado el menú lateral con `Con contenido` / `Pendiente`, el resumen al remitir (`decision.php`) y los códigos resultantes al abrir una revisión (`syllabus_revise.php`) en 4.5, además del editor en 5.3 (`syllabus.php`, `syllabus_section.php`). **No observado en vivo por estado de datos:** bandeja `approvals.php` con pendientes (píldoras de advertencias, nota de aprobación agrupada y bloque de estrategias en `decision.php` al aprobar; todos los registros existentes estaban ya aprobados o en borrador) ni `syllabus_copy.php` con conteos por carta de origen (los 3 cursos del piloto ya tenían carta).
4. **Insumos y solicitud (I, U3):** Verificado en 4.5 `delivery_topic.php?id=3` según D-102 («Desarrollo disciplinar» arriba, «Contexto y aplicación (opcional)» con «Pregunta orientadora» obligatoria, y «Recursos educativos sugeridos») y el asistente de migración (`delivery_action.php?do=migrate&id=1`) con píldoras y botón «Migrar entrega». **No observado en vivo por estado de datos:** `delivery_topic.php` en 5.3 (la entrega semilla `id=1` tiene `0` temáticas porque la carta `10401A r1` tiene la sección 6 pendiente) ni el enlace «Ir a los insumos académicos del curso» en la lista de verificación de `request.php` (en 4.5 las solicitudes existentes están en estado Admitida/Cancelada, sin borrador).
5. **Paquete académico (U3) + Prueba de seguridad:** Verificado en 4.5 (`package.php?id=3` como `pilot_rocio`): 7 tarjetas de ancho completo, 12 bloques `<details>` «Datos técnicos» plegados por defecto y tarjeta de excepción. **Prueba de seguridad superada:** `pilot_rocio` descargó `/pluginfile.php/1/local_syllabus/topicdev/2/imagen-ficticia.png` (HTTP `200`, 271 bytes); `pilot_laura` (sin acceso al paquete) recibió HTTP `404` (`filenotfound`) en la misma URL, y `error:accessdenied` (HTTP `404`) en `package.php?id=3`.
6. **Seguimiento, indicadores y alertas (U3):** Verificado en 4.5 y 5.3 `tracking.php?unitid=2` (buscador, filtro por etapa y «No disponible» en una sola celda `colspan="4"` en 4.5) e `indicators.php` (5 tarjetas KPI sobre la tabla de cola y producción). **Hallazgo:** `admin` en 5.3 no ve la etiqueta «Solo lectura institucional» en `units.php` ni en `index.php`. **No observado en vivo por estado de datos:** alertas del inicio con fecha en negrita y atajo «Asignar responsable académico» (sin alertas activas en los datos actuales), ni diferencia sustantiva resaltada en `tracking_project.php`.
7. **Prueba negativa N9 (`pilot_sinrol`):** Verificado en 4.5 y 5.3. `index.php` muestra «No tiene unidades asignadas.» sin tarjetas de módulos; `plan.php?id=1`, `package.php?id=1` y `approvals.php` devuelven la denegación genérica `error:accessdenied` (HTTP `404`) sin revelar existencia. **Desviación:** `units.php` devuelve HTTP `200` con «Todavía no hay unidades que usted pueda ver.» en lugar de la denegación genérica.
8. **Diferencias 4.5 frente a 5.3:** Documentadas abajo para `docs/hoja-de-ruta-5.3.md` (Bootstrap 5, `custom-select` + `form-select`, `dl.row.sy-ficha` en móvil, `mr-*` vs `me-*`, `fade in` vs `fade show`, truncamiento de migas en móvil).

---

## Hallazgos numerados

### H-01 · [Mayor] `units.php` no devuelve denegación genérica en la prueba negativa N9
- **Ubicación:** `units.php` (líneas 74–78) · Perfil `pilot_sinrol` · Sitios 4.5 y 5.3 (`1280×800` y `390×844`).
- **Evidencia:** [45-07-n9-units-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-07-n9-units-1280.png), [53-07-n9-units-1280.png](capturas/2026-12-06-pasada-visual-1.1/53-07-n9-units-1280.png).
- **Qué ocurre:** Mientras `plan.php?id=1`, `package.php?id=1` y `approvals.php` devuelven HTTP `404` con la denegación genérica (`error:accessdenied`), `units.php` devuelve HTTP `200` y renderiza la página «Programas y departamentos» con el aviso «Todavía no hay unidades que usted pueda ver.». No filtra registros existentes, pero incumple el criterio esperado de N9 para acceso directo sin asignaciones ni roles de Syllabus.
- **Recomendación:** Si el usuario no tiene asignaciones ni capacidades de Syllabus (excepto quien pueda crear unidades o tenga `viewall`), lanzar `error:accessdenied` desde `units.php` igual que en `plan.php`, `package.php` y `approvals.php`.

### H-02 · [Mayor] El administrador del sitio (`admin`) no ve la etiqueta «Solo lectura institucional» en `units.php`
- **Ubicación:** `units.php` (líneas 81–86) · Perfil `admin` · Sitio 5.3 (`1280×800` y `390×844`).
- **Evidencia:** [53-06-admin-units-1280.png](capturas/2026-12-06-pasada-visual-1.1/53-06-admin-units-1280.png).
- **Qué ocurre:** Al entrar como `admin` a `units.php`, no aparece ninguna etiqueta «Solo lectura institucional». La comprobación usa `has_capability('local/syllabus:viewall', ..., null, false)`, donde `$doanything = false` impide que `is_siteadmin()` supere la validación si el administrador no tiene además un rol explícito con `viewall`.
- **Recomendación:** Incluir `is_siteadmin()` en la condición de `units.php` (o evaluar `viewall` con `$doanything = true` manteniendo `!assignment_service::has_any(...)`) para que el administrador del sitio vea la etiqueta discreta `.sy-solo-lectura` prevista en RF-002.

### H-03 · [Mayor] Quiebre de `page::filter_bar` en móvil (`units.php`)
- **Ubicación:** `units.php` / `classes/output/page.php` (`filter_bar`) · Perfil `pilot_sofia` · Sitios 4.5 y 5.3 (`390×844`).
- **Evidencia:** [45-01-units-390.png](capturas/2026-12-06-pasada-visual-1.1/45-01-units-390.png), [53-01-units-390.png](capturas/2026-12-06-pasada-visual-1.1/53-01-units-390.png).
- **Qué ocurre:** En `< 768 px`, la etiqueta «Tipo de unidad» queda pegada a la derecha del campo de texto «Buscar por código o nombre», mientras su `<select>` («Todos los tipos») salta a la línea siguiente junto a «Filtrar», separando visualmente la etiqueta de su control. Además, en 5.3 a `1280×800`, el botón «Filtrar» cae a una segunda fila.
- **Recomendación:** En `page::filter_bar()`, envolver cada par `label + control` en un grupo flex propio (p. ej. `div.d-flex.flex-column.flex-md-row.align-items-md-center`) y usar `gap-2` / ancho completo bajo `md` para que etiqueta y `<select>` nunca se separen.

### H-04 · [Mayor] Doble indicador / triángulo `▼` huérfano en `<select>` en Moodle 5.3 (Bootstrap 5) y 4.5
- **Ubicación:** `units.php`, `tracking.php`, `indicators.php`, `catalogs.php` (móvil), `plan.php` (móvil), `syllabus.php` (móvil), `plan_edit.php`, `delivery_resource.php` · Sitios 5.3 (generalizado) y 4.5 (`units.php`, `indicators.php`, `tracking.php`).
- **Evidencia:** [53-01-units-390.png](capturas/2026-12-06-pasada-visual-1.1/53-01-units-390.png), [53-06-indicators-1280.png](capturas/2026-12-06-pasada-visual-1.1/53-06-indicators-1280.png), [45-01-units-390.png](capturas/2026-12-06-pasada-visual-1.1/45-01-units-390.png).
- **Qué ocurre:** En 5.3, los `<select>` de `page::filter_bar()` mezclan `custom-select form-select` (`page.php` línea 357), y tanto esos filtros como `single_select` (`indicators.php`) y `url_select` muestran una flecha SVG de Bootstrap 5 a la derecha más un triángulo negro `▼` debajo del borde o en una segunda línea interna. En 4.5 (`bambuco`) también aparece un `▼` debajo de la esquina inferior izquierda de `.custom-select`.
- **Recomendación:** Usar `bootstrap::` en `page.php` para emitir solo `form-select` en Moodle 5.x (sin `custom-select` ni `mr-*`), y revisar la regla del tema / `appearance: none` en `.local-syllabus select` para evitar el doble indicador en Chromium.

### H-05 · [Mayor] Desbordamiento horizontal en móvil (`390×844`) por `dl.row.sy-ficha` y `delivery.php` / asistente de migración
- **Ubicación:** `unit.php?id=1`, `plan.php?id=1`, `syllabus.php?id=2`, `delivery.php?id=1` (sitio 5.3) y `delivery_action.php?do=migrate&id=1` (sitio 4.5) · `390×844`.
- **Evidencia:** [53-02-plan-courses-390.png](capturas/2026-12-06-pasada-visual-1.1/53-02-plan-courses-390.png), [53-03-syllabus-390.png](capturas/2026-12-06-pasada-visual-1.1/53-03-syllabus-390.png), [45-04-delivery-migrate-390.png](capturas/2026-12-06-pasada-visual-1.1/45-04-delivery-migrate-390.png).
- **Qué ocurre:** En 5.3 a `390×844`, `dl.row.sy-ficha` introduce márgenes negativos laterales (`--bs-gutter-x`) que provocan barra de desplazamiento horizontal en toda la página. En 4.5 a `390×844`, la tabla *Correspondencia de las temáticas con la revisión vigente* del asistente de migración (`387.8 px`) desborda su contenedor (`315.4 px`) y recorta la columna derecha.
- **Recomendación:** Añadir `mx-0` a `dl.row.sy-ficha` (y envolver la tabla del asistente de migración en `.table-responsive` con `overflow-wrap: anywhere` en títulos largos).

### H-06 · [Mayor] Tabla de `catalogs.php` sin `.table-responsive` en móvil y pestañas cortadas en escritorio
- **Ubicación:** `catalogs.php` · Perfil `pilot_sofia` · Sitios 4.5 y 5.3 (`1280×800` y `390×844`).
- **Evidencia:** [53-01-catalogs-1280.png](capturas/2026-12-06-pasada-visual-1.1/53-01-catalogs-1280.png), [45-01-catalogs-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-01-catalogs-1280.png), [45-01-catalogs-390.png](capturas/2026-12-06-pasada-visual-1.1/45-01-catalogs-390.png).
- **Qué ocurre:** En 5.3 a `390×844`, la tabla de catálogos se recorta por el borde derecho al no estar envuelta en `.table-responsive`. En `1280×800` (4.5 y 5.3), la fila única de 11 pestañas recorta a mitad de palabra una pestaña en el borde derecho y la barra de scroll horizontal queda pegada al borde inferior de la pestaña activa.
- **Recomendación:** Envolver la tabla de `catalogs.php` en `.table-responsive` y añadir un margen inferior/padding (`pb-2`) o un indicador sutil de desplazamiento al contenedor de pestañas horizontales.

### H-07 · [Mayor] `tracking.php` sin `unitid` lanza `missingparam` y la tabla de 10 columnas desborda en `1280×800` (5.3)
- **Ubicación:** `tracking.php` · Perfil `pilot_andres` · Sitios 4.5 y 5.3 (`1280×800` y `390×844`).
- **Evidencia:** [53-06-tracking-1280.png](capturas/2026-12-06-pasada-visual-1.1/53-06-tracking-1280.png), [45-06-tracking-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-06-tracking-1280.png).
- **Qué ocurre:** Entrar directamente a `/local/syllabus/tracking.php` sin `?unitid=` arroja `missingparam` (HTTP `404`). Con `unitid=2` en 5.3 a `1280×800`, la tabla de 10 columnas excede el ancho disponible y exige scroll horizontal incluso en escritorio para ver las columnas finales (*Entrega comprometida*, *Versión de la carta enviada* y *Acciones*).
- **Recomendación:** Si falta `unitid` en `tracking.php`, resolver automáticamente la unidad única del usuario o mostrar selector de unidad (como `indicators.php`). En la tabla, compactar cabeceras o agrupar columnas secundarias para evitar scroll horizontal en `1280 px`.

### H-08 · [Menor] Selector móvil de apartados en `syllabus.php` pierde el estado «Con contenido» / «Pendiente» y desalinea píldora en escritorio
- **Ubicación:** `syllabus.php` · Perfiles `pilot_andres` / `pilot_sofia` · Sitios 4.5 y 5.3 (`1280×800` y `390×844`).
- **Evidencia:** [45-03-syllabus-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-03-syllabus-1280.png), [53-03-syllabus-390.png](capturas/2026-12-06-pasada-visual-1.1/53-03-syllabus-390.png).
- **Qué ocurre:** En `390×844`, el menú lateral pasa a un `<select>` («Apartados de la carta») que solo muestra número y nombre, ocultando si el apartado está «Con contenido» o «Pendiente». Además, en 4.5 a `1280×800`, en ítems de dos líneas como `5. Resultados de aprendizaje (RAI y RAP)`, la píldora `Pendiente` cae alineada a la segunda línea.
- **Recomendación:** Incluir el estado en el texto de cada `<option>` móvil (p. ej. `2. Justificación · Pendiente`) y aplicar `align-items: center` + `flex-shrink: 0` en el enlace del menú lateral.

### H-09 · [Menor] Vocabulario vigente (D-100 / D-101) y concordancia de género residuales
- **Ubicación:** `syllabus.php` (apartados 1 y 12), `subjects.php`, `decision.php` (`?type=sylrev&do=submit`), `catalogs.php` · Sitio 4.5 (`1280×800`).
- **Evidencia:** [45-03-syllabus-submit-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-03-syllabus-submit-1280.png).
- **Qué ocurre:**
  - `syllabus.php` (apartados 1 y 12): dice `Planes que la incluyen` en lugar de `Planes que lo incluyen` (por «curso»).
  - `subjects.php`: columna Estado dice `Activa` en lugar de `Activo` (por «curso»).
  - `decision.php`: `Se remite la carta... para corregirlo, primero retírelo` debería concordar en femenino (`para corregirla, primero retírela`).
  - `catalogs.php`: la última pestaña dice `Tipo de recurso` en singular frente al plural del resto (`Tipos de cursos`, `Tipos de competencias`).
- **Recomendación:** Ajustar esas cuatro cadenas en `lang/es/local_syllabus.php` (y revisar su equivalente en `lang/en`).

### H-10 · [Menor] `pilot_sofia` (gestor curricular) no tiene acceso a `indicators.php` y advertencia vacía en `package.php?id=3`
- **Ubicación:** `indicators.php` (`pilot_sofia`), `package.php?id=3` (`pilot_rocio`) · Sitios 4.5 y 5.3.
- **Evidencia:** [45-05-package-rocio-1280.png](capturas/2026-12-06-pasada-visual-1.1/45-05-package-rocio-1280.png).
- **Qué ocurre:** `pilot_sofia` recibe `error:accessdenied` en `indicators.php` (en 4.5 y 5.3), mientras `pilot_tomas` y `pilot_marta` sí acceden. Por otro lado, en `package.php?id=3`, la advertencia de contexto de uso imprime `tiene autorizada la modalidad : justifique el contexto de uso` con el espacio en blanco tras `modalidad`.
- **Recomendación:** Confirmar si `manager` (`pilot_sofia`) debe tener capacidad de lectura en `indicators.php`, y manejar en `package_view.php` el caso de lista de modalidades autorizadas vacía igual que en `request.php`.

### H-11 · [Menor] Pendientes de la hoja de ruta (U1, U2, U3) confirmados como aún no implementados en `1.0.7`
- **Ubicación:** Varias páginas · Sitios 4.5 y 5.3.
- **Qué ocurre:** Se verificaron los puntos listados en `docs/pruebas/hoja-de-ruta-ajustes.md` como pendientes para esta pasada/bloque Q:
  - **U1:** No hay selector compacto por unidad en `index.php` (cuando hay 1 o varias unidades); en `pilot_sofia` el título largo «Gestión Curricular para la oferta virtual» se agrupa en «Más» (4.5) o tarda un instante en hidratarse vía React (5.3).
  - **U2:** En `plan.php`, no hay resumen numérico en la cabecera ni acceso directo a solicitudes desde la malla; la vista previa en `syllabus_copy.php` no pudo comprobarse por no haber curso sin carta en el piloto.
  - **U3:** En `delivery.php`, las métricas (`Avance de la elaboración`, `Aprobación`, `Suficiencia`) siguen como `<dl class="row sy-avance">` y no como tarjetas KPI; no hay resaltado de entrega activa en `deliveries.php`; recursos, fuentes y comentarios están apilados sin pestañas (`nav-tabs`); y la rúbrica solo muestra la línea resumen, no una tabla de criterios.
- **Recomendación:** Priorizar para `1.1` (bloque Q) las tarjetas de métricas y la tabla de rúbrica en `delivery.php`, además de las pestañas de recursos/fuentes/comentarios si la densidad de entregas largas lo requiere.

---

## Diferencias 4.5 frente a 5.3 (para `docs/hoja-de-ruta-5.3.md`)

| Aspecto | Moodle 4.5 (Bootstrap 4.6.2, `bambuco`) | Moodle 5.3 (Bootstrap 5, `boost`) | Recomendación |
| --- | --- | --- | --- |
| `<select>` de filtros y `url_select` | Triángulo `▼` ocasional bajo `.custom-select` en `units.php` / `indicators.php`. | Doble indicador generalizado (chevrón SVG BS5 + `▼` en segunda línea) por mezclar `custom-select form-select` en `page.php` y reglas de `single_select` / `url_select`. | Emitir solo `form-select` en 5.x vía `bootstrap.php` y suprimir el triángulo nativo duplicado. |
| Márgenes `dl.row.sy-ficha` en móvil (`390×844`) | Sin desbordamiento horizontal global. | `dl.row.sy-ficha` provoca scroll horizontal en `unit.php`, `plan.php` y `syllabus.php` por `--bs-gutter-x`. | Añadir `mx-0` a `dl.row.sy-ficha`. |
| Clases heredadas BS4 en markup | Válidas en BS 4.6 (`mr-*`, `custom-select`, `fade in`). | `page.php` sigue imprimiendo `me-2 mr-2`, `me-3 mr-3` y `custom-select form-select`; alertas core emiten `fade in`. | Usar los helpers de `local_syllabus\output\bootstrap` en `page.php` en lugar de duplicar clases BS4+BS5. |
| Navegación principal y migas | Nombre largo en «Más» cuando hay Administración (`pilot_sofia`); botón «Panel lateral» en móvil sin cajón visible en `bambuco`. | PrimaryNav en React (`@moodle/lms/core/nav/PrimaryNav`) hidrata la píldora tras la carga inicial; en `390×844` las migas truncan códigos (`1...`). | Sin cambio en el plugin para PrimaryNav; vigilar en `hoja-de-ruta-5.3.md`. |
| Iconos FA6 y tarjetas | Iconos `fa-regular` y tarjetas con sombra/fondo transparente correctos. | Iconos FA6, badges pill y tarjetas KPI/módulos renderizan correctamente en BS5. | Mantener. |

---

## Preguntas para Alejandro

1. **N9 en `units.php` (H-01):** ¿Debe `units.php` lanzar `error:accessdenied` cuando el usuario no tiene ninguna asignación ni rol de Syllabus (`pilot_sinrol`), o se prefiere conservar el estado vacío HTTP `200` «Todavía no hay unidades que usted pueda ver»?
2. **Solo lectura institucional del `admin` (H-02):** ¿Confirmas incluir `is_siteadmin()` en la condición de `units.php` para que el administrador del sitio vea el aviso discreto «Solo lectura institucional»?
3. **Acceso de `pilot_sofia` a `indicators.php` (H-10):** ¿El gestor curricular (`manager`) debe tener acceso a `indicators.php` en el piloto o solo `pilot_tomas`, `pilot_marta` y responsables académicos?
4. **Pendientes del bloque Q (H-11):** De los pendientes listados en `hoja-de-ruta-ajustes.md` (tarjetas de métricas y tabla de rúbrica en `delivery.php`, pestañas de recursos/fuentes/comentarios, selector compacto en `index.php`), ¿cuáles entran en `1.1.0` y cuáles se dejan para una iteración posterior?
