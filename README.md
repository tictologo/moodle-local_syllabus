# Syllabus (local_syllabus)

Plugin local de Moodle para el aseguramiento curricular y la preparación académica de experiencias virtuales en la Universidad Católica Luis Amigó. *El programa prepara y aprueba; CREA transforma y produce.*

## Compatibilidad

| Moodle | PHP | Base de datos | Calendario |
| --- | --- | --- | --- |
| 4.5 LTS (base, `requires` 2024100700) | 8.1 a 8.3 | PostgreSQL 13+ o MariaDB 10.6.7+ | Instalación en enero de 2027 |
| 5.3 | 8.3 a 8.4 | PostgreSQL 17+ o MariaDB 11.4+ | En funcionamiento en julio de 2027 |

Cada cambio pasa la batería oficial de moodle-plugin-ci en las dos ramas (`docs/calidad/bateria-pruebas.md`). Lo que solo aplique a 5.3 se registra en `docs/hoja-de-ruta-5.3.md`.

## Estado

Versión 0.1.0 (alfa): **esqueleto** del plugin. Instala las 36 tablas del modelo aprobado, las capabilities, los ajustes, el proveedor de privacidad, los hooks del contrato con Virtualización y la página de inicio con su entrada en la navegación principal. Todavía no hay lógica de negocio: los módulos llegan por historia de usuario.

## Instalación

- **Producción:** instalar desde el paquete de liberación (`git archive`), que excluye `docs/`, `.claude/` y `.github/` (`.gitattributes`). Así la documentación de diseño y el análisis de amenazas no quedan servidos por la web.
- **Desarrollo:** clonar el repositorio en `local/syllabus` (Moodle 4.5) o `public/local/syllabus` (Moodle 5.1 y posteriores) y completar la instalación desde *Administración del sitio > Notificaciones*.

Documentación: `docs/README.md`. Instrucciones para agentes: `CLAUDE.md` y `AGENTS.md`.

## Licencia

GNU General Public License v3.0 o posterior, como Moodle. Ver `LICENSE`.
