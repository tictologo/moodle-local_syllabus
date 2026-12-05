# Guía de recorrido manual · local_syllabus 1.0.2

> Documento de trabajo de Alejandro para las pruebas manuales antes de liberar. **Se usa dos veces:** (1) ahora, para validar **lenguaje** y **lógica** con el plugin tal como está; (2) después del ajuste visual, para validar **interfaz** contra los prototipos. Los hallazgos de ambas pasadas se consolidan en la plantilla del final (§7) y en `docs/pruebas/glosario-visible.md`.
>
> Los datos del piloto son **ficticios** (D-005). Esta guía no contiene contraseñas: ver §2.

## 1. Cómo usar esta guía

Cada pantalla (código `P-xxx`) trae el mismo bloque:

| Parte | Qué hace |
| --- | --- |
| **URL y rol** | Dónde entrar y con qué usuario `pilot_*`. Todas las rutas cuelgan de `/local/syllabus/` salvo que se indique. |
| **Pasos** | Qué hacer, en el orden del flujo real. |
| **☐ 1 Interfaz vs prototipo** | La maqueta aprobada (`docs/maquetas/…/prototipo.html`, se abre en el navegador) y la pestaña del prototipo original v13 (`/mnt/project-files/Silabus_Prototipo_v13.html`) para comparar lado a lado. Incluye un espacio para **mejoras visuales libres**, también las que **van más allá de los prototipos**. |
| **☐ 2 Lenguaje** | Términos visibles en esa pantalla (de `lang/es` y `lang/en`), con una columna vacía para el **término institucional** de la Universidad Católica Luis Amigó. La lista completa por módulo está en `docs/pruebas/glosario-visible.md`. |
| **☐ 3 Lógica** | Qué debería entender y observar, estados y transiciones, y qué pasa si entra otro rol. |

**Pasada 1 (ahora):** marque las casillas 2 y 3. En la 1 puede ya anotar mejoras visuales libres, pero no comparar fidelidad al prototipo (el plugin hoy usa la interfaz nativa de Moodle).
**Pasada 2 (tras el ajuste visual):** repita el recorrido marcando solo la casilla 1; use los hallazgos de lenguaje y lógica como regresión.

Convenciones: ✅ correcto · ⚠ dudoso · ❌ falla. Escriba el hallazgo en la plantilla (§7) con el código de pantalla.

## 2. Sitios de prueba y credenciales

| Sitio | URL | Contenido | Uso recomendado |
| --- | --- | --- | --- |
| Sitio 1 | `https://localhost/moodle` | Moodle 4.5 (tema `bambuco`) con piloto sembrado antes de 0.8.1 y datos creados por Antigravity (cartas, entregas, solicitud 10401B, usuarios `pilot_ines`, `pilot_rocio`). | Ver estados avanzados (CREA, seguimiento). Faltan tipologías de recurso (AG-49): cree una como Tomás. |
| Sitio 2 | `https://pruebasmoodle.test` | Instalación limpia desde ZIP 1.0.0 + `seed_pilot.php` (solo los 7 usuarios y el escenario base). | Recorrido completo desde cero. |

Los dos estaban en `local_syllabus` 1.0.0; **actualice a 1.0.2** (`php admin/cli/upgrade.php --non-interactive`, o *Administración > Notificaciones*) y confirme la versión `2026120201` en *Administración > Complementos*.

### Usuarios y contraseña

**La contraseña no está en el repositorio, a propósito.** `cli/seed_pilot.php` asigna a cada `pilot_*` una contraseña **aleatoria distinta** y la escribe solo en `<dataroot>/local_syllabus_pilot_credentials.txt` (un `usuario<TAB>contraseña` por línea, permisos 0600) del sitio donde se ejecutó; nunca en pantalla ni en logs. Para obtenerlas: abra ese archivo en el equipo del sitio (la ruta `dataroot` está en el `config.php`), o restablezca la contraseña desde *Administración > Usuarios*. Los informes de Antigravity (`docs/revisiones/antigravity/`) tampoco la registran. Las cuentas `pilot_ines` y `pilot_rocio` las creó Antigravity a mano en el sitio 1: su contraseña la fijó esa sesión y no consta; restablézcala. Las cuentas de administrador (`admin`) son las de cada instalación de Moodle.

| Usuario | Persona ficticia | Rol Syllabus | Ámbito | Vigencia | Sitio |
| --- | --- | --- | --- | --- | --- |
| `pilot_sofia` | Sofía Ríos | Gestor curricular (rol Moodle `manager` en el sistema) | Institucional | — | 1 y 2 |
| `pilot_tomas` | (administrador técnico) | Rol `syllabustechadmin`: catálogos, excepción manual, lectura | Institucional | — | 1 y 2 |
| `pilot_laura` | Laura Gómez | Responsable académico | Programa 101 Administración de Empresas | Desde 2026-01-01 | 1 y 2 |
| `pilot_andres` | Andrés Ruiz | Responsable académico | Departamento 104 Ciencias Básicas | Desde 2026-01-01 | 1 y 2 |
| `pilot_marta` | Marta Díaz | Supervisor académico | 104 (lectura) | Desde 2026-01-01 | 1 y 2 |
| `pilot_carlos` | Carlos Peña | Colaborador de cartas | Asignatura 10401 | **2027-02-01 a 2027-03-31** | 1 y 2 |
| `pilot_julian` | Julián Mora | Colaborador de insumos | Asignatura 10401 | **2027-02-01 a 2027-06-30** | 1 y 2 |
| `pilot_ines` | Inés Suárez | Revisor disciplinar de una entrega | Entrega #2 | — | Solo 1 |
| `pilot_rocio` | Rocío Castro | Recepción CREA (rol de sistema con `local/syllabus:receive` y `view`) | Todas las unidades | — | Solo 1 |
| `admin` | — | Administrador del sitio (lectura de todo, D-083) | Todo | — | 1 y 2 |

> **Carlos y Julián no pueden operar hoy** (2 dic 2026): sus asignaciones arrancan en 2027. Para probarlos, como `pilot_andres` cree asignaciones con vigencia actual (P-031). En el sitio 2 no existen `pilot_ines` ni `pilot_rocio`: cree usuarios Moodle y asígneles el rol/asignación (P-081 para el revisor; para Recepción CREA, un rol de sistema con las capabilities `local/syllabus:receive`, `local/syllabus:view` y las de lectura que quiera).

### Datos que trae el piloto (ficticios)

Unidades: **101** Administración de Empresas (programa) y **104** Ciencias Básicas (departamento). Asignaturas: **10106** Gestión de proyectos (101) y **10401** Matemáticas básicas y **10402** Estadística (104), todas 3 créditos y 144 h. Cartas `A r1` en borrador de las tres y una entrega en borrador de 10401. **No hay** referentes, RAP, planes, aprobaciones ni solicitudes: usted los crea durante el recorrido. El e2e automatizado `tests/behat/e2e.feature` recorre el mismo camino y sirve de referencia.

## 3. Mapa del flujo por roles

Quién hace qué y a quién le pasa el turno:

```mermaid
flowchart TD
  TOM[Tomás · administrador técnico<br/>carga catálogos] --> SOF1[Sofía · gestor curricular<br/>verifica catálogos]
  SOF1 --> SOF2[Sofía crea unidades<br/>y asigna responsable, supervisor, decanatura]
  SOF2 --> LAU[Laura · responsable 101<br/>referentes, RAP, plan, asignaturas]
  SOF2 --> AND[Andrés · responsable 104<br/>asignaturas comunes, equipo]
  LAU -- solicita asignatura nueva --> AND
  AND --> CAR[Carlos · colaborador de cartas<br/>redacta la carta]
  AND --> CAR
  CAR -- remite --> AND
  AND -- aprueba con acta del comité --> VIG((Carta vigente))
  VIG --> LAU2[Laura adopta la revisión<br/>en su plan · contribución a RAP]
  VIG --> JUL[Julián · colaborador de insumos<br/>desarrolla temáticas y recursos]
  JUL -- remite --> INE[Inés · revisor disciplinar<br/>comenta]
  INE --> AND2[Andrés valora con rúbrica]
  AND2 -- entrega aprobada --> SOL[Andrés prepara y envía<br/>solicitud a CREA]
  SOL --> ROC[Rocío · Recepción CREA<br/>admite o devuelve]
  ROC -- devuelve --> SOL
  ROC -- admite --> SEG[Seguimiento simulado<br/>Andrés observa · Marta lee]
  TOM -. excepción manual .-> SOL
  MAR[Marta · supervisor] -. lee todo de 104 .-> SEG
  ADM[admin del sitio] -. lectura de todo .-> SEG
```

### Orden sugerido de sesiones de prueba

| # | Sesión | Usuarios | Fases |
| --- | --- | --- | --- |
| 1 | Entrada y catálogos | todos (breve), `pilot_tomas`, `pilot_sofia` | 0, 1 |
| 2 | Unidades y equipo | `pilot_sofia`, `pilot_andres`, `pilot_laura` | 2, 3 |
| 3 | Programa y plan | `pilot_laura`, `pilot_sofia` | 4, 5 |
| 4 | Carta y aprobación | `pilot_andres`, `pilot_carlos`, `pilot_laura` | 6, 7 |
| 5 | Insumos | `pilot_andres`, `pilot_julian`, revisor | 8 |
| 6 | CREA y seguimiento | `pilot_andres`, `pilot_rocio`, `pilot_tomas`, `pilot_marta` | 9–12 |
| 7 | Transversal y negativos | `admin`, todos | 13, §6 |

## 4. Matriz de acceso esperada (para la casilla «Lógica»)

Qué debe ver cada rol en el inicio. Lo que no esté marcado debe dar denegación («error:accessdenied») o estado vacío.

| Módulo | Sofía (GC) | Tomás | Laura (101) | Andrés (104) | Marta (sup.) | Carlos | Julián | Rocío (CREA) | admin |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Programas y departamentos | ✔ crea | — | ✔ su unidad | ✔ su unidad | ✔ lee | — | — | ✔ lee | ✔ lee |
| Equipo académico | ✔ institucional | — | ✔ (101) | ✔ (104) | — | — | — | — | ✔ lee |
| Referentes y RAP (solo programas) | ✔ lee | — | ✔ edita en 101 | — (104 es departamento) | ✔ lee si supervisa un programa | ✘ (10401 es de un departamento) | ✘ | ✔ lee | ✔ lee |
| Planes de estudio | ✔ lee y verifica | — | ✔ edita | ✘ | ✔ lee | ✘ | ✘ | ✔ lee | ✔ lee |
| Asignaturas | ✔ lee | — | ✔ 101 | ✔ 104 | ✔ lee | ✔ 10401 | ✔ 10401 | ✔ lee | ✔ lee |
| Cartas | ✔ lee | — | ✔ edita 10106 | ✔ edita 104 | ✔ lee | ✔ edita 10401 | ✔ lee vigente | ✔ lee | ✔ lee |
| Aprobaciones | — | — | ✔ | ✔ | ✘ | ✘ | ✘ | — | — |
| Insumos | — | — | ✘ en comunes | ✔ | ✔ lee | ✘ | ✔ edita | ✔ lee | ✔ lee |
| Solicitudes a CREA | ✔ lee | ✔ lee/excepción | ✔ | ✔ | ✔ lee | ✘ | ✘ | ✔ decide | ✔ lee |
| Seguimiento | — | — | ✔ | ✔ | ✔ lee | ✘ | ✘ | ✔ | ✔ lee |
| Indicadores | ✘ (solo si se le da `local/syllabus:viewindicators`, sin arquetipo) | — | ✔ | ✔ | ✔ | ✘ | ✘ | ✘ (igual) | ✔ |
| Catálogos | ✔ verifica | ✔ carga | ✘ | ✘ | ✘ | ✘ | ✘ | ✘ | ✔ |

Es la lectura de `classes/local/access/policy.php` y las maquetas; si la pantalla real difiere, es un hallazgo de **lógica**.


## 5. Recorrido por pantallas (fases 0 a 13)


---

### Fase 0 · Entrada y orientación

*Actores: Todos los roles.*

#### P-001 · Inicio de Syllabus

- **URL:** `/local/syllabus/index.php`
- **Rol y credenciales:** Todos (cada uno ve módulos distintos)
- **Maqueta aprobada:** `docs/maquetas/inicio-programas/prototipo.html` (selector «Entrar como») y `docs/maquetas/transversal/prototipo.html` (inicio y navegación)
- **Prototipo original v13:** pestañas `cards` e `inbox` (inicio por rol)

**Pasos**

1. Ingrese como cada usuario `pilot_*` y abra la URL.
2. Anote qué tarjetas de módulo aparecen, cuáles dicen «Próximamente» y a dónde lleva cada enlace.
3. Mire el encabezado de cada unidad (Referentes, Equipo académico, Aprobaciones) y los avisos (vacancia, registro calificado).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/inicio-programas/prototipo.html` (selector «Entrar como») y `docs/maquetas/transversal/prototipo.html` (inicio y navegación); v13: pestañas `cards` e `inbox` (inicio por rol).

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `pluginname` | Syllabus | Syllabus | |
| `catalogs` | Catálogos institucionales | Institutional catalogues | |
| `homeempty` | No tiene unidades asignadas. | You have no units assigned. | |
| `ind:title` | Indicadores | Indicators | |
| `mywork` | Mi trabajo | My work | |
| `nav:approvals` | Aprobaciones | Approvals | |
| `nav:commonsubjects` | Asignaturas comunes | Common subjects | |
| `nav:inputs` | Insumos académicos | Academic inputs | |
| `nav:plans` | Planes de estudio | Study plans | |
| `nav:referents` | Referentes curriculares | Curricular referents | |
| `nav:requests` | Solicitudes de virtualización | Virtualisation requests | |
| `nav:soon` | Próximamente | Coming soon | |
| `nav:syllabi` | Cartas descriptivas | Syllabi | |
| `nav:team` | Equipo académico | Academic team | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El inicio se arma en el servidor según las asignaciones vigentes del usuario, no según el rol de Moodle: Sofía (gestor curricular) ve «Programas y departamentos»; Laura ve el contexto de la unidad 101; Andrés el de 104; Marta (supervisora) lee la 104; Carlos y Julián solo «Mi trabajo» (y solo mientras su asignación esté vigente). Un usuario sin asignaciones ve el mensaje de estado vacío. Un invitado va al login. Las tarjetas de módulos sin enlace deben ser pocas: si ve «Próximamente» en algo que debería funcionar, anótelo como hallazgo de lógica.

Lo que observé: ____ · Si entra otro rol: ____

#### P-002 · Mi trabajo

- **URL:** `/local/syllabus/mywork.php`
- **Rol y credenciales:** pilot_carlos, pilot_julian (y cualquiera con asignación); pilot_laura, pilot_andres, pilot_marta también
- **Maqueta aprobada:** `docs/maquetas/equipo-academico/prototipo.html#mi-trabajo`
- **Prototipo original v13:** pestaña `team` (vista del colaborador)

**Pasos**

1. Ingrese como `pilot_carlos`. Hoy (2 dic 2026) su asignación está «Programada» (arranca 2027-02-01): debe verse sin enlace y con «Disponible desde 2027-02-01».
2. Ingrese como `pilot_andres`: vea sus asignaciones de unidad.
3. Para probar al colaborador en acción, cree antes una asignación con vigencia actual (ver P-031).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/equipo-academico/prototipo.html#mi-trabajo`; v13: pestaña `team` (vista del colaborador).

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `mywork` | Mi trabajo | My work | |
| `mywork:empty` | No tiene asignaciones en Syllabus. | You have no assignments in Syllabus. | |
| `assignment:extend` | Ampliar o cambiar el fin | Extend or change the end | |
| `assignment:open` | Sin fecha final | No final date | |
| `assignment:person` | Persona | Person | |
| `assignment:revoke` | Retirar | Revoke | |
| `assignment:role` | Rol | Role | |
| `assignment:state` | Estado | State | |
| `assignment:subject` | Asignatura | Subject | |
| `assignment:substituting` | en suplencia de {$a} | substituting {$a} | |
| `assignment:timeend` | Fecha final | Final date | |
| `assignment:timestart` | Fecha inicial | First date | |
| `assignment:unit` | Unidad | Unit | |
| `component:inputs` | Insumos | Academic inputs | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Cada asignación da acceso solo entre su primer y último día, ambos incluidos, en hora de Bogotá. Estados calculados: programada, activa, vencida, retirada. Una asignación programada o vencida no abre la asignatura (la ficha no debe ser enlace). Observe si el aviso de vencimiento aparece cuando faltan pocos días.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 1 · Catálogos institucionales

*Actores: Administrador técnico carga · gestor curricular verifica.*

#### P-010 · Catálogos: lista

- **URL:** `/local/syllabus/catalogs.php?type=<tipo>`
- **Rol y credenciales:** pilot_tomas (carga), pilot_sofia (verifica). Administrador del sitio también.
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (sección Catálogos institucionales)
- **Prototipo original v13:** pestaña `settings`

**Pasos**

1. Como `pilot_tomas`, abra la URL y recorra cada tipo de catálogo (sedes, RAI, estrategias de evaluación, tipos de curso, modalidades, tipos de programa, unidades académicas, categorías de educación continua, tipologías de recurso).
2. Observe estado de verificación y activación de cada elemento.
3. Como `pilot_sofia`, repita: debe poder verificar pero no crear.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (sección Catálogos institucionales); v13: pestaña `settings`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `catalogs` | Catálogos institucionales | Institutional catalogues | |
| `catalog:add` | Agregar elemento | Add element | |
| `catalog:code` | Código | Code | |
| `catalog:raitext` | Enunciado | Statement | |
| `catalog:revision` | Revisión | Revision | |
| `catalog:sourcedoc` | Documento de origen | Source document | |
| `catalog:verification` | Verificación | Verification | |
| `unit:status` | Estado de gestión | Management state | |
| `catalog:revise` | Nueva revisión | New revision | |
| `unit:active` | Activa | Active | |
| `catalog:archived` | archivado | archived | |
| `catalog:name` | Nombre | Name | |
| `catalog:derivedlevel` | Nivel derivado | Derived level | |
| `catalogs:empty` | Este catálogo todavía no tiene elementos. | This catalogue has no elements yet. | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El administrador técnico carga y edita; el gestor curricular verifica (verificado, con observaciones, sin verificar). Un elemento sin verificar no debe poder usarse en formularios. El gestor curricular no gestiona catálogos (D-070). Laura/Andrés no ven la tarjeta «Catálogos» y por URL reciben denegación.

Lo que observé: ____ · Si entra otro rol: ____

#### P-011 · Catálogos: crear/editar y verificar un elemento

- **URL:** `/local/syllabus/catalog_edit.php?type=<tipo>&id=0`  
  `/local/syllabus/catalog_verify.php?type=<tipo>&id=<id>&do=…`
- **Rol y credenciales:** pilot_tomas (editar) · pilot_sofia (verificar)
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (formulario de catálogo y verificación)
- **Prototipo original v13:** pestaña `settings`

**Pasos**

1. Como Tomás, cree un elemento ficticio (p. ej. una sede nueva) y guarde.
2. Como Sofía, abra el elemento y márquelo verificado; luego con observaciones.
3. Compruebe que un elemento archivado/desactivado ya no aparece en los formularios de unidades.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (formulario de catálogo y verificación); v13: pestaña `settings`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `catalogs` | Catálogos institucionales | Institutional catalogues | |
| `catalog:add` | Agregar elemento | Add element | |
| `catalog:code` | Código | Code | |
| `catalog:derivedlevel` | Nivel derivado | Derived level | |
| `catalog:name` | Nombre | Name | |
| `catalog:raitext` | Enunciado | Statement | |
| `catalog:sourcedoc` | Documento de origen | Source document | |
| `catalogtype:academicunit` | Unidades académicas | Academic units | |
| `catalogtype:competencetype` | Tipologías de competencias | Typologies of competences | |
| `catalogtype:continuingcategory` | Categorías de educación continua | Continuing education categories | |
| `catalogtype:coursetype` | Tipos de curso | Course types | |
| `catalogtype:evalstrategy` | Estrategias de evaluación | Evaluation strategies | |
| `catalogtype:modality` | Modalidades | Modalities | |
| `catalogtype:place` | Sedes | Campuses | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Crear ≠ verificar: son dos roles distintos y la verificación queda en el historial. Los RAI (resultados de aprendizaje institucionales) tienen revisiones y su aprobación es del gestor curricular.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 2 · Programas y departamentos (unidades)

*Actores: Gestor curricular.*

#### P-020 · Programas y departamentos: lista

- **URL:** `/local/syllabus/units.php`
- **Rol y credenciales:** pilot_sofia (todas, y crea). Laura/Andrés/Marta ven solo su unidad.
- **Maqueta aprobada:** `docs/maquetas/inicio-programas/prototipo.html` (lista en tabla o tarjetas, filtros tipo/sede/estado)
- **Prototipo original v13:** pestaña `programs`

**Pasos**

1. Como Sofía, abra la lista; pruebe filtros y búsqueda.
2. Compruebe los botones «Nuevo programa académico», «Nuevo departamento», «Nuevo programa de educación continua».
3. Como Laura, abra la lista: solo debe ver 101.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/inicio-programas/prototipo.html` (lista en tabla o tarjetas, filtros tipo/sede/estado); v13: pestaña `programs`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `unit:new` | Nueva unidad | New unit | |
| `supervisors:title` | Asignar un supervisor a varias unidades | Assign a supervisor to several units | |
| `units:none` | Todavía no hay unidades que usted pueda ver. | There are no units you can see yet. | |
| `unit:code` | Código de la unidad | Unit code | |
| `unit:name` | Nombre oficial | Official name | |
| `unit:type` | Tipo de unidad | Type of unit | |
| `unit:adminplace` | Sede | Campus | |
| `registration` | Registro calificado | Qualified registration | |
| `unit:status` | Estado de gestión | Management state | |
| `unittype:continuingbadge` | Educación continua | Continuing education | |
| `unit:centralcampus` | Administrado desde la sede central (Medellín) | Managed from the central campus (Medellín) | |
| `registration:none` | Sin registrar | Not recorded | |
| `unit:active` | Activa | Active | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Tipos: programa académico, departamento y programa de educación continua. La sede solo aplica a programa y a educación continua (departamentos sin sede). Medellín sin etiqueta; las otras cuatro sedes como centro regional. Solo el gestor curricular crea unidades.

Lo que observé: ____ · Si entra otro rol: ____

#### P-021 · Crear o editar una unidad

- **URL:** `/local/syllabus/unit_edit.php?type=program|department|continuing`  
  `?id=<id>`
- **Rol y credenciales:** pilot_sofia (crea y edita; asigna el código)
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (formularios de creación)
- **Prototipo original v13:** pestaña `programs` (crear)

**Pasos**

1. Cree un programa ficticio (tipo `program`): nombre, unidad académica, SNIES, tipo de programa, sede.
2. Cree un departamento ficticio y un programa de educación continua; compare qué campos pide cada uno.
3. Intente crear un código repetido y deje obligatorios vacíos para ver las validaciones.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (formularios de creación); v13: pestaña `programs` (crear).

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `unit:edit` | Editar la unidad {$a} | Edit unit {$a} | |
| `unit:new` | Nueva unidad | New unit | |
| `dependency:assignments` | asignaciones del equipo académico | assignments of the academic team | |
| `dependency:decisions` | decisiones de aprobación | approval decisions | |
| `dependency:history` | historial distinto de su creación | history other than its creation | |
| `dependency:outcomes` | resultados de aprendizaje del programa | programme learning outcomes | |
| `dependency:plans` | planes de estudio | study plans | |
| `dependency:referents` | referentes curriculares | curricular referents | |
| `dependency:registrations` | registro calificado | qualified registration | |
| `dependency:requests` | solicitudes de virtualización | virtualisation requests | |
| `dependency:subjectrequests` | solicitudes de asignatura nueva | requests for new subjects | |
| `dependency:subjects` | asignaturas | subjects | |
| `mywork` | Mi trabajo | My work | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

SNIES, contexto curricular, RAP y perfil de egreso NO aplican a departamentos ni a educación continua (D-042/D-047). Código de 3 dígitos desde 101 (D-018). Guardar crea la unidad «Activa».

Lo que observé: ____ · Si entra otro rol: ____

#### P-022 · Ficha de la unidad (resumen, registro calificado, historial)

- **URL:** `/local/syllabus/unit.php?id=<id>&tab=summary|registration|history`
- **Rol y credenciales:** pilot_sofia, pilot_laura (101), pilot_andres (104), pilot_marta (lectura 104)
- **Maqueta aprobada:** `docs/maquetas/inicio-programas/prototipo.html` (ficha) · `docs/maquetas/gestion-unidad/prototipo.html` (Registro calificado)
- **Prototipo original v13:** pestañas `summary` y `context`

**Pasos**

1. Abra `unit.php?id=1` (101) como Sofía y recorra las pestañas.
2. En Registro calificado, registre fecha de vencimiento ficticia (p. ej. dentro de ~10 meses) y observe el aviso.
3. Revise la pestaña Historial: solo inserción, con actor y calidad (suplente, administrador…).
4. Repita como Laura y como Marta para ver qué botones desaparecen.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/inicio-programas/prototipo.html` (ficha) · `docs/maquetas/gestion-unidad/prototipo.html` (Registro calificado); v13: pestañas `summary` y `context`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `catalog:archived` | archivado | archived | |
| `team` | Equipo académico | Academic team | |
| `referents` | Referentes curriculares | Curricular referents | |
| `plans` | Planes de estudio | Study plans | |
| `subjects` | Asignaturas | Subjects | |
| `unit:reactivate` | Reactivar | Reactivate | |
| `unit:summary` | Resumen | Summary | |
| `registration` | Registro calificado | Qualified registration | |
| `history` | Historial | History | |
| `unit:code` | Código de la unidad | Unit code | |
| `unit:type` | Tipo de unidad | Type of unit | |
| `unit:academicunit` | Unidad académica | Academic unit | |
| `unit:snies` | Código SNIES | SNIES code | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Sofía administra la unidad; Laura/Andrés la leen y administran su equipo; Marta solo lee. El aviso del registro calificado usa la fecha de referencia de la regla general (D-099 c) con advertencia de acreditación: confirme que el texto no cite artículos distintos. Una unidad archivada queda de solo lectura.

Lo que observé: ____ · Si entra otro rol: ____

#### P-023 · Archivar, reactivar y eliminar una unidad

- **URL:** `/local/syllabus/unit_action.php?id=<id>&do=archive|reactivate|delete`
- **Rol y credenciales:** pilot_sofia
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (Archivar, eliminar y reactivar)
- **Prototipo original v13:** —

**Pasos**

1. Con una unidad ficticia nueva sin dependencias, pruebe archivar (con motivo) y reactivar (motivo obligatorio).
2. Pruebe eliminar una unidad con dependencias: debe listar qué lo impide.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (Archivar, eliminar y reactivar); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `unit:archiveinstead` | Archivar en su lugar | Archive instead | |
| `unit:reason` | Motivo | Reason | |
| `dependency:assignments` | asignaciones del equipo académico | assignments of the academic team | |
| `dependency:decisions` | decisiones de aprobación | approval decisions | |
| `dependency:history` | historial distinto de su creación | history other than its creation | |
| `dependency:outcomes` | resultados de aprendizaje del programa | programme learning outcomes | |
| `dependency:plans` | planes de estudio | study plans | |
| `dependency:referents` | referentes curriculares | curricular referents | |
| `dependency:registrations` | registro calificado | qualified registration | |
| `dependency:requests` | solicitudes de virtualización | virtualisation requests | |
| `dependency:subjectrequests` | solicitudes de asignatura nueva | requests for new subjects | |
| `dependency:subjects` | asignaturas | subjects | |
| `mywork` | Mi trabajo | My work | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Archivar exige motivo y deja la unidad en solo lectura; eliminar solo si no tiene historia curricular. Reactivar exige motivo.

Lo que observé: ____ · Si entra otro rol: ____

#### P-024 · Categorías Moodle de la unidad

- **URL:** `/local/syllabus/unit_category.php?unitid=<id>`
- **Rol y credenciales:** pilot_sofia
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (Categorías Moodle)
- **Prototipo original v13:** —

**Pasos**

1. Vincule una categoría de curso de Moodle a la unidad; luego desvincúlela.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (Categorías Moodle); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `unitcat:title` | Categorías Moodle | Moodle categories | |
| `units` | Programas y departamentos | Programmes and departments | |
| `unitcat:removed` | Vínculo quitado. | Link removed. | |
| `unitcat:saved` | Vínculo guardado. | Link saved. | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `subjects` | Asignaturas | Subjects | |
| `unitcat:purpose` | Propósito | Purpose | |
| `unitcat:purpose:design` | Diseño | Design | |
| `unitcat:purpose:history` | Histórico | Historic | |
| `unitcat:purpose:offer` | Oferta | Offer | |
| `unitcat:purpose:seed` | Semilla | Seed | |
| `unitcat:save` | Guardar el vínculo | Save the link | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Define dónde se ubicarán los cursos de la unidad en Moodle; no crea cursos. Verifique el texto de ayuda: debe ser entendible para quien no conoce Moodle.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 3 · Equipo académico

*Actores: Gestor curricular, responsable académico.*

#### P-030 · Responsable, suplencia, supervisores y decanatura

- **URL:** `/local/syllabus/assignment_edit.php?unitid=<id>&kind=responsible|substitute|supervisor|deanery`  
  `/local/syllabus/supervisors.php`
- **Rol y credenciales:** pilot_sofia (asigna responsable, supervisores y decanatura)
- **Maqueta aprobada:** `docs/maquetas/equipo-academico/prototipo.html#equipo` (pestaña Responsable y suplencia)
- **Prototipo original v13:** pestaña `team`

**Pasos**

1. Como Sofía, en la unidad que acaba de crear asigne un responsable (use un usuario Moodle común) y un supervisor.
2. Pruebe una suplencia: fechas obligatorias.
3. Intente asignarse a sí misma: debe rechazarse.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/equipo-academico/prototipo.html#equipo` (pestaña Responsable y suplencia); v13: pestaña `team`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `supervisors:title` | Asignar un supervisor a varias unidades | Assign a supervisor to several units | |
| `units` | Programas y departamentos | Programmes and departments | |
| `assignment:created` | Asignaciones creadas: {$a}. | Assignments created: {$a}. | |
| `assignment:confirm` | Asignar | Assign | |
| `assignment:person` | Persona | Person | |
| `assignment:search` | Buscar personas | Find people | |
| `assignment:timeend` | Fecha final | Final date | |
| `assignment:timestart` | Fecha inicial | First date | |
| `component:inputs` | Insumos | Academic inputs | |
| `component:syllabus` | Cartas | Syllabi | |
| `dependency:assignments` | asignaciones del equipo académico | assignments of the academic team | |
| `dependency:decisions` | decisiones de aprobación | approval decisions | |
| `dependency:history` | historial distinto de su creación | history other than its creation | |
| `dependency:outcomes` | resultados de aprendizaje del programa | programme learning outcomes | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Responsable y supervisores los asigna el gestor curricular; nadie se asigna a sí mismo. Con suplente vigente, el principal solo lee (D-015, D-078). Una unidad sin responsable muestra alerta de vacancia y la decanatura/gestor la registra; las aprobaciones quedan en cola (D-017).

Lo que observé: ____ · Si entra otro rol: ____

#### P-031 · Equipo académico de la unidad (colaboradores)

- **URL:** `/local/syllabus/team.php?unitid=<id>`  
  `/local/syllabus/assignment_edit.php?unitid=<id>&kind=team`  
  `/local/syllabus/assignment_action.php?id=<id>&do=extend|revoke`
- **Rol y credenciales:** pilot_andres (104) y pilot_laura (101) administran; pilot_sofia gestiona lo institucional; pilot_marta lee
- **Maqueta aprobada:** `docs/maquetas/equipo-academico/prototipo.html#equipo`
- **Prototipo original v13:** pestaña `team`

**Pasos**

1. Como Andrés, abra `team.php?unitid=2`: vea a Marta, Carlos y Julián con su estado (programada).
2. IMPORTANTE para probar al colaborador hoy: añada una asignación nueva (kind=team) a Carlos como «colaborador de cartas» de 10401 con inicio hoy y fin dentro de 30 días; haga lo mismo con Julián como «colaborador de insumos».
3. Pruebe «Ampliar plazo» y «Retirar» (con motivo).
4. Filtre por estado: activa, programada, vencida, retirada.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/equipo-academico/prototipo.html#equipo`; v13: pestaña `team`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `team` | Equipo académico | Academic team | |
| `units` | Programas y departamentos | Programmes and departments | |
| `assignment:addteam` | Asignar colaboradores | Assign collaborators | |
| `team:empty` | La unidad aún no tiene asignaciones. | The unit has no assignments yet. | |
| `assignment:adddeanery` | Registrar decanatura | Register the deanery | |
| `assignment:addresponsible` | Asignar responsable académico | Assign the academic lead | |
| `assignment:addreviewer` | Asignar revisor disciplinar | Assign disciplinary reviewer | |
| `assignment:addsubstitute` | Registrar suplencia | Register a substitution | |
| `assignment:addsupervisor` | Asignar supervisores académicos | Assign academic supervisors | |
| `assignment:extend` | Ampliar o cambiar el fin | Extend or change the end | |
| `assignment:open` | Sin fecha final | No final date | |
| `assignment:person` | Persona | Person | |
| `assignment:revoke` | Retirar | Revoke | |
| `assignment:role` | Rol | Role | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Un colaborador a la vez por asignatura y rol; la fecha final es obligatoria; la asignación abre acceso solo entre sus fechas. Una asignatura común la asigna su departamento. Retirar corta el acceso de inmediato (verifique con Carlos en otra ventana).

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 4 · Referentes y RAP del programa

*Actores: Responsable académico del programa.*

#### P-040 · Referentes curriculares y RAP: lista

- **URL:** `/local/syllabus/referents.php?unitid=<id>&tab=referents|rap`  
  `/local/syllabus/referent_edit.php?unitid=<id>`
- **Rol y credenciales:** pilot_laura (edita en 101) · pilot_sofia, pilot_marta, colaboradores (leen)
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (Referentes y RAP)
- **Prototipo original v13:** pestaña `refs13`

**Pasos**

1. Como Laura, abra `referents.php?unitid=1`; cree un referente ficticio.
2. Cambie a la pestaña RAP.
3. Pruebe como Andrés: la unidad 104 es departamento, no tiene referentes.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (Referentes y RAP); v13: pestaña `refs13`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `referents` | Referentes curriculares | Curricular referents | |
| `rap:plural` | RAP | RAP | |
| `referent:new` | Registrar nueva revisión | Record new revision | |
| `referent:revision` | Revisión {$a} | Revision {$a} | |
| `referent:revisions` | Revisiones de los referentes | Revisions of the referents | |
| `referent:revnum` | Revisión | Revision | |
| `referent:curriculardoc` | Documento curricular de referencia | Curricular document of reference | |
| `referent:recorded` | Registrada | Recorded | |
| `referent:author` | Registrado por | Recorded by | |
| `rap:new` | Registrar RAP | Register RAP | |
| `rap:none` | El programa todavía no tiene RAP. | The programme has no RAP yet. | |
| `rap:code` | Código del RAP | RAP code | |
| `rap:text` | Enunciado | Statement | |
| `rap:current` | Revisión vigente | Current revision | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Solo en programa formal (D-042). Solo el responsable (con autoridad vigente) registra referentes. Los demás roles de la unidad los leen desde el encabezado.

Lo que observé: ____ · Si entra otro rol: ____

#### P-041 · Resultados de aprendizaje del programa (RAP): crear, aprobar, relacionar con RAI

- **URL:** `/local/syllabus/rap_edit.php?unitid=<id>`  
  `/local/syllabus/rap.php?id=<revid>`  
  `/local/syllabus/rap_action.php?revid=<id>&do=approve|revise`  
  `/local/syllabus/rap_map.php?revid=<id>`
- **Rol y credenciales:** pilot_laura (crea, revisa, aprueba) · otros leen
- **Maqueta aprobada:** `docs/maquetas/gestion-unidad/prototipo.html` (RAP y correspondencias RAI–RAP)
- **Prototipo original v13:** pestaña `refs13`

**Pasos**

1. Cree 2 o 3 RAP ficticios para 101; relaciónelos con RAI verificados (rap_map).
2. Envíe a aprobación y apruebe (requiere acta/documento si lo pide el formulario).
3. Edite un RAP aprobado con «Nueva revisión».

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/gestion-unidad/prototipo.html` (RAP y correspondencias RAI–RAP); v13: pestaña `refs13`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `rap:plural` | RAP | RAP | |
| `rap:edit` | Editar borrador | Edit draft | |
| `rap:approve` | Aprobar RAP | Approve RAP | |
| `rap:revise` | Nueva revisión | New revision | |
| `rap:map` | Vincular RAI | Link RAI | |
| `rap:revisions` | Revisiones | Revisions | |
| `referent:revnum` | Revisión | Revision | |
| `rap:state` | Estado | State | |
| `rap:text` | Enunciado | Statement | |
| `rap:sourcedoc` | Documento curricular citado | Curricular document cited | |
| `referent:author` | Registrado por | Recorded by | |
| `rap:mappings` | Correspondencias RAI-RAP | Correspondences RAI-RAP | |
| `rap:rai` | RAI | RAI | |
| `rap:railater` | RAI con revisión posterior | RAI with a later revision | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

RAP con revisiones (borrador, pendiente, aprobado, reemplazado). Aprobar lo hace el responsable con autoridad. Un RAP aprobado no se edita: se revisa.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 5 · Plan de estudios y asignaturas

*Actores: Responsable del programa y del departamento.*

#### P-050 · Planes de estudio: lista y creación

- **URL:** `/local/syllabus/plans.php?unitid=<id>`  
  `/local/syllabus/plan_edit.php?unitid=<id>`
- **Rol y credenciales:** pilot_laura (101) edita · pilot_sofia, pilot_marta leen · Andrés NO (departamento sin planes)
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html#planes`
- **Prototipo original v13:** pestaña `plans`

**Pasos**

1. Como Laura, abra `plans.php?unitid=1`: lista vacía en el piloto.
2. Cree un plan ficticio (código p. ej. ADM-P2) con su resolución y créditos.
3. Compruebe que Andrés recibe denegación en `plans.php?unitid=2`.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html#planes`; v13: pestaña `plans`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `plans` | Planes de estudio | Study plans | |
| `units` | Programas y departamentos | Programmes and departments | |
| `plan:new` | Nuevo plan de estudios | New study plan | |
| `plan:none` | El programa aún no tiene planes de estudio. | The programme has no study plans yet. | |
| `plan:code` | Código del plan | Plan code | |
| `plan:name` | Denominación | Name | |
| `plan:approval` | Aprobación | Approval | |
| `plan:classification` | Clasificación | Classification | |
| `plan:approved` | Aprobado | Approved | |
| `plan:draft` | Borrador | Draft | |
| `mywork` | Mi trabajo | My work | |
| `plan:actref` | Acto o documento institucional | Act or institutional document | |
| `plan:adopt` | Adoptar la nueva revisión | Adopt the new revision | |
| `plan:adoptedrevision` | Revisión adoptada: {$a} | Adopted revision: {$a} | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Planes solo en programas y educación continua (CA-PLA-01.4). Un plan nace en borrador. Clasificación: vigente, en transición, histórico (D-020).

Lo que observé: ____ · Si entra otro rol: ____

#### P-051 · Plan: malla, asignaturas, aprobación y verificación

- **URL:** `/local/syllabus/plan.php?id=<planid>`  
  `/local/syllabus/plan_action.php?id=<planid>&do=classify|remove|verify|adopt`
- **Rol y credenciales:** pilot_laura (edita/aprueba) · pilot_sofia (verifica) · pilot_marta (lee)
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html#plan-2026` y `#plan-2027`
- **Prototipo original v13:** pestaña `plans`

**Pasos**

1. Como Laura, abra el plan; recorra pestañas Malla, Asignaturas, Aprobación y verificación, Solicitudes al departamento.
2. Agregue la asignatura propia 10106 y adopte la común 10401 (ver P-055).
3. Remita el plan a aprobación y apruébelo cargando el acta PDF (ficticio).
4. Como Sofía, marque el plan «Verificado» (verificación institucional) y pruebe la clasificación.
5. Como Marta, confirme que no hay botones de edición.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html#plan-2026` y `#plan-2027`; v13: pestaña `plans`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `plans` | Planes de estudio | Study plans | |
| `plan:actref` | Acto o documento institucional | Act or institutional document | |
| `plan:structure` | Estructura | Structure | |
| `plan:approval` | Aprobación | Approval | |
| `plan:approved` | Aprobado | Approved | |
| `plan:draft` | Borrador | Draft | |
| `plan:classification` | Clasificación | Classification | |
| `plan:revision` | Revisión mostrada | Revision shown | |
| `plan:verification` | Verificación institucional | Institutional verification | |
| `participation:add` | Incorporar asignatura | Add subject | |
| `decision:submit` | Remitir a revisión | Submit for review | |
| `decision:withdraw` | Retirar de revisión | Withdraw from review | |
| `decision:approve` | Aprobar | Approve | |
| `decision:return` | Devolver | Return | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Aprobar y verificar son independientes: aprueba el responsable con acta; verifica el gestor curricular (HU-PLA-04). En «transición» no hay participaciones nuevas. La matriz muestra créditos, horas y 48 h por crédito (D-021). Revise que el botón «Contribución a los RAP» no aparezca para quien no puede editar (hallazgo AG de lógica previo).

Lo que observé: ____ · Si entra otro rol: ____

#### P-052 · Asignaturas de la unidad: lista, crear, archivar

- **URL:** `/local/syllabus/subjects.php?unitid=<id>`  
  `/local/syllabus/subject_edit.php?unitid=<id>`  
  `/local/syllabus/subject_action.php?id=<id>&do=archive|delete`
- **Rol y credenciales:** pilot_laura (101) y pilot_andres (104) crean/gestionan · supervisores y colaboradores leen
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html#asignatura-nueva` y `#comunes`
- **Prototipo original v13:** pestaña `plans` (asignaturas)

**Pasos**

1. Como Andrés, abra `subjects.php?unitid=2`: vea 10401 y 10402.
2. Cree una asignatura nueva ficticia: código de 5 dígitos (3 de la unidad + 2), créditos, horas, código SUI «CBA 4xx».
3. Archívela con motivo; intente eliminar una con carta.
4. Como Laura abra `subjects.php?unitid=1`.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html#asignatura-nueva` y `#comunes`; v13: pestaña `plans` (asignaturas).

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `subjects` | Asignaturas | Subjects | |
| `units` | Programas y departamentos | Programmes and departments | |
| `subject:new` | Nueva asignatura | New subject | |
| `subjectrequests` | Solicitudes de asignatura nueva | Requests for a new subject | |
| `subject:none` | La unidad aún no tiene asignaturas. | The unit has no subjects yet. | |
| `subject:code` | Código | Code | |
| `subject:institutionalcode` | Código SUI | SUI code | |
| `subject:name` | Nombre | Name | |
| `subject:credits` | Créditos | Credits | |
| `subject:hours` | Horas | Hours | |
| `subject:origin` | Procede de {$a} | Comes from {$a} | |
| `subject:active` | Activa | Active | |
| `subject:archived` | Archivada | Archived | |
| `subject:inconsistent` | No cumple 48 h por crédito | 48 h per credit not met | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Código de 5 dígitos es la identidad (D-010/D-011); otro creditaje o propósito = asignatura nueva. 48 h por crédito sin excepción (D-021). El Código SUI es obligatorio (D-056). Una asignatura común es del departamento; los programas receptores solo la ven en su plan.

Lo que observé: ____ · Si entra otro rol: ____

#### P-053 · Solicitud de asignatura nueva a un departamento

- **URL:** `/local/syllabus/subject_requests.php?unitid=<id>`
- **Rol y credenciales:** pilot_laura solicita (programa) · pilot_andres atiende (departamento)
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html` (pestaña «Solicitudes al departamento»)
- **Prototipo original v13:** —

**Pasos**

1. Como Laura, cree una solicitud al departamento 104 por una asignatura nueva (envíela).
2. Como Andrés, abra `subject_requests.php?unitid=2`: atienda (crea la asignatura, vía `subject_edit.php?requestid=`) o rechace con motivo.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html` (pestaña «Solicitudes al departamento»); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `subjectrequests` | Solicitudes de asignatura nueva | Requests for a new subject | |
| `subjectrequest:sent` | Solicitud enviada al departamento. | Request sent to the department. | |
| `subjectrequest:reject` | Rechazar | Reject | |
| `subjectrequest:response` | Motivo del rechazo | Reason of the rejection | |
| `subjectrequest:new` | Solicitar asignatura nueva | Request a new subject | |
| `subjectrequest:none` | No hay solicitudes de asignatura nueva. | There are no requests for a new subject. | |
| `subjectrequest:from` | Programa solicitante | Requesting programme | |
| `subjectrequest:department` | Departamento | Department | |
| `subjectrequest:origin` | Asignatura de procedencia | Subject of origin | |
| `subjectrequest:desired` | Créditos y horas deseados | Desired credits and hours | |
| `subjectrequest:reason` | Motivo | Reason | |
| `subjectrequest:status` | Estado | Status | |
| `subjectrequest:result` | Asignatura creada: {$a} | Subject created: {$a} | |
| `subjectrequest:attend` | Atender creando la asignatura | Attend by creating the subject | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Estados: borrador, enviada, atendida, rechazada. Solo el responsable del departamento atiende. Observe si Laura recibe aviso en la campana al atenderse.

Lo que observé: ____ · Si entra otro rol: ____

#### P-054 · Prerrequisitos y correquisitos

- **URL:** `/local/syllabus/requisites.php?participationid=<id>`
- **Rol y credenciales:** pilot_laura
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html` (Malla)
- **Prototipo original v13:** —

**Pasos**

1. Abra los requisitos de una asignatura del plan; agregue un prerrequisito usando el buscador de cursos existentes y quite uno.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html` (Malla); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `requisite:title` | Prerrequisitos y correquisitos | Prerequisites and corequisites | |
| `requisite:remove` | Quitar | Remove | |
| `requisite:list` | Requisitos registrados | Recorded requisites | |
| `requisite:subject` | Asignatura | Subject | |
| `requisite:kind` | Tipo de requisito | Kind of requisite | |
| `requisite:required` | Asignatura exigida | Required subject | |
| `requisite:add` | Agregar requisito | Add requisite | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `requisite:co` | Correquisito | Corequisite | |
| `requisite:colist` | Correquisitos: {$a} | Corequisites: {$a} | |
| `requisite:pre` | Prerrequisito | Prerequisite | |
| `requisite:prelist` | Prerrequisitos: {$a} | Prerequisites: {$a} | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Opcionales (D-019). El buscador solo lista asignaturas existentes. Debe impedir ciclos o repetidos.

Lo que observé: ____ · Si entra otro rol: ____

#### P-055 · Asignaturas comunes: adopción y contribución a los RAP

- **URL:** `/local/syllabus/participation_edit.php?planid=<id>`  
  `/local/syllabus/contribution.php?participationid=<id>`
- **Rol y credenciales:** pilot_laura (programa receptor) · pilot_andres (dueño: sin acceso al plan del programa)
- **Maqueta aprobada:** `docs/maquetas/planes-asignaturas/prototipo.html#agregar` y `#comunes`
- **Prototipo original v13:** —

**Pasos**

1. Como Laura, agregue al plan 10401 (común) como participación; adopte la revisión vigente de su carta (si no hay vigente aún, vuelva tras la Fase 7).
2. Abra «Contribución a los RAP»: proponga y confirme.
3. Verifique que Laura solo ve estado y avance de lo que hace el departamento; no edita la carta de 10401.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/planes-asignaturas/prototipo.html#agregar` y `#comunes`; v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `mywork` | Mi trabajo | My work | |
| `participation:add` | Incorporar asignatura | Add subject | |
| `participation:character` | Carácter | Character | |
| `participation:edit` | Nivel y carácter | Level and character | |
| `participation:elective` | Electiva | Elective | |
| `participation:level` | Nivel | Level | |
| `participation:mandatory` | Obligatoria | Mandatory | |
| `participation:subject` | Asignatura | Subject | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `subject:common` | común | common | |
| `subjects` | Asignaturas | Subjects | |
| `units` | Programas y departamentos | Programmes and departments | |
| `contribution:title` | Contribución a los RAP | Contribution to RAP | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

La carta de una común solo la edita y aprueba el departamento (D-012); el programa adopta la revisión vigente. Estados de la contribución: propuesta, confirmada, en revisión (si la carta cambia).

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 6 · Carta descriptiva

*Actores: Responsable, colaborador de cartas.*

#### P-060 · Crear la carta de una asignatura / nueva revisión

- **URL:** `/local/syllabus/syllabus_revise.php?subjectid=<id>`  
  `/local/syllabus/syllabus_action.php?do=…&subjectid=<id>`
- **Rol y credenciales:** pilot_andres (10401, 10402) · pilot_laura (10106). Sólo el responsable de la unidad dueña.
- **Maqueta aprobada:** `docs/maquetas/cartas-descriptivas/prototipo.html#versiones`
- **Prototipo original v13:** pestaña `develop`

**Pasos**

1. Como Andrés, en 10401 ya existe la carta `10401A r1` (borrador). Abra su lista de versiones.
2. Más adelante, con una carta vigente, pruebe «Nueva revisión»: motivo y clasificación (corrección formal sube `r`; cambio sustantivo sube la letra y reinicia en `r1`).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/cartas-descriptivas/prototipo.html#versiones`; v13: pestaña `develop`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `syl:class:formal` | Corrección formal | Formal correction | |
| `syl:class:substantive` | Cambio sustantivo | Substantive change | |
| `syl:classification` | Clasificación | Classification | |
| `syl:reason` | Motivo | Reason | |
| `syl:revisedone` | Revisión de trabajo lista. | Working revision ready. | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `subject:common` | común | common | |
| `subjects` | Asignaturas | Subjects | |
| `syl:reclassify` | Cambiar clasificación | Change classification | |
| `syl:revise` | Nueva revisión | New revision | |
| `syl:status:historic` | Histórica | Historic | |
| `units` | Programas y departamentos | Programmes and departments | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

«Versión curricular» = letra; «revisión» = número interno. Una sola revisión de trabajo a la vez. Las entregas de insumos quedan en la versión anterior (D-013).

Lo que observé: ____ · Si entra otro rol: ____

#### P-061 · Editor de la carta (12 apartados)

- **URL:** `/local/syllabus/syllabus.php?id=<revid>&section=1..12`  
  `/local/syllabus/syllabus_section.php?id=<revid>&section=<n>`  
  `/local/syllabus/syllabus_item.php?id=<revid>&kind=…`  
  `/local/syllabus/syllabus_source.php`
- **Rol y credenciales:** pilot_andres (edita 10401) · pilot_carlos (colaborador de cartas, con asignación vigente) · pilot_laura (edita 10106) · pilot_marta, pilot_sofia (leen)
- **Maqueta aprobada:** `docs/maquetas/cartas-descriptivas/prototipo.html#carta` y `docs/maquetas/cartas-aprobaciones/prototipo.html#carta`
- **Prototipo original v13:** pestaña `develop`

**Pasos**

1. Abra `syllabus.php?id=2` (10401A r1) como Andrés. Recorra los 12 apartados: identificación, ubicación y condiciones, dedicación, justificación, objetivos (Bloom), competencias, RAI/RAP, estructura temática, metodología, evaluación, bibliografía, anexos (compruebe la lista real en la pantalla).
2. Llene lo mínimo de forma ficticia pero coherente: 3 créditos = 144 h; si es virtual, desglose sincrónico/asincrónico.
3. Ejecute «Validar» y lea los bloqueantes; corrija hasta que no queden.
4. Como Carlos (tras P-031) edite un apartado; como Marta/Sofía confirme que solo leen.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/cartas-descriptivas/prototipo.html#carta` y `docs/maquetas/cartas-aprobaciones/prototipo.html#carta`; v13: pestaña `develop`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `syllabus` | Carta descriptiva | Syllabus | |
| `syl:none` | La asignatura aún no tiene carta. | The subject has no syllabus yet. | |
| `syl:create` | Crear carta desde cero | Create syllabus from scratch | |
| `syl:copytitle` | Crear a partir de otra carta | Create from another syllabus | |
| `decision:submit` | Remitir a revisión | Submit for review | |
| `decision:withdraw` | Retirar de revisión | Withdraw from review | |
| `decision:approve` | Aprobar | Approve | |
| `decision:return` | Devolver | Return | |
| `syl:revise` | Nueva revisión | New revision | |
| `syl:reclassify` | Cambiar clasificación | Change classification | |
| `syl:diff` | Comparar revisiones | Compare revisions | |
| `syl:copiedfrom` | Carta creada a partir de {$a} | Syllabus created from {$a} | |
| `updatealert:add` | Registrar necesidad de actualización | Record a need of update | |
| `decision:history` | Decisiones | Decisions | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Edita solo una revisión en borrador. Pendiente, vigente e histórica son inmutables. Horas asincrónicas cuentan como acompañamiento directo (D-069). Los colaboradores escriben dentro de las fechas de su asignación. El responsable desplazado por una suplencia solo lee.

Lo que observé: ____ · Si entra otro rol: ____

#### P-062 · Comparar revisiones, duplicar carta y alerta de actualización

- **URL:** `/local/syllabus/syllabus_compare.php?id=<revid>&other=<revid>`  
  `/local/syllabus/syllabus_copy.php?subjectid=<id>`  
  `/local/syllabus/syllabus_alert.php?id=<revid>`
- **Rol y credenciales:** pilot_andres / pilot_laura (responsables)
- **Maqueta aprobada:** `docs/maquetas/cartas-descriptivas/prototipo.html#comparar` y `#duplicar`
- **Prototipo original v13:** —

**Pasos**

1. Con dos revisiones, compárelas y lea los «efectos señalados».
2. Duplique una carta aprobada hacia una asignatura sin carta; revise la vista previa de qué se copia y qué no.
3. Registre una «alerta de actualización» sobre una carta vigente (con motivo).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/cartas-descriptivas/prototipo.html#comparar` y `#duplicar`; v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `syl:diff` | Comparar revisiones | Compare revisions | |
| `syl:diffwith` | Comparar {$a} con | Compare {$a} with | |
| `syl:diffbetween` | Cambios de {$a->base} a {$a->other}. | Changes from {$a->base} to {$a->other}. | |
| `syl:diffidentical` | Las dos revisiones tienen el mismo contenido. | Both revisions have the same content. | |
| `syl:diffchanges` | Diferencias por apartado | Differences by section | |
| `syl:diffsection` | Apartado | Section | |
| `syl:diffcomponent` | Componente | Component | |
| `syl:diffchange` | Cambio | Change | |
| `syl:diffprevious` | Antes: {$a} | Before: {$a} | |
| `syl:diffstructural` | Cambio estructural | Structural change | |
| `syl:diffkind:topic` | Temática | Topic | |
| `syl:diffdeliveries` | Entregas | Deliveries | |
| `ins:scope:full` | Integral | Full | |
| `ins:scope:partial` | Parcial | Partial | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Comparar solo informa; no cambia entregas ni adopciones. Duplicar exige destino sin carta y origen legible. La alerta deja la carta vigente y avisa en la ficha.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 7 · Aprobaciones y acta del comité

*Actores: Responsable académico.*

#### P-070 · Remitir la carta a aprobación

- **URL:** `/local/syllabus/syllabus.php?id=<revid> (botón «Remitir»)`
- **Rol y credenciales:** pilot_andres (o Carlos como autor) remite
- **Maqueta aprobada:** `docs/maquetas/cartas-aprobaciones/prototipo.html#carta` (validación y remisión)
- **Prototipo original v13:** pestaña `develop`

**Pasos**

1. Con la carta validada, remítala. Vea el estado «Pendiente».
2. Pruebe «Retirar» (con motivo) y vuelva a remitir.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/cartas-aprobaciones/prototipo.html#carta` (validación y remisión); v13: pestaña `develop`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `syllabus` | Carta descriptiva | Syllabus | |
| `syl:none` | La asignatura aún no tiene carta. | The subject has no syllabus yet. | |
| `syl:create` | Crear carta desde cero | Create syllabus from scratch | |
| `syl:copytitle` | Crear a partir de otra carta | Create from another syllabus | |
| `decision:submit` | Remitir a revisión | Submit for review | |
| `decision:withdraw` | Retirar de revisión | Withdraw from review | |
| `decision:approve` | Aprobar | Approve | |
| `decision:return` | Devolver | Return | |
| `syl:revise` | Nueva revisión | New revision | |
| `syl:reclassify` | Cambiar clasificación | Change classification | |
| `syl:diff` | Comparar revisiones | Compare revisions | |
| `syl:copiedfrom` | Carta creada a partir de {$a} | Syllabus created from {$a} | |
| `updatealert:add` | Registrar necesidad de actualización | Record a need of update | |
| `decision:history` | Decisiones | Decisions | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Borrador → pendiente (remitir); pendiente → borrador (retirar o devolver). Remitir es del responsable o del colaborador autor con asignación vigente.

Lo que observé: ____ · Si entra otro rol: ____

#### P-071 · Bandeja de aprobaciones

- **URL:** `/local/syllabus/approvals.php?unitid=<id>`
- **Rol y credenciales:** pilot_andres / pilot_laura (su unidad). Marta, Carlos, Julián y Sofía: denegación o vacío.
- **Maqueta aprobada:** `docs/maquetas/aprobaciones/prototipo.html#bandeja` · `docs/maquetas/cartas-aprobaciones/prototipo.html#bandeja`
- **Prototipo original v13:** pestaña `inbox`

**Pasos**

1. Como Andrés, abra la bandeja: debe listar la carta pendiente, con tipo, fecha de remisión y autor.
2. Filtre por tipo y busque por texto.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/aprobaciones/prototipo.html#bandeja` · `docs/maquetas/cartas-aprobaciones/prototipo.html#bandeja`; v13: pestaña `inbox`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `nav:approvals` | Aprobaciones | Approvals | |
| `approvals:alltypes` | Todos los tipos | All types | |
| `approvals:type` | Tipo | Type | |
| `approvals:search` | Buscar | Search | |
| `approvals:filter` | Filtrar | Filter | |
| `approvals:filters` | Filtros de las aprobaciones | Filters of the approvals | |
| `approvals:caption` | Registros pendientes de aprobación | Records pending approval | |
| `approvals:record` | Registro | Record | |
| `plan:revision` | Revisión mostrada | Revision shown | |
| `approvals:author` | Remitido por | Submitted by | |
| `approvals:submitted` | Fecha de remisión | Submitted on | |
| `approvals:warnings` | Advertencias | Warnings | |
| `approvals:select` | Seleccionar | Select | |
| `approvals:assubstitute` | en calidad de suplente | as substitute | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Solo aprueba quien tiene autoridad vigente en la unidad (responsable o suplente activo). En vacancia la bandeja muestra la cola y no se aprueba nada solo.

Lo que observé: ____ · Si entra otro rol: ____

#### P-072 · Decisión: aprobar, devolver o retirar (con acta PDF)

- **URL:** `/local/syllabus/decision.php?type=sylrev|planrev|delivery&id=<id>&do=approve|return|withdraw`
- **Rol y credenciales:** pilot_andres / pilot_laura
- **Maqueta aprobada:** `docs/maquetas/cartas-aprobaciones/prototipo.html#aprobar` · `docs/maquetas/aprobaciones/prototipo.html#decision`
- **Prototipo original v13:** pestaña `inbox`

**Pasos**

1. Aprobar la carta: clasifique (corrección formal o cambio sustantivo), cargue el acta PDF del comité curricular (ficticia) y acuse las advertencias si las hay.
2. Pruebe «Devolver» con observaciones.
3. Abra la carta aprobada: estado «Vigente»; la anterior pasa a «Histórica».

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/cartas-aprobaciones/prototipo.html#aprobar` · `docs/maquetas/aprobaciones/prototipo.html#decision`; v13: pestaña `inbox`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `nav:approvals` | Aprobaciones | Approvals | |
| `error:decisionstate` | El estado del registro no admite esta decisión. | The record is not in a state that allows this decision. | |
| `align:strategy` | Estrategia de evaluación | Assessment strategy | |
| `align:objective` | Objetivo | Objective | |
| `align:topic` | Temática | Topic | |
| `approvals:batchnone` | Seleccione al menos un registro. | Select at least one record. | |
| `approve:act` | Acta en PDF | Act in PDF | |
| `approve:note` | Observaciones | Observations | |
| `approve:reviewed` | Revisada | Reviewed | |
| `approve:self` | Autoaprobación | Self-approval | |
| `approve:submit` | Aprobar | Approve | |
| `approve:warnings` | Advertencias vigentes | Current warnings | |
| `decision:action` | Decisión | Decision | |
| `decision:actionapprove` | Aprobado | Approved | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El acta del comité curricular (PDF) es obligatoria para hacer vigente una carta, incluso en correcciones formales (D-016). Aprobar con advertencias exige acuse y avisa a decanatura y responsable (D-025). Si dos personas deciden a la vez, la segunda recibe conflicto por cambio.

Lo que observé: ____ · Si entra otro rol: ____

#### P-073 · Aprobación en lote

- **URL:** `/local/syllabus/approvals_batch.php`
- **Rol y credenciales:** pilot_andres / pilot_laura
- **Maqueta aprobada:** `docs/maquetas/aprobaciones/prototipo.html` (botón «Aprobar varios»)
- **Prototipo original v13:** —

**Pasos**

1. Deje 2 o más registros pendientes (cartas sin advertencias ni acta distinta), selecciónelos y apruebe en lote.
2. Incluya uno con advertencias: debe excluirse e informarse.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/aprobaciones/prototipo.html` (botón «Aprobar varios»); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `approvals:batchtitle` | Aprobación agrupada | Grouped approval | |
| `nav:approvals` | Aprobaciones | Approvals | |
| `approvals:batchapproved` | Aprobados | Approved | |
| `approvals:batchexcluded` | Fuera del lote, para decidir uno por uno | Left out, to decide one by one | |
| `approvals:batchback` | Volver a aprobaciones | Back to approvals | |
| `approvals:batchcaption` | Registros que se aprobarán | Records that will be approved | |
| `approvals:type` | Tipo | Type | |
| `approvals:record` | Registro | Record | |
| `plan:revision` | Revisión mostrada | Revision shown | |
| `approvals:author` | Remitido por | Submitted by | |
| `approvals:warnings` | Advertencias | Warnings | |
| `approvals:batchact` | Acta exigida | Act required | |
| `approvals:batchnowarnings` | Ninguna | None | |
| `approvals:batchconfirm` | Aprobar los registros de la lista | Approve the listed records | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El lote solo aprueba registros sin advertencias ni acta; los demás se deciden uno por uno (D-059). Revise el mensaje de resultado: aprobados, excluidos y por qué.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 8 · Insumos académicos

*Actores: Responsable, colaborador de insumos, revisor disciplinar.*

#### P-080 · Insumos de una asignatura: lista de entregas

- **URL:** `/local/syllabus/deliveries.php?subjectid=<id>`  
  `/local/syllabus/delivery_start.php?subjectid=<id>`
- **Rol y credenciales:** pilot_andres (inicia) · Julián (colaborador de insumos) · pilot_marta (lee) · Laura NO en una común
- **Maqueta aprobada:** `docs/maquetas/insumos/prototipo.html#insumos`
- **Prototipo original v13:** pestaña `inputs`

**Pasos**

1. Como Andrés, abra `deliveries.php?subjectid=2` (10401): una entrega en borrador ligada a 10401A r1.
2. Inicie una entrega nueva: alcance integral o parcial; no debe duplicar una en curso.
3. Como Laura, intente abrir la misma URL: debe negarse (los insumos de una común son del departamento).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/insumos/prototipo.html#insumos`; v13: pestaña `inputs`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `ins:title` | Insumos académicos | Academic inputs | |
| `units` | Programas y departamentos | Programmes and departments | |
| `subjects` | Asignaturas | Subjects | |
| `mywork` | Mi trabajo | My work | |
| `ins:start` | Iniciar entrega | Start a delivery | |
| `ins:revnotcurrent` | revisión no vigente | revision no longer current | |
| `ins:open` | Abrir la entrega | Open the delivery | |
| `ins:none` | La asignatura aún no tiene entregas de insumos. | The subject has no deliveries of inputs yet. | |
| `ins:revision` | Revisión de la carta | Revision of the syllabus | |
| `ins:scope` | Alcance | Scope | |
| `ins:status` | Estado | State | |
| `ins:elaboration` | Avance de la elaboración | Progress of the elaboration | |
| `ins:modified` | Última modificación | Last change | |
| `ins:indicators` | Devoluciones por insuficiencia | Returns for insufficiency | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

La entrega se liga a la revisión vigente de la carta; una marca avisa si la revisión ya no es vigente. Una sola entrega en curso por alcance y revisión. Solo el responsable de la unidad dueña la inicia.

Lo que observé: ____ · Si entra otro rol: ____

#### P-081 · Entrega: temáticas, recursos, fuentes y comentarios

- **URL:** `/local/syllabus/delivery.php?id=<id>`  
  `delivery_topic.php?id=<temaid>`  
  `delivery_resource.php?deliveryid=<id>`  
  `delivery_sources.php?id=<temaid>`  
  `delivery_action.php?do=develop|deleteresource|comment|derive|migrate|relink&id=<id>`
- **Rol y credenciales:** pilot_andres o pilot_julian (edita) · revisor disciplinar (comenta/valora) · Marta (lee)
- **Maqueta aprobada:** `docs/maquetas/insumos/prototipo.html#entrega` y `#migrar`
- **Prototipo original v13:** pestañas `inputs`, `resources`

**Pasos**

1. Abra la entrega; en cada temática final escriba desarrollo, contexto y aplicación, y recursos (adjunte un archivo o enlace con un tipo de recurso).
2. Marque la temática como «desarrollada» y vea qué mínimos exige.
3. Asigne un revisor disciplinar (assignment_edit kind=reviewer) y deje un comentario.
4. Con una carta nueva vigente, pruebe «Migrar» (asistente de correspondencia).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/insumos/prototipo.html#entrega` y `#migrar`; v13: pestañas `inputs`, `resources`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `ins:title` | Insumos académicos | Academic inputs | |
| `mywork` | Mi trabajo | My work | |
| `ins:origin` | procede de la entrega #{$a} | comes from delivery #{$a} | |
| `ins:revnotcurrent` | revisión no vigente | revision no longer current | |
| `ins:elaboration` | Avance de la elaboración | Progress of the elaboration | |
| `ins:approval` | Aprobación | Approval | |
| `ins:sufficiency` | Suficiencia | Sufficiency | |
| `ins:sufficient` | Suficiente en los cinco criterios | Sufficient in the five criteria | |
| `ins:cause` | Causa principal: {$a} | Principal cause: {$a} | |
| `ins:notassessed` | Sin valorar | Not assessed | |
| `role:reviewer` | revisor disciplinar | disciplinary reviewer | |
| `ins:res:pendingcount` | Recursos por verificar | Resources to verify | |
| `decision:submit` | Remitir a revisión | Submit for review | |
| `decision:approve` | Aprobar | Approve | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Temática: pendiente, en curso, desarrollada. Si la unidad tiene colaborador de insumos vigente, el responsable no edita; si no, también edita (D-060). Quien elabora y aprueba debe reconocer su autoría. Editar una temática desarrollada la devuelve a «en curso».

Lo que observé: ____ · Si entra otro rol: ____

#### P-082 · Remitir y valorar la entrega (rúbrica de 5 criterios)

- **URL:** `/local/syllabus/decision.php?type=delivery&id=<id>&do=approve|return`
- **Rol y credenciales:** pilot_andres (responsable) valora · revisor disciplinar opina
- **Maqueta aprobada:** `docs/maquetas/insumos/prototipo.html#valorar`
- **Prototipo original v13:** pestaña `inputs`

**Pasos**

1. Remita la entrega. Como Andrés, valore: cinco criterios (suficiente / no suficiente), causa principal y temáticas afectadas si falla un criterio crítico.
2. Pruebe devolver, corregir y volver a remitir; luego apruebe con los cinco en «Suficiente».
3. Si el mismo usuario elaboró y aprobó, vea el aviso de autoaprobación.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/insumos/prototipo.html#valorar`; v13: pestaña `inputs`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `nav:approvals` | Aprobaciones | Approvals | |
| `error:decisionstate` | El estado del registro no admite esta decisión. | The record is not in a state that allows this decision. | |
| `align:strategy` | Estrategia de evaluación | Assessment strategy | |
| `align:objective` | Objetivo | Objective | |
| `align:topic` | Temática | Topic | |
| `approvals:batchnone` | Seleccione al menos un registro. | Select at least one record. | |
| `approve:act` | Acta en PDF | Act in PDF | |
| `approve:note` | Observaciones | Observations | |
| `approve:reviewed` | Revisada | Reviewed | |
| `approve:self` | Autoaprobación | Self-approval | |
| `approve:submit` | Aprobar | Approve | |
| `approve:warnings` | Advertencias vigentes | Current warnings | |
| `decision:action` | Decisión | Decision | |
| `decision:actionapprove` | Aprobado | Approved | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Aprobar solo con todos los criterios suficientes (D-027). Estados de la entrega: borrador, pendiente, aprobada, reemplazada. La aprobación bloquea la edición.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 9 · Solicitud de virtualización a CREA

*Actores: Responsable académico.*

#### P-090 · Lista de solicitudes de la unidad / de la asignatura

- **URL:** `/local/syllabus/requests.php?unitid=<id>`  
  `?subjectid=<id>`
- **Rol y credenciales:** pilot_andres / pilot_laura (propias) · pilot_marta (lee) · pilot_sofia (lee todas)
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (lista, columna «Requisitos»)
- **Prototipo original v13:** pestaña `requests`

**Pasos**

1. Abra la lista; vea la barra de progreso de la lista de chequeo.
2. Pruebe «Nueva solicitud» y «Solicitud agrupada».

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (lista, columna «Requisitos»); v13: pestaña `requests`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `sol:group:new` | Nueva solicitud agrupada | New grouped request | |
| `sol:allstates` | Todas | All | |
| `sol:filterstate` | Filtrar por estado | Filter by state | |
| `sol:none` | Esta asignatura no tiene solicitudes. | This subject has no requests. | |
| `sol:code` | Código | Code | |
| `sol:subjects` | Asignaturas | Subjects | |
| `sol:unit` | Unidad | Unit | |
| `sol:type` | Tipo de intervención | Type of intervention | |
| `sol:timesent` | Enviada el | Sent | |
| `sol:groupedbadge` | Agrupada | Grouped | |
| `sol:open` | Abrir la solicitud {$a} | Open the request {$a} | |
| `sol:title` | Solicitudes a CREA | Requests to CREA | |
| `sol:new` | Nueva solicitud | New request | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Una sola solicitud activa por asignatura y versión de la carta; para abrir otra hay que cancelar la anterior con motivo. Código de proyecto: asignatura + letra (10401B; consecutivo -2).

Lo que observé: ____ · Si entra otro rol: ____

#### P-091 · Crear/editar solicitud, agrupada, contextos de uso y revisión de la carta

- **URL:** `/local/syllabus/request_edit.php?subjectid=<id>`  
  `request_group.php?unitid=<id>`  
  `request_contexts.php?id=<id>&itemid=<id>`  
  `request_items.php`  
  `request_revision.php`
- **Rol y credenciales:** pilot_andres / pilot_laura
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (formularios y contextos)
- **Prototipo original v13:** pestaña `requests`

**Pasos**

1. Cree una solicitud para 10401 (carta vigente + entrega aprobada).
2. Elija uno de los seis tipos de intervención y revise cómo cambia la lista de chequeo.
3. Defina contextos de uso por plan (virtual, apoyo presencial, híbrida); pruebe una modalidad con advertencia y su justificación.
4. Pruebe la solicitud agrupada (necesita al menos 2 asignaturas con carta vigente de la misma unidad).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (formularios y contextos); v13: pestaña `requests`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `sol:edit` | Editar la solicitud | Edit the request | |
| `sol:new` | Nueva solicitud | New request | |
| `sol:title` | Solicitudes a CREA | Requests to CREA | |
| `subject:code` | Código | Code | |
| `subject:name` | Nombre | Name | |
| `sol:ownerunit` | Unidad propietaria | Owner unit | |
| `subject:credits` | Créditos | Credits | |
| `subject:hours` | Horas | Hours | |
| `sol:revision` | Revisión fijada | Fixed revision | |
| `sol:saved` | Solicitud guardada. | Request saved. | |
| `ins:min:development` | desarrollo disciplinar | disciplinary development | |
| `ins:min:guidingquestion` | pregunta orientadora | guiding question | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

La lista de chequeo se calcula en el servidor: carta vigente, descripción y alcance, componentes y duración, contexto de uso con plan verificado, entrega integral aprobada, reutilización o justificación. Solo con la lista completa se envía (excepción: P-102).

Lo que observé: ____ · Si entra otro rol: ____

#### P-092 · Detalle de la solicitud, envío y retiro

- **URL:** `/local/syllabus/request.php?id=<id>`  
  `/local/syllabus/request_action.php?id=<id>&do=send|cancel|exception|admit|return|close`
- **Rol y credenciales:** pilot_andres / pilot_laura envían · Marta lee
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (detalle y envío)
- **Prototipo original v13:** pestaña `requests`

**Pasos**

1. Con la lista completa, envíe. El paquete se fija (siete bloques) y el estado pasa a «Enviada».
2. Retire la solicitud (vuelve a borrador) y reenvíe.
3. Cancele con motivo una solicitud de prueba.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (detalle y envío); v13: pestaña `requests`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `sol:title` | Solicitudes a CREA | Requests to CREA | |
| `sol:unitlist` | Solicitudes de la unidad | Requests of the unit | |
| `sol:group:of` | Solicitud agrupada: {$a} | Grouped request: {$a} | |
| `sol:subjects` | Asignaturas | Subjects | |
| `sol:code` | Código | Code | |
| `subject:name` | Nombre | Name | |
| `sol:checklist` | Lista de chequeo | Checklist | |
| `sol:open` | Abrir la solicitud {$a} | Open the request {$a} | |
| `sol:group:remove` | Retirar | Remove | |
| `sol:group:removeitem` | Retirar {$a} de la solicitud | Remove {$a} from the request | |
| `sol:group:add` | Agregar asignatura | Add subject | |
| `sol:type` | Tipo de intervención | Type of intervention | |
| `sol:ownerunit` | Unidad propietaria | Owner unit | |
| `subject:credits` | Créditos | Credits | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Estados: borrador, enviada, admitida, devuelta, cancelada. Al enviar se reverifica en el servidor. La fecha de recepción completa es la del envío.

Lo que observé: ____ · Si entra otro rol: ____

#### P-093 · Paquete académico enviado

- **URL:** `/local/syllabus/package.php?id=<id>`
- **Rol y credenciales:** pilot_andres, pilot_laura, pilot_marta, pilot_rocio (CREA)
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (Paquete de siete bloques)
- **Prototipo original v13:** pestaña `requests`

**Pasos**

1. Abra cada versión del paquete; descargue un archivo adjunto (Recepción CREA sí; otro usuario sin permiso, no).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (Paquete de siete bloques); v13: pestaña `requests`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `sol:package` | Paquete académico | Academic package | |
| `sol:package:version` | Versión {$a} | Version {$a} | |
| `sol:exception:mark` | Enviada por excepción | Sent by exception | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `sol:block:context` | Contexto | Context | |
| `sol:block:evaluation` | Evaluación | Evaluation | |
| `sol:block:inputs` | Insumos | Inputs | |
| `sol:block:relations` | Relaciones | Relations | |
| `sol:block:request` | Solicitud | Request | |
| `sol:block:syllabus` | Carta | Syllabus | |
| `sol:block:traceability` | Trazabilidad | Traceability | |
| `sol:check:contexts` | Contextos de uso con su modalidad | Contexts of use with their modality | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El paquete está fijado: lo que cambie después no lo altera (huella SHA-256). Sin permiso, la descarga responde 404. **Novedad 1.0.2 (D-099 b):** el gestor curricular (Sofía) ve los nombres de los recursos pendientes en la lista de chequeo aunque no lea las entregas; compruébelo con `pilot_sofia` en `request.php`.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 10 · Recepción CREA

*Actores: Recepción CREA, administrador técnico.*

#### P-100 · Bandeja de solicitudes de Recepción CREA

- **URL:** `/local/syllabus/requests.php`
- **Rol y credenciales:** pilot_rocio (Recepción CREA) — en el sitio 1; ver nota de credenciales
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (vista de Recepción) · `docs/maquetas/equipo-academico/prototipo.html#crea`
- **Prototipo original v13:** pestaña `inbox`

**Pasos**

1. Ingrese como Rocío: la tarjeta «Bandeja de solicitudes» debe llevar a todas las unidades.
2. Filtre por estado.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (vista de Recepción) · `docs/maquetas/equipo-academico/prototipo.html#crea`; v13: pestaña `inbox`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `sol:group:new` | Nueva solicitud agrupada | New grouped request | |
| `sol:allstates` | Todas | All | |
| `sol:filterstate` | Filtrar por estado | Filter by state | |
| `sol:none` | Esta asignatura no tiene solicitudes. | This subject has no requests. | |
| `sol:code` | Código | Code | |
| `sol:subjects` | Asignaturas | Subjects | |
| `sol:unit` | Unidad | Unit | |
| `sol:type` | Tipo de intervención | Type of intervention | |
| `sol:timesent` | Enviada el | Sent | |
| `sol:groupedbadge` | Agrupada | Grouped | |
| `sol:open` | Abrir la solicitud {$a} | Open the request {$a} | |
| `sol:title` | Solicitudes a CREA | Requests to CREA | |
| `sol:new` | Nueva solicitud | New request | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Recepción CREA lee las solicitudes de todas las unidades, incluso borradores de entregas (D-002); no edita cartas.

Lo que observé: ____ · Si entra otro rol: ____

#### P-101 · Admitir o devolver una solicitud

- **URL:** `/local/syllabus/request_action.php?id=<id>&do=admit|return|close`
- **Rol y credenciales:** pilot_rocio
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (verificación y decisión)
- **Prototipo original v13:** pestaña `requests`

**Pasos**

1. Verifique suficiencia, alcance, viabilidad y condiciones; devuelva con motivo.
2. Como Andrés, corrija y reenvíe (paquete «Versión 2»).
3. Como Rocío, admita; el estado pasa a «Admitida».

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (verificación y decisión); v13: pestaña `requests`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `sol:exception:unmet` | Criterios incumplidos que cubre la excepción: | Criteria not met that the exception covers: | |
| `sol:cancelled` | Solicitud cancelada. Su historial se conserva. | Request cancelled. Its history is kept. | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `sol:admit` | Admitir la solicitud | Admit the request | |
| `sol:admit:capacity` | Capacidad de CREA verificada | Capacity of CREA verified | |
| `sol:admit:materials` | Disponibilidad de materiales verificada | Availability of materials verified | |
| `sol:admit:note` | Observación (opcional) | Observation (optional) | |
| `sol:admit:scope` | Alcance verificado | Scope verified | |
| `sol:admit:specialconditions` | Condiciones especiales verificadas | Special conditions verified | |
| `sol:admit:sufficiency` | Suficiencia verificada | Sufficiency verified | |
| `sol:admit:viability` | Viabilidad verificada | Viability verified | |
| `sol:allstates` | Todas | All | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

El historial nunca se borra. Los estados posteriores de CREA son simulados en esta versión.

Lo que observé: ____ · Si entra otro rol: ____

#### P-102 · Excepción manual de la lista de chequeo

- **URL:** `/local/syllabus/request_action.php?id=<id>&do=exception`
- **Rol y credenciales:** pilot_tomas (administrador técnico)
- **Maqueta aprobada:** `docs/maquetas/solicitudes/prototipo.html` (Excepción manual)
- **Prototipo original v13:** —

**Pasos**

1. Con una solicitud en borrador incompleta, como Tomás conceda excepción con motivo.
2. Como Andrés, envíe; como Rocío, vea la marca de excepción en el paquete.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/solicitudes/prototipo.html` (Excepción manual); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `sol:exception:unmet` | Criterios incumplidos que cubre la excepción: | Criteria not met that the exception covers: | |
| `sol:cancelled` | Solicitud cancelada. Su historial se conserva. | Request cancelled. Its history is kept. | |
| `mywork` | Mi trabajo | My work | |
| `plans` | Planes de estudio | Study plans | |
| `pluginname` | Syllabus | Syllabus | |
| `sol:admit` | Admitir la solicitud | Admit the request | |
| `sol:admit:capacity` | Capacidad de CREA verificada | Capacity of CREA verified | |
| `sol:admit:materials` | Disponibilidad de materiales verificada | Availability of materials verified | |
| `sol:admit:note` | Observación (opcional) | Observation (optional) | |
| `sol:admit:scope` | Alcance verificado | Scope verified | |
| `sol:admit:specialconditions` | Condiciones especiales verificadas | Special conditions verified | |
| `sol:admit:sufficiency` | Suficiencia verificada | Sufficiency verified | |
| `sol:admit:viability` | Viabilidad verificada | Viability verified | |
| `sol:allstates` | Todas | All | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Solo el administrador técnico concede excepción (D-029), solo sobre un borrador; marca el paquete y avisa a Recepción CREA.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 11 · Seguimiento (estados simulados)

*Actores: Responsable, supervisor, Recepción CREA.*

#### P-110 · Seguimiento por unidad

- **URL:** `/local/syllabus/tracking.php?unitid=<id>`
- **Rol y credenciales:** pilot_andres, pilot_laura, pilot_marta (lee), pilot_rocio
- **Maqueta aprobada:** `docs/maquetas/seguimiento/prototipo.html` (lista por unidad)
- **Prototipo original v13:** pestaña `tracking`

**Pasos**

1. Abra el seguimiento: etapa (preparación, recibida, en cola, en proceso, entregado), estado, avance, entrega comprometida.
2. Observe el rótulo «Simulado» junto a cada estado.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/seguimiento/prototipo.html` (lista por unidad); v13: pestaña `tracking`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `nav:tracking` | Seguimiento | Tracking | |
| `track:open` | Abrir el proyecto de {$a} | Open the project of {$a} | |
| `sol:open` | Abrir la solicitud {$a} | Open the request {$a} | |
| `track:own` | Asignaturas de la unidad | Subjects of the unit | |
| `subject:code` | Código | Code | |
| `subject:name` | Nombre | Name | |
| `track:project` | Proyecto | Project | |
| `track:stage` | Etapa | Stage | |
| `track:state` | Estado | State | |
| `track:progress` | Avance | Progress | |
| `track:queue` | Posición en cola | Queue position | |
| `track:committed` | Entrega comprometida | Committed delivery | |
| `sol:revision` | Revisión fijada | Fixed revision | |
| `track:nosubjects` | La unidad no tiene asignaturas activas. | The unit has no active subjects. | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Todos los estados de CREA son simulados (D-003). Sección «Asignaturas comunes» para el programa receptor: solo estado y avance.

Lo que observé: ____ · Si entra otro rol: ____

#### P-111 · Ficha del proyecto: observaciones, novedades, simulación

- **URL:** `/local/syllabus/tracking_project.php?id=<id>`  
  `/local/syllabus/tracking_action.php?id=<id>&do=simulate|novelty|adopt|observe|finding|respond|resolve`
- **Rol y credenciales:** pilot_andres (observa) · usuario con capability de simulación (administrador del sitio o Tomás si se la asignan)
- **Maqueta aprobada:** `docs/maquetas/seguimiento/prototipo.html` (ficha y botones de simulación)
- **Prototipo original v13:** pestaña `tracking`

**Pasos**

1. Con una solicitud admitida, simule avances de etapa.
2. Registre una observación como Andrés; responda y resuélvala.
3. Compare las tres revisiones (proyecto, adoptada por el plan, vigente).

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/seguimiento/prototipo.html` (ficha y botones de simulación); v13: pestaña `tracking`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `nav:tracking` | Seguimiento | Tracking | |
| `participation:owner` | Unidad propietaria | Owner unit | |
| `track:state` | Estado | State | |
| `track:progress` | Avance | Progress | |
| `track:observe` | Registrar una observación | Record an observation | |
| `track:finding` | Registrar un hallazgo | Record a finding | |
| `track:simulate` | Simular el estado | Simulate the state | |
| `track:novelty:add` | Agregar una novedad | Add a novelty | |
| `track:adopt` | Registrar la adopción (simulada) | Register the adoption (simulated) | |
| `track:phase` | Fase | Phase | |
| `track:queue` | Posición en cola | Queue position | |
| `track:responsible` | Responsable | Responsible | |
| `sol:date:received` | Recepción completa | Complete reception | |
| `sol:date:admitted` | Admisión | Admission | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Observaciones: abierta, atendida. Las novedades bloqueantes o informativas se resuelven por el flujo normal, nunca a mano. Observar es del responsable, nunca del supervisor ni de colaboradores.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 12 · Indicadores y alertas

*Actores: Responsable, supervisor, gestor curricular.*

#### P-120 · Indicadores operativos

- **URL:** `/local/syllabus/indicators.php?unitid=<id>&months=<n>`
- **Rol y credenciales:** pilot_andres, pilot_laura, pilot_marta; gestor curricular y Recepción con capability
- **Maqueta aprobada:** No hay maqueta específica; compare con `docs/maquetas/seguimiento/prototipo.html` y la guía de diseño `docs/diseno/guia-diseno/`
- **Prototipo original v13:** —

**Pasos**

1. Abra los indicadores de la unidad con datos de las solicitudes anteriores; cambie el rango de meses.
2. Contraste cada cifra con la lista de solicitudes.

**☐ 1 · Interfaz vs prototipo**

Compare con: No hay maqueta específica; compare con `docs/maquetas/seguimiento/prototipo.html` y la guía de diseño `docs/diseno/guia-diseno/`; v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `ind:title` | Indicadores | Indicators | |
| `units` | Programas y departamentos | Programmes and departments | |
| `ind:allunits` | Todas las unidades de mi ámbito | All the units within my scope | |
| `ind:unit` | Unidad | Unit | |
| `ind:months` | Últimos {$a} meses | Last {$a} months | |
| `ind:period` | Período | Period | |
| `ind:nodata` | Sin datos todavía | No data yet | |
| `track:unavailable` | No disponible | Not available | |
| `ind:provider` | Lo calcula Virtualización | Computed by Virtualización | |
| `ind:indicator` | Indicador | Indicator | |
| `ind:value` | Valor | Value | |
| `ind:preparation` | Tiempo de preparación (creación → primer envío) | Time of preparation (creation → first sending) | |
| `ind:otherreturns` | Demás devoluciones de insumos | Other returns of inputs | |
| `ind:queue` | Espera en cola | Wait in the queue | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Los tiempos de espera en cola y producción dicen «Lo calcula Virtualización». El denominador de «devueltas por Recepción» son las decisiones, no las solicitudes únicas (D-096 d).

Lo que observé: ____ · Si entra otro rol: ____

#### P-121 · Alertas: vacancia, registro calificado, actualización de carta

- **URL:** `/local/syllabus/index.php`  
  `/local/syllabus/unit.php?id=<id>`
- **Rol y credenciales:** pilot_laura/pilot_andres (registro y vacancia) · decanatura (alertas de aprobación)
- **Maqueta aprobada:** `docs/maquetas/inicio-programas/prototipo.html` (ficha con alerta)
- **Prototipo original v13:** —

**Pasos**

1. Registre un vencimiento próximo del registro calificado y vea la alerta en el inicio y la ficha.
2. Deje una unidad sin responsable y observe la vacancia.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/inicio-programas/prototipo.html` (ficha con alerta); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `pluginname` | Syllabus | Syllabus | |
| `catalogs` | Catálogos institucionales | Institutional catalogues | |
| `homeempty` | No tiene unidades asignadas. | You have no units assigned. | |
| `ind:title` | Indicadores | Indicators | |
| `mywork` | Mi trabajo | My work | |
| `nav:approvals` | Aprobaciones | Approvals | |
| `nav:commonsubjects` | Asignaturas comunes | Common subjects | |
| `nav:inputs` | Insumos académicos | Academic inputs | |
| `nav:plans` | Planes de estudio | Study plans | |
| `nav:referents` | Referentes curriculares | Curricular referents | |
| `nav:requests` | Solicitudes de virtualización | Virtualisation requests | |
| `nav:soon` | Próximamente | Coming soon | |
| `nav:syllabi` | Cartas descriptivas | Syllabi | |
| `nav:team` | Equipo académico | Academic team | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Plazo de alerta configurable (12 meses por defecto, D-099 d). La alerta cita la norma sin afirmar contenido no verificado.

Lo que observé: ____ · Si entra otro rol: ____


---

### Fase 13 · Transversal y administración

*Actores: Administrador del sitio, todos.*

#### P-130 · Configuración del plugin

- **URL:** `/admin/settings.php?section=local_syllabus`
- **Rol y credenciales:** Administrador del sitio (cuenta `admin`; pilot_tomas y pilot_sofia NO entran)
- **Maqueta aprobada:** `docs/maquetas/transversal/prototipo.html` (Ajustes)
- **Prototipo original v13:** pestaña `settings`

**Pasos**

1. Revise zona horaria institucional (America/Bogota), días de recordatorio, plazo de alerta de registro calificado, tamaño máximo de acta, proveedor simulado.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/transversal/prototipo.html` (Ajustes); v13: pestaña `settings`.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| — | (sin pantalla propia: use la campana de Moodle) | | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Valida rangos. Solo `moodle/site:config`.

Lo que observé: ____ · Si entra otro rol: ____

#### P-131 · Administrador del sitio: lectura de todo (viewall)

- **URL:** `/local/syllabus/units.php (con la cuenta admin)`
- **Rol y credenciales:** Administrador del sitio
- **Maqueta aprobada:** No hay maqueta
- **Prototipo original v13:** —

**Pasos**

1. Con `admin`, recorra unidades, planes, cartas, solicitudes e indicadores: debe leer todo.
2. Intente editar o aprobar sin asignación: debe negarse.

**☐ 1 · Interfaz vs prototipo**

Compare con: No hay maqueta; v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| `units` | Programas y departamentos | Programmes and departments | |
| `unit:new` | Nueva unidad | New unit | |
| `supervisors:title` | Asignar un supervisor a varias unidades | Assign a supervisor to several units | |
| `units:none` | Todavía no hay unidades que usted pueda ver. | There are no units you can see yet. | |
| `unit:code` | Código de la unidad | Unit code | |
| `unit:name` | Nombre oficial | Official name | |
| `unit:type` | Tipo de unidad | Type of unit | |
| `unit:adminplace` | Sede | Campus | |
| `registration` | Registro calificado | Qualified registration | |
| `unit:status` | Estado de gestión | Management state | |
| `unittype:continuingbadge` | Educación continua | Continuing education | |
| `unit:centralcampus` | Administrado desde la sede central (Medellín) | Managed from the central campus (Medellín) | |
| `registration:none` | Sin registrar | Not recorded | |
| `unit:active` | Activa | Active | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

D-083: lectura transversal con registro «admin_view»; para escribir hace falta asignación o excepción con motivo; conserva catálogos.

Lo que observé: ____ · Si entra otro rol: ____

#### P-132 · Notificaciones, preferencias y privacidad

- **URL:** `Campana de Moodle · /message/notificationpreferences.php · Privacidad de Moodle`
- **Rol y credenciales:** Cualquier usuario
- **Maqueta aprobada:** `docs/maquetas/transversal/prototipo.html` (notificaciones, preferencias, privacidad)
- **Prototipo original v13:** —

**Pasos**

1. Tras cada fase, revise la campana del destinatario: debe haber aviso (remisión, aprobación, devolución, envío, admisión…).
2. Abra un aviso con la asignación ya vencida: debe negarse.
3. Revise las preferencias (interfaz/correo) del proveedor de mensajes `local_syllabus`.

**☐ 1 · Interfaz vs prototipo**

Compare con: `docs/maquetas/transversal/prototipo.html` (notificaciones, preferencias, privacidad); v13: —.

| Diferencia con la maqueta | Mejora visual libre (más allá del prototipo) |
| --- | --- |
| | |

**☐ 2 · Lenguaje**

| Clave | Español (hoy) | English | Término institucional ULA |
| --- | --- | --- | --- |
| — | (sin pantalla propia: use la campana de Moodle) | | |

Términos que usted usaría y no están en la lista: ____

**☐ 3 · Lógica**

Solo mensajería nativa de Moodle (D-067); Apolo queda para después. Cada enlace del aviso reevalúa el permiso.

Lo que observé: ____ · Si entra otro rol: ____


---

## 6. Pruebas negativas transversales (entre fases)

Hágalas con una sesión de navegación privada por usuario.

| # | Prueba | Resultado esperado | ☐ |
| --- | --- | --- | --- |
| N1 | `pilot_laura` abre `plans.php?unitid=2` (departamento) y `deliveries.php?subjectid=2` | Denegado | |
| N2 | `pilot_andres` abre `plan.php?id=<plan de 101>` y `approvals.php?unitid=1` | Denegado | |
| N3 | `pilot_marta` intenta cualquier botón de edición (URL de `syllabus_section.php`) | Denegado; solo lectura | |
| N4 | `pilot_carlos` con asignación programada abre `syllabus.php?id=2` | Denegado; en Mi trabajo, sin enlace | |
| N5 | Retirar la asignación de Carlos y recargar su pantalla | Acceso cortado | |
| N6 | `pilot_sofia` intenta aprobar una carta (`decision.php`) | Denegado (el gestor curricular no aprueba) | |
| N7 | `pilot_tomas` intenta leer insumos o el historial académico | Denegado | |
| N8 | `pilot_rocio` intenta editar una carta | Denegado | |
| N9 | Usuario Moodle sin asignación abre `index.php` | Estado vacío, sin error | |
| N10 | Invitado abre `index.php` | Redirige al login | |
| N11 | Segunda pestaña: dos personas deciden la misma carta | La segunda recibe conflicto por cambio | |
| N12 | Descargar un archivo del paquete sin permiso | 404 | |

## 7. Plantilla para consolidar hallazgos

Copie esta tabla en una hoja de cálculo o en `docs/pruebas/hallazgos-<fecha>.md`. **Tipo:** interfaz · lenguaje · lógica. **Prioridad:** alta (bloquea el uso), media, baja.

| ID | Pantalla (P-xxx) | Tipo | Rol / usuario | Observación | Término actual | Término propuesto (ULA) | Prioridad | Pasada (1 ahora / 2 tras ajuste visual) | Estado |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| H-001 | | | | | | | | | |
| H-002 | | | | | | | | | |
| H-003 | | | | | | | | | |

Reglas para lenguaje: al proponer un término, indique si aplica a todo el plugin (cambia `lang/es`) y si debe cambiar también el glosario canónico (`docs/requisitos/glosario.md`); los cambios de vocabulario pasan por el registro de decisiones.

## 8. Referencias

- Maquetas aprobadas: `docs/maquetas/*/prototipo.html` y su `README.md`.
- Prototipo original: `/mnt/project-files/Silabus_Prototipo_v13.html` (pestañas: programs, summary, context, plans, team, inputs, develop, resources, requests, tracking, inbox, cards, settings, denied, refs13).
- Guía de diseño: `docs/diseno/guia-diseno/`. Estados: `docs/diseno/estados.md`. Permisos: `docs/diseno/capabilities.md`.
- Informes de Antigravity: `docs/revisiones/antigravity/` (hallazgos AG-xx previos, útiles para no repetirlos).
