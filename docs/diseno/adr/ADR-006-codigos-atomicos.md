# ADR-006 · Generación atómica de códigos de unidad, asignatura y versión

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

RN-PRO-04, RN-PLA-19, RN-CAR-32, D-018, Q-43 y CA-18: códigos únicos sin duplicados ante concurrencia. Unidad: 3 dígitos desde 101. Asignatura: código de unidad + 2 dígitos (99 por unidad). Versión: letras A–Z sin Ñ y luego AA, AB…

## Decisión

- El consecutivo se toma dentro de una transacción bajo lock (`code-unit`, `code-subject-<unidad>`, `letter-<carta>`) y se respalda con índice único en base de datos (`unit.code`, `subject.code`, `syllabus_rev (syllabusid, letter, revnum)`).
- `unit.lastsubjectseq` guarda el último consecutivo; al llegar a 99 se bloquea la creación con aviso hasta que el gestor curricular registre un nuevo código de unidad (Q-43).
- La letra definitiva y el número de revisión se asignan al aprobar (HU-CAR-10); la revisión de trabajo muestra un identificador provisional.

## Alternativas descartadas

- Secuencias nativas de la base de datos: no son portables entre los motores que soporta Moodle mediante XMLDB.

## Consecuencias

- Prueba de concurrencia en PHPUnit con dos transacciones simuladas y comprobación del índice único.
