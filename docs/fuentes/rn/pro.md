# RN-PRO · Programas y departamentos

**Objetivo del bloque:** Identificar unidades, referentes formativos y ámbitos de trabajo.

Fuente: `Silabus_Especificacion_funcional_v2_v13.pdf` (v2.0, 27 nov 2026), transcrita literalmente. No editar el texto de las reglas aquí: los cambios se registran en `docs/requisitos/decisiones.md` y en el catálogo depurado.

| ID | Regla de negocio (v2.0) | Origen |
| --- | --- | --- |
| RN-PRO-01 | Programas y departamentos se registran como unidades de gestión curricular; los departamentos pueden poseer asignaturas comunes sin crear planes ficticios. | nueva |
| RN-PRO-02 | Solo el gestor curricular autorizado crea, modifica, archiva o elimina unidades; usuarios con ámbito de consulta no adquieren esas facultades. | nueva |
| RN-PRO-03 | Cada unidad tiene código Silabus único, automático o manual autorizado. El consecutivo se parametriza con base 100 y primer código automático 101. | nueva |
| RN-PRO-04 | La generación de códigos debe ser atómica, evitar duplicados y no reutilizar códigos retirados. El código funcional no es clave primaria ni código SNIES. | nueva |
| RN-PRO-05 | El programa registra nombre oficial, SNIES, unidad académica, nivel de formación y modalidades autorizadas; los departamentos no requieren SNIES, nivel de formación ni modalidad. | nueva |
| RN-PRO-06 | La clasificación pregrado o posgrado deriva del nivel de formación seleccionado; no requiere doble digitación. | nueva |
| RN-PRO-07 | Sedes y modalidades admiten selección múltiple; registrar la correspondencia autorizada cuando no todas las modalidades se ofrecen en todos los lugares. | nueva |
| RN-PRO-08 | Distinguir sede administrativa de lugar de desarrollo; no imponer un lugar físico a la oferta virtual cuando no corresponda. El registro único SNIES no se duplica por sede. | nueva |
| RN-PRO-09 | Sedes, unidades académicas y modalidades se seleccionan de catálogos institucionales con identificadores estables; los catálogos preservan referencias históricas. | nueva |
| RN-PRO-10 | Los metadatos de resolución de registro calificado, vigencia, estado SNIES, título y observaciones pueden registrarse como referencia; no constituyen verificación automática del Ministerio. | nueva |
| RN-PRO-11 | El estado de gestión en Silabus se distingue del estado oficial SNIES. Solo se permite eliminar unidades sin dependencias ni historial que deba conservarse; en otro caso archivar. | nueva |
| RN-PRO-12 | Cada programa registra perfil de egreso, propósito formativo y documento curricular de referencia; se conserva su procedencia y aplicabilidad. | nueva |
| RN-PRO-13 | Los RAI estandarizados se gestionan en un catálogo institucional autorizado y se consultan por referencia; no se redactan nuevamente en cada programa o carta. | nueva |
| RN-PRO-14 | Los RAP se registran una sola vez como referentes del programa y se vinculan a los planes donde aplican; conservar texto, código, fuente y revisión aprobada. | nueva |
| RN-PRO-15 | El responsable académico consulta y gestiona los referentes del programa en su ámbito, sin alterar los RAI institucionales. Se registran correspondencias RAI-RAP solo cuando estén autorizadas. | nueva |
| RN-PRO-16 | Las actualizaciones de referentes preservan las revisiones utilizadas por cartas, participaciones y paquetes; no cambian retroactivamente sus textos o relaciones. | nueva |
| RN-PRO-17 | Programas es visible al gestor curricular aunque solo exista un registro; supervisores y responsables la ven cuando tienen múltiples unidades de ámbito completo, sin CRUD salvo permiso de gestor. | nueva |
| RN-PRO-18 | Con ámbito completo único se abre directamente Planes de estudio o Asignaturas comunes; Referentes curriculares sigue accesible desde la cabecera. Colaboradores usan contexto de sus asignaciones, sin catálogo institucional. | nueva |
| RN-PRO-19 | El gestor puede asignar supervisores masivamente a unidades concretas; seleccionar todas las existentes no concede automáticamente acceso a las futuras. | nueva |
