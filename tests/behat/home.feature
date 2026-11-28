@local @local_syllabus
Feature: Syllabus entry point
  In order to start working with Syllabus
  As an authenticated user
  I need to reach the home page from the primary navigation, and only with the view capability

  Background:
    Given the following "users" exist:
      | username | firstname | lastname | email                |
      | user1    | Usuaria   | Ficticia | user1@example.com    |

  Scenario: An authenticated user opens Syllabus from the primary navigation
    Given I log in as "user1"
    When I click on "Syllabus" "link" in the ".primary-navigation" "css_element"
    Then I should see "Syllabus" in the "page-header" "region"
    And I should see "The programme prepares and approves; CREA transforms and produces."
    And I should see "The modules of Syllabus will appear here as they are released."

  Scenario: A user without the view capability does not see Syllabus
    Given the following "permission overrides" exist:
      | capability          | permission | role | contextlevel | reference |
      | local/syllabus:view | Prohibit   | user | System       |           |
    When I log in as "user1"
    Then I should not see "Syllabus" in the ".primary-navigation" "css_element"

  @hu_gen_01
  Scenario: CA-GEN-01.2 Visitors who are not logged in are sent to the login page
    When I visit "/local/syllabus/index.php"
    Then I should see "Log in" in the "#page-content" "css_element"

  @hu_gen_01
  Scenario: CA-GEN-01.2 A guest is asked to log in with an account and sees no data
    Given the following config values are set as admin:
      | guestloginbutton | 1 |
    When I visit "/login/index.php"
    And I press "Access as a guest"
    And I visit "/local/syllabus/index.php"
    Then I should not see "The modules of Syllabus will appear here as they are released."
    And I should see "Log in" in the "#page-content" "css_element"
