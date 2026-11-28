# ADR-014 · Estados como constantes y transiciones controladas en servidor

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Contratos §01: la implementación usa transiciones controladas del servidor y no infiere estados por los botones. Las historias fijan estados de carta, plan, entrega, temática, asignación, solicitud y proyecto.

## Decisión

- Cada entidad con estado tiene una clase `\local_syllabus\local\<módulo>\state` con constantes en inglés (`draft`, `pending`, `current`, `historic`…) y un mapa de transiciones permitidas por acción.
- El estado de la asignación (programada, activa, vencida, retirada) **no se guarda**: se calcula de las fechas y la revocación (HU-EQU-06).
- El estado del proyecto no es de Syllabus: lo informa el proveedor (ADR-008).
- Tabla de estados por entidad en `estados.md`.

## Alternativas descartadas

- Columnas booleanas sueltas (aprobado, enviado…): permiten combinaciones imposibles.

## Consecuencias

- Cada transición inválida tiene prueba negativa.
