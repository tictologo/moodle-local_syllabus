# ADR-002 · Capas: páginas, servicios de dominio, repositorio y API pública

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

Las historias exigen que el permiso efectivo y las transiciones de estado se evalúen en servidor en cada operación, también en AJAX, servicios web, descargas y enlaces directos (HU-GEN-01, HU-GEN-02). Si la lógica vive en las páginas, cada punto de entrada la repite.

## Decisión

- **Páginas y servicios externos** (`*.php`, `classes/external/`): leen parámetros con `required_param`/`optional_param`, verifican `require_login()` y `sesskey`, y llaman a un servicio. No consultan tablas.
- **Servicios de dominio** (`classes/local/<módulo>/*_service.php`): única capa que escribe. Cada método público recibe el actor, comprueba el permiso con el servicio central (ADR-003), valida el estado (ADR-014), abre la transacción y registra historial y evento.
- **Repositorio** (`classes/local/<módulo>/*_repository.php`): DML puro, sin reglas.
- **API pública** (`classes/api/`): fachada estable y versionada para Virtualización (ADR-008). Solo lectura y comandos explícitos; nunca devuelve registros crudos, sino objetos de datos (`classes/api/dto/`).
- Los servicios se obtienen con el contenedor de Moodle (`\core\di::get()`, presente en 4.5 y 5.3), lo que permite sustituirlos en PHPUnit.

## Alternativas descartadas

- Lógica en `lib.php` y páginas: rápida de empezar, imposible de probar con la cobertura negativa que piden las historias.
- Patrón de persistentes (`\core\persistent`) para todo: útil para formularios simples, pero mezcla validación de datos con reglas de flujo. Se admite en catálogos (ADR-013).

## Consecuencias

- Una sola puerta de escritura por entidad facilita las pruebas negativas de permisos, vencimiento y concurrencia.
- Más clases que un plugin típico; la estructura se fija en el esqueleto de la fase 4.
