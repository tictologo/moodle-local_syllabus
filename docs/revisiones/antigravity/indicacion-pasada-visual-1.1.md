# Indicación para Antigravity · pasada visual de los ajustes (1.0.3 a 1.0.7) en Moodle 4.5 y 5.3

**Estado:** LISTA para pegar en Antigravity (6 dic 2026). Cierra el recorrido de ajustes de `docs/pruebas/hoja-de-ruta-ajustes.md` (bloques L, V, I, U1, U2 y U3). Alejandro la pega tal como queda.

---

Eres revisor de interfaces del plugin Moodle `local_syllabus`. Sigue `AGENTS.md` y lee primero `docs/contexto-proyecto.md`, `docs/pruebas/hoja-de-ruta-ajustes.md` (secciones «Resultado del bloque …») y `docs/pruebas/glosario-visible.md`. Aquí **solo revisas y pruebas: no cambies código**. Vocabulario vigente: D-100 y D-101 («curso», «entorno virtual», trato de «usted», «Resultados de aprendizaje del programa»).

**Preparación:** instala la versión `1.0.7` desde `main` (carpeta `syllabus/`), en tu sitio 4.5 con el piloto actual (actualiza y anota avisos) y en un sitio 5.3 limpio con el piloto (`$CFG->local_syllabus_allowpilot = true;` y `cli/seed_pilot.php --confirm=<nombre corto>`; quita la línea al terminar). Usa solo los usuarios `pilot_*`.

**Qué revisar (solo lo visual y lo de presentación; cada punto en 4.5 y en 5.3, a 1280×800 y a menos de 768 px):**
1. **Inicio y catálogos (U1):** tarjetas con sombra y fondo transparente; pestañas de catálogos en una fila con desplazamiento; filtros de unidades y equipo.
2. **Plan (U2):** pestañas «Malla y cursos», «Matriz de articulación» y «Aprobación y verificación»; la matriz no se superpone ni oculta columnas; casillas de RAP por objetivo en «Contribución» y que guardar y confirmar sigan funcionando.
3. **Carta (U2):** estado «Con contenido» / «Pendiente» por apartado en el menú lateral; resumen al remitir; bloque de estrategias enmarcado al aprobar; códigos resultantes al abrir una revisión; conteos por carta de origen al duplicar; bandeja con píldoras de advertencias y la nota de la aprobación agrupada.
4. **Insumos y solicitud (I, U3):** desarrollo temático según D-102 (desarrollo disciplinar arriba; contexto y aplicación opcional; recursos educativos sugeridos); asistente de migración con píldoras y botón «Migrar entrega»; enlace «Ir a los insumos académicos del curso» en la lista de verificación.
5. **Paquete académico (U3):** tarjetas de ancho completo, «Datos técnicos» plegados, enlace directo de descarga de los archivos de recursos. **Prueba de seguridad:** con Recepción CREA descarga un archivo; luego abre el mismo enlace con un perfil sin acceso al paquete y debe negarse igual que antes.
6. **Seguimiento, indicadores y alertas (U3):** buscador y filtro por etapa; «No disponible» en una sola celda; tarjetas de indicadores sobre la tabla de cola y producción; alertas del inicio con la fecha en negrita y el atajo «Asignar responsable académico» (solo con permiso); etiqueta de solo lectura institucional al entrar como administrador.
7. **Prueba negativa N9:** usuario sin asignaciones (crea uno ficticio y no le des ningún rol de Syllabus). Debe ver el inicio sin módulos y recibir la denegación genérica en cada página directa de Syllabus (`units.php`, `plan.php?id=1`, `package.php?id=1`, `approvals.php`), sin mensajes que revelen si el registro existe.
8. **Diferencias 4.5 frente a 5.3:** Bootstrap 4.6 frente a 5 (pestañas, píldoras, `details` plegable, rejillas de tarjetas), iconos y migas. Anota lo que falle en 5.3 para `docs/hoja-de-ruta-5.3.md`.

**Para cada hallazgo, además de lo de siempre, recomienda con claridad qué ajustar** (ver también los pendientes que la hoja de ruta deja para esta pasada: tarjetas de métricas y entrega activa en insumos, pestañas de recursos/fuentes/comentarios, tabla de la rúbrica, lista dinámica de insumos exigidos, tarjetas de admisión y excepción, diferencia sustantiva resaltada en el proyecto).

**Entrega:** `docs/revisiones/antigravity/AAAA-MM-DD-pasada-visual-1.1.md` con el formato de `AGENTS.md`: encabezado con los dos sitios (versión exacta de Moodle, PHP y base de datos), hallazgos numerados con severidad (bloqueante, mayor o menor), ubicación (página, perfil, sitio) y recomendación; capturas en `capturas/`. Entrégalo por PR.
