# Hoja de ruta · Syllabus MVP

Actualizada: 30 nov 2026 (S9 fusionada, PR #50)

Este archivo es la fuente de verdad del avance hacia el MVP. El documento enlazado es su versión para leer y comentar; los dos se actualizan a la par al cerrar cada sesión (ver «Cómo se mantiene al día»).

## Resumen

El MVP se construye en **14 sesiones de trabajo en 7 días**, dos por día, y cada sesión termina con algo que se puede ver y probar en Moodle. Al final del día 7 queda un candidato a versión 0.9 que recorre el camino completo: crear la unidad, armar el equipo académico, registrar el plan de estudios, escribir y aprobar la carta descriptiva, preparar los insumos y enviar la solicitud a CREA con su seguimiento simulado.

- **Meta de producción:** Moodle 4.5 en enero de 2027 y funcionando en Moodle 5.3 en julio de 2027. Diciembre queda para el piloto con datos ficticios, ajustes y la revisión de la base de datos para producción.
- **Punto de partida:** esqueleto 0.1.0 en `main` (PR #24), en verde en 4.5 y 5.3; 133 historias, decisiones D-001 a D-069, diseño técnico (D-046) y maquetas de los 10 bloques aprobados.
- **Alcance del MVP:** las 118 historias «Debe», más la navegación por módulos (HU-GEN-11), que hace falta para entrar al plugin. Las otras 14 quedan fuera (ver abajo).
- **Prioridades en todas las sesiones:** estándares de Moodle, seguridad en cada operación y rendimiento (memoria y procesador).
- **Riesgo:** 14 sesiones en una semana pueden agotar el límite semanal del plan Pro. Solo 4 sesiones usan Opus, y Codex y Antigravity toman revisiones y pruebas manuales. Si se agota el límite, el plan se alarga a 9 o 10 días sin cambiar el orden.

## Cómo funciona cada sesión

Una sesión cabe en una ventana de 5 horas de Claude y termina cerrada. Si el tiempo no alcanza, se corta en el límite de una historia completa y lo que falta pasa al comienzo de la siguiente.

Una sesión está terminada cuando:

1. **Se puede ver:** funciona en el Moodle 4.5 local con los datos ficticios del caso piloto (Administración de Empresas y departamento de Ciencias Básicas, D-005).
2. **Pasa la batería oficial** de moodle-plugin-ci en 4.5 y 5.3 con PostgreSQL y MariaDB, incluidas las pruebas propias de cada historia y las negativas de permisos.
3. **Tiene revisión de calidad:** agente `control-calidad` y, como segunda opinión, Codex. La revisión de Codex empieza al cerrar S2 y cubre también S1; el ritmo de revisiones externas está en «Revisión externa».
4. **Alejandro aprueba la fusión** a `main`.
5. **Se actualiza esta hoja de ruta** (agente `seguimiento`), el documento enlazado y el traspaso para la sesión siguiente.

### Revisión externa (aprobada por Alejandro, 30 nov 2026)

Codex revisa código y QA, y Antigravity las interfaces. Las revisiones se agrupan para gastar menos:

| Revisor | Cuándo | Qué revisa |
| --- | --- | --- |
| Codex | Cada 2 sesiones (S7-S8, S9-S10, S11-S12, S13-S14) | Código nuevo, seguridad, concurrencia y calidad de las pruebas |
| Codex, revisión aislada | Antes de fusionar una sesión que toque permisos o seguridad | Solo el delta de esa sesión |
| Antigravity | Al cerrar cada bloque funcional: después de S8 (carta), después de S12 (insumos y solicitud a CREA) y en una pasada final antes de enero, en 4.5 y 5.3 | Recorrido de interfaces por rol frente a las maquetas y la guía de diseño |

1. La sesión que cierra el tramo deja la indicación lista en `/mnt/project-files/revisiones/`.
2. El coordinador avisa a Alejandro cuándo lanzar cada revisión.
3. El revisor entrega el informe por PR en `docs/revisiones/codex/` o `docs/revisiones/antigravity/`.
4. La sesión siguiente corrige los hallazgos al empezar y lleva a Alejandro las decisiones que surjan.

Cada sesión deja al día, para su propio módulo: strings en `lang/en` y `lang/es`, Privacy API, historial, eventos y notificaciones. Así no se acumula deuda para el final.

## Las 14 sesiones

Fechas tentativas desde el lunes 30 nov 2026. Historias sin el prefijo HU (PRO-01 = HU-PRO-01).

| Día | Sesión | Qué queda funcionando | Historias | Modelo y esfuerzo | Apoyo externo | Estado |
| --- | --- | --- | --- | --- | --- | --- |
| 1 · 30 nov | S1 · Cimientos de seguridad | Permiso efectivo en servidor (usuario, capability, asignación vigente, ámbito, acción, estado); historial inmutable; zona horaria de Bogotá; generador de datos ficticios del piloto | GEN-01, 02, 03, 04, 07; EQU-06, 08, 14 | Opus, alto | Codex: su revisión de seguridad se hace al cerrar S2 | Hecha |
| 1 · 30 nov | S2 · Catálogos y unidades | Catálogos institucionales; programas, departamentos y programas de educación continua con código atómico y registro calificado | PRO-01 a 08, 16 | Sonnet, medio | Codex: strings y formularios; al cerrar, revisión de seguridad de S1 y S2 con la indicación lista | Hecha |
| 2 · 1 dic | S3 · Equipo académico | Responsable, supervisores y colaboradores con plazos; suplencias, vacancia y «Mi trabajo»; base de notificaciones | EQU-01 a 04, 07, 09 a 12; GEN-06 (base) | Sonnet, alto | Codex: reglas de vigencia | Hecha (PR #34, 33ed183, 29 nov) |
| 2 · 1 dic | S4 · Inicio y programas | Entrada según el ámbito; lista y ficha de la unidad; referentes, RAP y correspondencias RAI-RAP | PRO-09 a 12; GEN-11 | Sonnet, medio | Antigravity: recorrido por roles | Hecha (PR #36, b1e21e5, 29 nov) |
| 3 · 2 dic | S5 · Planes y asignaturas | Plan en borrador con malla, asignaturas propias y comunes, 48 h por crédito, archivo de asignaturas | PLA-01, 02, 05, 06, 07, 09, 15, 16 | Sonnet, medio | Antigravity: contraste con la maqueta | Hecha (PR #40, f7c7a5f) |
| 3 · 2 dic | S6 · Aprobaciones | Bandeja; remitir, aprobar con acta PDF, devolver, retirar; cola en vacancia; control de concurrencia por huella; aprobación del plan | APR-01 a 07, 09 a 12; PLA-03, 04 | Opus, alto | Codex: concurrencia | Hecha (PR #41, 693e262, 29 nov) |
| 4 · 3 dic | S7 · Carta: edición | Editor de los 12 apartados, RAI/RAP por referencia, estructura temática, evaluación | CAR-01 a 06, 16, 17; EVA-01 a 03 | Sonnet, medio | Antigravity: editor por rol | Hecha |
| 4 · 3 dic | S8 · Carta: aprobación y revisiones | Validaciones, remisión, aprobación con acta, carta vigente, nueva revisión, vista consolidada, aviso a planes receptores | CAR-07 a 12, 15; EVA-04 a 06; PLA-11, 12 | Sonnet, alto | Codex: versionamiento | Hecha (PR #44, 2d03d1e, 30 nov) |
| 5 · 4 dic | S9 · Insumos: elaboración | Desarrollo temático, recursos, archivos protegidos (File API), remisión | INS-01 a 07, 14 | Sonnet, alto | Antigravity: archivos y permisos | Hecha (PR #50, 19bee35, 30 nov) |
| 5 · 4 dic | S10 · Insumos: revisión | Rúbrica de suficiencia, devolución, revisor disciplinar, nueva entrega, asistente de migración | INS-08 a 13, 15; EQU-05 | Sonnet, medio | Codex: pruebas repetitivas | Pendiente |
| 6 · 5 dic | S11 · Solicitud a CREA | Lista de chequeo por tipo, excepción manual, envío con reverificación, paquete académico fijado | SOL-01 a 04, 06 a 08 | Opus, alto | Codex: paquete | Pendiente |
| 6 · 5 dic | S12 · Recepción CREA y Virtualización | Admitir o devolver; entrega a Virtualización por API pública y eventos (contrato 1.2.0); lectura por ámbito; historial | SOL-09 a 12; GEN-08, 09; EQU-13; EVA-07 | Sonnet, alto | Codex: contrato | Pendiente |
| 7 · 6 dic | S13 · Seguimiento simulado | Estados rotulados «Simulado» o «No disponible», comunes en lectura, comparación de revisiones, observaciones, bloqueo por novedad | SEG-01 a 07, 10, 11; PLA-14 | Sonnet, medio | Antigravity: recorrido completo | Pendiente |
| 7 · 6 dic | S14 · Cierre del MVP | Recorrido Behat de punta a punta; privacidad completa; revisión de seguridad y rendimiento; verificación 5.3; versión 0.9 candidata | GEN-05, 10 y prueba integral | Opus, alto | Codex y Antigravity: revisión final | Pendiente |

Nota: S2 quedó «Hecha» al fusionarse el PR #31 (squash c8a039d, 29 nov 2026, aprobado por Alejandro).

Nota: S1 se adelantó y se cerró el 28 nov (PR #26, fusionado con la aprobación de Alejandro).

Estados posibles: Pendiente · En curso · Hecha · Aplazada.

## Cómo se comprueba cada sesión

| Sesión | Prueba de cierre en el Moodle local | Deja listo para |
| --- | --- | --- |
| S1 | Un colaborador con la asignación vencida intenta editar y se le impide; el intento queda en el historial | Todas |
| S2 | El gestor crea Administración de Empresas y Ciencias Básicas (ficticios) y cada uno recibe su código | S3, S4, S5 |
| S3 | Se asigna un colaborador con plazo; al vencer pierde el acceso y lo ve en «Mi trabajo» | S4 en adelante |
| S4 | Responsable, supervisor y colaborador ven solo lo suyo; el responsable aprueba un RAP | S5, S7 |
| S5 | Una asignatura de 3 créditos con 140 h se rechaza; con 144 h se acepta (D-021) | S6 |
| S6 | El plan se remite y se aprueba con acta PDF; dos aprobaciones simultáneas no se pisan | S8, S10 |
| S7 | El colaborador de cartas llena los 12 apartados de la carta 10106 | S8 |
| S8 | La carta se aprueba con acta, queda vigente y una nueva revisión no altera la anterior | S9 |
| S9 | Un archivo subido no se descarga sin permiso, ni con el enlace directo | S10 |
| S10 | La entrega se devuelve con observaciones y luego se aprueba con la rúbrica | S11 |
| S11 | Con la lista incompleta no se envía; completa, se envía y genera su paquete | S12 |
| S12 | Recepción CREA admite la solicitud y la entrega a Virtualización | S13 |
| S13 | Cada estado lleva «Simulado»; sin proveedor, «No disponible» | S14 |
| S14 | El recorrido completo pasa en 4.5 y 5.3 | Piloto de diciembre |

## Qué queda fuera del MVP

| Historia | Qué permite | Prioridad |
| --- | --- | --- |
| HU-PRO-13 | Asignar supervisores de forma masiva | Debería |
| HU-PRO-14 | Vincular la unidad con categorías Moodle | Podría |
| HU-PRO-15 | Alertar el vencimiento del registro calificado | Podría |
| HU-PLA-08 | Prerrequisitos y correquisitos | Debería |
| HU-PLA-10 | Solicitar al departamento una asignatura nueva | Debería |
| HU-PLA-13 | Carga masiva de asignaturas | Posterior (D-039) |
| HU-CAR-13 | Comparar revisiones de una carta | Debería |
| HU-CAR-14 | Duplicar una carta | Debería |
| HU-APR-08 | Aprobar varios registros a la vez | Debería |
| HU-SOL-05 | Solicitud agrupada | Debería |
| HU-SEG-08 | Adopción de un paquete actualizado | Debería |
| HU-SEG-09 | Vista por plan de cursos virtualizados | Debería |
| HU-SEG-12 | Aceptación académica de la entrega final | Posterior |
| HU-SEG-13 | Indicadores operativos de solicitudes | Podría |

También fuera, por decisiones ya tomadas: estados reales de CREA (simulados en el MVP, D-003), conexión con Apolo (R-05, D-067) y revisión de la base de datos para producción (`docs/diseno/notas-bd-produccion.md`, BD-01 a BD-10).

## Cómo se mantiene al día

1. **Fuente única:** este archivo. El documento enlazado arriba se actualiza con lo mismo.
2. **Agente `seguimiento`** (`.claude/agents/seguimiento.md`): al cerrar cada sesión verifica con evidencia (PR fusionado, batería en verde, criterios citados en las pruebas) y actualiza las tablas y la bitácora. No programa ni decide.
3. **Regla en `CLAUDE.md`:** cada sesión empieza leyendo este archivo y el último traspaso, y no se cierra sin pasar por el agente.
4. **Avance medible:** desde S1, cada prueba cita los criterios que cubre (PHPUnit: línea `Criterios: CA-PRO-01.1, CA-PRO-01.2` en el docblock del método; Behat: etiqueta `@hu_pro_01` en el escenario y los CA en su título). El agente cuenta cuántos de los 835 criterios tienen prueba.

## Bitácora de avance

Lo más reciente primero.

| Fecha | Qué se hizo | Qué quedó pendiente |
| --- | --- | --- |
| 30 nov 2026 | **S9 · Insumos: elaboración, «Hecha» (PR #50 fusionado, 19bee35, con aprobación de Alejandro; batería en verde en las cuatro combinaciones: 4.5 con PHP 8.1 y PostgreSQL, 4.5 con PHP 8.3 y MariaDB, 5.3 con PHP 8.3 y PostgreSQL, 5.3 con PHP 8.4 y MariaDB, cabeza 443119a, y check «test» en verde, que verifica el hallazgo 8 de Codex S7-S8; una combinación se relanzó por un 429 de GitHub al descargar dependencias, no por el código) (0.8.1, 2026113002).** Entregas completas o parciales solo sobre la revisión vigente, desarrollo por temática (`delivery_topic.php`, con `lockversion`), recursos (archivo o URL) y fuentes usadas o no pertinentes. Archivos protegidos por `pluginfile` (áreas `resource` y `topicdev`, itemid = recurso o temática de la entrega, ADR-007; descarga siempre forzada; en `topicdev` solo imágenes raster). Remitir y retirar con el motor de decisiones (adaptador `delivery`). Además en el PR: correcciones de Codex S7-S8 (H1 a H9); D-085 y D-086 aprobadas por Alejandro el 30 nov (la matriz oficial es la revisión aprobada del plan, la de trabajo va aparte; la exportación de privacidad no incluye el PDF del acta, a confirmar con jurídica, A10); correcciones de `control-calidad` (XSS por archivos del editor; `viewall` sin descarga de archivos de entregas; devolver entrega cerrado hasta S10 incluso por URL); nota 13 de `docs/diseno/capabilities.md` al día. Local en 4.5: PHPUnit 412 pruebas en verde, Behat sin JS 42 escenarios en verde, phpcs limpio. Prueba de cierre: `tests/behat/inputs.feature` (@cierre) y `test_file_download` (un archivo no se descarga sin permiso ni con el enlace directo). Criterios del alcance de S9 con prueba: 38 de 58; total 431 de 835 | Antes de 0.9 (D-086 d): la fotografía de la carta aprobada que fija código, nombre, créditos, horas, tipo de curso, modalidad y requisitos. Pasa a S10: aprobación de la entrega con rúbrica (D-027), devolver con botón y causa principal (HU-INS-09), asistente de migración (CA-INS-07.5). Sin prueba propia en el alcance de S9 (diferidos, a petición de `control-calidad`): CA-INS-02.1 a 02.5; 03.1, 03.5 y 03.6; 04.3, 04.4 y 04.6; 05.5 y 05.6 (la Privacy API no exporta los binarios de `topicdev` ni `resource`); 06.6; 14.3, 14.4, 14.6 y 14.7. Sin escenario Behat para HU-INS-01, 04 y 07. El filtro del hallazgo 3 de Codex (`syllabus.php`) sin prueba automática. Menores abiertos: guardado de recursos y fuentes sin control de versión, señalamiento de fuentes no pertinentes en la vista del responsable (CA-INS-04.8), consulta por fila en `deliveries.php`, historial de la carta cortado en 100 sin paginar. Revisión externa: Codex revisa S9 junto con S10; Antigravity revisa después de S12, y su informe de S8 aún no ha llegado. Conteo por búsqueda del código en `tests/`; los casos sin cita pueden estar cubiertos sin etiqueta. Cambios de otras sesiones en el conteo: GEN 24 a 25 y APR 51 a 52. Sigue S10 |
| 30 nov 2026 | **S8 · Carta: aprobación y revisiones, «Hecha» (PR #44 fusionado, 2d03d1e, con aprobación de Alejandro; batería en verde en las cuatro combinaciones: 4.5 con PHP 8.1 y PostgreSQL, 4.5 con PHP 8.3 y MariaDB, 5.3 con PHP 8.3 y PostgreSQL, 5.3 con PHP 8.4 y MariaDB) (0.8.0, 2026113001).** Adaptador `sylrev` del motor de decisiones (remitir, retirar, devolver y aprobar con acta y acuse de advertencias), carta vigente, nueva revisión y reclasificación (`open_revision`, `reclassify`), corrección formal e historial de decisiones en `syllabus.php`. Resumen de alineación y cobertura estrategia-RAP derivada (`classes/local/syllabus/alignment.php`, HU-CAR-15, EVA-04 a 06) y estrategias en la página de aprobación. Aviso N5 de nueva revisión vigente a los planes receptores y adopción explícita (HU-PLA-12, `participation_service::adopt`, `revision_notifier`). Contribución a los RAP del plan receptor con la página `contribution.php` y la matriz de articulación en `plan.php` (HU-PLA-11, `contribution_service`). Además en el PR: correcciones de la revisión de seguridad de Codex S5-S7 (D-082); D-083 (el administrador del sitio lee todo, capability `local/syllabus:viewall`, registro `admin_view`); ahorro de minutos de CI en el workflow (documentado en `docs/calidad/bateria-pruebas.md`); hallazgos de la revisión de interfaces de Antigravity S1-S7 (D-084, aprobada) y el protocolo de revisión externa de esta hoja. Local en 4.5: PHPUnit 395 pruebas en verde, phpcs y moodlecheck limpios. En CI el Behat de 5.3 falló una vez por la clase obsoleta `sr-only` y se corrigió con `bootstrap::visually_hidden()`. Criterios del alcance de S8 con prueba: 55 de 83; total 391 de 835 | Nada bloquea. Sin escenario Behat propio: la página `contribution.php`. Sin prueba en el alcance de S8: CAR-07.3 y 07.6; CAR-08.4 y 08.6; CAR-09.3 y 09.4; CAR-10.3, 10.4, 10.6, 10.7, 10.9, 10.11 y 10.12; CAR-11.4 a 11.6; CAR-12.4; CAR-15.1, 15.3 y 15.4 (la lectura desde el plan receptor, 15.3, sin prueba); EVA-04.6; EVA-05.4 y 05.5 (lectura desde el plan receptor); EVA-06.2 a 06.5; PLA-12.3. Conteo por búsqueda del código en `tests/` y en las historias; los casos sin cita pueden estar cubiertos sin etiqueta y conviene revisarlos. Sigue la revisión de Codex de S7 y S8 y la de Antigravity del flujo de la carta (después de S8, según el protocolo), y luego S9 |
| 29 nov 2026 | **S7 · Carta: edición, «Hecha» (PR #42 fusionado, c36f83f, con aprobación de Alejandro; batería en verde en 4.5 y 5.3, cabeza d046e2c) (0.7.0, 2026112910).** Servicios `syllabus\syllabus_service` (crear la carta desde cero en 10106A r1, guardar cada apartado con lista blanca de campos), `syllabus\item_service` (objetivos con tipo esencial o transversal y nivel de Bloom elegido, competencias con tipología de catálogo, selección de RAI verificados y RAP aprobados por referencia a su revisión, árbol temático con profundidad máxima 6 y sin ciclos, estrategias de evaluación del catálogo vinculadas a objetivos y temáticas, sin RAP ni porcentajes, y bibliografía básica o complementaria asociada a temáticas con capítulos, páginas y apartados) y `syllabus\validator` (bloqueantes, advertencias y recomendaciones según QN-CAR-1). Páginas de los 12 apartados en sus cuatro grupos (`syllabus.php`, `syllabus_section.php`, `syllabus_item.php`, `syllabus_source.php`, `syllabus_action.php`), enlace «Carta» en Asignaturas y en Mi trabajo, evento `syllabus_revision_created`, catálogo nuevo de tipologías de competencia y catálogo de estrategias con código estable. Acción nueva `syllabus_create`; crear, editar y remitir exigen autoridad (D-078); el gestor curricular lee la carta (matriz de HU-CAR-16). Esquema: `syllabus_rev.nospecialcond` y localizadores de `syllabus_rel`. Local en 4.5 (PostgreSQL 16, PHP 8.3): PHPUnit 371 pruebas, Behat 43 escenarios con Chrome, incluido el de cierre, phpcs sin avisos. Prueba de cierre: `syllabus.feature` (el colaborador de cartas llena los apartados de 10106 y la validación queda limpia). Criterios del alcance de S7 con prueba: 66 de 75; total 340 de 835 | Nada de S7 bloquea; sigue la revisión de Codex de S5 a S7 y luego S8. Sin prueba en S7 (de otras sesiones): CA-CAR-02.4, 17.4 y 17.5 (fotografía al aprobar, historial con diferencias y evento de aprobación, S8), 02.5 (lectura desde el plan receptor, S8), 03.9, 03.10 y 03.12 (revisiones nuevas y correcciones formales, S8), 06.3 (paquete académico, S11-S12) y 17.6 (privacidad del autor de una revisión aprobada, S8). Interpretaciones de S7 en D-080, propuesta para confirmar con Alejandro. Las tres preguntas abiertas de S6 no bloquean S7 |
| 29 nov 2026 | **S6 · Aprobaciones, «Hecha» (PR #41 fusionado, 693e262, con aprobación de Alejandro; batería en verde en 4.5 y 5.3) (0.6.0, 2026112909).** Motor común de decisiones (`workflow\decision_service` con adaptador por tipo, ADR-005): remitir con huella SHA-256 canónica (`hasher`), retirar con motivo, devolver con observaciones y aprobar con acta en PDF (extensión, MIME y firma `%PDF-`; no se revisa el contenido, D-016), acuse de cada advertencia (D-025), autoaprobación confirmada y marcada (RN-APR-03), autoridad evaluada en el instante bajo bloqueo y transacción, rechazo por huella o versión vista distinta (HU-APR-10). Primer adaptador: revisión del plan (`plan_revision_target`): exige acta y 48 h por crédito en las asignaturas propias, deja la anterior «sustituida» y reinicia la verificación. Bandeja (`approvals.php`), página de decisión (`decision.php`), historial de decisiones con descarga del acta por `pluginfile` solo para quien lee el plan (CA-PLA-16.4), verificación institucional del gestor curricular (HU-PLA-04), eventos `plan_revision_*` y `approval_with_warnings`, notificaciones N1 a N4. Mientras una revisión está pendiente, el plan no cambia. Local en 4.5 (PostgreSQL 16, PHP 8.3): PHPUnit 303 pruebas, Behat 40 escenarios con Chrome, incluido el de cierre, phpcs sin avisos. Prueba de cierre: `approvals.feature` (remitir, aprobar con acta PDF y una segunda aprobación simultánea rechazada). Criterios del alcance de S6 con prueba: 63 de 69; total 266 de 835. Batería en verde en las cuatro combinaciones (4.5 con PHP 8.1 y PostgreSQL, 4.5 con PHP 8.3 y MariaDB, 5.3 con PHP 8.3 y PostgreSQL, 5.3 con PHP 8.4 y MariaDB; cabeza 6dcc0be) | Nada de S6 bloquea la fusión; sigue S7. Sin prueba en S6 (de otras sesiones): CA-APR-03.5 (Recepción CREA, S11-S12), 04.1, 04.2 y 09.2 (cartas, S8), 07.4 (otro colaborador, S8 y S10) y CA-PLA-03.7 (aprobación agrupada, HU-APR-08, fuera del MVP). Por confirmar con Alejandro: N2 lleva también el resultado «aprobado» al autor (CA-APR-12.1) sin un proveedor nuevo; `plan_approve` admite el programa de educación continua (Q-54 d). Correcciones de la revisión de `control-calidad` (0.6.0, 2026112909): con una revisión pendiente tampoco cambian la clasificación del plan ni los créditos y horas de sus asignaturas; un plan en transición o histórico no se aprueba (D-020); la bandeja exige el permiso efectivo de lectura y registra la denegación de quien no es responsable (CA-APR-01.4); tras un conflicto la página se recarga con la huella nueva; un fallo de notificación no deshace ni oculta la decisión. En 5.3: clase `me-2` según la rama (`bootstrap::margin_end`) y método de prueba renombrado (PHPUnit 11 declara `status()` final). Por confirmar con Alejandro: si los créditos y horas de una asignatura de un plan ya aprobado, sin carta aprobada, deben quedar fijos (hoy solo los fija la carta aprobada, D-011). Rendimiento de `check()`, `visible_units` e `is_item_in_use`: la bandeja hace una verificación por unidad; el resto pasa a S14 |
| 29 nov 2026 | **S5 · Planes y asignaturas, «Hecha» (PR #40 fusionado, f7c7a5f, con aprobación de Alejandro; batería en verde en 4.5 y 5.3) (0.5.0, 2026112907).** Asignaturas (`subject_service`, validador de 48 h por crédito en `dedication`), planes en borrador con malla y participación de asignaturas propias y comunes (`plan_service`, `participation_service`) y sus páginas y formularios. Local en 4.5 (PostgreSQL 16, PHP 8.3): PHPUnit 277 pruebas, Behat 38 escenarios, phpcs sin avisos. Prueba de cierre: escenario `plans.feature` (140 h rechazadas, 144 h aceptadas, código 10107). Criterios de S5 con prueba, 51 de 56: PLA-01 7/7, 02 5/6, 05 11/11, 06 8/10, 07 6/6, 09 4/5, 15 5/5, 16 5/6; total 201 de 835 | CI de 4.5 y 5.3 del PR de S5 en curso y aprobación de Alejandro. Sin prueba: PLA-02.6 y 06.9 (revisión explícita de código, para `control-calidad` en el PR), 06.7 (modalidad, Q-58, y desglose en la carta, S7), 09.2 (carta en solo lectura, S7) y 16.4 (PDF de aprobación, S6). El desglose sincrónico/asincrónico se guarda en la revisión de la carta (S7); en S5 solo existe el validador. La aprobación del plan (`plan_approve`) es de S6 y las pruebas la simulan por BD. CA-PRO-05.3 queda cubierto: el programa archivado no admite planes, participaciones ni asignaturas y sus planes siguen en lectura |
| 29 nov 2026 | **S4 · Inicio y programas, fusionada (PR #36, b1e21e5; D-077 aprobada, A4 resuelta) (0.4.0, 2026112905).** Primero se cubrieron los 15 criterios de S3 que no tenían prueba (`team_criteria_test`). Después: referentes del programa como revisiones (`referent_service`, tabla nueva `referent_rev`), RAP con aprobación citando el documento curricular y nuevas revisiones, correspondencias RAI-RAP con la revisión exacta y la marca «RAI con revisión posterior» (`rap_service`), y la entrada por ámbito (`landing_resolver`: Programas solo para el gestor curricular o con dos o más unidades; con una sola se entra a su contexto; colaboradores por su asignación). El colaborador de insumos lee de la carta solo revisiones vigentes o históricas, y el historial del suplente guarda a quién sustituye. Local en 4.5 (PostgreSQL 16, PHP 8.3): PHPUnit 221 pruebas, Behat 33 escenarios, phpcs sin avisos. Prueba de cierre: escenario Behat «Closing test of S4» (cada rol ve solo lo suyo y el responsable aprueba un RAP) y `test_lead_registers_and_approves`. Criterios de S4 con prueba: PRO-09 a 12 (19 de 19) y GEN-11 (4 de 4); total 150 de 835 | CI de 4.5 y 5.3 aún sin resultado al escribir esto. Pendiente de Alejandro: aprobar D-077 y decidir la alerta normativa A4 (órgano colegiado para aprobar RAP). Sin prueba: EQU-05.1 a 05.3 (revisores, S10), EQU-08.3 y 08.4, EQU-13.1 a 13.5 (S12); PRO-02.2, 02.4, 05.3, 07.6, 16.4 y 16.5 y las historias PRO-13 a 15 fuera del MVP |
| 29 nov 2026 | **S3 · Equipo académico, fusionada (PR #34, 33ed183) (0.3.0, 2026112904).** Servicio `assignment_service` (responsable, suplente, decanatura, supervisores y colaboradores con fechas; ampliar, acortar y retirar con historial; vacancia con alerta), eventos `assignment_*`, aviso N9 con `db/messages.php`, tarea diaria de recordatorios (7 y 1 días, sin duplicados) y las páginas Equipo académico, Asignar, Ampliar o retirar y Mi trabajo. Acción nueva `team_view`; las dos acciones de gestión solo en unidades activas. Local en 4.5 (PostgreSQL 16, PHP 8.3): PHPUnit 183 pruebas y 1566 aserciones, Behat 24 escenarios y 278 pasos, phpcs sin avisos. D-076 aprobada por Alejandro el 29 nov. Prueba de cierre: `test_closing_collaborator_with_deadline` y escenario Behat de «Mi trabajo» | CI verde en las 4 combinaciones (verificado en el PR). Alejandro aprobó la fusión el 29 nov y decidió cubrir al inicio de S4 los 15 criterios sin prueba. Criterios sin prueba de las historias de S3: EQU-03 (03.1, 03.3), EQU-04 (04.2, 04.4, 04.5), EQU-07 (07.2 a 07.4), EQU-09 (09.4, 09.7), EQU-10 (10.2, 10.4), EQU-11 (11.4), EQU-12 (12.2, 12.3). Después: avisos N1 a N8 y N10, EQU-13; revisores en S10 |
| 29 nov 2026 | **S2 · correcciones de la revisión de seguridad de Codex (0.2.1, 2026112903), PR #32, fusionado.** Seis hallazgos mayores y dos menores, ninguno de control de acceso. Corregidos: bloqueo común de escrituras de unidades y catálogos, referencias archivadas solo donde ya estaban, límite de 20 ofertas, denegaciones uniformes para ids inexistentes, híbrida con componente virtual (D-074) y registros migrados «sin dato» (D-075). Detalle en `docs/revisiones/codex/respuesta-seguridad-s1-s2.md`. Local en 4.5: PHPUnit 158 pruebas y 1368 aserciones, Behat 18 escenarios y 198 pasos, phpcs y PHPDoc sin avisos, actualización real a 2026112903 correcta. Fusionado el 29 nov con la aprobación de Alejandro (squash d882908) | — |
| 29 nov 2026 | **S2 · Catálogos y unidades, «Hecha» (PR #31 fusionado, squash c8a039d, aprobado por Alejandro).** Versión 0.2.0 (2026112902), 37 tablas, cabeza 5a537a9. La batería completa pasó en las cuatro combinaciones ([corrida 46213314044](https://github.com/tictologo/moodle-local_syllabus/actions/runs/46213314044)): 4.5 (PHP 8.1 con PostgreSQL y PHP 8.3 con MariaDB) y 5.3 (PHP 8.3 con PostgreSQL y PHP 8.4 con MariaDB). Local (Moodle 4.5.16, PHP 8.3, PostgreSQL 16): 150 pruebas PHPUnit con 1354 aserciones y 18 escenarios Behat con 198 pasos; phpcs y PHPDoc sin avisos; la actualización real de 0.1.1 a 0.2.0 queda sin diferencias de esquema. Criterios PRO con prueba: 49 de 86 (revisados en `tests/`). Sin prueba o parcial: CA-PRO-02.2, 02.4, 05.3 (una unidad archivada debe bloquear planes, asignaturas y solicitudes: llega con esos módulos), 07.6, 16.4 y 16.5; CA-PRO-16.3 solo tiene prueba Behat. Total del proyecto: 79 de 835 | D-072 y D-073 aprobadas por Alejandro el 29 nov (A11 resuelta; A12 sin cambios en las listas). A13 y A14 resueltas el 29 nov: los campos de vigencia y los tres estados se mantienen (`docs/requisitos/cotejo-normativo-fase2.md`). Revisión de seguridad de Codex sobre S1 y S2: indicación lista en `docs/revisiones/codex/indicacion-revision-seguridad-s1-s2.md`. Pendientes técnicos de la revisión de calidad: rendimiento de `visible_units` e `is_item_in_use` (S6); decidir si la sede administrativa se distingue de otros lugares del catálogo; historial de denegaciones visible al responsable (ADR-010); complejidad de phpmd en `unit_service::validate` |
| 29 nov 2026 | Codex revisó S1 (dos hallazgos mayores y dos menores). Se corrigen en la versión 0.1.3: se retira el permiso de catálogos que el rol de gestor heredó en instalaciones anteriores; la exportación de privacidad ya no revela datos de registros ajenos; también quedan registrados los intentos sobre registros inexistentes, y cada acción solo acepta su tipo de registro | Aprobación de Alejandro del PR de correcciones. D-071 y el aviso sobre concesiones deliberadas, aprobados por Alejandro el 29 nov |
| 29 nov 2026 | Alejandro decidió que los catálogos los gestiona el administrador de la plataforma (D-070): el rol de gestor ya no los administra por defecto. La revisión de seguridad de Codex pasa al cierre de S2 y cubre S1 y S2 | S2 cierra entregando la indicación para Codex (borrador en `docs/revisiones/codex/`) |
| 28 nov 2026 | Alejandro aprobó y se fusionó el PR #26: S1 queda «Hecha» | Empezar S2 · Catálogos y unidades |
| 28 nov 2026 | **S1 · Cimientos de seguridad, lista para fusión (PR #26).** Funciona el permiso efectivo en servidor, el historial inmutable, la zona horaria de Bogotá y el generador de datos ficticios. La batería completa pasó en el commit bdd0942: 4.5 (PHP 8.1 con PostgreSQL y PHP 8.3 con MariaDB) y 5.3 (PHP 8.3 con PostgreSQL y PHP 8.4 con MariaDB), con 79 pruebas PHPUnit y 7 escenarios Behat. Prueba de cierre: `test_closing_expired_collaborator_is_denied_and_recorded` (tests/local/access/permission_service_test.php) muestra que un colaborador con la asignación vencida no puede editar y el intento queda en el historial (CA-EQU-08.1, CA-GEN-01.4). Criterios con prueba: 30 de 835; del alcance de S1 (47 criterios) quedan 17 sin prueba: GEN-01.9 y .10; GEN-02.1, .2, .3, .5 y .6; GEN-03.1, .4 y .5; GEN-04.1, .2 y .4; GEN-07.3 y .6; EQU-08.3 y .4. | Fusión del PR #26 por Alejandro. Pasan a otras sesiones: acciones de consulta (ver planes, solicitudes, asignaturas, cartas) antes de S4 y S5; decisión de Alejandro sobre si el rol de gestor de Moodle (arquetipo manager) debe traer por defecto la capacidad de administrar catálogos (el §4 de capabilities dice «—»); rendimiento de la verificación de permisos (2 a 4 consultas por verificación; verificar varias a la vez o guardar el resultado por petición, en S6); segunda revisión de seguridad por Codex (aún no hecha); decidir en qué sesión se cubren los 17 criterios restantes. |
| 28 nov 2026 | Alejandro aprobó el plan de 14 sesiones, la hoja de ruta y el agente `seguimiento` (PR #25) | Empezar S1 · Cimientos de seguridad |
| 28 nov 2026 | Esqueleto 0.1.0 fusionado, en verde en 4.5 y 5.3 (PR #24) | — |
| 28 nov 2026 | Diseño técnico (D-046), maquetas de 10 bloques y decisiones D-001 a D-069 aprobados | — |

## Qué hereda S3 de S2

- Unidades, catálogos y ofertas ya existen (versión 0.2.0, 37 tablas); S3 construye el equipo académico sobre ellas.
- La unidad archivada debe bloquear planes, asignaturas y solicitudes (CA-PRO-05.3): se cubre cuando lleguen esos módulos.
- Sin prueba aún: CA-PRO-02.2, 02.4, 07.6, 16.4 y 16.5; decidir en qué sesión se cierran.
- Aprobadas por Alejandro el 29 nov: D-072 (el gestor curricular asigna el código manual) y D-073 (solo la virtual sin lugar físico; la modalidad a distancia exige sede física, los centros de atención tutorial; A11 resuelta). A12: tipos de programa y modalidades se mantienen y el catálogo se ajusta tras validar los datos. A13 y A14: se mantienen los campos de vigencia y los tres estados (decisión de Alejandro, 29 nov). Sin decisiones pendientes de S2. La revisión de Codex de S1 y S2 (en curso) precede a S3.
- Rendimiento de `visible_units` e `is_item_in_use` se revisa en S6.

## Avance por criterios

| Bloque | Criterios | Con prueba |
| --- | --- | --- |
| GEN | 71 | 25 |
| PRO | 86 | 69 |
| EQU | 68 | 58 |
| PLA | 107 | 77 |
| CAR | 122 | 84 |
| EVA | 38 | 28 |
| INS | 107 | 38 |
| APR | 63 | 52 |
| SOL | 102 | 0 |
| SEG | 71 | 0 |
| **Total** | **835** | **431** |
