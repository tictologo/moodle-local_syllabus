# Historias de usuario · Fase 2 (Puerta 2)

Historias por bloque con criterios de aceptación verificables, trazadas a las RN depuradas (`../catalogo-rn/`) y a las decisiones (`../decisiones.md`). Elaboradas por la analista de requisitos; **pendientes de revisión de Alejandro (Puerta 2, 4 dic 2026)**.

Prevalencia: decisiones > RN depuradas > documento maestro > prototipo v13. Vocabulario: solo términos de `../glosario.md`.

## Archivos

| Archivo | Bloque | Prefijo |
| --- | --- | --- |
| [gen.md](gen.md) | Transversal: seguridad, permisos efectivos, auditoría, privacidad, notificaciones, integración con Virtualización, compatibilidad | HU-GEN |
| [pro.md](pro.md) | Programas y departamentos, catálogos y referentes | HU-PRO |
| [pla.md](pla.md) | Planes de estudio, asignaturas y participaciones | HU-PLA |
| [car.md](car.md) | Cartas descriptivas y versionamiento | HU-CAR |
| [eva.md](eva.md) | Evaluación curricular | HU-EVA |
| [ins.md](ins.md) | Insumos académicos | HU-INS |
| [sol.md](sol.md) | Solicitudes de virtualización y paquete académico | HU-SOL |
| [seg.md](seg.md) | Seguimiento (estados simulados en el MVP, D-003) | HU-SEG |
| [equ.md](equ.md) | Equipo académico, asignaciones y suplencias | HU-EQU |
| [apr.md](apr.md) | Aprobaciones | HU-APR |
| [../matriz-trazabilidad.md](../matriz-trazabilidad.md) | RN → historia → criterio → prueba | — |
| [../cotejo-normativo-fase2.md](../cotejo-normativo-fase2.md) | Alertas normativas consolidadas (A1–A7) y lo verificado | — |

**Totales:** 133 historias y 797 criterios; las 289 RN del catálogo quedan cubiertas (283 de la línea base más las nuevas) (las 20 fusionadas, por su canónica). Las preguntas que dejaron las historias se agrupan en Q-35 a Q-54 de `../preguntas.md`; Alejandro las aprobó con su propuesta y revisó las historias (D-043, Puerta 2).

## Plantilla de historia

```markdown
### HU-<BLOQUE>-NN · <Título con verbo>

| Campo | Valor |
| --- | --- |
| Actor | <término del glosario> |
| Historia | Como <actor>, quiero <necesidad>, para <valor>. |
| Prioridad | Debe · Debería · Podría (MVP) · Posterior |
| Tipo | Funcional · Seguridad · Técnica · Integración |
| RN | RN-XXX-NN, … (solo canónicas; una fusionada se cita por su canónica) |
| Decisiones | D-0NN, … |
| Depende de | HU-…, … |

**Precondiciones:** …

**Flujo principal:** 1. … 2. …

**Excepciones:** E1 … E2 …

**Criterios de aceptación**

- **CA-<BLOQUE>-NN.1** · Dado …, cuando …, entonces …
- **CA-<BLOQUE>-NN.2** · (negativo de permisos) Dado …, cuando …, entonces …

**Pruebas:** PHPUnit `<clase o servicio>` · Behat `@local_syllabus @<bloque>`
```

## Convenciones

1. **Criterios verificables.** Cada criterio se comprueba con una prueba automatizada (PHPUnit o Behat) o con una revisión explícita indicada como tal. Nada de "fácil", "rápido" o "adecuado" sin medida.
2. **Negativos obligatorios.** Toda historia que modifica datos incluye al menos un criterio negativo de permisos (actor sin capability, sin asignación vigente, fuera de ámbito o con el registro en un estado que no lo admite). El permiso efectivo se evalúa en servidor: usuario activo + capability + asignación vigente + ámbito + acción + estado (contratos §02).
3. **Fechas.** Zona horaria America/Bogota (D-036). Las fronteras de vigencia se prueban en el instante inicial y final.
4. **Estados.** Las transiciones las controla el servidor (contratos §01); la interfaz nunca infiere estado por los botones visibles.
5. **Datos de ejemplo** ficticios (D-005), caso piloto Administración de Empresas + departamento de Ciencias Básicas, marcados *(ficticio)*.
6. **Sin decisiones nuevas en silencio.** Lo que no resuelven las RN ni las decisiones va a la sección «Preguntas nuevas» del archivo, con propuesta; el registro de decisiones solo lo cambia Alejandro.
7. **Normativa.** Lo que pueda chocar con la normativa colombiana se marca `> ALERTA NORMATIVA:` con norma, punto y decisión requerida. No se afirma contenido normativo sin verificarlo: se escribe «por verificar».
8. **Ampliaciones del 28 nov.** Q-32 a Q-34 quedaron cerradas por Alejandro con la propuesta recomendada (ampliaciones de D-016, D-019 y D-029); las historias las citan como «D-0xx ampliada por Q-xx».

## Cierre de cada archivo

Cada archivo termina con: «Preguntas nuevas» (si hay), «Alertas normativas» (si hay) y «Cobertura RN» (tabla RN → HU → CA). La matriz global se construye a partir de esas tablas.
