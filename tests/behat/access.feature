@ltisource @ltisource_eportal
Feature: Learning e-portal pages refuse users without the capability for that record
  In order to keep national identifiers and organisation codes safe
  As a site
  I need each page to check the capability in the context of the record it shows

  Background:
    Given the following "categories" exist:
      | name           | category | idnumber |
      | Board          | 0        | BOARD    |
      | First Primary  | BOARD    | SCH1     |
      | Second Primary | BOARD    | SCH2     |
    And the following "users" exist:
      | username | firstname | lastname |
      | catmgr1  | Cat       | Manager  |
      | teacher1 | Hanako    | Suzuki   |
      | manager1 | Site      | Manager  |
      | student1 | Taro      | Yamada   |
    And the following "role assigns" exist:
      | user     | role    | contextlevel | reference |
      | catmgr1  | manager | Category     | SCH1      |
      | manager1 | manager | System       |           |
    And the following "ltisource_eportal > profiles" exist:
      | user     | eportalschoolcode | eportalrole |
      | student1 | B148210000013     | student     |

  Scenario: A manager of one school's category cannot open another school's codes
    Given I log in as "catmgr1"
    When I am on the eportal organisation codes page for category "SCH1"
    Then I should see "Codes used for launches from this category"
    And I am on the eportal organisation codes page for category "SCH2"
    And I should see "Sorry, but you do not currently have permissions to do that"
    And I should not see "Codes used for launches from this category"

  Scenario: A user without the site capabilities cannot open the tool policies or the roster export
    Given I log in as "teacher1"
    When I am on the eportal tool policies page
    Then I should see "Sorry, but you do not currently have permissions to do that"
    And I am on the eportal roster export page
    And I should see "Sorry, but you do not currently have permissions to do that"
    And I should not see "Download CSV"

  Scenario: A manager can export the roster but cannot assign UUIDs while exporting
    Given I log in as "manager1"
    When I am on the eportal roster export page
    Then I should see "Download CSV"
    And I should not see "Assign a UUID to users who have none"

  Scenario: An administrator may assign UUIDs while exporting
    Given I log in as "admin"
    When I am on the eportal roster export page
    Then I should see "Download CSV"
    And I should see "Assign a UUID to users who have none"
