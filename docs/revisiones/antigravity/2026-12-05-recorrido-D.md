# Informe de recorrido guiado · Sesión D

- **Fecha:** 2026-12-05
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Base de partida:** `snapshot-C` (estado continuo tras el cierre de la sesión C)
- **Usuarios usados:** `pilot_laura`, `pilot_andres`, `pilot_julian`, `pilot_ines`
- **Alcance completado:** pantallas 1 a 4 de la sesión D (`P-080`, `P-081` desarrollo y comentarios, `P-082`, `P-081` asistente de migración, completa)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RD-001 | P-080 | interfaz | `pilot_andres` | «Aprobado. Aceptó también las recomendaciones visuales.» *(Recomendaciones aceptadas: resaltar la entrega activa en curso; mostrar Devoluciones por insuficiencia en tarjetas métricas compactas).* | — | — | | `capturas/2026-12-05-recorrido-D/p080-andres-deliveries.png` |
| RD-002 | P-081 | interfaz | `pilot_julian` | «Acepto tus recomendaciones» *(Recomendaciones aceptadas: separar Recursos, Fuentes y Comentarios en pestañas secundarias o tarjetas colapsables; botón directo Usada/No pertinente junto a cada fuente).* | — | — | | `capturas/2026-12-05-recorrido-D/p081-julian-developed.png` |
| RD-003 | P-081 | lógica | `pilot_julian` | «en la interfaz donde el profesor experto hace el desarrollo temático e ingresa la información. Lo primero es dejar en la parte superior, en desarrollo temático, ese campo de desarrollo disciplinar, que es obligatorio. Los elementos de contexto de aplicación: vamos a poner allí, en primer lugar, la pregunta orientadora, que la vamos a dejar como un elemento obligatorio. Pero las cuestiones de contextualización, ejemplificación y aplicación vamos a ponerlas como opcionales. [...] contexto y aplicación, esa sección vamos a poner opcional. El título desencabezado (va a aparecer como opcional)» | Desarrollo temático / Contexto y aplicación | Reordenar: `Desarrollo disciplinar` (obligatorio arriba); en `Contexto y aplicación (opcional)`: `Pregunta orientadora` (obligatoria) + `Contextualización`, `Ejemplificación` y `Aplicación` (opcionales) | | `capturas/2026-12-05-recorrido-D/p081-julian-developed.png` |
| RD-004 | P-081 | lógica | `pilot_julian` | «Por esa misma razón, la justificación académica de la ausencia de ejemplificación y aplicación, vamos a eliminar ese campo.» | Justificación académica de la ausencia de ejemplificación y aplicación | *(Eliminar campo)* | | `capturas/2026-12-05-recorrido-D/p081-julian-developed.png` |
| RD-005 | P-081 | lógica | `pilot_julian` | «vamos a agregar un campo adicional que tiene que ver con recursos educativos sugeridos: un campo de texto para que el profesor diga qué tipo de videos quiere, si quiere hacer un podcast, si quiere hacer un interactivo, etcétera, etcétera.» | — | Recursos educativos sugeridos | | `capturas/2026-12-05-recorrido-D/p081-julian-developed.png` |
| RD-006 | P-082 | interfaz | `pilot_andres` | «Sugerencias aprobadas, avancemos.» *(Sugerencias aprobadas: unificar «tus observaciones» a «sus observaciones»; compactar los 5 criterios de la rúbrica en tabla `Criterio | Valoración | Observación`).* | — | — | | `capturas/2026-12-05-recorrido-D/p082-rubric-return.png` |
| RD-007 | P-081 | interfaz | `pilot_andres` | «Aprobadas sugerencias, avancemos.» *(Sugerencias aprobadas en Asistente de migración: diferenciar visualmente las 4 categorías con píldoras/colores; cambiar botón «Continuar» por «Crear entrega migrada» o «Migrar entrega»).* | Continuar | Crear entrega migrada / Migrar entrega | | `capturas/2026-12-05-recorrido-D/p081-migrate.png` |

---

## 2. Tabla de cobertura

| Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-080 Insumos: lista de entregas | `pilot_andres`, `pilot_laura` | R | R | R | R | RD-001 |
| P-081 Entrega: temáticas, recursos y comentarios | `pilot_andres`, `pilot_julian`, `pilot_ines` | R | R | R | R | RD-002, RD-003, RD-004, RD-005 |
| P-082 Remitir y valorar la entrega (rúbrica) | `pilot_julian`, `pilot_andres` | R | R | R | R | RD-006 |
| P-081 Entrega: asistente de migración | `pilot_andres` | R | R | R | R | RD-007 |

---

## 3. Hallazgos técnicos del revisor

1. **[Menor] Agregar recurso o marcar fuente revierte la temática de `Desarrollada` a `En desarrollo` (`P-081`)**
   - **Ubicación:** `/local/syllabus/delivery_resource.php` y `/local/syllabus/delivery_sources.php`
   - **Detalle:** Cuando la temática `1.1` ya estaba marcada como `Desarrollada` (`100 %`), al asociarle un recurso nuevo o marcar su fuente bibliográfica como `Usada`, el estado de `1.1` volvió a `En desarrollo` (`0 %`) y exigió volver a pulsar `Marcar como desarrollada`.
   - **Recomendación:** Evaluar si marcar una fuente o adjuntar un recurso complementario debe invalidar la marca de `Desarrollada` o mantenerla cuando los campos obligatorios no cambian.

2. **[Menor] Tuteo inconsistente en devolución de entrega (`P-082`)**
   - **Ubicación:** `/local/syllabus/decision.php?type=delivery&id=2&do=return`
   - **Detalle:** El texto principal dice *«vuelve a borrador con tus observaciones»*, mientras la sección de rúbrica dice *«Valore cada criterio»*.
   - **Recomendación:** Unificar a tratamiento formal (*«con sus observaciones»*).

3. **[Menor] Entrega piloto #1 (`delivery.php?id=1`) con 0 temáticas en alcance (`P-080`, `P-081`)**
   - **Ubicación:** `/local/syllabus/delivery.php?id=1`
   - **Detalle:** La entrega en borrador creada por `seed_pilot.php` antes de que `10401A r1` tuviera temáticas quedó con `0 de 0 temáticas desarrolladas (0 %)`; fue necesario iniciar una segunda entrega (`delivery.php?id=2`) sobre la carta ya vigente para tener la temática `1.1` en el alcance.

---

## 4. Cierre de sesión y dónde retomar

- **Cierre de Alejandro sobre la sesión D:**
  - **¿El hilo de la sesión tuvo la lógica que esperaba?:** «Todo está muy bien»
  - **¿Qué cambiaría?:** Sin cambios adicionales.
- **Pendientes:** Ninguno abierto de la sesión D.
- **Dónde retomar:** **Sesión E** (a partir de `snapshot-D`).

---

## 5. Estado del sitio al cerrar

- **Copia de seguridad `snapshot-D` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-D\pruebasmdl45-snapshot-D.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-D\pruebasmoodledata-snapshot-D.zip`
- **Cartas de `10401 · Matemáticas básicas`:**
  - `10401B r1` (`syllabus.php?id=4`): **`Vigente`** (aprobada con `acta-ficticia.pdf` en sesión D; `10401A r1` pasó a `Histórica`).
- **Entregas de insumos de `10401`:**
  - `delivery.php?id=2` (ligada a `10401A r1`, alcance `Integral`): **`Aprobada`** (`Suficiente en los cinco criterios`), con temática `1.1` desarrollada, fuente `Haeussler...` marcada `Usada`, recurso `Episodio 1: Ecuaciones en la empresa (ficticio)` (`Podcast (ficticio)`, `recurso-ficticio.pdf`) y comentario de revisión disciplinar de `pilot_ines` (`2026-12-05` → `2027-01-01`). Muestra etiqueta `revisión no vigente` y botón `Asistente de migración` disponible (sin ejecutar la migración todavía para conservar la entrega aprobada lista para CREA en sesión E, o migrarla en sesión E si se requiere sobre `10401B r1`).
