# ADR-007 · Archivos con File API, áreas propias y descarga autorizada

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Maestro §15 (archivos): editor nativo, File API, pluginfile autorizado, conservación histórica, nada de rutas públicas ni base64. D-016 exige actas en PDF que Syllabus no revisa.

## Decisión

- Todos los archivos en el contexto de sistema, componente `local_syllabus`, con áreas: `act` (acta o acto, `itemid` = decisión), `topicdev` (imágenes del desarrollo temático, `itemid` = `delivery_topic`), `resource` (`itemid` = recurso), `curriculardoc` (documento curricular de referencia del programa, `itemid` = unidad).
- `local_syllabus_pluginfile()` en `lib.php` resuelve el registro dueño del `itemid` y llama al servicio de permiso con la acción `download`; registra la descarga cuando la hace Recepción CREA (RN-EQU-29).
- El acta se valida por tipo MIME `application/pdf` y extensión; el tamaño lo limita el sitio (Q-47). No se abre su contenido.
- Archivos de registros aprobados no se borran ni reemplazan; una nueva revisión copia las referencias con `file_storage::create_file_from_storedfile()`.

## Alternativas descartadas

- Guardar enlaces externos en lugar de archivos: no garantiza disponibilidad histórica del paquete.

## Consecuencias

- Backup y restauración del sitio conservan los archivos; el plugin no implementa backup de curso porque no vive en cursos.
