# Documentación de Syllabus

## Plan de la etapa 1

| Fase | Fechas | Entregables | Responsables | Puerta de salida |
| --- | --- | --- | --- | --- |
| 1 · Descubrimiento | 30 nov – 1 dic | Fuentes en Markdown, glosario, inventario RN con duplicados y contradicciones, registro de decisiones con preguntas agrupadas | `analista-requisitos`; Codex revisa que no se pierdan reglas | **Puerta 1 (1 dic):** decisiones críticas tomadas (identidad compartida, insumos ante cambio de carta, autoridad y suplencias) |
| 2 · Requisitos | 2 – 4 dic | Épicas e historias por módulo con Given/When/Then; matriz RN → historia → criterio | `analista-requisitos` + `ingeniero-pruebas`; Codex revisión cruzada | **Puerta 2 (4 dic):** historias y criterios revisados por Alejandro |
| 3 · Maquetas y diseño | 7 – 9 dic | Maquetas por pantalla (Antigravity, sobre el prototipo v13); ADR, ERD, diccionario, XMLDB, capabilities, eventos, contrato con Virtualización, análisis 5.3 | `arquitecto-moodle`; Antigravity | — |
| 4 · Validación | 10 – 11 dic | Trazabilidad completa, backlog priorizado del Incremento A, esqueleto del plugin y CI 4.5 + 5.3 sin lógica de negocio | `control-calidad`, `arquitecto-moodle` | **Puerta 3 (11 dic):** requisitos y diseño aprobados → empieza el Incremento A |

## Herramientas externas

- **Codex:** revisión cruzada del catálogo RN depurado y de cada PR; generación de código repetitivo (strings, `db/access.php`, `db/events.php`, `classes/privacy/provider.php`, plantillas).
- **Antigravity:** maquetas por pantalla con su navegador integrado; pruebas exploratorias en el Moodle 4.5 local con cada perfil; lecturas masivas del core.
- **Regla:** las reglas de negocio y el diseño tienen un solo dueño (Claude, con aprobación de Alejandro). Los aportes externos entran por PR o por el registro de decisiones.

## Estructura

- `fuentes/` · línea base v13 (no se edita).
- `requisitos/` · glosario, decisiones, catálogo depurado, historias, matriz.
- `diseno/` · fase 3. Ya contiene la guía de diseño de interfaces y la plantilla base de maquetas (`diseno/guia-diseno/`).
