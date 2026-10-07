@ltisource @ltisource_eportal @mod_lti
Feature: Learning e-portal policies per LTI 1.3 tool
  In order to send the national user identifier only to tools that are agreed for it
  As an administrator or manager
  I need to switch the learning e-portal profile on per tool and see its risks

  Background:
    Given the following "ltisource_eportal > test tools" exist:
      | name       |
      | Drill tool |
    And the following "mod_lti > tool types" exist:
      | name       | baseurl                                      | ltiversion | clientid | state | ltiservice_gradesynchronization |
      | Grade tool | /mod/lti/tests/fixtures/tool_provider.php    | 1.3.0      | gradeabc | 1     | 2                               |
    And the following "users" exist:
      | username |
      | manager1 |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: An administrator turns the profile on for a tool
    Given I log in as "admin"
    And I am on the eportal tool policies page
    Then "Drill tool" "table_row" should exist
    And I should see "Off" in the "Drill tool" "table_row"
    And I should see "Follows the site default" in the "Drill tool" "table_row"
    When I click on "Edit" "link" in the "Drill tool" "table_row"
    And I set the field "Use the learning e-portal profile" to "1"
    And I set the field "Grade code" to "1"
    And I press "Save changes"
    Then I should see "The policy has been saved."
    And I should see "On" in the "Drill tool" "table_row"
    And I should see "Grade code" in the "Drill tool" "table_row"

  Scenario: A tool that uses Moodle's grade services is flagged
    Given the following "ltisource_eportal > tool policies" exist:
      | tool       | enabled |
      | Grade tool | 1       |
    And I log in as "manager1"
    When I am on the eportal tool policies page
    Then I should see "This tool uses Moodle's grade services (AGS)" in the "Grade tool" "table_row"
    And I should see "lti_deployment_id"
