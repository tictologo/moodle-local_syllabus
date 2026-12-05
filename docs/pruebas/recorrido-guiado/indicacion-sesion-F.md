# Indicación para Antigravity · recorrido guiado, sesión F (administración, transversal y pruebas negativas)

**Estado:** LISTA para pegar en Antigravity, después de la sesión E (parte de `snapshot-E`). Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus` 1.0.2. Sigue `AGENTS.md`, lee `docs/pruebas/recorrido-guiado/protocolo.md` (**reglas, las cuatro preguntas por pantalla, formato del informe y tabla de cobertura**) y `docs/pruebas/guia-recorrido-manual-1.0.md` desde `main`. Conduces a Alejandro, que mira tu navegador y te responde. No cambies código ni `lang/`.

**Sitio:** `https://pruebasmoodle.test`, Moodle 4.5, tema `bambuco`, escritorio 1280×800. Restaura primero `snapshot-E` si el sitio no está en ese estado. Usuarios `pilot_*`: contraseñas en el archivo local de la preparación; no las muestres.

## El hilo de la sesión

Cierra el recorrido como lo haría un administrador y luego un intruso: el administrador del sitio revisa ajustes y su lectura de todo; cada usuario prueba lo que NO debería poder hacer; y se miran notificaciones y privacidad. Presenta las pruebas negativas como «¿qué pasa si alguien intenta…?».

Alejandro pidió (cierre de la sesión A) que el flujo tenga más lógica de persona: **antes de cada pantalla, di en una frase qué intenta hacer esa persona y por qué**, y al terminar cada paso di a quién le pasa el turno.

## Pantallas, en este orden

Orden: P-130 → P-131 → P-132 → N1…N12. Antes de N4–N5, crea una asignación breve de Carlos y retírala.

| Orden | Pantalla | Usuario(s) | Qué hacer |
| --- | --- | --- | --- |
| 1 | P-130 Configuración del plugin | admin | Ajustes del plugin: zona horaria, días de recordatorio, plazo de la alerta del registro calificado. Muestra que `pilot_tomas` y `pilot_sofia` no llegan. |
| 2 | P-131 Administrador del sitio: lectura de todo (viewall) | admin | Recorre unidades, planes, cartas, solicitudes e indicadores: todo en lectura; intenta editar o aprobar y muestra la denegación. |
| 3 | P-132 Notificaciones, preferencias y privacidad | varios | Abre la campana de Moodle de cada destinatario tras los eventos de las sesiones anteriores (remisión, aprobación, devolución, envío, admisión). Abre un aviso con la asignación ya vencida. Revisa preferencias de notificación. |
| 4 | N1–N12 Pruebas negativas | según la guía §6 | Ejecuta las doce pruebas negativas de `docs/pruebas/guia-recorrido-manual-1.0.md` §6, una a una, y muestra cada denegación en pantalla. |

El detalle de cada pantalla (URL, pasos, maqueta, términos y lógica esperada) está en la guía bajo su código `P-xxx`.

## Para cada pantalla

Haz las cuatro preguntas del protocolo. Maquetas de esta sesión: `docs/maquetas/transversal/`. Términos que conviene preguntar en especial: «acceso denegado» y otros mensajes de error, «notificación», «preferencias», «privacidad», «historial», «motivo», «excepción».

**Aviso de vocabulario:** En las pruebas negativas la pregunta 3 (interfaz) se limita al mensaje de denegación: ¿se entiende?, ¿dice qué hacer?.

## Al terminar

1. Toma el `snapshot-F` (volcado de base y `moodledata`) y dile a Alejandro dónde quedó.
2. Escribe `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-F.md` con la estructura del protocolo (IDs `RF-001`…), incluida la **tabla de cobertura** (R/O/N por pregunta y pantalla), y ábrelo por PR a `main`.
3. Anota en «Estado del sitio al cerrar» qué datos quedaron, para la sesión siguiente.
4. Pregunta a Alejandro: ¿el hilo de la sesión tuvo la lógica que esperaba?, ¿qué cambiaría? Anota la respuesta.
