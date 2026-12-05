# Modelo entidad-relación

Diagrama generado desde la misma fuente que `diccionario-datos.md` y `db/install.xml` del plugin. Se omiten `id`, fechas y `usermodified`; las relaciones con `user` (Moodle) no se dibujan para no saturar el diagrama. Una relación `}o--||` se lee «muchos a uno».

## Catálogos y referentes

```mermaid
erDiagram
    catalog_item {
        char catalogtype
        char code
        char name
        text description
        char derivedlevel
        char sourcedoc
        int verification
        int verifiedby FK
        int timeverified
        text verificationnote
        int status
        int sortorder
    }
    outcome {
        char kind
        int unitid FK
        char code
        int currentrevid FK
        int status
    }
    outcome_rev {
        int outcomeid FK
        int revnum
        text description
        char sourcedoc
        char status
        char contenthash
        int verification
        int verifiedby FK
        int timeverified
        text verificationnote
    }
    outcome_link {
        int raprevid FK
        int rairevid FK
        char sourcedoc
    }
    referent_rev {
        int unitid FK
        int revnum
        text graduateprofile
        text purpose
        char curriculardoc
        int docdate
        char provenance
        char applicability
    }
    outcome }o--|| unit : "unitid"
    outcome }o--|| outcome_rev : "currentrevid"
    outcome_rev }o--|| outcome : "outcomeid"
    outcome_link }o--|| outcome_rev : "raprevid"
    outcome_link }o--|| outcome_rev : "rairevid"
    referent_rev }o--|| unit : "unitid"
```

## Unidades

```mermaid
erDiagram
    unit {
        char unittype
        char code
        char name
        int academicunitid FK
        int lastsubjectseq
        char snies
        int programtypeid FK
        int adminplaceid FK
        text graduateprofile
        text purpose
        char curriculardoc
        int ratiodirect
        int ratioindep
        int continuingcategoryid FK
        int usescredits
        text description
        int status
    }
    unit_offer {
        int unitid FK
        int modalityid FK
        int placeid FK
    }
    unit_offer_component {
        int offerid FK
        int modalityid FK
    }
    registration {
        int unitid FK
        char resolution
        int resolutiondate
        int startdate
        int expirydate
        char sniesstatus
        char degreetitle
        text notes
    }
    retired_code {
        char code
        int formerunitid
    }
    unit_category {
        int unitid FK
        char purpose
        int categoryid FK
    }
    unit }o--|| catalog_item : "academicunitid"
    unit }o--|| catalog_item : "programtypeid"
    unit }o--|| catalog_item : "adminplaceid"
    unit }o--|| catalog_item : "continuingcategoryid"
    unit_offer }o--|| unit : "unitid"
    unit_offer }o--|| catalog_item : "modalityid"
    unit_offer }o--|| catalog_item : "placeid"
    unit_offer_component }o--|| unit_offer : "offerid"
    unit_offer_component }o--|| catalog_item : "modalityid"
    registration }o--|| unit : "unitid"
    unit_category }o--|| unit : "unitid"
```

## Planes y asignaturas

```mermaid
erDiagram
    subject {
        int unitid FK
        char code
        char institutionalcode
        char name
        int coursetypeid FK
        int credits
        int modalityid FK
        int hoursdirect
        int hoursindep
        int totalhours
        int originsubjectid FK
        int status
    }
    subject_request {
        int requnitid FK
        int depunitid FK
        text reason
        int credits
        int hoursdirect
        int hoursindep
        text purposes
        int originsubjectid FK
        char status
        int resultsubjectid FK
        text response
    }
    plan {
        int unitid FK
        char code
        char name
        char actref
        int structureid FK
        int levels
        char classification
        int verification
        text verificationnote
        int currentrevid FK
    }
    plan_rev {
        int planid FK
        int revnum
        char status
        int totalcredits
        char contenthash
        int lockversion
    }
    participation {
        int planid FK
        int subjectid FK
        int adoptedrevid FK
        int timeadopted
        int adoptedby FK
    }
    plan_entry {
        int planrevid FK
        int participationid FK
        int planlevel
        int mandatory
    }
    plan_requisite {
        int planrevid FK
        int participationid FK
        int requiredid FK
        char kind
    }
    contribution {
        int participationid FK
        int syllabusrevid FK
        int objectiveid FK
        int raprevid FK
        char status
        int confirmedby FK
        int timeconfirmed
    }
    subject }o--|| unit : "unitid"
    subject }o--|| catalog_item : "coursetypeid"
    subject }o--|| catalog_item : "modalityid"
    subject }o--|| subject : "originsubjectid"
    subject_request }o--|| unit : "requnitid"
    subject_request }o--|| unit : "depunitid"
    subject_request }o--|| subject : "originsubjectid"
    subject_request }o--|| subject : "resultsubjectid"
    plan }o--|| unit : "unitid"
    plan }o--|| catalog_item : "structureid"
    plan }o--|| plan_rev : "currentrevid"
    plan_rev }o--|| plan : "planid"
    participation }o--|| plan : "planid"
    participation }o--|| subject : "subjectid"
    participation }o--|| syllabus_rev : "adoptedrevid"
    plan_entry }o--|| plan_rev : "planrevid"
    plan_entry }o--|| participation : "participationid"
    plan_requisite }o--|| plan_rev : "planrevid"
    plan_requisite }o--|| participation : "participationid"
    plan_requisite }o--|| participation : "requiredid"
    contribution }o--|| participation : "participationid"
    contribution }o--|| syllabus_rev : "syllabusrevid"
    contribution }o--|| syllabus_item : "objectiveid"
    contribution }o--|| outcome_rev : "raprevid"
```

## Cartas descriptivas

```mermaid
erDiagram
    syllabus {
        int subjectid FK
        int currentrevid FK
        int copiedfromrevid FK
    }
    syllabus_rev {
        int syllabusid FK
        char letter
        int revnum
        char status
        char classification
        text reason
        text justification
        text methodology
        text specialconditions
        int nospecialcond
        int hourssync
        int hoursasync
        text evalhorizon
        int baserevid FK
        char contenthash
        int hashversion
        int lockversion
        int timeapproved
    }
    syllabus_item {
        int revid FK
        char kind
        char logicalkey
        int parentid FK
        int sortorder
        int essential
        char cognitivelevel
        char title
        text description
        int catalogitemid FK
        char url
    }
    syllabus_rel {
        int revid FK
        char kind
        int fromitemid FK
        int toitemid FK
        int outcomerevid FK
        char chapters
        char pages
        char parts
        text notes
    }
    syllabus }o--|| subject : "subjectid"
    syllabus }o--|| syllabus_rev : "currentrevid"
    syllabus }o--|| syllabus_rev : "copiedfromrevid"
    syllabus_rev }o--|| syllabus : "syllabusid"
    syllabus_rev }o--|| syllabus_rev : "baserevid"
    syllabus_item }o--|| syllabus_rev : "revid"
    syllabus_item }o--|| syllabus_item : "parentid"
    syllabus_item }o--|| catalog_item : "catalogitemid"
    syllabus_rel }o--|| syllabus_rev : "revid"
    syllabus_rel }o--|| syllabus_item : "fromitemid"
    syllabus_rel }o--|| syllabus_item : "toitemid"
    syllabus_rel }o--|| outcome_rev : "outcomerevid"
    update_alert {
        int syllabusrevid FK
        int unitid FK
        text reason
        int userid FK
        char capacity
    }
    update_alert }o--|| syllabus_rev : "syllabusrevid"
    update_alert }o--|| unit : "unitid"
```

## Insumos académicos

```mermaid
erDiagram
    delivery {
        int subjectid FK
        int syllabusrevid FK
        char scope
        char status
        int originid FK
        char contenthash
        int lockversion
    }
    delivery_topic {
        int deliveryid FK
        int topicid FK
        char status
        text guidingquestion
        text development
        text contextualization
        text example
        text application
        text absencejustif
        text suggestedres
        int textformat
        int lockversion
    }
    resource {
        int deliveryid FK
        char name
        int typeid FK
        char url
        char authorship
        char usecondition
        text intention
        text guidance
    }
    resource_topic {
        int resourceid FK
        int deliverytopicid FK
    }
    source_use {
        int deliverytopicid FK
        int sourceid FK
        int notpertinent
        text note
    }
    comment {
        char targettype
        int targetid
        int userid FK
        text content
        int private
    }
    delivery }o--|| subject : "subjectid"
    delivery }o--|| syllabus_rev : "syllabusrevid"
    delivery }o--|| delivery : "originid"
    delivery_topic }o--|| delivery : "deliveryid"
    delivery_topic }o--|| syllabus_item : "topicid"
    resource }o--|| delivery : "deliveryid"
    resource }o--|| catalog_item : "typeid"
    resource_topic }o--|| resource : "resourceid"
    resource_topic }o--|| delivery_topic : "deliverytopicid"
    source_use }o--|| delivery_topic : "deliverytopicid"
    source_use }o--|| syllabus_item : "sourceid"
```

## Equipo académico

```mermaid
erDiagram
    assignment {
        int userid FK
        char role
        int unitid FK
        int subjectid FK
        int deliveryid FK
        int principalid FK
        int timestart
        int timeend
        int timerevoked
        int revokedby FK
        text revokereason
        int createdby FK
    }
    assignment }o--|| unit : "unitid"
    assignment }o--|| subject : "subjectid"
    assignment }o--|| delivery : "deliveryid"
    assignment }o--|| assignment : "principalid"
```

## Aprobaciones

```mermaid
erDiagram
    decision {
        char targettype
        int targetid
        int unitid FK
        char action
        int actorid FK
        char capacity
        char contenthash
        text reason
        text warnings
        char classification
        int selfapproval
    }
    rubric_rating {
        int decisionid FK
        char criterion
        int rating
        text topics
    }
    decision }o--|| unit : "unitid"
    rubric_rating }o--|| decision : "decisionid"
```

## Solicitudes

```mermaid
erDiagram
    request {
        int unitid FK
        char interventiontype
        int grouped
        char status
        text description
        text population
        char duration
        text requirements
        int desireddate
        int timesent
        int timereceived
        int exceptionby FK
        text exceptionreason
        text exceptioncriteria
        int lockversion
    }
    request_item {
        int requestid FK
        int subjectid FK
        char code
        int syllabusrevid FK
        int deliveryid FK
        text scope
        int nonewinputs
        text nonewinputsjust
        text noncurrentreason
        text checklist
        char admissibility
        text admissreason
    }
    request_context {
        int requestitemid FK
        int participationid FK
        int usemodalityid FK
        int modalitywarning
        text justification
    }
    package {
        int requestitemid FK
        int version
        int schemaversion
        text snapshot
        char contenthash
        text reason
        int createdby FK
    }
    request }o--|| unit : "unitid"
    request_item }o--|| request : "requestid"
    request_item }o--|| subject : "subjectid"
    request_item }o--|| syllabus_rev : "syllabusrevid"
    request_item }o--|| delivery : "deliveryid"
    request_context }o--|| request_item : "requestitemid"
    request_context }o--|| participation : "participationid"
    request_context }o--|| catalog_item : "usemodalityid"
    package }o--|| request_item : "requestitemid"
```

## Seguimiento

```mermaid
erDiagram
    sim_state {
        int requestitemid FK
        char state
        int progress
        int queueposition
        int blocked
        text novelties
        int timeaccepted
        int timestarted
        int timecommitted
    }
    observation {
        int requestitemid FK
        char kind
        int userid FK
        char capacity
        text content
        char status
        text response
        int responderid FK
        int timeresponded
    }
    sim_state }o--|| request_item : "requestitemid"
    observation }o--|| request_item : "requestitemid"
```

## Transversal

```mermaid
erDiagram
    history {
        char entitytype
        int entityid
        int unitid FK
        char action
        int actorid FK
        char capacity
        char oldhash
        char newhash
        text details
    }
    reminder {
        char kind
        int itemid
        int userid FK
        int offsetdays
        int timesent
    }
    history }o--|| unit : "unitid"
```
