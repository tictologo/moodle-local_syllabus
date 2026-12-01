@local @local_syllabus @local_syllabus_ins @ins
Feature: Academic inputs and their protected files
  In order to keep the inputs of a subject inside its academic team
  As the inputs collaborator of the subject
  I need the files of my delivery to be served only to whoever may read it, even by the direct link

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10401" is complete for "pilot_andres"
    And the Syllabus syllabus of "10401" is current
    And the following Syllabus assignments exist:
      | user         | role        | unit | subject | start | end |
      | pilot_julian | inputcollab | 104  | 10401   | -10   | 30  |
    And the Syllabus delivery of "10401" started by "pilot_andres" has the file "guia-ficticia.txt"

  @hu_ins_02 @hu_ins_05 @hu_ins_14 @cierre
  Scenario: CA-INS-05.2 CA-INS-05.3 CA-INS-05.4 A file of the inputs is not downloaded without permission, not even with the direct link
    Given I log in as "pilot_julian"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    And I should see "0 of 1 topics developed (0 %)"
    And I should see "Not assessed"
    And I should see "guia-ficticia.txt" in the "Guía de estudio (ficticia)" "table_row"
    And following "guia-ficticia.txt" should download between "40" and "50" bytes
    When the direct link of the Syllabus resource file "guia-ficticia.txt" should serve it
    And I log out
    And I log in as "pilot_laura"
    Then the direct link of the Syllabus resource file "guia-ficticia.txt" should not serve it
    And I log out
    And the Syllabus assignments of "pilot_julian" in "104" ended yesterday
    And I log in as "pilot_julian"
    And the direct link of the Syllabus resource file "guia-ficticia.txt" should not serve it

  @hu_ins_03 @hu_ins_06
  Scenario: CA-INS-03.2 CA-INS-06.2 CA-INS-06.3 The collaborator saves a partial topic and marks it as developed only with its minimums
    Given I log in as "pilot_julian"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    And I press "Edit the topic"
    And I set the field "Guiding question (required to mark it as developed)" to "¿Cómo se planea un proyecto? (ficticia)"
    And I press "Save progress"
    And I should see "In progress"
    When I press "Mark as developed"
    Then I should see "The topic cannot be marked as developed yet. Missing: disciplinary development; an example, an application or the justification of their absence."
    And I press "Edit the topic"
    And I set the following fields to these values:
      | Disciplinary development (required to mark it as developed) | Desarrollo ficticio del tema. |
      | Example                                                      | Ejemplo ficticio.             |
    And I press "Save progress"
    And I press "Mark as developed"
    And I should see "Developed"
    And I should see "1 of 1 topics developed (100 %)"

  @hu_ins_04 @hu_ins_05
  Scenario: CA-INS-04.1 AG-34 The collaborator opens the form to add a resource
    Given I log in as "pilot_julian"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    When I press "Add a resource"
    Then I should see "Give a file or a link, not both."
    And I should see "Authorship"
    And I should see "Condition of use"
