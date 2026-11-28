# Registro de decisiones

Fuente única de las decisiones tomadas después de la línea base v13. Prevalecen sobre las RN v2.0 y el documento maestro. Cada decisión cita las RN o preguntas (P-xx) que afecta; las RN afectadas se ajustan en el catálogo depurado, nunca en `docs/fuentes/`.

Estados: **Decidida** (Alejandro la aprobó), **Propuesta** (recomendación pendiente de aprobación), **Abierta** (pregunta sin respuesta).

| ID | Fecha | Estado | Decisión | Afecta | Pendiente derivado |
| --- | --- | --- | --- | --- | --- |
| D-001 | 2026-11-27 | Decidida | La gestión académica de cartas e insumos y la solicitud de virtualización de asignaturas de áreas comunes corresponden al responsable del departamento propietario, no a los programas que reciben el curso. | P-08; RN-SOL-01, RN-SOL-05, RN-SOL-13, RN-PLA-20 a 23 | Resuelto por D-012. |
| D-002 | 2026-11-27 | Decidida | CREA (capacidad de recepción) consulta en lectura borradores y avance de planes, cartas e insumos de todas las unidades, no solo los paquetes enviados. | RN-EQU-11, RN-SOL-14 | Redactar RN nueva; definir si el DI tiene la misma lectura o solo los paquetes de sus proyectos. |
| D-003 | 2026-11-27 | Decidida | En el MVP, Seguimiento muestra estados de proyecto simulados y no incluye aceptación final real. | RN-SEG-04, RN-SEG-13 a 15, RN-SEG-18 | Definir el contrato de estados para cuando exista el plugin de Virtualización. |
| D-004 | 2026-11-27 | Decidida | El plugin de Virtualización (nombre por definir) se diseña en paralelo. Dependencia de instalación probable: Virtualización requiere Syllabus instalado y operando. | ADR-02, ADR-19; RN-GEN-12 | Confirmar dirección de la dependencia antes de la primera liberación. Propuesta de Claude: contrato por API PHP pública de Syllabus + eventos, sin lecturas directas de tablas. |
| D-005 | 2026-11-27 | Decidida | Pruebas y ejemplos con datos ficticios pero curricularmente coherentes con las áreas de conocimiento. Caso piloto: Administración de Empresas + departamento de Ciencias Básicas. Los datos se marcan como ficticios y nunca se convierten en reglas. | P-03 | Reemplazar por datos reales a medida que lleguen (ver pendientes de información en el informe inicial). |
| D-006 | 2026-11-27 | Propuesta | Nombre del producto y del código: **Syllabus**; componente instalable `local_syllabus` (coincide con el repositorio y la carpeta local). Términos del dominio en español (carta descriptiva, insumos académicos). | P-01; ADR-16 | Confirmación final de Alejandro. |
| D-007 | 2026-11-27 | Decidida | Toda regla de negocio u operación se coteja con la normativa colombiana vigente de educación superior (leyes, decretos, resoluciones y guías del MEN). Una desalineación se reporta a Alejandro como alerta para que decida. | Todas | — |
| D-008 | 2026-11-27 | Decidida | Cada liberación se verifica en Moodle 4.5 y 5.3; lo que no funcione en 5.3 se registra en `docs/hoja-de-ruta-5.3.md`. | ADR-01 | Crear CI con matriz 4.5 + 5.3 en el esqueleto (fase 4). |
| D-009 | 2026-11-27 | Decidida | La batería oficial de Moodle para plugins (moodle-plugin-ci: phplint, phpcs, phpdoc, validate, savepoints, mustache, grunt, PHPUnit, Behat) debe pasar en verde en toda la matriz antes de cualquier merge a `main`. | ADR-01; restricciones de calidad | Activar la protección de rama de `main` en GitHub (Alejandro). |
| D-010 | 2026-11-27 | Decidida | El código numérico de 5 dígitos identifica la asignatura. Cursos con el mismo nombre pero distinta carta descriptiva, intención, créditos, objetivos o contenidos (por plan de estudios o momento histórico) tienen códigos distintos. Si es el mismo curso en créditos, objetivos y contenidos, tiene un único código en todos los planes donde aparezca (p. ej., Cálculo 1 en Negocios Internacionales, Ingeniería y Administración de Empresas): una sola identidad, un solo propietario, propósito y dedicación autorizada. | P-04, Q-01; RN-PLA-06, RN-PLA-07, RN-PLA-10, RN-PLA-19, RN-PLA-20, RN-CAR-01, RN-CAR-05, RN-CAR-32 | En los datos ficticios (D-005), Matemáticas básicas (10103 / 10401) y Gestión de proyectos (10106 / 10113) se unifican en un solo código cada una. |
| D-011 | 2026-11-27 | Decidida | No existen variantes de una misma asignatura: cualquier diferencia de creditaje, propósitos o carta descriptiva, aunque conserve el nombre, crea una asignatura nueva con carta descriptiva y código numérico propios. Si es de un área común, la gestión curricular corresponde al departamento académico, que atiende la solicitud del programa académico; el programa no la crea ni la edita. | P-04, Q-02; RN-PLA-10, RN-PLA-25, RN-CAR-04, RN-CAR-05; D-001 | Definir en fase 2 cómo el programa registra su solicitud al departamento y el vínculo de procedencia opcional con la asignatura original. |
| D-012 | 2026-11-27 | Decidida | Lo que el departamento académico define para las cartas descriptivas de sus asignaturas comunes es siempre lo oficial. La solicitud única de virtualización del departamento fija su revisión vigente y registra como contextos de uso los planes receptores que la incorporan. Los programas receptores no editan ni modifican nada de esas asignaturas, pero sí hacen seguimiento en lectura del estado y del porcentaje de avance de su virtualización (p. ej., al virtualizar un programa completo). Las necesidades de un programa se atienden con una nueva carta, un nuevo curso o una modificación del existente (nueva versión curricular), siempre gestionada por el departamento. | P-04, Q-03; D-001; RN-SOL-01, RN-SOL-02, RN-SOL-07, RN-SOL-12, RN-SOL-13, RN-PLA-21 a 23, RN-SEG-01, RN-SEG-19 | Redactar la RN nueva de seguimiento por el plan receptor (estado y porcentaje). Definir en fase 2 el aviso al receptor que tenga adoptada una revisión anterior. |
| D-013 | 2026-11-27 | Decidida | Si mientras se escriben los insumos de una carta se aprueba una nueva versión curricular que pasa a ser la vigente, los avances de desarrollo temático quedan ligados a la carta anterior y el ejercicio de insumos se rehace sobre la nueva carta. Nada cambia automáticamente. Syllabus ofrece un mecanismo para migrar a la nueva versión los desarrollos de las temáticas que coincidan, para que el profesor no pierda su trabajo; las temáticas nuevas o afectadas quedan marcadas para revisión. Una corrección formal (nueva revisión, misma letra) mantiene la entrega y el responsable académico confirma la correspondencia. | P-05, Q-13; RN-INS-02, RN-INS-39, RN-INS-47, RN-INS-48, RN-CAR-42, RN-SOL-02, RN-SOL-12 | Historia técnica en fase 2: asistente de migración de desarrollos temáticos por coincidencia entre versiones (bloque INS). Q-14 sigue abierta. |

## Preguntas abiertas del documento maestro

| ID | Tema | Estado | Nota |
| --- | --- | --- | --- |
| P-01 | Identificador instalable | Propuesta | Ver D-006. |
| P-02 | Autoridad formal y suplencias | Abierta | Bloquea Aprobaciones (EQU-16, APR-07). |
| P-03 | Catálogos oficiales | Abierta | Mitigada con D-005 mientras llegan datos reales. |
| P-04 | Adopción curricular e identidad compartida entre planes | Abierta | Crítica para el modelo de datos. El prototipo duplica Matemáticas básicas (10103 / 10401) y Gestión de proyectos (10106 / 10113). |
| P-05 | Vigencia y alertas | Abierta | Incluye qué pasa con una entrega en curso cuando se aprueba una nueva letra de carta. |
| P-06 | Excepciones | Abierta | |
| P-07 | Evaluación futura | Abierta | Pertenece a Virtualización. |
| P-08 | Solicitudes comunes | Parcial | Ver D-001. |
| P-09 | Alcance parcial | Abierta | Granularidad de "temáticas afectadas". |
| P-10 | FIFO | Abierta | Desempates, retiro y reinserción. |
| P-11 | Integración | Parcial | Ver D-003 y D-004. |
| P-12 | Permisos | Abierta | Ver D-002 para CREA. |
| P-13 | Datos | Abierta | Fase de diseño técnico. |
| P-14 | Rúbrica | Abierta | Descriptores institucionales pendientes. |
