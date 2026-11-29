@local @local_syllabus @local_syllabus_pro @pro
Feature: Curricular referents and RAP of a programme
  In order to have cartas and packages cite the referents of the programme by reference
  As the academic lead of a programme
  I need to record the referents as revisions, and to register and approve the RAP and their correspondences with RAI

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus RAI "RAI-01" "Comunica ideas con claridad (ficticio)." is verified

  @hu_pro_09 @referentes
  Scenario: CA-PRO-09.1 CA-PRO-09.2 The academic lead records the referents of 101 and a new revision keeps the first
    Given I log in as "pilot_laura"
    And I visit "/local/syllabus/index.php"
    And I follow "Curricular referents"
    And I should see "The programme has no curricular referents yet."
    When I press "Record new revision"
    And I set the following fields to these values:
      | Graduate profile                  | Administrador ficticio con visión estratégica. |
      | Formative purpose                 | Formar administradores ficticios.              |
      | Curricular document of reference  | Proyecto educativo del programa (ficticio)     |
      | Provenance                        | Comité curricular, acta 12 (ficticia)          |
      | Study plans where it applies      | Plan 2027 (ficticio)                           |
    And I press "Record revision"
    Then I should see "Referents recorded as a new revision."
    And I should see "Revision 1"
    And I should see "Plan 2027 (ficticio)"
    And I press "Record new revision"
    And I set the field "Graduate profile" to "Perfil ficticio actualizado."
    And I press "Record revision"
    And I should see "Revision 2"
    And I should see "Perfil ficticio actualizado."
    And I should see "Laura Gómez" in the "Revisions of the referents" "table"

  @hu_pro_10 @hu_pro_11 @rap
  Scenario: CA-PRO-10.1 CA-PRO-11.1 The academic lead registers RAP-01, approves it and links it to a verified RAI
    Given I log in as "pilot_laura"
    And I am on the Syllabus RAP tab of "101"
    When I press "Register RAP"
    And I set the following fields to these values:
      | RAP code                  | RAP-01                                       |
      | Statement                 | Formula proyectos ficticios.                 |
      | Curricular document cited | Proyecto educativo del programa (ficticio)   |
    And I press "Save changes"
    Then I should see "Draft" in the "Revisions" "table"
    And I press "Approve RAP"
    And I press "Approve RAP"
    And I should see "RAP approved."
    And I should see "Approved" in the "Revisions" "table"
    And I press "Link RAI"
    And I set the field "RAI" to "RAI-01 · Comunica ideas con claridad (ficticio)."
    And I set the field "Curricular document cited" to "Proyecto educativo del programa (ficticio)"
    And I press "Approve correspondence"
    And I should see "Correspondence approved."
    And I should see "RAI-01" in the "Correspondences RAI-RAP" "table"

  @hu_pro_10 @rap
  Scenario: CA-PRO-10.5 A supervisor reads the RAP of the programme without actions
    Given the following Syllabus assignments exist:
      | user        | role       | unit | start | end |
      | pilot_marta | supervisor | 101  | 0     |     |
    And I log in as "pilot_marta"
    When I am on the Syllabus RAP tab of "101"
    Then I should see "The programme has no RAP yet."
    And I should not see "Register RAP"
    And I follow "Curricular referents"
    And I should not see "Record new revision"
