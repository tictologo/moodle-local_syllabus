# ADR-015 · Plan de estudios con revisiones y participaciones estables

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Q-38: agregar o retirar participaciones o cambiar nivel o carácter abre una revisión de trabajo del plan que se aprueba con PDF; la adopción de una revisión de carta y la contribución a RAP del receptor no cambian la estructura (Q-40, RN-PLA-23). RN-PLA-29: los requisitos pertenecen al plan.

## Decisión

- `local_syllabus_participation` es el vínculo estable plan ↔ asignatura (único por par): guarda la revisión de carta adoptada y es el destino de las contribuciones a RAP.
- `local_syllabus_plan_rev` es la revisión del plan (borrador, pendiente, aprobada, sustituida) con su acta.
- `local_syllabus_plan_entry` es la estructura de cada revisión: participación, nivel y carácter obligatorio o electivo. `local_syllabus_plan_requisite` guarda prerrequisitos y correquisitos de la revisión.
- Una participación está «en el plan» si tiene entrada en la revisión aprobada vigente del plan. Adoptar o contribuir no abre revisión del plan.

## Alternativas descartadas

- Nivel y carácter en la participación con historial: no permite aprobar un conjunto de cambios estructurales con una sola acta.

## Consecuencias

- La aprobación del plan compara la estructura con la revisión anterior para la advertencia de A2 y D-044 b (cambio del total de créditos).
