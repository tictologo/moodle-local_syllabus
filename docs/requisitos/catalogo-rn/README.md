# Catálogo depurado de reglas de negocio (RN)

Inventario de las 283 RN de la línea base v13 (`docs/fuentes/rn/`), depuradas con el registro de decisiones (`docs/requisitos/decisiones.md`, D-001…D-009) y el glosario. Fase 1 · Descubrimiento. Elaborado el 2026-11-28 por la analista de requisitos; **pendiente de revisión de Alejandro**.

Prevalencia aplicada: decisiones > RN v2.0 > documento maestro > prototipo HTML. Las fuentes no se editaron.

## Estados

| Estado | Significado |
| --- | --- |
| vigente | La RN se mantiene. El texto depurado solo normaliza vocabulario (glosario) o precisa redacción sin cambiar el sentido. |
| ajustada por D-xxx | Una decisión registrada cambia o precisa la RN. |
| fusionada con RN-x | Duplicado (total o casi total). Su contenido se integra en la RN indicada, que pasa a ser la canónica; el ID se conserva para trazabilidad. |
| nueva por D-xxx | RN que no existe en la línea base v13; la crea una decisión registrada con texto aprobado. |
| descartada | La RN no se implementa. (Ninguna en esta depuración.) |
| por decidir P-xx/Q-xx | La RN no puede cerrarse sin la respuesta a una pregunta abierta (P-xx en `decisiones.md`, Q-xx en `../preguntas.md`). |

Reglas de lectura: una RN vigente puede tener en la observación una referencia a P-xx/Q-xx sobre un **detalle**; solo se marca "por decidir" cuando la pregunta afecta al núcleo de la regla.

## Conteo por bloque y estado

| Bloque | Archivo | Total | Vigente | Ajustada | Fusionada | Nueva | Descartada | Por decidir |
| --- | --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: |
| GEN · Principios generales | [gen.md](gen.md) | 15 | 11 | 2 | 2 | 0 | 0 | 0 |
| PRO · Programas y departamentos | [pro.md](pro.md) | 19 | 13 | 6 | 0 | 0 | 0 | 0 |
| PLA · Planes de estudio | [pla.md](pla.md) | 29 | 18 | 7 | 2 | 2 | 0 | 0 |
| CAR · Cartas descriptivas | [car.md](car.md) | 57 | 54 | 2 | 1 | 0 | 0 | 0 |
| EVA · Evaluación curricular | [eva.md](eva.md) | 10 | 7 | 0 | 3 | 0 | 0 | 0 |
| INS · Insumos académicos | [ins.md](ins.md) | 49 | 44 | 3 | 2 | 0 | 0 | 0 |
| SOL · Solicitudes de virtualización | [sol.md](sol.md) | 30 | 21 | 6 | 3 | 0 | 0 | 0 |
| SEG · Seguimiento | [seg.md](seg.md) | 24 | 15 | 6 | 2 | 1 | 0 | 0 |
| EQU · Equipo académico y permisos | [equ.md](equ.md) | 29 | 25 | 2 | 1 | 1 | 0 | 0 |
| APR · Aprobaciones | [apr.md](apr.md) | 25 | 19 | 2 | 4 | 0 | 0 | 0 |
| **Total** | | **287** | **227** | **36** | **20** | **4** | **0** | **0** |

Comprobación: 15 + 19 + 29 + 57 + 10 + 49 + 30 + 24 + 29 + 25 = 287; 227 + 36 + 20 + 4 + 0 + 0 = 287. Cada RN aparece una sola vez. Tras la fusión quedan **267 RN canónicas**.

### RN nuevas (4, D-043)

Textos aprobados por Alejandro en Q-37 (28 nov 2026): RN-PLA-28 (tipo de curso), RN-PLA-29 (prerrequisitos y correquisitos), RN-SEG-24 (seguimiento por el programa receptor) y RN-EQU-29 (lectura transversal de Recepción CREA). Cierran V-01 y V-13. Las 283 RN de la línea base conservan sus estados; el estado «nueva» solo marca reglas que no existen en `docs/fuentes/rn/`.

### RN ajustadas (36)

| Decisión | RN |
| --- | --- |
| D-001 (asignaturas comunes: gestiona el departamento propietario) | RN-PLA-20, RN-PLA-22, RN-SOL-01, RN-SOL-05, RN-SOL-13 |
| D-002 (lectura transversal de CREA) | RN-SOL-14, RN-EQU-11 |
| D-003 (MVP con estados simulados, sin aceptación final) | RN-SEG-04, RN-SEG-13, RN-SEG-14, RN-SEG-15, RN-SEG-18 |
| D-004 (Virtualización en paralelo; integración por API y eventos) | RN-GEN-12 |
| D-008 (verificación 4.5 + 5.3) | RN-GEN-01 |
| D-010 y D-011 (el código identifica la asignatura; sin variantes) | RN-PLA-10, RN-PLA-25 |
| D-013 y D-014 (insumos ante cambio de carta) | RN-INS-39 |
| D-016 (acta del comité curricular como requisito de vigencia) | RN-CAR-36 |
| D-015 y D-017 (suplencia y vacancia) | RN-EQU-16, RN-APR-07 |
| D-018 (codificación y letras de versión) | RN-PLA-19, RN-CAR-51 |
| D-019 (tipo de curso y requisitos opcionales) | RN-PLA-21 |
| D-021 (48 horas por crédito sin excepción) | RN-PLA-26 |
| D-022 (un SNIES por programa) | RN-PRO-05 |
| D-037 (tipo de programa académico) | RN-PRO-06 |
| D-024 (temáticas y tipo de revisión) | RN-INS-04 |
| D-042 (datos del programa formal no aplican a departamentos ni a programas de educación continua) | RN-PRO-01, RN-PRO-05, RN-PRO-06, RN-PRO-10, RN-PRO-12, RN-PRO-14 (PRO-05 y PRO-06 ya estaban ajustadas) |
| D-027 (criterios críticos de la rúbrica) | RN-INS-45 |
| D-031 (la cola de CREA es de Virtualización) | RN-SOL-08, RN-SOL-27 |
| D-033 (complementación como bloqueo simulado) | RN-SEG-20 |
| D-034 (retiro de revisión) | RN-APR-14 |

D-005, D-007 y D-009 aplican de forma transversal (datos ficticios, cotejo normativo, batería de pruebas) y no cambian el texto de ninguna RN. D-006 está en estado Propuesta; el nombre Syllabus se usa con esa reserva.

### RN por decidir (0)

Todas las RN por decidir quedaron resueltas por D-010 a D-034.

## Duplicados (20 fusiones)

| RN fusionada | RN canónica | Tipo |
| --- | --- | --- |
| RN-GEN-06 | RN-APR-04 | Total |
| RN-GEN-11 | RN-APR-20 | Total |
| RN-PLA-08 | RN-PLA-26 (presentación en RN-CAR-55) | Parcial, con contradicción (C-05) |
| RN-PLA-14 | RN-APR-17 | Total |
| RN-CAR-23 | RN-EVA-01, RN-EVA-03, RN-EVA-04 | Resumen |
| RN-EVA-05 | RN-CAR-24 | Literal |
| RN-EVA-07 | RN-CAR-25 | Total |
| RN-EVA-08 | RN-CAR-25 | Total |
| RN-INS-08 | RN-EQU-10 | Total |
| RN-INS-36 | RN-APR-10 | Caso particular |
| RN-SOL-06 | RN-SOL-05 | Total |
| RN-SOL-15 | RN-SOL-14 | Total |
| RN-SOL-23 | RN-SOL-03 | Casi literal |
| RN-SEG-02 | RN-SOL-17 | Total |
| RN-SEG-05 | RN-SEG-04 | Total |
| RN-EQU-14 | RN-APR-07 | Total |
| RN-APR-05 | RN-EQU-22 | Caso particular |
| RN-APR-06 | RN-EQU-12 | Total |
| RN-APR-23 | RN-INS-45 | Total |
| RN-APR-25 | RN-EQU-24 | Total |

**Solapamientos conservados** (no se fusionan porque cada RN aporta un elemento propio; las historias deben citarlas juntas): RN-GEN-08 / RN-EQU-22; RN-GEN-14 / RN-SOL-08 / RN-SOL-30; RN-CAR-37 / RN-CAR-38 / RN-CAR-51 / RN-CAR-52 / RN-APR-22; RN-CAR-14 / RN-CAR-15 / RN-CAR-56 / RN-PLA-22; RN-CAR-24 / RN-APR-21; RN-INS-24 / RN-INS-42; RN-INS-39 / RN-INS-47 / RN-INS-48; RN-SOL-12 / RN-SOL-24 / RN-SOL-25; RN-SOL-14 / RN-SOL-29; RN-SOL-16 / RN-SOL-27; RN-SEG-03 / RN-SEG-17 / RN-SOL-19; RN-EQU-04 / RN-EQU-17; RN-APR-18 / RN-EQU-25.

## Contradicciones

### Entre RN

| ID | RN | Contradicción | Tratamiento |
| --- | --- | --- | --- |
| C-01 | RN-INS-04 vs RN-CAR-38, RN-CAR-52 | INS-04 exige "nueva versión curricular" para cualquier cambio de temática; CAR-52 permite corregir la redacción como corrección formal (nueva revisión, misma letra). | Resuelta por D-024. |
| C-02 | RN-INS-45 (interna) | Los dos primeros criterios son "críticos", pero se exige Suficiente en los cinco: la marca "crítico" no tiene efecto definido. | Resuelta por D-027. |
| C-03 | RN-CAR-53 vs RN-CAR-02, RN-PLA-25, RN-PLA-07 | CAR-53 trata la dedicación como cambio sustantivo dentro de la carta; CAR-02 y PLA-25 impiden que la carta altere créditos u horas autorizados. No hay flujo definido para cambiar la dedicación. | Q-07 y alerta normativa en `car.md`. |
| C-04 | RN-INS-01 vs RN-INS-06, RN-SOL-02, RN-CAR-32 | INS-01 exige carta vigente para iniciar insumos; SOL-02 y CAR-32 admiten que un plan receptor o proyecto use una revisión autorizada distinta de la vigente. ¿Puede prepararse o usarse una entrega sobre una revisión no vigente? | Q-14 (crítica, Puerta 1). |
| C-05 | RN-PLA-08 vs RN-PLA-07, RN-CAR-02, RN-CAR-55 | PLA-08 dice que la carta "explicitará" créditos y horas; las demás ubican la dedicación en la identidad y la carta solo la muestra. | Resuelto por fusión: PLA-08 → PLA-26 + CAR-55. |
| C-06 | RN-SOL-08 (interna) | "La priorización **ordinaria** es cronológica" supone una priorización extraordinaria que ninguna RN define. | Q-19; relacionado con P-06 y P-10. |
| C-07 | RN-SOL-02 vs D-001 + RN-PLA-23 | Con solicitud única del departamento (D-001), los planes receptores pueden haber adoptado revisiones distintas de la carta; SOL-02 y SOL-12 fijan una sola revisión aplicable "al contexto receptor". | Q-03 (crítica, Puerta 1). |
| C-08 | RN-CAR-14 vs RN-PLA-22, RN-CAR-56 | CAR-14 pide contribución a cada RAP "mediante objetivos y competencias de la carta"; para una asignatura común los objetivos son del departamento y los RAP del receptor. No se define quién relaciona objetivos departamentales con RAP receptores ni qué pasa con esas relaciones al adoptar una nueva revisión. | Se registra como vacío V-04; abordar en historias de PLA/CAR con Q-03. |

### Con decisiones D-001…D-009

| ID | RN | Decisión | Tratamiento |
| --- | --- | --- | --- |
| C-09 | RN-SOL-01, RN-SOL-05, RN-SOL-13 | D-001 | La fuente deja abierta la solicitud por el plan receptor y la consolidación entre programas; D-001 la asigna al departamento propietario. Ajustadas. |
| C-10 | RN-EQU-11, RN-SOL-14, RN-SEG-19 | D-002 | La fuente limita la lectura de CREA a lo enviado; D-002 concede lectura transversal de borradores y avance. Ajustadas; RN-SEG-19 sigue vigente porque restringe a las unidades, no a la capacidad CREA. Falta la RN nueva (V-01) y la lectura del DI (Q-26). |
| C-11 | RN-SEG-04, RN-SEG-13 a 15, RN-SEG-18 | D-003 | La fuente supone estados reales y aceptación final; el MVP los simula y excluye la aceptación final. Ajustadas. |
| C-12 | RN-GEN-12 | D-004 | "Plugins independientes" frente a "Virtualización requiere Syllabus". Ajustada: independencia de código, dependencia unidireccional por API y eventos. |

### Con las inconsistencias conocidas del prototipo v13

| ID | Inconsistencia del prototipo | RN que la contradicen | Tratamiento |
| --- | --- | --- | --- |
| C-13 | Nomenclatura "v2.0 / v3.0" para versiones de carta. | RN-CAR-51, RN-CAR-37, RN-CAR-38 | No reproducir; letra + revisión (10106B r2). |
| C-14 | RAP editables dentro de la carta. | RN-CAR-13, RN-PRO-14, RN-PRO-16 | No reproducir; RAP por referencia. |
| C-15 | Asignaturas duplicadas: Matemáticas básicas 10103 / 10401 y Gestión de proyectos 10106 / 10113. | RN-PLA-10, RN-PLA-19, RN-PLA-20, RN-CAR-05 | Resuelta por D-010: en los datos ficticios se unifican en un código cada una. |
| C-16 | Departamento modelado como plan (CAT-104). | RN-PRO-01 | No reproducir. |

## Alertas normativas (6, todas "por verificar")

| Archivo | RN | Norma | Decisión |
| --- | --- | --- | --- |
| `pro.md` | RN-PRO-05, RN-PRO-08 | Decreto 0529/2024; Decreto 1075/2015 mod. 1330/2019 (registro calificado único, modalidades, lugares) | Q-08: uno o varios códigos SNIES por programa. |
| `pro.md` | RN-PRO-06 | Ley 30/1992 (niveles de pregrado y posgrado); catálogo SNIES | Q-28: clasificación desde catálogo oficial. |
| `pla.md` | RN-PLA-26 (absorbe PLA-08) | Decreto 1075/2015 mod. 1330/2019 (crédito académico, 48 h) | Q-07: excepciones a "cuando aplique". |
| `car.md` | RN-CAR-53 | Decreto 1075/2015 mod. 1330/2019 (modificaciones del registro calificado) | Q-07: origen del cambio de dedicación. |
| `eva.md` | RN-EVA-04 (con RN-CAR-24) | Decreto 1075/2015 mod. 1330/2019 (resultados de aprendizaje y su evaluación) | Q-31 cerrada por D-040: cobertura estrategia → RAP derivada. |
| `sol.md` | RN-SOL-22 | Decreto 1075/2015 mod. 1330/2019; Decreto 0529/2024 (modalidad autorizada) | Q-18: contexto de uso distinto de la modalidad. |

Ninguna alerta afirma contenido normativo verificado: todas exigen contrastar el texto vigente (SUIN-Juriscol, Gestor Normativo de Función Pública) y, cuando corresponda, con Planeación, Registro Académico o el área jurídica. Los derechos de autor (RN-INS-28) y la protección de datos personales (Q-29) quedan fuera del listado de cotejo de educación superior y se señalan para validación jurídica.

## Vacíos detectados

| ID | Vacío | Origen | Siguiente paso |
| --- | --- | --- | --- |
| V-01 | Falta la RN nueva de lectura transversal de CREA (borradores y avance de planes, cartas e insumos de todas las unidades). | D-002 (pendiente derivado) | Cerrado por RN-EQU-29 (D-043). |
| V-02 | Registro de los contextos de uso de los planes receptores en la solicitud única del departamento. | D-001 (pendiente derivado) | Resuelto por D-012. |
| V-03 | Contrato de estados con Virtualización y fuente de los estados simulados del MVP. | D-003, D-004, RN-SEG-12 | P-11; Q-21. |
| V-04 | Quién relaciona objetivos de una asignatura común con RAP del plan receptor y cómo se revalidan al adoptar una nueva revisión. | RN-CAR-14, RN-PLA-22, RN-PLA-23 | Historias de PLA/CAR; Q-03. |
| V-05 | Autoridad sobre el contenido de los catálogos (RAI, estrategias de evaluación, tipologías) y sobre las correspondencias RAI-RAP. | RN-PRO-13, RN-PRO-15, RN-CAR-08, RN-EVA-02 | Resuelto por D-023. |
| V-06 | Qué operaciones admite un plan vigente, en transición o histórico. | RN-PLA-04 | Q-06. |
| V-07 | Catálogo de eventos notificables (devoluciones, nueva revisión departamental, decisiones de CREA, complementaciones) y destinatarios. | RN-APR-18, RN-EQU-25, RN-PLA-23 | Fase 2 (historias técnicas de Messaging API). |
| V-08 | Rol de quien presta "apoyo disciplinar" a la revisión de insumos; término ausente del glosario. | RN-INS-46 | Q-16. |
| V-09 | Carga inicial de cartas y planes existentes (migración) sin obligar a reescribir. | Maestro §01 | Cerrado por D-039 (Q-30): fuera del MVP. |
| V-10 | Formato, validaciones y reversión de la incorporación masiva de asignaturas. | RN-PLA-13 | Historias de PLA. |
| V-11 | Cuándo "aplica" la vinculación con categorías Moodle y quién la configura. | RN-GEN-04 | Historias técnicas de PRO. |
| V-12 | Representación de grupos de electivas en la participación. | RN-PLA-21 | Q-05. |
| V-13 | Prerrequisitos y correquisitos: ninguna RN los menciona. | — | Cerrado por RN-PLA-29 (D-043). |
| V-14 | Alerta por vencimiento del registro calificado o del acto del plan. | RN-PRO-10, P-05 | Incluir en P-05. |
| V-15 | Zona horaria institucional concreta para vigencias. | RN-EQU-21, RN-EQU-22 | Q-27. |
| V-16 | Conservación íntegra (RN-GEN-07) frente a solicitudes de borrado de datos personales (Privacy API). | RN-GEN-07, maestro §15 | Cerrado por D-038 (Q-29). |
| V-17 | Indicadores operativos del maestro §02 (tiempo de preparación, espera en cola, devoluciones por insuficiencia): ninguna RN los calcula. | Maestro §02 | Confirmar alcance en fase 2. |
| V-18 | Retiro o cancelación de una solicitud por el responsable académico. | RN-SOL-27, P-10 | P-10. |
| V-19 | Quién puede retirar un registro de revisión y desde qué estados. | RN-APR-14 | Resuelto por D-034. |

## Preguntas

Las preguntas derivadas están en [`../preguntas.md`](../preguntas.md) (Q-01…Q-31; 8 críticas para la Puerta 1). Las P-01…P-14 siguen en `decisiones.md` y aquí solo se referencian.
