# Catálogo depurado · RN-PLA · Planes de estudio

Fuente: `docs/fuentes/rn/pla.md` (27 RN). Prevalece `docs/requisitos/decisiones.md`. Estados y convenciones en `README.md`.

**Conteo:** 27 RN · vigente 19 · ajustada 6 · fusionada 2 · descartada 0 · por decidir 0.

| ID | Estado | Texto depurado | Motivo / observación |
| --- | --- | --- | --- |
| RN-PLA-01 | vigente | Un programa puede tener uno o varios planes de estudio. | Un departamento no tiene planes (RN-PRO-01). |
| RN-PLA-02 | vigente | Cada plan de estudios tiene un código único dentro del programa. | — |
| RN-PLA-03 | vigente | Cada plan registra su denominación y el acto administrativo, resolución o documento institucional que lo respalda. | — |
| RN-PLA-04 | vigente | Un plan se clasifica como vigente, en transición o histórico. | Qué operaciones admite cada estado: Q-06. |
| RN-PLA-05 | vigente | Cada plan define su organización por semestres, niveles, periodos u otra estructura institucional autorizada. | Catálogo de estructuras: P-03. |
| RN-PLA-06 | vigente | La asignatura tiene identidad propia y unidad propietaria; su participación en un plan determina nivel, carácter y contexto curricular receptor. | Sustitución crítica v2.0 (ADR-05). Criterio de identidad: P-04 / Q-01. |
| RN-PLA-07 | vigente | La identidad de asignatura registra código Syllabus, código institucional, nombre, unidad propietaria y dedicación autorizada; el nivel pertenece a la participación. | — |
| RN-PLA-08 | fusionada con RN-PLA-26 | Integrada en RN-PLA-26 (validación) y presentada según RN-CAR-55. | Duplicado parcial. Además, "la carta explicitará créditos y horas" contradice RN-PLA-07/RN-CAR-02: la dedicación pertenece a la identidad y la carta solo la muestra. |
| RN-PLA-09 | vigente | No se duplica el código de una asignatura dentro de un mismo plan, salvo excepciones institucionales definidas expresamente. | Las excepciones se definen en P-06. |
| RN-PLA-10 | ajustada por D-010, D-011 | Una asignatura propia o de departamento participa por referencia en varios planes con el mismo código, conservando identidad y carta propietaria; una diferencia de creditaje, propósitos o carta crea una asignatura nueva con código propio, nunca una edición desde el plan receptor. | La participación por referencia está confirmada (ADR-05); D-010: el código de 5 dígitos identifica la asignatura. D-011: no hay variantes, la diferencia crea otra asignatura; en áreas comunes la gestiona el departamento a solicitud del programa. Prototipo duplica 10103/10401 y 10106/10113. |
| RN-PLA-11 | vigente | El responsable académico prepara y gestiona los planes y asignaturas de su unidad; colaboradores de cartas o de insumos no adquieren este permiso. | — |
| RN-PLA-12 | vigente | Los registros estructurales requieren confirmación explícita del responsable académico para quedar aprobados; la verificación institucional es independiente. | Ver RN-PLA-15. |
| RN-PLA-13 | vigente | Se admite incorporar asignaturas una a una o de forma masiva, con validación previa de los datos. | Vacío: formato y reglas de la carga masiva (README, V-10). |
| RN-PLA-14 | fusionada con RN-APR-17 | Integrada en RN-APR-17. | Duplicado: aprobación agrupada identificando cada registro es regla transversal. |
| RN-PLA-15 | vigente | La correspondencia del plan registrado con el plan oficialmente aprobado se verifica institucionalmente (gestor curricular). | Actor según RN-EQU-12. Requisito de RN-SOL-04. |
| RN-PLA-16 | vigente | No se elimina una asignatura con cartas descriptivas aprobadas, entregas o proyectos asociados; se archiva cuando corresponda. | Análoga a RN-PRO-11 para unidades. |
| RN-PLA-17 | vigente | La vista del plan de estudios (malla como representación interna) muestra por separado el estado de preparación curricular y el estado de virtualización de cada asignatura. | "Malla" solo como representación interna (glosario). |
| RN-PLA-18 | vigente | Los indicadores de avance se calculan sobre asignaturas únicas del plan, no sobre proyectos ni versiones curriculares. | — |
| RN-PLA-19 | ajustada por D-018 | El código de asignatura es el código de la unidad propietaria más un consecutivo de dos dígitos (p. ej., 10101); la secuencia no se reinicia por plan y la asignatura común no se recodifica. Si una unidad agota los 99 consecutivos, se le asigna un nuevo código de unidad y la secuencia continúa allí. | D-018. Falta el formato del código manual de unidad. |
| RN-PLA-20 | ajustada por D-001 | El departamento crea asignaturas comunes en su catálogo y el responsable académico de un programa las incorpora por referencia a su plan, sin autoridad sobre la carta, los insumos ni la solicitud de virtualización, que corresponden al departamento propietario. | D-001 extiende la exclusión a insumos y solicitud. |
| RN-PLA-21 | ajustada por D-019 | La participación registra plan, asignatura, semestre/nivel, carácter obligatorio o electivo, revisión adoptada y contribuciones a RAP del plan receptor; la asignatura tiene además un tipo de curso del catálogo institucional y puede tener prerrequisitos o correquisitos opcionales en el plan. | Electivas agrupadas: Q-05. Coherente con D-001. |
| RN-PLA-22 | ajustada por D-001 | La contribución a RAP de una asignatura común pertenece al plan receptor y la confirma su responsable académico; objetivos, demás componentes de la carta, insumos y solicitud quedan bajo la autoridad del departamento propietario. | D-001. Relación con RN-CAR-14/15/56 (README, C-08). |
| RN-PLA-23 | vigente | Una nueva revisión del departamento avisa a los planes receptores; adoptarla exige confirmar su aplicabilidad y no cambia proyectos pasados. | Efecto sobre la solicitud única del departamento: Q-03. |
| RN-PLA-24 | vigente | La matriz de articulación se deriva de las contribuciones registradas y permite consultar la cobertura por RAP y asignatura; no exige niveles Introduce/Desarrolla/Consolida sin política institucional. | — |
| RN-PLA-25 | ajustada por D-011 | Si un plan receptor necesita una asignatura común con otros créditos, horas o propósitos, el programa lo solicita al departamento académico, que crea una asignatura nueva con carta y código propios; la referencia existente no se sobrescribe. | D-011 reemplaza la "variante autorizada" por una asignatura nueva gestionada por el departamento. |
| RN-PLA-26 | vigente | La validación de dedicación compara créditos × 48 con la suma de horas de acompañamiento docente y de trabajo independiente, sin imponer proporción 2:1; una inconsistencia permite guardar borrador pero bloquea la aprobación aplicable. | Absorbe RN-PLA-08. Casos en que "no aplica": Q-07. CA-05. Ver alerta normativa (abajo). |
| RN-PLA-27 | vigente | El plan de estudios muestra el avance de cartas e insumos sin asignar prioridad ni reservar turno de virtualización. | Coherente con RN-GEN-14. |

> ALERTA NORMATIVA (por verificar): **Decreto 1075 de 2015 modificado por el Decreto 1330 de 2019** (crédito académico). El maestro recoge que un crédito equivale a 48 horas sin proporción universal; el artículo exacto y si la norma exige que la institución declare la proporción entre acompañamiento docente y trabajo independiente están **por verificar**. RN-PLA-08/26 dicen "cuando aplique" sin definir excepciones. **Decisión requerida (Q-07):** qué asignaturas quedan fuera de la validación de 48 horas (si alguna) y con qué soporte institucional.
