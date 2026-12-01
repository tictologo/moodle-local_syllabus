# Notas para la optimización de la base de datos en producción

Estado: **notas abiertas** (28 nov 2026). Alejandro pidió revisar más adelante cómo optimizar la base de datos para que Syllabus funcione en producción de forma eficiente y segura. Este documento **no cambia el modelo aprobado** (D-046): reúne lo que se vio al construir el esqueleto, para esa revisión. Cualquier cambio se tramita por el registro de decisiones y se aplica en `xmldb/esquema.py`.

## 1. Lo que ya está resuelto en el esqueleto

- **Esquema verificado al instalar.** `tests/install_test.php` compara las 37 tablas de `db/install.xml` con lo que crea cada motor (`check_database_schema`) en PostgreSQL y MariaDB, en 4.5 y 5.3.
- **Navegación sin consultas.** El callback de la navegación principal solo usa `has_capability`, que Moodle responde con los datos de acceso ya cargados en la petición. Una prueba verifica que no añade lecturas a la página.
- **Privacidad en una consulta.** `get_contexts_for_userid` resuelve si un usuario tiene datos con una sola consulta (`EXISTS` por campo), sin recorrer tablas.
- **Ajustes perezosos.** `settings.php` solo construye los ajustes cuando se muestra la página (`$ADMIN->fulltree`).
- **Estilos acotados.** `styles.css` se carga en todo el sitio, así que solo trae las clases en uso y todas bajo `.local-syllabus`.

## 2. Puntos para la revisión

| # | Tema | Observación | Propuesta a evaluar |
| --- | --- | --- | --- |
| BD-01 | Índices implícitos de claves foráneas | XMLDB crea un índice por cada clave foránea. El modelo tiene 149 índices en 36 tablas; en 28 casos la clave foránea es la primera columna de un índice compuesto (p. ej. `assignment.userid` y el índice `userid, role`), así que el índice simple sobra para lectura y cuesta en escritura. | Medir con datos del piloto. Si pesa, declarar esas relaciones como índice compuesto sin clave foránea (las claves foráneas de Moodle no se imponen en la base de datos; la integridad la garantizan los servicios). |
| BD-02 | Crecimiento del historial | `local_syllabus_history` tiene una fila por operación y no se purga (D-038, ADR-010). Es la tabla que más crecerá. | Estimar filas por semestre con el piloto. Mantener `details` corto (JSON sin copiar contenido). Evaluar índice por `actorid, timecreated` si la consulta «mi actividad» aparece. |
| BD-03 | Columnas de texto en listados | Muchas tablas tienen varios campos `text` (`delivery_topic`, `request_item`, `syllabus_rev`, `package.snapshot`). | Regla de código: los listados piden columnas explícitas, nunca `*`, y no traen campos `text`. Revisarlo en control de calidad. |
| BD-04 | Consulta de permiso efectivo | `permission_service` se evalúa en cada operación y consulta las asignaciones vigentes del usuario. | Caché de petición (MUC `MODE_REQUEST`) con las asignaciones del usuario, para no repetir la consulta en una misma página. Nada de caché entre peticiones para permisos: la vigencia se calcula al instante (HU-EQU-06). |
| BD-05 | Catálogos | Se leen en casi todos los formularios y cambian poco. | Caché de aplicación (MUC `MODE_APPLICATION`, `simplekeys`) invalidada por el servicio de catálogos al cargar o archivar. |
| BD-06 | Respuestas del hook de estado | Seguimiento y la vista por plan muestran muchas filas. | Un solo despacho del hook por página con todos los ítems (ya es así en `project_status_requested`). Evaluar caché de petición. |
| BD-07 | Estados como texto | Los estados se guardan como `char` (`draft`, `pending`…). | Suficiente con índices compuestos que empiecen por la columna de filtro más selectiva (unidad o asignatura) y terminen en el estado. Verificar con los planes de consulta reales. |
| BD-08 | Requisitos de motor 5.3 | 5.3 exige PostgreSQL 17 o MariaDB 11.4; 4.5 acepta PostgreSQL 13 y MariaDB 10.6.7. | Instalar en enero de 2027 sobre el motor que exige 5.3 para que el paso de julio de 2027 no obligue a migrar la base. |
| BD-09 | Réplica de lectura | Moodle permite enviar lecturas a una réplica (`$CFG->dboptions['readonly']`). | Evaluar para reportes e indicadores; las lecturas de permisos y de estados deben ir a la base principal para no ver datos desfasados. |
| BD-10 | Seguridad del motor | — | Usuario de base de datos con permisos solo sobre el esquema de Moodle, conexión cifrada, copias de seguridad que incluyan `moodledata` (archivos de actas e insumos, ADR-007). |
| BD-11 | Descargas del paquete en el historial (S15) | Cada archivo servido por `package::get_file` o el área `package` de `pluginfile` escribe una fila `package_file_download` (decisión de seguridad: cada descarga queda registrada). Un visor que cargue las imágenes de un paquete escribe una fila por imagen. | Medir con el piloto de Virtualización. Si pesa, agrupar por petición (una fila con la lista de archivos) o registrar solo la primera descarga de cada archivo por usuario y día, previa aprobación de Alejandro. Revisar en S19. |
