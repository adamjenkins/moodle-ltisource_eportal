@ltisource @ltisource_eportal @mod_lti @javascript
Feature: Launch LTI 1.3 tools under the learning e-portal profile
  In order to give tools the national user identifier and the school's deployment_id
  As a student or teacher
  I need launches of opted-in tools to follow the 学習eポータル標準モデル

  Background:
    Given the following "categories" exist:
      | name               | category | idnumber |
      | First Primary      | 0        | SCH1     |
    And the following "courses" exist:
      | fullname | shortname | category |
      | Class 6-1 | C1       | SCH1     |
    And the following "users" exist:
      | username | firstname | lastname | idnumber | email                |
      | student1 | Taro      | Yamada   | S0001    | student1@example.com |
      | teacher1 | Hanako    | Suzuki   | T0001    | teacher1@example.com |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | student1 | C1     | student        |
      | teacher1 | C1     | editingteacher |
    And the following "ltisource_eportal > orgs" exist:
      | category | schoolcode    |
      | SCH1     | B148210000013 |
    And the following "ltisource_eportal > profiles" exist:
      | user     | uuid                                 | eportalrole | eportalgrade | eportalpreferredfamily | eportalpreferredgiven |
      | student1 | b331f313-3f8f-11eb-9630-6eb233e8f309 | student     | P6           | Yama                   | Taa                   |
      | teacher1 | afa038a9-4717-11eb-ba87-6b492f12c9ba | teacher     |              |                        |                       |
    And the following "ltisource_eportal > test tools" exist:
      | name       |
      | Drill tool |
    And the following "mod_lti > tool instances" exist:
      | name  | tool       | course |
      | Drill | Drill tool | C1     |

  Scenario: A student launch sends the UUID, the school deployment_id and learner roles
    Given the following "ltisource_eportal > tool policies" exist:
      | tool       | enabled | sendname | sendgrade |
      | Drill tool | 1       | 1        | 1         |
    And I log in as "student1"
    When I launch the "Drill" external tool activity
    Then the launched claim "sub" should be "b331f313-3f8f-11eb-9630-6eb233e8f309"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/deployment_id" should be "S_B148210000013"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/roles" should match "~^\[\W*http://purl\.imsglobal\.org/vocab/lis/v2/institution/person#Student\W+http://purl\.imsglobal\.org/vocab/lis/v2/membership#Learner\W*\]$~"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/custom" should match "/grade\W+P6/"
    And the launched claim "family_name" should be "Yama"
    And the launched claim "given_name" should be "Taa"
    And the launched claim "email" should be empty
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/lis" should not match "/S0001/"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/ext" should not match "/student1/"
    # Known limitation of Moodle 5.3 core (mod/lti/locallib.php lti_build_login_request): the login request still carries Moodle's tool type id.
    And the launched claim "login:lti_deployment_id" should match "/^\d+$/"

  Scenario: A teacher launch sends faculty and instructor roles and no optional data
    Given the following "ltisource_eportal > tool policies" exist:
      | tool       | enabled |
      | Drill tool | 1       |
    And I log in as "teacher1"
    When I launch the "Drill" external tool activity
    Then the launched claim "sub" should be "afa038a9-4717-11eb-ba87-6b492f12c9ba"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/deployment_id" should be "S_B148210000013"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/roles" should match "~^\[\W*http://purl\.imsglobal\.org/vocab/lis/v2/institution/person#Faculty\W+http://purl\.imsglobal\.org/vocab/lis/v2/membership#Instructor\W*\]$~"
    And the launched claim "family_name" should be empty
    And the launched claim "given_name" should be empty
    And the launched claim "name" should be empty

  Scenario: With the profile off, the launch is Moodle's default
    Given I log in as "student1"
    When I launch the "Drill" external tool activity
    Then the launched claim "sub" should match "/^\d+$/"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/deployment_id" should match "/^\d+$/"

  Scenario: A Deep Linking request carries the teacher's UUID and the school deployment_id
    Given the following "ltisource_eportal > tool policies" exist:
      | tool       | enabled |
      | Drill tool | 1       |
    And I log in as "teacher1"
    When I start a deep linking request to the "Drill tool" tool in course "C1"
    Then the launched claim "https://purl.imsglobal.org/spec/lti/claim/message_type" should be "LtiDeepLinkingRequest"
    And the launched claim "sub" should be "afa038a9-4717-11eb-ba87-6b492f12c9ba"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/deployment_id" should be "S_B148210000013"
    And the launched claim "https://purl.imsglobal.org/spec/lti/claim/roles" should match "/membership#Instructor/"
