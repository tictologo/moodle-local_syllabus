@local @local_syllabus @local_syllabus_car @car
Feature: Edition of the syllabus in its twelve sections
  In order to prepare the syllabus of a subject for its approval
  As the syllabus collaborator of the subject
  I need to fill in its sections, link its components and see the structural validation

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the following Syllabus assignments exist:
      | user         | role           | unit | subject | start | end |
      | pilot_carlos | syllabuscollab | 101  | 10106   | -1    | 20  |

  @javascript @hu_car_01 @hu_car_02 @hu_car_03 @hu_car_04 @hu_car_05 @hu_car_06 @hu_car_17 @hu_eva_01 @hu_eva_03 @cierre
  Scenario: CA-CAR-01.2 CA-CAR-03.1 CA-CAR-05.1 CA-CAR-06.1 CA-EVA-01.1 CA-EVA-03.1 The collaborator fills in the syllabus of 10106 and the validation is clean
    Given I log in as "pilot_carlos"
    When I am on the Syllabus syllabus of "10106"
    Then I should see "10106A r1 · Gestión de proyectos"
    And I should see "Draft"
    And I should see "Taken from the identity of the subject"
    # 2. Justification.
    And I follow "2. Justification"
    And I press "Edit section"
    And I set the field "Justification" to "Justificación ficticia de la asignatura."
    And I press "Save changes"
    And I should see "Justificación ficticia de la asignatura."
    # 3. Objectives.
    And I follow "3. Objectives"
    And I should see "No objectives yet."
    And I press "Add objective"
    And I set the following fields to these values:
      | Objective       | Planear proyectos ficticios |
      | Type            | Essential                   |
      | Cognitive level | Apply                       |
    And I press "Save changes"
    And I should see "Planear proyectos ficticios"
    # 4. Competences.
    And I follow "4. Competences"
    And I press "Add competence"
    And I set the following fields to these values:
      | Competence | Trabajo en equipo (ficticio)    |
      | Typology   | Competencia genérica (ficticia) |
    And I press "Save changes"
    And I should see "Trabajo en equipo (ficticio)"
    # 6. Thematic structure.
    And I follow "6. Thematic structure"
    And I press "Add topic"
    And I set the following fields to these values:
      | Topic      | Ciclo de vida del proyecto (ficticio) |
      | Objectives | Planear proyectos ficticios           |
    And I press "Save changes"
    And I should see "Ciclo de vida del proyecto (ficticio)"
    # 7. Methodology and special conditions.
    And I follow "7. Methodology and special conditions"
    And I press "Edit section"
    And I set the following fields to these values:
      | Methodology                              | Aprendizaje basado en proyectos (ficticio). |
      | The subject has no special conditions    | 1                                           |
    And I press "Save changes"
    And I should see "Aprendizaje basado en proyectos (ficticio)."
    # 8. Evaluation.
    And I follow "8. Evaluation"
    And I press "Edit section"
    And I set the field "Methodological horizon of evaluation" to "Evaluación formativa y sumativa (ficticio)."
    And I press "Save changes"
    And I press "Add strategy"
    And I set the following fields to these values:
      | Evaluation strategy | Estudio de caso (ficticio)  |
      | Objectives          | Planear proyectos ficticios |
    And I press "Save changes"
    And I should see "Estudio de caso (ficticio)"
    # 9. Bibliography.
    And I follow "9. Bibliography"
    And I press "Add reference"
    And I set the following fields to these values:
      | Reference      | Autor ficticio. Gestión de proyectos. Editorial ficticia, 2026. |
      | Classification | Basic                                                            |
    And I press "Save changes"
    And I follow "Associate with a topic"
    And I set the following fields to these values:
      | Topic    | Ciclo de vida del proyecto (ficticio) |
      | Chapters | 1-3                                   |
    And I press "Save changes"
    And I should see "Autor ficticio. Gestión de proyectos."
    # 10. Summary and alignment: nothing blocks the submission.
    And I follow "10. Summary and alignment"
    And I should see "No blocking errors, warnings or recommendations."
    # 11. History and 12. Consolidated view.
    And I follow "11. History and approval"
    And I should see "Carlos Peña" in the "region-main" "region"
    And I follow "12. Consolidated view"
    And I should see "Justificación ficticia de la asignatura."
    And I should see "Planear proyectos ficticios"
    And I should see "Estudio de caso (ficticio)"

  @javascript @hu_car_06 @hu_eva_01
  Scenario: CA-CAR-06.4 CA-EVA-01.4 A component that supports another one cannot be deleted
    Given I log in as "pilot_carlos"
    And I am on the Syllabus syllabus of "10106"
    And I follow "3. Objectives"
    And I press "Add objective"
    And I set the following fields to these values:
      | Objective | Planear proyectos ficticios |
      | Type      | Essential                   |
    And I press "Save changes"
    And I follow "10. Summary and alignment"
    And I should see "Objective without cognitive level: «Planear proyectos ficticios»."
    And I should see "The justification is missing."
    And I follow "6. Thematic structure"
    And I press "Add topic"
    And I set the following fields to these values:
      | Topic      | Ciclo de vida del proyecto (ficticio) |
      | Objectives | Planear proyectos ficticios           |
    And I press "Save changes"
    And I follow "3. Objectives"
    When I click on "Delete" "link" in the "Planear proyectos ficticios" "table_row"
    And I press "Continue"
    Then I should see "It has active relations; withdraw or reassign them first"
    And I should see "Planear proyectos ficticios"

  @hu_car_16
  Scenario: CA-CAR-16.1 The curriculum manager reads the working revision but does not edit it
    Given I log in as "pilot_sofia"
    And I am on the Syllabus subjects page of "101"
    When I click on "Syllabus" "link" in the "10106" "table_row"
    Then I should see "10106A r1 · Gestión de proyectos"
    And I should see "You can read this working revision but not edit it."
    And I follow "2. Justification"
    And "Edit section" "button" should not exist
