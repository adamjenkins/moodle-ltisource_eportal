@ltisource @ltisource_eportal
Feature: Organisation codes per course category
  In order to send the right deployment_id for each school
  As a manager
  I need to set the school code of a school's course category

  Background:
    Given the following "categories" exist:
      | name          | category | idnumber |
      | Board         | 0        | BOARD    |
      | First Primary | BOARD    | SCH1     |
    And the following "users" exist:
      | username |
      | manager1 |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | manager1 | manager | System       |           |

  Scenario: Save a valid school code
    Given I log in as "manager1"
    And I am on the eportal organisation codes page for category "SCH1"
    When I set the following fields to these values:
      | School name | First Primary |
      | School code | B148210000013 |
    And I press "Save changes"
    Then I should see "The organisation codes have been saved."
    And I should see "B148210000013" in the "Codes used for launches from this category" "table"

  Scenario: A wrong check digit is saved with a warning
    Given I log in as "manager1"
    And I am on the eportal organisation codes page for category "SCH1"
    When I set the field "School code" to "C113210000010"
    And I press "Save changes"
    Then I should see "the check digit does not match"
    And I should see "C113210000010" in the "Codes used for launches from this category" "table"

  Scenario: A malformed school code is refused
    Given I log in as "manager1"
    And I am on the eportal organisation codes page for category "SCH1"
    When I set the field "School code" to "X1234"
    And I press "Save changes"
    Then I should see "This is not a valid school code."

  Scenario: A subcategory inherits the codes of its parent
    Given the following "ltisource_eportal > orgs" exist:
      | category | municipalitycode |
      | BOARD    | 141003           |
    And I log in as "manager1"
    When I am on the eportal organisation codes page for category "SCH1"
    Then I should see "141003" in the "Codes used for launches from this category" "table"
    And I should see "inherited from the parent category"
