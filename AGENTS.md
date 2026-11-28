# AGENTS.md · Instrucciones para agentes externos (Codex, Antigravity y otros)

Este repositorio es el plugin **Syllabus** (`local_syllabus`) para Moodle 4.5+. Lo coordina Claude Code; tú participas como **revisor alterno o generador** en tareas que Alejandro te asigne. Escribe en español.

## Lee primero (en este orden, solo lo necesario)
1. `docs/contexto-proyecto.md`: memoria compartida del proyecto (estado, reglas, decisiones resumidas).
2. `docs/requisitos/decisiones.md`: decisiones vigentes; prevalecen sobre todo lo demás.
3. `docs/requisitos/glosario.md`: términos canónicos obligatorios.
4. Solo los archivos del bloque de tu tarea en `docs/fuentes/rn/` o `docs/requisitos/`.

No leas los PDF de `docs/fuentes/originales/` salvo que la tarea lo pida.

## Reglas que no se negocian
- **Etapa actual: requisitos.** No escribas código del plugin hasta que `docs/contexto-proyecto.md` indique que la Puerta 3 está aprobada.
- **Compatibilidad:** Moodle 4.5 base, verificado en 5.3. Solo APIs públicas de Moodle, sintaxis PHP 8.1 compatible hasta 8.4, interfaz compatible con Bootstrap 4.6 y 5 mediante módulos JS de Moodle (D-045), Hooks API, sin modificar core.
- **Batería oficial en verde:** todo código debe pasar moodle-plugin-ci completo (phplint, phpcs y phpdoc sin advertencias, validate, savepoints, mustache, grunt, PHPUnit, Behat) en la matriz 4.5 + 5.3. Ver `docs/calidad/bateria-pruebas.md`.
- **Normativa colombiana:** si algo que revisas o propones choca con la normativa de educación superior (MEN), márcalo como `ALERTA NORMATIVA` con la norma y el punto.
- **No inventes datos oficiales.** Los datos de prueba son ficticios y se marcan como tales.

## Qué puedes y qué no puedes tocar

| Puedes | No puedes |
| --- | --- |
| Crear tu informe en `docs/revisiones/<herramienta>/AAAA-MM-DD-<tema>.md` | Editar `CLAUDE.md`, `.claude/` ni la memoria de Claude |
| Proponer cambios por PR en una rama `codex/...` o `antigravity/...` | Editar `docs/fuentes/` (es transcripción fija) |
| Maquetas HTML en `docs/maquetas/` (Antigravity) | Cambiar `docs/requisitos/decisiones.md` directamente: propón la decisión en tu informe |
| Código repetitivo cuando se te pida explícitamente (strings, `db/access.php`, privacy) | Mezclar varias tareas en un PR |

Si necesitas una decisión, escríbela como pregunta en tu informe; Claude la lleva al registro y Alejandro decide.

## Tareas típicas

**Codex**
- Revisión cruzada del catálogo depurado de reglas: ¿se perdió alguna intención de la v13? ¿hay contradicciones?
- Revisión independiente de cada PR: seguridad Moodle, estándares, compatibilidad 5.3.
- Generación de código repetitivo cuando se pida.

**Antigravity**
- Maquetas por pantalla a partir de `docs/fuentes/originales/Silabus_Prototipo_v13.html`, corrigiendo las inconsistencias listadas en `docs/contexto-proyecto.md`.
- Pruebas exploratorias en el Moodle 4.5 local con cada perfil, con evidencia (capturas) en tu informe.

## Formato de informe
Encabezado con fecha, herramienta, tarea y archivos revisados; luego hallazgos numerados con severidad (bloqueante, mayor, menor), ubicación (archivo o RN) y recomendación; al final, preguntas para Alejandro.
