# Documento maestro v2.0 (línea base v13)

Fuente: `Silabus_Documento_maestro_v2_v13.pdf` (v2.0, 27 nov 2026; sustituye v1.0 del 24 nov 2026). Transcripción por capítulos para consulta de los agentes. El maestro explica el **porqué**; la especificación (`rn/`) establece el **qué**; el prototipo HTML ilustra el **cómo**.

**Prevalencia:** decisiones institucionales posteriores confirmadas (`docs/requisitos/decisiones.md`) > reglas vigentes v2.0 > documento maestro > maqueta. Todo conflicto se registra y se resuelve antes de implementar.

> Nota de nombre: los documentos v13 usan "Silabus". Por decisión D-006 el producto se denomina **Syllabus** y el componente `local_syllabus`.

## 01 · Contexto: aseguramiento curricular para CREA

- Se concibe para Campus Virtual de la Universidad Católica Luis Amigó, para asegurar la preparación académica de asignaturas que se virtualizarán. El sistema académico y la documentación curricular institucional siguen siendo referentes oficiales.
- **Necesidad:** las cartas existentes no hacen explícitas las relaciones entre propósitos, temáticas, resultados del programa, fuentes y evaluación; el experto entrega materiales dispersos y CREA reconstruye el contexto. Syllabus estructura y traza esos referentes, sin obligar a reescribir por reescribir.
- **No sustitución:** no es un sistema integral de gestión curricular ni reemplaza sistema académico, registro calificado u órganos curriculares. Aprobar en el plugin habilita la preparación y virtualización; no oficializa una reforma curricular.

## 02 · Operación: separar preparación y producción

| Modelo previo | Modelo propuesto |
| --- | --- |
| CREA recibe una carta con posibles ajustes y asume un plazo de cuatro meses. | El programa prepara y aprueba carta y materiales antes de enviar el requerimiento. |
| La entrega tardía de insumos consume el tiempo de producción. | Las solicitudes completas y admisibles ingresan a una cola cronológica; preparación no reserva cupo. |
| CREA reconstruye información. | CREA recibe un paquete estructurado, versionado y suficiente para el alcance. |
| La fecha de solicitud se confunde con compromiso. | Recepción, aceptación, inicio de producción y entrega comprometida son fechas diferentes. |

- **Objetivo operativo:** ciclo efectivo de producción de cursos integrales de alrededor de un mes una vez hay insumos suficientes, según capacidad y complejidad. No es plazo garantizado.
- **Indicadores:** tiempo de preparación, tiempo de revisión de admisibilidad, espera en cola, tiempo de producción, tasa de devoluciones por insuficiencia, incidencias de cambios curriculares y complementaciones, porcentaje aceptado sin reproceso. No confundir avance de diligenciamiento con calidad.

## 03 · Visión, alcance y éxito

| Dentro de la línea base | Fuera de la línea base |
| --- | --- |
| Programas/departamentos, referentes RAI y RAP, planes y asignaturas compartidas. | Gestión integral de PEP, reformas curriculares, SACES, acreditación y homologaciones. |
| Cartas estructuradas, relaciones, versiones y aprobación. | Modificar currículo oficial en sistemas externos; sustituir comités. |
| Desarrollo disciplinar, recursos, suficiencia y responsabilidades temporales. | Coedición simultánea compleja, repositorio documental paralelo, autoría automática mediante IA. |
| Solicitudes diferenciadas, cola, paquete y seguimiento. | Operación de producción, tickets, publicación de actividades, notas y apertura a estudiantes. |
| Integración conceptual con Virtualización y retroalimentación. | Analítica avanzada, motor de equivalencias automático, SLA automático. |

**Criterio de éxito:** el responsable identifica qué falta, delega con fecha límite, aprueba, envía un requerimiento que cumple su alcance y lo sigue; CREA recupera todo lo aprobado sin redigitar; el supervisor ve sin intervenir; el experto solo trabaja en lo asignado.

## 04 · Marco normativo y PADDIEM

La normativa informa el diseño; no prescribe pantallas ni la rúbrica. No es dictamen jurídico: contrastar texto vigente y lineamientos internos antes de fijar requisitos regulatorios (ver regla de cotejo en `CLAUDE.md`).

| Referente | Implicación de diseño |
| --- | --- |
| Ley 30 de 1992, art. 28 | Autonomía universitaria; respetar decisiones y estructuras curriculares institucionales. |
| Ley 1188 de 2008; Decreto 1075 de 2015, modificado por Decreto 1330 de 2019 | Condiciones de calidad, aspectos curriculares, perfiles, resultados, componentes formativos, pedagógicos, interacción, fundamentación y evaluación. Un crédito = 48 horas; no fijar proporción universal. |
| Decreto 0529 de 2024 | Registro calificado único, modalidades y lugares de desarrollo; distinguir sede administrativa y condiciones de oferta autorizadas. |
| Lineamientos Universidad Católica Luis Amigó | RAI estandarizados y RAP de programa a los que tributan los cursos; no RAC propios. Modelo evaluativo 80/20 se concreta en mediación didáctica. |

Fuentes de validación: SUIN-Juriscol y Gestor Normativo de Función Pública; SNIES consulta pública; formato/instructivo vigente de cartas, PEP y lineamientos evaluativos de la Universidad. La Resolución 021795 de 2020 no debe tratarse como vigente sin verificar su derogación.

**PADDIEM:** Planeación, Análisis, Diseño, Desarrollo, Implementación, Evaluación y Mejora. Flujo del proyecto: Syllabus, Insumos, Mediación, Publicación y Validación. Las dos primeras son preparación académica en este plugin; las siguientes, Virtualización.

## 05 · Ecosistema e integración

| Sistema | Fuente de verdad / función |
| --- | --- |
| Sistema académico / documentación oficial | Programa, planes, actos, códigos y condiciones autorizadas. Syllabus conserva referencias; no sincroniza ni modifica el sistema externo. |
| Moodle / Campus Virtual | Identidad, autenticación, usuarios, capacidades, archivos, cursos, categorías y servicios nativos. |
| Syllabus | Referentes registrados, carta y revisión aplicable, preparación disciplinar, aprobación, solicitud y paquete académico. |
| Virtualización | Proyecto, mediación, actividades, producción, QA, publicación, fechas y estado operativo; adopta versiones mediante contrato explícito. |
| Apolo / FreeScout | Tickets de producción en el ecosistema futuro. No es dependencia del MVP. |

Flujo: programa → plan → participación de asignatura → revisión de carta → entrega de insumos → solicitud admisible → paquete académico → proyecto en Virtualización.

Dependencias de código unidireccionales cuando sea viable, con servicios públicos de lectura y retorno de estados/eventos. No compartir tablas mediante consultas directas. La disponibilidad de Virtualización no condiciona la preparación académica.

## 06 · Arquitectura funcional y navegación

| Componente | Objetivo y acceso |
| --- | --- |
| Programas | Identificar: CRUD del gestor, consulta multiunidad del supervisor/responsable. Referentes curriculares accesibles aun si se oculta la pestaña. |
| Planes de estudio | Organizar: planes, malla vertical, asignaturas, contribuciones RAP y dedicación. Departamentos: Asignaturas comunes. |
| Cartas descriptivas | Asegurar: editor estructurado de 12 apartados, relaciones y revisión curricular. Profesor de insumos ve carta aplicable en lectura. |
| Insumos académicos | Fundamentar: tres secciones de escritura por tema, recursos, avance y suficiencia. |
| Solicitudes de virtualización | Activar: alcance, requisitos, justificaciones, paquete y recepción/cola. |
| Seguimiento | Acompañar: estados externos, complementaciones, aceptación final. |
| Equipo académico | Transversal en cabecera, destacado. Vistas por integrantes, cartas e insumos; plazos y responsabilidades. |
| Aprobaciones | Transversal: revisión, devoluciones, decisiones y antecedentes. |

Conservar la denominación Planes de estudio (malla es representación interna). El gestor siempre ve Programas; otros perfiles directivos con una única unidad entran directo. Colaborador con varias unidades usa selector contextual. El experto abre Insumos y consulta Cartas; los permisos de lectura caducan con la asignación.

## 07 · Gobierno: roles, asignaciones y vigencia

Ver la tabla de perfiles en `contratos-y-escenarios.md` (sección 02).

**Decisión de autoridad:** la asignación explícita en Syllabus reemplaza la derivación de autoridad desde el rol en la categoría Moodle. El gestor asigna supervisores y un responsable principal; este delega cartas e insumos. La aprobación de una asignatura común es de su propietario; la contribución RAP receptora, del responsable del plan. Competencia institucional formal y suplencias por verificar.

| Evento | Resultado |
| --- | --- |
| Asignar colaborador | Usuario Moodle activo, asignatura propietaria, componente, fecha inicial y final obligatorias. Individual o masiva. |
| Vigencia | Programada antes del inicio; activa durante fechas inclusivas; vencida al día siguiente; retirada por revocación. Supervisor/responsable pueden tener fin abierto. |
| Ampliación o revocación | Decisión autorizada con auditoría; no borrar antecedentes ni aportes. |
| Vence con borrador | Conservar contenido y permitir reasignación por el responsable. |
| Vence con entrega remitida | El director puede decidir sobre la entrega protegida; para devolución y ajustes hace falta nueva autorización. |
| Notificación | Asignación, inicio, recordatorios configurables 7 y 1 días antes, devoluciones y pendientes. El mensaje no concede permiso. |

**Permiso efectivo = identidad activa + capacidad Moodle + asignación y ámbito vigente + acción permitida + estado del registro.** Evaluar en servidor al consultar, editar, descargar, remitir y aprobar. Usuario con múltiples roles obtiene la unión de permisos autorizados, sin elevación global. Definir timezone institucional y pruebas de frontera de fecha.

## 08 · Mesocurrículo: programas, referentes y participación

Programas académicos con SNIES y departamentos sin SNIES obligatorio comparten una unidad de gestión curricular. Código inicial 101, automático o manual autorizado; nombre, facultad/unidad, sedes y modalidades múltiples con correspondencia; nivel de formación único que deriva pregrado/posgrado. Catálogos relacionales para entidades referenciadas; JSON/config para parámetros simples.

| Nivel | Información |
| --- | --- |
| Institucional | Catálogo autorizado de RAI y de estrategias evaluativas, con claves y revisiones estables. |
| Programa | Perfil de egreso, propósito formativo, documento de referencia, RAP; vínculo al plan aplicable. |
| Plan de estudios | Código, documento/acto oficial, nivel/periodo, estado; referencia verificada; matriz de contribución a RAP. |
| Asignatura propietaria | Código interno y externo, unidad propietaria, nombre, créditos/horas autorizadas, carta vigente. |
| Participación en plan | Semestre, carácter, referencia a asignatura y revisión adoptada, contribución contextual RAP; no cambia la propiedad. |

Ejemplo: Estadística 10402 del departamento Ciencias Básicas se incorpora por referencia en Administración e Ingeniería. Carta y desarrollo común mantienen autoridad departamental; cada receptor establece contribución a sus RAP. Una revisión nueva avisa, no reemplaza silenciosamente. Diferencias sustantivas: validar variante o equivalencia autorizada.

## 09 · Microcurrículo: carta descriptiva y alineación

Grupos y apartados: ver `contratos-y-escenarios.md` (sección 03).

**Invariantes de coherencia:** objetivos esenciales y complementarios, competencias, referentes RAI/RAP autorizados, temas jerárquicos sin ciclos, metodología, estrategias evaluativas y bibliografía. Cada tema final se relaciona con al menos un objetivo y cada esencial con al menos un tema final. Relaciones N:M conservan identidad y revisión; los RAP de asignaturas compartidas se contextualizan por participación. No hay resultados propios del curso. Cada fuente fundamenta al menos un tema; un tema sin fuente requiere revisión.

**Dedicación:** créditos × 48 = acompañamiento docente + trabajo independiente, cuando aplique. No imponer 2:1. Las horas se recuperan de la fuente autorizada y se conservan con la carta. Metodología registra prácticas, laboratorios, interacción, recursos especializados y restricciones, o su ausencia. La validación matemática no equivale a pertinencia.

**Evaluación: horizonte, no ponderaciones.** Syllabus define cómo espera el programa abordar la evaluación; Virtualización concreta actividades, evidencias, instrumentos y ponderaciones con el profesor.

| En Syllabus | En Virtualización (futuro) |
| --- | --- |
| Horizonte metodológico de evaluación. | Estructura de actividades y evidencias concretas. |
| Selección del catálogo institucional de estrategias (análisis de casos, resolución de problemas, aplicación, proyectos, argumentación, autoevaluación). | Diseño de instrumentos, rúbricas y libro de calificaciones. |
| Estrategia asociada a uno o varios objetivos; temáticas opcionales; todos los objetivos cubiertos antes de aprobar. | Matriz de tributación de actividades a objetivos; esenciales 80% repartido equitativamente, complementarios 20% conjunto. |
| No registrar ponderación ni exigir 100%. | Cada columna de tributación por objetivo suma 100%; peso de actividad = peso de objetivo × tributación / 100. |

Ejemplo futuro: dos esenciales pesan 40% cada uno; un complementario 20%. Una actividad que cubre 40%, 25% y 20% pesa 16+10+4 = 30%. No se calcula ni captura en Syllabus.

## 10 · Fundamentación: escritura académica con intención didáctica

| Sección | Intención |
| --- | --- |
| Desarrollo temático | Pregunta orientadora antes del desarrollo disciplinar. Texto enriquecido nativo Moodle; conocimiento experto riguroso, suficiente y actualizado. |
| Contexto y aplicación | Contextualización; ejemplos/casos; ejercicio o aplicación. Al menos ejemplo o aplicación, salvo justificación. Sin secuencia instruccional ni extensión mínima. |
| Recursos | Material complementario asociado a uno o varios temas: nombre, tipo, procedencia, intención, condiciones de uso y orientación. |

El árbol temático proviene de la revisión de carta y no se edita aquí. Se declaran fuentes efectivamente utilizadas; una fuente no pertinente se reporta al director. Condiciones de uso: propio, abierto, acceso institucional, autorizado, solo consulta, pendiente. Una etiqueta no concede licencia ni autoriza envío a servicios de IA.

**Suficiencia de entrega:** cinco criterios (ver rúbrica en `contratos-y-escenarios.md`), dos críticos, los cinco Suficientes para aprobar, sin promedio. Diligenciamiento ≠ suficiencia ≠ viabilidad CREA.

## 11 · Trazabilidad: versiones, revisiones y reutilización

| Tipo de cambio | Tratamiento |
| --- | --- |
| Creación inicial | Código de asignatura + letra A. Revisión interna 1, aprobación explícita y datos fijados. |
| Corrección formal | Ortografía, presentación, digitación sin cambio de sentido. Mantener letra, crear revisión interna siguiente, confirmar por responsable, conservar anterior. |
| Cambio curricular | Cambios de sentido en objetivos, RAP, temática, metodología, evaluación, créditos/horas u otros. Nueva letra, revisión inicial, motivo y aprobación. |
| Bibliografía o reformulación | Clasificar por repercusión, no por campo editado; si hay duda, revisión académica. |
| Reutilización | Comparar claves lógicas; mantener contenido sin cambios previa confirmación, marcar afectados/nuevos, excluir eliminados conservando histórico. |
| Adopción por plan receptor o proyecto | Confirmar revisión aplicable y correspondencia de insumos. No cambiar automáticamente un proyecto existente. |

Ejemplo: 10106B r1 → 10106B r2 (formal) → 10106C r1 (curricular). Cada artefacto aprobado es inmutable. Una única revisión de trabajo activa por carta propietaria. Borrador no desplaza vigente. Alertas de actualización independientes de la vigencia; definir cuándo bloquean nuevas solicitudes.

## 12 · Activación: solicitudes, admisibilidad y FIFO

Requisitos por tipo de intervención: ver `contratos-y-escenarios.md` (sección 04).

**Recepción:** solo el responsable prepara y envía. El sistema revalida carta aplicable, referencia y condiciones, alcance e insumos aprobados o justificación. CREA admite o devuelve motivadamente; una incompleta no reserva turno. FIFO por fecha/hora de recepción completa, confirmada su admisibilidad, no por fecha en que CREA decide. Si se subsana un faltante indispensable, cuenta el nuevo envío completo.

**Tiempos:** la fecha deseada orienta; la aceptación da ingreso a cola, no inicio inmediato; inicio efectivo y entrega comprometida son acuerdos del proyecto. Evitar solicitudes activas duplicadas e investigar consolidación de equivalentes.

## 13 · Transferencia: paquete académico versionado

Bloques del paquete: ver `contratos-y-escenarios.md` (sección 05).

**Retroalimentación de Virtualización:** el DI recibe relaciones y contenidos recuperables, sin transcribir PDF. Si requiere ampliación, emite requerimiento de complementación identificado por elemento y versión. El responsable responde o habilita colaborador temporal; cambios sustantivos generan nueva revisión y el proyecto adopta explícitamente. Mediación que respeta currículo no obliga a cambiar la carta. Aceptación final exige QA y resolución de observaciones bloqueantes; no abre el curso automáticamente.

## 14 · Modelo conceptual de información

No es esquema físico. Normalización suficiente, no un sistema curricular genérico sobredimensionado.

| Entidad o agregado | Relaciones e invariantes |
| --- | --- |
| Unidad académica, sede, modalidad | Catálogos con claves estables, estado; relaciones múltiples oferta/lugar cuando apliquen. |
| Programa/departamento | Identidad propietaria, SNIES condicional, referentes y asociaciones a sedes/modalidades. |
| Referente RAI/RAP | Identidad y revisión; RAI institucional, RAP programa aplicable a planes; relaciones autorizadas. |
| Plan y participación | Programa 1:N planes; plan N:M asignaturas mediante participación; ubicación, carácter, revisión adoptada y contribuciones. |
| Asignatura y carta | Unidad 1:N asignaturas; una identidad de carta por asignatura propietaria; carta 1:N revisiones. Sufijo visible y revisión interna. |
| Componentes de carta | Elementos tipados (objetivo, competencia, tema, fuente, estrategia); relaciones N:M controladas, árbol acíclico; referentes externos fijados. |
| Entrega, desarrollo y recursos | Entrega asociada a revisión y alcance; tema lógico, texto/formatos, fuente usada, recurso y relación N:M a temas. Archivos File API. |
| Asignación y decisión | Usuario Moodle, unidad/asignatura, componente, rol y vigencia; historial; aprobación exacta y rúbrica versionada. |
| Solicitud, paquete, proyecto | Solicitud fija contexto y revisiones; recepción y cola; proyecto externo y curso distinto; complementaciones/adopciones. |

La propuesta anterior de 5 tablas de catálogo y 8 de carta es antecedente, no restricción. El esquema físico, claves, restricciones y migraciones deben justificarse.

## 15 · Decisiones de producto (ADR v2.0)

| ADR | Estado | Decisión |
| --- | --- | --- |
| 01 | Confirmada | Plugin local Moodle 4.5+; aprovecha autenticación, acceso y archivos institucionales; no SaaS externo. |
| 02 | Confirmada | Separar Syllabus y Virtualización. |
| 03 | Confirmada | Alcance de aseguramiento, no sistema curricular integral. |
| 04 | Confirmada | Catálogos autorizados RAI/RAP y relaciones estructuradas; sin RAC ni reescritura de referentes. |
| 05 | Confirmada | Identidad propietaria separada de participación en plan; reutilización departamental por referencia. |
| 06 | Confirmada | Evaluación metodológica y catálogo de estrategias en carta; matriz 80/20 en Virtualización. |
| 07 | Confirmada | Tres secciones de escritura; recursos asociados a temas; editor y archivos nativos Moodle. |
| 08 | Confirmada | Aprobación de entrega integral/parcial con rúbrica de suficiencia. |
| 09 | Confirmada | Autoridad explícita del responsable; reemplaza rol derivado de categoría. |
| 10 | Confirmada | Delegación temporal por asignatura/componente y revocación efectiva; preservar aportes. |
| 11 | Confirmada | Corrección formal conserva código visible y crea revisión interna; cambio sustantivo genera nueva letra. |
| 12 | Confirmada | Paquete fijado a solicitud y proyecto; adopción explícita. |
| 13 | Confirmada | Requisitos proporcionales al alcance; admisibilidad CREA independiente. |
| 14 | Confirmada | FIFO de solicitudes completas y admisibles; sin reserva por avance ni SLA automático. |
| 15 | Confirmada | Navegación contextual; experto lee carta completa asignada. |
| 16 | Confirmada | Nombre desacoplado de marca; grafía instalable pendiente (resuelta en D-006). |
| 17 | Propuesta | Catálogos relacionales para referencias persistentes; configuración para parámetros simples; evitar EAV. |
| 18 | Propuesta | Autorización híbrida: capacidades Moodle + asignaciones internas; servicio central; no crear roles Moodle por carta. |
| 19 | Propuesta | Dependencia unidireccional entre plugins, API pública PHP y proyección de estados por servicios/eventos. |
| 20 | Propuesta | Claves lógicas estables, huella de contenido, control optimista, transacciones y locks; validar APIs y XMLDB. |

## 15 · Restricciones técnicas y no funcionales

| Dimensión | Requisito |
| --- | --- |
| Compatibilidad | Moodle 4.5 base; comprobar APIs, PHP, BD y versiones futuras (5.3 objetivo). No modificar core. |
| Arquitectura | PHP y convenciones Moodle; XMLDB, DML, Forms, Access, File, Messaging, Task y Events API; Mustache y JS compatible con Boost. Sin framework externo. |
| Seguridad | Autenticación institucional, capabilities, ámbito y estado en servidor, sesskey, validación de parámetros, salida escapada, HTML filtrado. |
| Archivos | Editor nativo, borradores y File API; pluginfile autorizado; preservar adjuntos históricos; nada de rutas públicas ni base64. |
| Integridad | Claves únicas, transacciones, locks; aprobación de huella exacta; evitar carreras, doble envío y duplicados; idempotencia. |
| Auditoría y privacidad | Registrar actor, fecha, versión, decisión, alcance y motivo; Privacy API; no exponer insumos a servicios externos sin autorización. |
| Usabilidad | Boost, adaptable, teclado, foco, etiquetas, contraste, errores accionables, strings traducibles. |
| Operación | Migraciones versionadas, backup/restauración probados, logs, tareas programadas, recuperación ante caída de integración, paginación e índices. |
| Pruebas | PHPUnit y Behat; pruebas negativas de permisos, concurrencia, vencimiento, archivos y pérdida de conexión. |

## 16 · Implementación, pendientes y encargo

Fases propuestas por el maestro: 0 Descubrimiento → 1 Requisitos → 2 Diseño técnico → 3 Incremento A (identidad, permisos, catálogos, programas, referentes) → 4 Incremento B (planes, participaciones, cartas, evaluación, versiones, aprobación) → 5 Incremento C (insumos, editor, archivos, rúbrica, reutilización, plazos) → 6 Incremento D (solicitudes, FIFO, paquete, seguimiento con integración simulada) → 7 Verificación y entrega. Priorizar un recorrido vertical antes de variantes y operaciones masivas.

Preguntas abiertas P-01 a P-14: se gestionan en `docs/requisitos/decisiones.md`.

**Criterio de entrega al desarrollo:** toda regla vigente trazada a criterio verificable o decisión de alcance; dudas críticas resueltas o explícitamente bloqueadas; ningún requerimiento obsoleto incorporado.
