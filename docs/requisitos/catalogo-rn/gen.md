# Catálogo depurado · RN-GEN · Principios generales

Fuente: `docs/fuentes/rn/gen.md` (15 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 15 RN · vigente 11 · ajustada 2 · fusionada 2 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-GEN-01 | ajustada por D-008 | Syllabus funciona como plugin local de Moodle (componente `local_syllabus`), con base Moodle 4.5 y verificación de cada liberación en Moodle 5.3. | D-008 añade la verificación 5.3 (ADR-01). Nombre según D-006, aún **Propuesta** (P-01). |
| RN-GEN-02 | vigente | Todos los usuarios acceden con su cuenta institucional de Moodle. | Coherente con RN-EQU-01 y RN-EQU-22. |
| RN-GEN-03 | vigente | La unidad (programa o departamento) es la unidad principal de gestión y responsabilidad. | Término "unidad" del glosario. |
| RN-GEN-04 | vigente | La vinculación con categorías Moodle (oferta, diseño, semilla, histórico) se configura cuando aplique; no otorga autoridad curricular ni condiciona el registro inicial. | Coherente con RN-EQU-03. Vacío: cuándo "aplica" y quién la configura (ver README, V-11). |
| RN-GEN-05 | vigente | La aprobación en Syllabus corresponde al responsable académico asignado explícitamente a la unidad propietaria; no sustituye decisiones de órganos curriculares institucionales. | "Oficialización" → "aprobación" (glosario). Autoridad formal: el comité curricular aprueba y el acta respalda la vigencia (D-016). |
| RN-GEN-06 | fusionada con RN-APR-04 | Integrada en RN-APR-04. | Duplicado: RN-APR-04 es más completa (guardar, finalizar o revisar ≠ aprobar). |
| RN-GEN-07 | vigente | Los registros aprobados y usados como referencia histórica se conservan íntegros. | Sin anonimizar ni seudonimizar entregables y evidencias, por instrucción jurídica (D-038). |
| RN-GEN-08 | vigente | Toda operación comprueba ámbito, capability, asignación vigente, fechas de autorización y estado del registro. | Principio rector; el detalle operativo está en RN-EQU-22 (que absorbe RN-APR-05). |
| RN-GEN-09 | vigente | Los cambios relevantes, aprobaciones, devoluciones y envíos son trazables. | Detallado por RN-APR-15, RN-CAR-39, RN-SOL-18. |
| RN-GEN-10 | vigente | La información registrada en Syllabus no modifica automáticamente el currículo oficial de otros sistemas institucionales. | Base para la alerta normativa de RN-CAR-53. |
| RN-GEN-11 | fusionada con RN-APR-20 | Integrada en RN-APR-20. | Duplicado: RN-APR-20 enumera revisión técnica, indicadores e IA. |
| RN-GEN-12 | ajustada por D-004 | Syllabus y Virtualización son plugins independientes; se integran por API PHP pública de Syllabus y eventos, sin lecturas directas de tablas del otro plugin. | D-004: diseño en paralelo y dependencia probable Virtualización → Syllabus (dirección por confirmar antes de la primera liberación; P-11). |
| RN-GEN-13 | vigente | Se separan los tiempos de preparación académica, recepción/espera y producción efectiva de CREA; la elaboración de insumos no consume tiempo de producción. | Coherente con RN-SOL-28. |
| RN-GEN-14 | vigente | La preparación no reserva posición en la cola. La meta de cerca de un mes de producción depende del alcance y la capacidad; no es un SLA automático. | Solapa con RN-SOL-08 y RN-SOL-30 (se conservan: distinto nivel). |
| RN-GEN-15 | vigente | Módulos: Programas, Planes de estudio, Cartas descriptivas, Insumos académicos, Solicitudes de virtualización y Seguimiento; Equipo académico y Aprobaciones son transversales. | Coincide con el glosario. |
