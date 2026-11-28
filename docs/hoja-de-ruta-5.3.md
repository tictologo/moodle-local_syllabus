# Hoja de ruta Moodle 5.3

Registro exigido por D-008: lo que no funcione en Moodle 5.3, o lo que se aprovechará cuando 4.5 deje de ser la base. Cada entrada indica origen, efecto y plan. Análisis completo en `diseno/compatibilidad-5.3.md`.

| ID | Fecha | Tema | Estado | Efecto | Plan |
| --- | --- | --- | --- | --- | --- |
| R-01 | 2026-11-28 | Bootstrap 4.6.2 (4.5) frente a Bootstrap 5 con capa `bs4-compat` obsoleta (5.x, retiro en 6.0) | Decidido (D-045) | Atributos `data-toggle` dejarán de funcionar en 6.0; `data-bs-*` no funciona en 4.5 | Componentes JS de Moodle y prefijo por rama (ADR-012). Al retirar 4.5, pasar a `data-bs-*` puro. |
| R-02 | 2026-11-28 | `\core\router` (rutas con atributos) | Aplazado | Ninguno; el MVP usa páginas clásicas | Reevaluar URLs limpias cuando la base sea 5.x. |
| R-03 | 2026-11-28 | Callback `render_navbar_output` | Vigilar | Funciona en 4.5 y 5.3; podría pasar a hook | Revisar las notas de actualización de cada versión menor. |
| R-04 | 2026-11-28 | Sintaxis PHP 8.2+ | Aplazado | No se usa mientras se soporte 4.5 (PHP 8.1) | Adoptar `readonly class` y constantes tipadas al retirar 4.5. |
| R-05 | 2026-11-28 | Conexión con Apolo (FreeScout con plugin para Moodle) como canal de mensajería | Aplazado (D-067) | Ninguno en la v1: Syllabus envía N1 a N10 solo con la mensajería nativa de Moodle | Proponer, sin decidir, que Apolo sea canal de salida de la mensajería de Moodle sin que Syllabus lo conozca. Antes, validar con la Ley 1581/2012 (alerta A10). |

Ninguna función del diseño de la fase 3 queda sin soporte en 5.3.
