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
 * Tests for the claim builder against the V6 samples (資料5, 資料6).
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(claim_builder::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(tool_policy::class)]
final class claim_builder_test extends \advanced_testcase {
    /**
     * Load a fixture.
     *
     * @param string $name file name in tests/fixtures
     * @return array
     */
    private function fixture(string $name): array {
        return json_decode(file_get_contents(__DIR__ . '/fixtures/' . $name), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * A school with the 資料5 school code, and the 資料5/6 student and teacher.
     *
     * @return array [context, student, teacher]
     */
    private function setup_school(): array {
        $sample = $this->fixture('v6-appx5_p143_mexcbt-launch_id-token-payload.json');
        $schoolcode = substr($sample['https://purl.imsglobal.org/spec/lti/claim/deployment_id'], 2);
        $category = $this->getDataGenerator()->create_category();
        org::set_for_category((int) $category->id, ['schoolcode' => $schoolcode], 'manual');
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);

        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');
        $student = $gen->create_eportal_user(['uuid' => $sample['sub'], user_profile::FIELD_ROLE => 'student']);
        $review = $this->fixture('v6-appx6_p144-145_mexcbt-review_id-token-payload.json');
        $teacher = $gen->create_eportal_user(['uuid' => $review['sub'], user_profile::FIELD_ROLE => 'teacher']);
        return [\context_course::instance($course->id), $student, $teacher];
    }

    /**
     * MEXCBT test launch: sub, roles and deployment_id as in 資料5.
     */
    public function test_mexcbt_launch_matches_sample(): void {
        $this->resetAfterTest();
        [$context, $student] = $this->setup_school();
        $sample = $this->fixture('v6-appx5_p143_mexcbt-launch_id-token-payload.json');

        $claims = (new claim_builder((int) $student->id, $context, false, tool_policy::for_mexcbt()))->get_claims(true);

        $this->assertSame($sample['sub'], $claims['sub']);
        $this->assertSame($sample[claim_builder::CLAIM_ROLES], $claims[claim_builder::CLAIM_ROLES]);
        $this->assertSame($sample[claim_builder::CLAIM_DEPLOYMENT_ID], $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertArrayNotHasKey('name', $claims, 'MEXCBT gets no names');
        $this->assertArrayNotHasKey(claim_builder::CLAIM_CUSTOM, $claims, 'MEXCBT gets no grade or class');
    }

    /**
     * MEXCBT review launch: teacher sub and roles, examinee in custom for_user_id/for_roles (資料6).
     */
    public function test_mexcbt_review_matches_sample(): void {
        $this->resetAfterTest();
        [$context, $student, $teacher] = $this->setup_school();
        $sample = $this->fixture('v6-appx6_p144-145_mexcbt-review_id-token-payload.json');

        $claims = (new claim_builder((int) $teacher->id, $context, true, tool_policy::for_mexcbt()))->get_claims(true);
        $custom = claim_builder::get_review_custom((int) $student->id, $context);

        $this->assertSame($sample['sub'], $claims['sub']);
        $this->assertSame($sample[claim_builder::CLAIM_ROLES], $claims[claim_builder::CLAIM_ROLES]);
        $this->assertSame($sample[claim_builder::CLAIM_DEPLOYMENT_ID], $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertSame($sample[claim_builder::CLAIM_CUSTOM]['for_user_id'], $custom['for_user_id']);
        $this->assertSame($sample[claim_builder::CLAIM_CUSTOM]['for_roles'], $custom['for_roles']);
    }

    /**
     * Optional claims follow the policy; unregistered values are sent empty (GT-5).
     */
    public function test_optional_claims(): void {
        $this->resetAfterTest();
        [$context, $student] = $this->setup_school();
        identity::set_profile((int) $student->id, [
            user_profile::FIELD_PREFERREDFAMILY => 'やまだ',
            user_profile::FIELD_PREFERREDGIVEN => 'たろう',
            user_profile::FIELD_GRADE => 'P6',
        ]);

        $all = new tool_policy(true, tool_policy::SUBJECT_UUID, true, true, true);
        $claims = (new claim_builder((int) $student->id, $context, false, $all))->get_claims();
        $this->assertSame('やまだ たろう', $claims['name']);
        $this->assertSame('たろう', $claims['given_name']);
        $this->assertSame('やまだ', $claims['family_name']);
        $this->assertSame(['grade' => 'P6', 'classname' => ''], $claims[claim_builder::CLAIM_CUSTOM]);

        $gradeonly = new tool_policy(true, tool_policy::SUBJECT_UUID, false, true, false);
        $claims = (new claim_builder((int) $student->id, $context, false, $gradeonly))->get_claims();
        $this->assertArrayNotHasKey('name', $claims);
        $this->assertSame(['grade' => 'P6'], $claims[claim_builder::CLAIM_CUSTOM]);

        $moodle = new tool_policy(true, tool_policy::SUBJECT_MOODLE, false, false, false);
        $claims = (new claim_builder((int) $student->id, $context, false, $moodle))->get_claims();
        $this->assertArrayNotHasKey('sub', $claims);
    }

    /**
     * Missing deployment_id: omitted, or an exception when required.
     */
    public function test_deployment_unresolved(): void {
        $this->resetAfterTest();
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);
        $user = $this->getDataGenerator()->create_user();

        $claims = (new claim_builder((int) $user->id, $context, false, tool_policy::for_mexcbt()))->get_claims();
        $this->assertArrayNotHasKey(claim_builder::CLAIM_DEPLOYMENT_ID, $claims);
        $this->assertTrue(identity::is_valid_uuid($claims['sub'], true), 'A UUID is created on demand');

        $this->expectException(deployment_unresolved::class);
        (new claim_builder((int) $user->id, $context, false, tool_policy::for_mexcbt()))->get_claims(true);
    }

    /**
     * Translation to mod_lti parameters.
     */
    public function test_to_mod_lti_params(): void {
        $params = claim_builder::to_mod_lti_params([
            'sub' => 'b331f313-3f8f-11eb-9630-6eb233e8f309',
            claim_builder::CLAIM_ROLES => [roles::INST_STUDENT, roles::MEMB_LEARNER],
            claim_builder::CLAIM_DEPLOYMENT_ID => 'S_B148210000013',
            'name' => '',
            'given_name' => '',
            'family_name' => '',
            claim_builder::CLAIM_CUSTOM => ['grade' => 'P6', 'classname' => ''],
        ]);
        $this->assertSame([
            'lis_person_sourcedid' => '',
            'user_id' => 'b331f313-3f8f-11eb-9630-6eb233e8f309',
            'roles' => roles::INST_STUDENT . ',' . roles::MEMB_LEARNER,
            'deployment_id' => 'S_B148210000013',
            'lis_person_name_full' => '',
            'lis_person_name_given' => '',
            'lis_person_name_family' => '',
            'custom_grade' => 'P6',
            'custom_classname' => '',
        ], $params);
    }

    /**
     * Tool policies: site default (off), stored row, MEXCBT.
     */
    public function test_tool_policy(): void {
        $this->resetAfterTest();
        $this->assertFalse(tool_policy::for_lti_type(12345)->enabled, 'Opt-in: the site default is off (D-7)');

        $typeid = $this->getDataGenerator()->get_plugin_generator('mod_lti')->create_tool_types([
            'name' => 'Tool', 'baseurl' => 'https://tool.example/launch', 'ltiversion' => '1.3.0', 'clientid' => 'abc',
        ]);
        tool_policy::save_for_lti_type($typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, true, false, true));
        $policy = tool_policy::for_lti_type($typeid);
        $this->assertTrue($policy->enabled);
        $this->assertTrue($policy->sendname);
        $this->assertFalse($policy->sendgrade);
        $this->assertTrue($policy->sendclassname);
        $this->assertTrue(tool_policy::has_policy($typeid));

        tool_policy::delete_for_lti_type($typeid);
        $this->assertFalse(tool_policy::for_lti_type($typeid)->enabled);

        set_config('defaultenabled', 1, 'ltisource_eportal');
        $this->assertTrue(tool_policy::for_lti_type($typeid)->enabled);

        $mexcbt = tool_policy::for_mexcbt();
        $this->assertTrue($mexcbt->enabled);
        $this->assertSame(tool_policy::SUBJECT_UUID, $mexcbt->subjectmode);
        $this->assertFalse($mexcbt->sendname || $mexcbt->sendgrade || $mexcbt->sendclassname);
    }
}
