# Batería oficial de pruebas de Moodle

**Regla (Alejandro, 27 nov 2026):** ningún cambio se fusiona en `main` si la batería oficial de Moodle para plugins no está completamente en verde en todas las combinaciones de la matriz. La batería se ejecuta en GitHub Actions con [moodle-plugin-ci](https://github.com/moodlehq/moodle-plugin-ci), la herramienta oficial de Moodle HQ para integración continua de plugins.

Fuente verificada: plantilla oficial `gha.dist.yml` de moodle-plugin-ci v4.5.13 (23 nov 2026) y `admin/environment.xml` de la rama `MOODLE_503_STABLE` (5.3.1+). Workflow: `.github/workflows/moodle-plugin-ci.yml`.

## Qué se verifica

| Paso | Comando | Qué comprueba | Bloquea |
| --- | --- | --- | --- |
| PHP Lint | `moodle-plugin-ci phplint` | Sintaxis PHP válida en todas las versiones de la matriz. | Sí |
| PHP Mess Detector | `moodle-plugin-ci phpmd` | Complejidad, código muerto, nombres. | No: informativo, como en la plantilla oficial. Sus avisos se revisan en control de calidad. |
| Moodle Code Checker | `moodle-plugin-ci phpcs --max-warnings 0` | Estándar de código de Moodle (moodle-cs), sin errores ni advertencias. | Sí |
| PHPDoc Checker | `moodle-plugin-ci phpdoc --max-warnings 0` | Documentación PHPDoc completa y válida, sin advertencias. | Sí |
| Validación | `moodle-plugin-ci validate` | Estructura del plugin: `version.php`, strings requeridas, capabilities, nombres de tablas y frankenstyle. | Sí |
| Savepoints | `moodle-plugin-ci savepoints` | Coherencia de `db/upgrade.php` con `version.php`. | Sí |
| Mustache Lint | `moodle-plugin-ci mustache` | Plantillas Mustache válidas y HTML correcto. | Sí |
| Grunt | `moodle-plugin-ci grunt --max-lint-warnings 0` | ESLint, Stylelint y que los AMD compilados (`amd/build`) estén al día con `amd/src`. | Sí |
| PHPUnit | `moodle-plugin-ci phpunit --fail-on-warning` | Pruebas unitarias y de integración del plugin. | Sí |
| Behat | `moodle-plugin-ci behat --profile chrome --scss-deprecations` | Pruebas de aceptación en navegador y uso de SCSS obsoleto. | Sí |
| Actualización desde 0.9.0 (S19) | Paso propio del workflow: instala 0.9.0 (906d780) con el piloto ficticio, cambia al código del PR, `admin/cli/upgrade.php` y `admin/cli/check_database_schema.php` (el plugin en `public/` desde Moodle 5.1; `admin/cli` en la raíz) | Que un sitio con datos de 0.9 actualice sin errores y quede con el esquema de `install.xml`. | Sí |

## Matriz

| Moodle | PHP | Base de datos | Por qué |
| --- | --- | --- | --- |
| 4.5 (`MOODLE_405_STABLE`) | 8.1 | PostgreSQL 17 | Mínimo de PHP de la versión base. |
| 4.5 | 8.3 | MariaDB 11 | Máximo de PHP de 4.5 y segundo motor. |
| 5.3 (`MOODLE_503_STABLE`) | 8.3 | PostgreSQL 17 | Mínimo de PHP de 5.3. |
| 5.3 | 8.4 | MariaDB 11 | PHP reciente y segundo motor. |

Requisitos verificados en `environment.xml`: Moodle 4.5 exige PHP ≥ 8.1, PostgreSQL ≥ 13, MariaDB ≥ 10.6.7; Moodle 5.3 exige PHP ≥ 8.3, PostgreSQL ≥ 17, MariaDB ≥ 11.4. Consecuencia: **el código debe ser compatible con PHP 8.1** (no usar sintaxis exclusiva de 8.2+ mientras se soporte Moodle 4.5) y funcionar sin avisos hasta PHP 8.4.

## Estado durante la etapa de requisitos

Mientras el repositorio no tenga `version.php`, el job `detect` omite la batería (aparece como *skipped*, no como fallo). Desde el esqueleto del plugin (fase 4) la batería corre completa en cada push a `main` y en cada PR.

## Para que la regla se cumpla en GitHub

Configurar en GitHub, *Settings → Branches → Branch protection rules* para `main` (lo hace el dueño del repositorio):

- Exigir pull request antes de fusionar.
- Exigir que pasen los checks de estado `detect` y `test` de "Moodle Plugin CI". `test` es un job resumen: queda en verde solo si las cuatro combinaciones del job `battery` pasan (o si la batería se omitió porque aún no hay `version.php`).
- Exigir que la rama esté al día con `main` antes de fusionar.

## Ciclo de desarrollo

1. El `desarrollador` ejecuta localmente, antes del PR, al menos `phpcs`, `phpdoc`, `phpunit` y los Behat de la historia en el Moodle 4.5 local.
2. El PR dispara la matriz completa en GitHub.
3. `control-calidad` no aprueba un PR con algún paso en rojo ni con avisos de phpmd sin justificar.
4. Si algo falla solo en 5.3, se corrige. Si una funcionalidad no puede existir igual en 5.3, se condiciona por versión de forma que la batería siga en verde y se registra en `docs/hoja-de-ruta-5.3.md`. La matriz nunca se fusiona en rojo.
5. Nunca se desactiva, omite ni marca como opcional una prueba para obtener verde.

## Ahorro de minutos de GitHub Actions (aprobado por Alejandro, 30 nov 2026)

- **Solo en PR:** la batería corre en los pull requests, no otra vez al fusionar en `main`. Se puede lanzar a mano con *Run workflow*.
- **Borrador:** un PR en borrador corre solo 4.5 con PHP 8.1 y PostgreSQL. La matriz completa corre al marcarlo listo para revisión. La regla de fusión no cambia: sin la matriz completa en verde no se fusiona.
- **Cancelación:** un push nuevo cancela la corrida anterior del mismo PR.
- **Solo documentación:** si el PR solo cambia `docs/` o archivos `.md`, la batería se omite. `detect` y `test` igual quedan en verde, así que la protección de `main` no queda esperando.
- **Caché** de Composer y npm entre corridas.
