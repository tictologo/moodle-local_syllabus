# Contratos funcionales y escenarios de aceptación (v2.0)

Fuente: `Silabus_Especificacion_funcional_v2_v13.pdf`, secciones CONTRATOS 01–05, VERIFICACIÓN 01–02 y TRAZABILIDAD 01. Transcripción fiel; las decisiones posteriores están en `docs/requisitos/decisiones.md` y prevalecen.

## 01 · Estados y transiciones

La implementación debe usar transiciones controladas del servidor; no inferir estados por los botones visibles de la maqueta.

| Objeto | Estados y comportamiento |
| --- | --- |
| Plan / asignatura | Borrador → confirmado/aprobado; referencia institucional verificada por separado; activo/archivado. |
| Carta | Borrador → pendiente → vigente; devolver → borrador; anterior → histórica. Corrección formal conserva sufijo y cambia revisión interna. Una revisión de trabajo. |
| Participación en plan | Referencia a asignatura y revisión aplicable; contribución RAP contextual; adopción explícita de actualización. |
| Temática | Pendiente → en desarrollo → desarrollada; cambios reabren comprobación de finalización. |
| Entrega | Borrador → pendiente → aprobada; devolver → borrador; nueva revisión para modificar aprobada. Alcance integral o parcial explícito. |
| Asignación | Programada → activa → vencida; retirada por revocación. Ampliación autorizada e historial. |
| Solicitud | Borrador → enviada → aceptada o devuelta; nueva recepción si incompleta y subsanada. Cola tras admisibilidad. |
| Proyecto | Estado externo: espera, inicio, mediación, publicación, validación, entrega; aceptación académica y oferta separadas. |

## 02 · Roles, ámbitos y autoridad

Los permisos son acumulables únicamente dentro de cada ámbito vigente; el supervisor no hereda edición por visualizar información. El gestor no adquiere aprobación por registrar programas.

| Perfil | Ámbito | Responsabilidad |
| --- | --- | --- |
| Gestor curricular | Institucional | CRUD de unidades, asignar supervisores y responsables, verificar referencias; no aprobación curricular por defecto. |
| Supervisor académico | Unidad asignada | Lectura completa de su ámbito, incluidos borradores, historial y seguimiento; sin edición ni decisiones. |
| Responsable académico | Unidad propietaria | Planes, cartas, insumos, delegación, aprobación, solicitudes y aceptación final; contribución de asignaturas comunes en plan receptor. |
| Colaborador de cartas | Asignatura + carta + fechas | Preparar borrador, remitir, ajustar dentro de plazo; sin aprobación. |
| Colaborador de insumos | Asignatura + insumos + fechas | Leer carta completa aplicable, editar insumos, remitir; sin edición curricular ni seguimiento por este rol. |
| Administrador técnico | Capacidades Moodle | Configuración, catálogos autorizados y mantenimiento; sin autoridad académica automática. |
| CREA / recepción | Capacidad específica | Verificar paquete, aceptar o devolver solicitudes; DI no es receptor por defecto. |
| DI / experto en mediación | Proyecto en Virtualización | Acceso a paquete autorizado y trabajo didáctico en el segundo plugin. |

Toda operación protegida debe comprobar usuario activo, capability de entrada, asignación efectiva, propiedad, fechas, acción y estado. Aplicar también a AJAX, servicios, descarga de archivos y enlaces directos.

## 03 · Pantallas y componentes

Navegación adaptativa; Equipo académico y Aprobaciones en cabecera. Programas es gestión institucional o selección de múltiples unidades, no una barrera de entrada.

**Editor de carta (12 apartados)**

| Grupo | Apartados |
| --- | --- |
| Identificación | Datos de asignatura: códigos, propietario, contexto, créditos, acompañamiento, independientes y total. |
| Propósitos formativos | Justificación; objetivos; competencias; resultados de aprendizaje autorizados RAI/RAP, sin RAC. |
| Contenidos y estrategias | Estructura temática; metodología y condiciones especiales; evaluación (horizonte, catálogo y relaciones); bibliografía. |
| Revisión curricular | Resumen y alineación; historial y aprobación; vista consolidada. |

**Editor temático (tres secciones)**

| Sección | Campos |
| --- | --- |
| Desarrollo temático | Pregunta orientadora y desarrollo disciplinar obligatorios. |
| Contexto y aplicación | Contextualización recomendada; ejemplo o aplicación, salvo ausencia justificada. |
| Recursos | Opcionales salvo requisito específico; fuentes utilizadas, archivos/enlaces, autoría, intención, condiciones de uso y temas asociados. |

Para una entrega parcial el árbol y denominador corresponden al alcance requerido; los elementos no incluidos siguen visibles como contexto cuando se autoricen.

## 04 · Rúbrica y admisibilidad

El responsable valora una entrega completa o parcial, no cada tema como acto independiente. Todos los criterios se valoran con Suficiente, Parcial o Insuficiente; no se promedian.

| Criterio | Descripción |
| --- | --- |
| Cobertura y suficiencia disciplinar (crítico) | Amplitud y profundidad adecuadas de los contenidos requeridos. |
| Rigor y pertinencia disciplinar (crítico) | Corrección, actualidad y adecuación al nivel de formación. |
| Coherencia curricular | Correspondencia con propósitos, contenidos y referentes autorizados. |
| Intencionalidad pedagógica | Pertinencia de pregunta, ejemplos y aplicaciones. |
| Fundamentación y recursos | Fuentes efectivamente usadas, procedencia, disponibilidad y condiciones de uso. |

| Tipo de intervención | Condición de entrada |
| --- | --- |
| Virtualización integral | Carta aplicable y entrega integral aprobada. |
| Rediseño integral | Carta aplicable y entrega integral aprobada; posible reutilización confirmada. |
| Apoyo didáctico | Carta aplicable; insumos de las temáticas o recursos solicitados cuando haya cambio disciplinar. |
| Actualización parcial | Carta aplicable; insumos aprobados del alcance afectado, si corresponden. |
| Mejora técnica/comunicativa | Carta aplicable; sin nuevos insumos solo si no hay cambio disciplinar, con justificación y material existente. |
| Reutilización/adaptación | Carta aplicable; validar material de origen, correspondencia y adaptaciones; justificar ausencia de nuevos insumos. |

La justificación de no nuevos insumos exige comprobación de CREA. No basta una casilla. Deben comprobarse integridad de carta, contexto y material de origen.

## 05 · Paquete académico e integración

Contrato conceptual entre plugins: referencias a datos, revisiones y archivos, no necesariamente una copia física ni un documento adicional para diligenciar.

| Bloque | Contenido |
| --- | --- |
| Contexto | Unidad propietaria, programa receptor, plan, participación, perfil de egreso, propósito, RAI/RAP aplicables. |
| Carta | Identidad, código, versión y revisión exacta; objetivos, competencias, dedicación, metodología y condiciones particulares. |
| Relaciones | Árbol de temas, objetivos, contribuciones RAP, bibliografía y localizadores. |
| Evaluación | Horizonte metodológico y estrategias con objetivos/temáticas asociados; sin ponderaciones. |
| Insumos | Entrega aprobada del alcance, temas, desarrollos, ejemplos, aplicaciones y recursos; archivos/URLs con derechos y procedencia. |
| Solicitud | Tipo, alcance, contexto de uso, fecha deseada, población y condiciones, justificación de no nuevos insumos cuando aplique. |
| Trazabilidad | Identificadores/revisiones fijados, autores, aprobación, recepción/admisibilidad, adopciones posteriores; disponibilidad histórica. |

La carta y entrega aceptadas quedan fijadas al proyecto. Solo una adopción explícita y registrada permite incorporar una nueva revisión. El estado de producción pertenece a Virtualización; si no está disponible se muestra como no disponible. La solicitud, el proyecto y el curso Moodle tienen identificadores distintos.

## Escenarios de aceptación iniciales

Ejemplos iniciales; no sustituyen las historias completas, criterios Given/When/Then ni pruebas automatizadas.

| ID | Escenario | RN |
| --- | --- | --- |
| CA-01 | Gestor crea programa multisedes con SNIES y departamento sin SNIES; códigos únicos, archivo con dependencias. | PRO-01 a 11 |
| CA-02 | Director de una unidad no ve Programas; Equipo académico visible. Supervisor de varias unidades consulta sin CRUD. | PRO-17/18; EQU-17/26/27 |
| CA-03 | Seleccionar RAP autorizado, impedir RAC y mostrar referentes históricos sin reescritura. | PRO-12 a 16; CAR-13/30 |
| CA-04 | Incorporar Estadística departamental por referencia; editar contribución receptora, no carta propietaria; adoptar revisión de forma explícita. | PLA-20 a 25 |
| CA-05 | Tres créditos y 48+96 horas pasan; 48+80 no; otra distribución válida se admite. | PLA-26; CAR-55 |
| CA-06 | Carta con estrategia sin objetivos u objetivo no cubierto se guarda en borrador, no se aprueba. No existe validación de porcentajes. | CAR-23 a 25; EVA-01 a 10 |
| CA-07 | Referencia sin tema impide aprobación; eliminación de elemento relacionado exige retirar o reasignar enlaces. | CAR-29/47 |
| CA-08 | Colaborador vence al terminar último día; intento de escritura, descarga o acceso directo posterior es denegado; aportes subsisten. | EQU-20 a 24 |
| CA-09 | Profesor de insumos consulta carta completa aplicable, sin editarla ni acceder a otra asignatura o seguimiento. | INS-06; EQU-18/19 |
| CA-10 | Entrega al 100% de elaboración con rigor parcial no puede aprobarse; director devuelve con observaciones. | INS-43 a 46; APR-23 |
| CA-11 | Corrección ortográfica conserva código B, crea revisión interna 2; proyecto mantiene B revisión 1. Cambio de objetivo crea C. | CAR-34/37/38/51 a 53 |
| CA-12 | Integral sin entrega completa no se envía; mejora técnica sin nuevo contenido exige justificación y admisibilidad. | SOL-03/11/14/21 a 23 |
| CA-13 | Dos solicitudes completas se ordenan por recepción aunque CREA revise en orden inverso; incompleta no reserva turno. | SOL-26 a 30 |
| CA-14 | Paquete fija carta, contexto, fuentes, archivos e insumos. Una nueva revisión no altera el aceptado. | SOL-12/20/24/25 |
| CA-15 | Requerimiento de complementación identifica elemento y se adopta una nueva revisión solo por decisión trazable. | SEG-20 a 22 |
| CA-16 | Estado externo no disponible se muestra como tal; aceptación final no abre curso a estudiantes. | SEG-13 a 18 |
| CA-17 | Aprobación de autor vencido sigue disponible al director; devolución exige reasignación o ampliación. | EQU-23/24; APR-25 |
| CA-18 | Dos aprobaciones o dos generaciones de código concurrentes no producen dos vigentes ni códigos duplicados. | PRO-04; CAR-32; APR-19 |

## Trazabilidad v1.0 → v2.0

283 reglas: 122 originales sin cambio textual, 70 originales modificadas, 91 nuevas. Los IDs se mantienen aun cuando su semántica se sustituye; v1.0 es histórica y no se combina.

Sustituciones críticas: CAR-13 sustituye RAC por referentes autorizados; CAR-25 elimina toda ponderación; EQU-02/03 sustituye autoridad derivada de categoría Moodle por asignación explícita; PLA-06/10 y CAR-01 sustituyen carta independiente por cada plan por identidad propietaria y participación; SOL-03/08 sustituye entrega integral universal y prioridad por alcance y FIFO.
