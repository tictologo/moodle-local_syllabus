# Revisión de código y seguridad de S7–S8

- **Fecha** — 2026-11-30 (America/Bogota).
- **Herramienta** — Codex.
- **Tarea** — Revisar el delta `c36f83f..d3a4217`, excluyendo `docs` y `LICENSE`, y comprobar H1, H2 y H3 del informe de S5–S7. S7 sirve como línea base. [Comparación](https://github.com/tictologo/moodle-local_syllabus/compare/c36f83f...d3a4217)
- **Archivos y referencias** — Adaptador de carta, motor de decisiones, servicios y páginas de revisiones, alineación, adopción, contribuciones, permisos, privacidad, interfaz, script piloto y workflow. Se contrastaron la matriz, ADR-003, ADR-005, amenazas y las decisiones e historias del encargo.

**Resultado** — Seis hallazgos mayores y tres menores. H1 y H2 quedan corregidos en los recorridos indicados. H3 tiene una corrección parcial. La revisión fue estática. No se identificó una nueva **ALERTA NORMATIVA**. Sigue abierta la consulta a jurídica de D-083 sobre datos personales.

## Hallazgos

### 1. Mayor — Una carta pendiente puede decidirse después de archivarse su unidad o asignatura

`classes/local/workflow/syllabus_revision_target.php:115–122`, `classes/local/access/target.php:214–225`, `classes/local/access/policy.php:297–300`. El objetivo conserva `pending` tras el archivo. Las acciones nuevas de decisión ejecutables en S8 aceptan ese estado. Si se archiva una unidad con una carta pendiente y el responsable conserva su asignación, el flujo aún permite aprobar, devolver o retirar la revisión. Aprobar cambia la vigente de una unidad que debía quedar de solo lectura. El bloqueo global serializa ambas operaciones, pero el resultado de la autorización sigue siendo incorrecto.

**Recomendación.** Separar el estado curricular del estado de escritura de la unidad y la asignatura. Exigir que ambas estén activas en las acciones de mutación del adaptador. Conservar las lecturas permitidas de cartas vigentes e históricas y cubrir las tres transiciones con negativas de servicio.

### 2. Mayor — El retiro de una carta pendiente no comprueba la autoría ni la suplencia del principal

`classes/local/workflow/syllabus_revision_target.php:115–122`, `classes/local/access/policy.php:298–300`, `classes/local/workflow/decision_service.php:120–126`. CA-CAR-08.3 describe el retiro por su autor con asignación vigente. La política admite a cualquier colaborador vigente de la asignatura y al principal desplazado, porque `SYLLABUS_WITHDRAW` carece de `authority`. El motor solo comprueba estado y motivo en ese flujo. En una carta compartida entre colaboradores, una persona distinta de quien remitió puede sacar la revisión de la cola.

**Recomendación.** Resolver dentro del bloqueo quién hizo la última remisión, aplicar la regla de autoridad y documentar quién puede retirar en representación del autor. Añadir negativas para otro colaborador y para el principal en suplencia.

### 3. Mayor — El historial de una carta muestra decisiones de revisiones que el lector no puede consultar

`syllabus.php:95,182–230`, `classes/local/access/policy.php:289–293`. La página autoriza la revisión abierta y después carga las decisiones de todas las revisiones de esa carta. Un colaborador de insumos puede leer la revisión vigente o histórica. Su historial puede incluir el motivo de devolución y la identidad de quien decidió sobre una revisión de trabajo, cuyo acceso directo se le deniega. La tabla también realiza una consulta por revisión y otra búsqueda de archivo por decisión, incluso si el usuario solo abrió un apartado de contenido.

**Recomendación.** Aplicar `SYLLABUS_VIEW` a cada revisión incluida antes de recuperar decisiones o metadatos de actas. Paginar el historial, cargar las decisiones y los metadatos por lotes y conservar `admin_view` para las lecturas excepcionales. Probar una carta vigente junto con una revisión de trabajo devuelta y un lector de insumos.

### 4. Mayor — El guardado de contribuciones puede aplicar solo parte del formulario

`contribution.php:79–93`, `classes/local/plan/contribution_service.php:59–105,116–153`. Cada objetivo modificado se guarda en una transacción y con una adquisición distinta del bloqueo. Si falla la validación de un objetivo posterior, quedan aplicados los primeros cambios. Una confirmación concurrente también puede registrar como confirmadas solo las primeras filas del envío. Es el mismo tipo de fallo de integridad que corrigió H2 para el editor de componentes.

**Recomendación.** Guardar todas las relaciones modificadas mediante una operación de servicio con un bloqueo y una transacción. Validar la revisión adoptada y todos los destinos antes de escribir. Comprobar que la confirmación sigue correspondiendo al conjunto de relaciones revisado.

### 5. Mayor — La articulación y los avisos incluyen participaciones que quedaron solo en una revisión anterior del plan

`classes/local/plan/participation_service.php:155–184,211–218,274–287`, `classes/local/plan/contribution_service.php:256–297`, `classes/local/notification/revision_notifier.php:58–76`. El retiro conserva la participación si una revisión anterior del plan aún la referencia. La matriz y N5 consultan por participación estable, sin verificar su pertenencia a la estructura aplicable. Al aprobar un plan que ya no incluye una asignatura, la matriz puede seguir contando su contribución y N5 puede seguir notificando al plan. Los servicios de adopción y relación también aceptan esa participación conservada.

**Recomendación.** Definir la revisión del plan aplicable a cada operación. Usar sus entradas para verificar la pertenencia en adopción, contribución, matriz y avisos. Preservar los vínculos históricos en sus revisiones y probar el retiro seguido de aprobación del plan nuevo.

### 6. Mayor — El piloto puede crear cuentas de acceso en un sitio real

`cli/seed_pilot.php:28–58`, `tests/generator/lib.php:344–357,420–427`. `CLI_SCRIPT`, el mensaje de ayuda y `--confirm` requieren intención de ejecutar el script, pero no comprueban que el sitio sea de pruebas. Si un operador confirma por error en otra instalación sin datos coincidentes, el script crea cuentas con permisos institucionales y asigna a todas la misma contraseña predecible por defecto. También imprime la contraseña elegida.

**Recomendación.** Exigir una habilitación explícita en configuración local del entorno de pruebas y una confirmación que identifique el sitio. Usar credenciales únicas sin valor fijo ni impresión en logs. Probar que una configuración normal rechaza el comando antes de crear datos.

### 7. Menor — H3 normaliza solo una parte de las denegaciones

`classes/output/page.php:142–158`, `classes/local/syllabus/item_service.php:317–342`, `classes/local/plan/contribution_service.php:205–216,283–290`. `require_component()` normaliza la ausencia y `REASON_SCOPE`. Otros motivos previos a la resolución de ámbito, como la falta de capability, pueden llegar al control habitual y dejar evidencia atribuida a la revisión real. La prueba existente comprueba el caso de ámbito con un actor que posee la capability. En `save()` la transacción exterior también abarca la autorización final, por lo que una denegación durante esa llamada se revierte con el guardado. Los nuevos cargadores de participaciones aplican un patrón desigual para ausencia y falta de ámbito.

**Recomendación.** Centralizar la normalización de IDs ausentes y fuera del ámbito en el cargador. Resolver y autorizar dentro del bloqueo y antes de la transacción que escribe los cambios. Probar un actor sin capability, relaciones con un origen distinto y una denegación de servicio con verificación del historial persistido.

### 8. Menor — El check requerido puede aceptar una matriz reducida

`.github/workflows/moodle-plugin-ci.yml:45–60,191–210`. El workflow publica `test` con éxito si termina la batería, incluso cuando el borrador ejecutó una sola combinación. `ready_for_review` dispara la matriz completa, pero el check final reutiliza nombre y SHA. El workflow, por sí solo, no garantiza que el resultado verde en ese SHA corresponda a las cuatro combinaciones al habilitar la fusión. Además, la mera ausencia de `version.php` se considera una omisión válida incluso en un PR con cambios de código.

**Recomendación.** Separar el check informativo de borrador del check obligatorio de fusión. Para un PR de código, hacer que el segundo exija las cuatro combinaciones y falle si falta `version.php`. Mantener la omisión documental explícita. Verificar la transición de borrador a listo sin un nuevo commit contra las reglas efectivas de la rama.

### 9. Menor — Las lecturas nuevas repiten consultas por fila y por relación

`plan.php:170–174`, `classes/local/syllabus/alignment.php:57–82,105–130`. La malla consulta la revisión vigente dentro del bucle a pesar de haber cargado antes los punteros. La alineación consulta los nombres de estrategias por fila, y en `compute()` repite esa consulta dos veces por relación estrategia–objetivo. Al crecer la carta, la aprobación y el resumen pierden capacidad de respuesta. Son rutas distintas del pendiente conocido de historial de planes. `contribution_service::matrix()` ya usa una consulta conjunta.

**Recomendación.** Cargar etiquetas e identificadores de catálogo en lotes, reutilizar los mapas y agregar una aserción de presupuesto de consultas en una carta con varias estrategias y enlaces.

## Verificación de H1, H2 y H3

- **H1, corregido.** `PLAN_VIEW` excluye los roles de D-082 y la descarga del acta aplica el permiso del plan. `test_collaborators_and_deanery_do_not_read_plans` comprueba denegación de lectura y descarga para los tres roles y conserva el caso positivo de supervisor. D-083 añade por separado la lectura global auditada.
- **H2, corregido para el formulario de componentes.** `item_service::save()` usa un bloqueo y una transacción exterior con rollback. El test de guardado comprueba la reversión de un fallo de validación. La serialización frente a otro escritor se deduce del bloqueo común. El formulario nuevo de contribuciones tiene un problema separado, descrito en el hallazgo 4.
- **H3, parcial.** La prueba de `require_component()` compara el mensaje y el rastro `notfound` sin entidad ni unidad en el caso de ámbito. Quedan los caminos descritos en el hallazgo 7.

## Controles y límites de la evidencia

- D-083 usa una lista explícita de acciones de lectura. No se identificó una escritura habilitada por `viewall`. `require_access()` registra `admin_view` con actor y alcance cuando usa esta capacidad. Una concesión explícita a otro rol da la misma lectura auditada. D-070 conserva su excepción para catálogos. Las escrituras examinadas revalidan autorización en el servicio.
- Remisión y aprobación comprueban los bloqueantes. La aprobación exige el PDF, acuses y confirmación formal cuando aplica. El motor contrasta estado, huella y versión bajo el bloqueo común, y cambia la vigente, la histórica y el puntero dentro de una sola transacción. N5 se ejecuta después del commit y no vuelve a adquirir el bloqueo. La apertura y la reclasificación también toman el bloqueo común. La copia conserva claves lógicas y los insumos permanecen ligados a su revisión. Se revisaron el paso Z → AA y el límite ZZ.
- Pendiente de cerrar CA-CAR-17.3 en la fotografía aprobada. La huella incluye créditos y horas, pero la identificación visible sigue resolviendo datos vivos de la asignatura y los referentes en `syllabus_service.php:613–662,701–719`. Conviene acordar qué campos forman la fotografía y la comparación histórica de CA-CAR-17.4. El proveedor ya conserva `decision.actorid`, `syllabus_rev.usermodified`, `contribution.confirmedby` y el historial. La prueba CA-CAR-17.6 se centra en conservación tras el borrado. El proveedor exporta filas sin adjuntar el binario del acta, cuyo tratamiento en privacidad requiere una decisión explícita.
- La validación de IDs de RAP y de la revisión adoptable usa datos del servidor. `carry()` se ejecuta en la transacción de adopción y conserva por clave lógica las relaciones confirmadas como propuestas. Queda por definir si una propuesta sin confirmar o un RAP sustituido debe trasladarse, descartarse o quedar señalado para revisión.
- Se comprobó en GitHub el resultado verde de las cuatro combinaciones en #44 y #45, además de la fusión de #48 en `d3a4217`. `git diff --check` pasó. Las 395 pruebas PHPUnit y 391 criterios con cobertura corresponden a la evidencia del encargo. Este entorno no dispone de PHP, por lo que no se repitieron localmente las pruebas ni se simularon carreras. Se excluyeron los pendientes ya enumerados en el encargo. [PR #44](https://github.com/tictologo/moodle-local_syllabus/pull/44) · [PR #45](https://github.com/tictologo/moodle-local_syllabus/pull/45) · [PR #48](https://github.com/tictologo/moodle-local_syllabus/pull/48)

## Preguntas para Alejandro

1. ¿Quién puede retirar una carta si el autor que la remitió ya no tiene asignación vigente y cómo debe quedar registrado ese retiro durante una suplencia?
2. ¿Puede delegarse `viewall` explícitamente a otro rol o debe reservarse al administrador del sitio? ¿Qué política debe aplicar la exportación de privacidad a las actas con datos de varias personas?
3. ¿La matriz y la contribución deben seguir siempre la revisión aprobada del plan o debe existir una vista separada de la revisión de trabajo? ¿Qué ocurre con propuestas pendientes y RAP sustituidos al adoptar?
4. ¿Qué campos de identificación deben quedar fijados en la fotografía de una carta aprobada y cuáles se consultan como contexto institucional actualizado?
