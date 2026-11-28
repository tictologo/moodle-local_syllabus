# ADR-001 · Plugin local único para Moodle 4.5 a 5.3

**Estado:** Propuesta (fase 3, 28 nov 2026). Se aprueba en la Puerta 3.

## Contexto

El maestro (ADR-01, ADR-02) fija un plugin local de Moodle, separado de Virtualización y sin servicios externos. D-008 y D-009 exigen verificar cada liberación en 4.5 y 5.3 con la batería oficial. Verificado en el código fuente (28 nov 2026): Moodle 5.3.1+ exige PHP 8.3, PostgreSQL 17, MariaDB 11.4 o MySQL 8.4, y solo admite actualizar desde 4.4 o superior (`public/admin/environment.xml`, rama `MOODLE_503_STABLE`).

## Decisión

- Componente `local_syllabus`, un solo plugin, `$plugin->requires` = 4.5 (2024100700) y `$plugin->supported = [405, 503]`.
- Sin dependencias de otros plugins ni bibliotecas de terceros. Solo APIs públicas: DML, XMLDB, Forms, Access, File, Messaging, Task, Events, Privacy, Hooks, External y DI.
- PHP 8.1 como sintaxis máxima permitida (nada de `readonly class`, constantes tipadas ni `#[\Override]`), probado en 8.1 a 8.4. Tipos anulables siempre explícitos (`?int`), porque PHP 8.4 depreca el anulable implícito.
- Nada depende de la ruta física: rutas con `__DIR__`, `core_component::get_plugin_directory()` y `moodle_url`; en 5.1+ el código vive bajo `public/`.

## Alternativas descartadas

- Un subplugin por módulo (programas, cartas, insumos): más aislamiento, pero multiplica versiones y dependencias internas para un solo equipo.
- Plugin de tipo `tool_`: no aporta nada; `local_` es el tipo previsto para funcionalidad transversal con páginas propias.

## Consecuencias

- Toda la lógica cabe en un solo `version.php` y una sola matriz de CI.
- El código no puede usar sintaxis de PHP 8.2+ mientras se soporte 4.5.
