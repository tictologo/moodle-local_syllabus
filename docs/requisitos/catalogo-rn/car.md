# Catálogo depurado · RN-CAR · Cartas descriptivas

Fuente: `docs/fuentes/rn/car.md` (57 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 58 RN · vigente 52 · ajustada 4 · fusionada 1 · nueva 1 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-CAR-01 | vigente | La carta descriptiva se vincula a la identidad estable de la asignatura propietaria; los planes receptores referencian la revisión aplicable y sus contribuciones contextuales. | Sustitución crítica v2.0 (ADR-05). |
| RN-CAR-02 | vigente | Los datos académicos se recuperan de la identidad de asignatura y de la participación aplicable, sin digitación redundante; la carta no altera unilateralmente créditos ni horas autorizados. | Tensión con RN-CAR-53 (dedicación como cambio sustantivo): Q-07. |
| RN-CAR-03 | vigente | Cada revisión conserva identificación, dedicación, referencias curriculares y contexto aplicable necesarios para reproducir lo aprobado. | — |
| RN-CAR-04 | vigente | Una carta se elabora desde cero o reutilizando información de una carta existente autorizada. | Alcance de la reutilización entre unidades: Q-12. |
| RN-CAR-05 | vigente | La copia autorizada de contenido genera una revisión independiente que conserva su procedencia; incorporar una asignatura común no copia su carta. | Prototipo duplica asignaturas en lugar de referenciarlas (P-04). |
| RN-CAR-06 | vigente | La carta contiene los componentes curriculares institucionales (12 apartados del editor). | Formato institucional vigente de cartas: pendiente de información (P-03). |
| RN-CAR-07 | vigente | Cada componente se almacena estructurado y recuperable individualmente. | — |
| RN-CAR-08 | vigente | Las tipologías de objetivos, competencias y bibliografía y el catálogo de estrategias de evaluación son configurables; RAI y RAP provienen de referentes autorizados, no de tipologías libres. | Quién autoriza los catálogos: Q-09. |
| RN-CAR-09 | vigente | Toda carta tiene justificación académica. | — |
| RN-CAR-10 | ajustada por D-050 | Los objetivos se clasifican como esenciales o transversales. | D-050: «complementario» pasa a «transversal». Almacenamiento: `essential` 1/0. |
| RN-CAR-11 | vigente | Toda carta tiene al menos un objetivo esencial con su nivel de Bloom; los objetivos transversales son opcionales y, si no hay, el 100 % recae en los esenciales y el paquete lo indica como «sin transversales». | Error bloqueante (RN-CAR-44/45). Q-55 cerrada por D-069. |
| RN-CAR-12 | vigente | Las competencias se registran individualmente y se clasifican según la tipología institucional. | — |
| RN-CAR-13 | vigente | Los RAI provienen del catálogo institucional y los RAP de los referentes autorizados del programa y del plan; no existen RAC. | Sustitución crítica v2.0. El prototipo permite editar RAP en la carta: no reproducir. |
| RN-CAR-14 | vigente | Cada RAP seleccionado en el contexto aplicable tiene contribución explícita mediante objetivos y competencias de la carta cuando corresponda; las cartas de departamento no crean RAP de programa. | Para asignaturas comunes la contribución la registra el plan receptor (RN-PLA-22). README, C-08. |
| RN-CAR-15 | vigente | Objetivos y referentes de resultados autorizados se relacionan N:M; para asignaturas comunes la contribución a RAP se registra en el plan receptor. | — |
| RN-CAR-16 | vigente | Las competencias pueden relacionarse N:M con referentes de resultados autorizados en el contexto curricular aplicable. | — |
| RN-CAR-17 | vigente | La estructura temática es jerárquica (temas y subtemas). | — |
| RN-CAR-18 | vigente | La jerarquía temática no admite ciclos. | Validación en servidor. |
| RN-CAR-19 | vigente | Cada temática final se relaciona con al menos un objetivo. | — |
| RN-CAR-20 | vigente | Cada objetivo esencial está respaldado por al menos una temática final. | — |
| RN-CAR-21 | vigente | Una temática puede relacionarse explícitamente con referentes de resultados autorizados en el contexto correspondiente. | — |
| RN-CAR-22 | vigente | Toda carta establece su metodología de enseñanza y aprendizaje. | — |
| RN-CAR-23 | fusionada con RN-EVA-01, RN-EVA-03 y RN-EVA-04 | Integrada en RN-EVA-01 (horizonte), RN-EVA-03 (estrategia ↔ objetivos) y RN-EVA-04 (temática opcional). | Resumen duplicado del bloque EVA. |
| RN-CAR-24 | ajustada por D-050 | Antes de aprobar la carta, todos los objetivos (esenciales y transversales) están cubiertos por al menos una estrategia de evaluación; los RAP se recuperan por las relaciones curriculares pertinentes. | Absorbe RN-EVA-05. Ver alerta en `eva.md` (RN-EVA-04). CA-06. |
| RN-CAR-25 | vigente | Syllabus no exige ni calcula actividades evaluativas, evidencias, instrumentos, libro de calificaciones, ponderaciones, porcentajes ni matriz de tributación; no existe validación de suma de porcentajes. La concreción corresponde a Virtualización o a la planeación docente. | Absorbe RN-EVA-07 y RN-EVA-08. Sustitución crítica v2.0. |
| RN-CAR-26 | vigente | Toda carta incorpora referencias bibliográficas, clasificadas inicialmente como básicas o complementarias. | — |
| RN-CAR-27 | vigente | Una referencia puede fundamentar varias temáticas y una temática puede tener varias referencias. | — |
| RN-CAR-28 | vigente | La asociación bibliográfica puede precisar capítulos, páginas, apartados y observaciones. | — |
| RN-CAR-29 | vigente | No se elimina un componente con relaciones activas sin retirar o reasignar antes esas relaciones. | CA-07. |
| RN-CAR-30 | vigente | Las relaciones entre componentes propios se restringen a la misma revisión; las referencias externas (RAI, RAP, catálogos, contexto de plan) se fijan a identificadores y revisiones autorizados. | — |
| RN-CAR-31 | vigente | Cada carta puede tener múltiples revisiones históricas. | "Versiones históricas" → revisiones (cada versión curricular tiene una o más revisiones). |
| RN-CAR-32 | vigente | Cada asignatura tiene como máximo una revisión vigente de su carta propietaria; cada participación puede adoptar otra revisión autorizada sin duplicarla. | CA-18 (concurrencia). Efecto en insumos: Q-14. |
| RN-CAR-33 | vigente | Solo hay una revisión de trabajo por carta propietaria (corrección formal o cambio sustantivo, en borrador o pendiente). | — |
| RN-CAR-34 | vigente | Toda revisión registra motivo y clasificación (corrección formal o cambio sustantivo), confirmados por el responsable académico. | CA-11. |
| RN-CAR-35 | vigente | Una revisión de trabajo no afecta la vigencia de la revisión aprobada. | — |
| RN-CAR-36 | ajustada por D-016 | Solo el responsable académico de la unidad propietaria aprueba una revisión y la establece como vigente en Syllabus; una carta nueva o una nueva versión curricular solo queda vigente si se adjunta el acta del comité curricular que la aprobó. | Coherente con D-001 para asignaturas comunes. D-016: el acta es requisito de vigencia. |
| RN-CAR-37 | vigente | Al aprobar una revisión, la anterior pasa a histórica; una corrección formal conserva la letra de la versión curricular y cambia la revisión. | Solapa con RN-CAR-38/51 y RN-APR-22 (se conservan: distinto foco). |
| RN-CAR-38 | vigente | Las revisiones vigentes e históricas son inmutables. La corrección formal genera una nueva revisión; el cambio sustantivo genera nueva versión curricular con revisión inicial. | ADR-11. |
| RN-CAR-39 | vigente | Cada versión curricular y revisión conserva autores, fechas, motivos, clasificación, diferencias y decisiones de aprobación. | — |
| RN-CAR-40 | vigente | El sistema compara revisiones, detecta cambios estructurales y señala los desarrollos que requieren confirmación o actualización. | — |
| RN-CAR-41 | vigente | Una carta vigente puede tener alerta de necesidad de actualización sin perder su vigencia. | Cuándo la alerta bloquea nuevas solicitudes: P-05. |
| RN-CAR-42 | vigente | Una nueva revisión no altera automáticamente entregas, adopciones de planes receptores ni proyectos; tras una corrección formal se puede mantener la correspondencia de insumos con confirmación. | Entrega en curso: P-05 / Q-13. |
| RN-CAR-43 | vigente | El sistema ejecuta validaciones estructurales sobre la carta. | — |
| RN-CAR-44 | vigente | Las validaciones distinguen errores bloqueantes, advertencias y recomendaciones. | — |
| RN-CAR-45 | vigente | Los errores bloqueantes impiden remitir o aprobar, no guardar borrador. | — |
| RN-CAR-46 | vigente | El responsable académico revisa las advertencias, que no impiden por sí solas la aprobación. | "Director" → responsable académico. Acuse explícito de advertencias: Q-11. |
| RN-CAR-47 | vigente | Antes de aprobar, toda referencia bibliográfica fundamenta al menos una temática (bloqueante); una temática sin fuente asociada es advertencia. Las excepciones se validan institucionalmente. | Excepciones: P-06. CA-07. |
| RN-CAR-48 | vigente | Los resultados de validación corresponden al contenido exacto de la revisión revisada. | ADR-20 (huella de contenido). |
| RN-CAR-49 | vigente | Las validaciones cualitativas con IA, si se incorporan, son solo orientadoras. | Fuera del MVP salvo decisión; no enviar insumos a servicios externos sin autorización (restricciones del maestro). Relacionada con RN-APR-20. |
| RN-CAR-50 | vigente | El sistema ofrece una vista consolidada de la carta y un resumen de su alineación curricular. | — |
| RN-CAR-51 | ajustada por D-018 | La versión curricular visible añade letra al código de asignatura (A, B, C…); la revisión identifica cada corrección formal sin cambiar la letra (10106B r2). | D-018: si se agotan las letras, se usan dos (AA, AB…); letras A–Z, sin la Ñ. El prototipo usa "v2.0/v3.0": inconsistencia conocida, no reproducir. |
| RN-CAR-52 | vigente | Una corrección formal no modifica el sentido académico; requiere confirmación explícita del responsable académico, historial y nueva revisión, sin reescribir la anterior. | — |
| RN-CAR-53 | vigente | Los cambios que alteran el sentido académico en objetivos, contenidos, RAP, metodología, evaluación o dedicación generan nueva versión curricular; bibliografía y reformulaciones se clasifican por impacto, no por campo. | Ver alerta normativa (abajo) y Q-07. Quién dirime la duda de clasificación: el responsable académico (RN-CAR-34). |
| RN-CAR-54 | vigente | Metodología registra condiciones especiales o su ausencia declarada (prácticas, laboratorios, interacción obligatoria, recursos especializados, restricciones); se transfieren a la solicitud. | — |
| RN-CAR-55 | vigente | La identificación de la carta muestra créditos, horas de acompañamiento directo, trabajo independiente y total, sin duplicar la fuente autorizada. | Absorbe la parte de presentación de RN-PLA-08. |
| RN-CAR-56 | vigente | La carta de un departamento no exige RAP de programa; la contribución contextual se muestra al consultarla desde un plan receptor. | Solapa con RN-CAR-14 y RN-PLA-22. |
| RN-CAR-57 | vigente | La revisión de carta muestra en solo lectura el perfil de egreso y los referentes aplicables como contexto. | Para asignatura común: perfil del plan receptor desde el que se consulta. |
| RN-CAR-58 | nueva por D-049 | Todo objetivo, esencial o transversal, lleva un nivel cognitivo de la taxonomía de Bloom (recordar o conocer, comprender, aplicar, analizar, evaluar, crear), elegido manualmente de la clasificación controlada; un objetivo sin nivel es error bloqueante al remitir y al aprobar, no al guardar el borrador. El nivel viaja en el paquete académico. Las revisiones previas a D-049 conservan el nivel vacío («sin clasificar»): no se asigna automáticamente, no se modifican revisiones aprobadas ni paquetes fijados, y una nueva revisión que parta de ellas exige clasificar antes de remitir. | D-049. Clasificar un objetivo ya aprobado sin cambiar su redacción: propuesta de corrección formal (Q-56). |

> ALERTA NORMATIVA (por verificar): **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019**, régimen de modificaciones del registro calificado (cambios en el plan de estudios o en créditos que podrían requerir aviso o aprobación del MEN). RN-CAR-53 trata la dedicación como cambio sustantivo dentro de la carta; RN-CAR-02, RN-PLA-25 y RN-GEN-10 impiden cambiarla unilateralmente. Si Syllabus permite aprobar una nueva versión curricular con créditos u horas distintos sin respaldo de un acto institucional, podría quedar registrada una dedicación que no coincide con el plan aprobado por el MEN. **Decisión requerida (Q-07):** que un cambio de dedicación solo se origine en la identidad de asignatura con soporte en el acto del plan (RN-PLA-03) y que la carta nunca la edite.
