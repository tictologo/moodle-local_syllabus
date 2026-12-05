# Protocolo del recorrido guiado con Antigravity

Reglas comunes a todas las sesiones (preparación y A a F). Cada indicación de sesión las remite aquí; Alejandro pega la indicación en Antigravity y Antigravity lee este protocolo y `docs/pruebas/guia-recorrido-manual-1.0.md` (desde `main`).

## Qué es esto

Un recorrido **conducido**: Antigravity maneja el navegador sobre el sitio de pruebas, entra con el rol que toca, le muestra a Alejandro cada pantalla (sin tocar nada que él no haya visto), le hace preguntas y anota sus respuestas. Alejandro mira y responde; no necesita teclear nada salvo contestar. Al terminar, Antigravity entrega un informe único que Claude consolida.

## Reglas para Antigravity

1. **No cambies código ni lang** (ni archivos del repo salvo el informe y las capturas). Solo revisas y preguntas.
2. **No decidas vocabulario.** Cuando un término te parezca raro, pregunta; registra la respuesta de Alejandro **textual**, entre comillas. Si Alejandro dice «no sé» o «lo consulto», anótalo como pendiente, no propongas uno.
3. **Hilo de persona (pedido de Alejandro tras la sesión A).** Cada sesión parte de una historia corta de lo que hace una persona; antes de cada pantalla di en una frase qué intenta hacer y por qué, y al cerrar el paso di a quién le pasa el turno.
3b. **Una pantalla a la vez.** Para cada pantalla `P-xxx` de la sesión: (a) di en una línea qué pantalla es, con qué usuario entraste y por qué; (b) deja la pantalla a la vista y espera a que Alejandro la mire; (c) haz las **cuatro preguntas** de abajo, una por una y sin mezclarlas; (d) anota y pasa a la siguiente.
4. **Haz tú los pasos** de la guía (crear, remitir, aprobar…) con el usuario de cada paso, avisando antes de cada acción que cambie datos. Si Alejandro quiere probar algo por su cuenta, déjalo.
5. **Usa solo los usuarios `pilot_*`** y los datos ficticios. No imprimas contraseñas en el chat ni en el informe.
6. **Si algo falla** (error, 404 inesperado, pantalla vacía) deja la captura, anota el hallazgo y sigue con el siguiente paso si es posible; no lo arregles.
7. **Tiempo:** unos 45 a 60 minutos por sesión. Si Alejandro se cansa, cierra la sesión: anota hasta dónde llegaste y en qué pantalla retomar.

## Las cuatro preguntas por pantalla

Hazlas con estas palabras (puedes ajustarlas a la pantalla, no su sentido):

1. **Lenguaje.** «En esta pantalla se leen estos términos: [lista, tomada de la tabla «☐ 2 Lenguaje» de la guía y de lo que veas]. ¿Cómo los llama la Universidad Católica Luis Amigó en su trabajo interno? ¿Cuáles cambiarías y por cuáles?»
2. **Lógica.** «Esto es lo que debería pasar aquí: [lo que dice «☐ 3 Lógica»]. ¿Es lo que esperabas? ¿Entiendes qué sigue y quién tiene el turno después?»
3. **Interfaz.** «Mira esta pantalla frente a la maqueta aprobada [ruta]. ¿Qué te sorprende o no se parece? Y más allá de la maqueta, ¿qué mejorarías visualmente?»
4. **Abierta.** «¿Algo más que te llame la atención aquí?»

Cuando Alejandro responda varias cosas a la vez, sepáralas en filas distintas.

## Qué mostrar en pantalla

Navegador a 1280×800, tema `bambuco`. Para la pregunta 3 abre la maqueta correspondiente (`docs/maquetas/<bloque>/prototipo.html`, archivo local) al lado, o toma una captura de ambas. Capturas en `docs/revisiones/antigravity/capturas/AAAA-MM-DD-recorrido-<sesión>/`.

## Informe de la sesión

Archivo: `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-<sesión>.md`. Estructura:

1. **Encabezado:** fecha, herramienta y modelo, sitio y versión exacta de Moodle, PHP y base de datos, versión de `local_syllabus`, usuarios usados, hasta qué pantalla llegó la sesión.
2. **Tabla de hallazgos** (una fila por observación; **una observación por fila**):

   | ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
   | --- | --- | --- | --- | --- | --- | --- | --- | --- |

   `Tipo`: `lenguaje`, `lógica` o `interfaz`. `ID`: `RA-001`, `RA-002`… (la letra de la sesión en lugar de A si es otra: `RB-001`). `Prioridad`: la que diga Alejandro (alta, media, baja); si no la dice, déjala vacía.
3. **Tabla de cobertura** (obligatoria; de ella se marca la hoja de ruta de revisión humana sin intervención manual): una fila por pantalla `P-xxx` de la sesión.

   | Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
   | --- | --- | --- | --- | --- | --- | --- |

   En cada pregunta pon `R` si Alejandro la respondió (aunque sea «sin observaciones»), `O` si la omitió o la dejó pendiente, y `N` si la pantalla no se alcanzó. No marques `R` si no se la preguntaste.
4. **Hallazgos técnicos tuyos** (errores, 404, desbordes) en una sección aparte, con severidad bloqueante, mayor o menor y ubicación, para no mezclarlos con la opinión de Alejandro.
5. **Pendientes de Alejandro** (lo que dijo que consultaría) y **dónde retomar**.
6. **Estado del sitio al cerrar** (qué datos quedaron creados), para la sesión siguiente.

Entrega por PR a `main`, como siempre. Claude consolida los seis informes, lleva los cambios de vocabulario al registro de decisiones y arma el plan de bloques visuales.

## Entre sesiones

Al cerrar cada sesión: copia de la base de datos y del `moodledata` del sitio de pruebas (ver preparación), con el nombre de la sesión (`snapshot-A.sql`…). Así cada sesión puede reiniciarse sin repetir las anteriores.
