# ADR-010 · Historial propio inmutable y proveedor de privacidad según D-038

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

RN-GEN-07 y RN-APR-15 piden conservación íntegra de autoría y decisiones. El registro de Moodle (logstore) puede purgarse por configuración del sitio. D-038 y Q-53: los entregables y evidencias no se borran ni seudonimizan; lo que no es evidencia sí.

## Decisión

- `local_syllabus_history` registra cada cambio de datos y cada transición con actor, calidad, entidad, unidad, acción, huella anterior y nueva y detalle JSON. No tiene interfaz de borrado.
- Además se disparan eventos de Moodle para el registro estándar y para Virtualización.
- Proveedor `classes/privacy/provider.php` (metadata + `core_userlist_provider` + `plugin\provider`): exporta todos los datos del usuario; `delete_data_for_user` solo borra preferencias, recordatorios enviados y comentarios privados nunca compartidos; conserva autoría, decisiones, revisiones y entregas, y lo declara en las cadenas de metadatos con la referencia a D-038.

## Alternativas descartadas

- Confiar solo en el logstore: no garantiza conservación.

## Consecuencias

- Volumen moderado (una fila por operación); índices por entidad y por unidad.
- El área jurídica ya validó la base (D-038); cualquier cambio se registra como decisión.
