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
 * Full IMS role URIs per the 標準モデル (RELATIONS.md §1.5; V6 p.49, 資料4 p.140-142).
 *
 * Short forms and Moodle's Administrator roles are never produced (decision D-4).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class roles {
    /** @var string Institution role: student. */
    public const INST_STUDENT = 'http://purl.imsglobal.org/vocab/lis/v2/institution/person#Student';
    /** @var string Institution role: faculty. */
    public const INST_FACULTY = 'http://purl.imsglobal.org/vocab/lis/v2/institution/person#Faculty';
    /** @var string Institution role: staff. */
    public const INST_STAFF = 'http://purl.imsglobal.org/vocab/lis/v2/institution/person#Staff';
    /** @var string Membership role: learner. */
    public const MEMB_LEARNER = 'http://purl.imsglobal.org/vocab/lis/v2/membership#Learner';
    /** @var string Membership role: instructor. */
    public const MEMB_INSTRUCTOR = 'http://purl.imsglobal.org/vocab/lis/v2/membership#Instructor';

    /**
     * Full role URIs for the user in this context.
     *
     * | Account | eportalrole      | $instructor | Roles                     |
     * | S       | student or unset | false       | Student, Learner          |
     * | S       | teacher          | any         | Faculty, Instructor       |
     * | S       | student or unset | true        | Faculty, Instructor       |
     * | B or P  | any              | any         | Staff + Instructor/Learner|
     *
     * @param int $userid
     * @param \context $context the launch context (kept for future role mapping; 0.1.0 uses the fixed table)
     * @param bool $instructor the caller's own "is instructor here" decision
     * @return string[] sorted
     */
    public static function get_role_uris(int $userid, \context $context, bool $instructor): array {
        $profile = identity::get_profile($userid);

        if ($profile->accounttype === identity::ACCOUNT_MUNICIPALITY || $profile->accounttype === identity::ACCOUNT_PREFECTURE) {
            $uris = [self::INST_STAFF, $instructor ? self::MEMB_INSTRUCTOR : self::MEMB_LEARNER];
        } else if ($profile->role === 'teacher' || $instructor) {
            $uris = [self::INST_FACULTY, self::MEMB_INSTRUCTOR];
        } else {
            $uris = [self::INST_STUDENT, self::MEMB_LEARNER];
        }
        sort($uris);
        return $uris;
    }
}
