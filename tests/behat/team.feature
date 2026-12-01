@local @local_syllabus @local_syllabus_equ
Feature: Academic team of a unit
  In order to delegate the curricular work without giving away the approval
  As a curriculum manager and as an academic lead
  I need to assign the team with dates, and each member needs to see only what the assignment allows

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists

  @hu_equ_02 @hu_equ_12
  Scenario: CA-EQU-02.1 CA-EQU-02.2 The curriculum manager assigns a supervisor of 101 with no final date
    Given I log in as "pilot_sofia"
    And I visit "/local/syllabus/units.php"
    And I follow "Administración de Empresas"
    And I press "Academic team"
    When I press "Assign academic supervisors"
    And I set the field "Find people" to "Díaz"
    And I press "Search"
    And I set the field "People" to "Marta Díaz · pilot_marta@example.com"
    And I press "Assign"
    Then I should see "Assignments created: 1."
    And I should see "Academic supervisor" in the "Marta Díaz" "table_row"
    And I should see "No final date" in the "Marta Díaz" "table_row"
    And I should see "Active" in the "Marta Díaz" "table_row"

  @hu_equ_04 @hu_equ_12
  Scenario: CA-EQU-12.1 CA-EQU-04.1 The academic lead opens the team from the home page and assigns a collaborator with dates
    Given I log in as "pilot_laura"
    And I visit "/local/syllabus/index.php"
    When I follow "Academic team · 101"
    Then I should see "Laura Gómez"
    And I press "Assign collaborators"
    And I set the field "Find people" to "Peña"
    And I press "Search"
    And I should not see "pilot_carlos@example.com"
    And I set the following fields to these values:
      | People          | Carlos Peña                            |
      | Subjects        | 10106 · Gestión de proyectos           |
      | Syllabi         | 1                                      |
      | timeend[year]   | 2030                                   |
    And I press "Assign"
    And I should see "Assignments created: 1."
    And I should see "Syllabus collaborator" in the "Carlos Peña" "table_row"
    And I should see "10106 Gestión de proyectos" in the "Carlos Peña" "table_row"
    And I should see "Active" in the "Carlos Peña" "table_row"

  @hu_equ_04
  Scenario: CA-EQU-04.9 A collaborator always has a valid final date
    Given I log in as "pilot_laura"
    And I visit "/local/syllabus/index.php"
    And I follow "Academic team · 101"
    And I press "Assign collaborators"
    And I set the field "Find people" to "Peña"
    And I press "Search"
    And I set the following fields to these values:
      | People          | Carlos Peña                            |
      | Subjects        | 10106 · Gestión de proyectos           |
      | Academic inputs | 1                                      |
      | timeend[year]   | 2020                                   |
    When I press "Assign"
    Then I should see "The final date cannot be earlier than the first date."
    And I should not see "Assignments created"

  @hu_equ_03 @hu_equ_12
  Scenario: CA-EQU-12.4 The supervisor reads the unit without the academic team nor actions
    Given I log in as "pilot_marta"
    And I visit "/local/syllabus/units.php"
    When I follow "Ciencias Básicas"
    Then I should see "104 · Ciencias Básicas"
    And "Academic team" "button" should not exist
    And "Edit" "button" should not exist
    And I visit "/local/syllabus/index.php"
    And I should not see "Academic team"

  @hu_equ_07 @hu_equ_10
  Scenario: CA-EQU-07.1 CA-EQU-10.1 The curriculum manager revokes the lead of 101 and the team sees the unit without lead
    Given the following Syllabus assignments exist:
      | user         | role       | unit | subject | start | end |
      | pilot_marta  | supervisor | 101  |         | -10   |     |
    And I log in as "pilot_sofia"
    And I visit "/local/syllabus/units.php"
    And I follow "Administración de Empresas"
    And I press "Academic team"
    When I click on "Revoke" "link" in the "Laura Gómez" "table_row"
    And I set the field "Reason for the revocation" to "Cambio de responsable (ficticio)"
    And I press "Revoke"
    Then I should see "The assignment was revoked."
    And I should see "Revoked" in the "Laura Gómez" "table_row"
    And I should see "The unit 101 Administración de Empresas has no academic lead now."
    And I log out
    And I log in as "pilot_marta"
    And I visit "/local/syllabus/index.php"
    And I should see "The unit 101 Administración de Empresas has no academic lead now."

  @hu_equ_06 @hu_equ_12
  Scenario: CA-EQU-06.3 Closing test of S3: a collaborator whose assignment expired sees it in My work
    Given the following Syllabus assignments exist:
      | user         | role           | unit | subject | start | end |
      | pilot_carlos | syllabuscollab | 101  | 10106   | -30   | -1  |
      | pilot_carlos | inputcollab    | 104  | 10402   | 0     | 20  |
    And I log in as "pilot_carlos"
    And I visit "/local/syllabus/index.php"
    And I should not see "Programmes and departments"
    And I should not see "Academic team"
    When I follow "My work"
    Then I should see "Expired" in the "10106 Gestión de proyectos" "table_row"
    And I should see "Active" in the "10402 Estadística" "table_row"
    And I should see "Scheduled" in the "10401 Matemáticas básicas" "table_row"
