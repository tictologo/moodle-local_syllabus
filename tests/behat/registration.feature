@local @local_syllabus @local_syllabus_pro
Feature: Qualified registration recorded as reference data
  In order to know the validity of the qualified registration of a programme
  As a curriculum manager
  I need to record the resolution as reference data, never verified against the MEN (RN-PRO-10)

  Background:
    Given the Syllabus pilot catalogues are verified
    And the following "users" exist:
      | username | firstname | lastname | email             |
      | sofia    | Sofía     | Ríos     | sofia@example.com |
    And the following "role assigns" exist:
      | user  | role    | contextlevel | reference |
      | sofia | manager | System       |           |
    And I log in as "sofia"
    And I visit "/local/syllabus/unit_edit.php?type=program"
    And I set the following fields to these values:
      | Official name              | Administración de Empresas (ficticio)           |
      | SNIES code                 | 000000                                          |
      | Academic unit              | Facultad de Ciencias Administrativas (ficticia) |
      | Type of academic programme | Profesional universitaria                       |
      | Campus                     | Medellín                                        |
      | offermodality[0]           | Virtual                                         |
    And I press "Create unit"

  @hu_pro_06
  Scenario: CA-PRO-06.1 The resolution is shown with the legend of unverified reference data
    Given I follow "Qualified registration"
    And I should see "Reference data recorded in the system; not verified with the Ministry of National Education."
    When I press "Record resolution"
    And I set the following fields to these values:
      | Resolution            | 00000 (ficticia)          |
      | resolutiondate[day]   | 20                        |
      | resolutiondate[month] | May                       |
      | resolutiondate[year]  | 2024                      |
      | startdate[day]        | 1                         |
      | startdate[month]      | June                      |
      | startdate[year]       | 2024                      |
      | expirydate[day]       | 31                        |
      | expirydate[month]     | May                       |
      | expirydate[year]      | 2031                      |
    And I press "Save qualified registration"
    Then I should see "Qualified registration saved; it stays in the history."
    And I should see "Reference data recorded in the system; not verified with the Ministry of National Education."
    And I should see "2024-06-01 – 2031-05-31" in the "00000 (ficticia)" "table_row"

  @hu_pro_06
  Scenario: CA-PRO-06.3 An end of validity before its start is rejected
    Given I follow "Qualified registration"
    And I press "Record resolution"
    When I set the following fields to these values:
      | Resolution        | 00000 (ficticia) |
      | startdate[day]    | 1                |
      | startdate[month]  | June             |
      | startdate[year]   | 2024             |
      | expirydate[day]   | 31               |
      | expirydate[month] | May              |
      | expirydate[year]  | 2024             |
    And I press "Save qualified registration"
    Then I should see "The end of the validity cannot be before its start."
