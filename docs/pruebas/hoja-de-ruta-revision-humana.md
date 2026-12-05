# Hoja de ruta de revisión humana (check humano)

Trazabilidad de la revisión que hace Alejandro de `local_syllabus` 1.0.2 antes de liberar: qué se revisó, con quién, qué se encontró y qué se decidió. Complementa a `docs/hoja-de-ruta.md` (desarrollo) y a `docs/pruebas/guia-recorrido-manual-1.0.md` (qué recorrer). **Qué marca cada cosa:** ☐ pendiente · ◐ en curso · ☑ hecho · — no aplica.

**Quién la actualiza:** Claude, sin intervención manual de Alejandro. Al recibir el informe de cada sesión (`docs/revisiones/antigravity/…-recorrido-<sesión>.md`), marca la trazabilidad (sección 3) a partir de su **tabla de cobertura**: `R` (Alejandro respondió) ⇒ ☑; `O` (omitida o pendiente) ⇒ ◐ con la nota del pendiente; `N` (no alcanzada) ⇒ ☐. Marcar ☑ significa «Alejandro dio su perspectiva sobre esa pantalla», no «la pantalla está aprobada»: la aprobación llega con los criterios de salida (sección 5). Cada marca cita el informe y los IDs de hallazgo. Alejandro puede corregir cualquier marca en el hilo.

## 1. Hitos

| # | Hito | Estado | Fecha | Evidencia |
| --- | --- | --- | --- | --- |
| H0 | Guía de recorrido manual y glosario visible | ☑ | 2026-12-02 | PR #81 |
| H1 | Protocolo e indicaciones del recorrido guiado (preparación y A a F) | ☑ | 2026-12-05 | PR #82 (prep y A), PR de B a F |
| H2 | Preparación del sitio `pruebasmoodle.test` en 1.0.2 (piloto limpio, snapshot 0) | ☑ | 2026-12-02 | Informe A, encabezado (1.0.2, `2026120201`) |
| H3 | Sesiones guiadas A a F (sección 2) | ◐ | | A hecha (informe PR #83); B a F pendientes |
| H4 | Consolidación de hallazgos (lenguaje, lógica, interfaz) | ☐ | | |
| H5 | Decisiones de vocabulario aprobadas (registro D-xxx) y cambio de `lang/es` | ☐ | | |
| H6 | Correcciones de lógica priorizadas y resueltas o diferidas con decisión | ☐ | | |
| H7 | Plan de bloques visuales aprobado (10 bloques, según las maquetas) | ☐ | | |
| H8 | Ajuste visual por bloques, con revisión de Antigravity al cerrar cada uno | ☐ | | |
| H9 | Segunda pasada de interfaz: recorrido de la guía solo con la casilla 1 | ☐ | | |
| H10 | Revisión en Moodle 5.3 (pendiente de `docs/hoja-de-ruta-5.3.md`) | ☐ | | |
| H11 | Decisión de liberar | ☐ | | |

## 2. Sesiones guiadas con Antigravity

| Sesión | Fases de la guía | Pantallas | Estado | Fecha | Duración | Informe | Snapshot | Hallazgos (len / lóg / int) | Pendientes de Alejandro |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Prep | — | — | ☑ | 2026-12-02 | | — | snapshot-0 | — | |
| A · catálogos, unidades y equipo | 1 a 3 (+ inicio y Mi trabajo) | 11 | ☑ | 2026-12-02 | ~60 min | `docs/revisiones/antigravity/2026-12-02-recorrido-A.md` (PR #83) | snapshot-A | 12 / 0 / 8 (RA-001 a RA-020) | Lógica de P-001 y lenguaje/lógica de P-011 omitidos |
| B · programa, RAP y plan | 4 y 5 | 7 | ☑ | 2026-12-05 | | `docs/revisiones/antigravity/2026-12-05-recorrido-B.md` (PR #86) | snapshot-B | 2 / 0 / 7 (RB-001 a RB-009) | Respuestas de cierre sobre el hilo de la sesión; P-055 (adoptar 10401) queda para la sesión C |
| C · carta y aprobaciones | 6 y 7 | 7 | ☐ | | | | snapshot-C | | |
| D · insumos | 8 | 3 | ☐ | | | | snapshot-D | | |
| E · CREA, seguimiento, indicadores y alertas | 9 a 12 | 11 | ☐ | | | | snapshot-E | | |
| F · transversal y pruebas negativas | 13 y §6 | 3 + 12 pruebas | ☐ | | | | snapshot-F | | |

La sesión A es el piloto del formato: al cerrarla se anota aquí qué se ajusta del protocolo antes de B.

## 3. Trazabilidad por pantalla

Una fila por pantalla de la guía. **Len** = lenguaje (casilla 2) · **Lóg** = lógica (casilla 3) · **Int 1** = observaciones de interfaz y mejoras libres de la pasada 1 · **Int 2** = comparación con la maqueta tras el ajuste visual. «Hallazgos» lista los IDs (`RA-001`…) del informe de la sesión.

| Pantalla | Título | Sesión | Len | Lóg | Int 1 | Int 2 | Hallazgos |
| --- | --- | --- | --- | --- | --- | --- | --- |
| P-001 | Inicio de Syllabus | A | ☑ | ◐ | ☑ | ☐ | RA-001 a RA-005 |
| P-002 | Mi trabajo | A | ☑ | ☑ | ☑ | ☐ | RA-020 |
| P-010 | Catálogos: lista | A | ☑ | ☑ | ☑ | ☐ | RA-006 a RA-014 |
| P-011 | Catálogos: crear/editar y verificar un elemento | A | ◐ | ◐ | ☑ | ☐ | RA-015, RA-016 |
| P-020 | Programas y departamentos: lista | A | ☑ | ☑ | ☑ | ☐ | RA-017 |
| P-021 | Crear o editar una unidad | A | ☑ | ☑ | ☑ | ☐ | — |
| P-022 | Ficha de la unidad (resumen, registro calificado, historial) | A | ☑ | ☑ | ☑ | ☐ | RA-018 |
| P-023 | Archivar, reactivar y eliminar una unidad | A | ☑ | ☑ | ☑ | ☐ | — |
| P-024 | Categorías Moodle de la unidad | A | ☑ | ☑ | ☑ | ☐ | — |
| P-030 | Responsable, suplencia, supervisores y decanatura | A | ☑ | ☑ | ☑ | ☐ | — |
| P-031 | Equipo académico de la unidad (colaboradores) | A | ☑ | ☑ | ☑ | ☐ | RA-019 |
| P-040 | Referentes curriculares y RAP: lista | B | ☑ | ☑ | ☑ | ☐ | RB-001 |
| P-041 | Resultados de aprendizaje del programa (RAP): crear, aprobar, relacionar con RAI | B | ☑ | ☑ | ☑ | ☐ | RB-002, RB-003 |
| P-050 | Planes de estudio: lista y creación | B | ☑ | ☑ | ☑ | ☐ | RB-004 |
| P-051 | Plan: malla, asignaturas, aprobación y verificación | B | ☑ | ☑ | ☑ | ☐ | RB-007, RB-008 |
| P-052 | Asignaturas de la unidad: lista, crear, archivar | B | ☑ | ☑ | ☑ | ☐ | RB-005 |
| P-053 | Solicitud de asignatura nueva a un departamento | B | ☑ | ☑ | ☑ | ☐ | RB-006 |
| P-054 | Prerrequisitos y correquisitos | B | ☑ | ☑ | ☑ | ☐ | RB-009 |
| P-055 | Asignaturas comunes: adopción y contribución a los RAP | B | ☐ | ☐ | ☐ | ☐ | |
| P-060 | Crear la carta de una asignatura / nueva revisión | C | ☐ | ☐ | ☐ | ☐ | |
| P-061 | Editor de la carta (12 apartados) | C | ☐ | ☐ | ☐ | ☐ | |
| P-062 | Comparar revisiones, duplicar carta y alerta de actualización | C | ☐ | ☐ | ☐ | ☐ | |
| P-070 | Remitir la carta a aprobación | C | ☐ | ☐ | ☐ | ☐ | |
| P-071 | Bandeja de aprobaciones | C | ☐ | ☐ | ☐ | ☐ | |
| P-072 | Decisión: aprobar, devolver o retirar (con acta PDF) | C | ☐ | ☐ | ☐ | ☐ | |
| P-073 | Aprobación en lote | C | ☐ | ☐ | ☐ | ☐ | |
| P-080 | Insumos de una asignatura: lista de entregas | D | ☐ | ☐ | ☐ | ☐ | |
| P-081 | Entrega: temáticas, recursos, fuentes y comentarios | D | ☐ | ☐ | ☐ | ☐ | |
| P-082 | Remitir y valorar la entrega (rúbrica de 5 criterios) | D | ☐ | ☐ | ☐ | ☐ | |
| P-090 | Lista de solicitudes de la unidad / de la asignatura | E | ☐ | ☐ | ☐ | ☐ | |
| P-091 | Crear/editar solicitud, agrupada, contextos de uso y revisión de la carta | E | ☐ | ☐ | ☐ | ☐ | |
| P-092 | Detalle de la solicitud, envío y retiro | E | ☐ | ☐ | ☐ | ☐ | |
| P-093 | Paquete académico enviado | E | ☐ | ☐ | ☐ | ☐ | |
| P-100 | Bandeja de solicitudes de Recepción CREA | E | ☐ | ☐ | ☐ | ☐ | |
| P-101 | Admitir o devolver una solicitud | E | ☐ | ☐ | ☐ | ☐ | |
| P-102 | Excepción manual de la lista de chequeo | E | ☐ | ☐ | ☐ | ☐ | |
| P-110 | Seguimiento por unidad | E | ☐ | ☐ | ☐ | ☐ | |
| P-111 | Ficha del proyecto: observaciones, novedades, simulación | E | ☐ | ☐ | ☐ | ☐ | |
| P-120 | Indicadores operativos | E | ☐ | ☐ | ☐ | ☐ | |
| P-121 | Alertas: vacancia, registro calificado, actualización de carta | E | ☐ | ☐ | ☐ | ☐ | |
| P-130 | Configuración del plugin | F | ☐ | ☐ | ☐ | ☐ | |
| P-131 | Administrador del sitio: lectura de todo (viewall) | F | ☐ | ☐ | ☐ | ☐ | |
| P-132 | Notificaciones, preferencias y privacidad | F | ☐ | ☐ | ☐ | ☐ | |

Pruebas negativas N1 a N12 (guía §6): se marcan en la sesión F.

## 4. Registro consolidado de hallazgos

Lo llena Claude al consolidar los informes. Una fila por hallazgo; **Decisión** apunta al registro `docs/requisitos/decisiones.md` cuando el hallazgo cambia vocabulario o una regla.

| ID | Sesión | Pantalla | Tipo | Resumen | Término actual → propuesto | Prioridad | Decisión | Resuelto en (PR / versión) | Estado |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RA-001 | A | P-001 | lenguaje | Nombre visible del plugin | Syllabus → «Gestión Curricular para la oferta virtual» | | D-100 b (aprobada 5 dic) | | ◐ |
| RA-002 | A | P-001 | lenguaje | Quitar el lema del inicio | «El programa prepara y aprueba; CREA transforma y produce» → (quitarlo) | | D-100 a (aprobada 5 dic) | | ◐ |
| RA-003 | A | P-001 | lenguaje | «asignatura» pasa a «curso» en todo el sistema | Asignatura(s) → Curso(s) | | D-100 c (aprobada 5 dic; alertas pendientes: término de «curso de Moodle» y el inglés) | | ◐ |
| RA-004, RA-005 | A | P-001 | interfaz | Fondo transparente, tarjetas con sombra, separador entre unidades | | | Insumo para el ajuste visual | | ☐ |
| RA-006 a RA-012 | A | P-010 | lenguaje | Renombrar y reordenar las pestañas de catálogos (Educación formal, Educación continua, Unidades académicas, Modalidades, Sedes, Tipos de cursos, Estructuras de plan, Tipos competencias, RAI institucionales, Estrategias de evaluación, Tipo de recurso) | ver informe | | Pendiente (revisar singular/plural y «Tipos competencias») | | ☐ |
| RA-013 a RA-020 | A | P-010 a P-002 | interfaz | Pestañas en una fila, columna de acciones vacía, márgenes, contenedor del formulario, filtros y buscador en listas, avisos | | | Insumo para el ajuste visual | | ☐ |
| (técnico 1, 2) | A | P-020, P-031 | interfaz | Faltan filtros y buscador en `units.php` y `team.php` que la maqueta sí trae (no están en los criterios CA-PRO-12 ni CA-EQU-12) | | | Ajuste visual | | ☐ |
| (técnico 3) | A | P-030 | lógica | Aviso de depuración `optional_param_array(userids)` al buscar personas | | | No reproducido en la revisión de código; verificar | | ☐ |
| (técnico 4) | A | P-011 | lógica | `catalog_verify.php?do=return` sobre un elemento verificado muestra el formulario y luego lo rechaza | | | Corrección menor propuesta | | ☐ |
| (técnico 5) | A | P-023 | lógica | `Motivo` obligatorio solo al reactivar (al archivar es opcional por diseño); comprobar el marcador de requerido | | | Verificar | | ☐ |
| (técnico 6) | A | P-001 | lógica | Sofía no ve «Indicadores»: la capability `viewindicators` no tiene arquetipo; la matriz de la guía estaba errada y se corrigió | | | ¿Debe el gestor curricular verlos por defecto? (CA-SEG-13.4 dice «con la capability») | | ☐ |
| RB-001, RB-002 | B | P-040, P-041 | lenguaje | Escribir «Resultados de aprendizaje del programa» en lugar de «RAP» | RAP → Resultados de aprendizaje del programa | | Pendiente de decisión (alcance: ¿en todas las pantallas o solo títulos?; revisar columnas estrechas) | | ☐ |
| RB-003 a RB-006, RB-008, RB-009 | B | P-041 a P-054 | interfaz | Separar bloque del formulario, ejemplo de formato, estado vacío, migas unificadas, etiquetas AD/TI, acciones separadas, pestañas en el plan, resumen en cabecera | | | Insumo para el ajuste visual | | ☐ |
| RB-007 (técnico 1) | B | P-051 | interfaz | Los contenedores «Sin contribución» de la matriz de articulación se superponen y tapan columnas | | | Ajuste visual (defecto de presentación) | | ☐ |
| (técnico 2) | B | P-054 | lógica | Al agregar un requisito con tipo «Prerrequisito» se mostró «Correquisito»: no se reproduce leyendo el código (el formulario y el servicio mapean bien y hay prueba); verificar con un caso concreto | | | Verificar | | ☐ |
| (técnico 3) | B | P-051 | interfaz | El plan no tiene las pestañas de la maqueta | | | Ajuste visual | | ☐ |
| (técnico 4) | B | P-041 | lógica | El piloto no trae RAI verificados; hay que crearlos antes de relacionar RAP | | | Proponer sembrar un RAI ficticio verificado en `seed_pilot` | | ☐ |

## 5. Criterios de salida (para H11)

Se libera cuando, con evidencia en esta hoja:
1. Las seis sesiones y las pruebas negativas están cerradas (secciones 2 y 3).
2. Todo hallazgo de prioridad alta está resuelto o diferido con una decisión registrada y fecha.
3. Los cambios de vocabulario aprobados están en `lang/es` y en `docs/requisitos/glosario.md`, con la batería de moodle-plugin-ci en verde en 4.5 y 5.3.
4. La segunda pasada de interfaz (H9) no deja diferencias de prioridad alta con las maquetas.
5. La revisión en Moodle 5.3 (H10) está hecha o sus pendientes están en `docs/hoja-de-ruta-5.3.md`.

## 6. Bitácora

| Fecha | Qué pasó | Quién |
| --- | --- | --- |
| 2026-12-05 | Informe de la sesión B (PR #86) validado: 7 pantallas cubiertas, sin bloqueantes; puede seguir la sesión C desde `snapshot-B`. | Claude |
| 2026-12-05 | Informe de la sesión A (PR #83) validado y fusionado; sesiones B a F redactadas (PR #84). Alejandro aprueba quitar el lema, renombrar el plugin y cambiar «asignatura» por «curso» (D-100). | Claude |
| 2026-12-02 | Se fusiona la guía de recorrido manual (PR #81) y se propone el recorrido guiado con Antigravity (PR #82). Se crea esta hoja. | Claude |
