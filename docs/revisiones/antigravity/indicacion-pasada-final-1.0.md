# Indicación para Antigravity · pasada final de la 1.0.0 en Moodle 4.5 y 5.3

**Estado:** LISTA para pegar en Antigravity. Cierre de la versión 1.0.0 (2 dic 2026): pasada final de interfaces antes de la instalación en producción de enero (protocolo de revisión externa). Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus`. Sigue `AGENTS.md` y lee primero `docs/contexto-proyecto.md`. Ya revisaste S1 a S12 (`docs/revisiones/antigravity/`; respuesta en `respuesta-interfaces-s8-s12.md`). Ahora haz la **pasada final de la versión 1.0.0** (2026120109, estable), etiqueta `v1.0.0` en `main` (commit 91dfc1a), en **dos sitios**: tu Moodle 4.5 local (Laragon) y un Moodle 5.3 (en 5.1+ el plugin va en `public/local/syllabus`).

Aquí solo revisas y pruebas: no cambies código.

**Preparación en cada sitio:**
1. Instala desde el paquete de liberación `local_syllabus-1.0.0.zip` (carpeta `syllabus/`), no desde el clon: así compruebas también que el paquete no trae `docs/`, `.claude/` ni `.github/`.
2. En 4.5, actualiza primero tu sitio actual (0.9.x con el piloto) a la 1.0.0 y anota si la actualización pide algo o muestra avisos; después revisa con esos mismos datos.
3. En 5.3, instalación limpia. Para cargar el piloto, añade en `config.php` la línea `$CFG->local_syllabus_allowpilot = true;` y ejecuta `php public/local/syllabus/cli/seed_pilot.php --confirm=<nombre corto del sitio>` (en 4.5, `local/syllabus/cli/seed_pilot.php`). Quita la línea al terminar. Usuarios `pilot_*`: cada uno recibe una contraseña aleatoria, guardada en el archivo que indica el script.

**Recorrido (cada paso en 4.5 y en 5.3, con el perfil indicado):**
1. **Recorrido completo de punta a punta** (como en `tests/behat/` `@cierre`): plan y asignaturas → carta descriptiva → aprobación con acta → entrega de insumos con rúbrica → solicitud a CREA con lista de chequeo → recepción CREA y seguimiento simulado → adopción de un paquete actualizado.
2. **Funciones de S16 a S18:** requisitos del plan con buscador, solicitud de asignatura nueva al departamento, comparar y duplicar cartas (S16); aprobación agrupada y solicitud agrupada, bandeja de solicitudes y solicitudes por unidad, supervisores en bloque (S17); vista por plan de cursos virtualizados, vínculo de la unidad con categorías Moodle, alerta del registro calificado y necesidad de actualización de una carta (S18).
3. **Contraste de los indicadores (`indicators.php`, HU-SEG-13):** compara cada cifra con lo que ves en la bandeja de solicitudes y en el seguimiento (tiempos de preparación y admisibilidad, devoluciones, devoluciones críticas aparte; cola y producción deben decir «No disponible»). Anota cualquier diferencia con el número y cómo la contaste.
4. **Botones según el permiso (S19):** con cada perfil, confirma que no ves un botón que luego te niegue la operación, ni dejas de ver uno que sí te corresponde. Prueba en especial: revocar una asignación desde Equipo y volver a la página (el botón debe desaparecer).
5. **Descarga de archivos fijados del paquete** (área `package` de `pluginfile`): con un paquete que tenga archivos (envía una solicitud con una entrega con recurso de archivo, admítela en Recepción CREA), descarga un archivo como Recepción CREA y luego intenta abrir el mismo enlace con un perfil sin permiso y con un usuario sin sesión: debe negarse. Esto cubre el escenario que no tiene prueba Behat.
6. **Diferencias 4.5 frente a 5.3:** Bootstrap 4.6 frente a 5 (menús, modales, pestañas, `visually-hidden`), iconos, migas, vista responsive menor de 768 px, y cualquier ruta que falle en 5.3 por `public/`.

**Entrega:** `docs/revisiones/antigravity/AAAA-MM-DD-pasada-final-1.0.md`, con el formato de `AGENTS.md`: encabezado con los dos sitios (versión exacta de Moodle, PHP y base de datos), hallazgos numerados con severidad (bloqueante, mayor o menor), ubicación (página, perfil, sitio) y recomendación, capturas en `docs/revisiones/antigravity/capturas/AAAA-MM-DD-final/`, y preguntas para Alejandro al final. Marca aparte lo que solo ocurra en 5.3, para registrarlo en `docs/hoja-de-ruta-5.3.md`.
