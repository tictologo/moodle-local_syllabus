# Informe de recorrido guiado · Sesión B

- **Fecha:** 2026-12-05
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Base de partida:** `snapshot-A` restaurado antes de iniciar
- **Usuarios usados:** `pilot_laura`, `pilot_andres`, `pilot_tomas`, `pilot_sofia`, `pilot_marta`
- **Alcance completado:** pantallas 1 a 7 de la sesión B (`P-040`, `P-041`, `P-050`, `P-052`, `P-053`, `P-051`, `P-054`, completa)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RB-001 | P-040 | lenguaje | `pilot_laura` | «En términos de lenguaje. Creo que, en lugar de RAP, poner la expresión completa: "Resultados de aprendizaje del programa". Por lo demás, creo que esta pantalla no tiene más novedades. Todo es claro y fluye bien.» | RAP | Resultados de aprendizaje del programa | | `capturas/2026-12-05-recorrido-B/p040-laura-ref.png` |
| RB-002 | P-041 | lenguaje | `pilot_laura` | «Confirmando el tema de cambiar RAP por resultado aprendizaje programa, lo demás lo veo muy bien» | RAP | Resultados de aprendizaje del programa | | `capturas/2026-12-05-recorrido-B/p041-rap-form.png` |
| RB-003 | P-041 | interfaz | `pilot_laura` | «tus propuestas visuales las acepto.» *(Propuestas aceptadas: separar visualmente el bloque del formulario respecto al encabezado `101 · Registrar RAP`; mostrar ejemplo de formato esperado en `Código del RAP` directamente bajo el campo).* | — | — | | `capturas/2026-12-05-recorrido-B/p041-rap-form.png` |
| RB-004 | P-050 | interfaz | `pilot_laura` | «No tengo observaciones en esta pantalla y acepto tus recomendaciones visuales.» *(Recomendaciones aceptadas: estado vacío con orientación breve y tarjeta limpia; unificar formato de migas de pan entre Referentes y Planes).* | — | — | | `capturas/2026-12-05-recorrido-B/p050-plans-empty.png` |
| RB-005 | P-052 | interfaz | `pilot_laura` | «Sin novedades en la propuesta inicial y acepto tus mejoras visuales.» *(Mejoras aceptadas: etiquetar el desglose `48 + 96` como `48 AD + 96 TI`; separar acciones de flujo de las acciones de mantenimiento en la columna Acciones).* | — | — | | `capturas/2026-12-05-recorrido-B/p052-laura-101.png` |
| RB-006 | P-053 | interfaz | `pilot_laura` | «Sin novedades en la interfaz y acepto tus recomendaciones. Recuerda también que habíamos cambiado la palabra "asignatura" por "cursos", pero eso es parte de un cambio que se hizo más arriba y todavía no se ha implementado.» *(Recomendaciones aceptadas: pestañas o filtro por estado cuando haya solicitudes enviadas/atendidas/rechazadas; acceso directo desde la malla del plan).* | — | — | | `capturas/2026-12-05-recorrido-B/p053-laura-requests.png` |
| RB-007 | P-051 | interfaz | `pilot_laura` | «en la matriz de articulación de la revisión aprobada del plan: hay unos contenedores que dicen "sin distribución" [en pantalla: "Sin contribución"], que se superponen en la parte de arriba y no dejan ver la segunda columna después de RAP. Quizás sea un error de visualización.» | — | — | | `capturas/2026-12-05-recorrido-B/p051-plan-laura.png` |
| RB-008 | P-051 | interfaz | `pilot_laura` | «por lo demás, acepto tus mejoras visuales recomendadas.» *(Mejoras aceptadas: organizar el plan en pestañas como en la maqueta; corregir la tabla de matriz de articulación a ancho completo; mostrar resumen numérico de créditos y cursos en cabecera).* | — | — | | `capturas/2026-12-05-recorrido-B/p051-plan-laura.png` |
| RB-009 | P-054 | interfaz | `pilot_laura` | «acepto tus recomendaciones visuales.» *(Recomendaciones aceptadas: mostrar el nivel/semestre junto al código en el buscador de curso exigido; unificar `Cancelar` y `Atrás` en un solo retorno claro).* | — | — | | `capturas/2026-12-05-recorrido-B/p054-requisites.png` |

---

## 2. Tabla de cobertura

| Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-040 Referentes curriculares y RAP: lista | `pilot_laura`, `pilot_andres` | R | R | R | R | RB-001 |
| P-041 RAP: crear, aprobar, relacionar con RAI | `pilot_laura`, `pilot_tomas`, `pilot_sofia` | R | R | R | R | RB-002, RB-003 |
| P-050 Planes de estudio: lista y creación | `pilot_laura`, `pilot_andres` | R | R | R | R | RB-004 |
| P-052 Asignaturas de la unidad: lista, crear, archivar | `pilot_laura`, `pilot_andres` | R | R | R | R | RB-005 |
| P-053 Solicitud de asignatura nueva a un departamento | `pilot_laura`, `pilot_andres` | R | R | R | R | RB-006 |
| P-051 Plan: malla, asignaturas, aprobación y verificación | `pilot_laura`, `pilot_sofia`, `pilot_marta` | R | R | R | R | RB-007, RB-008 |
| P-054 Prerrequisitos y correquisitos | `pilot_laura` | R | R | R | R | RB-009 |

---

## 3. Hallazgos técnicos del revisor

1. **[Mayor] Solapamiento visual en la tabla `Matriz de articulación de la revisión aprobada del plan` (`P-051`)**
   - **Ubicación:** `/local/syllabus/plan.php?id=1`
   - **Detalle:** A `1280×800`, la columna `Asignaturas que contribuyen` muestra recuadros blancos (`Sin contribución`) superpuestos sobre la parte superior de la tabla, dificultando su lectura (confirmado también por Alejandro en `RB-007`).
   - **Recomendación:** Revisar el CSS/estructura de la tabla de matriz de articulación para que no desborde ni superponga sus celdas.

2. **[Mayor] Tipo de requisito guardado como `Correquisito` al seleccionar `Prerrequisito` (`P-054`)**
   - **Ubicación:** `/local/syllabus/requisites.php?participationid=3`
   - **Detalle:** Al agregar `10401 · Matemáticas básicas` con `Tipo de requisito` seleccionado en `Prerrequisito`, la fila guardada en `Requisitos registrados` se mostró como `Correquisito`.
   - **Recomendación:** Revisar el mapeo del valor seleccionado en `Tipo de requisito` al guardar en `requisites.php`.

3. **[Menor] Ausencia de pestañas internas en `plan.php` respecto a la guía y la maqueta (`P-051`)**
   - **Ubicación:** `/local/syllabus/plan.php`
   - **Detalle:** Toda la información del plan (metadatos, malla, decisiones y matriz de articulación) se renderiza en una sola página vertical sin pestañas (`Malla`, `Asignaturas`, `Aprobación y verificación`, `Solicitudes al departamento`).
   - **Recomendación:** Organizar el contenido en pestañas siguiendo la maqueta `planes-asignaturas/prototipo.html`.

4. **[Menor] Catálogo de RAI institucionales vacío en el piloto (`P-041`)**
   - **Ubicación:** `/local/syllabus/catalogs.php?type=rai`
   - **Detalle:** El escenario piloto no traía ningún RAI cargado ni verificado, por lo que fue necesario crear `RAI-01` con `pilot_tomas` y verificarlo con `pilot_sofia` antes de vincularlo desde `rap_map.php`.
   - **Recomendación:** Mantener la indicación actual o valorar incluir al menos un RAI ficticio verificado en el generador del piloto si se requiere directo.

---

## 4. Cierre de sesión y dónde retomar

- **Cierre de Alejandro sobre la sesión B:**
  - **¿El hilo de la sesión tuvo la lógica que esperaba?:** «Creo que la lógica ha funcionado muy bien»
  - **¿Qué cambiaría?:** «me gusta mucho el hecho de que tú puedas revisar una vez más toda la interfaz y hacer propuestas de mejora.»
- **Pendientes:** Ninguno abierto de la sesión B.
- **Dónde retomar:** **Sesión C** (a partir de `snapshot-B`, incluyendo la adopción de la revisión de `10401` en el plan `ADM-P2` cuando exista su carta vigente).

---

## 5. Estado del sitio al cerrar

- **Copia de seguridad `snapshot-B` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-B\pruebasmdl45-snapshot-B.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-B\pruebasmoodledata-snapshot-B.zip`
- **Catálogos (`P-041`):** creado y verificado `RAI-01` (`Pensamiento estratégico, ético y compromiso social (ficticio)`).
- **Referentes y RAP en unidad 101 (`P-040`, `P-041`):**
  - Revisión 1 de referentes (`PEP Administración de Empresas 2026 (ficticio)`).
  - `RAP-01` (`Revisión 1 · Aprobado`) y `RAP-02` (`Revisión 2 · Aprobado` tras probar `Nueva revisión`), ambos vinculados a `RAI-01`.
- **Asignaturas y solicitudes (`P-052`, `P-053`):**
  - En unidad 104: creada y archivada con motivo `10403 · Cálculo diferencial (ficticio)` (`CBA 403`, `Archivada`).
  - Solicitud de asignatura nueva de 101 a 104 atendida por `pilot_andres`, creando `10404 · Estadística aplicada a los negocios (ficticia)` (`CBA 404`, `Procede de 10401`, `Activa`).
- **Plan de estudios `ADM-P2` (`P-050`, `P-051`, `P-054`):**
  - `ADM-P2 · Plan de estudios Administración de Empresas 2026 (ficticio)` (`plan.php?id=1`), con `10401` (común, nivel 1), `10404` (común, nivel 1) y `10106` (propia, nivel 2).
  - Aprobado por `pilot_laura` con `acta-ficticia.pdf`, verificado institucionalmente por `pilot_sofia` (`Verificada`), clasificación `Vigente`.
  - Prerrequisito/correquisito probado (`10401` agregado y quitado en `10106`, quedando sin requisitos registrados).
