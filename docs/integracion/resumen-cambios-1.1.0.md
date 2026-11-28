# Resumen de cambios efectivos · contrato Syllabus–Virtualización 1.1.0

Fecha: 28 nov 2026. Responde a las «Decisiones definitivas de articulación» de Alejandro (D-048 a D-054, `docs/requisitos/decisiones.md`). El contrato completo está en `docs/diseno/contrato-virtualizacion.md` (sustituye al 1.0.0). Los nombres de campo son los del contrato; los nombres definitivos de clase se fijan en el esqueleto de la fase 4 (fase en la que se implementa).

## 1. Resumen

| Decisión | Cambio en Syllabus | ¿Rompe 1.0.0? |
| --- | --- | --- |
| D-048 Dependencia y clave | Virtualización → Syllabus ratificada; `requestitemid` único en Virtualización; sin registro de proyectos en Syllabus; CA-SOL-10.6 ajustado | No |
| D-049 Bloom | Campo `cognitivelevel` (6 niveles) por objetivo; obligatorio al remitir y aprobar (RN-CAR-58); viaja en el paquete | No (campo nuevo) |
| D-050 Denominación | «Complementario» → **transversal**; DTO con `objectivetype`; almacenamiento `essential` 1/0 sin cambio | No (1.0.0 no publicaba el valor) |
| D-051 Articulación pedagógica | Solo informativa: rutas, 48 h por ruta, regla 80/20. Syllabus no almacena horas por objetivo ni ponderaciones | No |
| D-052 Autorización | Capabilities `adoptpackage` y `readadmitted`; hook de acceso sigue booleano | No |
| D-053 Novedades | Colección `novelties`; `blocked` = alguna activa y bloqueante; `novelty` se conserva con regla determinista | No |
| D-054 Conciliación | Conciliación idempotente; los estados simulados no pasan a reales; ítems sin conciliar = «no disponible» | No |

Versión: **1.1.0** (semver menor). `apiversion` viaja en eventos y DTO.

## 2. Estructura de los DTO afectados

### Objetivo (bloque Carta del paquete)
| Campo | Tipo | Notas |
| --- | --- | --- |
| `logicalkey` | string (UUID) | Estable entre revisiones |
| `objectivetype` | `essential` \| `transversal` | |
| `statement` | string | Contiene el verbo principal |
| `description` | ?string | |
| `cognitivelevel` | ?`remember` \| `understand` \| `apply` \| `analyze` \| `evaluate` \| `create` | `null` = sin clasificar (revisiones anteriores a D-049) |
| `sortorder` | int | |

Las relaciones temática → objetivo, estrategia → objetivo, objetivo → competencia y fuentes → temática se entregan para ambos tipos de objetivo.

### Estado de proyecto (respuesta del hook `project_status_requested`)
`state`, `progress`, `queueposition`, `timeaccepted`, `timestarted`, `timecommitted`, `blocked` (verdadero si hay alguna novedad activa bloqueante), **`novelties`** (nueva), `novelty` (alias), `finalacceptance` (fuera del MVP), `origin`.

### Novedad (`novelties[]`)
`id`, `elementtype`, `elementkey` (logicalkey), `syllabusrevid`, `reason`, `responsible`, `status` (`resolved` = inactiva), `blocking` (bool), `timecreated`.
Regla de `novelty`: activa bloqueante más antigua; si ninguna bloquea, activa más antigua; empate por `id` menor; si no hay activas, `null`.

## 3. Autorización
- `package::adopt`: capability de sistema `local/syllabus:adoptpackage` (sin arquetipo, `doanything = false`) sobre el `userid` informado; Virtualización verifica además la autorización sobre el proyecto.
- `request::get_admitted`: capability `local/syllabus:readadmitted` mediante usuario de servicio u otro mecanismo de contexto de tarea equivalente. **Mecanismo concreto: se fija en el esqueleto de la fase 4** y se documenta en el contrato antes de liberar.
- `project_access_requested`: booleano; Virtualización decide los perfiles (diseñador instruccional, profesor experto, revisor pedagógico, gestor del proyecto; el productor multimedia, no por defecto). Sin granularidad por bloques.

## 4. Revisiones y paquetes anteriores a D-049 (para Virtualización)
- Las revisiones aprobadas o históricas y los paquetes ya fijados **no cambian**; sus objetivos llegan con `cognitivelevel = null`.
- Una solicitud nueva sobre una revisión con objetivos sin clasificar **no puede enviarse** (lista de chequeo: carta sin errores bloqueantes) hasta que haya una revisión nueva aprobada con todos los objetivos clasificados. Virtualización no debe asumir un nivel por defecto ni inferirlo del enunciado.

## 5. Conciliación y transición (D-054)
1. Desactivar `simulatedtracking` al instalar Virtualización.
2. Conciliar por `requestitemid` con `request::get_admitted(0)`; idempotente.
3. No convertir ni usar estados simulados para indicadores de producción; ítems sin conciliar → «no disponible».
4. Antecedentes reales previos: procedimiento autorizado posterior (por definir).

## 6. Pendiente
- **Q-55:** cursos sin objetivos transversales (la regla 80/20 supone transversales).
- **Q-56:** clasificar el nivel de un objetivo ya aprobado: propuesta de Syllabus (formal si no cambia la redacción; sustantivo si cambia un nivel ya aprobado), por confirmar.
- Mecanismo de `readadmitted` y nombres definitivos de clases: esqueleto de la fase 4.
- Procedimiento para incorporar antecedentes reales de proyectos previos.

## 7. Qué cambia en la documentación de Syllabus
Decisiones D-048 a D-054; glosario (objetivo esencial, objetivo transversal, nivel cognitivo, ruta de aprendizaje); RN-CAR-10, RN-CAR-24, RN-EVA-03, RN-SEG-20 ajustadas y RN-CAR-58 y RN-SEG-25 nuevas (289 RN); 11 criterios nuevos (797; 828 con D-055 y D-056) en HU-CAR-03, HU-SOL-08, HU-SEG-02, HU-SEG-07 y HU-GEN-08, más los ajustes de CA-SOL-10.6 y CA-SEG-08.4; modelo de datos (`syllabus_item.cognitivelevel`, `sim_state.novelties`); capabilities; servicios y ADR-008.
