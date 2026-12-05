@local @local_syllabus
Feature: Syllabus settings
  In order to adapt Syllabus to the institution
  As a technical administrator
  I need to configure the institutional time zone and the reminder days, with the approved defaults

  @hu_gen_07
  Scenario: CA-GEN-07.1 The administrator sees the default settings
    Given I log in as "admin"
    When I navigate to "Plugins > Local plugins > Curriculum Management for virtual provision" in site administration
    Then the field "Time zone" matches value "America/Bogota"
    And the field "Assignment reminders (days)" matches value "7,1"
    And the field "Qualified registration alerts (months)" matches value "18,13"
    And the field "Simulated tracking" matches value "1"

  @hu_gen_07
  Scenario Outline: CA-GEN-07.5 Invalid reminder days are not saved
    Given I log in as "admin"
    And I navigate to "Plugins > Local plugins > Curriculum Management for virtual provision" in site administration
    When I set the field "Assignment reminders (days)" to "<value>"
    And I press "Save changes"
    Then I should see "Enter positive whole numbers separated by commas, without repetitions, for example 7,1."
    And I navigate to "Plugins > Local plugins > Curriculum Management for virtual provision" in site administration
    And the field "Assignment reminders (days)" matches value "7,1"

    Examples:
      | value |
      | 7,-1  |
      | 0     |
