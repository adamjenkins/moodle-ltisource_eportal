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
 * Tests for the UUID immutability observer.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(observer::class)]
final class observer_test extends \advanced_testcase {
    /**
     * Editing the mirror field the way user/editadvanced.php does is reverted, logged and evented.
     */
    public function test_tamper_is_reverted(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/profile/lib.php');
        $this->resetAfterTest();

        $user = $this->getDataGenerator()->create_user();
        $uuid = identity::get_or_create_uuid((int) $user->id);

        // An administrator overwrites the "locked" field (allowed by moodle/user:update).
        $edit = (object) ['id' => $user->id, 'profile_field_eportaluuid' => identity::generate_uuid()];
        profile_save_data($edit);
        $this->assertNotSame($uuid, profile_fields::get_values((int) $user->id)['eportaluuid']);

        // Observers do not run while events are redirected, so call the observer directly.
        $event = \core\event\user_updated::create_from_userid($user->id);
        $sink = $this->redirectEvents();
        observer::user_updated($event);
        $reverted = array_filter($sink->get_events(), fn($e) => $e instanceof event\uuid_tamper_reverted);
        $sink->close();

        $this->assertSame($uuid, profile_fields::get_values((int) $user->id)['eportaluuid']);
        $this->assertSame($uuid, identity::get_uuid((int) $user->id));
        $this->assertCount(1, $reverted);
        $this->assertEquals($user->id, reset($reverted)->relateduserid);
        $this->assertEquals(1, $DB->count_records('ltisource_eportal_uuid_log', ['userid' => $user->id, 'action' => 'revert']));
    }

    /**
     * The observer is registered: a real user_updated event reverts a tampered mirror.
     */
    public function test_observer_registered(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $uuid = identity::get_or_create_uuid((int) $user->id);

        profile_fields::set_values((int) $user->id, ['eportaluuid' => identity::generate_uuid()]);
        \core\event\user_updated::create_from_userid($user->id)->trigger();

        $this->assertSame($uuid, profile_fields::get_values((int) $user->id)['eportaluuid']);
    }

    /**
     * Emptying the mirror is reverted too.
     */
    public function test_emptied_mirror_is_restored(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $uuid = identity::get_or_create_uuid((int) $user->id);

        profile_fields::set_values((int) $user->id, ['eportaluuid' => null]);
        \core\event\user_updated::create_from_userid($user->id)->trigger();

        $this->assertSame($uuid, profile_fields::get_values((int) $user->id)['eportaluuid']);
    }

    /**
     * A mirror value without a table row (e.g. from a CSV upload) is cleared, never adopted.
     */
    public function test_mirror_without_table_row_is_cleared(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        profile_fields::set_values((int) $user->id, ['eportaluuid' => identity::generate_uuid()]);
        \core\event\user_updated::create_from_userid($user->id)->trigger();

        $this->assertArrayNotHasKey('eportaluuid', profile_fields::get_values((int) $user->id));
        $this->assertNull(identity::get_uuid((int) $user->id));
    }

    /**
     * An unchanged mirror causes no log row and no event.
     */
    public function test_no_change_no_event(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        identity::get_or_create_uuid((int) $user->id);

        // Observers do not run while events are redirected, so call the observer directly.
        $event = \core\event\user_updated::create_from_userid($user->id);
        $sink = $this->redirectEvents();
        observer::user_updated($event);
        $reverted = array_filter($sink->get_events(), fn($e) => $e instanceof event\uuid_tamper_reverted);
        $sink->close();

        $this->assertCount(0, $reverted);
        $this->assertEquals(0, $DB->count_records('ltisource_eportal_uuid_log', ['userid' => $user->id, 'action' => 'revert']));
    }

    /**
     * Deleting a user deletes the UUID row and logs the release.
     */
    public function test_user_deleted(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $uuid = identity::get_or_create_uuid((int) $user->id);

        \core\user::delete_user($user);

        $this->assertFalse($DB->record_exists('ltisource_eportal_uuid', ['userid' => $user->id]));
        $this->assertNull(identity::find_userid_by_uuid($uuid));
        $this->assertTrue($DB->record_exists(
            'ltisource_eportal_uuid_log',
            ['userid' => $user->id, 'action' => 'delete', 'uuid' => $uuid]
        ));
    }

    /**
     * Deleting a course category deletes its organisation codes, including those of its
     * subcategories, so that no school code outlives its category.
     */
    public function test_category_deleted_removes_org_codes(): void {
        global $DB;
        $this->resetAfterTest();
        $this->setAdminUser();
        $board = $this->getDataGenerator()->create_category(['name' => 'Board']);
        $school = $this->getDataGenerator()->create_category(['name' => 'School', 'parent' => $board->id]);
        $other = $this->getDataGenerator()->create_category(['name' => 'Other school']);
        org::set_for_category((int) $board->id, ['municipalitycode' => '141003'], 'manual');
        org::set_for_category((int) $school->id, ['schoolcode' => 'B148210000013'], 'manual');
        org::set_for_category((int) $other->id, ['schoolcode' => 'C113210000010'], 'manual');

        \core_course_category::get($board->id)->delete_full(false);

        $this->assertFalse($DB->record_exists('ltisource_eportal_org', ['categoryid' => $board->id]));
        $this->assertFalse($DB->record_exists('ltisource_eportal_org', ['categoryid' => $school->id]));
        $this->assertTrue(
            $DB->record_exists('ltisource_eportal_org', ['categoryid' => $other->id]),
            'Other categories keep theirs'
        );
    }
}
