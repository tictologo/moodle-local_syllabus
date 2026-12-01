# Matriz de trazabilidad · RN → historia → criterio → prueba

Generada a partir de las tablas «Cobertura RN» de `historias/*.md` (fase 2, 28 nov 2026). Cubre las 294 RN del catálogo depurado (283 de la línea base, 4 nuevas por D-043 y 7 por D-049, D-054, D-056, D-058, D-059, D-060 y D-062): las fusionadas apuntan a su RN canónica. La columna Prueba indica la clase PHPUnit o la etiqueta Behat propuesta en la historia; los nombres definitivos se fijan con el diseño técnico (fase 3).

## Resumen por bloque

| Bloque | Historias | Criterios | RN cubiertas |
| --- | ---: | ---: | ---: |
| [GEN](historias/gen.md) | 11 | 71 | 15 |
| [PRO](historias/pro.md) | 16 | 86 | 19 |
| [PLA](historias/pla.md) | 16 | 107 | 31 |
| [CAR](historias/car.md) | 17 | 122 | 58 |
| [EVA](historias/eva.md) | 7 | 38 | 10 |
| [INS](historias/ins.md) | 15 | 107 | 50 |
| [SOL](historias/sol.md) | 12 | 102 | 31 |
| [SEG](historias/seg.md) | 13 | 71 | 25 |
| [EQU](historias/equ.md) | 14 | 68 | 29 |
| [APR](historias/apr.md) | 12 | 63 | 26 |
| **Total** | **133** | **835** | **294** |

## Índice de historias

| HU | Título | Prioridad | Pruebas |
| --- | --- | --- | --- |
| HU-GEN-01 | Evaluar el permiso efectivo en servidor en cada operación protegida | Debe | PHPUnit `\local_syllabus\local\access\effective_permission_test` (proveedor de datos con las seis condiciones y las fronteras) · Behat `@local_syllabus @gen @permisos` |
| HU-GEN-02 | Aplicar el permiso efectivo en AJAX, servicios web, descargas y enlaces directos | Debe | PHPUnit `\local_syllabus\external\*_test`, `\local_syllabus\pluginfile_test` · Behat `@local_syllabus @gen @permisos @javascript` |
| HU-GEN-03 | Reservar la aprobación al responsable académico asignado | Debe | PHPUnit `\local_syllabus\local\approval\approval_service_test` · Behat `@local_syllabus @gen @aprobacion` |
| HU-GEN-04 | Registrar un historial inmutable de cambios y decisiones | Debe | PHPUnit `\local_syllabus\local\history\history_repository_test`, `\local_syllabus\event\*_test` · Behat `@local_syllabus @gen @historial` |
| HU-GEN-05 | Exportar y borrar datos personales según D-038 | Debe | PHPUnit `\local_syllabus\privacy\provider_test` · Behat no aplica (revisión explícita CA-GEN-05.6) |
| HU-GEN-06 | Enviar notificaciones del catálogo de eventos notificables | Debe | PHPUnit `\local_syllabus\local\notification\dispatcher_test` (con `redirectMessages`) · Behat `@local_syllabus @gen @notificaciones` |
| HU-GEN-07 | Aplicar la zona horaria institucional y los recordatorios configurables | Debe | PHPUnit `\local_syllabus\local\time\institutional_clock_test`, `\local_syllabus\task\send_reminders_test` · Behat `@local_syllabus @gen @vigencias` |
| HU-GEN-08 | Exponer a Virtualización una API PHP pública y eventos | Debe | PHPUnit `\local_syllabus\api\package_test`, `\local_syllabus\hook\project_status_test` · Behat `@local_syllabus @gen @integracion` |
| HU-GEN-09 | Impedir que la preparación asigne prioridad o turno | Debe | PHPUnit `\local_syllabus\local\request\submission_service_test` · Behat `@local_syllabus @gen @cola` |
| HU-GEN-10 | Verificar cada liberación en Moodle 4.5 y 5.3 con la batería oficial | Debe | CI `moodle-plugin-ci` (matriz) · revisión explícita de control de calidad |
| HU-GEN-11 | Organizar la navegación por módulos y unidades | Debería | Behat `@local_syllabus @gen @navegacion` |
| HU-PRO-01 | Registrar un programa con SNIES, tipo de programa académico, modalidades y lugares | Debe | PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @programa` |
| HU-PRO-02 | Registrar un departamento sin SNIES ni planes de estudio | Debe | PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @departamento` |
| HU-PRO-03 | Generar el código de unidad de forma atómica | Debe | PHPUnit `\local_syllabus\local\unit\code_generator_test` (incluida prueba de concurrencia con dos conexiones) · Behat `@local_syllabus @pro @codigo` |
| HU-PRO-04 | Modificar los datos de una unidad preservando referencias | Debe | PHPUnit `\local_syllabus\local\unit\unit_service_test` · Behat `@local_syllabus @pro @programa` |
| HU-PRO-05 | Archivar o eliminar una unidad según sus dependencias | Debe | PHPUnit `\local_syllabus\local\unit\unit_lifecycle_test` · Behat `@local_syllabus @pro @archivo` |
| HU-PRO-06 | Registrar el registro calificado como referencia | Debe | PHPUnit `\local_syllabus\local\unit\accreditation_test` · Behat `@local_syllabus @pro @registro` |
| HU-PRO-07 | Cargar catálogos institucionales con identificadores estables | Debe | PHPUnit `\local_syllabus\local\catalogue\catalogue_service_test` · Behat `@local_syllabus @pro @catalogos` |
| HU-PRO-08 | Verificar el respaldo institucional de los catálogos | Debe | PHPUnit `\local_syllabus\local\catalogue\catalogue_verification_test` · Behat `@local_syllabus @pro @catalogos` |
| HU-PRO-09 | Registrar los referentes curriculares del programa | Debe | PHPUnit `\local_syllabus\local\referent\referent_service_test` · Behat `@local_syllabus @pro @referentes` |
| HU-PRO-10 | Registrar y aprobar los RAP del programa | Debe | PHPUnit `\local_syllabus\local\referent\rap_service_test` · Behat `@local_syllabus @pro @rap` |
| HU-PRO-11 | Registrar las correspondencias RAI-RAP | Debe | PHPUnit `\local_syllabus\local\referent\rai_rap_mapping_test` · Behat `@local_syllabus @pro @rap` |
| HU-PRO-12 | Mostrar Programas según el ámbito del usuario | Debe | Behat `@local_syllabus @pro @navegacion` · PHPUnit `\local_syllabus\local\navigation\landing_resolver_test` |
| HU-PRO-13 | Asignar supervisores académicos de forma masiva | Debería | PHPUnit `\local_syllabus\local\assignment\bulk_supervisor_test` · Behat `batches.feature` `@hu_pro_13` (S17) |
| HU-PRO-14 | Vincular una unidad con categorías Moodle | Podría (MVP) | PHPUnit `\local_syllabus\local\unit\category_link_test` · Behat `@local_syllabus @pro @categorias` |
| HU-PRO-15 | Alertar el vencimiento próximo del registro calificado | Podría (MVP) | PHPUnit `\local_syllabus\task\accreditation_expiry_test` · Behat `@local_syllabus @pro @registro` |
| HU-PRO-16 | Registrar un programa de educación continua | Debe | PHPUnit `\local_syllabus\local\unit\unit_service_test` (proveedor de datos por tipo de unidad) · Behat `@local_syllabus @pro @no_formal` |
| HU-PLA-01 | Registrar un plan de estudios del programa | Debe | PHPUnit `plan_service_test` (nombre tentativo) · Behat `@local_syllabus @pla` |
| HU-PLA-02 | Clasificar el plan y restringir operaciones según su estado | Debe | PHPUnit `plan_state_test` (matriz estado × operación, proveedor de datos) · Behat `@local_syllabus @pla` |
| HU-PLA-03 | Aprobar el plan de estudios con el PDF del acta o acto | Debe | PHPUnit `plan_approval_test` · Behat `@local_syllabus @pla @_file_upload` |
| HU-PLA-04 | Verificar institucionalmente la correspondencia del plan | Debe | PHPUnit `plan_verification_test` · Behat `@local_syllabus @pla` |
| HU-PLA-05 | Crear una asignatura con identidad, código y tipo de curso | Debe | PHPUnit `course_subject_service_test`, `code_generator_test` (concurrencia) · Behat `@local_syllabus @pla` |
| HU-PLA-06 | Validar la dedicación de 48 horas por crédito | Debe | PHPUnit `dedication_validator_test` (proveedor de datos con los casos de CA-05 de contratos) · Behat `@local_syllabus @pla` |
| HU-PLA-07 | Registrar la participación de una asignatura en el plan | Debe | PHPUnit `participation_service_test` · Behat `@local_syllabus @pla` |
| HU-PLA-08 | Registrar prerrequisitos y correquisitos opcionales | Debería | PHPUnit `requisite_service_test` · Behat `@local_syllabus @pla @javascript` |
| HU-PLA-09 | Incorporar una asignatura común por referencia | Debe | PHPUnit `common_subject_incorporation_test` · Behat `@local_syllabus @pla` (CA-04 de contratos) |
| HU-PLA-10 | Solicitar al departamento una asignatura nueva | Debería | PHPUnit `subject_request_service_test` · Behat `@local_syllabus @pla` |
| HU-PLA-11 | Relacionar la contribución a RAP del plan receptor | Debe | PHPUnit `rap_contribution_service_test`, `articulation_matrix_test` · Behat `@local_syllabus @pla` |
| HU-PLA-12 | Recibir aviso de nueva revisión y adoptarla explícitamente | Debe | PHPUnit `revision_adoption_test`, `revision_notification_test` (sink de mensajes y eventos) · Behat `@local_syllabus @pla` |
| HU-PLA-13 | Incorporar asignaturas de forma masiva con validación previa | Posterior (D-039 deja la captura del piloto a mano; confirmar en QN-PLA-7) | PHPUnit `bulk_incorporation_test` · Behat `@local_syllabus @pla @_file_upload` |
| HU-PLA-14 | Consultar el plan de estudios con preparación y virtualización separadas | Debe | PHPUnit `plan_indicators_test` · Behat `@local_syllabus @pla` |
| HU-PLA-15 | Archivar una asignatura en lugar de eliminarla | Debe | PHPUnit `course_subject_archive_test` · Behat `@local_syllabus @pla` |
| HU-PLA-16 | Evaluar el permiso efectivo en toda operación de planes y asignaturas | Debe | PHPUnit `pla_access_test` (proveedor de datos actor × operación) · Behat `@local_syllabus @pla @security` |
| HU-CAR-01 | Crear la carta descriptiva de una asignatura en el editor de 12 apartados | Debe | PHPUnit `local_syllabus\carta\carta_service_test` · Behat `@local_syllabus @car` |
| HU-CAR-02 | Mostrar la identificación y la dedicación autorizada sin permitir su edición | Debe | PHPUnit `local_syllabus\carta\identificacion_test` · Behat `@local_syllabus @car` |
| HU-CAR-03 | Registrar justificación, objetivos y competencias | Debe | PHPUnit `local_syllabus\carta\propositos_test` · Behat `@local_syllabus @car` |
| HU-CAR-04 | Seleccionar RAI y RAP por referencia y relacionarlos con objetivos y competencias | Debe | PHPUnit `local_syllabus\carta\referentes_test` · Behat `@local_syllabus @car` |
| HU-CAR-05 | Construir la estructura temática jerárquica | Debe | PHPUnit `local_syllabus\carta\tematica_tree_test` · Behat `@local_syllabus @car` |
| HU-CAR-06 | Registrar metodología, condiciones especiales y bibliografía | Debe | PHPUnit `local_syllabus\carta\metodologia_bibliografia_test` · Behat `@local_syllabus @car` |
| HU-CAR-07 | Ejecutar las validaciones estructurales de la carta | Debe | PHPUnit `local_syllabus\carta\validator_test` · Behat `@local_syllabus @car` |
| HU-CAR-08 | Remitir y retirar la revisión de trabajo | Debe | PHPUnit `local_syllabus\carta\workflow_test` · Behat `@local_syllabus @car` |
| HU-CAR-09 | Devolver la revisión de trabajo con observaciones | Debe | PHPUnit `local_syllabus\carta\workflow_test` · Behat `@local_syllabus @car` |
| HU-CAR-10 | Aprobar una revisión con el acta del comité curricular y establecerla como vigente | Debe | PHPUnit `local_syllabus\carta\approval_service_test` · Behat `@local_syllabus @car @apr` |
| HU-CAR-11 | Aprobar con advertencias con acuse explícito y alerta trazable | Debe | PHPUnit `local_syllabus\carta\approval_warnings_test` · Behat `@local_syllabus @car @apr` |
| HU-CAR-12 | Abrir una nueva revisión clasificada como corrección formal o cambio sustantivo | Debe | PHPUnit `local_syllabus\carta\version_code_test`, `local_syllabus\carta\revision_service_test` · Behat `@local_syllabus @car` |
| HU-CAR-13 | Comparar revisiones y señalar efectos sin cambios automáticos | Debería | PHPUnit `local_syllabus\carta\revision_diff_test` · Behat `@local_syllabus @car` |
| HU-CAR-14 | Duplicar una carta como base de un curso nuevo | Debería | PHPUnit `local_syllabus\carta\carta_copy_test` · Behat `@local_syllabus @car` |
| HU-CAR-15 | Consultar la vista consolidada y el resumen de alineación | Debe | PHPUnit `local_syllabus\output\vista_consolidada_test` · Behat `@local_syllabus @car` |
| HU-CAR-16 | Aplicar el permiso efectivo sobre la carta, incluidas las asignaturas comunes | Debe | PHPUnit `local_syllabus\access\carta_permission_test` · Behat `@local_syllabus @car @seguridad` |
| HU-CAR-17 | Persistir la carta por componentes, inmutable, con historial, huella y eventos | Debe | PHPUnit `local_syllabus\carta\revision_repository_test`, `local_syllabus\event\carta_events_test`, `local_syllabus\privacy\provider_test` · Behat no aplica (técnica) |
| HU-EVA-01 | Registrar el horizonte metodológico de evaluación | Debe | PHPUnit `local_syllabus\carta\evaluacion_test` · Behat `@local_syllabus @eva` |
| HU-EVA-02 | Mantener el catálogo institucional de estrategias de evaluación | Debe | PHPUnit `local_syllabus\catalogo\estrategia_service_test` · Behat `@local_syllabus @eva` |
| HU-EVA-03 | Seleccionar estrategias y relacionarlas con objetivos | Debe | PHPUnit `local_syllabus\carta\evaluacion_test` · Behat `@local_syllabus @eva` |
| HU-EVA-04 | Validar la cobertura de objetivos y valorar la pertinencia antes de aprobar | Debe | PHPUnit `local_syllabus\carta\validator_test` · Behat `@local_syllabus @eva @apr` |
| HU-EVA-05 | Mostrar la cobertura estrategia → RAP derivada en la vista consolidada | Debe | PHPUnit `local_syllabus\carta\cobertura_rap_test` · Behat `@local_syllabus @eva` |
| HU-EVA-06 | Fijar la evaluación en la revisión aprobada y llevarla al paquete académico | Debe | PHPUnit `local_syllabus\paquete\evaluacion_block_test`, `local_syllabus\external\get_evaluacion_test` · Behat `@local_syllabus @eva @sol` |
| HU-EVA-07 | Delimitar la evaluación operativa como competencia de Virtualización | Debe | PHPUnit `local_syllabus\external\evaluacion_params_test` · revisión explícita en la Puerta 3 y en `control-calidad` |
| HU-INS-01 | Iniciar una entrega integral o parcial sobre la revisión vigente | Debe | PHPUnit `local_syllabus\insumos\delivery_manager` · Behat `@local_syllabus @ins` |
| HU-INS-02 | Consultar la carta completa aplicable sin editarla | Debe | PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @ins` |
| HU-INS-03 | Escribir el desarrollo temático y el contexto y aplicación de una temática final | Debe | PHPUnit `local_syllabus\insumos\topic_development` · Behat `@local_syllabus @ins` |
| HU-INS-04 | Registrar recursos complementarios y fuentes usadas por temática | Debe | PHPUnit `local_syllabus\insumos\resource_manager` · Behat `@local_syllabus @ins` |
| HU-INS-05 | Almacenar y descargar archivos de insumos de forma protegida | Debe | PHPUnit `local_syllabus\insumos\file_access`, `local_syllabus\privacy\provider` · Behat `@local_syllabus @ins @_file_upload` |
| HU-INS-06 | Controlar el estado de las temáticas y el avance de la entrega | Debe | PHPUnit `local_syllabus\insumos\topic_state` · Behat `@local_syllabus @ins` |
| HU-INS-07 | Remitir la entrega a revisión | Debe | PHPUnit `local_syllabus\insumos\delivery_workflow` · Behat `@local_syllabus @ins` |
| HU-INS-08 | Valorar la entrega con la rúbrica de suficiencia y aprobarla | Debe | PHPUnit `local_syllabus\insumos\sufficiency_rubric`, `local_syllabus\insumos\delivery_workflow` · Behat `@local_syllabus @ins` |
| HU-INS-09 | Devolver la entrega con observaciones y causa principal | Debe | PHPUnit `local_syllabus\insumos\delivery_workflow`, `local_syllabus\insumos\return_indicators` · Behat `@local_syllabus @ins` |
| HU-INS-10 | Leer y comentar una entrega como revisor disciplinar | Debe | PHPUnit `local_syllabus\insumos\disciplinary_review` · Behat `@local_syllabus @ins` |
| HU-INS-11 | Crear una nueva entrega para modificar una entrega aprobada | Debe | PHPUnit `local_syllabus\insumos\delivery_manager` · Behat `@local_syllabus @ins` |
| HU-INS-12 | Conservar la entrega ante una nueva revisión de la carta | Debe | PHPUnit `local_syllabus\insumos\revision_change_handler` · Behat `@local_syllabus @ins` |
| HU-INS-13 | Migrar desarrollos temáticos entre versiones curriculares (asistente) | Debe | PHPUnit `local_syllabus\insumos\migration_assistant` (proveedor de datos con los cuatro tipos de clasificación) · Behat `@local_syllabus @ins` |
| HU-INS-14 | Evaluar el permiso efectivo en toda operación de insumos | Debe | PHPUnit `local_syllabus\access\effective_permission` (proveedor de datos con la matriz) · Behat `@local_syllabus @ins @security` |
| HU-INS-15 | Exponer la entrega aprobada al paquete académico y emitir eventos | Debe | PHPUnit `local_syllabus\external\get_delivery`, `local_syllabus\event\delivery_*` · Behat no aplica (integración por API) |
| HU-SOL-01 | Crear el borrador de una solicitud por tipo de intervención | Debe | PHPUnit `request_service_test` (creación, tipos, permisos, vigencia) · Behat `@local_syllabus @sol` (crear borrador, denegación al receptor) |
| HU-SOL-02 | Fijar la revisión de carta y registrar los contextos de uso | Debe | PHPUnit `request_context_test` (contextos, revisión fijada, D-014) · Behat `@local_syllabus @sol` (selección de contextos) |
| HU-SOL-03 | Verificar la lista de chequeo según el tipo de intervención | Debe | PHPUnit `request_checklist_test` (un caso por tipo de intervención) · Behat `@local_syllabus @sol` (lista visible, envío bloqueado) |
| HU-SOL-04 | Advertir un contexto de uso virtual o híbrido en un programa solo presencial | Debe | PHPUnit `request_modality_warning_test` · Behat `@local_syllabus @sol` (advertencia y justificación) |
| HU-SOL-05 | Preparar una solicitud agrupada de la misma unidad propietaria | Debería | PHPUnit `\local_syllabus\local\request\request_group_test` · Behat `batches.feature` `@hu_sol_05` (S17) |
| HU-SOL-06 | Enviar la solicitud con reverificación en servidor | Debe | PHPUnit `request_submit_test` (reverificación, duplicado, concurrencia, suplencia en fronteras) · Behat `@local_syllabus @sol` (enviar y reenviar) |
| HU-SOL-07 | Conceder una excepción manual a la lista de chequeo | Debe | PHPUnit `request_exception_test` · Behat `@local_syllabus @sol` (conceder excepción, marca en paquete) |
| HU-SOL-08 | Generar el paquete académico fijado sin digitación adicional | Debe | PHPUnit `package_builder_test` (bloques, fijación, inmutabilidad, archivos históricos) · Behat `@local_syllabus @sol` (ver paquete) |
| HU-SOL-09 | Admitir o devolver una solicitud enviada | Debe | PHPUnit `request_reception_test` · Behat `@local_syllabus @sol` (admitir, devolver con motivo) |
| HU-SOL-10 | Registrar la recepción completa y entregar la solicitud a Virtualización | Debe | PHPUnit `request_reception_date_test`, `request_events_test`, `external_api_test` · Behat `@local_syllabus @sol` (fechas separadas) |
| HU-SOL-11 | Controlar la lectura de solicitudes y paquetes por ámbito | Debe | PHPUnit `request_access_test` (matriz actor × operación × canal) · Behat `@local_syllabus @sol @seguridad` |
| HU-SOL-12 | Consultar el historial y los antecedentes de una solicitud | Debe | PHPUnit `request_history_test`, `privacy_provider_test` · Behat `@local_syllabus @sol` (historial y antecedentes) |
| HU-SEG-01 | Consultar el seguimiento de las asignaturas de la unidad | Debe | PHPUnit `tracking_service_test` · Behat `@local_syllabus @seg` (lista por unidad, denegaciones) |
| HU-SEG-02 | Obtener los estados de proyecto de un proveedor simulado sustituible | Debe | PHPUnit `project_status_provider_test`, `simulated_provider_test` · Behat `@local_syllabus @seg` (estado simulado visible) |
| HU-SEG-03 | Mostrar estados simulados o no disponibles sin inferir avance | Debe | PHPUnit `tracking_presenter_test` · Behat `@local_syllabus @seg` (rótulos «simulado» y «no disponible») |
| HU-SEG-04 | Seguir en lectura la virtualización de asignaturas comunes desde el programa receptor | Debe | PHPUnit `tracking_receiver_access_test` · Behat `@local_syllabus @seg` (sección «Asignaturas comunes») |
| HU-SEG-05 | Comparar la revisión del proyecto, la adoptada por el plan y la vigente | Debe | PHPUnit `revision_comparison_test` · Behat `@local_syllabus @seg` (rótulos de diferencia) |
| HU-SEG-06 | Registrar observaciones de seguimiento | Debe | PHPUnit `tracking_observation_test` · Behat `@local_syllabus @seg` (registrar observación) |
| HU-SEG-07 | Ver el bloqueo simulado por novedad académica y resolverlo por el flujo normal de revisión | Debe | PHPUnit `academic_block_test` · Behat `@local_syllabus @seg` (bloqueo visible y resolución) |
| HU-SEG-08 | Registrar la adopción explícita de un paquete actualizado | Debería | PHPUnit `package_adoption_test`, `external_api_test` · Behat `@local_syllabus @seg` (versiones del paquete) |
| HU-SEG-09 | Ver por plan de estudios qué cursos están virtualizados | Debería | PHPUnit `plan_virtualization_view_test` · Behat `@local_syllabus @seg @pla` |
| HU-SEG-10 | Conservar el historial de proyectos y registrar hallazgos posteriores | Debe | PHPUnit `project_history_test` · Behat `@local_syllabus @seg` (historial y hallazgo) |
| HU-SEG-11 | Impedir la aceptación final y la apertura del curso en el MVP | Debe | PHPUnit `no_final_acceptance_test` · Behat `@local_syllabus @seg` |
| HU-SEG-12 | Aceptar académicamente la entrega final del proyecto | Posterior | PHPUnit `final_acceptance_test` (posterior al MVP) · Behat `@local_syllabus @seg` |
| HU-SEG-13 | Consultar indicadores operativos de solicitudes | Podría | PHPUnit `indicators_test` · Behat `@local_syllabus @seg` |
| HU-EQU-01 | Asignar el responsable académico de una unidad | Debe | PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ` |
| HU-EQU-02 | Asignar supervisores académicos de una unidad | Debe | PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ` |
| HU-EQU-03 | Consultar la unidad en solo lectura como supervisor académico | Debe | PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @equ` |
| HU-EQU-04 | Asignar colaboradores de cartas y de insumos por asignatura | Debe | PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ` |
| HU-EQU-05 | Asignar un revisor disciplinar a una entrega | Debe | PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ` |
| HU-EQU-06 | Calcular el estado de vigencia de cada asignación | Debe | PHPUnit `local_syllabus\assignment\validity_calculator` (reloj simulado) · Behat `@local_syllabus @equ` |
| HU-EQU-07 | Ampliar el plazo o retirar una asignación | Debe | PHPUnit `local_syllabus\assignment\assignment_service` · Behat `@local_syllabus @equ` |
| HU-EQU-08 | Evaluar el permiso efectivo en servidor en cada operación | Debe | PHPUnit `local_syllabus\access\effective_permission` (proveedor de datos con todas las combinaciones) · Behat `@local_syllabus @equ @security` |
| HU-EQU-09 | Registrar una suplencia temporal del responsable académico | Debe | PHPUnit `local_syllabus\assignment\substitution_service` (reloj simulado, fronteras) · Behat `@local_syllabus @equ` |
| HU-EQU-10 | Registrar la responsabilidad en vacancia y alertar al equipo académico | Debe | PHPUnit `local_syllabus\assignment\vacancy_service` · Behat `@local_syllabus @equ` |
| HU-EQU-11 | Notificar asignaciones, inicios y vencimientos próximos | Debe | PHPUnit `local_syllabus\task\assignment_reminders` · Behat `@local_syllabus @equ` |
| HU-EQU-12 | Gestionar el equipo académico desde la cabecera y ver solo módulos autorizados | Debe | Behat `@local_syllabus @equ @navigation` |
| HU-EQU-13 | Leer borradores y avance de todas las unidades como Recepción CREA | Debe | PHPUnit `local_syllabus\access\crea_reader`, `local_syllabus\external\get_package` · Behat `@local_syllabus @equ @crea` |
| HU-EQU-14 | Impedir autoridad académica derivada de roles técnicos o de Moodle | Debe | PHPUnit `local_syllabus\access\effective_permission` · Behat `@local_syllabus @equ @security` |
| HU-APR-01 | Consultar la bandeja de aprobaciones pendientes | Debe | PHPUnit `local_syllabus\approval\inbox` · Behat `@local_syllabus @apr` |
| HU-APR-02 | Remitir un registro a revisión y protegerlo | Debe | PHPUnit `local_syllabus\approval\submission_service` · Behat `@local_syllabus @apr` |
| HU-APR-03 | Aprobar un registro sobre su contenido exacto | Debe | PHPUnit `local_syllabus\approval\approval_service` · Behat `@local_syllabus @apr` |
| HU-APR-04 | Registrar el acta del comité curricular y la clasificación del cambio al aprobar | Debe | PHPUnit `local_syllabus\approval\approval_service`, `local_syllabus\approval\evidence_file` · Behat `@local_syllabus @apr` |
| HU-APR-05 | Aprobar con advertencias con acuse explícito y alerta trazable | Debe | PHPUnit `local_syllabus\approval\warning_acknowledgement` · Behat `@local_syllabus @apr` |
| HU-APR-06 | Devolver un registro con observaciones | Debe | PHPUnit `local_syllabus\approval\approval_service` · Behat `@local_syllabus @apr` |
| HU-APR-07 | Retirar un registro pendiente de revisión | Debe | PHPUnit `local_syllabus\approval\withdrawal_service` · Behat `@local_syllabus @apr` |
| HU-APR-08 | Aprobar varios registros identificados en una sola operación | Debería | PHPUnit `\local_syllabus\local\workflow\bulk_approval_test`, `delivery_review_test::test_grouped_approval_of_deliveries` · Behat `batches.feature` `@hu_apr_08` (S17). CA-APR-08.1, 08.5 y 08.6 ajustados por D-095 a: planes y cartas exigen acta y quedan fuera del lote. |
| HU-APR-09 | Mantener en cola aprobaciones y envíos sin responsable académico vigente | Debe | PHPUnit `local_syllabus\approval\approval_service` (reloj simulado) · Behat `@local_syllabus @apr` |
| HU-APR-10 | Impedir decisiones concurrentes o sobre contenido modificado | Debe | PHPUnit `local_syllabus\approval\approval_service` (pruebas de concurrencia con transacciones y versión) · Behat `@local_syllabus @apr` |
| HU-APR-11 | Conservar íntegro el historial de decisiones | Debe | PHPUnit `local_syllabus\privacy\provider_test`, `local_syllabus\approval\decision_log` · Behat `@local_syllabus @apr` |
| HU-APR-12 | Notificar los eventos de aprobación | Debe | PHPUnit `local_syllabus\event\*`, `local_syllabus\notification\approval_notifier` (sink de mensajes) · Behat `@local_syllabus @apr` |

## GEN

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-GEN-01 | ajustada por D-008 | HU-GEN-10 | CA-GEN-10.1, CA-GEN-10.2, CA-GEN-10.5 |
| RN-GEN-02 | vigente | HU-GEN-01 | CA-GEN-01.2 |
| RN-GEN-03 | vigente | HU-GEN-01, HU-GEN-11 | CA-GEN-01.5, CA-GEN-11.1, CA-GEN-11.2 |
| RN-GEN-04 | vigente | HU-GEN-01 (configuración en HU-PRO-14) | CA-GEN-01.8 |
| RN-GEN-05 | vigente | HU-GEN-03 | CA-GEN-03.1, CA-GEN-03.2, CA-GEN-03.5 |
| RN-GEN-06 | fusionada con RN-APR-04 | → RN-APR-04 (HU-GEN-03) | CA-GEN-03.4 |
| RN-GEN-07 | vigente | HU-GEN-04, HU-GEN-05 | CA-GEN-04.4, CA-GEN-05.2 |
| RN-GEN-08 | vigente | HU-GEN-01, HU-GEN-02, HU-GEN-07 | CA-GEN-01.1 a CA-GEN-01.10, CA-GEN-02.1 a CA-GEN-02.6, CA-GEN-07.2 |
| RN-GEN-09 | vigente | HU-GEN-04, HU-GEN-06 | CA-GEN-04.1, CA-GEN-04.2, CA-GEN-04.3, CA-GEN-06.3 |
| RN-GEN-10 | vigente | HU-GEN-08 | CA-GEN-08.6 |
| RN-GEN-11 | fusionada con RN-APR-20 | → RN-APR-20 (HU-GEN-03) | CA-GEN-03.4 |
| RN-GEN-12 | ajustada por D-004 | HU-GEN-08 | CA-GEN-08.1, CA-GEN-08.3, CA-GEN-08.4 |
| RN-GEN-13 | vigente | HU-GEN-08, HU-GEN-09 | CA-GEN-08.7, CA-GEN-09.2 |
| RN-GEN-14 | vigente | HU-GEN-09 | CA-GEN-09.1, CA-GEN-09.2, CA-GEN-09.3, CA-GEN-09.4 |
| RN-GEN-15 | vigente | HU-GEN-11 | CA-GEN-11.1, CA-GEN-11.4 |

## PRO

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-PRO-01 | ajustada por D-042 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.1, CA-PRO-02.1, CA-PRO-02.2, CA-PRO-16.1 |
| RN-PRO-02 | vigente | HU-PRO-01, HU-PRO-02, HU-PRO-04, HU-PRO-05, HU-PRO-16 | CA-PRO-01.6, CA-PRO-02.3, CA-PRO-04.4, CA-PRO-05.4, CA-PRO-16.1 |
| RN-PRO-03 | vigente | HU-PRO-03, HU-PRO-16 | CA-PRO-03.1, CA-PRO-03.4, CA-PRO-03.5, CA-PRO-03.6, CA-PRO-16.1 |
| RN-PRO-04 | vigente | HU-PRO-03, HU-PRO-05 | CA-PRO-03.2, CA-PRO-03.3, CA-PRO-03.7, CA-PRO-05.1 |
| RN-PRO-05 | ajustada por D-022, D-042 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.1, CA-PRO-01.3, CA-PRO-02.1, CA-PRO-16.1 |
| RN-PRO-06 | ajustada por D-037, D-042 | HU-PRO-01, HU-PRO-07, HU-PRO-16 | CA-PRO-01.1, CA-PRO-01.2, CA-PRO-07.1, CA-PRO-16.1 |
| RN-PRO-07 | vigente | HU-PRO-01 | CA-PRO-01.1, CA-PRO-01.4 |
| RN-PRO-08 | ajustada por D-055 | HU-PRO-01, HU-PRO-02, HU-PRO-16 | CA-PRO-01.3, CA-PRO-01.5, CA-PRO-01.9, CA-PRO-02.5, CA-PRO-16.7 |
| RN-PRO-09 | ajustada por D-063 | HU-PRO-01, HU-PRO-04, HU-PRO-07, HU-PRO-08 | CA-PRO-01.7, CA-PRO-04.2, CA-PRO-07.2, CA-PRO-07.7, CA-PRO-07.8, CA-PRO-08.1 |
| RN-PRO-10 | ajustada por D-042 | HU-PRO-06, HU-PRO-15, HU-PRO-16 | CA-PRO-06.1, CA-PRO-06.2, CA-PRO-06.5, CA-PRO-15.2, CA-PRO-16.1 |
| RN-PRO-11 | vigente | HU-PRO-04, HU-PRO-05 | CA-PRO-04.3, CA-PRO-05.1, CA-PRO-05.2, CA-PRO-05.3 |
| RN-PRO-12 | ajustada por D-042 | HU-PRO-09, HU-PRO-16 | CA-PRO-09.1, CA-PRO-16.1 |
| RN-PRO-13 | vigente | HU-PRO-07, HU-PRO-08, HU-PRO-11 | CA-PRO-07.5, CA-PRO-07.6, CA-PRO-08.3, CA-PRO-11.4 |
| RN-PRO-14 | ajustada por D-042 | HU-PRO-10, HU-PRO-16 | CA-PRO-10.1, CA-PRO-10.4, CA-PRO-10.6, CA-PRO-16.1 |
| RN-PRO-15 | vigente | HU-PRO-09, HU-PRO-10, HU-PRO-11 | CA-PRO-09.3, CA-PRO-10.5, CA-PRO-11.1 |
| RN-PRO-16 | vigente | HU-PRO-07, HU-PRO-09, HU-PRO-10, HU-PRO-11 | CA-PRO-07.3, CA-PRO-09.2, CA-PRO-10.3, CA-PRO-11.3 |
| RN-PRO-17 | vigente | HU-PRO-12 | CA-PRO-12.1, CA-PRO-12.4 |
| RN-PRO-18 | vigente | HU-PRO-12 | CA-PRO-12.2, CA-PRO-12.3, CA-PRO-12.5 |
| RN-PRO-19 | vigente | HU-PRO-13 | CA-PRO-13.1, CA-PRO-13.2 |

## PLA

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-PLA-01 | vigente | HU-PLA-01 | CA-PLA-01.1, CA-PLA-01.4 |
| RN-PLA-02 | vigente | HU-PLA-01 | CA-PLA-01.2 |
| RN-PLA-03 | vigente | HU-PLA-01, HU-PLA-03 | CA-PLA-01.3, CA-PLA-03.1, CA-PLA-03.2 |
| RN-PLA-04 | vigente | HU-PLA-02 | CA-PLA-02.1 a CA-PLA-02.4 |
| RN-PLA-05 | vigente | HU-PLA-01, HU-PLA-07 | CA-PLA-01.1, CA-PLA-01.3, CA-PLA-07.4 |
| RN-PLA-06 | vigente | HU-PLA-05, HU-PLA-07 | CA-PLA-05.1, CA-PLA-07.1, CA-PLA-07.2 |
| RN-PLA-07 | ajustada por D-056 | HU-PLA-05 | CA-PLA-05.1, CA-PLA-05.5, CA-PLA-05.9 |
| RN-PLA-08 | fusionada con RN-PLA-26 | → RN-PLA-26 | CA-PLA-06.1 a CA-PLA-06.5 |
| RN-PLA-09 | vigente | HU-PLA-07, HU-PLA-13 | CA-PLA-07.3, CA-PLA-13.2 |
| RN-PLA-10 | ajustada por D-010, D-011 | HU-PLA-05, HU-PLA-09, HU-PLA-10 | CA-PLA-05.5, CA-PLA-05.6, CA-PLA-09.1, CA-PLA-10.1, CA-PLA-10.2 |
| RN-PLA-11 | vigente | HU-PLA-16, HU-PLA-01, HU-PLA-05 | CA-PLA-16.1 a CA-PLA-16.3, CA-PLA-01.5, CA-PLA-05.8 |
| RN-PLA-12 | vigente | HU-PLA-03, HU-PLA-04 | CA-PLA-03.1, CA-PLA-03.6, CA-PLA-04.1, CA-PLA-04.5 |
| RN-PLA-13 | vigente | HU-PLA-13 | CA-PLA-13.1 a CA-PLA-13.4 |
| RN-PLA-14 | fusionada con RN-APR-17 | → RN-APR-17 (HU-PLA-03; canónica en HU-APR) | CA-PLA-03.7 |
| RN-PLA-15 | vigente | HU-PLA-04 | CA-PLA-04.1 a CA-PLA-04.5 |
| RN-PLA-16 | vigente | HU-PLA-15, HU-PLA-02 | CA-PLA-15.1 a CA-PLA-15.4, CA-PLA-02.2 |
| RN-PLA-17 | vigente | HU-PLA-14 | CA-PLA-14.1, CA-PLA-14.5 |
| RN-PLA-18 | vigente | HU-PLA-14 | CA-PLA-14.2, CA-PLA-14.3 |
| RN-PLA-19 | ajustada por D-018 | HU-PLA-05 | CA-PLA-05.1, CA-PLA-05.3, CA-PLA-05.4, CA-PLA-15.4 |
| RN-PLA-20 | ajustada por D-001 | HU-PLA-09 | CA-PLA-09.1 a CA-PLA-09.4 |
| RN-PLA-21 | ajustada por D-019 | HU-PLA-07, HU-PLA-08, HU-PLA-05 | CA-PLA-07.1, CA-PLA-07.2, CA-PLA-08.1 a CA-PLA-08.4, CA-PLA-05.2 |
| RN-PLA-22 | ajustada por D-001 | HU-PLA-11, HU-PLA-09 | CA-PLA-11.1, CA-PLA-11.4, CA-PLA-11.5, CA-PLA-09.2 |
| RN-PLA-23 | vigente | HU-PLA-12 | CA-PLA-12.1 a CA-PLA-12.7 |
| RN-PLA-24 | vigente | HU-PLA-11, HU-PLA-14 | CA-PLA-11.2 |
| RN-PLA-25 | ajustada por D-011 | HU-PLA-10 | CA-PLA-10.1 a CA-PLA-10.5 |
| RN-PLA-26 | ajustada por D-021, D-058 | HU-PLA-06, HU-PLA-03, HU-PLA-13 | CA-PLA-06.1 a CA-PLA-06.4, CA-PLA-03.3, CA-PLA-13.2 |
| RN-PLA-27 | vigente | HU-PLA-14 | CA-PLA-14.6 |
| RN-PLA-28 | nueva por D-043 | HU-PLA-05 | CA-PLA-05.2 |
| RN-PLA-29 | nueva por D-043 | HU-PLA-08 | CA-PLA-08.1 a CA-PLA-08.6 |
| RN-PLA-30 | nueva por D-056 | HU-PLA-05, HU-PLA-10, HU-PLA-14 | CA-PLA-05.9, CA-PLA-05.10, CA-PLA-05.11, CA-PLA-14.8 |
| RN-PLA-31 | nueva por D-058, D-069 | HU-PLA-06 | CA-PLA-06.6 a CA-PLA-06.10 |

## CAR

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-CAR-01 | vigente | HU-CAR-01, HU-CAR-16 | CA-CAR-01.1, CA-CAR-16.2 |
| RN-CAR-02 | vigente | HU-CAR-02 | CA-CAR-02.1, CA-CAR-02.2 |
| RN-CAR-03 | vigente | HU-CAR-02, HU-CAR-17 | CA-CAR-02.4, CA-CAR-17.3 |
| RN-CAR-04 | vigente | HU-CAR-01, HU-CAR-14 | CA-CAR-01.1, CA-CAR-14.1 |
| RN-CAR-05 | vigente | HU-CAR-14 | CA-CAR-14.1, CA-CAR-14.2, CA-CAR-14.4, CA-CAR-14.5 |
| RN-CAR-06 | vigente | HU-CAR-01 | CA-CAR-01.2 |
| RN-CAR-07 | vigente | HU-CAR-01, HU-CAR-17 | CA-CAR-01.3, CA-CAR-17.1 |
| RN-CAR-08 | vigente | HU-CAR-03, HU-EVA-02 | CA-CAR-03.4, CA-CAR-03.5, CA-EVA-02.1 |
| RN-CAR-09 | vigente | HU-CAR-03 | CA-CAR-03.3 |
| RN-CAR-10 | ajustada por D-050 | HU-CAR-03 | CA-CAR-03.1 |
| RN-CAR-11 | vigente | HU-CAR-03, HU-CAR-07 | CA-CAR-03.2, CA-CAR-03.11 |
| RN-CAR-12 | vigente | HU-CAR-03 | CA-CAR-03.4 |
| RN-CAR-13 | vigente | HU-CAR-04 | CA-CAR-04.1, CA-CAR-04.2 |
| RN-CAR-14 | vigente | HU-CAR-04 | CA-CAR-04.5, CA-CAR-04.6 |
| RN-CAR-15 | vigente | HU-CAR-04 | CA-CAR-04.3, CA-CAR-04.6, CA-CAR-04.8 |
| RN-CAR-16 | vigente | HU-CAR-04 | CA-CAR-04.4 |
| RN-CAR-17 | vigente | HU-CAR-05 | CA-CAR-05.1 |
| RN-CAR-18 | vigente | HU-CAR-05 | CA-CAR-05.2 |
| RN-CAR-19 | vigente | HU-CAR-05 | CA-CAR-05.3 |
| RN-CAR-20 | vigente | HU-CAR-05 | CA-CAR-05.4 |
| RN-CAR-21 | vigente | HU-CAR-05 | CA-CAR-05.5 |
| RN-CAR-22 | vigente | HU-CAR-06 | CA-CAR-06.1 |
| RN-CAR-23 | fusionada con RN-EVA-01, RN-EVA-03 y RN-EVA-04 | → RN canónica (ver `eva.md`) | → RN canónica |
| RN-CAR-24 | vigente | HU-CAR-07, HU-EVA-04 | CA-CAR-07.1, CA-EVA-04.1 |
| RN-CAR-25 | vigente | HU-CAR-07, HU-EVA-07 | CA-CAR-07.4, CA-EVA-07.1 |
| RN-CAR-26 | vigente | HU-CAR-06 | CA-CAR-06.4 |
| RN-CAR-27 | vigente | HU-CAR-06 | CA-CAR-06.5 |
| RN-CAR-28 | vigente | HU-CAR-06 | CA-CAR-06.5 |
| RN-CAR-29 | vigente | HU-CAR-05, HU-CAR-06 | CA-CAR-05.6, CA-CAR-06.7 |
| RN-CAR-30 | vigente | HU-CAR-04, HU-CAR-17 | CA-CAR-04.7, CA-CAR-17.1 |
| RN-CAR-31 | vigente | HU-CAR-12 | CA-CAR-12.8 |
| RN-CAR-32 | vigente | HU-CAR-10 | CA-CAR-10.1, CA-CAR-10.7, CA-CAR-10.9 |
| RN-CAR-33 | vigente | HU-CAR-08, HU-CAR-12 | CA-CAR-08.7, CA-CAR-12.9 |
| RN-CAR-34 | vigente | HU-CAR-12 | CA-CAR-12.5, CA-CAR-12.6 |
| RN-CAR-35 | vigente | HU-CAR-10 | CA-CAR-10.8 |
| RN-CAR-36 | ajustada por D-016 | HU-CAR-10, HU-CAR-16 | CA-CAR-10.2, CA-CAR-10.3, CA-CAR-10.4, CA-CAR-10.10, CA-CAR-16.2 |
| RN-CAR-37 | vigente | HU-CAR-03, HU-CAR-10, HU-CAR-12 | CA-CAR-03.12, CA-CAR-10.1, CA-CAR-12.1 |
| RN-CAR-38 | vigente | HU-CAR-12, HU-CAR-17 | CA-CAR-12.1, CA-CAR-12.2, CA-CAR-17.2 |
| RN-CAR-39 | vigente | HU-CAR-10, HU-CAR-17 | CA-CAR-10.5, CA-CAR-17.4 |
| RN-CAR-40 | vigente | HU-CAR-13 | CA-CAR-13.1, CA-CAR-13.2 |
| RN-CAR-41 | vigente | HU-CAR-13 | CA-CAR-13.4 |
| RN-CAR-42 | vigente | HU-CAR-10, HU-CAR-13 | CA-CAR-10.9, CA-CAR-13.2, CA-CAR-13.3 |
| RN-CAR-43 | vigente | HU-CAR-07 | CA-CAR-07.1, CA-CAR-07.5 |
| RN-CAR-44 | vigente | HU-CAR-07, HU-CAR-11 | CA-CAR-07.2, CA-CAR-07.5 |
| RN-CAR-45 | vigente | HU-CAR-01, HU-CAR-07 | CA-CAR-01.4, CA-CAR-07.1 |
| RN-CAR-46 | vigente | HU-CAR-11 | CA-CAR-11.1, CA-CAR-11.2, CA-CAR-11.3 |
| RN-CAR-47 | vigente | HU-CAR-06, HU-CAR-11 | CA-CAR-06.6, CA-CAR-11.1 |
| RN-CAR-48 | vigente | HU-CAR-07, HU-CAR-10, HU-CAR-17 | CA-CAR-07.3, CA-CAR-10.6, CA-CAR-17.3 |
| RN-CAR-49 | vigente | HU-CAR-07 | CA-CAR-07.6 (revisión explícita) |
| RN-CAR-50 | vigente | HU-CAR-15 | CA-CAR-15.1, CA-CAR-15.2 |
| RN-CAR-51 | ajustada por D-018 | HU-CAR-12 | CA-CAR-12.1, CA-CAR-12.2, CA-CAR-12.3, CA-CAR-12.4 |
| RN-CAR-52 | vigente | HU-CAR-12 | CA-CAR-12.7, CA-CAR-12.8 |
| RN-CAR-53 | vigente | HU-CAR-12, HU-CAR-02 | CA-CAR-12.2, CA-CAR-12.6, CA-CAR-02.2 |
| RN-CAR-54 | vigente | HU-CAR-06 | CA-CAR-06.2, CA-CAR-06.3 |
| RN-CAR-55 | vigente | HU-CAR-02 | CA-CAR-02.1, CA-CAR-02.6 |
| RN-CAR-56 | vigente | HU-CAR-04, HU-CAR-15 | CA-CAR-04.6, CA-CAR-15.3 |
| RN-CAR-57 | vigente | HU-CAR-02, HU-CAR-15 | CA-CAR-02.5, CA-CAR-15.3 |
| RN-CAR-58 | nueva por D-049 | HU-CAR-03 | CA-CAR-03.7 a CA-CAR-03.10 |

## EVA

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-EVA-01 | vigente | HU-EVA-01 | CA-EVA-01.1, CA-EVA-01.2, CA-EVA-01.3 |
| RN-EVA-02 | vigente | HU-EVA-02, HU-EVA-03 | CA-EVA-02.1, CA-EVA-02.2, CA-EVA-02.3, CA-EVA-02.5, CA-EVA-03.2 |
| RN-EVA-03 | ajustada por D-050 | HU-EVA-03, HU-EVA-04 | CA-EVA-03.1, CA-EVA-04.2 |
| RN-EVA-04 | vigente | HU-EVA-03, HU-EVA-05 | CA-EVA-03.3, CA-EVA-03.4, CA-EVA-05.1, CA-EVA-05.4 |
| RN-EVA-05 | fusionada con RN-CAR-24 | → RN-CAR-24 (HU-EVA-04, HU-CAR-07) | → RN canónica: CA-EVA-04.1, CA-CAR-07.1 |
| RN-EVA-06 | vigente | HU-EVA-04 | CA-EVA-04.3, CA-EVA-04.4 |
| RN-EVA-07 | fusionada con RN-CAR-25 | → RN-CAR-25 (HU-EVA-07, HU-CAR-07) | → RN canónica: CA-EVA-07.1, CA-CAR-07.4 |
| RN-EVA-08 | fusionada con RN-CAR-25 | → RN-CAR-25 (HU-EVA-07, HU-EVA-04) | → RN canónica: CA-EVA-04.5, CA-EVA-07.1 |
| RN-EVA-09 | vigente | HU-EVA-06 | CA-EVA-06.1, CA-EVA-06.2, CA-EVA-06.3 |
| RN-EVA-10 | vigente (fuera de alcance de Syllabus: pertenece a Virtualización, P-07) | HU-EVA-07 | CA-EVA-07.1, CA-EVA-07.3 (revisión explícita), CA-EVA-07.2 |

## INS

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-INS-01 | vigente | HU-INS-01 | CA-INS-01.1, CA-INS-01.2, CA-INS-01.3 |
| RN-INS-02 | vigente | HU-INS-01, HU-INS-12 | CA-INS-01.1, CA-INS-12.1, CA-INS-12.4, CA-INS-12.5 |
| RN-INS-03 | vigente | HU-INS-01, HU-INS-02, HU-INS-13 | CA-INS-01.1, CA-INS-02.1, CA-INS-13.2 |
| RN-INS-04 | ajustada por D-024 | HU-INS-01 | CA-INS-01.5 |
| RN-INS-05 | vigente | HU-INS-03 | CA-INS-03.1, CA-INS-03.9 |
| RN-INS-06 | vigente | HU-INS-02, HU-INS-14 | CA-INS-02.1 a CA-INS-02.5, CA-INS-14.6 |
| RN-INS-07 | vigente | HU-INS-03 | CA-INS-03.2 |
| RN-INS-08 | fusionada con RN-EQU-10 | → RN-EQU-10 (HU-INS-14) | CA-INS-14.6 |
| RN-INS-09 | vigente | HU-INS-03 | CA-INS-03.5 |
| RN-INS-10 | vigente | HU-INS-05 | CA-INS-05.1 |
| RN-INS-11 | vigente | HU-INS-03 | CA-INS-03.1 |
| RN-INS-12 | vigente | HU-INS-03, HU-INS-06 | CA-INS-03.1, CA-INS-06.2 |
| RN-INS-13 | vigente | HU-INS-03, HU-INS-06 | CA-INS-03.1, CA-INS-06.2 |
| RN-INS-14 | vigente | HU-INS-03 | CA-INS-03.1 |
| RN-INS-15 | vigente | HU-INS-03 | CA-INS-03.3 |
| RN-INS-16 | vigente | HU-INS-03 | CA-INS-03.3, CA-INS-03.6 |
| RN-INS-17 | vigente | HU-INS-06 | CA-INS-06.2, CA-INS-06.3 |
| RN-INS-18 | vigente | HU-INS-03 | CA-INS-03.3 |
| RN-INS-19 | vigente | HU-INS-03 | CA-INS-03.4 |
| RN-INS-20 | vigente | HU-INS-03 | CA-INS-03.6 |
| RN-INS-21 | vigente | HU-INS-04 | CA-INS-04.2 |
| RN-INS-22 | vigente | HU-INS-04 | CA-INS-04.2 |
| RN-INS-23 | vigente | HU-INS-04, HU-INS-05 | CA-INS-04.3 |
| RN-INS-24 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-25 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-26 | vigente | HU-INS-04 | CA-INS-04.1 |
| RN-INS-27 | vigente | HU-INS-04 | CA-INS-04.7 |
| RN-INS-28 | vigente | HU-INS-04 | CA-INS-04.4, CA-INS-04.5 (validación jurídica pendiente) |
| RN-INS-29 | vigente | HU-INS-04 | CA-INS-04.6 |
| RN-INS-30 | vigente | HU-INS-06 | CA-INS-06.1 |
| RN-INS-31 | vigente | HU-INS-06 | CA-INS-06.2, CA-INS-06.3 |
| RN-INS-32 | vigente | HU-INS-06 | CA-INS-06.4 |
| RN-INS-33 | vigente | HU-INS-06 | CA-INS-06.5, CA-INS-06.6 |
| RN-INS-34 | vigente | HU-INS-07 | CA-INS-07.1, CA-INS-07.2 |
| RN-INS-35 | vigente | HU-INS-08, HU-INS-09, HU-INS-14 | CA-INS-08.2, CA-INS-08.8, CA-INS-09.2, CA-INS-14.3 |
| RN-INS-36 | fusionada con RN-APR-10 | → RN-APR-10 (HU-INS-07) | CA-INS-07.3 |
| RN-INS-37 | vigente | HU-INS-08, HU-INS-05, HU-INS-11, HU-INS-15 | CA-INS-08.6, CA-INS-05.5, CA-INS-11.1, CA-INS-15.4 |
| RN-INS-38 | vigente | HU-INS-11 | CA-INS-11.1, CA-INS-11.3, CA-INS-11.4 |
| RN-INS-39 | ajustada por D-013, D-014 | HU-INS-12, HU-INS-13 | CA-INS-12.1, CA-INS-13.1, CA-INS-13.2, CA-INS-13.3 |
| RN-INS-40 | vigente | HU-INS-08 | CA-INS-08.7 |
| RN-INS-41 | vigente | HU-INS-04 | CA-INS-04.8 |
| RN-INS-42 | vigente | HU-INS-04, HU-INS-08, HU-INS-15 | CA-INS-04.4, CA-INS-04.5, CA-INS-08.5, CA-INS-15.3 |
| RN-INS-43 | vigente | HU-INS-06, HU-INS-08 | CA-INS-06.6, CA-INS-08.3 |
| RN-INS-44 | vigente | HU-INS-08 | CA-INS-08.1 |
| RN-INS-45 | ajustada por D-027 | HU-INS-08, HU-INS-09 | CA-INS-08.1, CA-INS-08.3, CA-INS-09.1 a CA-INS-09.4 |
| RN-INS-46 | vigente | HU-INS-08, HU-INS-10 | CA-INS-08.4, CA-INS-10.1 a CA-INS-10.6 |
| RN-INS-47 | vigente | HU-INS-13 | CA-INS-13.1, CA-INS-13.2, CA-INS-13.3 |
| RN-INS-48 | vigente | HU-INS-11, HU-INS-12, HU-INS-13 | CA-INS-11.2, CA-INS-12.4, CA-INS-13.4 |
| RN-INS-49 | vigente | HU-INS-01, HU-INS-06, HU-INS-15 | CA-INS-01.4, CA-INS-06.5, CA-INS-15.2 |
| RN-INS-50 | nueva por D-060 | HU-INS-03 | CA-INS-03.10, CA-INS-03.11, CA-INS-03.12 |

## SOL

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-SOL-01 | ajustada por D-001 | HU-SOL-01, HU-SOL-02 | CA-SOL-01.1, CA-SOL-01.6, CA-SOL-02.1, CA-SOL-02.8 |
| RN-SOL-02 | vigente | HU-SOL-02, HU-SOL-03 | CA-SOL-02.3, CA-SOL-02.4, CA-SOL-02.5, CA-SOL-03.7 |
| RN-SOL-03 | vigente | HU-SOL-03, HU-SOL-09 | CA-SOL-03.1 a CA-SOL-03.5, CA-SOL-09.4 |
| RN-SOL-04 | vigente | HU-SOL-02 | CA-SOL-02.7 |
| RN-SOL-05 | ajustada por D-001 | HU-SOL-01, HU-SOL-06, HU-SOL-07, HU-SOL-11 | CA-SOL-01.5, CA-SOL-06.9, CA-SOL-07.2, CA-SOL-11.6 |
| RN-SOL-06 | fusionada con RN-SOL-05 | → RN-SOL-05 | → RN-SOL-05 |
| RN-SOL-07 | vigente | HU-SOL-01 | CA-SOL-01.1, CA-SOL-01.3 |
| RN-SOL-08 | ajustada por D-031 | HU-SOL-01, HU-SOL-10 | CA-SOL-01.4, CA-SOL-10.8 |
| RN-SOL-09 | vigente | HU-SOL-05 | CA-SOL-05.1, CA-SOL-05.5 |
| RN-SOL-10 | vigente | HU-SOL-05 | CA-SOL-05.1, CA-SOL-05.3, CA-SOL-05.4 |
| RN-SOL-11 | vigente | HU-SOL-03, HU-SOL-06, HU-SOL-07 | CA-SOL-03.8, CA-SOL-06.2, CA-SOL-07.1 |
| RN-SOL-12 | vigente | HU-SOL-06, HU-SOL-08 | CA-SOL-06.1, CA-SOL-08.1, CA-SOL-08.5 |
| RN-SOL-13 | ajustada por D-001 | HU-SOL-06 | CA-SOL-06.5 |
| RN-SOL-14 | ajustada por D-002 | HU-SOL-09, HU-SOL-11 | CA-SOL-09.1, CA-SOL-09.2, CA-SOL-09.3, CA-SOL-11.1, CA-SOL-11.2 |
| RN-SOL-15 | fusionada con RN-SOL-14 | → RN-SOL-14 | → RN-SOL-14 |
| RN-SOL-16 | vigente | HU-SOL-06, HU-SOL-10 | CA-SOL-06.7, CA-SOL-10.2 |
| RN-SOL-17 | vigente | HU-SOL-10 | CA-SOL-10.5, CA-SOL-10.6 |
| RN-SOL-18 | vigente | HU-SOL-12 | CA-SOL-12.1, CA-SOL-12.3 |
| RN-SOL-19 | vigente | HU-SOL-12 | CA-SOL-12.2 |
| RN-SOL-20 | vigente | HU-SOL-08, HU-SOL-12 | CA-SOL-08.3, CA-SOL-08.7 |
| RN-SOL-21 | vigente | HU-SOL-01, HU-SOL-03 | CA-SOL-01.2, CA-SOL-03.1 a CA-SOL-03.5 |
| RN-SOL-22 | vigente | HU-SOL-04 | CA-SOL-04.1 a CA-SOL-04.8 |
| RN-SOL-23 | fusionada con RN-SOL-03 | → RN-SOL-03 | → RN-SOL-03 |
| RN-SOL-24 | vigente | HU-SOL-07, HU-SOL-08 | CA-SOL-07.5, CA-SOL-08.1, CA-SOL-08.2 |
| RN-SOL-25 | vigente | HU-SOL-08 | CA-SOL-08.3 |
| RN-SOL-26 | vigente | HU-SOL-10 | CA-SOL-10.1, CA-SOL-10.3, CA-SOL-10.9 |
| RN-SOL-27 | ajustada por D-031 | HU-SOL-10 | CA-SOL-10.2, CA-SOL-10.4 |
| RN-SOL-28 | vigente | HU-SOL-10 | CA-SOL-10.7 |
| RN-SOL-29 | vigente | HU-SOL-09 | CA-SOL-09.1, CA-SOL-09.8 |
| RN-SOL-30 | vigente | HU-SOL-10 | CA-SOL-10.8 |
| RN-SOL-31 | nueva por D-062 | HU-SOL-05, HU-SOL-06, HU-SOL-09, HU-SOL-10 | CA-SOL-05.6, CA-SOL-06.10, CA-SOL-06.11, CA-SOL-06.12, CA-SOL-06.14, CA-SOL-09.9, CA-SOL-10.10 |

## SEG

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-SEG-01 | vigente | HU-SEG-01, HU-SEG-04, HU-SEG-09 | CA-SEG-01.1, CA-SEG-04.1, CA-SEG-09.1 |
| RN-SEG-02 | fusionada con RN-SOL-17 | → RN-SOL-17 (HU-SOL-10) | → CA-SOL-10.5, CA-SOL-10.6 |
| RN-SEG-03 | vigente | HU-SEG-01, HU-SEG-10 | CA-SEG-01.4, CA-SEG-10.1 |
| RN-SEG-04 | ajustada por D-003, D-066 | HU-SEG-01, HU-SEG-02 | CA-SEG-01.2, CA-SEG-01.9, CA-SEG-02.1, CA-SEG-02.3 |
| RN-SEG-05 | fusionada con RN-SEG-04 | → RN-SEG-04 | → RN-SEG-04 |
| RN-SEG-06 | vigente | HU-SEG-01, HU-SEG-02 | CA-SEG-01.3, CA-SEG-02.1 |
| RN-SEG-07 | vigente | HU-SEG-01, HU-SEG-05 | CA-SEG-01.3, CA-SEG-05.1 |
| RN-SEG-08 | vigente | HU-SEG-05 | CA-SEG-05.1, CA-SEG-05.2, CA-SEG-05.4 |
| RN-SEG-09 | vigente | HU-SEG-05 | CA-SEG-05.3 |
| RN-SEG-10 | vigente | HU-SEG-01, HU-SEG-06 | CA-SEG-01.6, CA-SEG-06.1, CA-SEG-06.3, CA-SEG-06.4 |
| RN-SEG-11 | ajustada por D-065 | HU-SEG-06 | CA-SEG-06.1, CA-SEG-06.2, CA-SEG-06.6, CA-SEG-06.7 |
| RN-SEG-12 | vigente | HU-SEG-02, HU-SEG-03 | CA-SEG-02.4, CA-SEG-03.3 |
| RN-SEG-13 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.1, CA-SEG-12.2 |
| RN-SEG-14 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.3 |
| RN-SEG-15 | ajustada por D-003 | HU-SEG-11, HU-SEG-12 | CA-SEG-11.1, CA-SEG-12.1 |
| RN-SEG-16 | vigente | HU-SEG-11, HU-SEG-12 | CA-SEG-11.2, CA-SEG-12.4 |
| RN-SEG-17 | vigente | HU-SEG-10 | CA-SEG-10.1, CA-SEG-10.6 |
| RN-SEG-18 | ajustada por D-003 | HU-SEG-03 | CA-SEG-03.1, CA-SEG-03.2, CA-SEG-03.3 |
| RN-SEG-19 | vigente | HU-SEG-01, HU-SEG-04 | CA-SEG-01.3, CA-SEG-01.5, CA-SEG-04.3 |
| RN-SEG-20 | ajustada por D-033 | HU-SEG-07 | CA-SEG-07.1, CA-SEG-07.5, CA-SEG-07.8, CA-SEG-07.9 |
| RN-SEG-21 | ajustada por D-065 | HU-SEG-07, HU-SEG-08 | CA-SEG-07.3, CA-SEG-07.4, CA-SEG-08.1, CA-SEG-08.5 |
| RN-SEG-22 | vigente | HU-SEG-07 | CA-SEG-07.6 |
| RN-SEG-23 | vigente | HU-SEG-10 | CA-SEG-10.2, CA-SEG-10.5 |
| RN-SEG-24 | nueva por D-043 | HU-SEG-04, HU-SEG-07, HU-SEG-09 | CA-SEG-04.1 a CA-SEG-04.4, CA-SEG-07.2 |
| RN-SEG-25 | nueva por D-054 | HU-SEG-02 | CA-SEG-02.7, CA-SEG-02.8 |

## EQU

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-EQU-01 | vigente | HU-EQU-01, HU-EQU-08 | CA-EQU-01.5, CA-EQU-08.2 |
| RN-EQU-02 | vigente | HU-EQU-01 | CA-EQU-01.1 |
| RN-EQU-03 | vigente | HU-EQU-01, HU-EQU-14 | CA-EQU-01.3, CA-EQU-14.1 |
| RN-EQU-04 | vigente | HU-EQU-02 | CA-EQU-02.1 |
| RN-EQU-05 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.1, CA-EQU-05.1 |
| RN-EQU-06 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.1, CA-EQU-04.6, CA-EQU-04.9, CA-EQU-05.3 |
| RN-EQU-07 | vigente | HU-EQU-02, HU-EQU-04 | CA-EQU-02.1, CA-EQU-04.3 |
| RN-EQU-08 | vigente | HU-EQU-04, HU-EQU-08 | CA-EQU-04.3, CA-EQU-08.5 |
| RN-EQU-09 | vigente | HU-EQU-04, HU-EQU-05 | CA-EQU-04.5, CA-EQU-05.2 |
| RN-EQU-10 | vigente | HU-EQU-04 | CA-EQU-04.4 |
| RN-EQU-11 | ajustada por D-002 | HU-EQU-13 | CA-EQU-13.1, CA-EQU-13.2, CA-EQU-13.3, CA-EQU-13.4 |
| RN-EQU-12 | vigente | HU-EQU-14 | CA-EQU-14.1, CA-EQU-14.2 |
| RN-EQU-13 | vigente | HU-EQU-06, HU-EQU-07, HU-EQU-10 | CA-EQU-06.4, CA-EQU-07.2, CA-EQU-10.3 |
| RN-EQU-14 | fusionada con RN-APR-07 | → RN-APR-07 (HU-APR-09) | — |
| RN-EQU-15 | vigente | HU-EQU-08, HU-EQU-14 | CA-EQU-08.4, CA-EQU-14.3 |
| RN-EQU-16 | ajustada por D-015, D-017 | HU-EQU-01, HU-EQU-09, HU-EQU-10 | CA-EQU-01.2, CA-EQU-09.2, CA-EQU-09.3, CA-EQU-09.7, CA-EQU-10.4 |
| RN-EQU-17 | vigente | HU-EQU-03 | CA-EQU-03.1, CA-EQU-03.2 |
| RN-EQU-18 | vigente | HU-EQU-04 | CA-EQU-04.1, CA-EQU-04.2 |
| RN-EQU-19 | vigente | HU-EQU-12, HU-EQU-13 | CA-EQU-12.2, CA-EQU-13.5 |
| RN-EQU-20 | vigente | HU-EQU-01, HU-EQU-02, HU-EQU-09 | CA-EQU-01.1, CA-EQU-02.2, CA-EQU-09.5 |
| RN-EQU-21 | vigente | HU-EQU-06, HU-EQU-09 | CA-EQU-06.1, CA-EQU-06.2, CA-EQU-06.3, CA-EQU-09.1 |
| RN-EQU-22 | vigente (absorbe RN-APR-05) | HU-EQU-06, HU-EQU-08 | CA-EQU-06.3, CA-EQU-08.1, CA-EQU-08.2, CA-EQU-08.4 |
| RN-EQU-23 | vigente | HU-EQU-07 | CA-EQU-07.1, CA-EQU-07.3 |
| RN-EQU-24 | vigente (absorbe RN-APR-25) | HU-EQU-07 | CA-EQU-07.4, CA-EQU-07.5 |
| RN-EQU-25 | vigente | HU-EQU-11 | CA-EQU-11.1, CA-EQU-11.2, CA-EQU-11.3 |
| RN-EQU-26 | vigente | HU-EQU-12 | CA-EQU-12.1 |
| RN-EQU-27 | vigente | HU-EQU-03, HU-EQU-12 | CA-EQU-03.1, CA-EQU-12.2, CA-EQU-12.3, CA-EQU-12.4 |
| RN-EQU-28 | vigente | HU-EQU-01, HU-EQU-02, HU-EQU-04, HU-EQU-07 | CA-EQU-01.4, CA-EQU-02.3, CA-EQU-04.7, CA-EQU-04.8, CA-EQU-07.6 |
| RN-EQU-29 | nueva por D-043 | HU-EQU-13 | CA-EQU-13.1 a CA-EQU-13.5 |

## APR

| RN | Estado | HU | CA |
| --- | --- | --- | --- |
| RN-APR-01 | vigente | HU-APR-01 | CA-APR-01.1, CA-APR-01.5 |
| RN-APR-02 | vigente | HU-APR-01, HU-APR-03, HU-APR-04 | CA-APR-01.2, CA-APR-03.6, CA-APR-04.5 |
| RN-APR-03 | vigente | HU-APR-03 | CA-APR-03.2 |
| RN-APR-04 | vigente | HU-APR-02 | CA-APR-02.1 |
| RN-APR-05 | fusionada con RN-EQU-22 | → RN-EQU-22 (HU-EQU-08; también CA-APR-03.8) | CA-APR-03.8 |
| RN-APR-06 | fusionada con RN-EQU-12 | → RN-EQU-12 (HU-EQU-14) | — |
| RN-APR-07 | ajustada por D-015, D-017 | HU-APR-09 | CA-APR-09.1, CA-APR-09.2, CA-APR-09.3, CA-APR-09.4, CA-APR-09.5 |
| RN-APR-08 | vigente | HU-APR-01 | CA-APR-01.1, CA-APR-01.3 |
| RN-APR-09 | vigente | HU-APR-02, HU-APR-03, HU-APR-08, HU-APR-10 | CA-APR-02.2, CA-APR-03.1, CA-APR-08.3, CA-APR-10.3 |
| RN-APR-10 | vigente | HU-APR-02 | CA-APR-02.3 |
| RN-APR-11 | vigente | HU-APR-03, HU-APR-06 | CA-APR-03.1, CA-APR-06.1, CA-APR-06.3 |
| RN-APR-12 | vigente | HU-APR-06 | CA-APR-06.1, CA-APR-06.2 |
| RN-APR-13 | vigente | HU-APR-06 | CA-APR-06.1 |
| RN-APR-14 | ajustada por D-034 | HU-APR-07 | CA-APR-07.1 a CA-APR-07.6 |
| RN-APR-15 | vigente | HU-APR-03, HU-APR-04, HU-APR-05, HU-APR-11 | CA-APR-03.1, CA-APR-04.1, CA-APR-05.2, CA-APR-11.1 |
| RN-APR-16 | vigente | HU-APR-09, HU-APR-11 | CA-APR-09.4, CA-APR-11.1, CA-APR-11.4 |
| RN-APR-17 | vigente | HU-APR-08 | CA-APR-08.1, CA-APR-08.2 |
| RN-APR-18 | vigente | HU-APR-12 | CA-APR-12.1, CA-APR-12.2, CA-APR-12.3 |
| RN-APR-19 | vigente | HU-APR-10 | CA-APR-10.1, CA-APR-10.2, CA-APR-10.4 |
| RN-APR-20 | vigente | HU-APR-03 | CA-APR-03.3 |
| RN-APR-21 | vigente | HU-APR-03, HU-APR-05 | CA-APR-03.4, CA-APR-05.4 |
| RN-APR-22 | vigente | HU-APR-04 | CA-APR-04.1, CA-APR-04.2 |
| RN-APR-23 | fusionada con RN-INS-45 | → RN-INS-45 (HU-INS) | — |
| RN-APR-24 | vigente | HU-APR-03 | CA-APR-03.5 |
| RN-APR-25 | fusionada con RN-EQU-24 | → RN-EQU-24 (HU-EQU-07) | — |
| RN-APR-26 | nueva por D-059 | HU-APR-08 | CA-APR-08.5, CA-APR-08.6, CA-APR-08.7 |
