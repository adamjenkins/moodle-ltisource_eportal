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

use ltisource_eportal\identity;
use ltisource_eportal\org;
use ltisource_eportal\tool_policy;
use ltisource_eportal\user_profile;

/**
 * Data generator for ltisource_eportal (RELATIONS.md §10).
 *
 * Siblings may use it only when ltisource_eportal is installed (guard with \core\plugin_manager).
 * create_test_tool() follows the launch defaults of mod_lti_generator::create_tool_types().
 *
 * @package    ltisource_eportal
 * @copyright  Copyright (c) 2012 Moodlerooms Inc. (http://www.moodlerooms.com)
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ltisource_eportal_generator extends component_generator_base {
    /**
     * Create a user with a 学習eポータル profile.
     *
     * Keys of $profile:
     * - any user_profile::FIELD_* shortname (e.g. 'eportalschoolcode' => 'B148210000013');
     * - 'uuid': a UUID to assign (source 'oneroster'), false for none; default a new v4 UUID;
     * - any other key is passed to the core user generator (firstname, username …).
     *
     * @param array $profile
     * @return stdClass the user record, with ->uuid (string|null)
     */
    public function create_eportal_user(array $profile = []): stdClass {
        $fields = array_intersect_key($profile, array_flip(user_profile::writable_fields()));
        $uuid = array_key_exists('uuid', $profile) ? $profile['uuid'] : null;
        $userdata = array_diff_key($profile, $fields, ['uuid' => true]);

        $user = $this->datagenerator->create_user($userdata);
        if ($fields) {
            identity::set_profile((int) $user->id, $fields);
        }
        if ($uuid === null) {
            $user->uuid = identity::get_or_create_uuid((int) $user->id);
        } else if ($uuid === false) {
            $user->uuid = null;
        } else {
            identity::assign_uuid((int) $user->id, (string) $uuid, identity::SOURCE_ROSTER);
            $user->uuid = strtolower((string) $uuid);
        }
        return $user;
    }

    /**
     * Set the organisation codes of a category (source 'manual').
     *
     * @param int $categoryid
     * @param array $codes keys from org::CODES
     * @return void
     */
    public function create_org(int $categoryid, array $codes): void {
        org::set_for_category($categoryid, $codes, 'manual');
    }

    /**
     * Behat entry for "ltisource_eportal > orgs": ['categoryid' => …, codes …].
     *
     * @param array $data
     * @return void
     */
    public function create_behat_org(array $data): void {
        $categoryid = (int) $data['categoryid'];
        unset($data['categoryid']);
        $this->create_org($categoryid, $data);
    }

    /**
     * Behat entry for "ltisource_eportal > profiles": ['userid' => …, 'uuid' => …, FIELD_* …].
     *
     * @param array $data
     * @return void
     */
    public function create_profile(array $data): void {
        $userid = (int) $data['userid'];
        if (!empty($data['uuid'])) {
            identity::assign_uuid($userid, (string) $data['uuid'], identity::SOURCE_ROSTER);
        }
        $fields = array_intersect_key($data, array_flip(user_profile::writable_fields()));
        if ($fields) {
            identity::set_profile($userid, $fields);
        }
    }

    /**
     * Store a tool policy. Keys: typeid, enabled, subjectmode, sendname, sendgrade, sendclassname.
     *
     * @param array $data
     * @return void
     */
    public function create_tool_policy(array $data): void {
        tool_policy::save_for_lti_type((int) $data['typeid'], new tool_policy(
            enabled: !empty($data['enabled']),
            subjectmode: $data['subjectmode'] ?? tool_policy::SUBJECT_UUID,
            sendname: !empty($data['sendname']),
            sendgrade: !empty($data['sendgrade']),
            sendclassname: !empty($data['sendclassname']),
        ));
    }

    /**
     * Create an LTI 1.3 tool type whose login and launch URLs are the plugin's Behat fixture tool
     * (tests/fixtures/lti13_tool.php), which shows the decoded id_token claims.
     *
     * @param array $data 'name' (required), optional 'course' id, 'clientid'
     * @return int lti_types.id
     */
    public function create_test_tool(array $data): int {
        global $CFG;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');

        $toolurl = (new moodle_url('/mod/lti/source/eportal/tests/fixtures/lti13_tool.php'))->out(false);
        $type = (object) [
            'name' => $data['name'],
            'baseurl' => $toolurl,
            'state' => LTI_TOOL_STATE_CONFIGURED,
            'ltiversion' => LTI_VERSION_1P3,
            'clientid' => $data['clientid'] ?? ('eportaltest-' . random_string(10)),
            'coursevisible' => LTI_COURSEVISIBLE_ACTIVITYCHOOSER,
        ];
        if (!empty($data['course'])) {
            $type->course = (int) $data['course'];
        }
        $config = (object) [
            'lti_toolurl' => $toolurl,
            'lti_initiatelogin' => (new moodle_url($toolurl, ['action' => 'login']))->out(false),
            'lti_redirectionuris' => $toolurl,
            'lti_toolurl_ContentItemSelectionRequest' => $toolurl,
            'lti_contentitem' => 1,
            'lti_keytype' => LTI_JWK_KEYSET,
            'lti_publickeyset' => (new moodle_url($toolurl, ['action' => 'jwks']))->out(false),
            'lti_launchcontainer' => LTI_LAUNCH_CONTAINER_REPLACE_MOODLE_WINDOW,
            'lti_sendname' => LTI_SETTING_ALWAYS,
            'lti_sendemailaddr' => LTI_SETTING_ALWAYS,
            'lti_acceptgrades' => LTI_SETTING_NEVER,
            'lti_coursevisible' => LTI_COURSEVISIBLE_ACTIVITYCHOOSER,
        ];
        return (int) lti_add_type($type, $config);
    }
}
