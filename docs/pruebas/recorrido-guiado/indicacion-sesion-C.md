# Indicación para Antigravity · recorrido guiado, sesión C (carta descriptiva y aprobaciones)

**Estado:** LISTA para pegar en Antigravity, después de la sesión B (parte de `snapshot-B`). Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus` 1.0.2. Sigue `AGENTS.md`, lee `docs/pruebas/recorrido-guiado/protocolo.md` (**reglas, las cuatro preguntas por pantalla, formato del informe y tabla de cobertura**) y `docs/pruebas/guia-recorrido-manual-1.0.md` desde `main`. Conduces a Alejandro, que mira tu navegador y te responde. No cambies código ni `lang/`.

**Sitio:** `https://pruebasmoodle.test`, Moodle 4.5, tema `bambuco`, escritorio 1280×800. Restaura primero `snapshot-B` si el sitio no está en ese estado. Usuarios `pilot_*`: contraseñas en el archivo local de la preparación; no las muestres.

## El hilo de la sesión

Carlos Peña, colaborador de cartas, redacta la carta descriptiva del curso 10401 Matemáticas básicas del departamento 104. La remite a Andrés Ruiz, responsable del departamento, que la devuelve una vez con observaciones, la recibe corregida y la aprueba con el acta del comité curricular (PDF ficticio). Con la carta vigente, Laura (programa 101) adopta esa revisión en su plan y confirma su contribución a los RAP. Luego Andrés prueba la nueva revisión, la comparación y el duplicado hacia 10402. Laura también remite la carta de 10106. Condúcelo como una cadena: cada pantalla recibe lo que la anterior dejó pendiente.

Alejandro pidió (cierre de la sesión A) que el flujo tenga más lógica de persona: **antes de cada pantalla, di en una frase qué intenta hacer esa persona y por qué**, y al terminar cada paso di a quién le pasa el turno.

## Pantallas, en este orden

Orden: P-061 → P-070 → P-071 → P-072 → P-055 → P-060 → P-062 → P-073. Antes de empezar, confirma con `pilot_andres` que la asignación de Carlos sigue vigente (corre hasta 2027-01-01; hoy debe estar activa y, si ya venció en tu fecha, amplíala desde `team.php`).

| Orden | Pantalla | Usuario(s) | Qué hacer |
| --- | --- | --- | --- |
| 1 | P-061 Editor de la carta (12 apartados) | pilot_carlos | Abre la carta `10401A r1` (borrador) y recorre los 12 apartados; completa lo mínimo con datos ficticios coherentes (3 créditos = 144 h, objetivos con nivel de Bloom, estructura temática). Ejecuta «Validar» y corrige hasta que no queden bloqueantes. Muestra que `pilot_marta` solo lee. |
| 2 | P-070 Remitir la carta a aprobación | pilot_carlos | Remite la carta. Prueba retirarla (motivo) y remitirla de nuevo. |
| 3 | P-071 Bandeja de aprobaciones | pilot_andres | Abre Aprobaciones: ve la carta pendiente (tipo, fecha, autor); prueba el filtro. Muestra la denegación de `pilot_sofia` y `pilot_marta`. |
| 4 | P-072 Decisión: aprobar, devolver o retirar (con acta PDF) | pilot_andres | Devuelve la carta con observaciones. Carlos la corrige y la vuelve a remitir. Andrés la aprueba: clasificación, acta PDF ficticia, acuse de advertencias. Muestra la carta «Vigente». |
| 5 | P-055 Asignaturas comunes: adopción y contribución a los RAP | pilot_laura | Con 10401 ya vigente, adopta su revisión en el plan de 101 y confirma la «Contribución a los RAP». Muestra lo que Laura NO puede hacer sobre la carta del departamento. |
| 6 | P-060 Crear la carta de una asignatura / nueva revisión | pilot_andres | En 10401, crea una nueva revisión (corrección formal) y luego otra sustantiva: ve cómo cambia la letra o el número. |
| 7 | P-062 Comparar revisiones, duplicar carta y alerta de actualización | pilot_andres | Compara dos revisiones, duplica la carta hacia 10402 (vista previa de qué se copia) y registra una alerta de actualización con motivo. |
| 8 | P-073 Aprobación en lote | pilot_laura / pilot_andres | Deja dos registros pendientes sin advertencias y aprueba en lote; incluye uno con advertencias y muestra que se excluye. Laura puede aportar la carta de 10106 (remitida y aprobada) como segundo registro. |

El detalle de cada pantalla (URL, pasos, maqueta, términos y lógica esperada) está en la guía bajo su código `P-xxx`.

## Para cada pantalla

Haz las cuatro preguntas del protocolo. Maquetas de esta sesión: `docs/maquetas/cartas-descriptivas/`, `docs/maquetas/cartas-aprobaciones/`, `docs/maquetas/aprobaciones/`. Términos que conviene preguntar en especial: «carta descriptiva», «versión curricular» (letra) y «revisión» (número), «corrección formal» y «cambio sustantivo», «acta del comité curricular», «vigente / histórica / pendiente / borrador», «validar», «remitir», «devolver», «acuse de advertencias», «adoptar», «contribución a los RAP», «horas de acompañamiento directo».

**Aviso de vocabulario:** La carta tiene 12 apartados con mucho texto: no pidas a Alejandro leerlos todos; muéstrale la estructura, 2 o 3 apartados representativos y los mensajes de validación.

## Al terminar

1. Toma el `snapshot-C` (volcado de base y `moodledata`) y dile a Alejandro dónde quedó.
2. Escribe `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-C.md` con la estructura del protocolo (IDs `RC-001`…), incluida la **tabla de cobertura** (R/O/N por pregunta y pantalla), y ábrelo por PR a `main`.
3. Anota en «Estado del sitio al cerrar» qué datos quedaron, para la sesión siguiente.
4. Pregunta a Alejandro: ¿el hilo de la sesión tuvo la lógica que esperaba?, ¿qué cambiaría? Anota la respuesta.
