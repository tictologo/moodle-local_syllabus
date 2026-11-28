# ADR-009 · Paquete académico como instantánea versionada de referencias

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Contratos §05 y CA-14: el paquete fija carta, contexto, fuentes, archivos e insumos; una nueva revisión no altera el aceptado; solo una adopción explícita genera una versión nueva (HU-SEG-08).

## Decisión

- `local_syllabus_package` guarda, por ítem de solicitud y versión, una instantánea JSON: identificadores de revisiones inmutables (carta, entrega, RAI/RAP), más copia de los datos que siguen siendo mutables (contextos de uso, adopciones y contribuciones a RAP del receptor, datos de la solicitud). Incluye la huella del conjunto y la versión del esquema del paquete.
- La API arma el paquete completo leyendo las revisiones referenciadas, que no cambian; no se duplica su contenido.
- Una adopción explícita crea la versión siguiente y conserva la anterior.

## Alternativas descartadas

- Copia física completa en JSON o PDF: duplica datos inmutables y deja al DI sin relaciones navegables.

## Consecuencias

- El paquete es pequeño y su reconstrucción es determinista, lo que permite probar CA-GEN-08.1 comparando huellas.
