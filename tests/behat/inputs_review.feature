@local @local_syllabus @local_syllabus_ins @ins
Feature: Review of the academic inputs with the rubric of sufficiency
  In order to approve only the inputs that are sufficient for the virtualization
  As the academic lead of the unit
  I need to return a delivery with the rubric and its observations, and approve it later with the five criteria sufficient

  Background:
    Given the Syllabus pilot catalogues are verified
    And the Syllabus pilot case exists
    And the Syllabus syllabus of "10401" is complete for "pilot_andres"
    And the Syllabus syllabus of "10401" is current
    And the following Syllabus assignments exist:
      | user         | role        | unit | subject | start | end |
      | pilot_julian | inputcollab | 104  | 10401   | -10   | 30  |
    And the Syllabus delivery of "10401" started by "pilot_andres" is submitted by "pilot_julian"

  @hu_ins_08 @hu_ins_09 @cierre
  Scenario: CA-INS-08.1 CA-INS-08.2 CA-INS-09.1 CA-INS-09.5 The delivery is returned with observations and then approved with the rubric
    Given I log in as "pilot_andres"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    And I should see "Pending approval"
    When I press "Return"
    And I set the following fields to these values:
      | rubric_coverage       | Sufficient                                  |
      | rubric_rigor          | Sufficient                                  |
      | rubric_coherence      | Partial                                     |
      | rubricnotes_coherence | Falta relacionar el tema con el RAP (ficticio). |
      | rubric_intention      | Sufficient                                  |
      | rubric_grounding      | Sufficient                                  |
      | note                  | Ajustar la coherencia curricular (ficticio). |
    And I press "Return"
    Then I should see "Returned to its author."
    And I should see "Draft"
    And I log out
    And I log in as "pilot_julian"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    And I should see "Last return"
    And I should see "Principal cause: curricular coherence"
    And I should see "Ajustar la coherencia curricular (ficticio)."
    And I should see "Falta relacionar el tema con el RAP (ficticio)." in the "Curricular coherence" "table_row"
    And I should see "Partial" in the "Curricular coherence" "table_row"
    And I press "Submit for review"
    And I press "Submit for review"
    And I should see "Submitted for review."
    And I log out
    And I log in as "pilot_andres"
    And I am on the Syllabus inputs of "10401"
    And I follow "Open the delivery · 10401A r1"
    And I press "Approve"
    And I set the following fields to these values:
      | rubric_coverage  | Partial    |
      | rubric_rigor     | Sufficient |
      | rubric_coherence | Sufficient |
      | rubric_intention | Sufficient |
      | rubric_grounding | Sufficient |
    And I press "Approve"
    And I should see "A delivery is approved only with the five criteria in sufficient."
    And I set the field "rubric_coverage" to "Sufficient"
    And I press "Approve"
    And I should see "Approved."
    And I should see "Sufficient in the five criteria"
