@local @local_syllabus @local_syllabus_car @car
Feature: Comparison and duplication of syllabi
  In order to decide on a new revision and to reuse an approved syllabus
  As the academic lead of a unit
  I need to compare two revisions without automatic changes and to create a syllabus from another one

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10106" is complete for "pilot_laura"
    And the Syllabus syllabus of "10106" is current

  @hu_car_13
  Scenario: CA-CAR-13.1 The comparison lists by section the components removed as structural changes and changes nothing
    Given the Syllabus syllabus of "10106" has the current revision "B" r1
    And I log in as "pilot_laura"
    And I am on the Syllabus syllabus of "10106"
    When I press "Compare revisions"
    Then I should see "Changes from 10106A r1 to 10106B r1."
    And I should see "The comparison only informs"
    And I should see "Removed" in the "Planeación (ficticia)" "table_row"
    And I should see "Structural change" in the "Planeación (ficticia)" "table_row"
    And I should see "Justification" in the "Justification" "table_row"

  @javascript @hu_car_14
  Scenario: CA-CAR-14.1 The academic lead creates the syllabus of a new subject from an approved one and sees its origin
    Given I log in as "pilot_laura"
    And I am on the Syllabus subjects page of "101"
    And I press "New subject"
    And I set the following fields to these values:
      | Name                           | Gestión de proyectos sociales (ficticia) |
      | SUI code                       | adm120                                   |
      | Course type                    | Regular (ficticio)                       |
      | Credits                        | 3                                        |
      | Hours of direct accompaniment  | 48                                       |
      | Hours of independent work      | 96                                       |
    And I press "Save changes"
    And I am on the Syllabus syllabus of "10107"
    When I press "Create from another syllabus"
    And I set the field "Source syllabus" to "10106A r1"
    And I press "Create the syllabus"
    Then I should see "Syllabus created from the chosen revision, in draft."
    And I should see "10107A r1"
    And I should see "Syllabus created from 10106A r1"
