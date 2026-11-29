# Contexto del proyecto (memoria compartida)

Este archivo es la memoria del proyecto **legible por cualquier agente** (Claude Code, Codex, Antigravity). Claude mantiene además una memoria interna propia; lo que importa para el trabajo se refleja aquí. Si un dato de este archivo contradice `docs/requisitos/decisiones.md`, prevalece el registro de decisiones.

Última sincronización: 2026-11-28 (diseño técnico, fase 3; articulación con Virtualización, contrato 1.1.0).

## Producto
- **Syllabus** (`local_syllabus`), plugin local de Moodle para la Universidad Católica Luis Amigó. Gestiona programas y departamentos, planes de estudio, cartas descriptivas, alineación curricular, insumos académicos, equipo académico, aprobaciones y solicitudes de virtualización hacia CREA.
- Responsable del producto: Alejandro. Idioma de trabajo: español.
- Repositorio: `tictologo/moodle-local_syllabus`. Entorno de pruebas: Moodle 4.5 local (Laragon), con el plugin en `moodle/local/syllabus`.
- Material de origen: lluvia de ideas v13 hecha con Codex (`docs/fuentes/`).

## Etapa y plan
- Etapa 1: ingeniería de requisitos, 30 nov – 11 dic 2026. **No se programa el plugin hasta la Puerta 3** (requisitos y diseño aprobados).
- Fases: Descubrimiento (30 nov–1 dic) → Requisitos (2–4 dic) → Maquetas y diseño (7–9 dic) → Validación y esqueleto (10–11 dic). Detalle en `docs/README.md`.
- Informe inicial con lectura de claridad, consistencia, vacíos y estrategia: Claude Doc compartido por Alejandro (contiene la lista de pendientes de información institucional).

- Inventario RN (fase 1) hecho: `docs/requisitos/catalogo-rn/` (283 RN: 231 vigentes, 32 ajustadas, 20 fusionadas, 0 por decidir) y `docs/requisitos/preguntas.md` (Q-01 a Q-31; críticas para Puerta 1: Q-01–03, Q-13–14, Q-22–24). Las 31 preguntas quedaron cerradas (D-010 a D-040), las 8 críticas de la Puerta 1 incluidas.

- Historias de usuario (fase 2) en `docs/requisitos/historias/`: 133 historias y 786 criterios Dado/cuando/entonces, con matriz `docs/requisitos/matriz-trazabilidad.md` (283 RN cubiertas) y cotejo normativo `docs/requisitos/cotejo-normativo-fase2.md`. Preguntas derivadas agrupadas en Q-35 a Q-54 (`preguntas.md`). **Puerta 2 aprobada el 2026-11-28**: Alejandro revisó las historias y aprobó todas las propuestas de Q-35 a Q-54 y de las alertas A1 a A7 (D-043). Siguiente: fase 3, maquetas y diseño técnico.

- **Fase 3, diseño técnico (28 nov 2026, aprobado por Alejandro, D-046):** `docs/diseno/` con 15 ADR, modelo de 35 tablas (ERD, diccionario y borrador XMLDB generados desde `docs/diseno/xmldb/esquema.py`), capabilities y matriz de permisos, estados, servicios, API pública, eventos y hooks, contrato 1.0.0 con Virtualización, amenazas y compatibilidad 5.3 verificada en el código fuente (`docs/hoja-de-ruta-5.3.md`). Catálogo RN ampliado a 287 (RN-PLA-28, RN-PLA-29, RN-SEG-24, RN-EQU-29 por D-043). Decreto 1330/2019 verificado para A1, A2, A4 y A5; ajustes aprobados en D-044. Moodle 4.5 usa Bootstrap 4.6.2: la interfaz usa módulos JS de Moodle y no fija atributos `data-bs-*` ni `data-toggle` (D-045, ADR-012). Pendientes: verificación literal restante de A7 y maquetas.
- **Articulación con Virtualización (28 nov 2026, Alejandro, D-048 a D-054):** Virtualización depende de Syllabus (D-004 resuelta), `requestitemid` único en Virtualización y sin registro de proyectos en Syllabus; cada objetivo lleva nivel cognitivo de Bloom (`cognitivelevel`, RN-CAR-58) y la denominación oficial es objetivos esenciales y transversales («complementario» queda en desuso para objetivos); Syllabus guarda dedicación solo por curso y no almacena ponderaciones (la regla 80/20 y las rutas de aprendizaje son de Virtualización, D-051); capabilities `adoptpackage` y `readadmitted` (D-052); lista `novelties` (D-053); conciliación idempotente y estados simulados que no pasan a reales (D-054). Contrato 1.1.0 en `docs/diseno/contrato-virtualizacion.md`; paquete para Virtualización en `docs/integracion/`. Totales: 133 historias, 835 criterios, 294 RN. D-055 (28 nov): toda unidad tiene sede administrativa (cinco sedes en el catálogo de lugares; nombres reales pendientes de Alejandro); un programa tiene una sede administrativa y la oferta multisede va en lugares de desarrollo (supuesto por confirmar). D-056 (28 nov): Código SUI obligatorio al crear la asignatura, distinto del código de 5 dígitos (RN-PLA-30; Q-57 sobre formato y unicidad). D-057 (malla con tipo de curso y carácter por plan) y D-058 (acompañamiento directo; horas sincrónicas y asincrónicas en asignaturas virtuales; Q-58, alerta A8 por verificar). Abiertas: Q-55 (cursos sin transversales) y Q-56 (clasificar nivel de un objetivo ya aprobado).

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

## Apolo (canal de comunicación)
Apolo es una plataforma basada en FreeScout (CRM/mesa de ayuda) con plugin de integración con Moodle. Será el canal de comunicación con el staff académico y el equipo de apoyo del departamento, para dejar la trazabilidad completa del proyecto en las conversaciones. Decisión de Alejandro (28 nov 2026): Syllabus se mantiene independiente de Apolo en la mensajería; la v1 envía solo con la mensajería de Moodle y la conexión a Apolo queda para una versión posterior (propuesta: Apolo como canal de salida de la mensajería de Moodle en el plugin de integración).

## Decisiones de negocio vigentes
Ver `docs/requisitos/decisiones.md` (D-001 a D-047). Resumen:
- Asignaturas de áreas comunes: cartas, insumos y solicitud de virtualización las gestiona el departamento propietario.
- CREA ve en lectura borradores y avance de todas las unidades.
- El código de 5 dígitos es la identidad de la asignatura; no hay variantes: otra carta o creditaje = asignatura nueva (D-010, D-011). En áreas comunes lo oficial es del departamento; los receptores solo siguen en lectura el estado de virtualización (D-012).
- Insumos: ligados a la carta vigente; ante nueva versión se rehacen con migración de temáticas coincidentes (D-013, D-014).
- Autoridad: suplencia con fechas (D-015); acta del comité curricular obligatoria para la vigencia de una carta (D-016); en vacancia asume el superior y las aprobaciones quedan en cola (D-017).
- Codificación: 99 consecutivos por unidad y luego nuevo código de unidad; versiones A–Z sin Ñ, después dos letras (D-018). Tipo de curso por catálogo; prerrequisitos opcionales (D-019).
- Planes: operaciones según estado vigente, en transición o histórico (D-020); 48 h por crédito sin excepción (D-021); cada SNIES es un programa (D-022). Tipo de programa académico en un solo campo, con "profesional universitario" en lugar de "pregrado" (D-037).
- Catálogos y RAP: autoridad y revisión de temáticas (D-023, D-024); aprobar con advertencias exige acuse y alerta trazable (D-025); se pueden duplicar cartas (D-026); rúbrica con criterios críticos (D-027); revisor disciplinar (D-028).
- Solicitudes: solo con lista de chequeo completa, borrador permitido y excepción manual (D-029); advertencia por modalidad no autorizada (D-030); cola y priorización viven en Virtualización (D-031); agrupación solo dentro de la unidad (D-032); complementación simulada como bloqueo (D-033).
- Operación: retiro de entregas (D-034); el DI solo ve sus proyectos (D-035); America/Bogota y recordatorios a 7 y 1 días (D-036).
- Ampliaciones (28 nov 2026): el acta en PDF también se exige en correcciones formales (D-016); el gestor curricular registra la asignación cuando asume la decanatura (D-017); el tipo de curso es obligatorio y los prerrequisitos se eligen con buscador entre asignaturas existentes del plan (D-019); la alerta de aprobar con advertencias llega a la decanatura y al responsable académico del programa (D-025); la excepción manual la concede solo el administrador técnico (D-029). Ampliaciones de la fase 2 (Q-32 a Q-34): los planes de estudio también exigen PDF del acta o acto para aprobarse (D-016); el carácter obligatorio o electivo va en la participación de cada plan y el catálogo de tipo de curso no incluye «electivo» (D-019); la excepción manual notifica a Recepción CREA y marca el paquete (D-029).
- Tipos de unidad (D-042, 28 nov 2026): programa académico formal, departamento académico y programa de educación continua. SNIES, registro calificado, tipo de programa académico, modalidades, perfil de egreso, propósito formativo, documento curricular y RAP solo aplican al programa formal; los demás se crean sin ellos. Detalle en Q-54; alerta normativa A7.
- Datos: entregables y evidencias no se anonimizan ni seudonimizan, por instrucción jurídica (D-038). El MVP no importa cartas existentes (D-039). La cobertura de la evaluación hacia RAP se deriva de los objetivos (D-040).

## Diseño de interfaces
- Guía de diseño v0.4 (aprobada por Alejandro; botón principal teal con clase propia, D-041): `docs/diseno/guia-diseno/`. Referencia: el header del campus, no los cursos. Cuatro colores (blanco, grafito, teal, naranja solo como indicador), iconos solo de silueta (FA6 `regular`), teal sin círculo en entidades y gris en metadatos, Roboto Condensed, componentes core de Moodle primero. Supuestos S1–S6 por confirmar.
- Toda maqueta por módulo copia `docs/diseno/guia-diseno/plantilla-base.html` (header del campus) y solo cambia `<main id="sy-contenido">`. Las maquetas empiezan después de la Puerta 1.

## Inconsistencias conocidas del prototipo v13
Nomenclatura "v2.0/v3.0" en lugar de letra de versión; RAP editables dentro de la carta; asignaturas duplicadas (Matemáticas básicas 10103 y 10401) en lugar de compartidas por referencia; departamento modelado como plan (CAT-104). No reproducirlas.
- **D-059 (28 nov 2026, QN-APR-3):** la aprobación agrupada solo incluye registros sin advertencias ni acta; el resto se decide uno por uno (RN-APR-26, CA-APR-08.5 a 08.7); bandeja con «Revisar»/«Retirar» con icono, color y nombre accesible, sin leyenda (CA-APR-01.5). Totales: 835 CA, 294 RN.
- **D-060 (28 nov 2026):** sin colaborador de insumos vigente, el responsable académico puede editar y remitir los insumos (RN-INS-50, CA-INS-03.10 a 03.12); con colaborador vigente no edita. Totales: 835 CA, 294 RN.
- **D-061 (28 nov 2026):** confirmadas sin cambios la fecha de recepción completa = fecha del envío (nuevo envío tras devolución) y la solicitud única por asignatura común con contextos de uso.
- **D-062 (28 nov 2026):** código de solicitud/proyecto = código de asignatura + letra de versión curricular (10401B), etiqueta no clave (la clave es `requestitemid`); un código por ítem; la corrección r no lo cambia; consecutivo y momento en Q-59; columna de avance de la lista de chequeo. Contrato 1.2.0. Totales: 835 CA, 294 RN.
- **D-062 ajustada (28 nov 2026, Q-59 cerrada):** una sola solicitud activa por asignatura y versión de la carta (también en agrupadas); otra solo tras cancelar la anterior con motivo, con consecutivo -2. Q-60 abierta (cerrar una admitida). Totales: 835 CA, 294 RN.
- **D-063 (28 nov 2026):** catálogo inicial de modalidades presencial, virtual, híbrida y a distancia (sin «dual») y sedes Medellín, Bogotá, Manizales, Apartadó, Montería; alerta A9 (el Decreto 0529/2024 reconoce «dual» y define la híbrida como combinación con virtual) por decidir. Totales: 835 CA, 294 RN.
- **D-064 (28 nov 2026):** «fecha deseada de oferta» pasa a «entrega requerida» (fecha en que el programa necesita recibir el curso terminado); `desireddate` no cambia.
- **D-065 (28 nov 2026):** Seguimiento: receptor ve solo estado y avance; adopción de paquete la registra Virtualización (simulada en el MVP); observaciones abierta/atendida; bandera verde o reloj naranja de entrega comprometida vs requerida. Totales: 835 CA, 294 RN.
- **D-066 (28 nov 2026):** etapas de seguimiento: preparación, recibida, en cola, en proceso, entregado (bloqueo = marca); las calcula Syllabus, no viajan en el contrato. Totales: 835 CA, 294 RN.
- **D-067 (28 nov 2026):** v1 sin dependencia de Apolo; mensajería solo nativa de Moodle (N1 a N10); Apolo como canal de salida queda en la hoja de ruta (R-05), con alerta A10 (Ley 1581/2012) por verificar.
- **D-068 (28 nov 2026):** guía de diseño v0.5: botones de icono de acción de fila en pastel (Requisitos/Revisar azul, RAP lila, Retirar/Eliminar rojo), solo acciones de fila, con nombre accesible.
- **D-069 (28 nov 2026):** cierran Q-55 a Q-58 y Q-60, A8 y A9: cursos sin transversales permitidos; Bloom en objetivo aprobado = corrección formal con acta; Código SUI «PSM 033» con aviso sin bloqueo; modalidad de la asignatura del catálogo (desglose solo virtual); Recepción CREA cierra solicitudes admitidas; asincrónicas cuentan como acompañamiento directo; modalidad «dual» agregada y la híbrida registra sus componentes. Totales: 835 CA, 294 RN.
- **D-070 (29 nov 2026):** los catálogos los gestiona el administrador de la plataforma: `managecatalogs` sin arquetipo por defecto (el gestor curricular ya no la tiene) y los administradores del sitio la tienen sin rol; es la única capability con `doanything = true`. Versión 0.1.2.
- **D-071 (decidida, 29 nov 2026):** la exportación de privacidad reduce cada denegación del actor a acción, tipo de registro, acción intentada y fecha; el historial guarda la evidencia completa (D-038).
- **Correcciones de S1 por la revisión de Codex (29 nov 2026, versión 0.1.3):** migración de D-070 desde 0.1.1; tipos de objetivo por acción en `policy::TARGETS`; `permission_service::require_access_by_id()` registra también los ids inexistentes (motivo `notfound`, sin atribuir entidad ni unidad); exportación de privacidad minimizada (D-071). Una concesión deliberada a un rol de arquetipo `manager` se conserva y se avisa en la actualización (Alejandro, 29 nov). Informe: `docs/revisiones/codex/2026-11-29-seguridad-s1.md`.

## Fase 4 · esqueleto del plugin (28 nov 2026)
- Calendario de Alejandro: instalación en Moodle 4.5 en enero de 2027; funcionamiento en Moodle 5.3 en julio de 2027. El esqueleto es compatible con ambas desde el inicio; lo propio de 5.3 va a `docs/hoja-de-ruta-5.3.md` (R-06 a R-08 nuevas).
- Versión 0.1.0 (alfa): `version.php` (`requires` 2024100700, `supported` [405, 503]), `db/install.xml` (generado por `docs/diseno/xmldb/generar.py`, ya no hay copia en `docs/diseno/xmldb/`), 12 capabilities, `db/hooks.php` (navegación principal), `db/services.php` vacío, ajustes, proveedor de privacidad según D-038, hooks del contrato (`project_status_requested`, `project_access_requested`) con sus DTO, `api\version::CURRENT = 1.2.0`, página de inicio, iconos de la guía y pruebas PHPUnit/Behat.
- Prioridades permanentes de Alejandro para el código: estándares de Moodle, seguridad en toda la arquitectura y rendimiento (sin consultas en bucles, MUC donde aplique, índices). La revisión de la base de datos en producción queda para después: notas en `docs/diseno/notas-bd-produccion.md`.
- Producción se instala desde el paquete de liberación: `.gitattributes` excluye `docs/`, `.claude/` y `.github/`.

## Hoja de ruta del MVP (28 nov 2026, aprobada por Alejandro)
- `docs/hoja-de-ruta.md`: 14 sesiones de 5 h en 7 días (S1 cimientos de seguridad → S14 cierre y versión 0.9 candidata), alcance = 118 historias «Debe» + HU-GEN-11; 14 historias fuera del MVP. Es la fuente de verdad del avance; la mantiene el agente `seguimiento` al cerrar cada sesión.
- **S1 · Cimientos de seguridad (28 nov 2026, PR #26, fusionado):** versión 0.1.1. `permission_service::check()`/`require_access()` evalúa en servidor usuario activo, capability, asignación vigente, ámbito, acción y estado, según la matriz de `policy`; las denegaciones quedan en el historial inmutable (`recorder`, acción `access_denied`). Vigencias por días completos en America/Bogota (`institutional_clock`, `validity_calculator`). Generador del piloto ficticio en `tests/generator/lib.php` (`create_pilot()`: 101 Administración de Empresas, 104 Ciencias Básicas, usuarios `pilot_*`). 30 criterios con prueba. Pendientes: acciones de consulta antes de S4/S5, rendimiento de `check()` en S6. La revisión de seguridad de Codex de S1 y S2 se hace al cerrar S2 (Alejandro, 29 nov), con la indicación en `docs/revisiones/codex/indicacion-revision-seguridad-s1-s2.md`.
