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
 * Tests for the per-tool disclosure policy: which tool types the site default covers, and
 * policy rows left behind by deleted tool types.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(tool_policy::class)]
final class tool_policy_test extends \advanced_testcase {
    /**
     * Turn every site default on.
     *
     * @return void
     */
    private function set_all_defaults_on(): void {
        set_config('defaultenabled', 1, 'ltisource_eportal');
        set_config('defaultsendname', 1, 'ltisource_eportal');
        set_config('defaultsendgrade', 1, 'ltisource_eportal');
        set_config('defaultsendclassname', 1, 'ltisource_eportal');
    }

    /**
     * The services warning sees grade sync and the member list under the mod_lti names (5.3) and under
     * the core_ltix names that Moodle 6.0 renames them to on upgrade (ltixservice_*, MDL-90827, MDL-90828).
     */
    public function test_service_warnings_for_both_service_names(): void {
        global $DB;
        $this->resetAfterTest();
        /** @var \mod_lti_generator $ltigen */
        $ltigen = $this->getDataGenerator()->get_plugin_generator('mod_lti');
        $types = [];
        foreach (['ltiservice', 'ltixservice'] as $prefix) {
            $typeid = $ltigen->create_tool_types([
                'name' => 'Graded tool ' . $prefix,
                'baseurl' => 'https://' . $prefix . '.example/launch',
                'ltiversion' => '1.3.0',
                'clientid' => 'client-' . $prefix,
            ]);
            foreach (['_gradesynchronization' => '2', '_memberships' => '1'] as $suffix => $value) {
                $DB->insert_record('lti_types_config', ['typeid' => $typeid, 'name' => $prefix . $suffix, 'value' => $value]);
            }
            $types[$prefix] = $typeid;
        }

        $expected = [get_string('warning:ags', 'ltisource_eportal'), get_string('warning:nrps', 'ltisource_eportal')];
        $this->assertSame($expected, tool_policy::get_service_warnings($types['ltiservice']));
        $this->assertSame($expected, tool_policy::get_service_warnings($types['ltixservice']));
    }

    /**
     * A tool type a teacher adds in a course does not inherit the site default: with every
     * default on, it still gets no UUID, names, grade or class until an administrator saves a
     * policy for it. Site-level tool types keep following the default.
     */
    public function test_course_type_does_not_follow_site_default(): void {
        $this->resetAfterTest();
        $this->set_all_defaults_on();

        $course = $this->getDataGenerator()->create_course(['summary' => '']);
        /** @var \mod_lti_generator $ltigen */
        $ltigen = $this->getDataGenerator()->get_plugin_generator('mod_lti');
        $coursetypeid = $ltigen->create_course_tool_types([
            'name' => 'Teacher tool',
            'baseurl' => 'https://teacher-tool.example/launch',
            'course' => $course->id,
            'ltiversion' => '1.3.0',
            'clientid' => 'teachertool',
        ]);
        $sitetypeid = $ltigen->create_tool_types([
            'name' => 'Site tool',
            'baseurl' => 'https://site-tool.example/launch',
            'ltiversion' => '1.3.0',
            'clientid' => 'sitetool',
        ]);

        $coursepolicy = tool_policy::for_lti_type($coursetypeid);
        $this->assertFalse($coursepolicy->enabled, 'A course tool type must not get the UUID from the site default');
        $this->assertFalse($coursepolicy->sendname, 'A course tool type must not get display names from the site default');
        $this->assertFalse($coursepolicy->sendgrade, 'A course tool type must not get the grade from the site default');
        $this->assertFalse($coursepolicy->sendclassname, 'A course tool type must not get the class from the site default');

        $sitepolicy = tool_policy::for_lti_type($sitetypeid);
        $this->assertTrue($sitepolicy->enabled, 'A site tool type follows the site default');
        $this->assertTrue($sitepolicy->sendname);

        // An explicit row is the only way a course tool type gets the profile.
        tool_policy::save_for_lti_type($coursetypeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, true, false));
        $coursepolicy = tool_policy::for_lti_type($coursetypeid);
        $this->assertTrue($coursepolicy->enabled);
        $this->assertTrue($coursepolicy->sendgrade);
        $this->assertFalse($coursepolicy->sendname);
    }

    /**
     * A policy row whose tool type was deleted is not applied, and is removed, so that a new
     * type that gets the same id cannot inherit the old disclosure policy.
     */
    public function test_policy_of_deleted_type_is_ignored_and_removed(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');
        $this->resetAfterTest();

        $typeid = $this->getDataGenerator()->get_plugin_generator('mod_lti')->create_tool_types([
            'name' => 'Old tool',
            'baseurl' => 'https://old-tool.example/launch',
            'ltiversion' => '1.3.0',
            'clientid' => 'oldtool',
        ]);
        tool_policy::save_for_lti_type($typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, true, true, true));
        $this->assertTrue(tool_policy::for_lti_type($typeid)->enabled);

        lti_delete_type($typeid);

        $policy = tool_policy::for_lti_type($typeid);
        $this->assertFalse($policy->enabled, 'The policy of a deleted tool type must not apply');
        $this->assertFalse($policy->sendname);
        $this->assertFalse(
            $DB->record_exists('ltisource_eportal_tool', ['typeid' => $typeid]),
            'The orphaned policy row is removed'
        );
    }

    /**
     * prune_orphans() removes every policy row whose tool type is gone and keeps the others.
     */
    public function test_prune_orphans(): void {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');
        $this->resetAfterTest();

        $ltigen = $this->getDataGenerator()->get_plugin_generator('mod_lti');
        $keep = $ltigen->create_tool_types([
            'name' => 'Keep', 'baseurl' => 'https://keep.example/', 'ltiversion' => '1.3.0', 'clientid' => 'keep',
        ]);
        $gone = $ltigen->create_tool_types([
            'name' => 'Gone', 'baseurl' => 'https://gone.example/', 'ltiversion' => '1.3.0', 'clientid' => 'gone',
        ]);
        tool_policy::save_for_lti_type($keep, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        tool_policy::save_for_lti_type($gone, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        lti_delete_type($gone);

        tool_policy::prune_orphans();

        $this->assertTrue($DB->record_exists('ltisource_eportal_tool', ['typeid' => $keep]));
        $this->assertFalse($DB->record_exists('ltisource_eportal_tool', ['typeid' => $gone]));
    }
}
