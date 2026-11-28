# Diseño técnico · Fase 3

Diseño de `local_syllabus` para la Puerta 3 (28 nov 2026). Alejandro aprobó el diseño el 28 nov 2026 (D-046); D-047 fija el nombre del tercer tipo de unidad: programa de educación continua. Base: historias de la Puerta 2 (`../requisitos/historias/`), decisiones D-001 a D-047 y documento maestro (cap. 05, 07, 14 y 15).

| Documento | Contenido |
| --- | --- |
| [adr/](adr/) | 15 decisiones de arquitectura (ADR-001 a ADR-015). |
| [erd.md](erd.md) | Diagrama entidad-relación por grupo (Mermaid). |
| [diccionario-datos.md](diccionario-datos.md) | 36 tablas con campos, tipos, claves e índices, y la justificación de cada tabla. |
| [../../db/install.xml](../../db/install.xml) | XMLDB del plugin (fase 4). Lo genera `xmldb/generar.py` directamente en `db/`; `tests/install_test.php` lo verifica contra cada motor. |
| [xmldb/esquema.py](xmldb/esquema.py) | Fuente única del modelo. `python3 xmldb/generar.py .` (desde `docs/diseno/`) regenera el diccionario, el ERD y `db/install.xml`. |
| [notas-bd-produccion.md](notas-bd-produccion.md) | Notas abiertas para la revisión de la base de datos en producción (índices, crecimiento, MUC, motores). |
| [estados.md](estados.md) | Estados y transiciones por entidad. |
| [capabilities.md](capabilities.md) | Regla de permiso efectivo, capabilities, roles de asignación y matriz de permisos. |
| [servicios-y-eventos.md](servicios-y-eventos.md) | Servicios de dominio, API pública, hooks, eventos, mensajes, tareas y ajustes. |
| [contrato-virtualizacion.md](contrato-virtualizacion.md) | Contrato 1.1.0 con el plugin Virtualización (D-048 a D-054), incluido el proveedor simulado del MVP. |
| [amenazas.md](amenazas.md) | Amenazas y controles. |
| [compatibilidad-5.3.md](compatibilidad-5.3.md) | Análisis 4.5 → 5.3 verificado en el código fuente; entradas en `../hoja-de-ruta-5.3.md`. |
| [../integracion/](../integracion/) | Paquete de decisiones, respuestas y resumen de cambios 1.1.0 para el agente de Virtualización. |
| [guia-diseno/](guia-diseno/) | Guía de diseño de interfaces v0.4 (frente de maquetas). |

Para editar el modelo de datos se cambia `xmldb/esquema.py` y se regenera; no se editan a mano los tres archivos generados.
