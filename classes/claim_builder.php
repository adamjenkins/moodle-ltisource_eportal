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

namespace ltisource_eportal;

use ltisource_eportal\exception\deployment_unresolved;

/**
 * Builds the 標準モデル identity claims of an LTI 1.3 id_token (RELATIONS.md §1.4, §2.2).
 *
 * Used by mod_lti launches (through before_launch) and by mod_mexcbt, which signs its own tokens.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class claim_builder {
    /** @var string Roles claim. */
    public const CLAIM_ROLES = 'https://purl.imsglobal.org/spec/lti/claim/roles';
    /** @var string Deployment id claim. */
    public const CLAIM_DEPLOYMENT_ID = 'https://purl.imsglobal.org/spec/lti/claim/deployment_id';
    /** @var string Custom claim. */
    public const CLAIM_CUSTOM = 'https://purl.imsglobal.org/spec/lti/claim/custom';

    /**
     * Constructor.
     *
     * @param int $userid the launching user
     * @param \context $context the launch context (module or course)
     * @param bool $instructor the caller's own "is instructor here" decision
     * @param tool_policy $policy what the launch may disclose
     */
    public function __construct(
        /** @var int the launching user */
        private int $userid,
        /** @var \context the launch context (module or course) */
        private \context $context,
        /** @var bool the caller's own "is instructor here" decision */
        private bool $instructor,
        /** @var tool_policy what the launch may disclose */
        private tool_policy $policy,
    ) {
    }

    /**
     * JWT claims keyed by their full claim names, for direct use in an id_token.
     *
     * - 'sub' => UUID (assigned on demand); omitted when the policy's subject mode is 'moodle';
     * - roles => string[] of full URIs;
     * - deployment_id => string, omitted when it cannot be resolved;
     * - 'name'/'given_name'/'family_name' => display names, only when the policy allows ('' when
     *   unregistered [GT-5]);
     * - custom => ['grade' => …, 'classname' => …], only the keys the policy allows ('' when
     *   unregistered [GT-5]); omitted when the policy allows neither.
     *
     * @param bool $requiredeployment throw when deployment_id cannot be resolved
     * @return array
     * @throws deployment_unresolved
     */
    public function get_claims(bool $requiredeployment = false): array {
        $claims = [];
        if ($this->policy->subjectmode === tool_policy::SUBJECT_UUID) {
            $claims['sub'] = identity::get_or_create_uuid($this->userid);
        }
        $claims[self::CLAIM_ROLES] = roles::get_role_uris($this->userid, $this->context, $this->instructor);

        $deploymentid = deployment::get_deployment_id($this->userid, $this->context);
        if ($deploymentid !== null) {
            $claims[self::CLAIM_DEPLOYMENT_ID] = $deploymentid;
        } else if ($requiredeployment) {
            throw new deployment_unresolved("No deployment_id for user {$this->userid} in context {$this->context->id}");
        }

        if ($this->policy->sendname || $this->policy->sendgrade || $this->policy->sendclassname) {
            $profile = identity::get_profile($this->userid);
            if ($this->policy->sendname) {
                $family = (string) $profile->preferredfamily;
                $given = (string) $profile->preferredgiven;
                $claims['name'] = trim($family . ' ' . $given);
                $claims['given_name'] = $given;
                $claims['family_name'] = $family;
            }
            $custom = [];
            if ($this->policy->sendgrade) {
                $custom['grade'] = (string) $profile->grade;
            }
            if ($this->policy->sendclassname) {
                $custom['classname'] = (string) $profile->classname;
            }
            if ($custom) {
                $claims[self::CLAIM_CUSTOM] = $custom;
            }
        }
        return $claims;
    }

    /**
     * Custom keys of a MEXCBT test-review launch [V6 p.55; 資料6]: the examinee's UUID and roles.
     *
     * @param int $examineeuserid
     * @param \context $context
     * @return array ['for_user_id' => UUID, 'for_roles' => string[]]
     */
    public static function get_review_custom(int $examineeuserid, \context $context): array {
        return [
            'for_user_id' => identity::get_or_create_uuid($examineeuserid),
            'for_roles' => roles::get_role_uris($examineeuserid, $context, false),
        ];
    }

    /**
     * Translate get_claims() output to mod_lti request parameter names for before_launch
     * (mapping table lti_get_jwt_claim_mapping(), mod/lti/locallib.php:128-454).
     *
     * lis_person_sourcedid is always blanked (D-5): Moodle sends the user's idnumber and a
     * callback cannot remove a key.
     *
     * @param array $claims
     * @return array
     */
    public static function to_mod_lti_params(array $claims): array {
        $params = ['lis_person_sourcedid' => ''];
        if (isset($claims['sub'])) {
            $params['user_id'] = (string) $claims['sub'];
        }
        if (isset($claims[self::CLAIM_ROLES])) {
            $params['roles'] = implode(',', (array) $claims[self::CLAIM_ROLES]);
        }
        if (isset($claims[self::CLAIM_DEPLOYMENT_ID])) {
            $params['deployment_id'] = (string) $claims[self::CLAIM_DEPLOYMENT_ID];
        }
        $names = ['name' => 'lis_person_name_full', 'given_name' => 'lis_person_name_given',
            'family_name' => 'lis_person_name_family'];
        foreach ($names as $claim => $param) {
            if (array_key_exists($claim, $claims)) {
                $params[$param] = (string) $claims[$claim];
            }
        }
        if (isset($claims[self::CLAIM_CUSTOM]) && is_array($claims[self::CLAIM_CUSTOM])) {
            foreach ($claims[self::CLAIM_CUSTOM] as $key => $value) {
                $params['custom_' . $key] = is_scalar($value) ? (string) $value : json_encode($value);
            }
        }
        return $params;
    }
}
