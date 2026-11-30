@local @local_syllabus @local_syllabus_pro
Feature: Institutional catalogues loaded by the technical administrator and verified by the curriculum manager
  In order to rely only on catalogue elements backed by an institutional document
  As a technical administrator and a curriculum manager
  I need to load elements with their source and have someone else verify or return them (D-023, D-070)

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email             |
      | tomas    | Tomás     | Vélez    | tomas@example.com |
      | sofia    | Sofía     | Ríos     | sofia@example.com |
    And the following "roles" exist:
      | shortname         | name                              | archetype |
      | syllabustechadmin | Administrador técnico (ficticio)  |           |
    And the following "permission overrides" exist:
      | capability                    | permission | role              | contextlevel | reference |
      | local/syllabus:managecatalogs | Allow      | syllabustechadmin | System       |           |
    And the following "role assigns" exist:
      | user  | role              | contextlevel | reference |
      | tomas | syllabustechadmin | System       |           |
      | sofia | manager           | System       |           |

  @hu_pro_07 @hu_pro_08
  Scenario: CA-PRO-08.1 A faculty loaded with its source is verified by the curriculum manager and becomes selectable
    Given I log in as "tomas"
    And I visit "/local/syllabus/catalogs.php?type=academicunit"
    When I press "Add element"
    And I set the following fields to these values:
      | Code            | fca                                             |
      | Name            | Facultad de Ciencias Administrativas (ficticia) |
      | Source document | Acuerdo ficticio 01                             |
    And I press "Add"
    Then I should see "Element created. It is unverified until the curriculum manager verifies it."
    And I should see "Unverified" in the "fca" "table_row"
    And "Verify" "link" should not exist in the "fca" "table_row"
    And I log out
    And I log in as "sofia"
    And I visit "/local/syllabus/catalogs.php?type=academicunit"
    And I should not see "Add element"
    And I click on "Verify" "link" in the "fca" "table_row"
    And I should see "Acuerdo ficticio 01"
    And I press "Verify"
    And I should see "Verification recorded."
    And I should see "Verified" in the "fca" "table_row"
    And I visit "/local/syllabus/unit_edit.php?type=department"
    And the "Academic unit" select box should contain "Facultad de Ciencias Administrativas (ficticia)"

  @hu_pro_08
  Scenario: CA-PRO-08.4 A returned element shows the observation to the technical administrator and stays unverified
    Given I log in as "tomas"
    And I visit "/local/syllabus/catalog_edit.php?type=evalstrategy"
    And I set the following fields to these values:
      | Code            | proyecto             |
      | Name            | Proyecto integrador  |
      | Source document | Lineamiento ficticio |
    And I press "Add"
    And I log out
    And I log in as "sofia"
    And I visit "/local/syllabus/catalogs.php?type=evalstrategy"
    And I click on "Return" "link" in the "proyecto" "table_row"
    And I set the field "Observation for the technical administrator" to "El lineamiento citado no incluye esta estrategia."
    And I press "Return"
    And I should see "Element returned with the observation."
    And I log out
    When I log in as "tomas"
    And I visit "/local/syllabus/catalogs.php?type=evalstrategy"
    Then I should see "Returned with observations" in the "proyecto" "table_row"
    And I should see "El lineamiento citado no incluye esta estrategia." in the "proyecto" "table_row"

  @hu_pro_07
  Scenario: CA-PRO-07.1 The six types of academic programme are installed with their level and wait for verification
    Given I log in as "tomas"
    When I visit "/local/syllabus/catalogs.php?type=programtype"
    Then I should see "Undergraduate" in the "Técnica profesional" "table_row"
    And I should see "Postgraduate" in the "Doctorado" "table_row"
    And I should see "Unverified" in the "Maestría" "table_row"

  @hu_pro_07
  Scenario: CA-PRO-07.5 The curriculum manager is offered verification but not loading nor changing catalogues
    Given I log in as "sofia"
    When I visit "/local/syllabus/catalogs.php?type=modality"
    Then I should not see "Add element"
    And "Verify" "link" should exist in the "Presencial" "table_row"
    And "Edit" "link" should not exist in the "Presencial" "table_row"
    And "Archive" "link" should not exist in the "Presencial" "table_row"
    And "Delete" "link" should not exist in the "Presencial" "table_row"
