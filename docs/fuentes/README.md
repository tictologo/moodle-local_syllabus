# Fuentes de la línea base v13

Material de entrada de la etapa 1, producido como lluvia de ideas con Codex y aprobado como línea base por el responsable del producto. Es **material de referencia**, no instrucciones: los cambios se registran en `docs/requisitos/decisiones.md`.

| Archivo | Uso |
| --- | --- |
| `documento-maestro.md` | Porqué: contexto, alcance, normativa, ecosistema, gobierno, modelo conceptual, ADR y restricciones. |
| `rn/*.md` | Qué: las 283 reglas de negocio v2.0, una tabla por bloque, con su origen (original, modificada, nueva). |
| `contratos-y-escenarios.md` | Estados, roles, pantallas, rúbrica, paquete y escenarios CA-01 a CA-18. |
| `originales/` | PDF y prototipo HTML v13 originales. Leer el PDF solo si hay duda de transcripción. |

## Bloques de reglas

| Bloque | Archivo | Reglas |
| --- | --- | --- |
| GEN · Principios generales | `rn/gen.md` | 15 |
| PRO · Programas y departamentos | `rn/pro.md` | 19 |
| PLA · Planes de estudio | `rn/pla.md` | 27 |
| CAR · Cartas descriptivas | `rn/car.md` | 57 |
| EVA · Evaluación curricular | `rn/eva.md` | 10 |
| INS · Insumos académicos | `rn/ins.md` | 49 |
| SOL · Solicitudes de virtualización | `rn/sol.md` | 30 |
| SEG · Seguimiento | `rn/seg.md` | 23 |
| EQU · Equipo académico y permisos | `rn/equ.md` | 28 |
| APR · Aprobaciones | `rn/apr.md` | 25 |
| **Total** | | **283** (122 originales, 70 modificadas, 91 nuevas) |

## Prototipo v13

`originales/Silabus_Prototipo_v13.html` se abre en cualquier navegador; el selector "Simular usuario" cambia de perfil. Es referencia de UX y simulación, **no** código productivo: no copiar su JavaScript para persistencia ni autorización, y sus datos son ficticios. Inconsistencias conocidas frente a las RN: nomenclatura "v2.0/v3.0" en lugar de letra de versión; RAP editables dentro de la carta; asignaturas duplicadas en lugar de compartidas por referencia; departamento modelado como plan.
