# Informe de recorrido guiado · Sesión F

- **Fecha:** 2026-12-05
- **Herramienta y modelo:** Antigravity · Gemini 4 Hydrogen (Medium)
- **Sitio y tema:** `https://pruebasmoodle.test` · tema `bambuco` · escritorio `1280×800`
- **Moodle:** `4.5.12+ (Build: 20260616)` (`2024100712.01`)
- **PHP / Base de datos:** PHP `8.3.30` · MySQL `8.4.3` (`pruebasmdl45`)
- **Versión de `local_syllabus`:** `1.0.2` (`2026120201`)
- **Base de partida:** `snapshot-E` (estado continuo tras el cierre de la sesión E)
- **Usuarios usados:** `admin`, `pilot_tomas`, `pilot_sofia`, `pilot_rocio`, `pilot_laura`, `pilot_andres`, `pilot_marta`, `pilot_carlos`, invitado
- **Alcance completado:** `P-130`, `P-131`, `P-132` y pruebas negativas `N1–N8`, `N10–N12` (`N9` sin usuario adicional sin asignaciones en la base piloto)

---

## 1. Tabla de hallazgos (opinión de Alejandro)

| ID | Pantalla (P-xxx) | Tipo | Rol | Observación de Alejandro (textual) | Término actual | Término propuesto por Alejandro | Prioridad | Captura |
| --- | --- | --- | --- | --- | --- | --- | --- | --- |
| RF-001 | P-130 | interfaz | `admin` | «Estas recomendaciones visuales, avancemos.» *(Recomendación aceptada: actualizar el título de la sección de ajustes a «Gestión Curricular para la oferta virtual»).* | Syllabus | Gestión Curricular para la oferta virtual | | `capturas/2026-12-05-recorrido-F/p130-admin-settings.png` |
| RF-002 | P-131 | interfaz | `admin` | «Acepto la recomendación. Avancemos.» *(Recomendación aceptada: mostrar etiqueta discreta «Solo lectura institucional» cuando el administrador entra por `viewall`).* | — | — | | `capturas/2026-12-05-recorrido-F/p131-admin-units.png` |
| RF-003 | P-132 | lenguaje | `pilot_andres`, `pilot_laura`, `pilot_rocio` | «Acepto recomendaciones. Avancemos.» *(Recomendación aceptada: unificar el tono de notificaciones y preferencias de «tú» a «usted», y actualizar «Syllabus:» al nuevo nombre del sistema).* | «espera tu aprobación», «tu unidad», «tu plan» | «espera su aprobación», «su unidad», «su plan» | | `capturas/2026-12-05-recorrido-F/p132-notification-prefs.png` |
| RF-004 | N1–N12 | interfaz | Todos | «entregar algunas recomendaciones adicionales al agente programador para que pueda hacer, en este recorrido de ajustes visuales y de ajustes de interfaz, mejoras importantes. Quizás incluir algunas opciones o algunas recomendaciones que podamos decidir con el agente si las incorporamos o no» *(Ver § 6 con las recomendaciones transversales para el agente programador).* | — | — | | `capturas/2026-12-05-recorrido-F/n4-n5-carlos-denied.png` |

---

## 2. Tabla de cobertura

| Pantalla / Bloque | Usuario(s) | Lenguaje | Lógica | Interfaz | Abierta | Hallazgos (IDs) |
| --- | --- | --- | --- | --- | --- | --- |
| P-130 Configuración del plugin | `admin`, `pilot_tomas`, `pilot_sofia` | R | R | R | R | RF-001 |
| P-131 Administrador del sitio (`viewall`) | `admin` | R | R | R | R | RF-002 |
| P-132 Notificaciones, preferencias y privacidad | `pilot_rocio`, `pilot_laura`, `pilot_andres` | R | R | R | R | RF-003 |
| N1–N12 Pruebas negativas transversales | `pilot_*`, `invitado` | R | R | R | R | RF-004 |

---

## 3. Resultados de pruebas negativas (`N1–N12`)

| # | Prueba | Resultado observado | Estado | Captura |
| --- | --- | --- | --- | --- |
| N1 | `pilot_laura` abre `plans.php?unitid=2` y `deliveries.php?subjectid=2` | HTTP `404` (`error:accessdenied`, verificado en sesiones B y D) | ✅ | — |
| N2 | `pilot_andres` abre `plan.php?id=1` y `approvals.php?unitid=1` | `plan.php?id=1`: HTTP `404` (`error:accessdenied`). `approvals.php?unitid=1`: HTTP `200` acotado a sus propias unidades (*«No hay nada pendiente de aprobación en tus unidades.»*) | ✅ | — |
| N3 | `pilot_marta` intenta editar carta (`syllabus_section.php?id=4&section=2`) | HTTP `404` (`error:accessdenied`) | ✅ | — |
| N4 | `pilot_carlos` (solo asignación programada 2027) abre `syllabus.php?id=2` y `mywork.php` | `mywork.php`: sin enlace en `Programada`; `syllabus.php?id=2`: HTTP `404` (`error:accessdenied`) | ✅ | `capturas/2026-12-05-recorrido-F/n4-n5-carlos-denied.png` |
| N5 | Retirar asignación activa de `pilot_carlos` y recargar `syllabus_section.php?id=4&section=2` | Acceso cortado al instante (`error:accessdenied`) | ✅ | `capturas/2026-12-05-recorrido-F/n4-n5-carlos-denied.png` |
| N6 | `pilot_sofia` intenta aprobar carta (`decision.php?type=sylrev&id=3&do=approve`) | HTTP `404` (`error:accessdenied`) | ✅ | `capturas/2026-12-05-recorrido-F/n6-sofia-denied.png` |
| N7 | `pilot_tomas` intenta leer insumos (`deliveries.php?subjectid=2`) | HTTP `404` (`error:accessdenied`) | ✅ | — |
| N8 | `pilot_rocio` intenta editar carta (`syllabus_section.php?id=4&section=2`) | HTTP `404` (`error:accessdenied`) | ✅ | — |
| N9 | Usuario Moodle sin asignación abre `index.php` | No ejecutado por separado: los 9 usuarios `pilot_*` tienen rol/asignación en este punto (`pilot_carlos` sin vigentes solo ve *Mi trabajo*) | O | — |
| N10 | Invitado (sin sesión) abre `index.php` | Redirige a `/login/index.php` | ✅ | — |
| N11 | Conflicto de estado (`decision.php?type=sylrev&id=4&do=approve` ya `Vigente`) | Redirige a `syllabus.php?id=4` con alerta *«El estado del registro no admite esta decisión.»* | ✅ | `capturas/2026-12-05-recorrido-F/n11-conflict.png` |
| N12 | Descarga sin permiso (`pilot_tomas` en `pluginfile.php/.../recurso-ficticio.pdf`) | HTTP `404` (`filenotfound`) | ✅ | — |

---

## 4. Hallazgos técnicos del revisor

1. **[Menor] Advertencias PHP `scandir` en `theme_bambuco` dentro de `/admin/settings.php` (`P-130`)**
   - **Ubicación:** `theme/bambuco/settings/skin.php:39` (externo al plugin `local_syllabus`).
   - **Detalle:** Al renderizar el árbol de administración para `admin` y `pilot_sofia`, `theme_bambuco` emite tres advertencias `scandir(.../skin/bootswatch/dist/): No such file or directory`.
   - **Recomendación:** Corregir o silenciar en el tema `bambuco` del sitio de pruebas (no requiere cambio en `local_syllabus`).

2. **[Menor] `approvals.php?unitid=1` muestra estado vacío propio en lugar de denegación para `pilot_andres` (`N2`)**
   - **Ubicación:** `/local/syllabus/approvals.php?unitid=1`
   - **Detalle:** Al pasar `unitid=1` (unidad de Laura), `approvals.php` no lanza `error:accessdenied` sino que muestra las aprobaciones pendientes de las unidades de Andrés (*«No hay nada pendiente de aprobación en tus unidades.»*). No filtra datos ajenos, aunque conviene unificar si `unitid` ajeno debe lanzar `error:accessdenied` o ignorarse.

---

## 5. Cierre de sesión y estado del sitio

- **Copia de seguridad `snapshot-F` (fuera del repositorio):**
  - Base de datos: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-F\pruebasmdl45-snapshot-F.sql`
  - `moodledata`: `D:\Dropbox\laragon\backups\pruebasmoodle-snapshot-F\pruebasmoodledata-snapshot-F.zip`
- **Estado del sitio:** igual al cierre de la sesión E, con la asignación temporal de `pilot_carlos` (`id=9`, `2026-12-02`–`2027-01-01`) marcada como **`Retirada`** tras la prueba negativa `N5`.
- **Fin del recorrido guiado A–F.**

---

## 6. Recomendaciones transversales para el agente programador (ajustes visuales y de interfaz)

Como cierre del recorrido completo (sesiones A–F), se proponen estas opciones y mejoras para revisar con Alejandro antes de la pasada de ajuste visual:

1. **Fondo y tarjetas del inicio (`P-001`):**
   - *Decidido:* fondo del layout transparente (igual al fondo del campus) y tarjetas con sombra sutil para separar módulos de cada programa/departamento.
   - *Opción adicional:* mostrar un selector o pestaña compacta por unidad cuando un usuario tenga 2 o más unidades asignadas.

2. **Navegación y jerarquía en vistas densas (`P-010`, `P-051`, `P-081`, `P-093`):**
   - **Paquete académico (`P-093`):** reemplazar la columna izquierda angosta (*Unidad propietaria* / *Contextos de uso*) por secciones independientes de ancho completo, organizar los 7 bloques en tarjetas o acordeones, mover metadatos técnicos (`UUID`, `filearea`, `filesize`, `SHA-256`) a un bloque colapsable al final, y habilitar enlace de descarga directa en *Insumos*.
   - **Plan de estudios (`P-051`):** separar en pestañas (*Malla*, *Cursos*, *Aprobación y verificación*, *Matriz de articulación*) y corregir el solapamiento visual en la columna `Asignaturas que contribuyen` de la matriz.
   - **Catálogos (`P-010`):** pestañas con desplazamiento horizontal o menú lateral vertical para evitar dos filas, y ocultar la columna `Acciones` cuando el usuario (`pilot_sofia`) no tiene acciones disponibles en esa tabla.

3. **Formularios y flujos de edición (`P-081`, `P-082`, `P-055`, `P-054`):**
   - **Desarrollo temático (`P-081`):** reordenar con *Desarrollo disciplinar* (obligatorio) arriba; sección *Contexto y aplicación (opcional)* con *Pregunta orientadora* (obligatoria) + *Contextualización*, *Ejemplificación* y *Aplicación* (opcionales); eliminar *Justificación académica de la ausencia de ejemplificación y aplicación*; y agregar campo de texto *Recursos educativos sugeridos*.
   - **Rúbrica (`P-082`):** compactar los 5 criterios en tabla (`Criterio | Valoración | Observación`).
   - **Contribución a los RAP (`P-055`):** integrar casillas de verificación de RAP directamente en la tabla de objetivos (sin duplicar tabla arriba y selector abajo).

4. **Tono, nomenclatura y microcopy transversal:**
   - Aplicar los cambios de vocabulario aprobados: `Syllabus` → **«Gestión Curricular para la oferta virtual»**, `asignatura` → **«curso»**, `RAP` → **«Resultados de aprendizaje del programa»**, quitar subtítulo de `index.php`, y renombrar/reordenar las 11 pestañas de catálogos según `RA-006` a `RA-012`.
   - Unificar tratamiento formal (**usted**) en las cadenas que aún tutean (`retíralo` en `P-070`, `Apruebas…` en `P-072`, `tus observaciones` en `P-082`, y avisos/preferencias en `P-132`).
   - Decidir con Alejandro el término definitivo para **«Revisión fijada»** (`RE-003`).
