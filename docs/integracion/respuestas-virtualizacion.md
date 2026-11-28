> **Superado:** Alejandro decidió el 28 nov 2026 (D-048 a D-054). Ver `resumen-cambios-1.1.0.md`.

# Respuestas de Syllabus a la retroalimentación de Virtualización (contrato 1.0.0)

Fecha: 28 nov 2026. Contrastado con `docs/diseno/` (diccionario de datos, ADR-004, capabilities, servicios y eventos, contrato) y el catálogo RN de `main`. Ninguna respuesta modifica el contrato 1.0.0: lo que exige cambio queda como **propuesta** que decide Alejandro, se registra en `decisiones.md` y sube la versión de la API. Nota: los DTO se fijan a nivel de campo en el esqueleto de la fase 4; hoy el contrato define bloques y campos principales, no clases finales.

## Confirmaciones de arquitectura
Coinciden con el contrato (ítem admitido como origen, `requestitemid` como clave, cola/proyectos/curso de Virtualización, paquete inmutable con adopción explícita). Dos requieren decisión de Alejandro, no de los agentes: **ratificar la dependencia Virtualización → Syllabus** (D-004, sigue «por confirmar antes de la primera liberación») y **adoptar los estándares técnicos de Syllabus** (compatibilidad 4.5 → 5.3, batería moodle-plugin-ci, D-045), que Syllabus recomienda.

## Preguntas

**1. DTO de objetivo: ¿identificador estable, verbo principal y nivel de Bloom?**
- Identificador estable: **sí**. Cada objetivo es un componente de la revisión con `logicalkey` (UUID) estable entre revisiones.
- Verbo principal y nivel cognitivo de Bloom: **no existen en el modelo.** El objetivo tiene enunciado (`title`), descripción y la marca esencial/complementario. Tampoco hay RN que los exija. Añadirlos sería un cambio al modelo, a las RN de la carta y a la validación; requiere decisión de Alejandro y cotejo con la guía curricular institucional. Virtualización no debe asumir que vienen.

**2. ¿Se distinguen objetivos esenciales y transversales? ¿Cuáles originan módulos?**
- Syllabus distingue **esenciales y complementarios** (RN-CAR-10; toda carta tiene al menos un esencial, RN-CAR-11). **«Transversal» no existe** como categoría. Si Virtualización necesita esa distinción, es un cambio de modelo a decidir.
- Syllabus **no define módulos de aprendizaje**: eso es diseño de Virtualización. Como base, cada objetivo esencial está respaldado por al menos una temática final (RN-CAR-20) y todo objetivo está cubierto por una estrategia de evaluación antes de aprobar (RN-CAR-24); las relaciones temática → objetivo y estrategia → objetivo viajan en el bloque Relaciones y Evaluación.

**3. ¿Dedicación solo por curso o por objetivo?**
**Solo por curso** (créditos, horas de acompañamiento docente, trabajo independiente y total, con la regla de 48 h por crédito, D-021; RN-CAR-55). Los objetivos y temáticas **no tienen horas** en el modelo.

**4. ¿Identidad lógica estable de temáticas y objetivos entre revisiones?**
**Sí**, para todos los componentes (objetivos, competencias, temáticas, fuentes, estrategias): `logicalkey` se copia al abrir una nueva revisión (ADR-004) y es la base de la comparación de revisiones, la migración de desarrollos temáticos (D-013) y la clave `elementkey` de la novedad. Un componente nuevo recibe una clave nueva; uno eliminado y recreado, también.

**5. ¿Cómo se autoriza `package::adopt` y qué capability?**
**Vacío abierto**: el contrato exige que Syllabus verifique revisión aprobada y misma asignatura y registre quién, cuándo y por qué, pero **no define la capability** (la matriz de capabilities no la incluye; CA-SEG-08.4 la presupone). *Propuesta para decisión:* capability de sistema `local/syllabus:adoptpackage` (sin arquetipo por defecto, evaluada con `doanything = false`), que Virtualización concede a su rol de gestión de proyectos; la API evalúa esa capability sobre el `userid` que Virtualización informa como actor.

**6. ¿La asociación proyecto–ítem es solo `requestitemid`?**
Desde Syllabus **no hace falta registro adicional**: Syllabus no guarda proyectos; Virtualización mantiene su propia tabla con `requestitemid` único. Pendiente: CA-SOL-10.6 dice que Syllabus rechaza asociar un proyecto a una solicitud no admitida, pero la API 1.0.0 no tiene comando de «registrar proyecto». *Propuesta:* basta la clave y esa validación la hace Virtualización (solo crea proyectos de ítems devueltos por `request::get_admitted`); si Alejandro quiere confirmación en Syllabus, se añade un comando opcional en una versión menor.

**7. ¿Cómo se autoriza `request::get_admitted` desde tareas programadas?**
**Vacío abierto**: el método no recibe `userid` y la regla «los métodos de sistema exigen que Virtualización declare la operación en el hook de acceso» no está especificada. *Propuesta:* capability de sistema `local/syllabus:readadmitted` (sin arquetipo) que se evalúa sobre un usuario de servicio que Virtualización configura, o un parámetro explícito de contexto de tarea; se cierra en el esqueleto de la fase 4 y se documenta en el contrato.

**8. ¿`project_access_requested` admite revisión pedagógica y validación disciplinar? ¿Qué granularidad?**
Syllabus **no conoce perfiles**: el hook recibe `userid` y `requestitemid` y responde sí/no. Si Virtualización responde sí para esos perfiles, tendrán acceso. La granularidad es **todo o nada, solo lectura, del paquete del ítem y de las revisiones que contiene** (D-035). No hay acceso parcial (p. ej. solo insumos). Ojo: el «revisor disciplinar» de Syllabus (D-028) es otro rol, interno a una entrega de insumos, y no se debe confundir. Una granularidad más fina (por bloque o con perfil) sería un cambio aditivo propuesto para 1.1.0.

**9. ¿Varias novedades simultáneas con una sola propiedad `novelty`?**
**Limitación real del contrato 1.0.0** (una novedad por ítem; HU-SEG-07 y la tabla simulada asumen una). *Propuesta aditiva (versión menor 1.1.0):* nuevo campo `novelties` (lista, cada una con identificador propio, elemento, clave lógica, revisión, motivo, responsable y estado); `blocked` es verdadero si alguna está abierta y es bloqueante; `novelty` se conserva como alias de la primera durante el periodo de convivencia. Requiere ajustar HU-SEG-07, el proveedor simulado y su tabla.

**10. ¿Transición del proveedor simulado al real, con proyectos no conciliados?**
Definido: al instalar Virtualización se desactiva `simulatedtracking`; `sim_state` queda como histórico y se elimina en una versión posterior; todo dato simulado lleva `origin = simulated`. **No definido:** la conciliación. *Propuesta:* (a) Virtualización lee los ítems admitidos con `request::get_admitted(0)` y crea o descarta sus proyectos; (b) un ítem sin proyecto real responde «no disponible», nunca el estado simulado ni inferido; (c) el estado simulado nunca se convierte en real; (d) decidir si una asignatura que el piloto contó como virtualizada (simulado «entrega», Q-52) conserva esa marca o se recalcula con datos reales. Requiere decisión de Alejandro y una historia técnica nueva.

## Qué pasa ahora
Para llevar esto a contrato: Alejandro decide sobre D-004, las capabilities (5 y 7), la lista de novedades (9), la conciliación (10) y si Bloom/«transversal» entran al modelo (1 y 2). Se registran en `decisiones.md` y Syllabus publica el contrato 1.1.0 con su prueba.
