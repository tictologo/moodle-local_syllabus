# Hoja de ruta Moodle 5.3

Registro exigido por D-008: lo que no funcione en Moodle 5.3, o lo que se aprovechará cuando 4.5 deje de ser la base. Cada entrada indica origen, efecto y plan. Análisis completo en `diseno/compatibilidad-5.3.md`.

| ID | Fecha | Tema | Estado | Efecto | Plan |
| --- | --- | --- | --- | --- | --- |
| R-01 | 2026-11-28 | Bootstrap 4.6.2 (4.5) frente a Bootstrap 5 con capa `bs4-compat` obsoleta (5.x, retiro en 6.0) | Decidido (D-045) | Atributos `data-toggle` dejarán de funcionar en 6.0; `data-bs-*` no funciona en 4.5 | Componentes JS de Moodle y prefijo por rama (ADR-012). Al retirar 4.5, pasar a `data-bs-*` puro. |
| R-02 | 2026-11-28 | `\core\router` (rutas con atributos) | Aplazado | Ninguno; el MVP usa páginas clásicas | Reevaluar URLs limpias cuando la base sea 5.x. |
| R-03 | 2026-11-28 | Callback `render_navbar_output` | Vigilar | Funciona en 4.5 y 5.3; podría pasar a hook | Revisar las notas de actualización de cada versión menor. |
| R-04 | 2026-11-28 | Sintaxis PHP 8.2+ | Aplazado | No se usa mientras se soporte 4.5 (PHP 8.1) | Adoptar `readonly class` y constantes tipadas al retirar 4.5. |
| R-05 | 2026-11-28 | Conexión con Apolo (FreeScout con plugin para Moodle) como canal de mensajería | Aplazado (D-067) | Ninguno en la v1: Syllabus envía N1 a N10 solo con la mensajería nativa de Moodle | Proponer, sin decidir, que Apolo sea canal de salida de la mensajería de Moodle sin que Syllabus lo conozca. Antes, validar con la Ley 1581/2012 (alerta A10). |
| R-06 | 2026-11-28 | Metadatos de PHPUnit | Vigente | 4.5 usa PHPUnit 9.6, que solo lee anotaciones en docblock; 5.3 usa PHPUnit 11.5, que lee atributos y depreca las anotaciones. moodle-cs exige en 4.5 el docblock pegado a la clase | Cada clase de prueba lleva los atributos `#[CoversClass]` antes del docblock y `@covers` dentro de él: 9.6 lee el docblock y 11.5 los atributos (con atributos ignora las anotaciones, sin aviso). Nada que cambie la ejecución (`#[DataProvider]`, `#[Depends]`) mientras se soporte 4.5: los casos se recorren dentro de la prueba. Al retirar 4.5, quitar las anotaciones. |
| R-07 | 2026-11-28 | Callback `get_fontawesome_icon_map` en `lib.php` | Vigilar | Funciona igual en 4.5 y 5.3 | Revisar en cada versión menor si pasa a hook, como pasó con la navegación principal. |
| R-08 | 2026-11-28 | Motor de base de datos | Recomendado | 5.3 exige PostgreSQL 17 o MariaDB 11.4; la CI prueba 4.5 sobre esos mismos motores | Instalar en enero de 2027 sobre PostgreSQL 17 o MariaDB 11.4 para que el paso a 5.3 en julio de 2027 no exija migrar la base (`diseno/notas-bd-produccion.md`, BD-08). |

Ninguna función del diseño de la fase 3 queda sin soporte en 5.3. Calendario (Alejandro, 28 nov 2026): instalación en Moodle 4.5 en enero de 2027 y funcionamiento en Moodle 5.3 en julio de 2027; el esqueleto 0.1.0 corre la batería en ambas ramas.

## Verificación de la candidata 0.9.0 (S14, 1 dic 2026)

- La prueba en 5.3 es la batería de moodle-plugin-ci del PR, en las cuatro combinaciones (4.5 con PHP 8.1 y PostgreSQL, 4.5 con PHP 8.3 y MariaDB, 5.3 con PHP 8.3 y PostgreSQL, 5.3 con PHP 8.4 y MariaDB). Hasta S13 todas las sesiones fusionadas pasaron en verde en 5.3 sin diferencias funcionales (S13: PR #63 fusionado, squash 44d2429, 1 dic 2026, batería en verde en las cuatro combinaciones en la cabeza 78f3dd5); las adaptaciones hechas por rama son las de R-01 (prefijo `data-`/`data-bs-` y clases `me-2`/`mr-2` según la rama, `bootstrap.php`) y R-06 (atributos de PHPUnit 11).
- S14 no añade tablas ni cambios de esquema (0.9.0, 2026120103: solo número de versión, sin paso de actualización).
- Prueba automatizada nueva `tests/compatibility_test.php` (CA-GEN-10.1 y 10.4): componente y `requires` de 4.5, sin rutas físicas al plugin ni atributos `data-toggle`/`data-bs-*` fijos.
- El recorrido de punta a punta (`tests/behat/e2e.feature`) va sin JavaScript para que corra igual en las dos ramas.
- Sin entradas nuevas de diferencias: si la batería del PR de S14 muestra alguna en 5.3, se registra aquí antes de etiquetar la 0.9.0 (CA-GEN-10.5).
- Pendiente de revisión explícita (CA-GEN-10.3): la protección de la rama `main` en GitHub; no se puede verificar desde el repositorio.

## Verificación de 0.9.2 (S16, 1 dic 2026)

- S16 no añade tablas ni cambios de esquema (0.9.2, 2026120105: solo número de versión). Usa solo APIs públicas: formularios con `autocomplete`, `single_select`, mensajería y eventos ya existentes.
- La prueba en 5.3 es la batería de moodle-plugin-ci del PR en las cuatro combinaciones; si muestra alguna diferencia, se registra aquí antes de fusionar.

## Verificación de 1.0.0 (S19, 1 dic 2026)

- Sin tablas nuevas ni paso de actualización (1.0.0, 2026120109: número de versión y madurez estable). Añade `db/caches.php` con una caché de petición (`cache_store::MODE_REQUEST`), API de MUC disponible igual en 4.5 y 5.3.
- La batería suma el paso «Upgrade from 0.9.0 with the pilot»: instala 0.9.0 con el piloto ficticio, actualiza al código del PR y ejecuta `admin/cli/check_database_schema.php`, en las cuatro combinaciones. En 5.1 y posteriores los plugins viven en `public/`, mientras `config.php` y `admin/cli` siguen en la raíz (comprobado en la batería de 5.3 del PR #74); el paso elige la carpeta del plugin según exista `public/`. Si la batería de 5.3 muestra otra diferencia, se registra aquí antes de fusionar.
- R-08 sigue vigente: instalar en enero de 2027 sobre PostgreSQL 17 o MariaDB 11.4.


## Verificación de 1.0.1 (corrección Codex S16-S19 y pasada final de Antigravity, 2 dic 2026)

- Sin tablas nuevas ni paso de actualización (1.0.1, 2026120200: solo número de versión). La confirmación del lote usa `$SESSION` y la visibilidad de categorías `core_course_category::get(..., $user)`, APIs iguales en 4.5 y 5.3. CSS nuevo con una consulta de medios y `overflow-wrap: anywhere`; `min()` se descartó porque el validador de stylelint de la batería 5.3 lo rechaza.
- **La pasada de interfaces de Antigravity (1.0.0) solo cubrió 4.5:** no había sitio 5.3. En 5.3 la verificación de esta versión es la batería de CI del PR #78 (PHPUnit y Behat sin JavaScript en las cuatro combinaciones). Si muestra alguna diferencia, se registra aquí antes de fusionar.
- **Pendiente de revisión visual en un sitio 5.3 (antes de julio de 2027):** menús, modales y pestañas con Bootstrap 5; `visually-hidden`; el selector `.custom-select`/`form-select` (AG-20, persistente en 4.5 con Bambuco); rutas bajo `public/local/syllabus`; descarga del área `package` por `pluginfile`; subida real de un recurso en `delivery_resource.php`. Lo hace Antigravity cuando exista la instancia (pregunta 3 de su informe).
- **1.0.2 (2026120201):** solo cambia quién ve los nombres de los recursos en la lista de chequeo (D-099 b), con `has_capability` y el motor de permisos; sin diferencias esperadas en 5.3. La prueba es la batería del PR.

## Verificación de 1.1.0 (pasada visual en sitios 4.5 y 5.3, 6 dic 2026)

- Primera revisión visual en un sitio Moodle 5.3 real (5.3.2, tema `boost`, PHP 8.3, MySQL 8.4), a 1280×800 y 390×844, con el piloto sembrado. Informe: `docs/revisiones/antigravity/2026-12-06-pasada-visual-1.1.md` (11 hallazgos, ninguno bloqueante). Sin tablas nuevas en 1.1.0 (2026120603).
- Diferencias encontradas y qué se hizo en 1.1.0:
  - `<select>` con doble indicador: `page::filter_bar` mezclaba `custom-select form-select`; ahora emite `form-select` en 5.x y `custom-select` en 4.x, con el margen por rama (`bootstrap::margin_end`). Los `single_select` y `url_select` de core que muestran un triángulo extra quedan como observación (es de core, no del plugin).
  - `dl.row.sy-ficha` desbordaba en móvil por el gutter de Bootstrap 5: márgenes laterales en cero.
  - Tablas de catálogos y del asistente de migración: envueltas en `.table-responsive`.
  - Filtros: cada etiqueta viaja con su control (no se separan en pantallas estrechas).
- Sin cambio en el plugin (de core): la navegación principal de 5.3 se hidrata en React tras la carga y trunca las migas en móvil; se vigila.
- Pendiente de decisión o iteración posterior: `tracking.php` con 10 columnas pide desplazamiento horizontal en 1280 px en 5.3 (se acotó el caso sin `unitid`, no el ancho).
