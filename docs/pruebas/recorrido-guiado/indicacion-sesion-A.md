# Indicación para Antigravity · recorrido guiado, sesión A (catálogos, unidades y equipo)

**Estado:** LISTA para pegar en Antigravity, después de la preparación (`indicacion-preparacion.md`). Es la sesión piloto: al terminar, Alejandro dice si el formato de preguntas le sirve y se ajusta antes de B a F. Alejandro la pega tal como queda.

---

Eres revisor de interfaces y pruebas exploratorias del plugin Moodle `local_syllabus` 1.0.1. Sigue `AGENTS.md`, lee `docs/pruebas/recorrido-guiado/protocolo.md` (**reglas, las cuatro preguntas por pantalla y formato del informe**) y `docs/pruebas/guia-recorrido-manual-1.0.md` desde `main`. Hoy conduces a Alejandro por la **sesión A**: la mantiene él, que mira tu navegador y te responde. No cambies código.

**Sitio:** `https://pruebasmoodle.test`, Moodle 4.5, tema `bambuco`, escritorio 1280×800. Usuarios `pilot_*` (contraseñas en el archivo local que dejó la preparación; no las muestres).

**Pantallas de la sesión** (todas con sus pasos, maqueta y términos en la guía; síguelas en este orden):

| Orden | Pantalla | Usuario | Qué hacer (resumen; el detalle está en la guía) |
| --- | --- | --- | --- |
| 1 | P-001 Inicio | `pilot_sofia`, luego `pilot_tomas`, `pilot_laura`, `pilot_andres`, `pilot_marta` | Abre `index.php` con cada uno y muestra qué módulos ve cada rol (matriz del §4 de la guía). Pregunta 2 solo una vez, comparando los cinco. |
| 2 | P-010 Catálogos: lista | `pilot_tomas` | Recorre cada tipo de catálogo. Luego muestra la misma pantalla como `pilot_sofia` (ve botones distintos). |
| 3 | P-011 Catálogos: crear y verificar | `pilot_tomas`, `pilot_sofia` | Tomás crea un elemento ficticio (si falta, una **tipología de recurso**, que necesitará la sesión D); Sofía lo verifica y luego lo marca con observaciones; vuelve a verificarlo. |
| 4 | P-020 Lista de unidades | `pilot_sofia`, `pilot_laura` | Filtros y búsqueda; compara lo que ve Laura. |
| 5 | P-021 Crear unidad | `pilot_sofia` | Crea un **programa**, un **departamento** y un **programa de educación continua** ficticios; compara los campos que pide cada uno. Prueba un código repetido. |
| 6 | P-022 Ficha de la unidad | `pilot_sofia`, `pilot_laura`, `pilot_marta` | Pestañas Resumen, Registro calificado e Historial de la unidad 101. Registra un vencimiento dentro de ~10 meses en la unidad 101 y muestra el aviso. |
| 7 | P-023 Archivar y reactivar | `pilot_sofia` | Con una de las unidades nuevas: archiva (motivo), reactiva (motivo) y muestra el mensaje de eliminar con dependencias. |
| 8 | P-024 Categorías Moodle | `pilot_sofia` | Vincula y desvincula una categoría. |
| 9 | P-030 Responsable, suplencia, supervisores | `pilot_sofia` | En una unidad nueva asigna un responsable y un supervisor (usuarios ficticios de Moodle); prueba la suplencia con fechas y el intento de asignarse a sí misma. |
| 10 | P-031 Equipo de la unidad | `pilot_andres` | **Importante:** en la unidad 104 crea asignaciones con vigencia actual (inicio hoy, fin dentro de 30 días): `pilot_carlos` como colaborador de cartas de 10401 y `pilot_julian` como colaborador de insumos de 10401. Prueba «Ampliar plazo» y «Retirar» sobre una asignación de prueba, y los filtros por estado. Termina con Carlos y Julián vigentes. |
| 11 | P-002 Mi trabajo | `pilot_carlos`, `pilot_julian` | Ahora sí deben ver su asignación activa y el enlace. |

**Para cada pantalla** haz las cuatro preguntas del protocolo (lenguaje, lógica, interfaz con la maqueta correspondiente, abierta). Las maquetas de esta sesión: `docs/maquetas/inicio-programas/`, `docs/maquetas/gestion-unidad/`, `docs/maquetas/equipo-academico/`, `docs/maquetas/transversal/`. La pregunta 3 puede ir más rápida en las pantallas de formulario.

**Dónde pueden surgir dudas de lenguaje** (pregunta en especial): «unidad» frente a «programa/departamento», «responsable académico», «suplente», «supervisor académico», «decanatura», «gestor curricular», «registro calificado», «catálogos institucionales», «verificado», «sede/centro regional».

**Al terminar:**
1. Toma el `snapshot-A` (volcado de base y `moodledata`) y dile a Alejandro dónde quedó.
2. Escribe el informe `docs/revisiones/antigravity/AAAA-MM-DD-recorrido-A.md` con la estructura del protocolo y ábrelo por PR.
3. Pregunta a Alejandro, al final, y anota: ¿el ritmo y las preguntas le sirvieron?, ¿qué quitaría o añadiría?, ¿cuántos minutos duró?
