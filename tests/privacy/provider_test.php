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

namespace ltisource_eportal\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use core_privacy\tests\provider_testcase;
use ltisource_eportal\identity;
use ltisource_eportal\local\profile_fields;
use ltisource_eportal\org;
use ltisource_eportal\tool_policy;

/**
 * Privacy provider tests.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(provider::class)]
final class provider_test extends provider_testcase {
    /** @var \stdClass Subject user with a UUID. */
    private \stdClass $subject;
    /** @var \stdClass Administrator-like actor. */
    private \stdClass $actor;
    /** @var \core_course_category A category whose codes the actor changed. */
    private \core_course_category $category;
    /** @var int A tool type whose policy the actor changed. */
    private int $typeid;

    /**
     * Data in every table.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        /** @var \ltisource_eportal_generator $eportal */
        $eportal = $gen->get_plugin_generator('ltisource_eportal');

        $this->subject = $eportal->create_eportal_user();
        $this->actor = $gen->create_user();
        $this->setUser($this->actor);
        identity::replace_uuid((int) $this->subject->id, identity::generate_uuid(), 'Correction');
        $this->category = $gen->create_category();
        org::set_for_category((int) $this->category->id, ['schoolcode' => 'B148210000013'], 'manual');
        $this->typeid = $gen->get_plugin_generator('mod_lti')->create_tool_types([
            'name' => 'Tool', 'baseurl' => 'https://tool.example/launch', 'ltiversion' => '1.3.0', 'clientid' => 'abc',
        ]);
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        $this->setUser(null);
    }

    /**
     * Metadata lists every table and the links.
     */
    public function test_get_metadata(): void {
        $items = provider::get_metadata(new collection('ltisource_eportal'))->get_collection();
        $names = array_map(fn($item) => $item->get_name(), $items);
        foreach (
            ['ltisource_eportal_uuid', 'ltisource_eportal_uuid_log', 'ltisource_eportal_org', 'ltisource_eportal_tool',
                'core_user', 'lti_tools'] as $name
        ) {
            $this->assertContains($name, $names);
        }
    }

    /**
     * Contexts: user context for the subject; system and category contexts for the actor.
     */
    public function test_get_contexts_for_userid(): void {
        $subjectcontexts = provider::get_contexts_for_userid((int) $this->subject->id)->get_contextids();
        $this->assertEquals([\context_user::instance($this->subject->id)->id], array_values($subjectcontexts));

        $actorcontexts = provider::get_contexts_for_userid((int) $this->actor->id)->get_contextids();
        $this->assertContains((string) \context_system::instance()->id, array_map('strval', $actorcontexts));
        $this->assertContains((string) \context_coursecat::instance($this->category->id)->id, array_map('strval', $actorcontexts));
    }

    /**
     * Export writes the UUID and its log in the user context.
     */
    public function test_export_user_data(): void {
        $context = \context_user::instance($this->subject->id);
        $this->export_context_data_for_user((int) $this->subject->id, $context, 'ltisource_eportal');
        $data = writer::with_context($context)->get_data([get_string('pluginname', 'ltisource_eportal')]);
        $this->assertSame(identity::get_uuid((int) $this->subject->id), $data->uuid);
        $this->assertCount(2, $data->log, 'assign + replace');

        $system = \context_system::instance();
        $this->export_context_data_for_user((int) $this->actor->id, $system, 'ltisource_eportal');
        $data = writer::with_context($system)->get_data([get_string('pluginname', 'ltisource_eportal')]);
        $this->assertCount(1, $data->uuidactions);
        $this->assertCount(1, $data->toolpolicies);
        $this->assertStringNotContainsString(
            (string) identity::get_uuid((int) $this->subject->id),
            json_encode($data),
            'The actor export does not contain another user\'s UUID'
        );
    }

    /**
     * Deleting the subject removes the UUID, the log and the mirror.
     */
    public function test_delete_data_for_user(): void {
        global $DB;
        $context = \context_user::instance($this->subject->id);
        provider::delete_data_for_user(new approved_contextlist($this->subject, 'ltisource_eportal', [$context->id]));

        $this->assertNull(identity::get_uuid((int) $this->subject->id));
        $this->assertFalse($DB->record_exists('ltisource_eportal_uuid_log', ['userid' => $this->subject->id]));
        $this->assertArrayNotHasKey('eportaluuid', profile_fields::get_values((int) $this->subject->id));
    }

    /**
     * Deleting the actor anonymises the actor columns but keeps the records.
     */
    public function test_delete_actor(): void {
        global $DB;
        $contexts = [\context_system::instance()->id, \context_coursecat::instance($this->category->id)->id];
        provider::delete_data_for_user(new approved_contextlist($this->actor, 'ltisource_eportal', $contexts));

        $this->assertFalse($DB->record_exists('ltisource_eportal_uuid_log', ['actorid' => $this->actor->id]));
        $this->assertEquals(0, $DB->get_field('ltisource_eportal_tool', 'usermodified', ['typeid' => $this->typeid]));
        $this->assertEquals(0, $DB->get_field('ltisource_eportal_org', 'usermodified', ['categoryid' => $this->category->id]));
        $this->assertNotNull(identity::get_uuid((int) $this->subject->id), 'The subject keeps the UUID');
        $this->assertTrue(tool_policy::for_lti_type($this->typeid)->enabled, 'The policy itself stays');
    }

    /**
     * Users in context and delete for users.
     */
    public function test_userlist(): void {
        global $DB;
        $usercontext = \context_user::instance($this->subject->id);
        $userlist = new userlist($usercontext, 'ltisource_eportal');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->subject->id], $userlist->get_userids());

        $system = \context_system::instance();
        $userlist = new userlist($system, 'ltisource_eportal');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->actor->id], array_values(array_unique($userlist->get_userids())));

        $catcontext = \context_coursecat::instance($this->category->id);
        $userlist = new userlist($catcontext, 'ltisource_eportal');
        provider::get_users_in_context($userlist);
        $this->assertEquals([$this->actor->id], $userlist->get_userids());

        provider::delete_data_for_users(new approved_userlist($usercontext, 'ltisource_eportal', [$this->subject->id]));
        $this->assertNull(identity::get_uuid((int) $this->subject->id));

        provider::delete_data_for_users(new approved_userlist($system, 'ltisource_eportal', [$this->actor->id]));
        $this->assertFalse($DB->record_exists('ltisource_eportal_tool', ['usermodified' => $this->actor->id]));
    }

    /**
     * Delete everything in a user context.
     */
    public function test_delete_data_for_all_users_in_context(): void {
        provider::delete_data_for_all_users_in_context(\context_user::instance($this->subject->id));
        $this->assertNull(identity::get_uuid((int) $this->subject->id));
    }
}
