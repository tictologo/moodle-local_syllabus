# ADR-013 · Catálogos: tabla común para listas simples y tablas propias para referentes

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

ADR-17 del maestro: catálogos relacionales para referencias persistentes y configuración para parámetros simples; evitar EAV. D-023 y Q-44: el administrador técnico carga, el gestor curricular verifica, un elemento sin verificar no se elige.

## Decisión

- `local_syllabus_catalog_item` para listas con la misma forma (tipo de programa académico, modalidad, lugar, unidad académica, tipo de curso, estructura de plan, estrategia de evaluación, tipología de recurso, subtipo de formación no formal): tipo, código estable, nombre, descripción, documento de origen, estado de verificación y estado activo/archivado. Columnas fijas, no EAV.
- RAI y RAP en `local_syllabus_outcome` + `local_syllabus_outcome_rev`, porque tienen revisiones y relaciones (RAI-RAP, carta).
- Listas cerradas que gobiernan reglas del código (tipos de intervención, criterios de la rúbrica, estados) son constantes de clase, no catálogo.
- Parámetros simples (zona horaria, días de recordatorio, antelación del registro calificado, proveedor simulado) en `settings.php` (`get_config('local_syllabus', …)`).

## Alternativas descartadas

- Una tabla por catálogo: nueve tablas casi idénticas.

## Consecuencias

- Los elementos se archivan, nunca se borran, para que las revisiones históricas sigan resolviendo sus referencias.
