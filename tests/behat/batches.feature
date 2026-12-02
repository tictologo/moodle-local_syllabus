@local @local_syllabus @local_syllabus_s17 @s17
Feature: Trays and batches: grouped approval, grouped request, supervisors of several units and the inbox of requests
  In order to decide and request several records without repeating each operation
  As an academic lead, the curriculum manager or CREA reception
  I need grouped operations that keep one decision, one list and one package per record

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10401" is complete for "pilot_andres"
    And the Syllabus syllabus of "10401" is current
    And the Syllabus syllabus of "10402" is complete for "pilot_andres"
    And the Syllabus syllabus of "10402" is current
    And the following Syllabus assignments exist:
      | user         | role        | unit | subject | start | end |
      | pilot_julian | inputcollab | 104  | 10401   | -10   | 30  |
      | pilot_julian | inputcollab | 104  | 10402   | -10   | 30  |
    And the Syllabus plan "PADM" of "101" takes "10401"
    And the Syllabus plan "PADM" also takes "10402" at level 2

  @hu_apr_08 @cierre
  Scenario: CA-APR-08.1 CA-APR-08.2 CA-APR-08.7 AG-31.3 Two deliveries found with the filters are approved in one confirmed operation
    Given the Syllabus delivery of "10401" started by "pilot_andres" is submitted by "pilot_julian"
    And the Syllabus delivery of "10402" started by "pilot_andres" is submitted by "pilot_julian"
    And I log in as "pilot_andres"
    And I open the Syllabus approvals inbox
    # Filters of the inbox, in the server (AG-31.3): by text and by type.
    And I set the field "Search" to "Estadística"
    And I press "Filter"
    And I should see "10402A r1"
    And I should not see "10401A r1"
    And I set the field "Search" to ""
    And I set the field "Type" to "Inputs delivery"
    And I press "Filter"
    And I set the field "Select 10401A r1 · Matemáticas básicas · Full for the grouped approval" to "1"
    And I set the field "Select 10402A r1 · Estadística · Full for the grouped approval" to "1"
    When I press "Review selection to approve"
    Then I should see "Records that will be approved"
    And I should see "10401A r1"
    And I should see "10402A r1"
    And I should see "Each inputs delivery is approved with the five criteria of the sufficiency rubric rated sufficient"
    And I press "Approve the listed records"
    And I should see "Approved: 2. Left out: 0."
    And I open the Syllabus approvals inbox
    And I should not see "10401A r1"
    And I should not see "10402A r1"

  @hu_sol_05 @cierre
  Scenario: CA-SOL-05.1 CA-SOL-05.3 The lead of 104 groups two subjects; the request waits for every list and subjects come and go
    Given I log in as "pilot_andres"
    And I am on the Syllabus requests of the unit "104"
    When I press "New grouped request"
    And I set the following fields to these values:
      | Subjects             | 10401 · Matemáticas básicas, 10402 · Estadística |
      | Type of intervention | Technical or communicative improvement           |
      | Description          | Ajuste técnico conjunto (ficticio).              |
      | Duration             | 16 semanas                                       |
    And I press "Create draft"
    Then I should see "Request saved."
    And I should see "Grouped request: 10401A, 10402A"
    And the "Send to CREA" "button" should be disabled
    And I should see "The request is sent when the checklist of every subject is complete"
    And I press "Remove"
    And I should see "Subject removed from the request."
    And I should see "Grouped request: 10402A"
    And I set the field "Add subject" to "10401 · Matemáticas básicas"
    And I press "Add"
    And I should see "Subject added to the request."
    And I should see "Grouped request: 10402A, 10401A"
    And I am on the Syllabus requests of the unit "104"
    And I should see "Grouped" in the "10402A, 10401A" "table_row"

  @hu_sol_05
  Scenario: CA-SOL-05.1 Without two subjects with a current syllabus the unit has nothing to group and no form (AG-52)
    Given I log in as "pilot_laura"
    And I am on the Syllabus requests of the unit "101"
    When I press "New grouped request"
    Then I should see "The unit has fewer than two subjects with a current syllabus"
    And "Create draft" "button" should not exist
    And I press "Back"
    And "New grouped request" "button" should exist

  @hu_pro_13 @cierre
  Scenario: CA-PRO-13.1 CA-PRO-13.3 CA-PRO-13.4 The curriculum manager assigns one supervisor to two units; a duplicate is left out; a lead cannot
    Given I log in as "pilot_sofia"
    And I visit "/local/syllabus/units.php"
    When I press "Assign a supervisor to several units"
    And I set the field "Find people" to "Díaz"
    And I press "Search"
    And I set the field "Person" to "Marta Díaz · pilot_marta@example.com"
    And I set the field "Units" to "101 · Administración de Empresas, 104 · Ciencias Básicas"
    And I press "Assign"
    # Marta already supervises 104 in the pilot: that unit is left out with its reason and 101 is assigned.
    Then I should see "Assignments created: 1."
    And I should see "104 was left out: the person already supervises it in those dates."
    And I log out
    And I log in as "pilot_laura"
    And the Syllabus page "supervisors.php" should be denied

  @hu_sol_09
  Scenario: AG-45 D-095 The curriculum manager reads the inbox of sent requests without acting on them
    Given the Syllabus request of "10401" is sent
    And I log in as "pilot_sofia"
    And I visit "/local/syllabus/requests.php"
    Then I should see "Requests to CREA"
    And I should see "10401A"
    And I follow "Open the request 10401A"
    And I should see "Sent"
    And I should not see "Admit"
    And I should not see "Edit the request"
