# Syllabus · local_syllabus

Plugin local de Moodle para la Universidad Católica Luis Amigó. Gestiona programas y departamentos, planes de estudio, cartas descriptivas, alineación curricular, insumos académicos, equipo académico, aprobaciones y solicitudes de virtualización hacia CREA. Lema: *el programa prepara y aprueba; CREA transforma y produce.*

## Etapa actual

**Etapa 1 · ingeniería de requisitos (30 nov – 11 dic 2026).** No se escribe código del plugin hasta que Alejandro apruebe requisitos y diseño (Puerta 3). Fases y puertas: `docs/README.md`.

## Reglas permanentes

1. **Compatibilidad 4.5 → 5.3.** Base: Moodle 4.5. Cada liberación se verifica también en Moodle 5.3; lo que no funcione se registra en `docs/hoja-de-ruta-5.3.md`. No se libera sin una de las dos cosas.
2. **Batería oficial de Moodle en verde.** Ningún merge a `main` sin la batería completa de moodle-plugin-ci en verde en toda la matriz 4.5 + 5.3 (phplint, phpcs y phpdoc sin advertencias, validate, savepoints, mustache, grunt, PHPUnit, Behat). Detalle: `docs/calidad/bateria-pruebas.md`. Nunca se desactiva una prueba para obtener verde.
3. **Normativa colombiana.** Toda regla de negocio u operación se coteja con la normativa vigente de educación superior (Ley 30/1992, Ley 1188/2008, Decreto 1075/2015 modificado por 1330/2019, Decreto 0529/2024, resoluciones y guías del MEN). Si algo no está alineado, **alertar a Alejandro** con la norma, el punto y la decisión que debe tomar. No resolverlo en silencio ni afirmar contenido normativo sin verificarlo.
4. **Prevalencia de fuentes:** `docs/requisitos/decisiones.md` > RN v2.0 (`docs/fuentes/rn/`) > `docs/fuentes/documento-maestro.md` > prototipo HTML.
5. **Vocabulario:** usar solo los términos canónicos de `docs/requisitos/glosario.md` (p. ej. "responsable académico", nunca "director"; "versión curricular" = letra, "revisión" = número interno).
6. **No inventar datos oficiales.** Los datos de prueba son ficticios pero curricularmente coherentes (D-005) y se marcan como ficticios.
7. **Las fuentes no se editan.** `docs/fuentes/` es una transcripción; los cambios van al registro de decisiones y al catálogo depurado.
8. **Memoria compartida.** `docs/contexto-proyecto.md` es la memoria legible por Codex y Antigravity. Cada vez que guardes algo relevante en la memoria de Claude, refléjalo también ahí. Los agentes externos siguen `AGENTS.md` y entregan sus informes en `docs/revisiones/<herramienta>/`; revísalos y lleva sus propuestas al registro de decisiones.
9. **Hoja de ruta del MVP.** `docs/hoja-de-ruta.md` es la fuente de verdad del avance (sesiones S1 a S14). Cada sesión de desarrollo empieza leyéndola junto con el último traspaso, y no se da por cerrada sin pasar por el agente `seguimiento` y actualizar también el documento de la hoja de ruta que comenta Alejandro. Cada prueba cita los criterios que cubre (`Criterios: CA-XXX-NN.N` en PHPUnit; `@hu_xxx_nn` en Behat).

## Convenciones técnicas (para cuando empiece el código)

- Componente `local_syllabus`; solo APIs públicas de Moodle (DML, XMLDB, Forms, Access, File, Messaging, Task, Events, Privacy, Hooks). No modificar core.
- Código compatible con PHP 8.1 (mínimo de Moodle 4.5) y probado hasta PHP 8.4 (Moodle 5.3 exige 8.3+); plantillas Mustache y JS que funcionen con Bootstrap 4.6 (Moodle 4.5) y Bootstrap 5 (Moodle 5.x): interacción con módulos JS de Moodle (`core/modal_form`, `core/notification`…), sin atributos `data-bs-*` ni `data-toggle` fijos en plantillas; si hace falta uno, el renderer pasa el prefijo según la rama (D-045, ADR-012); nada que dependa de la ruta física del plugin (5.1+ usa `public/`).
- Permiso efectivo evaluado en servidor en cada operación: usuario activo + capability + asignación vigente + ámbito + acción + estado del registro.
- Plugin hermano **Virtualización** (en diseño paralelo, D-004): se integra por API PHP pública y eventos de Syllabus, nunca leyendo tablas del otro.
- Strings en `lang/en` y `lang/es`; código, clases y tablas en inglés; términos del dominio en español en la interfaz.
- PHPUnit y Behat para cada historia; pruebas negativas de permisos, vencimiento y concurrencia.

## Mapa del repositorio

| Ruta | Contenido |
| --- | --- |
| `docs/fuentes/` | Línea base v13 transcrita: maestro, 283 RN por bloque, contratos y escenarios, originales. |
| `docs/requisitos/` | Glosario, registro de decisiones y, en adelante, catálogo RN depurado, historias y matriz de trazabilidad. |
| `docs/diseno/` | (Fase 3) ADR, ERD, diccionario, capabilities, servicios, eventos y contrato con Virtualización. |
| `.claude/agents/` | Agentes especializados del proyecto. |
| `AGENTS.md`, `GEMINI.md` | Instrucciones para Codex y Antigravity. |
| `docs/contexto-proyecto.md` | Memoria compartida del proyecto para todos los agentes. |
| `docs/revisiones/`, `docs/maquetas/` | Informes de Codex/Antigravity y maquetas. |

## Agentes

| Agente | Cuándo usarlo |
| --- | --- |
| `analista-requisitos` | Depurar RN, preguntas, historias y criterios. |
| `arquitecto-moodle` | ADR, modelo de datos, APIs, compatibilidad 5.3. |
| `desarrollador` | Implementar una historia aprobada (solo después de la Puerta 3). |
| `ingeniero-pruebas` | Escribir PHPUnit/Behat desde los criterios. |
| `control-calidad` | Revisar cada PR antes del merge. |
| `seguimiento` | Al cerrar cada sesión: verificar con evidencia lo hecho y actualizar `docs/hoja-de-ruta.md`. |

Codex y Antigravity participan como revisores alternos y generadores (ver `docs/README.md`); sus aportes entran por PR o por el registro de decisiones.

## Ahorro de contexto

Cargar solo los archivos del bloque en curso. Citar RN por ID en lugar de copiarlas. No leer los PDF de `originales/` salvo duda de transcripción.
- Un hilo o sesión por tarea. Al cerrar un bloque, o hacia los 150 000 tokens de contexto, hacer traspaso con la skill `traspaso` y seguir en uno nuevo.
- Modelo y esfuerzo: Sonnet con esfuerzo medio por defecto; Opus o esfuerzo alto solo para arquitectura, seguridad, normativa y revisión de PR. Cada agente declara los suyos.
- RN, decisiones, glosario e historias se leen literales, por rangos. No depurar reglas a partir del resumen de un modelo auxiliar (p. ej. el plugin local input-router).
- Navegador: leer el texto o la estructura de la página; capturar pantalla solo para verificar aspecto visual, a escala reducida.
