# Informe de recorrido guiado · Sesión A

- **Fecha:** 2026-12-02
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Usuarios usados:** `pilot_sofia`, `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_carlos`, `pilot_julian`, `pilot_ines`
- **Alcance completado:** pantallas 1 a 11 de la sesión A (hasta `P-002 · Mi trabajo`, completa)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RA-001 | P-001 | lenguaje | Todos (en vista de `pilot_marta`) | «Me quedo con la segunda opción: Gestión Curricular para la oferta virtual.» | Syllabus | Gestión Curricular para la oferta virtual | | `capturas/2026-12-02-recorrido-A/p001-marta.png` |
| RA-002 | P-001 | lenguaje | Todos (en vista de `pilot_marta`) | «El subtítulo "El programa prepara y aprueba, y crea, transforma y produce", lo podemos quitar de allí.» | El programa prepara y aprueba; CREA transforma y produce. | *(Quitarlo)* | | `capturas/2026-12-02-recorrido-A/p001-marta.png` |
| RA-003 | P-001 | lenguaje | Todos (en vista de `pilot_marta`) | «definitivamente vamos a cambiar la palabra "asignatura" por "curso" en todo el sistema.» | Asignatura / Asignaturas | Curso / Cursos | | `capturas/2026-12-02-recorrido-A/p001-marta.png` |
| RA-004 | P-001 | interfaz | Todos (en vista de `pilot_marta`) | «en esta interfaz, estoy viendo muchos rectángulos uno sobre otro. Me gustaría que el fondo del layout fuera transparente, igual que el fondo de la plataforma, y que estas tarjetas, tanto del programa como los accesos directos, en la parte superior, estuviesen sobre ese fondo transparente (que no es un fondo blanco), y quizás con alguna sombra para que los separe un poco del fondo.» | — | — | | `capturas/2026-12-02-recorrido-A/p001-marta.png` |
| RA-005 | P-001 | interfaz | Todos (en vista de `pilot_marta`) | «cuando una persona tiene o acompaña varios programas o departamentos, creo importante también generar cierto tipo de separador en los items de cada departamento/programa que acompañe. [...] me gustaría que esa distinción fuera mucho más clara entre programas.» | — | — | | `capturas/2026-12-02-recorrido-A/p001-marta.png` |
| RA-006 | P-010 | lenguaje | `pilot_tomas` | «Tipos de programa -> Educación formal» (orden de pestaña: 1) | Tipos de programa | Educación formal | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-007 | P-010 | lenguaje | `pilot_tomas` | «Categorías de educación continua -> Educación continua» (orden de pestaña: 2) | Categorías de educación continua | Educación continua | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-008 | P-010 | lenguaje | `pilot_tomas` | Reordenar pestañas 3 a 5: «Unidades Académicas», «Modalidades», «Sedes». | — | — | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-009 | P-010 | lenguaje | `pilot_tomas` | «Tipos de cursos» (orden de pestaña: 6) | Tipos de curso | Tipos de cursos | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-010 | P-010 | lenguaje | `pilot_tomas` | Reordenar pestañas 7, 9 y 10: «Estructuras de plan» (7), «RAI institucionales» (9), «Estrategias de evaluación» (10). | — | — | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-011 | P-010 | lenguaje | `pilot_tomas` | «Tipologías de competencias -> Tipos competencias» (orden de pestaña: 8) | Tipologías de competencias | Tipos competencias | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-012 | P-010 | lenguaje | `pilot_tomas` | «Tipologías de recurso -> Tipo de recurso» (orden de pestaña: 11) | Tipologías de recurso | Tipo de recurso | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-013 | P-010 | interfaz | `pilot_tomas` | «las pestañas están distribuyéndose en dos filas, y eso podría ser en la navegación. Yo espero que, con los cambios que acabamos de hacer, se pueda ir a una sola fila. Así que, si tienes alguna mejora que quieras sugerir para lograr que esas pestañas se vean mucho mejor en la navegación, es bienvenida.» *(Sugerencia propuesta: pestañas con desplazamiento horizontal o menú lateral vertical de catálogos).* | — | — | | `capturas/2026-12-02-recorrido-A/p010-tomas.png` |
| RA-014 | P-010 | interfaz | `pilot_sofia` | «en esta pantalla de Sofía quizás es conveniente desaparecer la columna de acciones, porque, si no, vamos a tener ninguna acción. Podría resultar confuso mantener ahí esa expectativa de que algo debería haber en esa columna.» | — | — | | `capturas/2026-12-02-recorrido-A/p010-sofia.png` |
| RA-015 | P-011 | interfaz | `pilot_tomas` | «debajo del título de "Tipologías de recurso", "Agregar elemento" debería haber un espacio o un margen.» | — | — | | `capturas/2026-12-02-recorrido-A/p011-tomas-form.png` |
| RA-016 | P-011 | interfaz | `pilot_sofia` | «ese subtítulo, que en este caso dice "podcast ficticio", creo que sí debería ser un contenedor diferente, con un recuadro redondeado que separe el contenedor con el contenido, para que se vea mucho más legible el formulario.» | — | — | | `capturas/2026-12-02-recorrido-A/p011-sofia-verify.png` |
| RA-017 | P-020 | interfaz | `pilot_sofia` | «Anota las sugerencias que propones para que el agente que hará el desarrollo también pueda tomar decisiones frente a qué es lo que más conviene para la interfaz.» *(Sugerencias anotadas: añadir barra de búsqueda y filtros por tipo/sede/estado; compactar los cuatro botones superiores; acortar el texto largo de sede central en la columna Sede).* | — | — | | `capturas/2026-12-02-recorrido-A/p020-sofia.png` |
| RA-018 | P-022 | interfaz | `pilot_sofia` | «Si tienes una sugerencia o recomendación, puedes incluirla acá. Yo la apruebo y la ponemos dentro del documento de respuesta. Por lo demás, veo todo bien.» *(Sugerencias aprobadas: separar visualmente las acciones administrativas de la unidad frente a los accesos a módulos; destacar en un bloque más compacto la fecha límite dentro del aviso de vencimiento del registro calificado).* | — | — | | `capturas/2026-12-02-recorrido-A/p022-alert-10m.png` |
| RA-019 | P-031 | interfaz | `pilot_andres` | «no tengo novedades que reportar y acepto tus propuestas de mejora visual.» *(Propuestas aceptadas: agregar filtros por estado y buscador en la tabla; mostrar guion o estado claro cuando la celda de Acciones está vacía; distinguir visualmente asignaciones de unidad vs. de curso).* | — | — | | `capturas/2026-12-02-recorrido-A/p031-team-andres.png` |
| RA-020 | P-002 | interfaz | `pilot_carlos`, `pilot_julian` | «Acepto recomendaciones sin ninguna otra novedad que reportar.» *(Recomendaciones aceptadas: ordenar primero las asignaciones activas sobre las programadas; añadir un botón o enlace de acción explícito en columna de acción en lugar de embeberlo solo en el nombre del curso).* | — | — | | `capturas/2026-12-02-recorrido-A/p002-julian.png` |

---

## 2. Tabla de cobertura

| Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-001 Inicio | `pilot_sofia`, `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta` | R | O | R | R | RA-001, RA-002, RA-003, RA-004, RA-005 |
| P-010 Catálogos: lista | `pilot_tomas`, `pilot_sofia` | R | R | R | R | RA-006, RA-007, RA-008, RA-009, RA-010, RA-011, RA-012, RA-013, RA-014 |
| P-011 Catálogos: crear y verificar | `pilot_tomas`, `pilot_sofia` | O | O | R | R | RA-015, RA-016 |
| P-020 Lista de unidades | `pilot_sofia`, `pilot_laura` | R | R | R | R | RA-017 |
| P-021 Crear unidad | `pilot_sofia` | R | R | R | R | — |
| P-022 Ficha de la unidad | `pilot_sofia`, `pilot_laura`, `pilot_marta` | R | R | R | R | RA-018 |
| P-023 Archivar y reactivar | `pilot_sofia` | R | R | R | R | — |
| P-024 Categorías Moodle | `pilot_sofia` | R | R | R | R | — |
| P-030 Responsable, suplencia, supervisores | `pilot_sofia` | R | R | R | R | — |
| P-031 Equipo de la unidad | `pilot_andres` | R | R | R | R | RA-019 |
| P-002 Mi trabajo | `pilot_carlos`, `pilot_julian` | R | R | R | R | RA-020 |

---

## 3. Hallazgos técnicos del revisor

1. **[Mayor] Ausencia de filtros y búsqueda en la lista de unidades (`P-020`)**
   - **Ubicación:** `/local/syllabus/units.php`
   - **Detalle:** La página no renderiza barra de búsqueda ni filtros por tipo de unidad, sede o estado de gestión (`visibleInputs: 0` en `#region-main`), aunque la guía y la maqueta `inicio-programas/prototipo.html` los contemplan.
   - **Recomendación:** Incorporar el buscador y los filtros por tipo, sede y estado previstos en la maqueta.

2. **[Mayor] Ausencia de filtros por estado en el equipo académico (`P-031`)**
   - **Ubicación:** `/local/syllabus/team.php`
   - **Detalle:** No existen filtros por estado (`Activa`, `Programada`, `Vencida`, `Retirada`) en la vista real, a diferencia de la maqueta `equipo-academico/prototipo.html#equipo` y del paso correspondiente de la guía.
   - **Recomendación:** Agregar el selector o pestañas de filtro por estado en `team.php`.

3. **[Menor] Aviso de depuración `optional_param_array()` al buscar personas (`P-030`)**
   - **Ubicación:** `assignment_edit.php:90` (`\local\syllabus\assignment_edit.php`)
   - **Detalle:** Al hacer clic en `Buscar` en el selector de personas para asignar responsable o supervisor, Moodle muestra el aviso de depuración: `optional_param_array() only expects array parameters: userids`.
   - **Recomendación:** Revisar la lectura del parámetro `userids` cuando el formulario realiza la búsqueda antes de seleccionar personas.

4. **[Menor] Devolver con observación sobre elemento ya verificado (`P-011`)**
   - **Ubicación:** `/local/syllabus/catalogs.php` y `/local/syllabus/catalog_verify.php`
   - **Detalle:** Una vez un elemento pasa a `Verificado`, el botón `Devolver` desaparece de la columna `Acciones` en `catalogs.php`. Si se accede por URL a `catalog_verify.php?...&do=return`, el formulario se muestra pero al enviar rechaza la operación con `Este elemento ya está verificado.`.
   - **Recomendación:** Alinear si un elemento verificado debe poder devolverse o si `catalog_verify.php?...&do=return` debe bloquear el acceso desde la carga inicial del formulario.

5. **[Menor] Marcador visual de obligatoriedad en `Motivo` al archivar/reactivar (`P-023`)**
   - **Ubicación:** `/local/syllabus/unit_action.php` (`do=archive` y `do=reactivate`)
   - **Detalle:** El campo `Motivo` no muestra el icono `!` (`Requerido`) en el formulario, aunque la lógica y la guía indiquen motivo obligatorio.
   - **Recomendación:** Marcar `Motivo` como requerido en el formulario de Moodle cuando aplique.

6. **[Menor] Tarjeta `Indicadores` ausente en el inicio de `pilot_sofia` (`P-001`)**
   - **Ubicación:** `/local/syllabus/index.php`
   - **Detalle:** La matriz del §4 de `guia-recorrido-manual-1.0.md` indica `Indicadores` para el Gestor curricular (`pilot_sofia`), pero en `index.php` solo se muestran *Programas y departamentos*, *Solicitudes a CREA* y *Catálogos institucionales*.
   - **Recomendación:** Confirmar si el acceso a `Indicadores` para el gestor curricular debe mostrarse también en `index.php` o actualizar la matriz de la guía.

---

## 4. Cierre de sesión y dónde retomar

- **Cierre de Alejandro sobre la sesión A:**
  - **¿El ritmo y las preguntas le sirvieron?:** «Sí, el ritmo y las preguntas sirvieron.»
  - **¿Qué quitaría o añadiría?:** «lo que añadiría para las siguientes sesiones es un flujo que tenga un poco más de lógica frente a lo que haría una persona, para que yo lo pueda entender muy bien.»
  - **Duración percibida:** «alrededor de una hora.» (~60 minutos).
- **Pendientes:** Ninguno abierto de la sesión A.
- **Dónde retomar:** **Sesión B** (a partir de `snapshot-A`).

---

## 5. Estado del sitio al cerrar

- **Copia de seguridad `snapshot-A` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-A\pruebasmdl45-snapshot-A.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-A\pruebasmoodledata-snapshot-A.zip`
- **Catálogos (`P-011`):** creado, verificado y activo `podcast` (`Podcast (ficticio)`) en `resourcetype` (`id=34`).
- **Unidades nuevas (`P-021`, `P-023`):**
  - `102 · Contaduría Pública (ficticio)` (`id=3`, Programa académico, Activa).
  - `103 · Humanidades (ficticio)` (`id=4`, Departamento, Activa).
  - `105 · Diplomado en Analítica (ficticio)` (`id=5`, Educación continua, archivada y reactivada con motivo, Activa).
- **Registro calificado (`P-022`):** unidad `101` con `Resolución 001234 (ficticia)` vigente hasta `2027-10-02` (aviso de renovación visible).
- **Categorías Moodle (`P-024`):** vínculo probado y desvinculado en unidad `101` (sin vínculos activos al cerrar).
- **Equipo académico (`P-030`, `P-031`):**
  - Unidad `102`: `pilot_ines` (`Responsable académico`, desde `2026-12-02`), `pilot_marta` (`Supervisor académico`, desde `2026-12-02`) y `pilot_laura` (`Suplente del responsable académico`, `2026-12-02` a `2026-12-10`).
  - Unidad `104`: `pilot_carlos` (`Colaborador de cartas` en `10401`, `Activa` `2026-12-02` a `2027-01-01`), `pilot_julian` (`Colaborador de insumos` en `10401`, `Activa` `2026-12-02` a `2027-01-01`), y asignación de prueba de `pilot_ines` en `10402` ampliada a `2026-12-20` y retirada (`Retirada`).
