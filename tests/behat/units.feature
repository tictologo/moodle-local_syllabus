@local @local_syllabus @local_syllabus_pro
Feature: Programmes, departments and continuing education programmes
  In order to organise the curricular work of the institution
  As a curriculum manager
  I need to register each unit with only the data of its type and receive its Syllabus code

  Background:
    Given the Syllabus pilot catalogues are verified
    And the following "users" exist:
      | username | firstname | lastname | email                |
      | sofia    | Sofía     | Ríos     | sofia@example.com    |
      | laura    | Laura     | Gómez    | laura@example.com    |
    And the following "role assigns" exist:
      | user  | role    | contextlevel | reference |
      | sofia | manager | System       |           |

  @hu_pro_01 @hu_pro_02 @hu_pro_03
  Scenario: CA-PRO-03.1 CA-PRO-02.2 The curriculum manager creates Administración de Empresas and Ciencias Básicas and each receives its code
    Given I log in as "sofia"
    And I am on site homepage
    And I visit "/local/syllabus/index.php"
    And I follow "Programmes and departments"
    When I press "New academic programme"
    And I set the following fields to these values:
      | Official name                 | Administración de Empresas (ficticio)           |
      | SNIES code                    | 000000                                          |
      | Academic unit                 | Facultad de Ciencias Administrativas (ficticia) |
      | Type of academic programme    | Profesional universitaria                       |
      | Campus                        | Medellín                                        |
      | offermodality[0]              | Presencial                                      |
      | offerplace[0]                 | Medellín                                        |
      | offermodality[1]              | Virtual                                         |
    And I press "Create unit"
    Then I should see "Unit created with code 101."
    And I should see "101 · Administración de Empresas (ficticio)"
    And I should see "Profesional universitaria · Undergraduate"
    And I should see "Presencial · Medellín"
    And I should see "Virtual · No physical place (virtual only)"
    And I visit "/local/syllabus/units.php"
    And I press "New department"
    And I should not see "SNIES code"
    And I should not see "Type of academic programme"
    And I set the following fields to these values:
      | Official name | Ciencias Básicas (ficticio)                          |
      | Academic unit | Facultad de Ciencias Básicas e Ingeniería (ficticia) |
    And I press "Create unit"
    And I should see "Unit created with code 102."
    And I should see "Managed from the central campus (Medellín)"
    And I should see "Common courses (it has no study plans)"
    And "Study plans" "button" should not exist
    And "Courses" "button" should exist
    And I visit "/local/syllabus/units.php"
    And I should see "Administración de Empresas (ficticio)" in the "101" "table_row"
    And I should see "Ciencias Básicas (ficticio)" in the "102" "table_row"
    # The list is narrowed by a search box, only as a view.
    When I set the field "Search by code or name" to "Ciencias"
    And I press "Filter"
    Then I should see "Ciencias Básicas (ficticio)"
    And I should not see "Administración de Empresas (ficticio)"
    And I set the field "Search by code or name" to "zzz"
    And I press "Filter"
    And I should see "No unit matches the filter."

  @hu_pro_01
  Scenario: CA-PRO-01.2 The level of a programme derives from its type and is not editable
    Given I log in as "sofia"
    And I visit "/local/syllabus/unit_edit.php?type=program"
    And "Level" "field" should not exist
    And "level" "field" should not exist
    When I set the following fields to these values:
      | Official name              | Especialización en Gerencia (ficticio)          |
      | SNIES code                 | 000002                                          |
      | Academic unit              | Facultad de Ciencias Administrativas (ficticia) |
      | Type of academic programme | Especialización                                 |
      | Campus                     | Medellín                                        |
      | offermodality[0]           | Virtual                                         |
    And I press "Create unit"
    Then I should see "Especialización · Postgraduate"

  @hu_pro_01
  Scenario: CA-PRO-01.3 A SNIES code already used by another programme is rejected
    Given I log in as "sofia"
    And I visit "/local/syllabus/unit_edit.php?type=program"
    And I set the following fields to these values:
      | Official name              | Administración de Empresas (ficticio)           |
      | SNIES code                 | 000000                                          |
      | Academic unit              | Facultad de Ciencias Administrativas (ficticia) |
      | Type of academic programme | Profesional universitaria                       |
      | Campus                     | Medellín                                        |
      | offermodality[0]           | Virtual                                         |
    And I press "Create unit"
    And I visit "/local/syllabus/unit_edit.php?type=program"
    When I set the following fields to these values:
      | Official name              | Otro programa (ficticio)                        |
      | SNIES code                 | 000000                                          |
      | Academic unit              | Facultad de Ciencias Administrativas (ficticia) |
      | Type of academic programme | Profesional universitaria                       |
      | Campus                     | Medellín                                        |
      | offermodality[0]           | Virtual                                         |
    And I press "Create unit"
    Then I should see "This SNIES is already registered for another programme."
    And I visit "/local/syllabus/units.php"
    And I should not see "Otro programa (ficticio)"

  @hu_pro_16
  Scenario: CA-PRO-16.3 A continuing education programme is identified in the list and shows no qualified registration
    Given I log in as "sofia"
    And I visit "/local/syllabus/unit_edit.php?type=continuing"
    And I should not see "SNIES code"
    And I should not see "Authorised modalities and places of development"
    And I set the following fields to these values:
      | Official name | Diplomado en Gestión Financiera (ficticio)      |
      | Academic unit | Facultad de Ciencias Administrativas (ficticia) |
      | Category      | Diplomado (ficticio)                            |
      | Campus        | Manizales                                       |
    And I press "Create unit"
    And I should see "Unit created with code 101."
    And I should not see "Qualified registration"
    When I visit "/local/syllabus/units.php"
    Then I should see "Continuing education" in the "Diplomado en Gestión Financiera (ficticio)" "table_row"
    And I should not see "Not recorded" in the "Diplomado en Gestión Financiera (ficticio)" "table_row"

  @hu_pro_01
  Scenario: A user without the unit management capability is not offered the units module
    Given I log in as "laura"
    When I visit "/local/syllabus/index.php"
    Then I should not see "Programmes and departments"
    And I should see "You have no units assigned."
