@local @local_syllabus @local_syllabus_sol @sol
Feature: CREA reception admits or returns a request and hands it to Virtualización
  In order to let into virtualisation only complete requests
  As CREA reception
  I need to admit a sent request with its verifications, or return it with a reason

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
    And the pending Syllabus delivery of "10401" is approved by "pilot_andres"
    And the following "users" exist:
      | username    | firstname | lastname |
      | pilot_rocio | Rocío     | Arango   |
    And the following "roles" exist:
      | shortname     | name                       | archetype |
      | syllabuscrea  | Recepción CREA (ficticio)  |           |
    And the following "permission overrides" exist:
      | capability             | permission | role         | contextlevel | reference |
      | local/syllabus:receive | Allow      | syllabuscrea | System       |           |
      | local/syllabus:view    | Allow      | syllabuscrea | System       |           |
    And the following "role assigns" exist:
      | user        | role         | contextlevel | reference |
      | pilot_rocio | syllabuscrea | System       |           |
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
    And I press "Send to CREA"
    And I set the field "I confirm that the request is complete and I send it to CREA." to "1"
    And I press "Send to CREA"
    And I should see "Request sent. Version 1 of the academic package was generated."
    And I log out

  @hu_sol_09 @hu_sol_10 @hu_gen_08 @cierre
  Scenario: CA-SOL-09.1 CA-SOL-09.8 CA-SOL-10.5 CA-SOL-10.7 CREA reception admits the request and hands it to Virtualización
    Given I log in as "pilot_rocio"
    And I visit the Syllabus request "10401A"
    And I should see "Sent"
    And the Syllabus public API should not serve the admitted request "10401A"
    When I press "Admit the request"
    And I set the following fields to these values:
      | Sufficiency verified          | 1 |
      | Scope verified                | 1 |
      | Viability verified            | 1 |
      | Special conditions verified   | 1 |
      | Capacity of CREA verified     | 1 |
    And I press "Admit the request"
    Then I should see "Record every verification before admitting"
    And I set the field "Availability of materials verified" to "1"
    And I press "Admit the request"
    And I should see "Request admitted. Admission is not the start of production."
    And I should see "Admitted"
    And I should see "Complete reception"
    And I should see "Not available: managed by CREA"
    And I should see "Admitted by CREA"
    And I should not see "Admit the request"
    And the Syllabus public API should serve the admitted request "10401A"

  @hu_sol_09 @hu_sol_12
  Scenario: CA-SOL-09.2 CA-SOL-09.5 CA-SOL-12.1 CREA reception returns the request with a reason and the lead sees it
    Given I log in as "pilot_andres"
    And I visit the Syllabus request "10401A"
    And I should not see "Admit the request"
    And I should not see "Return the request"
    And I log out
    And I log in as "pilot_rocio"
    And I visit the Syllabus request "10401A"
    When I press "Return the request"
    And I set the field "Reason for the return" to "Falta el material de apoyo (ficticio)."
    And I press "Return the request"
    Then I should see "Request returned to the academic lead with the reason."
    And I should see "Returned by CREA"
    And I log out
    And I log in as "pilot_andres"
    And I visit the Syllabus request "10401A"
    And I should see "Returned"
    And I should see "Falta el material de apoyo (ficticio)."
    And I should see "Sent → Returned"

  @hu_sol_09
  Scenario: CA-SOL-09.9 CREA reception closes an admitted request with a reason
    Given I log in as "pilot_rocio"
    And I visit the Syllabus request "10401A"
    And I press "Admit the request"
    And I set the following fields to these values:
      | Sufficiency verified               | 1 |
      | Scope verified                     | 1 |
      | Viability verified                 | 1 |
      | Special conditions verified        | 1 |
      | Capacity of CREA verified          | 1 |
      | Availability of materials verified | 1 |
    And I press "Admit the request"
    When I press "Close the admitted request"
    And I set the field "Reason for closing" to "La asignatura sale de la oferta (ficticio)."
    And I press "Close the admitted request"
    Then I should see "Request closed. Its history is kept and a new request may be opened."
    And I should see "Cancelled"
    And I should see "Closed by CREA"
    And I should see "Admitted → Cancelled"
    And the Syllabus public API should not serve the admitted request "10401A"
