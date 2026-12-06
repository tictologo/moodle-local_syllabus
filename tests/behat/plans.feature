@local @local_syllabus @local_syllabus_pla @pla
Feature: Study plans and subjects of a programme
  In order to organise the subjects of the programme on an institutional basis
  As the academic lead of a programme
  I need to create subjects with 48 hours per credit and register plans with own and common subjects

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists

  @hu_pla_05 @hu_pla_06 @cierre
  Scenario: CA-PLA-05.1 CA-PLA-06.1 CA-PLA-06.3 A subject of 3 credits with 140 hours shows the inconsistency and with 144 it passes
    Given I log in as "pilot_laura"
    And I am on the Syllabus subjects page of "101"
    When I press "New course"
    And I set the following fields to these values:
      | Name                           | Gerencia de proyectos (ficticia) |
      | SUI code                       | psm033                           |
      | Course type                    | Regular (ficticio)               |
      | Credits                        | 3                                |
      | Hours of direct accompaniment  | 48                               |
      | Hours of independent work      | 92                               |
    And I press "Save changes"
    Then I should see "3 credits require 144 hours and 140 are registered"
    And I should see "48 h per credit not met" in the "10107" "table_row"
    And I should see "PSM 033" in the "10107" "table_row"
    And I click on "Edit" "link" in the "10107" "table_row"
    And I set the field "Hours of independent work" to "96"
    And I press "Save changes"
    And I should not see "48 h per credit not met"

  @hu_pla_01 @hu_pla_07 @hu_pla_09
  Scenario: CA-PLA-01.1 CA-PLA-07.1 CA-PLA-09.1 The academic lead registers a plan with an own and a common subject
    Given I log in as "pilot_laura"
    And I am on the Syllabus plans page of "101"
    When I press "New study plan"
    And I set the following fields to these values:
      | Plan code                       | ADM-P2                           |
      | Name                            | Plan ADM-P2 (ficticio)           |
      | Act or institutional document   | Acuerdo ficticio 12 de 2026      |
      | Structure                       | Semestres (ficticio)             |
      | Number of levels                | 10                               |
    And I press "Save changes"
    Then I should see "ADM-P2 · Plan ADM-P2 (ficticio)"
    And I should see "Draft"
    And I press "Add course"
    And I set the following fields to these values:
      | Course    | 10106 · Gestión de proyectos |
      | Level     | 5                            |
      | Character | Mandatory                    |
    And I press "Save changes"
    And I press "Add course"
    And I set the following fields to these values:
      | Course    | 10401 · Matemáticas básicas · common |
      | Level     | 1                                    |
      | Character | Mandatory                            |
    And I press "Save changes"
    And I should see "Mandatory" in the "10106" "table_row"
    And I should see "common · 104" in the "10401" "table_row"
    And I click on "Articulation matrix" "link"
    And I should see "There are no confirmed contributions yet."
    And I click on "Curriculum and courses" "link"
    And I click on "Edit" "link" in the "10106" "table_row"
    And I set the field "Character" to "Elective"
    And I press "Save changes"
    And I should see "Elective" in the "10106" "table_row"

  @hu_pla_01 @hu_pla_16 @security
  Scenario: CA-PLA-01.5 CA-PLA-01.4 A supervisor reads the plan without actions and a department offers no plans
    Given the following Syllabus assignments exist:
      | user          | role       | unit | start      | end        |
      | pilot_marta   | supervisor | 101  | -30        | 300        |
    And I log in as "pilot_laura"
    And I am on the Syllabus plans page of "101"
    And I press "New study plan"
    And I set the following fields to these values:
      | Plan code                       | ADM-P1                           |
      | Name                            | Plan ADM-P1 (ficticio)           |
      | Act or institutional document   | Acuerdo ficticio 3 de 2020       |
      | Structure                       | Semestres (ficticio)             |
      | Number of levels                | 10                               |
    And I press "Save changes"
    And I log out
    When I log in as "pilot_marta"
    And I am on the Syllabus plans page of "101"
    And I follow "ADM-P1"
    Then I should see "ADM-P1 · Plan ADM-P1 (ficticio)"
    And "Add course" "button" should not exist
    And "Edit" "button" should not exist
    And I am on the Syllabus unit page of "104"
    And "Study plans" "button" should not exist

  @hu_pla_15
  Scenario: CA-PLA-15.1 A subject with an approved syllabus is only archived, with a reason
    Given I log in as "pilot_andres"
    And I am on the Syllabus subjects page of "104"
    When I click on "Delete" "link" in the "10401" "table_row"
    Then I should see "It cannot be deleted: archive it."
    And I press "Archive"
    And I set the field "Reason" to "Reforma curricular ficticia"
    And I press "Archive"
    And I should see "10401 archived."
    And I should see "Archived" in the "10401" "table_row"

  @hu_pla_16 @security
  Scenario: CA-PLA-16.5 Without an academic lead the plan shows the vacancy alert
    Given I log in as "pilot_laura"
    And I am on the Syllabus plans page of "101"
    And I press "New study plan"
    And I set the following fields to these values:
      | Plan code                       | ADM-P3                           |
      | Name                            | Plan ADM-P3 (ficticio)           |
      | Act or institutional document   | Acuerdo ficticio 14 de 2026      |
      | Structure                       | Semestres (ficticio)             |
      | Number of levels                | 10                               |
    And I press "Save changes"
    And I log out
    And the Syllabus assignments of "pilot_laura" in "101" ended yesterday
    When I log in as "pilot_sofia"
    And I am on the Syllabus plans page of "101"
    And I follow "ADM-P3"
    Then I should see "has no academic lead now"
    And "Add course" "button" should not exist
