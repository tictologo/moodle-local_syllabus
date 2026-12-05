@local @local_syllabus @local_syllabus_alerts
Feature: Alerts, indicators and links of the units (S18)
  In order to prepare renewals, see the process and find courses without changing anything by accident
  As a curriculum manager, academic lead or supervisor
  I need the alert of the qualified registration, the need of update of a syllabus, the indicators and the categories

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists

  @hu_pro_15
  Scenario: CA-PRO-15.2 CA-PRO-15.3 The record of the programme warns of the end of the registration, from the recorded data
    Given the Syllabus programme "101" has a qualified registration that ends in 10 months
    And I log in as "pilot_laura"
    When I am on the Syllabus unit page of "101"
    Then I should see "The recorded validity of the qualified registration 00000 (ficticia) ends on"
    And I should see "has passed: check whether the renewal was filed"
    And I should see "with special rules applies (art. 2.5.3.2.9.3)"
    And I should see "not on a query to the Ministry"
    And I am on homepage
    And I visit "/local/syllabus/index.php"
    And I should see "according to the data recorded in the system"

  @hu_pro_15
  Scenario: CA-PRO-15.1 A registration far from its end shows no warning
    Given the Syllabus programme "101" has a qualified registration that ends in 30 months
    And I log in as "pilot_laura"
    When I am on the Syllabus unit page of "101"
    Then I should not see "The recorded validity of the qualified registration"

  @hu_pro_14
  Scenario: CA-PRO-14.2 CA-PRO-14.3 The curriculum manager links a Moodle category; the academic lead cannot
    Given the following "categories" exist:
      | name                  | category | idnumber |
      | Diseño 101 (ficticia) | 0        | DIS101   |
    And I log in as "pilot_sofia"
    And I am on the Syllabus unit page of "101"
    And I should see "No linked categories (optional)."
    When I follow "Link a Moodle category"
    And I set the following fields to these values:
      | Purpose  | Design                |
      | Category | Diseño 101 (ficticia) |
    And I press "Save the link"
    Then I should see "Link saved."
    And I should see "Design: Diseño 101 (ficticia)"
    And I follow "History"
    And I should see "Moodle category linked"
    And I log out
    And I log in as "pilot_laura"
    And I am on the Syllabus unit page of "101"
    And I should see "Design: Diseño 101 (ficticia)"
    And I should not see "Link a Moodle category"
    And the Syllabus page "unit_category.php" of the unit "101" should be denied

  @hu_car_13
  Scenario: CA-CAR-13.4 The academic lead records a need of update and the syllabus stays current
    Given the Syllabus syllabus of "10401" is current
    And I log in as "pilot_andres"
    And I am on the Syllabus syllabus of "10401"
    When I press "Record a need of update"
    And I set the field "Reason" to "Cambió el referente disciplinar (ficticio)."
    And I press "Record a need of update"
    Then I should see "Need of update recorded."
    And I should see "This current syllabus needs an update."
    And I should see "Cambió el referente disciplinar (ficticio). · Andrés Ruiz"
    And I should see "Current"
    And I log out
    And I log in as "pilot_marta"
    And I am on the Syllabus syllabus of "10401"
    And I should see "Cambió el referente disciplinar (ficticio)."
    And I should not see "Record a need of update"

  @hu_seg_13
  Scenario: CA-SEG-13.3 CA-SEG-13.4 The lead reads the indicators of its unit; queue and production are not available
    Given I log in as "pilot_andres"
    And I visit "/local/syllabus/index.php"
    When I follow "Indicators"
    Then I should see "Time of preparation (creation → first sending)"
    And I should see "Time of admissibility (sending → decision of CREA reception)"
    And I should see "Returns of inputs by insufficiency in a critical criterion of the rubric"
    And I should see "Not available" in the "Wait in the queue" "table_row"
    And I should see "Not available" in the "Time of production" "table_row"
    And the "Unit" select box should contain "104 · Ciencias Básicas"
    And the "Unit" select box should not contain "101 · Administración de Empresas"
    And the Syllabus page "indicators.php" of the unit "104" should not be denied
    And the Syllabus page "indicators.php" of the unit "101" should be denied
    And I log out
    And I log in as "pilot_carlos"
    And the Syllabus page "indicators.php" should be denied

  @hu_seg_09 @hu_seg_10
  Scenario: CA-SEG-09.1 CA-SEG-09.2 CA-SEG-09.3 CA-SEG-10.5 The plan shows the revision used by each project, without transitions nor analytics
    Given the Syllabus syllabus of "10401" is current
    And the Syllabus plan "PADM" of "101" takes "10401"
    And the Syllabus request of "10401" is admitted for the plan "PADM"
    And the Syllabus simulated state of "10401A" is "delivered" at 100 percent
    And I log in as "pilot_laura"
    When I am on the Syllabus plan "PADM"
    Then I should see "Revision used: 10401A r1" in the "10401" "table_row"
    And I should see "common · 104" in the "10401" "table_row"
    And I should not see "Transition"
    And I should not see "Homologation"
    And I log out
    And I log in as "pilot_andres"
    And I am on the Syllabus tracking page of "104"
    And I should not see "analytics"
