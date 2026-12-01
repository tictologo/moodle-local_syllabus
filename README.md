# Syllabus (local_syllabus)

Plugin local de Moodle para el aseguramiento curricular y la preparación académica de experiencias virtuales en la Universidad Católica Luis Amigó. *El programa prepara y aprueba; CREA transforma y produce.*

## Compatibilidad

| Moodle | PHP | Base de datos | Calendario |
| --- | --- | --- | --- |
| 4.5 LTS (base, `requires` 2024100700) | 8.1 a 8.3 | PostgreSQL 13+ o MariaDB 10.6.7+ | Instalación en enero de 2027 |
| 5.3 | 8.3 a 8.4 | PostgreSQL 17+ o MariaDB 11.4+ | En funcionamiento en julio de 2027 |

Cada cambio pasa la batería oficial de moodle-plugin-ci en las dos ramas (`docs/calidad/bateria-pruebas.md`). Lo que solo aplique a 5.3 se registra en `docs/hoja-de-ruta-5.3.md`.

## Estado

Versión 0.9.0 (beta, candidata del MVP): recorre el camino completo de una asignatura, desde los catálogos institucionales, la unidad y su equipo académico, el programa y sus RAP, el plan de estudios y la carta descriptiva aprobada con acta, hasta la entrega de insumos aprobada, la solicitud enviada a CREA, su admisión por Recepción CREA y el seguimiento simulado (D-003). Instala 39 tablas. El recorrido de punta a punta está en `tests/behat/e2e.feature`. Lo que queda fuera del MVP está en `docs/hoja-de-ruta.md`.

Versión 0.9.2 (S16): añade los prerrequisitos y correquisitos del plan, la solicitud de un programa a un departamento de una asignatura nueva, la comparación de revisiones de una carta y la creación de una carta a partir de otra aprobada. Sin cambios de esquema.

Versión 1.0.0 (S19, estable): preparación para producción. Caché de petición del permiso solo para decidir qué muestra una página (nunca para autorizar), envío a CREA que fija las entregas que evaluó la lista de chequeo sin resolverlas de nuevo, mediciones de consultas en listas grandes y en las lecturas por proyecto, y actualización desde 0.9.0 con datos del piloto comprobada por la batería en Moodle 4.5 y 5.3. Instala 42 tablas. Revisión de la base de datos en `docs/diseno/notas-bd-produccion.md` §3. Quedan abiertas con jurídica las alertas A15 y A16 (`docs/requisitos/cotejo-normativo-fase2.md`).

## Instalación

- **Producción:** instalar desde el paquete de liberación (`git archive`), que excluye `docs/`, `.claude/` y `.github/` (`.gitattributes`). Así la documentación de diseño y el análisis de amenazas no quedan servidos por la web.
- **Desarrollo:** clonar el repositorio en `local/syllabus` (Moodle 4.5) o `public/local/syllabus` (Moodle 5.1 y posteriores) y completar la instalación desde *Administración del sitio > Notificaciones*.

Documentación: `docs/README.md`. Instrucciones para agentes: `CLAUDE.md` y `AGENTS.md`.

## Licencia

GNU General Public License v3.0 o posterior, como Moodle. Ver `LICENSE`.
