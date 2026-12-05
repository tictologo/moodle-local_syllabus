# Informe de recorrido guiado · Sesión C

- **Fecha:** 2026-12-05
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Base de partida:** `snapshot-B` (estado continuo tras el cierre de la sesión B)
- **Usuarios usados:** `pilot_carlos`, `pilot_marta`, `pilot_sofia`, `pilot_andres`, `pilot_laura`
- **Alcance completado:** pantallas 1 a 8 de la sesión C (`P-061`, `P-070`, `P-071`, `P-072`, `P-055`, `P-060`, `P-062`, `P-073`, completa)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RC-001 | P-061 | interfaz | `pilot_carlos` | «Sin novedades que reportar y acepto recomendaciones. visuales» *(Recomendaciones aceptadas: indicador de estado por apartado en el menú lateral; resumir validación junto al botón principal de remisión).* | — | — | | `capturas/2026-12-05-recorrido-C/p061-carlos-editor.png` |
| RC-002 | P-070 | interfaz | `pilot_carlos` | «Sin novedad, acepto recomendaciones.» *(Recomendaciones aceptadas: unificar «retíralo» a «retírelo» por consistencia de trato en usted; mostrar resumen rápido de lo que se remite en la confirmación).* | — | — | | `capturas/2026-12-05-recorrido-C/p070-submit-form.png` |
| RC-003 | P-071 | interfaz | `pilot_andres` | «Sin novedad, acepto recomendaciones.» *(Recomendaciones aceptadas: píldora visual verde/naranja en la columna Advertencias; texto corto o tooltip claro en «Revisar» como acción principal).* | — | — | | `capturas/2026-12-05-recorrido-C/p071-andres-inbox.png` |
| RC-004 | P-072 | interfaz | `pilot_andres` | «Acepto recomendaciones sin novedad adicional.» *(Recomendaciones aceptadas: unificar «Apruebas el contenido exacto…» a «Usted aprueba el contenido exacto…»; enmarcar en bloque suave la tabla de estrategias frente al formulario del acta PDF).* | — | — | | `capturas/2026-12-05-recorrido-C/p072-approve-form.png` |
| RC-005 | P-055 | interfaz | `pilot_laura` | «Acepto propuestas sin novedades adicionales.» *(Propuestas aceptadas: integrar el selector de RAP directamente en la tabla de objetivos sin duplicarla arriba y abajo; mostrar casillas visibles para los RAP del programa).* | — | — | | `capturas/2026-12-05-recorrido-C/p055-contribution.png` |
| RC-006 | P-060 | interfaz | `pilot_andres` | «Acepto propuestas de mejora.» *(Propuestas aceptadas: previsualizar dinámicamente el código resultante `A r2` vs `B r1` según la clasificación elegida; separar el subtítulo en tarjeta limpia).* | — | — | | `capturas/2026-12-05-recorrido-C/p060-revise-form.png` |
| RC-007 | P-062 | interfaz | `pilot_andres` | «Acepto propuestas.» *(Propuestas aceptadas: vista previa dinámica de componentes al elegir carta origen en duplicación; listar entregas/planes afectados en comparación).* | — | — | | `capturas/2026-12-05-recorrido-C/p062-copy-preview.png` |
| RC-008 | P-073 | interfaz | `pilot_andres` | «Aprobado» *(Recomendaciones aceptadas: nota explicativa cuando hay varios pendientes que requieren acta y no aplica lote; unificar «Aprobación en lote» vs. «Aprobación agrupada»).* | — | — | | `capturas/2026-12-05-recorrido-C/p073-approvals-batch.png` |

---

## 2. Tabla de cobertura

| Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-061 Editor de la carta (12 apartados) | `pilot_carlos`, `pilot_marta` | R | R | R | R | RC-001 |
| P-070 Remitir la carta a aprobación | `pilot_carlos` | R | R | R | R | RC-002 |
| P-071 Bandeja de aprobaciones | `pilot_andres`, `pilot_sofia`, `pilot_marta` | R | R | R | R | RC-003 |
| P-072 Decisión: aprobar, devolver o retirar | `pilot_andres`, `pilot_carlos` | R | R | R | R | RC-004 |
| P-055 Asignaturas comunes: adopción y RAP | `pilot_laura` | R | R | R | R | RC-005 |
| P-060 Crear carta / nueva revisión | `pilot_andres` | R | R | R | R | RC-006 |
| P-062 Comparar, duplicar y alerta | `pilot_andres` | R | R | R | R | RC-007 |
| P-073 Aprobación en lote | `pilot_andres` | R | R | R | R | RC-008 |

---

## 3. Hallazgos técnicos del revisor

1. **[Menor] Tuteo inconsistente en pantallas de decisión (`P-070`, `P-072`)**
   - **Ubicación:** `decision.php` (`do=submit` y `do=approve`)
   - **Detalle:** Los textos dicen *«para corregirlo, primero retíralo»* (`P-070`) y *«Apruebas el contenido exacto…»* (`P-072`), mientras el resto del plugin trata de *usted*.
   - **Recomendación:** Unificar las cadenas de idioma a tratamiento formal (*usted*).

2. **[Menor] `syllabus_copy.php` sin vista previa dinámica de conteos (`P-062`)**
   - **Ubicación:** `/local/syllabus/syllabus_copy.php?subjectid=5`
   - **Detalle:** Al elegir la carta de origen se muestra el texto explicativo general de qué tipos de componentes se copian, pero no la vista previa dinámica con cantidades (objetivos, temáticas, estrategias) de la maqueta `#duplicar`.
   - **Recomendación:** Valorar añadir el resumen cuantitativo de la carta origen al seleccionarla.

3. **[Menor] `10402` ya tiene borrador en el piloto; duplicación probada hacia `10404` (`P-062`)**
   - **Ubicación:** `/local/syllabus/syllabus_copy.php?subjectid=3`
   - **Detalle:** `10402 · Estadística` ya trae la carta `10402A r1` en borrador desde `seed_pilot.php`, por lo que `syllabus_copy.php?subjectid=3` redirige correctamente a `10402A r1` con *«La asignatura ya tiene carta: abra su revisión de trabajo.»*. La duplicación desde `10401A r1` se probó sobre `10404` (creada en la sesión B sin carta).
   - **Recomendación:** En futuras ediciones de `indicacion-sesion-C.md`, mencionar `10404` o una asignatura nueva sin carta para `P-062`.

4. **[Menor] Aprobación en lote (`P-073`) no aplica a cartas descriptivas**
   - **Ubicación:** `/local/syllabus/approvals.php?unitid=2`
   - **Detalle:** Con dos cartas descriptivas pendientes sin advertencias (`10401B r1` y `10404A r1`), `approvals.php` no muestra controles de lote, acorde con D-059 / S17 (cartas y planes exigen acta PDF y se deciden uno a uno; la aprobación agrupada aplica a entregas de insumos).
   - **Recomendación:** Añadir en `approvals.php` una nota informativa cuando haya múltiples cartas/planes pendientes, y probar la aprobación agrupada en la sesión D con entregas de insumos.

5. **[Menor] `pilot_laura` recibe `error:accessdenied` en `syllabus.php?id=2` (`P-055`)**
   - **Ubicación:** `/local/syllabus/syllabus.php?id=2`
   - **Detalle:** Como responsable del programa receptor (`101`), Laura no accede directamente a la carta de `10401` (departamento `104`): adopta su revisión vigente desde `plan.php?id=1` y gestiona allí la contribución a los RAP (acorde con D-012).

---

## 4. Cierre de sesión y dónde retomar

- **Cierre de Alejandro sobre la sesión C:**
  - **¿El hilo de la sesión tuvo la lógica que esperaba?:** «Con los últimos cambios que hicimos, creo que el hilo de la sesión tuvo la lógica que yo esperaba: poder reconocer todas las interfaces, cómo operan, y poder escuchar tus recomendaciones y poder hacer alguna observación cuando aplique.»
  - **¿Qué cambiaría?:** Sin cambios adicionales al formato actual.
- **Pendientes:** Probar aprobación agrupada sobre entregas de insumos en la sesión D.
- **Dónde retomar:** **Sesión D** (a partir de `snapshot-C`).

---

## 5. Estado del sitio al cerrar

- **Copia de seguridad `snapshot-C` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-C\pruebasmdl45-snapshot-C.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-C\pruebasmoodledata-snapshot-C.zip`
- **Cartas descriptivas en unidad 104:**
  - `10401A r1 · Matemáticas básicas` (`syllabus.php?id=2`): **`Vigente`**, aprobada por `pilot_andres` con `acta-ficticia.pdf`, y con alerta de actualización registrada (*«Actualizar bibliografía recomendada para el próximo periodo (ficticio).»*).
  - `10401B r1 · Matemáticas básicas` (`syllabus.php?id=4`): creada como `A r2` (corrección formal), editada en Justificación, reclasificada a cambio sustantivo (`10401B r1`) y remitida -> **`Pendiente de aprobación`**.
  - `10404A r1 · Estadística aplicada a los negocios (ficticia)` (`syllabus.php?id=5`): creada por duplicación de `10401A r1` y remitida -> **`Pendiente de aprobación`**.
- **Plan `ADM-P2` (unidad 101):**
  - `10401 · Matemáticas básicas` con revisión vigente **`10401A r1` adoptada** y contribución propuesta hacia `RAP-01` (con botón `Confirmar contribuciones (1)` disponible para Laura).
