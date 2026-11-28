@local @local_syllabus
Feature: Syllabus settings
  In order to adapt Syllabus to the institution
  As an administrator
  I need to see the settings of the plugin with the approved defaults

  Scenario: The administrator sees the default settings
    Given I log in as "admin"
    When I navigate to "Plugins > Local plugins > Syllabus" in site administration
    Then the field "Time zone" matches value "America/Bogota"
    And the field "Assignment reminders (days)" matches value "7,1"
    And the field "Qualified registration alerts (months)" matches value "18,13"
    And the field "Simulated tracking" matches value "1"
