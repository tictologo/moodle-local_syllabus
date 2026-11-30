@local @local_syllabus @local_syllabus_car @car
Feature: Approval of the syllabus with the act and new revisions
  In order to make a syllabus current with the backing of the curriculum committee
  As the academic lead of the owner unit
  I need to submit, approve with the act in PDF and open a new revision without changing the current one

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10106" is complete for "pilot_laura"
    And I log in as "pilot_laura"

  @javascript @_file_upload @hu_car_08 @hu_car_10 @hu_car_12 @cierre
  Scenario: CA-CAR-08.1 CA-CAR-10.1 CA-CAR-12.2 CA-CAR-12.8 The syllabus is approved with the act, becomes current and a new revision does not change it
    Given I am on the Syllabus syllabus of "10106"
    When I press "Submit for review"
    And I press "Submit for review"
    Then I should see "Pending approval"
    And I press "Approve"
    And I upload "local/syllabus/tests/fixtures/acta-ficticia.pdf" file to "Act in PDF" filemanager
    And I set the field "Self-approval" to "1"
    And I press "Approve"
    And I should see "Approved."
    And I should see "Current"
    And I should see "acta-ficticia.pdf"
    And I press "New revision"
    And I set the following fields to these values:
      | Classification | Substantive change              |
      | Reason         | Cambia un objetivo (ficticio)   |
    And I press "New revision"
    And I should see "Working revision ready."
    And I should see "10106B r1"
    And I should see "Substantive change: Cambia un objetivo (ficticio)"
    And "New revision" "button" should not exist
    And I should see "10106A r1" in the "acta-ficticia.pdf" "table_row"

