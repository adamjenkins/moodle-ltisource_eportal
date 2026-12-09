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

namespace ltisource_eportal\local;

use ltisource_eportal\claim_builder;
use ltisource_eportal\identity;
use ltisource_eportal\tool_policy;

/**
 * The before_launch logic for mod_lti tools (mod/lti/locallib.php:621-636 merges the result
 * before the id_token is signed).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class launch_adapter {
    /**
     * Parameters to merge into a mod_lti launch.
     *
     * Returns [] (Moodle's default launch, unchanged) when the user is not logged in, the tool type
     * cannot be found, the type is not LTI 1.3, or the type's policy is off.
     *
     * @param \stdClass $instance the lti record plus cmid; for Deep Linking a stub with only ->course
     * @param string $endpoint the tool URL
     * @param array $requestparams the parameters mod_lti built so far
     * @return array
     */
    public static function before_launch($instance, string $endpoint, array $requestparams): array {
        global $CFG, $USER;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');

        if (!isloggedin() || isguestuser()) {
            return [];
        }
        $isdeeplinking = empty($instance->cmid) && empty($instance->id);
        $type = self::find_type($instance, $endpoint, $isdeeplinking);
        if (!$type || $type->ltiversion !== LTI_VERSION_1P3) {
            return [];
        }
        $policy = tool_policy::for_lti_type((int) $type->id);
        if (!$policy->enabled) {
            return [];
        }

        if (!$isdeeplinking && !empty($instance->cmid)) {
            $context = \context_module::instance($instance->cmid);
            // The same test core uses for the Instructor role (mod/lti/locallib.php:2175).
            $instructor = has_capability('mod/lti:manage', $context);
        } else if ($isdeeplinking) {
            $context = \context_course::instance($instance->course);
            // Only editors start Deep Linking.
            $instructor = true;
        } else {
            // A resource launch without a course module (not produced by core 5.3, kept safe).
            $context = \context_course::instance($instance->course);
            $instructor = has_capability('moodle/course:manageactivities', $context);
        }

        $claims = (new claim_builder((int) $USER->id, $context, $instructor, $policy))->get_claims(false);
        $params = claim_builder::to_mod_lti_params($claims);

        if (!isset($params['deployment_id'])) {
            // Moodle's type id stays in the claim; record that the profile was incomplete.
            \ltisource_eportal\event\deployment_unresolved::create([
                'relateduserid' => (int) $USER->id,
                'context' => \context_system::instance(),
                'other' => ['typeid' => (int) $type->id, 'contextid' => $context->id],
            ])->trigger();
        }

        // Data minimisation: legal names, username and email never leave in the profile.
        if (!$policy->sendname) {
            foreach (['lis_person_name_given', 'lis_person_name_family', 'lis_person_name_full'] as $key) {
                if (array_key_exists($key, $requestparams)) {
                    $params[$key] = '';
                }
            }
        }
        foreach (['ext_user_username', 'lis_person_contact_email_primary'] as $key) {
            if (array_key_exists($key, $requestparams)) {
                $params[$key] = '';
            }
        }

        // Submission review launches: for_user carries the reviewed user's id.
        if (
            $policy->subjectmode === tool_policy::SUBJECT_UUID && !empty($requestparams['for_user_id'])
                && ctype_digit((string) $requestparams['for_user_id'])
        ) {
            $params['for_user_id'] = identity::get_or_create_uuid((int) $requestparams['for_user_id']);
        }

        return $params;
    }

    /**
     * The lti_types record for the launch.
     *
     * Resource link: lti_get_instance_type($instance) (mod/lti/locallib.php:463). Deep Linking: the
     * stub has no type id, so lti_get_tool_by_url_match($endpoint, course) (locallib.php:2406) is
     * tried first. Both through lti_compat, which uses core_ltix on Moodle 6.0. When the request is the OIDC authorisation request
     * (mod/lti/auth.php has already checked client_id against the type, auth.php:76-81) and
     * client_id names a different LTI 1.3 type, that type wins: a URL match can pick the wrong one
     * when two types share a domain.
     *
     * @param \stdClass $instance
     * @param string $endpoint
     * @param bool $isdeeplinking
     * @return \stdClass|null
     */
    private static function find_type($instance, string $endpoint, bool $isdeeplinking): ?\stdClass {
        global $DB;

        if (!$isdeeplinking) {
            $type = lti_compat::get_instance_type($instance);
            return $type ?: null;
        }
        $courseid = isset($instance->course) ? (int) $instance->course : null;
        $type = $endpoint !== '' ? lti_compat::get_tool_by_url_match($endpoint, $courseid) : null;
        $clientid = optional_param('client_id', '', PARAM_TEXT);
        if ($clientid !== '') {
            $byclient = $DB->get_records(
                'lti_types',
                ['clientid' => $clientid, 'ltiversion' => LTI_VERSION_1P3],
                'id ASC',
                '*',
                0,
                2
            );
            if (count($byclient) === 1) {
                $candidate = reset($byclient);
                if (!$type || (int) $type->id !== (int) $candidate->id) {
                    $type = $candidate;
                }
            }
        }
        return $type ?: null;
    }
}
