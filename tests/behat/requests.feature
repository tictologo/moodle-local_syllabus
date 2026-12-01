@local @local_syllabus @local_syllabus_sol @sol
Feature: Requests of virtualisation to CREA with their checklist and academic package
  In order to send CREA only complete requests with a fixed academic package
  As the academic lead of the owner unit
  I need a request that cannot be sent while its checklist is incomplete and that, once complete, is sent with its package

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10401" is complete for "pilot_andres"
    And the Syllabus syllabus of "10401" is current
    And the Syllabus plan "PADM" of "101" takes "10401"
    And the following Syllabus assignments exist:
      | user         | role        | unit | subject | start | end |
      | pilot_julian | inputcollab | 104  | 10401   | -10   | 30  |
    And the Syllabus delivery of "10401" started by "pilot_andres" is submitted by "pilot_julian"

  @hu_sol_01 @hu_sol_02 @hu_sol_03 @hu_sol_06 @hu_sol_08 @cierre
  Scenario: CA-SOL-01.1 CA-SOL-03.1 CA-SOL-06.1 CA-SOL-08.1 With the checklist incomplete it is not sent; complete, it is sent and generates its package
    Given I log in as "pilot_andres"
    And I am on the Syllabus requests of "10401"
    And I press "New request"
    And I should see "10401A r1"
    And I set the following fields to these values:
      | Type of intervention          | Full virtualisation                       |
      | Description                   | Virtualizar el curso completo (ficticio). |
      | Scope and affected components | Todas las unidades (ficticio).            |
      | Duration                      | 16 semanas                                |
    And I press "Create draft"
    And I should see "Request saved."
    And I should see "Not met" in the "[data-criterion='inputs']" "css_element"
    And I press "Edit the contexts of use"
    And I set the following fields to these values:
      | Include as context of use | 1          |
      | Context of use            | Presencial |
    And I press "Save changes"
    And I should see "Met" in the "[data-criterion='contexts']" "css_element"
    Then the "Send to CREA" "button" should be disabled
    And I should see "The request cannot be sent while these criteria are unmet"
    And I should see "Inputs required by the type of intervention"
    And I should see "Not met" in the "[data-criterion='inputs']" "css_element"
    And the pending Syllabus delivery of "10401" is approved by "pilot_andres"
    And I am on the Syllabus requests of "10401"
    And I should see "7 of 7"
    And I follow "Open the request 10401A"
    And I press "Send to CREA"
    And I set the field "I confirm that the request is complete and I send it to CREA." to "1"
    And I press "Send to CREA"
    And I should see "Request sent. Version 1 of the academic package was generated."
    And I should see "Sent"
    And I should not see "Edit the request"
    And I follow "Version 1"
    And I should see "Fingerprint verified"
    And I should see "Context"
    And I should see "Traceability"
    And I should see "10401A r1"

  @hu_sol_07
  Scenario: CA-SOL-07.1 CA-SOL-07.4 CA-SOL-07.5 The technical administrator grants the exception and the lead sends it
    Given the following "users" exist:
      | username    | firstname | lastname |
      | pilot_tomas | Tomás     | Vélez    |
    And the following "roles" exist:
      | shortname       | name                       | archetype |
      | syllabusexcept  | Excepción de lista (ficticio) |        |
    And the following "permission overrides" exist:
      | capability                     | permission | role           | contextlevel | reference |
      | local/syllabus:grantexception | Allow      | syllabusexcept | System       |           |
      | local/syllabus:view            | Allow      | syllabusexcept | System       |           |
    And the following "role assigns" exist:
      | user        | role           | contextlevel | reference |
      | pilot_tomas | syllabusexcept | System       |           |
    And I log in as "pilot_andres"
    And I am on the Syllabus requests of "10401"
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
    And I should not see "Grant exception"
    And I log out
    And I log in as "pilot_tomas"
    And I visit the Syllabus request "10401A"
    And I should not see "Send to CREA"
    And I press "Grant exception"
    And I should see "Inputs required by the type of intervention: There is no approved full delivery on the fixed revision."
    And I set the field "Reason for the exception" to "Convenio con plazo institucional (ficticio)."
    And I press "Grant exception"
    And I should see "Exception granted."
    And I should not see "Sent by exception"
    And I should not see "Grant exception"
    And I log out
    And I log in as "pilot_andres"
    And I am on the Syllabus requests of "10401"
    And I should see "Exception granted"
    And I should not see "Sent by exception"
    And I follow "Open the request 10401A"
    And I press "Send to CREA"
    And I set the field "I confirm that I send the request to CREA with the exception granted by the technical administrator, which covers the criteria not met." to "1"
    And I press "Send to CREA"
    And I should see "Request sent."
    And I should see "Sent by exception"
    And I follow "Version 1"
    And I should see "Sent by exception: Convenio con plazo institucional (ficticio)."
