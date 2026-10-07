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

/**
 * The LTI deployment_id of the 標準モデル: S_/B_/P_ + organisation code (V6 p.50-51; SPEC LTI-5).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class deployment {
    /**
     * The deployment_id for a user in a context.
     *
     * 'S_<schoolcode>' | 'B_<municipalitycode>' | 'P_<prefecturecode>', or null when the needed code
     * cannot be resolved. The account type comes from identity::get_account_type(). The code is the
     * user's own profile field (eportalschoolcode for S, eportalorgcode for B/P) first, then
     * org::resolve_for_context(). User first keeps the account/deployment_id pairing consistent
     * [V6 p.50 D].
     *
     * @param int $userid
     * @param \context $context
     * @return string|null
     */
    public static function get_deployment_id(int $userid, \context $context): ?string {
        $profile = identity::get_profile($userid);
        $type = $profile->accounttype;

        $code = match ($type) {
            identity::ACCOUNT_MUNICIPALITY, identity::ACCOUNT_PREFECTURE => $profile->orgcode,
            default => $profile->schoolcode,
        };
        if ($code === null || $code === '') {
            $org = org::resolve_for_context($context);
            $code = match ($type) {
                identity::ACCOUNT_MUNICIPALITY => $org->municipalitycode,
                identity::ACCOUNT_PREFECTURE => $org->prefecturecode,
                default => $org->schoolcode,
            };
        }
        if ($code === null || $code === '') {
            return null;
        }
        $id = $type . '_' . $code;
        // LTI Core §5.3.3: at most 255 ASCII characters.
        if (strlen($id) > 255 || !preg_match('/^[\x21-\x7e]+$/', $id)) {
            return null;
        }
        return $id;
    }
}
