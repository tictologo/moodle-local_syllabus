@local @local_syllabus @local_syllabus_gen @navegacion
Feature: Entry to Syllabus by scope
  In order to work without crossing screens that are not mine
  As a user of Syllabus
  I need to see only the units and modules of my current assignments

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists

  @hu_gen_11 @hu_pro_12
  Scenario: CA-GEN-11.1 CA-GEN-11.2 CA-PRO-12.2 The academic lead only of 101 works in its context
    Given I log in as "pilot_laura"
    When I visit "/local/syllabus/index.php"
    Then I should see "101 · Administración de Empresas"
    And I should see "Academic team · 101"
    And I should see "Approvals"
    And I should see "Curricular referents"
    And I should see "Study plans"
    And I should not see "Programmes and departments"
    And I should not see "Ciencias Básicas"

  @hu_pro_12
  Scenario: CA-PRO-12.3 The academic lead only of the department 104 sees Common subjects
    Given I log in as "pilot_andres"
    When I visit "/local/syllabus/index.php"
    Then I should see "104 · Ciencias Básicas"
    And I should see "Common subjects"
    And I should not see "Study plans"
    And I should not see "Curricular referents"

  @hu_pro_12
  Scenario: CA-PRO-12.4 A supervisor of two units sees Programmes without actions
    Given the following Syllabus assignments exist:
      | user        | role       | unit | start | end |
      | pilot_marta | supervisor | 101  | 0     |     |
    And I log in as "pilot_marta"
    When I visit "/local/syllabus/index.php"
    And I follow "Programmes and departments"
    Then I should see "Administración de Empresas"
    And I should see "Ciencias Básicas"
    And I should not see "New academic programme"

  @hu_pro_12 @hu_equ_12
  Scenario: CA-PRO-12.5 CA-EQU-12.2 CA-EQU-12.3 Collaborators see only the modules of their assignments
    Given the following Syllabus assignments exist:
      | user         | role           | unit | subject | start | end |
      | pilot_carlos | syllabuscollab | 104  | 10402   | 0     | 20  |
      | pilot_julian | inputcollab    | 104  | 10402   | 0     | 20  |
    And I log in as "pilot_carlos"
    And I visit "/local/syllabus/index.php"
    And I should see "Syllabi"
    And I should not see "Academic inputs"
    And I should not see "Tracking"
    And I visit "/local/syllabus/units.php"
    And I should see "There are no units you can see yet."
    And I log out
    And I log in as "pilot_julian"
    When I visit "/local/syllabus/index.php"
    Then I should see "Academic inputs"
    And I should see "Syllabi"
    And I should not see "Academic team"
    And I should not see "Programmes and departments"
    And I should not see "Tracking"

  @hu_gen_11
  Scenario: CA-GEN-11.3 A user without a current assignment sees that they have no units
    Given the following "users" exist:
      | username | firstname | lastname | email              |
      | nadie    | Nadie     | Ficticio | nadie@example.com  |
    And I log in as "nadie"
    When I visit "/local/syllabus/index.php"
    Then I should see "You have no units assigned."
    And I should not see "Administración de Empresas"

  @hu_pro_10 @hu_gen_11
  Scenario: Closing test of S4: each role sees only its own, and the academic lead approves a RAP
    Given the following Syllabus assignments exist:
      | user         | role           | unit | subject | start | end |
      | pilot_carlos | syllabuscollab | 104  | 10402   | 0     | 20  |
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
    And I log out
    And I log in as "pilot_marta"
    And I visit "/local/syllabus/index.php"
    And I should see "104 · Ciencias Básicas"
    And I should not see "Administración de Empresas"
    And I should not see "Academic team"
    And I log out
    And I log in as "pilot_carlos"
    When I visit "/local/syllabus/index.php"
    Then I should see "Syllabi"
    And I should not see "Administración de Empresas"
    And I should not see "Programmes and departments"
    And I should not see "Academic team"
