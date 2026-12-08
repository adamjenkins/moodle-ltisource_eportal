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

use ltisource_eportal\local\profile_fields;

/**
 * Event observers: UUID immutability and clean-up.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * After a user is created or updated, put the UUID mirror back to the table value.
     *
     * "Locked" profile fields stay editable for holders of moodle/user:update
     * (user/profile/lib.php:285-295), so an administrator or a CSV upload can change the mirror.
     * The table wins: a differing mirror is rewritten, a mirror without a table row is cleared.
     *
     * @param \core\event\base $event user_updated or user_created
     * @return void
     */
    public static function user_updated(\core\event\base $event): void {
        global $DB;

        $userid = (int) $event->relateduserid ?: (int) $event->objectid;
        if ($userid <= 0 || !$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
            return;
        }
        $mirror = profile_fields::get_values($userid)[profile_fields::UUID] ?? null;
        $truth = identity::get_uuid($userid);
        if ($mirror === $truth) {
            return;
        }
        // Emptied or changed: restore the table value. Set without a table row: clear it.
        identity::write_mirror($userid, $truth);
        identity::log($userid, $truth ?? \core_text::substr((string) $mirror, 0, 36), 'revert', null, null);

        event\uuid_tamper_reverted::create([
            'relateduserid' => $userid,
            'context' => \context_system::instance(),
        ])->trigger();
    }

    /**
     * When a user is deleted, delete the UUID row and log it.
     *
     * Core deletes the user's profile data itself. The log rows, including the new 'delete' row,
     * are kept as the audit record of which national identifier was held by whom: UUIDs follow a
     * child across schools and should not be rewritten (V6 p.22-23, p.79). They are not purged
     * automatically; README.md documents this. While the user exists, a privacy deletion request
     * removes them.
     *
     * @param \core\event\user_deleted $event
     * @return void
     */
    public static function user_deleted(\core\event\user_deleted $event): void {
        global $DB;

        $userid = (int) $event->objectid;
        $row = $DB->get_record('ltisource_eportal_uuid', ['userid' => $userid]);
        if (!$row) {
            return;
        }
        $DB->delete_records('ltisource_eportal_uuid', ['id' => $row->id]);
        identity::log($userid, $row->uuid, 'delete', $row->source, null);
    }

    /**
     * When a course category is deleted, delete its organisation codes. Core fires this event for
     * each subcategory too (core_course_category::delete_full()).
     *
     * @param \core\event\course_category_deleted $event
     * @return void
     */
    public static function course_category_deleted(\core\event\course_category_deleted $event): void {
        global $DB;
        $DB->delete_records('ltisource_eportal_org', ['categoryid' => (int) $event->objectid]);
    }
}
