<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings for ltisource_eportal.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

$string['code'] = 'Code';
$string['coursetoolnodefault'] = 'This tool was added in a course. The site default does not apply to tools added in a course: the learning e-portal profile stays off for this tool until you save a policy for it here.';
$string['coursetooloff'] = 'Added in a course: off until it has its own policy';
$string['defaultenabled'] = 'Use the learning e-portal profile by default';
$string['defaultenabled_desc'] = 'Applies to LTI 1.3 tool types added at site level that have no policy of their own. Tools that teachers add in a course never follow this default: they stay off until a policy is saved for them. Leave this off: a tool that receives the UUID as its user identifier can no longer send grades or read the participant list through Moodle\'s own grade and membership services. Turn the profile on per tool on the tool policies page instead.';
$string['defaultmunicipalitycode'] = 'Default municipality code';
$string['defaultmunicipalitycode_desc'] = '全国地方公共団体コード (5 digits, or 6 with the check digit). Used for B_ deployment ids when neither the user nor the course category has one.';
$string['defaultprefecturecode'] = 'Default prefecture code';
$string['defaultprefecturecode_desc'] = '2-digit prefecture code, or the 6-digit 団体コード. Used for P_ deployment ids when neither the user nor the course category has one.';
$string['defaultschoolcode'] = 'Default school code';
$string['defaultschoolcode_desc'] = '文科省学校コード of the school (13 characters, or 12 without the check digit). For a site that serves one school; with several schools, set the code on each school\'s course category instead.';
$string['defaultsendclassname'] = 'Send the main class name by default';
$string['defaultsendclassname_desc'] = 'Default for site-level tools with no policy of their own: send the custom claim classname (主所属クラス名).';
$string['defaultsendgrade'] = 'Send the grade code by default';
$string['defaultsendgrade_desc'] = 'Default for site-level tools with no policy of their own: send the custom claim grade (学年コード, e.g. P3).';
$string['defaultsendname'] = 'Send display names by default';
$string['defaultsendname_desc'] = 'Default for site-level tools with no policy of their own: send the display name (表示氏名) as name, given_name and family_name. Legal names are never sent while the profile is on.';
$string['disclosed'] = 'Optional data sent';
$string['editpolicy'] = 'Learning e-portal policy: {$a}';
$string['effectivecodes'] = 'Codes used for launches from this category';
$string['eportal:exportroster'] = 'Download the UUID roster';
$string['eportal:manageorg'] = 'Manage the learning e-portal organisation codes of a course category';
$string['eportal:managetools'] = 'Manage the learning e-portal policies of external tools';
$string['eportal:manageuuid'] = 'Assign user identifiers (UUID) while exporting the roster';
$string['error:deploymentunresolved'] = 'No deployment_id can be built for this user: there is no school code, municipality code or prefecture code for the user, the course category or the site.';
$string['error:invalidcode_boardcode'] = 'The board of education code must be 6 digits.';
$string['error:invalidcode_municipalitycode'] = 'The municipality code must be 5 or 6 digits.';
$string['error:invalidcode_name'] = 'The school name is too long (255 characters at most).';
$string['error:invalidcode_prefecturecode'] = 'The prefecture code must be 2 or 6 digits.';
$string['error:invalidcode_schoolcode'] = 'This is not a valid school code. It has 13 characters (12 without the check digit): school type (e.g. B1), prefecture number (2 digits), establishment type (1-3), 7-digit school number and check digit.';
$string['error:notlti13'] = 'Learning e-portal policies apply to LTI 1.3 tools only.';
$string['error:uuidconflict'] = 'The user identifier (UUID) could not be set: the user already has a different UUID, or the UUID belongs to another user. Nothing was changed.';
$string['event:deployment_unresolved'] = 'Learning e-portal deployment_id not resolved';
$string['event:org_updated'] = 'Learning e-portal organisation codes updated';
$string['event:roster_exported'] = 'UUID roster exported';
$string['event:uuid_assigned'] = 'User identifier (UUID) assigned';
$string['event:uuid_replaced'] = 'User identifier (UUID) replaced';
$string['event:uuid_tamper_reverted'] = 'Change to the user identifier (UUID) reverted';
$string['export:createmissing'] = 'Assign a UUID to users who have none';
$string['export:createmissing_help'] = 'Users without a user identifier are normally left out of the file. Tick this to give each of them a new version 4 UUID first (the assignment is logged). Do this only when the school administration system does not issue the UUIDs itself. Only users who may assign user identifiers (administrators by default) see this option.';
$string['export:download'] = 'Download CSV';
$string['export:includeemail'] = 'Include e-mail addresses';
$string['export:includeemail_help'] = 'The email column is optional in the roster format. It is left empty unless you tick this.';
$string['export:includesuspended'] = 'Include suspended users';
$string['export:includesuspended_help'] = 'Suspended accounts, for example students who have left the school and were suspended by the roster import, are normally left out of the file. Tick this to include them.';
$string['export:noschools'] = 'No user has a school code yet. School codes are set by the roster import (tool_oneroster) or in the users\' profiles.';
$string['export:skipped'] = '{$a} users without a UUID were left out.';
$string['exportroster'] = 'UUID roster export';
$string['exportroster_desc'] = 'Download the roster CSV of one school in the format of the 学習eポータル標準モデル (Ver. 6.00, Ⅱ-1.2.1): UTF-8 without BOM, every value in double quotes, one school code per file. Use it to send the UUIDs back to the school administration system. Suspended users are left out unless you include them, and users without a UUID are left out unless you choose to assign them one. A value that starts with =, +, - or @ is written with a leading apostrophe, so that a spreadsheet does not run it as a formula.';
$string['field_eportalaccounttype'] = 'Account type (S school / B municipality / P prefecture)';
$string['field_eportalclassname'] = 'Main class';
$string['field_eportalgrade'] = 'Grade code';
$string['field_eportalorgcode'] = 'Municipality or prefecture code';
$string['field_eportalpreferredfamily'] = 'Display name (family)';
$string['field_eportalpreferredgiven'] = 'Display name (given)';
$string['field_eportalrole'] = 'Roster role';
$string['field_eportalschoolcode'] = 'School code';
$string['field_eportalschoolyear'] = 'Academic year';
$string['field_eportalshussekino'] = 'Attendance number';
$string['field_eportaluuid'] = 'User identifier (UUID)';
$string['followsdefault'] = 'Follows the site default';
$string['inheritedfrom'] = 'Some codes are inherited from the parent category "{$a}".';
$string['knownlimitation_deploymentid'] = 'Known limitation: the deployment_id in the launch token follows the rules of the 学習eポータル標準モデル (S_, B_ or P_ plus the code), but the lti_deployment_id parameter of the login request is still Moodle\'s tool type id. A change to Moodle core is needed to align them.';
$string['knownlimitation_identifiers'] = 'Known limitation: some Moodle data still leaves Moodle under the profile. The login request carries login_hint = the Moodle user id (it only links the login to the launch and is not in the launch token). Custom parameters that use user substitution variables, such as $User.id, $User.username, $Person.sourcedId or $Person.email.primary, are filled in by Moodle core with Moodle\'s own values. When a tool accepts grades, lis_result_sourcedid contains the Moodle user id. Do not configure user substitution variables for tools under the profile.';
$string['nooneroster'] = 'tool_oneroster is not installed: there are no roster UUIDs to copy.';
$string['notooltypes'] = 'There are no LTI 1.3 tool types on this site.';
$string['notset'] = 'Not set';
$string['off'] = 'Off';
$string['on'] = 'On';
$string['org:boardcode'] = 'Board of education code';
$string['org:boardcode_help'] = '文科省「教育委員会コード」, 6 digits. Recorded from the roster; it is not used in deployment_id.';
$string['org:municipalitycode'] = 'Municipality code';
$string['org:municipalitycode_help'] = '全国地方公共団体コード of the municipality (5 digits, or 6 with the check digit). Board of education staff (account type B) launch tools with B_ and this code.';
$string['org:name'] = 'School name';
$string['org:prefecturecode'] = 'Prefecture code';
$string['org:prefecturecode_help'] = '2-digit prefecture code, or the 6-digit 団体コード. Prefectural staff (account type P) launch tools with P_ and this code.';
$string['org:schoolcode'] = 'School code';
$string['org:schoolcode_help'] = '文科省学校コード, 13 characters (12 without the check digit), e.g. B148210000013. Students and teachers of this school launch tools with S_ and this code. A wrong check digit is reported as a warning only.';
$string['orgcodes'] = 'Learning e-portal organisation codes';
$string['orgcodes_desc'] = 'One course category per school. The codes set here apply to every course in this category and its subcategories, unless a subcategory has its own. A user\'s own school code or municipality code in their profile comes first.';
$string['orgsaved'] = 'The organisation codes have been saved.';
$string['orgsavedwithwarning'] = 'The organisation codes have been saved, but please check the school code: {$a}';
$string['pluginname'] = 'Learning e-portal (学習eポータル)';
$string['policy:enabled'] = 'Use the learning e-portal profile';
$string['policy:enabled_help'] = 'When on, launches of this tool send the user identifier (UUID), full role URIs and the deployment_id of the 学習eポータル標準モデル, and Moodle\'s ID number, username and e-mail address are not sent. When off, the launch is exactly Moodle\'s default.';
$string['policy:sendclassname'] = 'Main class name';
$string['policy:sendclassname_help'] = 'Send the custom claim classname. Send it only if the agreement with the tool provider allows it; an empty value is sent when the user has none.';
$string['policy:sendgrade'] = 'Grade code';
$string['policy:sendgrade_help'] = 'Send the custom claim grade (学年コード such as P3). Send it only if the agreement with the tool provider allows it; an empty value is sent when the user has none.';
$string['policy:sendname'] = 'Display name';
$string['policy:sendname_help'] = 'Send the display name (表示氏名) as name, given_name and family_name. Legal names are never sent. This setting overrides the tool\'s own "Share launcher\'s name with the tool" setting: when it is on, display names are sent even if the tool is set to "Never". Send it only if the agreement with the tool provider allows it; an empty value is sent when the user has no display name.';
$string['policy:subjectmode'] = 'User identifier sent as sub';
$string['policy:subjectmode_help'] = 'UUID: the 学習eポータル standard. Moodle user id: keeps Moodle\'s own grade and membership services working for this tool, but the tool does not receive the national identifier.';
$string['policy:subjectmode_moodle'] = 'Moodle user id';
$string['policy:subjectmode_uuid'] = 'UUID';
$string['policyreset'] = 'The tool\'s own policy has been removed.';
$string['policysaved'] = 'The policy has been saved.';
$string['privacy:metadata:core_user'] = 'The plugin stores the learning e-portal profile (UUID mirror, account type, role, school code, grade, main class, attendance number, academic year, display names) in custom user profile fields.';
$string['privacy:metadata:lti_tools'] = 'When the learning e-portal profile is on for an external tool, launches send data to that tool.';
$string['privacy:metadata:lti_tools:classname'] = 'The main class name, if the tool\'s policy allows it.';
$string['privacy:metadata:lti_tools:deployment_id'] = 'The organisation the user belongs to: the account type (S_ school, B_ municipality, P_ prefecture) followed by the school, municipality or prefecture code.';
$string['privacy:metadata:lti_tools:for_user_id'] = 'On a submission review launch, the user identifier (UUID) of the student whose work is reviewed.';
$string['privacy:metadata:lti_tools:grade'] = 'The grade code, if the tool\'s policy allows it.';
$string['privacy:metadata:lti_tools:name'] = 'The display name, if the tool\'s policy allows it.';
$string['privacy:metadata:lti_tools:roles'] = 'The user\'s roles.';
$string['privacy:metadata:lti_tools:sub'] = 'The user identifier (UUID).';
$string['privacy:metadata:org'] = 'Organisation codes of course categories.';
$string['privacy:metadata:org:timemodified'] = 'When the codes were last changed.';
$string['privacy:metadata:org:usermodified'] = 'The user who last changed the codes.';
$string['privacy:metadata:tool'] = 'Learning e-portal policies of external tool types.';
$string['privacy:metadata:tool:timemodified'] = 'When the policy was last changed.';
$string['privacy:metadata:tool:usermodified'] = 'The user who last changed the policy.';
$string['privacy:metadata:uuid'] = 'The user identifier (UUID) of each user.';
$string['privacy:metadata:uuid:source'] = 'Where the UUID came from (this portal, the roster or an administrator).';
$string['privacy:metadata:uuid:timecreated'] = 'When the UUID was assigned.';
$string['privacy:metadata:uuid:timemodified'] = 'When the UUID was last changed.';
$string['privacy:metadata:uuid:userid'] = 'The user.';
$string['privacy:metadata:uuid:uuid'] = 'The UUID.';
$string['privacy:metadata:uuidlog'] = 'Audit log of UUID assignments and changes. It is kept as the audit record of the national identifier, also after the user is deleted; while the user exists, a data deletion request removes it.';
$string['privacy:metadata:uuidlog:action'] = 'What was done (assigned, replaced, reverted, deleted).';
$string['privacy:metadata:uuidlog:actorid'] = 'The user who did it.';
$string['privacy:metadata:uuidlog:reason'] = 'The reason given for a replacement.';
$string['privacy:metadata:uuidlog:source'] = 'Where the UUID came from (this portal, the roster or an administrator).';
$string['privacy:metadata:uuidlog:timecreated'] = 'When it was done.';
$string['privacy:metadata:uuidlog:userid'] = 'The user the UUID belongs to.';
$string['privacy:metadata:uuidlog:uuid'] = 'The UUID concerned.';
$string['profilecategory'] = 'Learning e-portal';
$string['resetpolicy'] = 'Remove this tool\'s own policy (a tool added at site level then follows the site default; a tool added in a course is then off)';
$string['settings:intro'] = 'These settings make Moodle launch external tools (LTI 1.3) the way the 学習eポータル標準モデル Ver. 6.00 requires: the user identifier (UUID) as sub, full role URIs and a deployment_id of S_, B_ or P_ plus the organisation code. Organisation codes are set per course category (one category per school) from the category\'s menu; the codes below are used when a category has none.';
$string['settings:orgheading'] = 'Site organisation codes';
$string['settings:orgheading_desc'] = 'Fallback codes for a site that serves a single school or board of education.';
$string['settings:toolheading'] = 'External tools';
$string['settings:toolheading_desc'] = 'Defaults for LTI 1.3 tool types added at site level that have no policy of their own. Tools added in a course never follow these defaults. Each tool can be set on the "Learning e-portal tool policies" page.';
$string['toolcourse'] = 'Available in';
$string['toolpolicies'] = 'Learning e-portal tool policies';
$string['toolpolicies_desc'] = 'Choose, for each LTI 1.3 tool, whether launches follow the 学習eポータル標準モデル and which optional data the tool may receive. Send optional data only when the agreement with the tool provider allows it.';
$string['tooltype'] = 'Tool';
$string['value'] = 'Value';
$string['warning:ags'] = 'This tool uses Moodle\'s grade services (AGS). With the UUID as sub, its grades will not reach the gradebook.';
$string['warning:nrps'] = 'This tool uses Moodle\'s membership service (NRPS). With the UUID as sub, the participant list it reads will not match its users.';
$string['warning:schoolcodecheckdigit'] = 'the check digit does not match. Please check the code with the school office or MEXT\'s school code list.';
$string['warning:schoolcodeformat'] = 'the format is not that of a 文科省学校コード.';
$string['warning:schoolcodenocheckdigit'] = 'the code has no check digit (12 characters). This is allowed, but typing errors cannot be detected.';
$string['warning:schoolcodetype'] = 'this school type cannot be used for an S_ deployment_id (only 小学校 B1, 中学校 C1, 義務教育学校 C2, 高等学校 D1, 中等教育学校 D2 and 特別支援学校 E1).';
$string['warnings'] = 'Warnings';
