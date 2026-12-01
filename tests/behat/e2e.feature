@local @local_syllabus @local_syllabus_gen @cierre @e2e
Feature: Recorrido de punta a punta del MVP de Syllabus
  In order to trust the candidate 0.9 in the December pilot
  As the institution
  I need one subject to go from the catalogues to a finished (simulated) project of CREA without leaving Syllabus

  Background:
    # Fictitious data of the pilot (D-005): no name, code nor act is real.
    Given the Syllabus pilot catalogues are verified
    And the following "users" exist:
      | username    | firstname | lastname | email                   |
      | pilot_tomas | Tomás     | Vélez    | pilot_tomas@example.com |
      | pilot_sofia | Sofía     | Ríos     | pilot_sofia@example.com |
      | pilot_laura | Laura     | Gómez    | pilot_laura@example.com |
      | pilot_julian | Julián   | Mora     | pilot_julian@example.com |
      | pilot_rocio | Rocío     | Arango   | pilot_rocio@example.com |
    And the following "roles" exist:
      | shortname         | name                                    | archetype |
      | syllabustechadmin | Administrador técnico (ficticio)        |           |
      | syllabuscrea      | Recepción CREA y operador (ficticio)    |           |
    And the following "permission overrides" exist:
      | capability                      | permission | role              | contextlevel | reference |
      | local/syllabus:managecatalogs   | Allow      | syllabustechadmin | System       |           |
      | local/syllabus:receive          | Allow      | syllabuscrea      | System       |           |
      | local/syllabus:simulatetracking | Allow      | syllabuscrea      | System       |           |
      | local/syllabus:view             | Allow      | syllabuscrea      | System       |           |
    And the following "role assigns" exist:
      | user        | role              | contextlevel | reference |
      | pilot_tomas | syllabustechadmin | System       |           |
      | pilot_sofia | manager           | System       |           |
      | pilot_rocio | syllabuscrea      | System       |           |

  @hu_pro_01 @hu_pro_08 @hu_equ_01 @hu_pro_10 @hu_pla_01 @hu_pla_05 @hu_pla_03 @hu_pla_04 @hu_car_08 @hu_car_10 @hu_ins_01 @hu_ins_07 @hu_ins_09 @hu_sol_01 @hu_sol_08 @hu_sol_09 @hu_seg_01 @hu_seg_10
  Scenario: CA-PRO-08.1 CA-PRO-03.1 CA-PRO-10.1 CA-PLA-05.1 CA-PLA-03.1 CA-PLA-04.1 CA-CAR-10.1 CA-INS-09.5 CA-SOL-08.1 CA-SOL-09.1 CA-SEG-01.1 CA-SEG-11.3 From the catalogues to a finished simulated project of CREA
    # 1. Catalogues: the technical administrator loads a faculty and the curriculum manager verifies it.
    Given I log in as "pilot_tomas"
    And I visit "/local/syllabus/catalogs.php?type=academicunit"
    And I press "Add element"
    And I set the following fields to these values:
      | Code            | fce                                             |
      | Name            | Facultad de Ciencias Empresariales (ficticia)   |
      | Source document | Acuerdo ficticio 07 de 2026                     |
    And I press "Add"
    And I should see "Unverified" in the "fce" "table_row"
    And I log out
    And I log in as "pilot_sofia"
    And I visit "/local/syllabus/catalogs.php?type=academicunit"
    And I click on "Verify" "link" in the "fce" "table_row"
    And I press "Verify"
    And I should see "Verified" in the "fce" "table_row"
    # 2. Unit: the curriculum manager creates the programme with the verified faculty.
    And I visit "/local/syllabus/unit_edit.php?type=program"
    And I set the following fields to these values:
      | Official name              | Administración de Empresas (ficticio)         |
      | SNIES code                 | 000000                                        |
      | Academic unit              | Facultad de Ciencias Empresariales (ficticia) |
      | Type of academic programme | Profesional universitaria                     |
      | Campus                     | Medellín                                      |
      | offermodality[0]           | Presencial                                    |
      | offerplace[0]              | Medellín                                      |
    And I press "Create unit"
    And I should see "Unit created with code 101."
    # 3. Team: the curriculum manager assigns the academic lead.
    And I press "Academic team"
    And I press "Assign the academic lead"
    And I set the field "Find people" to "Gómez"
    And I press "Search"
    And I set the field "Person" to "Laura Gómez · pilot_laura@example.com"
    And I press "Assign"
    And I should see "Assignments created: 1."
    And I should see "Academic lead" in the "Laura Gómez" "table_row"
    And I log out
    # 4. Programme and RAP: the academic lead registers and approves RAP-01.
    And I log in as "pilot_laura"
    And I am on the Syllabus RAP tab of "101"
    And I press "Register RAP"
    And I set the following fields to these values:
      | RAP code                  | RAP-01                                     |
      | Statement                 | Formula proyectos ficticios.               |
      | Curricular document cited | Proyecto educativo del programa (ficticio) |
    And I press "Save changes"
    And I press "Approve RAP"
    And I press "Approve RAP"
    And I should see "RAP approved."
    # 5. Plan and subject: a subject with 48 h per credit and a plan approved with its act.
    And I am on the Syllabus subjects page of "101"
    And I press "New subject"
    And I set the following fields to these values:
      | Name                          | Gerencia de proyectos (ficticia) |
      | SUI code                      | psm033                           |
      | Course type                   | Regular (ficticio)               |
      | Credits                       | 3                                |
      | Hours of direct accompaniment | 48                               |
      | Hours of independent work     | 96                               |
    And I press "Save changes"
    And I should see "PSM 033" in the "10101" "table_row"
    And I am on the Syllabus plans page of "101"
    And I press "New study plan"
    And I set the following fields to these values:
      | Plan code                     | ADM-P1                      |
      | Name                          | Plan ADM-P1 (ficticio)      |
      | Act or institutional document | Acuerdo ficticio 12 de 2026 |
      | Structure                     | Semestres (ficticio)        |
      | Number of levels              | 10                          |
    And I press "Save changes"
    And I press "Add subject"
    And I set the following fields to these values:
      | Subject   | 10101 · Gerencia de proyectos (ficticia) |
      | Level     | 5                                        |
      | Character | Mandatory                                |
    And I press "Save changes"
    And I press "Submit for review"
    And I press "Submit for review"
    And I should see "Submitted for review."
    # CA-PLA-03.1 through the interface with the act is covered in approvals.feature (@javascript).
    And the pending Syllabus plan of "ADM-P1" is approved by "pilot_laura" with a fictitious act
    And I am on the Syllabus plan "ADM-P1"
    And I should see "1 · approved"
    # The curriculum manager verifies the approved plan against its act (HU-PLA-04).
    And I log out
    And I log in as "pilot_sofia"
    And I am on the Syllabus plan "ADM-P1"
    And I press "Verify institutionally"
    And I set the field "Institutional verification" to "Verified"
    And I press "Verify institutionally"
    And I should see "Changes saved"
    And I log out
    And I log in as "pilot_laura"
    # 6. Syllabus: created, completed, submitted and approved with its act.
    And I am on the Syllabus syllabus of "10101"
    And I press "Create syllabus from scratch"
    And the Syllabus syllabus of "10101" is complete for "pilot_laura"
    And I am on the Syllabus syllabus of "10101"
    And I press "Submit for review"
    And I press "Submit for review"
    And I should see "Pending approval"
    # CA-CAR-10.1 through the interface with the act is covered in syllabus_approval.feature (@javascript).
    And the pending Syllabus syllabus of "10101" is approved by "pilot_laura" with a fictitious act
    And I am on the Syllabus syllabus of "10101"
    And I should see "Current"
    And I should see "acta-ficticia.pdf"
    # 7. Inputs: the lead assigns the collaborator, starts the delivery and approves it with the rubric.
    And I visit "/local/syllabus/index.php"
    And I follow "Academic team · 101"
    And I press "Assign collaborators"
    And I set the field "Find people" to "Mora"
    And I press "Search"
    And I set the following fields to these values:
      | People          | Julián Mora                              |
      | Subjects        | 10101 · Gerencia de proyectos (ficticia) |
      | Academic inputs | 1                                        |
      | timeend[year]   | 2030                                     |
    And I press "Assign"
    And I should see "Assignments created: 1."
    And I am on the Syllabus inputs of "10101"
    And I press "Start a delivery"
    And I press "Start a delivery"
    And I should see "The delivery was started as a draft."
    And I log out
    And I log in as "pilot_julian"
    And I am on the Syllabus delivery of "10101"
    And I press "Edit the topic"
    And I set the following fields to these values:
      | Guiding question (required to mark it as developed)          | ¿Cómo se planea un proyecto? (ficticia) |
      | Disciplinary development (required to mark it as developed) | Desarrollo ficticio del tema.           |
      | Example                                                      | Ejemplo ficticio.                       |
    And I press "Save progress"
    And I press "Mark as developed"
    And I should see "1 of 1 topics developed (100 %)"
    And I press "Submit for review"
    And I press "Submit for review"
    And I should see "Submitted for review."
    And I log out
    And I log in as "pilot_laura"
    And I am on the Syllabus delivery of "10101"
    And I press "Approve"
    And I set the following fields to these values:
      | rubric_coverage  | Sufficient |
      | rubric_rigor     | Sufficient |
      | rubric_coherence | Sufficient |
      | rubric_intention | Sufficient |
      | rubric_grounding | Sufficient |
    And I press "Approve"
    And I should see "Approved."
    # 8. Request: complete checklist, sent to CREA with its academic package.
    And I am on the Syllabus requests of "10101"
    And I press "New request"
    And I set the following fields to these values:
      | Type of intervention          | Full virtualisation                       |
      | Description                   | Virtualizar el curso completo (ficticio). |
      | Scope and affected components | Todas las unidades (ficticio).            |
      | Duration                      | 16 semanas                                |
    And I press "Create draft"
    And I press "Edit the contexts of use"
    And I set the following fields to these values:
      | Include as context of use | 1          |
      | Context of use            | Presencial |
    And I press "Save changes"
    And I should see "7 of 7"
    And I press "Send to CREA"
    And I set the field "I confirm that the request is complete and I send it to CREA." to "1"
    And I press "Send to CREA"
    And I should see "Request sent. Version 1 of the academic package was generated."
    And I log out
    # 9. CREA reception admits it with every verification.
    And I log in as "pilot_rocio"
    And I visit the Syllabus request "10101A"
    And I press "Admit the request"
    And I set the following fields to these values:
      | Sufficiency verified               | 1 |
      | Scope verified                     | 1 |
      | Viability verified                 | 1 |
      | Special conditions verified        | 1 |
      | Capacity of CREA verified          | 1 |
      | Availability of materials verified | 1 |
    And I press "Admit the request"
    And I should see "Request admitted. Admission is not the start of production."
    And the Syllabus public API should serve the admitted request "10101A"
    # 10. Simulated tracking up to the delivery.
    And I visit the Syllabus project "10101A"
    And I press "Simulate the state"
    And I set the following fields to these values:
      | State    | Mediation |
      | Progress | 40        |
    And I press "Simulate the state"
    And I should see "Simulated state recorded."
    And I press "Simulate the state"
    And I set the following fields to these values:
      | State    | Delivered |
      | Progress | 100       |
    And I press "Simulate the state"
    And I should see "Mediation → Delivered"
    And I log out
    When I log in as "pilot_laura"
    And I am on the Syllabus tracking page of "101"
    Then I should see "Delivery (simulated) · no academic acceptance" in the "10101" "table_row"
    And I should see "Simulated" in the "10101" "table_row"
    And I am on the Syllabus plan "ADM-P1"
    And I should see "Current syllabus" in the "10101" "table_row"
    And I should see "Simulated" in the "10101" "table_row"
