# ADR-008 · Integración unidireccional con Virtualización por API, eventos y hooks

**Estado:** Aceptada (D-046, 28 nov 2026).

## Contexto

ADR-19 del maestro; D-003, D-004, D-031, D-033, D-035. Virtualización se diseña en paralelo, probablemente dependerá de Syllabus, y no puede leer tablas ajenas (CA-GEN-08.4). En el MVP los estados de proyecto son simulados.

## Decisión

- Dependencia de instalación: Virtualización declara `$plugin->dependencies = ['local_syllabus' => <versión>]`; Syllabus no conoce a Virtualización.
- Syllabus → Virtualización: eventos públicos (`servicios-y-eventos.md`) y API PHP de lectura (`\local_syllabus\api\*`), versionada con `api\version::CURRENT` (semver).
- Virtualización → Syllabus: dos hooks que define Syllabus y Virtualización implementa en su `db/hooks.php`: `project_status_requested` (estado, avance, bloqueo) y `project_access_requested` (si un DI tiene asignado el proyecto, D-035). Y comandos explícitos de la API: adoptar una revisión en un paquete (HU-SEG-08).
- Sin implementador, Seguimiento muestra «no disponible». En el MVP, un proveedor simulado interno (`local_syllabus\local\tracking\simulated_provider`) responde al mismo hook cuando el ajuste `simulatedtracking` está activo y rotula todo como simulado.
- Detalle en `contrato-virtualizacion.md`.
- **Actualización (D-048 a D-054, 28 nov 2026):** la dirección de la dependencia queda ratificada (Virtualización → Syllabus). No hay registro de proyectos en Syllabus: la clave es `requestitemid`, único en Virtualización, que verifica la admisibilidad con la API. `package::adopt` exige `local/syllabus:adoptpackage` y `request::get_admitted` exige `local/syllabus:readadmitted`. El hook de estado admite varias novedades (`novelties`). El contrato pasa a 1.1.0, compatible con 1.0.0.
- **Actualización (D-062, 28 nov 2026):** el contrato pasa a 1.2.0 con `requestcode` (código de asignatura + letra de versión) como etiqueta legible; la clave sigue siendo `requestitemid`.

## Alternativas descartadas

- Tablas compartidas o vistas: prohibido por el maestro §05 y por la regla del repositorio.
- Servicios web REST entre plugins del mismo sitio: añade tokens y latencia sin beneficio.

## Consecuencias

- Syllabus funciona y pasa su batería sin Virtualización (CA-GEN-08.3).
- Cambiar el contrato exige subir la versión de API y avisar al hilo de Virtualización.
