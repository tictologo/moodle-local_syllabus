@local @local_syllabus @local_syllabus_pla @pla
Feature: Requisites of a plan and requests for a new subject
  In order to reflect the few dependencies of the curriculum and to ask a department for another subject
  As the academic lead of a programme
  I need to record prerequisites and corequisites by exception and to send a request that the department attends

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists

  @javascript @hu_pla_08
  Scenario: CA-PLA-08.1 CA-PLA-08.3 CA-PLA-08.4 The academic lead records a prerequisite with the searchable selector and a cycle is rejected
    Given the Syllabus plan "ADM-P2" of "101" takes "10401"
    And the Syllabus plan "ADM-P2" also takes "10402" at level 2
    And I log in as "pilot_laura"
    And I am on the Syllabus plan "ADM-P2"
    When I click on "Prerequisites and corequisites" "link" in the "10402" "table_row"
    And I set the field "Kind of requisite" to "Prerequisite"
    And I set the field "Required subject" to "10401"
    And I press "Add requisite"
    Then I should see "Changes saved"
    And I should see "Prerequisite" in the "10401 · Matemáticas básicas" "table_row"
    And I am on the Syllabus plan "ADM-P2"
    And I should see "Prerequisites: 10401" in the "10402" "table_row"
    And I click on "Prerequisites and corequisites" "link" in the "10401" "table_row"
    And I set the field "Kind of requisite" to "Prerequisite"
    And I set the field "Required subject" to "10402"
    And I press "Add requisite"
    And I should see "The relation would close a cycle of prerequisites"

  @hu_pla_10
  Scenario: CA-PLA-10.1 CA-PLA-10.2 The programme asks the department for a new subject and the department attends it
    Given I log in as "pilot_laura"
    And I am on the Syllabus subjects page of "101"
    When I follow "Requests for a new subject"
    And I press "Request a new subject"
    And I set the following fields to these values:
      | Department    | 104 · Ciencias Básicas                                     |
      | Reason        | El plan exige más horas de práctica (ficticio).            |
      | Credits       | 4                                                          |
    And I press "Send request"
    Then I should see "Request sent to the department."
    And I should see "Sent" in the "101 · Administración de Empresas" "table_row"
    And I log out
    And I log in as "pilot_andres"
    And I am on the Syllabus subjects page of "104"
    And I follow "Requests for a new subject"
    And I click on "Attend by creating the subject" "link" in the "101 · Administración de Empresas" "table_row"
    And I set the following fields to these values:
      | Name                           | Matemáticas para la gestión (ficticia) |
      | SUI code                       | cba403                                 |
      | Course type                    | Regular (ficticio)                     |
      | Hours of direct accompaniment  | 64                                     |
      | Hours of independent work      | 128                                    |
    And I press "Save changes"
    And I should see "Attended" in the "101 · Administración de Empresas" "table_row"
    And I should see "Subject created: 10403 · Matemáticas para la gestión (ficticia)"
    And I should not see "Attend by creating the subject"
