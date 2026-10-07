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

use ltisource_eportal\exception\uuid_conflict;
use ltisource_eportal\local\profile_fields;

/**
 * Tests for the identity API.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(identity::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(user_profile::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(\ltisource_eportal\local\profile_fields::class)]
final class identity_test extends \advanced_testcase {
    /** @var string The 資料5 sample UUID (a version 1 UUID). */
    private const SAMPLE_UUID = 'b331f313-3f8f-11eb-9630-6eb233e8f309';

    /**
     * The install created every profile field, in one category, with the contract settings.
     */
    public function test_profile_fields_installed(): void {
        global $DB;
        $this->resetAfterTest();

        $ids = profile_fields::get_field_ids();
        foreach (array_keys(profile_fields::definitions()) as $shortname) {
            $this->assertArrayHasKey($shortname, $ids);
        }

        $uuidfield = $DB->get_record('user_info_field', ['shortname' => 'eportaluuid'], '*', MUST_EXIST);
        $this->assertEquals(1, $uuidfield->locked);
        $this->assertEquals(1, $uuidfield->forceunique);
        $this->assertEquals('1', $uuidfield->visible);
        $this->assertEquals(0, $uuidfield->signup);
        $this->assertEquals(0, $uuidfield->required);

        $grade = $DB->get_record('user_info_field', ['shortname' => 'eportalgrade'], '*', MUST_EXIST);
        $this->assertSame('menu', $grade->datatype);
        $this->assertSame(profile_fields::GRADES, explode("\n", $grade->param1));

        $fields = $DB->get_records_list('user_info_field', 'shortname', array_keys(profile_fields::definitions()));
        $categories = array_unique(array_map(fn($field) => (int) $field->categoryid, $fields));
        $this->assertCount(1, $categories);
        $this->assertEquals((int) get_config('ltisource_eportal', 'profilecategoryid'), reset($categories));

        // Re-running the install creates nothing new.
        $before = $DB->count_records('user_info_field');
        profile_fields::install();
        $this->assertSame($before, $DB->count_records('user_info_field'));
    }

    /**
     * After a reinstall, UUIDs kept in the mirror field are adopted into the table (D-2).
     */
    public function test_adopt_mirror_values(): void {
        global $DB;
        $this->resetAfterTest();
        $kept = $this->getDataGenerator()->create_user();
        $junk = $this->getDataGenerator()->create_user();
        $uuid = identity::get_or_create_uuid((int) $kept->id);
        profile_fields::set_values((int) $junk->id, ['eportaluuid' => 'not-a-uuid']);

        // Simulate uninstall: the tables are emptied, the profile data stays.
        $DB->delete_records('ltisource_eportal_uuid');
        $DB->delete_records('ltisource_eportal_uuid_log');

        $this->assertSame(1, profile_fields::adopt_mirror_values());
        $this->assertSame($uuid, identity::get_uuid((int) $kept->id));
        $this->assertNull(identity::get_uuid((int) $junk->id));
        $this->assertSame(0, profile_fields::adopt_mirror_values(), 'Idempotent');
    }

    /**
     * generate_uuid() returns distinct, valid version 4 UUIDs.
     */
    public function test_generate_uuid_is_v4(): void {
        $seen = [];
        for ($i = 0; $i < 50; $i++) {
            $uuid = identity::generate_uuid();
            $this->assertTrue(identity::is_valid_uuid($uuid, true), $uuid);
            $this->assertSame(strtolower($uuid), $uuid);
            $seen[$uuid] = true;
        }
        $this->assertCount(50, $seen);
    }

    /**
     * UUID format checks.
     */
    public function test_is_valid_uuid(): void {
        $this->assertTrue(identity::is_valid_uuid(self::SAMPLE_UUID));
        $this->assertFalse(identity::is_valid_uuid(self::SAMPLE_UUID, true), 'The 資料5 sample is version 1');
        $this->assertTrue(identity::is_valid_uuid(strtoupper(self::SAMPLE_UUID)));
        $this->assertFalse(identity::is_valid_uuid('b331f3133f8f11eb96306eb233e8f309'));
        $this->assertFalse(identity::is_valid_uuid('b331f313-3f8f-11eb-9630-6eb233e8f30'));
        $this->assertFalse(identity::is_valid_uuid(''));
        $this->assertTrue(identity::is_valid_uuid('0f8fad5b-d9cb-469f-a165-70867728950e', true));
        $this->assertFalse(identity::is_valid_uuid('0f8fad5b-d9cb-469f-c165-70867728950e', true), 'Wrong variant');
    }

    /**
     * Assigning stores the lower-case UUID, mirrors it, logs it and fires the event.
     */
    public function test_assign_uuid(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $sink = $this->redirectEvents();
        identity::assign_uuid((int) $user->id, strtoupper(self::SAMPLE_UUID), identity::SOURCE_ROSTER);
        $events = array_filter($sink->get_events(), fn($e) => $e instanceof event\uuid_assigned);
        $sink->close();

        $this->assertSame(self::SAMPLE_UUID, identity::get_uuid((int) $user->id));
        $this->assertSame(self::SAMPLE_UUID, profile_fields::get_values((int) $user->id)['eportaluuid']);
        $this->assertSame((int) $user->id, identity::find_userid_by_uuid(self::SAMPLE_UUID));
        $this->assertSame((int) $user->id, identity::find_userid_by_uuid(' ' . strtoupper(self::SAMPLE_UUID) . ' '));
        $this->assertSame(
            identity::SOURCE_ROSTER,
            $DB->get_field('ltisource_eportal_uuid', 'source', ['userid' => $user->id])
        );
        $this->assertEquals(1, $DB->count_records(
            'ltisource_eportal_uuid_log',
            ['userid' => $user->id, 'action' => 'assign']
        ));
        $this->assertCount(1, $events);
        $this->assertEquals($user->id, reset($events)->relateduserid);

        // Same value again: no-op, no second log row.
        identity::assign_uuid((int) $user->id, self::SAMPLE_UUID, identity::SOURCE_ROSTER);
        $this->assertEquals(1, $DB->count_records('ltisource_eportal_uuid_log', ['userid' => $user->id]));
    }

    /**
     * A different UUID for the same user is a conflict and changes nothing.
     */
    public function test_assign_uuid_conflict_same_user(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        identity::assign_uuid((int) $user->id, self::SAMPLE_UUID, identity::SOURCE_ROSTER);

        try {
            identity::assign_uuid((int) $user->id, identity::generate_uuid(), identity::SOURCE_ROSTER);
            $this->fail('uuid_conflict expected');
        } catch (uuid_conflict $e) {
            $this->assertSame('error:uuidconflict', $e->errorcode);
        }
        $this->assertSame(self::SAMPLE_UUID, identity::get_uuid((int) $user->id));
    }

    /**
     * A UUID that belongs to another user is a conflict.
     */
    public function test_assign_uuid_conflict_other_user(): void {
        $this->resetAfterTest();
        $one = $this->getDataGenerator()->create_user();
        $two = $this->getDataGenerator()->create_user();
        identity::assign_uuid((int) $one->id, self::SAMPLE_UUID, identity::SOURCE_ROSTER);

        $this->expectException(uuid_conflict::class);
        identity::assign_uuid((int) $two->id, self::SAMPLE_UUID, identity::SOURCE_ROSTER);
    }

    /**
     * Malformed input is refused.
     */
    public function test_assign_uuid_invalid(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->expectException(\invalid_parameter_exception::class);
        identity::assign_uuid((int) $user->id, 'not-a-uuid', identity::SOURCE_ROSTER);
    }

    /**
     * get_or_create_uuid() assigns a portal v4 UUID once, then returns it.
     */
    public function test_get_or_create_uuid(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->assertNull(identity::get_uuid((int) $user->id));
        $uuid = identity::get_or_create_uuid((int) $user->id);
        $this->assertTrue(identity::is_valid_uuid($uuid, true));
        $this->assertSame($uuid, identity::get_or_create_uuid((int) $user->id));
        $this->assertSame(
            identity::SOURCE_PORTAL,
            $DB->get_field('ltisource_eportal_uuid', 'source', ['userid' => $user->id])
        );
    }

    /**
     * replace_uuid() changes the UUID with a logged reason; it needs a reason and refuses another user's UUID.
     */
    public function test_replace_uuid(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        identity::assign_uuid((int) $user->id, self::SAMPLE_UUID, identity::SOURCE_ROSTER);
        $otheruuid = identity::get_or_create_uuid((int) $other->id);

        $new = identity::generate_uuid();
        $sink = $this->redirectEvents();
        identity::replace_uuid((int) $user->id, $new, 'Re-issued by the school office');
        $replaced = array_filter($sink->get_events(), fn($e) => $e instanceof event\uuid_replaced);
        $sink->close();

        $this->assertSame($new, identity::get_uuid((int) $user->id));
        $this->assertSame($new, profile_fields::get_values((int) $user->id)['eportaluuid']);
        $this->assertNull(identity::find_userid_by_uuid(self::SAMPLE_UUID));
        $log = $DB->get_record('ltisource_eportal_uuid_log', ['userid' => $user->id, 'action' => 'replace'], '*', MUST_EXIST);
        $this->assertSame('Re-issued by the school office', $log->reason);
        $this->assertSame(identity::SOURCE_ADMIN, $log->source);
        $this->assertCount(1, $replaced);

        try {
            identity::replace_uuid((int) $user->id, $otheruuid, 'mistake');
            $this->fail('uuid_conflict expected');
        } catch (uuid_conflict $e) {
            $this->assertSame($new, identity::get_uuid((int) $user->id));
        }

        $this->expectException(\invalid_parameter_exception::class);
        identity::replace_uuid((int) $user->id, identity::generate_uuid(), '  ');
    }

    /**
     * Profile values round-trip, are validated, and the account type defaults to S.
     */
    public function test_profile(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $this->assertSame(identity::ACCOUNT_SCHOOL, identity::get_account_type((int) $user->id));

        identity::set_profile((int) $user->id, [
            user_profile::FIELD_ACCOUNTTYPE => 'B',
            user_profile::FIELD_ROLE => 'teacher',
            user_profile::FIELD_SCHOOLCODE => 'B148210000013',
            user_profile::FIELD_ORGCODE => '141003',
            user_profile::FIELD_GRADE => 'P3',
            user_profile::FIELD_CLASSNAME => '3年1組',
            user_profile::FIELD_SHUSSEKINO => '12',
            user_profile::FIELD_SCHOOLYEAR => '2026',
            user_profile::FIELD_PREFERREDFAMILY => 'やまだ',
            user_profile::FIELD_PREFERREDGIVEN => 'たろう',
        ]);
        $profile = identity::get_profile((int) $user->id);
        $this->assertSame('B', $profile->accounttype);
        $this->assertSame('teacher', $profile->role);
        $this->assertSame('B148210000013', $profile->schoolcode);
        $this->assertSame('141003', $profile->orgcode);
        $this->assertSame('P3', $profile->grade);
        $this->assertSame('3年1組', $profile->classname);
        $this->assertSame('12', $profile->shussekino);
        $this->assertSame('2026', $profile->schoolyear);
        $this->assertSame('やまだ', $profile->preferredfamily);
        $this->assertSame('たろう', $profile->preferredgiven);
        $this->assertNull($profile->uuid);
        $this->assertSame('B', identity::get_account_type((int) $user->id));

        // Null clears.
        identity::set_profile((int) $user->id, [user_profile::FIELD_GRADE => null, user_profile::FIELD_CLASSNAME => '']);
        $profile = identity::get_profile((int) $user->id);
        $this->assertNull($profile->grade);
        $this->assertNull($profile->classname);
    }

    /**
     * Invalid profile values and the UUID field are refused, and nothing is written.
     */
    public function test_set_profile_validation(): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();

        $invalid = [
            [user_profile::FIELD_ACCOUNTTYPE => 'X'],
            [user_profile::FIELD_ROLE => 'admin'],
            [user_profile::FIELD_GRADE => 'K1'],
            [user_profile::FIELD_SCHOOLCODE => 'Z1234'],
            [user_profile::FIELD_ORGCODE => 'abc'],
            [user_profile::FIELD_SCHOOLYEAR => '26'],
            [user_profile::FIELD_SHUSSEKINO => 'one'],
            ['eportaluuid' => self::SAMPLE_UUID],
            [user_profile::FIELD_GRADE => 'P1', 'unknown' => 'x'],
        ];
        foreach ($invalid as $values) {
            try {
                identity::set_profile((int) $user->id, $values);
                $this->fail('invalid_parameter_exception expected for ' . json_encode($values));
            } catch (\invalid_parameter_exception $e) {
                $this->assertSame([], profile_fields::get_values((int) $user->id));
            }
        }
    }
}
