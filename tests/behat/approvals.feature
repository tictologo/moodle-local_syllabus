@local @local_syllabus @local_syllabus_apr @apr
Feature: Approval of study plans with the act in PDF
  In order to give a study plan the value of an academic decision
  As the academic lead of a programme
  I need to submit its revision, approve it with the act of the curriculum committee or return or withdraw it

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And I log in as "pilot_laura"
    And I am on the Syllabus plans page of "101"
    And I press "New study plan"
    And I set the following fields to these values:
      | Plan code                       | ADM-P2                           |
      | Name                            | Plan ADM-P2 (ficticio)           |
      | Act or institutional document   | Acuerdo ficticio 12 de 2026      |
      | Structure                       | Semestres (ficticio)             |
      | Number of levels                | 10                               |
    And I press "Save changes"
    And I press "Add course"
    And I set the following fields to these values:
      | Course    | 10106 · Gestión de proyectos |
      | Level     | 5                            |
      | Character | Mandatory                    |
    And I press "Save changes"

  @javascript @_file_upload @hu_apr_02 @hu_apr_03 @hu_apr_04 @hu_apr_10 @hu_pla_03 @cierre
  Scenario: CA-PLA-03.1 CA-APR-04.5 CA-APR-10.1 The plan is submitted and approved with the act, and a second approval does not overlap
    When I press "Submit for review"
    And I press "Submit for review"
    Then I should see "Submitted for review."
    And I should see "This revision is pending approval"
    And "Add course" "button" should not exist
    And I press "Approve"
    And I upload "local/syllabus/tests/fixtures/acta-ficticia.pdf" file to "Act in PDF" filemanager
    And I set the field "Self-approval" to "1"
    And I press "Approve"
    And I should see "Approved."
    And I should see "1 · approved"
    And I click on "Approval and verification" "link"
    And I should see "acta-ficticia.pdf"
    And I should see "self-approval"
    # A second revision: the approval page stays open while another session approves it first.
    And I press "Add course"
    And I set the following fields to these values:
      | Course    | 10401 · Matemáticas básicas · common |
      | Level     | 1                                    |
      | Character | Mandatory                            |
    And I press "Save changes"
    And I press "Submit for review"
    And I press "Submit for review"
    And I press "Approve"
    And I upload "local/syllabus/tests/fixtures/acta-ficticia.pdf" file to "Act in PDF" filemanager
    And I set the field "Self-approval" to "1"
    And the pending Syllabus plan "ADM-P2" is approved by "pilot_laura" in another session
    And I press "Approve"
    And I should see "The record is not in a state that allows this decision."
    And I am on the Syllabus plans page of "101"
    And I follow "ADM-P2"
    And I should see "2 · approved"
    And I click on "Approval and verification" "link"
    And I should see "acta-otra-sesion.pdf"

  @hu_apr_01 @hu_apr_06 @hu_apr_07
  Scenario: CA-APR-01.1 CA-APR-01.5 CA-APR-07.1 CA-APR-06.1 The inbox lists the pending plan; it is withdrawn with a reason and returned with observations
    Given I press "Submit for review"
    And I press "Submit for review"
    When I open the Syllabus approvals inbox
    Then I should see "ADM-P2 · Plan ADM-P2 (ficticio) (revision 1)" in the "ADM-P2" "table_row"
    And I should see "Study plan" in the "ADM-P2" "table_row"
    And I should see "Laura Gómez" in the "ADM-P2" "table_row"
    And "Review ADM-P2 · Plan ADM-P2 (ficticio) (revision 1)" "link" should exist
    And I click on "Withdraw ADM-P2 · Plan ADM-P2 (ficticio) (revision 1)" "link"
    And I press "Withdraw from review"
    And I should see "Required"
    And I set the field "Reason" to "Falta un curso (ficticio)"
    And I press "Withdraw from review"
    And I should see "Withdrawn from review: it is in draft again."
    And I click on "Approval and verification" "link"
    And I should see "Falta un curso (ficticio)"
    And I open the Syllabus approvals inbox
    And I should see "Nothing is pending approval in your units."
    And I am on the Syllabus plans page of "101"
    And I follow "ADM-P2"
    And I press "Submit for review"
    And I press "Submit for review"
    And I press "Return"
    And I set the field "Observations" to "Reformular el nivel 5 (ficticio)"
    And I press "Return"
    And I should see "Returned to its author."
    And I click on "Approval and verification" "link"
    And I should see "Reformular el nivel 5 (ficticio)"
    And "Add course" "button" should exist
