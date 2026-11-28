# Contexto del proyecto (memoria compartida)

Este archivo es la memoria del proyecto **legible por cualquier agente** (Claude Code, Codex, Antigravity). Claude mantiene además una memoria interna propia; lo que importa para el trabajo se refleja aquí. Si un dato de este archivo contradice `docs/requisitos/decisiones.md`, prevalece el registro de decisiones.

Última sincronización: 2026-11-27.

## Producto
- **Syllabus** (`local_syllabus`), plugin local de Moodle para la Universidad Católica Luis Amigó. Gestiona programas y departamentos, planes de estudio, cartas descriptivas, alineación curricular, insumos académicos, equipo académico, aprobaciones y solicitudes de virtualización hacia CREA.
- Responsable del producto: Alejandro. Idioma de trabajo: español.
- Repositorio: `tictologo/moodle-local_syllabus`. Entorno de pruebas: Moodle 4.5 local (Laragon), con el plugin en `moodle/local/syllabus`.
- Material de origen: lluvia de ideas v13 hecha con Codex (`docs/fuentes/`).

## Etapa y plan
- Etapa 1: ingeniería de requisitos, 30 nov – 11 dic 2026. **No se programa el plugin hasta la Puerta 3** (requisitos y diseño aprobados).
- Fases: Descubrimiento (30 nov–1 dic) → Requisitos (2–4 dic) → Maquetas y diseño (7–9 dic) → Validación y esqueleto (10–11 dic). Detalle en `docs/README.md`.
- Informe inicial con lectura de claridad, consistencia, vacíos y estrategia: Claude Doc compartido por Alejandro (contiene la lista de pendientes de información institucional).

## Reglas permanentes
1. Cada liberación se verifica en Moodle 4.5 y 5.3; lo no compatible va a `docs/hoja-de-ruta-5.3.md`.
2. Ningún merge a `main` sin la batería oficial de Moodle (moodle-plugin-ci) en verde en toda la matriz 4.5 + 5.3: `docs/calidad/bateria-pruebas.md`. Moodle 5.3 exige PHP 8.3+, PostgreSQL 17 y MariaDB 11.4; el código debe seguir siendo compatible con PHP 8.1 por Moodle 4.5.
3. Toda regla de negocio u operación se coteja con la normativa colombiana vigente de educación superior (MEN). Una desalineación se reporta a Alejandro como **ALERTA NORMATIVA**; no se resuelve en silencio.
4. Datos de prueba ficticios pero curricularmente coherentes; caso piloto Administración de Empresas + departamento de Ciencias Básicas.
5. Vocabulario canónico en `docs/requisitos/glosario.md`.

## Plugin hermano: Virtualización
- Se diseña en paralelo (nombre por definir). Relación estrecha con Syllabus en datos y flujo de trabajo.
- Dependencia probable: Virtualización solo se instala si Syllabus existe y opera (por confirmar).
- En el MVP de Syllabus, los estados de proyecto son simulados y no hay aceptación final real.
- Propuesta técnica: integración por API PHP pública de Syllabus y eventos, sin lecturas directas de tablas.

## Decisiones de negocio vigentes
Ver `docs/requisitos/decisiones.md` (D-001 a D-008). Resumen:
- Asignaturas de áreas comunes: cartas, insumos y solicitud de virtualización las gestiona el departamento propietario.
- CREA ve en lectura borradores y avance de todas las unidades.

## Diseño de interfaces
- Guía de diseño v0.3 (borrador, pendiente de aprobación): `docs/diseno/guia-diseno/`. Referencia: el header del campus, no los cursos. Cuatro colores (blanco, grafito, teal, naranja solo como indicador), iconos solo de silueta (FA6 `regular`), teal sin círculo en entidades y gris en metadatos, Roboto Condensed, componentes core de Moodle primero. Supuestos S1–S6 por confirmar.
- Toda maqueta por módulo copia `docs/diseno/guia-diseno/plantilla-base.html` (header del campus) y solo cambia `<main id="sy-contenido">`. Las maquetas empiezan después de la Puerta 1.

## Inconsistencias conocidas del prototipo v13
Nomenclatura "v2.0/v3.0" en lugar de letra de versión; RAP editables dentro de la carta; asignaturas duplicadas (Matemáticas básicas 10103 y 10401) en lugar de compartidas por referencia; departamento modelado como plan (CAT-104). No reproducirlas.
