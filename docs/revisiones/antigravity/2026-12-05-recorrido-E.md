# Informe de recorrido guiado · Sesión E

- **Fecha:** 2026-12-05
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Base de partida:** `snapshot-D` (estado continuo tras el cierre de la sesión D)
- **Usuarios usados:** `pilot_andres`, `pilot_julian`, `pilot_marta`, `pilot_rocio`, `pilot_tomas`, `pilot_sofia`, `pilot_laura`
- **Alcance completado:** pantallas 1 a 11 de la sesión E (`P-090`, `P-091`, `P-092`, `P-093`, `P-100`, `P-101`, `P-102`, `P-110`, `P-111`, `P-120`, `P-121`, completa)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RE-001 | P-090 | interfaz | `pilot_andres` | «Sin novedad. Recomendación aceptada, avancemos.» *(Recomendaciones aceptadas: estado vacío con orientación de requisitos; unificar acceso a Nueva solicitud y Nueva solicitud agrupada desde unidad).* | — | — | | `capturas/2026-12-05-recorrido-E/p090-subject-requests.png` |
| RE-002 | P-091 | interfaz | `pilot_andres` | «Sin novedad, acepto recomendación. Avancemos.» *(Recomendaciones aceptadas: mostrar dinámicamente la lista de insumos exigidos según tipo de intervención; frase guía bajo Duración).* | — | — | | `capturas/2026-12-05-recorrido-E/p091-request-form.png` |
| RE-003 | P-092 | lenguaje | `pilot_andres` | «Solo hay un detalle respecto a "revisión fijada", que es un concepto que quizás no sea muy claro. Entiendo que es versión de sílabus oficial, tal vez. No sé, ahí creo que hay que dejar en el reporte la pregunta sobre cuál sería la mejor manera de llamar a ese ítem: "revisión fijada".» | Revisión fijada | *(Pendiente por definir)* | | `capturas/2026-12-05-recorrido-E/p092-detail.png` |
| RE-004 | P-092 | interfaz | `pilot_andres` | «Y tus recomendaciones visuales son aceptadas.» *(Recomendaciones aceptadas: enlace directo a Insumos académicos en el criterio incumplido; separar botones de edición frente a Enviar a CREA y Cancelar).* | — | — | | `capturas/2026-12-05-recorrido-E/p092-detail.png` |
| RE-005 | P-093 | interfaz | `pilot_andres`, `pilot_marta` | «la interfaz donde se presenta el paquete académico podría mejorar de manera importante en el aprovechamiento del espacio y en la jerarquía de contenido. Nota que "unidad propietaria" y "contexto de uso" se usan como si fuesen dos menús en la izquierda, que dejan un espacio vacío muy grande. Tal vez deberíamos poner "unidad propietaria" y "textos de uso" [contextos de uso] como secciones independientes para no dejar ese espacio vacío y para que se note esa diferenciación. [...] una interfaz un poco más fácil de leer desde la jerarquía de contenido y desde el uso del espacio.» | — | — | | `capturas/2026-12-05-recorrido-E/p093-package-andres.png` |
| RE-006 | P-093 | interfaz | `pilot_andres`, `pilot_marta` | «Las demás recomendaciones visuales son aceptadas.» *(Recomendaciones aceptadas: mover UUIDs, `filearea`, `filesize` y huellas técnicas a un bloque colapsable; enlace directo de descarga en el bloque Insumos; organizar los 7 bloques en tarjetas de ancho completo o rejilla balanceada sin columna angosta izquierda).* | — | — | | `capturas/2026-12-05-recorrido-E/p093-package-andres.png` |
| RE-007 | P-100 | interfaz | `pilot_rocio` | «Sin novedades, acepto recomendaciones. Avancemos.» *(Recomendaciones aceptadas: mostrar nombre completo en Unidad `104 · Ciencias Básicas`; agregar buscador rápido o filtro por unidad).* | — | — | | `capturas/2026-12-05-recorrido-E/p100-rocio-inbox.png` |
| RE-008 | P-101 | interfaz | `pilot_rocio` | «Aceptó recomendaciones visuales. Avancé.» *(Recomendaciones aceptadas: enmarcar las 6 verificaciones en tarjeta con borde y subtítulo; acceso directo a abrir la Versión 2 del paquete desde la pantalla de admisión).* | — | — | | `capturas/2026-12-05-recorrido-E/p101-admit-form.png` |
| RE-009 | P-102 | interfaz | `pilot_tomas` | «Acepto recomendaciones. Avancemos.» *(Recomendaciones aceptadas: resaltar que la excepción habilita un único envío; enmarcar la lista de criterios incumplidos en caja de alerta).* | — | — | | `capturas/2026-12-05-recorrido-E/p102-exception-form.png` |
| RE-010 | P-110 | interfaz | `pilot_andres`, `pilot_marta` | «Recomendaciones visuales aprobadas, avancemos.» *(Recomendaciones aprobadas: evitar repetir «No disponible» en 5 columnas seguidas usando un indicador compacto; añadir filtro por etapa y buscador como en la maqueta).* | — | — | | `capturas/2026-12-05-recorrido-E/p110-andres.png` |
| RE-011 | P-111 | interfaz | `pilot_andres` | «Acepto recomendaciones. Avancemos.» *(Recomendaciones aceptadas: compactar «No disponible» cuando CREA aún no reporta etapa; resaltar con píldora naranja la diferencia sustantiva frente a la revisión adoptada por el plan).* | — | — | | `capturas/2026-12-05-recorrido-E/p111-andres-project.png` |
| RE-012 | P-120 | interfaz | `pilot_andres`, `pilot_marta` | «Acepto recomendaciones. Avancemos.» *(Recomendaciones aceptadas: tarjetas KPI arriba de la tabla para los 5 indicadores de Syllabus; botón Filtrar explícito o indicación clara de recarga).* | — | — | | `capturas/2026-12-05-recorrido-E/p120-andres.png` |
| RE-013 | P-121 | interfaz | `pilot_laura`, `pilot_andres` | «Acepto recomendaciones. Avancemos.» *(Recomendaciones aceptadas: destacar fecha límite en negrita al inicio de la alerta de registro calificado; botón rápido `Asignar responsable` en la alerta de vacancia).* | — | — | | `capturas/2026-12-05-recorrido-E/p121-laura-reg-alert.png` |

---

## 2. Tabla de cobertura

| Pantalla | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-090 Lista de solicitudes | `pilot_andres` | R | R | R | R | RE-001 |
| P-091 Crear/editar solicitud y contextos | `pilot_andres` | R | R | R | R | RE-002 |
| P-092 Detalle de solicitud, envío y retiro | `pilot_andres` | R | R | R | R | RE-003, RE-004 |
| P-093 Paquete académico enviado | `pilot_andres`, `pilot_marta` | R | R | R | R | RE-005, RE-006 |
| P-100 Bandeja de Recepción CREA | `pilot_rocio` | R | R | R | R | RE-007 |
| P-101 Admitir o devolver una solicitud | `pilot_rocio`, `pilot_andres` | R | R | R | R | RE-008 |
| P-102 Excepción manual | `pilot_tomas`, `pilot_andres`, `pilot_rocio` | R | R | R | R | RE-009 |
| P-110 Seguimiento por unidad | `pilot_andres`, `pilot_marta` | R | R | R | R | RE-010 |
| P-111 Ficha del proyecto | `pilot_andres` | R | R | R | R | RE-011 |
| P-120 Indicadores operativos | `pilot_andres`, `pilot_marta`, `pilot_sofia` | R | R | R | R | RE-012 |
| P-121 Alertas (vacancia, registro, carta) | `pilot_sofia`, `pilot_andres`, `pilot_laura` | R | R | R | R | RE-013 |

---

## 3. Hallazgos técnicos del revisor

1. **[Mayor] En `package.php` faltan enlaces de descarga directa y se exponen metadatos técnicos crudos (`P-093`)**
   - **Ubicación:** `/local/syllabus/package.php?id=1`
   - **Detalle:** En el bloque `Insumos`, los archivos adjuntos (`recurso-ficticio.pdf`) se listan en texto plano con `filearea resource itemid 2`, `filesize 317`, `mimetype application/pdf` y `Huella e3d9abf...`, sin etiqueta `<a>` de descarga directa en la vista del paquete; además, la columna izquierda angosta (*Unidad propietaria* / *Contextos de uso*) deja un espacio vacío amplio.
   - **Recomendación:** Reestructurar `package.php` con mejor aprovechamiento del ancho y jerarquía visual (separando *Unidad propietaria* y *Contextos de uso* como secciones independientes), mover los metadatos técnicos/UUIDs a un bloque colapsable, y ofrecer enlace de descarga directa al archivo fijado para usuarios autorizados.

2. **[Menor] Cadena de estado vacío en `requests.php?unitid=2` dice «asignatura» (`P-090`)**
   - **Ubicación:** `/local/syllabus/requests.php?unitid=2`
   - **Detalle:** Cuando la unidad no tiene solicitudes, la vista por unidad muestra `Esta asignatura no tiene solicitudes.` (`sol:none`), pensado para la vista por asignatura/curso.
   - **Recomendación:** Usar una cadena específica para la vista de unidad (*«Esta unidad/curso no tiene solicitudes.»*).

3. **[Menor] Simulación de etapas (`P-111`) requiere capability `local/syllabus:simulatetracking` no asignada a usuarios `pilot_*`**
   - **Ubicación:** `/local/syllabus/tracking_project.php?id=1`
   - **Detalle:** Ninguno de los usuarios `pilot_*` tiene `local/syllabus:simulatetracking` por defecto (solo `admin` o un rol al que se le asigne), por lo que en la prueba con `pilot_andres` se registró la observación pero no se mostraron los botones de simulación de etapa ni respuesta/resolución.
   - **Recomendación:** Si en pruebas futuras se desea probar la simulación sin credenciales de `admin`, asignar `simulatetracking` temporalmente en el sitio de pruebas.

---

## 4. Pendientes de Alejandro y dónde retomar

- **Pendiente de vocabulario (`RE-003`):** definir cuál es la mejor manera de llamar a **«Revisión fijada»** en `P-092` (Alejandro sugiere que podría ser *versión de sílabus oficial*, dejado como pregunta abierta).
- **Preguntas de cierre de sesión (respuesta de Alejandro):**
  1. **¿El hilo de la sesión tuvo la lógica que esperaba?:** «Toda la sesión funcionó muy bien»
  2. **¿Qué cambiaría?:** Sin cambios adicionales.
- **Dónde retomar:** **Sesión F** (a partir de `snapshot-E`).

---

## 5. Estado del sitio al cerrar

- **Copia de seguridad `snapshot-E` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-E\pruebasmdl45-snapshot-E.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-E\pruebasmoodledata-snapshot-E.zip`
- **Insumos (`10401`):**
  - Entrega `#3` migrada a `10401B r1` y **`Aprobada`** (`Suficiente en los cinco criterios`).
- **Cartas (`10404`):**
  - `10404A r1` (`syllabus.php?id=5`): aprobada como **`Vigente`**.
- **Solicitudes a CREA y Seguimiento:**
  - `10401B` (`request.php?id=1`): enviada (`Versión 1`), devuelta por `pilot_rocio`, reenviada por `pilot_andres` (`Versión 2`) y **`Admitida`** por `pilot_rocio`. En `tracking_project.php?id=1` tiene una observación **`Abierta`** de `pilot_andres`.
  - `10404A` (`request.php?id=2`): borrador incompleto (`71 %`) con **excepción manual** concedida por `pilot_tomas`, enviado por `pilot_andres` (`Enviada` + **`Enviada por excepción`**, paquete `package.php?id=3`).
