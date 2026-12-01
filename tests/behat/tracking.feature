@local @local_syllabus @local_syllabus_seg @seg
Feature: Tracking of the projects of virtualisation, simulated in the pilot
  In order to know where each subject of the unit is without taking a made-up progress for a real one
  As an academic lead
  I need every state labelled as simulated, «Not available» when the provider reports nothing, and no action over it

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10401" is current
    And the Syllabus syllabus of "10106" is current
    And the Syllabus plan "PADM" of "101" takes "10401"
    And the Syllabus request of "10401" is admitted for the plan "PADM"
    And the Syllabus simulated state of "10401A" is "mediation" at 40 percent

  @hu_seg_01 @hu_seg_03 @hu_seg_11 @cierre
  Scenario: CA-SEG-01.1 CA-SEG-03.1 CA-SEG-03.2 CA-SEG-11.3 Each state carries Simulated; without a provider, Not available
    Given I log in as "pilot_andres"
    When I am on the Syllabus tracking page of "104"
    Then I should see "Subjects of the unit"
    And I should see "In process" in the "10401" "table_row"
    And I should see "Mediation" in the "10401" "table_row"
    And I should see "40 %" in the "10401" "table_row"
    And I should see "Simulated" in the "10401" "table_row"
    And I should see "No project" in the "10402" "table_row"
    And I should not see "Not available" in the "10402" "table_row"
    And I should see "«Delivered» is not an academic acceptance and does not open the course."
    # The provider answers nothing: no earlier state is shown as current.
    And the following config values are set as admin:
      | simulatedtracking | 0 | local_syllabus |
    And I reload the page
    And I should see "Not available" in the "10401" "table_row"
    And I should not see "40 %"
    And I should not see "Mediation"
    And I click on "Open the project of 10401" "link"
    And I should see "Not available"
    And I should not see "40 %"

  @hu_seg_01 @hu_seg_11
  Scenario: CA-SEG-11.3 A delivered project is labelled as simulated and without academic acceptance
    Given the Syllabus simulated state of "10401A" is "delivered" at 100 percent
    And I log in as "pilot_andres"
    When I am on the Syllabus tracking page of "104"
    Then I should see "Delivery (simulated) · no academic acceptance" in the "10401" "table_row"
    And I should see "Simulated" in the "10401" "table_row"
    And I should not see "Accept" in the "#page-content" "css_element"

  @hu_seg_01
  Scenario: CA-SEG-01.5 CA-SEG-01.6 Another unit, a supervisor of the other unit and a collaborator are denied
    Given the Syllabus request of "10106" is admitted
    And the following Syllabus assignments exist:
      | user         | role        | unit | subject | start | end |
      | pilot_julian | inputcollab | 104  | 10401   | -10   | 30  |
    When I log in as "pilot_marta"
    And I am on the Syllabus tracking page of "104"
    Then I should see "Subjects of the unit"
    And I should not see "10106"
    And the Syllabus address of the project "10106A" should be denied
    And the Syllabus address of the project "10401A" should not be denied
    And I log out
    And I log in as "pilot_julian"
    And the Syllabus address of the tracking of "104" should be denied
    And the Syllabus address of the project "10401A" should be denied

  @hu_seg_04
  Scenario: CA-SEG-04.1 CA-SEG-04.3 CA-SEG-04.4 The programme that takes a common subject reads only state, percentage and block
    Given the Syllabus syllabus of "10402" is current
    And the Syllabus request of "10402" is admitted
    And the Syllabus simulated state of "10402A" is "started" at 10 percent
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    And I press "Record an observation"
    And I set the field "Observation" to "Observación interna de la unidad (ficticia)."
    And I press "Record an observation"
    And I log out
    When I log in as "pilot_laura"
    And I am on the Syllabus tracking page of "101"
    Then I should see "Common subjects"
    And I should see "In process" in the "10401" "table_row"
    And I should see "40 %" in the "10401" "table_row"
    And I should see "Simulated" in the "10401" "table_row"
    And I should not see "10402"
    And I click on "Open the project of 10401" "link"
    And I should see "You read this common subject as a receiving programme"
    And I should see "Mediation"
    And I should not see "Observations of tracking"
    And I should not see "Observación interna de la unidad (ficticia)."
    And I should not see "Academic package"
    And I should not see "Record an observation"
    And the Syllabus address of the project "10402A" as the programme "101" should be denied
    And the Syllabus address of the project "10401A" should be denied

  @hu_seg_06
  Scenario: CA-SEG-06.1 CA-SEG-06.2 CA-SEG-06.3 CA-SEG-06.7 The lead records an observation and CREA attends it, without changing its text
    Given the following "users" exist:
      | username    | firstname | lastname |
      | pilot_rocio | Rocío     | Arango   |
    And the following "roles" exist:
      | shortname     | name                          | archetype |
      | syllabuscrea  | Operador y CREA (ficticio)    |           |
    And the following "permission overrides" exist:
      | capability                         | permission | role         | contextlevel | reference |
      | local/syllabus:receive             | Allow      | syllabuscrea | System       |           |
      | local/syllabus:simulatetracking    | Allow      | syllabuscrea | System       |           |
      | local/syllabus:view                | Allow      | syllabuscrea | System       |           |
    And the following "role assigns" exist:
      | user        | role         | contextlevel | reference |
      | pilot_rocio | syllabuscrea | System       |           |
    And I log in as "pilot_marta"
    And I visit the Syllabus project "10401A"
    And I should not see "Record an observation"
    And I log out
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    When I press "Record an observation"
    And I set the field "Observation" to "Pedimos ajustar el módulo 2 (ficticio)."
    And I press "Record an observation"
    Then I should see "Observation recorded."
    And I should see "Pedimos ajustar el módulo 2 (ficticio)."
    And I should see "Open" in the ".sy-observaciones" "css_element"
    And I log out
    And I log in as "pilot_rocio"
    And I visit the Syllabus project "10401A"
    And I follow "Record the response of CREA"
    And I set the field "Response of CREA" to "Ajuste hecho en el módulo 2 (ficticio)."
    And I press "Record the response of CREA"
    And I should see "Response recorded. The observation is attended."
    And I log out
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    And I should see "Attended" in the ".sy-observaciones" "css_element"
    And I should see "Pedimos ajustar el módulo 2 (ficticio)."
    And I should see "Ajuste hecho en el módulo 2 (ficticio)."
    And I should not see "Closed"

  @hu_seg_07
  Scenario: CA-SEG-07.1 CA-SEG-07.2 CA-SEG-07.3 A blocking novelty is a mark on the stage, visible to the receiver without detail, and cannot be lifted by hand
    Given the Syllabus simulated provider blocks "10401A" because "Cambio en Funciones lineales (ficticio)"
    When I log in as "pilot_andres"
    And I am on the Syllabus tracking page of "104"
    Then I should see "In process" in the "10401" "table_row"
    And I should see "Blocked by academic novelty (simulated)" in the "10401" "table_row"
    And I click on "Open the project of 10401" "link"
    And I should see "Cambio en Funciones lineales (ficticio)"
    And I should see "Responsable ficticio"
    And I should see "it cannot be lifted by hand from Syllabus"
    And I should not see "Resolve"
    And I log out
    And I log in as "pilot_laura"
    And I am on the Syllabus tracking page of "101"
    And I should see "Blocked by academic novelty (simulated)" in the "10401" "table_row"
    And I click on "Open the project of 10401" "link"
    And I should see "Blocked by academic novelty (simulated)"
    And I should not see "Cambio en Funciones lineales (ficticio)"

  @hu_seg_08 @hu_seg_07
  Scenario: CA-SEG-08.5 CA-SEG-07.4 The simulated provider adopts the new revision on behalf of Virtualización and the block is resolved
    Given the Syllabus package of "10401A" is fixed
    And the Syllabus simulated provider blocks "10401A" because "Cambio en Funciones lineales (ficticio)"
    And the Syllabus syllabus of "10401" has the current revision "B" r1
    And the following "users" exist:
      | username    | firstname | lastname |
      | pilot_rocio | Rocío     | Arango   |
    And the following "roles" exist:
      | shortname     | name                          | archetype |
      | syllabuscrea  | Operador y CREA (ficticio)    |           |
    And the following "permission overrides" exist:
      | capability                         | permission | role         | contextlevel | reference |
      | local/syllabus:receive             | Allow      | syllabuscrea | System       |           |
      | local/syllabus:simulatetracking    | Allow      | syllabuscrea | System       |           |
      | local/syllabus:view                | Allow      | syllabuscrea | System       |           |
      | local/syllabus:adoptpackage        | Allow      | syllabuscrea | System       |           |
    And the following "role assigns" exist:
      | user        | role         | contextlevel | reference |
      | pilot_rocio | syllabuscrea | System       |           |
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    And I should not see "Register the adoption (simulated)"
    And I log out
    And I log in as "pilot_rocio"
    And I visit the Syllabus project "10401A"
    When I press "Register the adoption (simulated)"
    And I set the following fields to these values:
      | Approved revision to adopt | 10401B r1                                         |
      | Reason                     | Adopta la revisión B por la novedad (ficticio). |
    And I press "Register the adoption (simulated)"
    Then I should see "Adoption registered (simulated): version 2 of the package."
    And I log out
    And I log in as "pilot_andres"
    And I am on the Syllabus tracking page of "104"
    And I should not see "Blocked by academic novelty (simulated)" in the "10401" "table_row"

  @hu_seg_05
  Scenario: CA-SEG-05.2 CA-SEG-05.3 A new curricular version is a substantive change that does not touch the project
    Given the Syllabus syllabus of "10401" has the current revision "B" r1
    And I log in as "pilot_andres"
    When I visit the Syllabus project "10401A"
    Then I should see "Substantive change (new curricular version)"
    And I should see "Used by the project"
    And I should see "Adopted by the plan PADM"
    And I should see "In process"
    And I should not see "outdated"

  @hu_pla_14
  Scenario: CA-PLA-14.1 CA-PLA-14.4 CA-PLA-14.5 CA-PLA-14.8 The plan shows preparation and virtualisation apart, with the indicators and the filter
    Given I log in as "pilot_laura"
    When I am on the Syllabus plan "PADM"
    Then I should see "Unique subjects"
    And I should see "Virtualised subjects"
    And I should see "Level 1"
    And I should see "CBA 401" in the "10401" "table_row"
    And I should see "Current syllabus" in the "10401" "table_row"
    And I should see "In process" in the "10401" "table_row"
    And I should see "Simulated" in the "10401" "table_row"
    And I should not see "Assign priority"
    And I follow "Show only the virtualised subjects"
    And I should not see "CBA 401"
    And the following config values are set as admin:
      | simulatedtracking | 0 | local_syllabus |
    And I am on the Syllabus plan "PADM"
    And I should see "Current syllabus" in the "10401" "table_row"
    And I should see "Not available" in the "10401" "table_row"
    And I should not see "Not virtualised"

  @hu_pla_14 @hu_seg_04
  Scenario: CA-PLA-14.5 CA-SEG-04.2 A curriculum manager who only reads the plan does not see the virtualisation
    Given the following "users" exist:
      | username     | firstname | lastname |
      | pilot_gestor | Gloria    | Mesa     |
    And the following "roles" exist:
      | shortname      | name                     | archetype |
      | syllabusgestor | Gestor curricular (ficticio) |           |
    And the following "permission overrides" exist:
      | capability                   | permission | role           | contextlevel | reference |
      | local/syllabus:manageunits   | Allow      | syllabusgestor | System       |           |
      | local/syllabus:view          | Allow      | syllabusgestor | System       |           |
    And the following "role assigns" exist:
      | user         | role           | contextlevel | reference |
      | pilot_gestor | syllabusgestor | System       |           |
    When I log in as "pilot_gestor"
    And I am on the Syllabus plan "PADM"
    Then I should see "Unique subjects"
    And I should see "Current syllabus" in the "10401" "table_row"
    And I should not see "Virtualised subjects"
    And I should not see "Virtualisation"
    And I should not see "In process"
    And I should not see "Simulated"
    And I should not see "Show only the virtualised subjects"

  @hu_seg_10 @hu_seg_02
  Scenario: CA-SEG-02.6 CA-SEG-10.2 CA-SEG-10.3 The operator simulates the delivery, the lead records a finding that appears in a new request
    Given the following "users" exist:
      | username    | firstname | lastname |
      | pilot_rocio | Rocío     | Arango   |
    And the following "roles" exist:
      | shortname     | name                          | archetype |
      | syllabuscrea  | Operador y CREA (ficticio)    |           |
    And the following "permission overrides" exist:
      | capability                         | permission | role         | contextlevel | reference |
      | local/syllabus:receive             | Allow      | syllabuscrea | System       |           |
      | local/syllabus:simulatetracking    | Allow      | syllabuscrea | System       |           |
      | local/syllabus:view                | Allow      | syllabuscrea | System       |           |
    And the following "role assigns" exist:
      | user        | role         | contextlevel | reference |
      | pilot_rocio | syllabuscrea | System       |           |
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    And I should not see "Record a finding"
    And I should not see "Simulate the state"
    And I log out
    And I log in as "pilot_rocio"
    And I visit the Syllabus project "10401A"
    When I press "Simulate the state"
    And I set the following fields to these values:
      | State    | Delivered |
      | Progress | 100      |
    And I press "Simulate the state"
    Then I should see "Simulated state recorded."
    And I should see "Delivery (simulated) · no academic acceptance"
    And I should see "Mediation → Delivered"
    And I log out
    And I log in as "pilot_andres"
    And I visit the Syllabus project "10401A"
    And I press "Record a finding"
    And I set the field "Finding after the delivery" to "Los estudiantes no completan la actividad 3 (ficticio)."
    And I press "Record a finding"
    And I should see "Finding recorded."
    And I should see "Los estudiantes no completan la actividad 3 (ficticio)." in the ".sy-hallazgos" "css_element"
    And the Syllabus request of "10401" is draft
    And I visit the Syllabus request "10401A-2"
    And I should see "Background: findings of earlier projects of the subject"
    And I should see "Los estudiantes no completan la actividad 3 (ficticio)." in the ".sy-antecedentes" "css_element"
