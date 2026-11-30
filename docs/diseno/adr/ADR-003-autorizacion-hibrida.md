# ADR-003 · Autorización híbrida con servicio central de permiso efectivo

**Estado:** Aceptada (D-046, 28 nov 2026).

## Contexto

ADR-09 y ADR-18 del maestro: la autoridad académica nace de la asignación explícita en Syllabus, no de roles de categoría. Permiso efectivo = usuario activo + capability + asignación vigente + ámbito + acción + estado del registro (contratos §02). D-015, D-017, D-029 y D-035 añaden suplencia, vacancia, excepción técnica y lectura restringida del DI. En Moodle, `has_capability()` devuelve verdadero para el administrador del sitio en cualquier capability.

## Decisión

- Todas las capabilities viven en el contexto de sistema (`capabilities.md`). Son puertas de entrada por tipo de actor, no conceden ámbito.
- El ámbito lo dan las asignaciones (`local_syllabus_assignment`): responsable académico, suplente, decanatura, supervisor, colaborador de cartas, colaborador de insumos y revisor disciplinar.
- Un único servicio `\local_syllabus\local\access\permission_service::require(int $userid, string $action, object $target)` resuelve: usuario activo y no suspendido → capability de la acción con `doanything = false` → asignaciones vigentes del usuario sobre el ámbito del objetivo (unidad, asignatura o entrega), calculadas al instante en America/Bogota (HU-EQU-06) → estado del registro → reglas especiales (suplencia desplaza al principal; vacancia deja en cola; Recepción CREA solo lee). Lanza `required_capability_exception` o una excepción propia con motivo traducible.
- `doanything = false` en todas las comprobaciones académicas: el administrador del sitio no aprueba, no recibe solicitudes ni supervisa sin asignación o capability concedida (HU-EQU-14). Solo dos capabilities se evalúan con `doanything = true`: `managecatalogs`, técnica y sin autoridad académica (D-070), y `viewall`, de solo lectura y únicamente en las acciones `*_view`, con cada lectura registrada como `admin_view` (D-083).
- La unión de permisos de un usuario con varios roles se calcula por ámbito, sin elevación global.

## Alternativas descartadas

- Un rol Moodle por carta o por unidad (asignaciones en contexto de categoría): exige crear contextos y roles dinámicos, no maneja fechas por componente y fue descartado por ADR-18.
- Comprobar solo capabilities: no distingue unidades ni vigencias.

## Consecuencias

- La matriz de permisos se prueba con una sola batería de PHPUnit sobre el servicio.
- El administrador del sitio necesita concederse explícitamente las capabilities operativas (Recepción CREA, excepción manual) para usarlas; se documenta en la guía de instalación.
