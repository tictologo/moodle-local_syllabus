# Revisión de seguridad de S3 y S4

- **Fecha** · 2026-11-29 (America/Bogota).
- **Herramienta** · Codex.
- **Tarea** · Revisar solo el código nuevo entre `d882908` y `b1e21e5`: S3 (0.3.0, PR #34) y S4 (0.4.0, PR #36), y confirmar que las correcciones de la revisión de S1 y S2 siguen intactas.
- **Código revisado** · `b1e21e51522351d5b812ab44c8c2afb83b662f01` en `main`. [PR #34](https://github.com/tictologo/moodle-local_syllabus/pull/34) · [PR #36](https://github.com/tictologo/moodle-local_syllabus/pull/36) · [Comparación](https://github.com/tictologo/moodle-local_syllabus/compare/d882908...b1e21e5)
- **Archivos revisados** · El diff de código indicado, con atención a `classes/local/assignment/`, `classes/local/referent/`, `classes/local/navigation/`, notificaciones y tarea programada, páginas y formularios de S3 y S4, evaluador de permisos, privacidad, migración 0.4.0 y pruebas relacionadas. Se contrastaron ADR-003, la matriz de permisos, amenazas, D-015, D-017, D-023, D-042, D-047, D-060, D-069, D-076 y D-077, y las historias señaladas en la indicación.

**Resultado** · Cuatro hallazgos mayores y dos menores. No encontré un bloqueo ni una nueva alerta normativa. Recomiendo corregir los hallazgos mayores antes de construir nuevas operaciones sobre el equipo académico o los referentes. Las correcciones de S1 y S2 revisadas en 0.2.1 siguen presentes y S3/S4 no las evaden, salvo la nueva ventana de autorización descrita en el hallazgo 1.

## Hallazgos

### 1. Mayor · Las escrituras de asignaciones pueden ejecutarse con una autorización que dejó de ser válida mientras esperaban el bloqueo

`classes/local/assignment/assignment_service.php:190–232`, `:321–350`, `:434–464` y `:496–523`. `assign_institutional()` y `assign_team()` obtienen la decisión antes de solicitar el bloqueo común. Dentro del bloqueo revalidan los datos, pero no vuelven a cargar el objetivo ni a ejecutar `permission_service::require_access()`. `extend()` y `revoke()` conservan el mismo patrón: `require_manage()` se ejecuta antes de esperar y la sección protegida solo relee la asignación y valida su estado. [Altas](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L190-L232) · [Equipo](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L321-L350) · [Prórroga](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L434-L464) · [Retiro](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L496-L523)

**Escenario de explotación o fallo.** El principal abre una operación para asignar, ampliar o retirar colaboradores y supera el permiso. Mientras espera el bloqueo, el gestor curricular registra una suplencia vigente o archiva la unidad y libera el bloqueo. La primera operación entra después, no reevalúa ni la suplencia, ni la vigencia del actor, ni el estado de la unidad, y escribe con la decisión anterior. La misma ventana existe en una frontera de medianoche: una asignación del actor puede vencer durante la espera. Esto permite que el principal gestione equipo durante una ausencia y que se modifiquen asignaciones de una unidad que ya es de solo lectura. Afecta D-015, D-076, T-03, CA-EQU-08.1 y el cierre atómico de las correcciones anteriores.

**Recomendación.** Resolver el objetivo y exigir el permiso dentro de `code_generator::with_lock()`, inmediatamente antes de la transacción y después de cualquier escritor que pudiera cambiar asignaciones o archivar la unidad. La decisión usada en el historial debe ser esa decisión final. Añadir pruebas coordinadas donde una suplencia, un vencimiento o un archivado se confirma mientras la operación espera el bloqueo.

### 2. Mayor · El selector de personas permite enumerar usuarios y construir una consulta sin el límite declarado

`assignment_edit.php:54–57` y `classes/local/assignment/assignment_service.php:664–693`. La búsqueda normal limita el resultado a 30, pero los IDs recibidos en `userids[]` se pasan como `$keep` y se consultan todos, sin aplicar `MAX_USERS` ni el parámetro `$limit`. Para cada ID activo se devuelve nombre completo y correo electrónico, incluso con una búsqueda vacía o menor de dos caracteres. [Entrada](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/assignment_edit.php#L54-L57) · [Consulta](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L664-L693)

**Escenario de explotación o fallo.** Un responsable académico autorizado para abrir el formulario envía miles de IDs secuenciales en `userids[]`. Obtiene los nombres y correos de todos los IDs válidos sin usar el buscador y fuerza un `IN (...)` grande antes de que la validación de guardado aplique el máximo de 20 personas. El recorrido amplía el acceso al directorio y permite consumo anómalo de memoria, parámetros SQL y tiempo de base de datos. Es especialmente relevante porque D-076 sustituyó el selector del núcleo precisamente para no conceder `moodle/user:viewalldetails`.

**Recomendación.** Limitar y deduplicar `$keep` antes de consultar, con un máximo igual o menor que `MAX_USERS`, limitar también el total combinado de conservados y resultados, y rechazar una petición sobredimensionada antes de construir la cláusula SQL. Valorar si el correo completo debe formar parte de la etiqueta para todos los responsables o si basta un identificador institucional menos sensible.

### 3. Mayor · Un ID de asignatura ajena revela su código y distingue registros existentes de inexistentes

`classes/local/assignment/assignment_service.php:278–289`. `validate_team()` carga por ID todas las asignaturas enviadas. Si una existe pero pertenece a otra unidad, añade su código real al mensaje de error; si no existe, muestra `#` seguido del ID. La operación no crea asignaciones, pero la respuesta contiene datos de la unidad ajena y funciona como oráculo de existencia. [Validación](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L278-L289)

**Escenario de explotación o fallo.** El responsable de la unidad 101 fuerza sucesivamente IDs en `subjectids[]`. Para una asignatura de 104 recibe, por ejemplo, `10401`; para un ID libre recibe `#12345`. Puede enumerar identidades curriculares de otras unidades sin permiso, en contra de T-01, CA-EQU-04.7 y la exigencia de que un ID ajeno o inexistente produzca la misma denegación.

**Recomendación.** Consultar únicamente registros que ya cumplan `unitid = :unitid` y estado activo, y tratar todo ID restante con el mismo error genérico, sin incluir códigos ni nombres obtenidos de otras unidades. Registrar el intento como `notfound` sin atribuirlo a la entidad no autorizada y cubrir con una prueba que compare literalmente la respuesta de un ID ajeno y uno inexistente.

### 4. Mayor · La migración 0.4.0 deja sin procedencia ni autor verificable las correspondencias preexistentes

`db/upgradelib.php:119–129` y `tests/upgradelib_test.php:160–187`. La actualización agrega `sourcedoc` como nulo y `usermodified` como no nulo con valor `0`. Si `local_syllabus_outcome_link` ya contiene filas, estas quedan sin documento citado y con un supuesto aprobador que no corresponde a un usuario. El proveedor de privacidad las atribuye por `usermodified`, por lo que tampoco puede asociarlas a una persona. La prueba elimina los campos sobre una tabla vacía; no cubre datos existentes. Además, la clave de `usermodified` solo se agrega dentro de la rama que crea el campo: una ejecución parcial que deje el campo pero no su clave se considera completada en el reintento. [Migración](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/db/upgradelib.php#L119-L129) · [Prueba](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/tests/upgradelib_test.php#L160-L187)

**Escenario de explotación o fallo.** Una instalación con correspondencias creadas antes de 0.4.0 actualiza correctamente el esquema, pero la interfaz y la exportación no pueden demostrar qué documento respaldó cada relación ni quién la aprobó. Una actualización interrumpida después de agregar el campo puede reanudarse sin crear el índice o clave esperados. Esto contradice la evidencia exigida por D-077 y debilita la trazabilidad histórica; el riesgo depende de que existan filas previas, algo que la migración no comprueba.

**Recomendación.** Definir una política explícita para filas heredadas: recuperar autor y documento solo desde evidencia fiable, o marcarlos como legado pendiente de verificación sin atribuirlos al usuario `0`. Comprobar y crear la clave o índice con independencia de que el campo ya exista. Añadir pruebas con una correspondencia preexistente y con un esquema parcialmente migrado en PostgreSQL y MariaDB.

### 5. Menor · Los IDs de asignación ajenos y los inexistentes no conservan el mismo motivo de auditoría

`classes/local/assignment/assignment_service.php:366–374` y `classes/local/access/permission_service.php:188–200`. Para un ID inexistente, `require_manage()` registra `notfound`. Para uno existente de una unidad fuera del ámbito, primero carga la asignación, descubre su unidad real y registra la denegación precisa del evaluador (`scope`, `capability` o `action`). La excepción mostrada es genérica en ambos casos, pero la evidencia atribuida y el motivo difieren de la regla específica de la indicación. [Asignación](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L366-L374) · [Cargador](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/access/permission_service.php#L188-L200)

**Escenario de explotación o fallo.** Dos peticiones idénticas salvo por el ID dejan rastros distintos y una de ellas se atribuye a la unidad real del registro. Hoy el usuario recibe el mismo mensaje, pero futuras vistas o exportaciones del historial pueden convertir la diferencia en un oráculo y la auditoría no cumple la semántica `notfound` solicitada para este punto de entrada.

**Recomendación.** Normalizar en el límite del recurso la denegación de asignaciones inexistentes o no administrables, sin registrar primero una denegación atribuida a la unidad real. Añadir pruebas para ID inexistente, de otra unidad y de un rol que el actor no gestiona, verificando mensaje, motivo y entidad/unidad del historial.

### 6. Menor · Dos vistas nuevas introducen consultas N+1 y una lista de revisiones sin límite

`classes/local/assignment/assignment_service.php:552–571` y `referents.php:54–58,77–114`. `vacant_units_of()` obtiene las unidades del usuario y, por cada una, vuelve a consultar sus asignaciones mediante `is_vacant()` y después la unidad. La vista de referentes recupera todas las revisiones sin límite y ejecuta una consulta de usuario por cada fila para mostrar el autor. Con el máximo actual, la primera ruta puede añadir hasta dos consultas por unidad; la segunda crece sin paginación. [Vacancias](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/classes/local/assignment/assignment_service.php#L552-L571) · [Referentes](https://github.com/tictologo/moodle-local_syllabus/blob/b1e21e5/referents.php#L54-L114)

**Escenario de explotación o fallo.** Un usuario con asignaciones en muchas unidades carga Inicio o «Mi trabajo» y dispara cientos de consultas para calcular alertas. Un programa con muchas revisiones de referentes añade una consulta por autor y devuelve toda la historia en una sola respuesta. El coste facilita agotamiento de conexiones y hace que el tiempo dependa linealmente de datos que crecerán de forma legítima. No es el mismo pendiente conocido de `visible_units` o `is_item_in_use`.

**Recomendación.** Resolver vacancias con una consulta agrupada o precargar las asignaciones de autoridad de todas las unidades; cargar los autores de revisiones en un solo `get_records_list()` y paginar o acotar la historia de referentes. Incluir aserciones de número de consultas para evitar regresiones.

## Confirmación de las correcciones anteriores

- **Bloqueo común.** `unit_service` y `catalog_service` no cambiaron entre `d882908` y `b1e21e5`; conservan el bloqueo común, la relectura y revalidación que corrigieron los hallazgos 1, 2 y 4 de S1/S2. Los servicios de referentes y RAP también autorizan y validan dentro de ese bloqueo. La excepción es el orden nuevo de `assignment_service` descrito en el hallazgo 1.
- **Ofertas y archivados.** Se mantienen `unit_service::MAX_OFFERS = 20` y la conservación por referencia concreta mediante `referenced_items()`. S3 y S4 no añaden otra vía para incorporar ofertas o catálogos archivados.
- **Modalidades y datos migrados.** Continúan la exigencia de componente virtual para la modalidad híbrida y el estado desconocido de registros calificados heredados sin fecha de inicio.
- **Autorización.** Solo `local/syllabus:managecatalogs` figura en `policy::SITEADMIN_CAPABILITIES`; las demás comprobaciones usan `doanything = false`. Las páginas de escritura inspeccionadas usan formularios Moodle con `sesskey`, y los servicios de S4 cargan objetivos y comprueban tipos de unidad en servidor. `rolestates` restringe al colaborador de insumos a revisiones `current` o `historic`, y `unitwide` sigue exigiendo una asignación vigente en la unidad.
- **Historial y privacidad.** El historial sigue siendo de inserción; las decisiones de suplentes agregan `onbehalfof`. El proveedor incluye asignaciones, `outcome_link` y `referent_rev`, y mantiene la conservación de evidencia de D-038 y la minimización de denegaciones de D-071.

## Evidencia y límites de la revisión

- GitHub registra S3 en el PR #34, fusionado como `33ed183a4ce66d50fbbda4dfe182275cc755bd15`, y S4 en el PR #36, fusionado como `b1e21e51522351d5b812ab44c8c2afb83b662f01`.
- Verifiqué en GitHub Actions que las cuatro combinaciones de cada PR terminaron correctamente: Moodle 4.5 con PHP 8.1/PostgreSQL y PHP 8.3/MariaDB; Moodle 5.3 con PHP 8.3/PostgreSQL y PHP 8.4/MariaDB. [CI de S3](https://github.com/tictologo/moodle-local_syllabus/actions/runs/46270190180) · [CI de S4](https://github.com/tictologo/moodle-local_syllabus/actions/runs/46274530375)
- La indicación aporta 183 pruebas PHPUnit y 24 escenarios Behat para S3, y la batería local posterior a S4 de 221 pruebas PHPUnit con 1823 aserciones y 33 escenarios Behat. La revisión de los hallazgos fue estática: este entorno no dispone de PHP ni de una instalación Moodle, y los escenarios de carrera no se ejecutaron de forma independiente.
- Se respetaron como pendientes conocidos el rendimiento de `visible_units`, `is_item_in_use` y la lista de unidades para S6; las notificaciones aún no implementadas y los revisores para S10; y los criterios sin prueba de la hoja de ruta.

## Preguntas para Alejandro

1. **Correspondencias heredadas.** Si una instalación ya tiene filas en `local_syllabus_outcome_link`, ¿deben bloquearse hasta que el responsable confirme documento y autor, o se permite una marca explícita de «legado sin evidencia»? No recomiendo atribuirlas al usuario `0` ni inferir un aprobador sin respaldo.
2. **Suplencia y edición.** Durante una suplencia, la política actual impide al principal aprobar, enviar y gestionar el equipo, pero le permite registrar referentes y crear o editar borradores de RAP porque `REFERENT_EDIT` y `OUTCOME_EDIT` no llevan `authority`. ¿Confirmas que el principal conserva esas escrituras o debe quedar en lectura para todo S4 hasta el retorno?
3. **Directorio de usuarios.** ¿El responsable académico necesita ver el correo completo de cualquier usuario activo del sitio en el selector, o debe limitarse la etiqueta a nombre y un identificador institucional expresamente autorizado?
