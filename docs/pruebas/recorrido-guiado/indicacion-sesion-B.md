# Indicación para Antigravity · recorrido guiado, sesión B (programa, RAP y plan de estudios)

**Estado:** LISTA para pegar en Antigravity, después de la sesión A (parte de `snapshot-A`). Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus` 1.0.2. Sigue `AGENTS.md`, lee `docs/pruebas/recorrido-guiado/protocolo.md` (**reglas, las cuatro preguntas por pantalla, formato del informe y tabla de cobertura**) y `docs/pruebas/guia-recorrido-manual-1.0.md` desde `main`. Conduces a Alejandro, que mira tu navegador y te responde. No cambies código ni `lang/`.

**Sitio:** `https://pruebasmoodle.test`, Moodle 4.5, tema `bambuco`, escritorio 1280×800. Restaura primero `snapshot-A` si el sitio no está en ese estado. Usuarios `pilot_*`: contraseñas en el archivo local de la preparación; no las muestres.

## El hilo de la sesión

Laura Gómez, responsable académico del programa Administración de Empresas (101), prepara el programa para el semestre: define sus referentes y resultados de aprendizaje (RAP), arma el plan de estudios, pide al departamento de Ciencias Básicas un curso que no existe, y el gestor curricular verifica el plan. Andrés, del departamento 104, atiende la petición. Hazle la sesión a Alejandro como si él acompañara a Laura durante una mañana de trabajo real: cada pantalla sigue a la anterior porque la persona necesita lo que acaba de hacer.

Alejandro pidió (cierre de la sesión A) que el flujo tenga más lógica de persona: **antes de cada pantalla, di en una frase qué intenta hacer esa persona y por qué**, y al terminar cada paso di a quién le pasa el turno.

## Pantallas, en este orden

Orden: P-040 → P-041 → P-050 → P-052 → P-053 → P-051 → P-054 (la adopción de la revisión de 10401 en el plan, P-055, queda para la sesión C, cuando exista su carta vigente).

| Orden | Pantalla | Usuario(s) | Qué hacer |
| --- | --- | --- | --- |
| 1 | P-040 Referentes curriculares y RAP: lista | pilot_laura | Entra al programa 101: referentes (crea uno) y pestaña RAP. Muestra que Andrés (departamento 104) no tiene referentes. |
| 2 | P-041 Resultados de aprendizaje del programa (RAP): crear, aprobar, relacionar con RAI | pilot_laura | Crea 2 o 3 RAP ficticios coherentes con Administración de Empresas, los relaciona con RAI verificados (si no hay RAI verificados, avisa y pídele a Sofía que verifique uno), los envía a aprobación, los aprueba (acta si la pide) y prueba «nueva revisión» de uno. |
| 3 | P-050 Planes de estudio: lista y creación | pilot_laura | Abre Planes de estudio de 101 (vacío) y crea el plan ficticio «ADM-P2». Muestra la denegación de `pilot_andres` en `plans.php?unitid=2`. |
| 4 | P-052 Asignaturas de la unidad: lista, crear, archivar | pilot_laura | Mira las asignaturas del 101. Luego, como `pilot_andres`, las del 104 (10401, 10402); crea una asignatura nueva ficticia con su código SUI y la archiva con motivo. |
| 5 | P-053 Solicitud de asignatura nueva a un departamento | pilot_laura → pilot_andres | Laura pide al departamento 104 una asignatura nueva y la envía; Andrés la atiende (crea la asignatura desde la petición). Muestra después qué ve Laura. |
| 6 | P-051 Plan: malla, asignaturas, aprobación y verificación | pilot_laura, pilot_sofia, pilot_marta | Laura agrega al plan 10106 y 10401 (esta última como común, sin adoptar revisión todavía: aún no hay carta vigente), remite el plan y lo aprueba con acta PDF ficticia; Sofía lo verifica; Marta lo lee. Recorre las pestañas del plan. |
| 7 | P-054 Prerrequisitos y correquisitos | pilot_laura | Agrega y quita un prerrequisito con el buscador. |

El detalle de cada pantalla (URL, pasos, maqueta, términos y lógica esperada) está en la guía bajo su código `P-xxx`.

## Para cada pantalla

Haz las cuatro preguntas del protocolo. Maquetas de esta sesión: `docs/maquetas/gestion-unidad/`, `docs/maquetas/planes-asignaturas/`. Términos que conviene preguntar en especial: «resultado de aprendizaje del programa (RAP)», «resultado de aprendizaje institucional (RAI)», «referente», «plan de estudios», «malla», «asignatura común», «participación», «verificación del plan», «clasificación vigente / en transición / histórico», «prerrequisito», «créditos», «código SUI».

**Aviso de vocabulario:** Alejandro ya decidió en la sesión A que «asignatura» pasará a «curso» en todo el sistema; sigue usando «asignatura» en tus preguntas (es lo que dice la interfaz hoy) y pregúntale si en cada pantalla hay frases que el cambio rompería o que ya usaba otro término.

## Al terminar

1. Toma el `snapshot-B` (volcado de base y `moodledata`) y dile a Alejandro dónde quedó.
2. Escribe `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-B.md` con la estructura del protocolo (IDs `RB-001`…), incluida la **tabla de cobertura** (R/O/N por pregunta y pantalla), y ábrelo por PR a `main`.
3. Anota en «Estado del sitio al cerrar» qué datos quedaron, para la sesión siguiente.
4. Pregunta a Alejandro: ¿el hilo de la sesión tuvo la lógica que esperaba?, ¿qué cambiaría? Anota la respuesta.
