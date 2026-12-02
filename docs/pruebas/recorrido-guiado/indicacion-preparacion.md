# Indicación para Antigravity · preparación del sitio para el recorrido guiado

**Estado:** LISTA para pegar en Antigravity. Se ejecuta una sola vez, antes de la sesión A. Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus`. Sigue `AGENTS.md`. Esta tarea es solo de **preparación del sitio de pruebas**; no revisas pantallas todavía. Lee `docs/pruebas/recorrido-guiado/protocolo.md` y `docs/pruebas/guia-recorrido-manual-1.0.md` (§2) para el contexto.

**Sitio:** `https://pruebasmoodle.test` (Moodle 4.5 en tu Laragon). Usa el sitio de instalación limpia; no el de `https://localhost/moodle`.

**Pasos**

1. **Versión.** Comprueba en *Administración > Complementos* qué versión de `local_syllabus` hay. Debe quedar en **1.0.1 (`2026120200`)**. Si está en 1.0.0, instala el paquete `local_syllabus-1.0.1.zip` (en la carpeta de archivos del proyecto: `liberaciones/1.0.1/`; Alejandro te lo da) reemplazando la carpeta `local/syllabus`, y ejecuta `php admin/cli/upgrade.php --non-interactive`. Anota avisos o errores.
2. **Datos limpios.** El sitio debe tener **solo** el escenario base del piloto (usuarios `pilot_*`, unidades 101 y 104, asignaturas 10106, 10401, 10402, cartas `A r1` en borrador y una entrega en borrador de 10401). Si hay datos creados por pruebas anteriores (solicitudes, planes, aprobaciones…), reinstala el sitio limpio con el paquete 1.0.1 y carga el piloto: en `config.php` pon `$CFG->local_syllabus_allowpilot = true;`, ejecuta `php local/syllabus/cli/seed_pilot.php --confirm=<nombre corto del sitio>`, y **quita la línea al terminar**.
3. **Contraseñas.** El script las escribe en `<dataroot>/local_syllabus_pilot_credentials.txt`. No las pegues en el chat ni en ningún archivo del repo. Dile a Alejandro dónde quedó el archivo.
4. **Usuarios que el script no crea** (créalos desde *Administración > Usuarios*, con datos ficticios y contraseñas que solo guardarás en un archivo local fuera del repo):
   - `pilot_rocio` · Rocío Castro (ficticio) · rol de sistema **«Recepción CREA (ficticio)»**, que debes crear con las capabilities `local/syllabus:receive` y `local/syllabus:view` permitidas en el contexto del sistema (como hiciste en la revisión S9–S12).
   - `pilot_ines` · Inés Suárez (ficticio) · usuario normal; Andrés la asignará como revisor disciplinar durante la sesión D.
5. **Verificaciones rápidas** (anota el resultado de cada una):
   - `pilot_sofia`, `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta` entran y ven su inicio en `/local/syllabus/index.php`.
   - `pilot_tomas` abre `/local/syllabus/catalogs.php`.
   - El catálogo **«Tipologías de recurso»** tiene al menos un elemento verificado y activo. Si no, avísalo (lo cargaremos como parte de la sesión A, paso de Tomás).
   - `pilot_carlos` y `pilot_julian` aparecen en «Mi trabajo» como asignaciones «Programadas» (arrancan en 2027): es lo esperado hoy; en la sesión A, Andrés les creará asignaciones vigentes.
6. **Copia de seguridad cero.** Haz un volcado de la base (`mysqldump`) y copia comprimida del `moodledata`, y guárdalos fuera del repo como `snapshot-0`. Dile a Alejandro dónde.

**Entrega:** no hace falta PR. Responde a Alejandro con: versión instalada, resultado de las verificaciones del paso 5, dónde están las credenciales y la copia, y cualquier problema. Si algo del paso 1 o 2 falla, detente y avisa.
