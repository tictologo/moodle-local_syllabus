# ADR-004 · Identidad estable separada de revisiones inmutables

**Estado:** Aceptada (D-046, 28 nov 2026).

## Contexto

ADR-05, ADR-11 y ADR-20 del maestro; D-010, D-011, D-013, D-014, D-024. La asignatura es una identidad con código de 5 dígitos; su carta tiene versiones curriculares (letra) y revisiones (número); lo aprobado no se modifica; insumos, paquetes y planes receptores fijan revisiones exactas. Q-38 aplica lo mismo a los planes de estudio.

## Decisión

- Pares identidad/revisión: `subject` ↔ `syllabus` ↔ `syllabus_rev`; `plan` ↔ `plan_rev`; `outcome` ↔ `outcome_rev` (RAI y RAP).
- Una revisión aprobada o histórica es inmutable: el servicio rechaza cualquier escritura y las pruebas lo verifican (CA-CAR-17). Solo existe una revisión de trabajo por carta y por plan (índice y comprobación bajo lock).
- Los componentes de la carta (objetivos, competencias, temáticas, fuentes, estrategias) son filas tipadas de `syllabus_item` ligadas a una revisión, con `logicalkey` (UUID) que se copia al abrir una nueva revisión. Los objetivos llevan además `essential` (1 esencial, 0 transversal, D-050) y `cognitivelevel` (nivel de Bloom, nulo si la revisión es anterior a D-049). La clave lógica permite comparar revisiones (HU-CAR-13), migrar desarrollos temáticos (HU-INS-13, D-013) y proponer contribuciones al adoptar (Q-40).
- Las relaciones solo unen componentes de la misma revisión; las referencias externas (RAI/RAP) apuntan a una revisión exacta de `outcome_rev`.
- Lo que cambia sin nueva revisión (adopción de una revisión por una participación, contribuciones a RAP del receptor) vive en tablas propias con historial.

## Alternativas descartadas

- Una tabla por tipo de componente (8 tablas de carta del antecedente): más columnas específicas, pero comparación y migración por clave lógica se repiten en cada una.
- Versionar por copia JSON de la carta completa: sencillo de fijar, pero impide relaciones N:M consultables y la matriz de articulación.

## Consecuencias

- Abrir una revisión copia todas las filas de la vigente; el volumen esperado (decenas de componentes por carta) lo hace barato.
- La huella de contenido (ADR-005) se calcula sobre la revisión completa con sus relaciones.
