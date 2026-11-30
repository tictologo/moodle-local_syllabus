# Respuesta a la revisión de código y seguridad de S9 y S10

Fecha: 30 nov 2026. Informe: `2026-11-30-seguridad-s9-s10.md` (PR #56). Alejandro aprobó el reparto y las respuestas el 30 nov 2026 (D-089). Correcciones en la versión 0.8.3 (2026113005), rama `claude/project-thread-yqkeqg`, junto con S11 (PR #55).

| # | Hallazgo | Resolución |
| --- | --- | --- |
| 1 | Un cambio de imágenes queda fuera del control de versión y de la huella | Corregido. La huella de la entrega tiene formato versionado (campo `hashformat`, upgrade 2026113005): lo remitido antes conserva el formato 1 y una remisión nueva usa el 2, que añade por temática el manifiesto de imágenes del área `topicdev` (ruta y nombre → hash del contenido, ordenado; `delivery_service::image_manifests()`). `save_topic()` compara el manifiesto antes y después de mover el borrador: reemplazar o quitar una imagen con el mismo texto cuenta como edición (sube la versión de la temática y queda en el historial como `images`). Un borrador se lee siempre en el formato vigente; una entrega remitida, en el suyo. Prueba: `test_file_download` (sustitución con HTML idéntico, página obsoleta rechazada y formato 1 sin imágenes). |
| 2 | El paquete pierde la procedencia de una corrección formal y no resuelve entregas reemplazadas | Pasa a S12, con la lectura del paquete por Virtualización. El paquete de S11 ya guarda copia completa de lo que se envió (D-088 c), así que una corrección posterior no cambia un envío. En S12: el bloque de insumos expone la decisión y huella originales, la correspondencia autorizada y la revisión y huella efectivas, y una referencia fijada a una entrega reemplazada sigue consultable. |
| 3 | Un comentario puede confirmarse cuando cesó el permiso | Corregido. `comment_service::add()` toma el bloqueo común (`code_generator::with_lock`) y autoriza dentro de él, antes de la transacción, como decisiones y asignaciones. La carrera no se reproduce en PHPUnit (un solo proceso); las pruebas de permiso existentes siguen en verde. |
| 4 | La fotografía de la carta fija datos que la huella no cubre | Corregido. El formato 2 de la huella de la revisión incluye nombre, tipo de curso, modalidad y requisitos (lo que fija D-086 d), leídos de la identidad vigente mientras está pendiente y de la fotografía cuando ya está aprobada. Un cambio entre remisión y decisión es un conflicto: el decisor vuelve a mirar. Las revisiones remitidas antes conservan el formato 1 y sus huellas históricas. Prueba: `test_submit_and_approve_with_the_act` (cambio de nombre en pendiente rechazado y huella reproducida tras aprobar). |
| 5 | La nueva entrega no usa la versión que presenta la página | Corregido. `migration_service::derive()` recibe `torevid` y `lockversion` y los contrasta dentro del bloqueo; el reenlace sube la versión de cada temática reenlazada, así que un editor abierto antes queda obsoleto. Prueba: `test_new_delivery_from_approved` (página anterior rechazada). |
| 6 | IDs de insumos sin denegación auditada o atribuida a una entidad ajena | Pasa a S12 (rastro de denegaciones de archivo, asignación y decisión con un cargador que normalice fuera de ámbito). |
| 7 | La exportación de privacidad omite el detalle de las valoraciones | Pasa a S12: exportar los criterios de la rúbrica de las decisiones del titular; las notas completas a quien las escribió (D-089 b). |
| 8 | Consultas repetidas por entrega o por recurso | Pasa a S12 o S14 (paginación del listado, precarga de archivos en la huella y permiso de la bandeja por estado efectivo). |
| 9 | El límite de avisos deja entregas sin notificación | Pasa a S12: avisos por lotes con cursor, deduplicación y comprobación de lectura al enviar. |

Verificación de H1 a H9 de S7-S8: sin acciones nuevas. Queda anotado para S12 o S14: prueba del historial renderizado con una revisión fuera del permiso del lector (H3), `confirm()` interna con token nulo (H4), resultado de escribir el archivo de credenciales del piloto (H6) y congelar la consulta del upgrade 2026113003 (M1).

Preguntas de Codex para Alejandro, resueltas en D-089 (30 nov 2026):

1. El paquete que ya fijó una entrega sigue leyendo su fotografía original tras una corrección formal; la correspondencia nueva se ofrece aparte, como evidencia separada (S12).
2. Las notas por criterio de la rúbrica se exportan completas a quien las escribió; los datos de terceros quedan para jurídica junto con la alerta A10 (Ley 1581/2012).
3. Los planes receptores no entran en los requisitos congelados de la carta propietaria: quedan en el contexto de su plan, como dice D-086 d.
