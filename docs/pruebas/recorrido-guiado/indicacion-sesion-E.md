# Indicación para Antigravity · recorrido guiado, sesión E (solicitud a CREA, recepción, seguimiento e indicadores)

**Estado:** LISTA para pegar en Antigravity, después de la sesión D (parte de `snapshot-D`). Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus` 1.0.2. Sigue `AGENTS.md`, lee `docs/pruebas/recorrido-guiado/protocolo.md` (**reglas, las cuatro preguntas por pantalla, formato del informe y tabla de cobertura**) y `docs/pruebas/guia-recorrido-manual-1.0.md` desde `main`. Conduces a Alejandro, que mira tu navegador y te responde. No cambies código ni `lang/`.

**Sitio:** `https://pruebasmoodle.test`, Moodle 4.5, tema `bambuco`, escritorio 1280×800. Restaura primero `snapshot-D` si el sitio no está en ese estado. Usuarios `pilot_*`: contraseñas en el archivo local de la preparación; no las muestres.

## El hilo de la sesión

Andrés prepara la solicitud de virtualización de 10401 para CREA con la carta vigente y la entrega aprobada, la envía y Rocío Castro, de Recepción CREA, la devuelve con un motivo. Andrés corrige y reenvía; Rocío la admite. Tomás, el administrador técnico, concede una excepción manual a una segunda solicitud incompleta. Luego se ve el seguimiento simulado, una observación del responsable y los indicadores. Conduce a Alejandro como si siguiera una solicitud real desde el escritorio del programa hasta CREA y de vuelta.

Alejandro pidió (cierre de la sesión A) que el flujo tenga más lógica de persona: **antes de cada pantalla, di en una frase qué intenta hacer esa persona y por qué**, y al terminar cada paso di a quién le pasa el turno.

## Pantallas, en este orden

Orden: P-090 → P-091 → P-092 → P-093 → P-100 → P-101 → P-102 → P-110 → P-111 → P-120 → P-121.

| Orden | Pantalla | Usuario(s) | Qué hacer |
| --- | --- | --- | --- |
| 1 | P-090 Lista de solicitudes de la unidad / de la asignatura | pilot_andres | Lista de solicitudes de 104; ve la barra de requisitos. Prueba «Nueva solicitud». |
| 2 | P-091 Crear/editar solicitud, agrupada, contextos de uso y revisión de la carta | pilot_andres | Crea la solicitud de 10401: tipo de intervención, contextos de uso por plan (necesita plan verificado: viene de la sesión B), justificación de modalidad. Prueba la solicitud agrupada con 10401 y 10402 (necesita 2 cartas vigentes: la de 10402 viene de la sesión C). |
| 3 | P-092 Detalle de la solicitud, envío y retiro | pilot_andres | Con la lista de chequeo completa, envía la solicitud. Prueba retirar y reenviar. |
| 4 | P-093 Paquete académico enviado | pilot_andres, pilot_marta | Abre el paquete enviado y descarga un archivo; muestra lo que ve Marta. |
| 5 | P-100 Bandeja de solicitudes de Recepción CREA | pilot_rocio | Bandeja de Recepción CREA: ve todas las unidades. |
| 6 | P-101 Admitir o devolver una solicitud | pilot_rocio → pilot_andres → pilot_rocio | Rocío devuelve con motivo; Andrés corrige y reenvía (paquete «Versión 2»); Rocío admite. |
| 7 | P-102 Excepción manual de la lista de chequeo | pilot_tomas | Con una solicitud en borrador incompleta (p. ej. de 10402), concede la excepción con motivo; Andrés envía; Rocío ve la marca. |
| 8 | P-110 Seguimiento por unidad | pilot_andres, pilot_marta | Abre el seguimiento por unidad: etapas, estados «Simulado». |
| 9 | P-111 Ficha del proyecto: observaciones, novedades, simulación | admin (o quien tenga `local/syllabus:simulatetracking`) y pilot_andres | Simula avances de etapa; Andrés registra una observación, se responde y se resuelve. |
| 10 | P-120 Indicadores operativos | pilot_andres, pilot_marta | Indicadores: contrasta cada cifra con la lista de solicitudes. Muestra que `pilot_sofia` no ve la tarjeta de Indicadores si no tiene la capability `local/syllabus:viewindicators`. |
| 11 | P-121 Alertas: vacancia, registro calificado, actualización de carta | pilot_laura, pilot_andres | Muestra la alerta del registro calificado (viene de la sesión A) y deja una unidad sin responsable para mostrar la vacancia. |

El detalle de cada pantalla (URL, pasos, maqueta, términos y lógica esperada) está en la guía bajo su código `P-xxx`.

## Para cada pantalla

Haz las cuatro preguntas del protocolo. Maquetas de esta sesión: `docs/maquetas/solicitudes/`, `docs/maquetas/seguimiento/`. Términos que conviene preguntar en especial: «solicitud de virtualización», «lista de chequeo», «tipo de intervención», «contexto de uso», «paquete», «admitir / devolver», «excepción manual», «Recepción CREA», «etapa: preparación, recibida, en cola, en proceso, entregado», «simulado», «observación», «indicadores», «vacancia», «registro calificado».

**Aviso de vocabulario:** Los estados de CREA son simulados (D-003): no preguntes por la lógica de producción de CREA, solo por cómo se lee en pantalla.

## Al terminar

1. Toma el `snapshot-E` (volcado de base y `moodledata`) y dile a Alejandro dónde quedó.
2. Escribe `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-E.md` con la estructura del protocolo (IDs `RE-001`…), incluida la **tabla de cobertura** (R/O/N por pregunta y pantalla), y ábrelo por PR a `main`.
3. Anota en «Estado del sitio al cerrar» qué datos quedaron, para la sesión siguiente.
4. Pregunta a Alejandro: ¿el hilo de la sesión tuvo la lógica que esperaba?, ¿qué cambiaría? Anota la respuesta.
