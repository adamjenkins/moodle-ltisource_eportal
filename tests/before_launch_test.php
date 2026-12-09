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
 * End-to-end test of the before_launch route: the signed id_token of a real mod_lti launch
 * (the first executed proof of MOODLE53-LTI-NOTES §2).
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(\ltisource_eportal\local\launch_adapter::class)]
#[\PHPUnit\Framework\Attributes\CoversFunction('ltisource_eportal_before_launch')]
final class before_launch_test extends \advanced_testcase {
    /** @var string Student UUID (資料5 sample). */
    private const STUDENT_UUID = 'b331f313-3f8f-11eb-9630-6eb233e8f309';

    /** @var \stdClass */
    private \stdClass $course;
    /** @var \stdClass */
    private \stdClass $student;
    /** @var \stdClass */
    private \stdClass $teacher;
    /** @var int */
    private int $typeid;
    /** @var \stdClass The lti record plus cmid. */
    private \stdClass $instance;

    /**
     * A school category, a course, an LTI 1.3 tool type and an activity.
     */
    protected function setUp(): void {
        global $CFG, $DB;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/lti/locallib.php');
        require_once($CFG->dirroot . '/mod/lti/upgradelib.php');
        $this->resetAfterTest();
        mod_lti_verify_private_key();

        $gen = $this->getDataGenerator();
        $category = $gen->create_category();
        org::set_for_category((int) $category->id, ['schoolcode' => 'B148210000013'], 'manual');
        $this->course = $gen->create_course(['category' => $category->id]);

        /** @var \ltisource_eportal_generator $eportal */
        $eportal = $gen->get_plugin_generator('ltisource_eportal');
        $this->student = $eportal->create_eportal_user([
            'uuid' => self::STUDENT_UUID,
            'idnumber' => 'S0001',
            user_profile::FIELD_ROLE => 'student',
            user_profile::FIELD_GRADE => 'P6',
        ]);
        $this->teacher = $eportal->create_eportal_user([user_profile::FIELD_ROLE => 'teacher']);
        $gen->enrol_user($this->student->id, $this->course->id, 'student');
        $gen->enrol_user($this->teacher->id, $this->course->id, 'editingteacher');

        $this->typeid = $gen->get_plugin_generator('mod_lti')->create_tool_types([
            'name' => 'Drill tool',
            'baseurl' => 'https://tool.example/launch',
            'ltiversion' => LTI_VERSION_1P3,
            'clientid' => 'client-drill',
            'state' => LTI_TOOL_STATE_CONFIGURED,
            'lti_sendname' => LTI_SETTING_ALWAYS,
            'lti_sendemailaddr' => LTI_SETTING_ALWAYS,
            'lti_acceptgrades' => LTI_SETTING_NEVER,
        ]);
        $lti = $gen->create_module('lti', [
            'course' => $this->course->id,
            'typeid' => $this->typeid,
            'toolurl' => 'https://tool.example/launch',
            'resourcekey' => '',
            'password' => '',
        ]);
        $this->instance = $DB->get_record('lti', ['id' => $lti->id], '*', MUST_EXIST);
        $this->instance->cmid = $lti->cmid;
    }

    /**
     * Launch as a user and decode the id_token payload (no signature check: Moodle signed it).
     *
     * @param \stdClass $user
     * @return array claims
     */
    private function launch_as(\stdClass $user): array {
        global $PAGE;
        $this->setUser($user);
        $PAGE->set_course($this->course);
        [, $params] = lti_get_launch_data(clone $this->instance, 'nonce-test');
        return $this->decode($params['id_token']);
    }

    /**
     * Decode a JWT payload.
     *
     * @param string $jwt
     * @return array
     */
    private function decode(string $jwt): array {
        $parts = explode('.', $jwt);
        $this->assertCount(3, $parts);
        return json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Policy on: sub = UUID, deployment_id = S_…, full role URIs, no idnumber/email/username/legal names.
     */
    public function test_student_launch_with_policy(): void {
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, true, false));

        $claims = $this->launch_as($this->student);

        $this->assertSame(self::STUDENT_UUID, $claims['sub']);
        $this->assertSame('S_B148210000013', $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertSame([roles::INST_STUDENT, roles::MEMB_LEARNER], $claims[claim_builder::CLAIM_ROLES]);
        $this->assertSame('P6', $claims[claim_builder::CLAIM_CUSTOM]['grade']);
        $this->assertSame('', $claims['https://purl.imsglobal.org/spec/lti/claim/lis']['person_sourcedid']);
        $this->assertSame('', $claims['email']);
        $this->assertSame('', $claims['given_name']);
        $this->assertSame('', $claims['family_name']);
        $this->assertSame('', $claims['name']);
        $this->assertSame('', $claims['https://purl.imsglobal.org/spec/lti/claim/ext']['user_username'] ?? '');
        $this->assertStringNotContainsString('S0001', json_encode($claims));
        $this->assertStringNotContainsString((string) $this->student->email, json_encode($claims));
    }

    /**
     * A teacher (mod/lti:manage) is sent as Faculty/Instructor.
     */
    public function test_teacher_launch_with_policy(): void {
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));

        $claims = $this->launch_as($this->teacher);

        $this->assertSame($this->teacher->uuid, $claims['sub']);
        $this->assertSame([roles::INST_FACULTY, roles::MEMB_INSTRUCTOR], $claims[claim_builder::CLAIM_ROLES]);
        $this->assertSame('S_B148210000013', $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
    }

    /**
     * The launch route raises no debugging() of its own. On Moodle 6.0 the mod_lti lookups it used
     * (lti_get_instance_type(), lti_get_tool_by_url_match(), lti_get_type_config()) are deprecated
     * (MDL-90303), and a debugging() during mod/lti/auth.php with debug display on breaks the launch
     * (MDL-90829): the page answers 500 and the tool gets no id_token.
     */
    public function test_before_launch_raises_no_debugging(): void {
        global $PAGE;
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        $this->setUser($this->student);
        $PAGE->set_course($this->course);
        $this->resetDebugging();

        $params = \ltisource_eportal\local\launch_adapter::before_launch(
            clone $this->instance,
            'https://tool.example/launch',
            ['user_id' => (string) $this->student->id]
        );

        $this->assertDebuggingNotCalled();
        $this->assertSame(self::STUDENT_UUID, $params['user_id']);
    }

    /**
     * Policy off (the site default): the launch is exactly Moodle's.
     */
    public function test_launch_without_policy(): void {
        $claims = $this->launch_as($this->student);

        $this->assertSame((string) $this->student->id, (string) $claims['sub']);
        $this->assertSame((string) $this->typeid, $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertSame('S0001', $claims['https://purl.imsglobal.org/spec/lti/claim/lis']['person_sourcedid']);
    }

    /**
     * No organisation code: Moodle's type id stays and deployment_unresolved is fired.
     */
    public function test_unresolved_deployment_falls_back(): void {
        global $DB;
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        $DB->delete_records('ltisource_eportal_org');

        $sink = $this->redirectEvents();
        $claims = $this->launch_as($this->student);
        $events = array_filter($sink->get_events(), fn($e) => $e instanceof event\deployment_unresolved);
        $sink->close();

        $this->assertSame((string) $this->typeid, $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertSame(self::STUDENT_UUID, $claims['sub']);
        $this->assertCount(1, $events);
    }

    /**
     * Deep Linking request: the stub instance is resolved by URL; the teacher is an instructor.
     */
    public function test_deep_linking_request(): void {
        global $DB, $PAGE;
        // Deep Linking finds the tool by URL; the mod_lti generator leaves tooldomain empty, lti_add_type() sets it.
        $DB->set_field('lti_types', 'tooldomain', 'tool.example', ['id' => $this->typeid]);
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        $this->setUser($this->teacher);
        $PAGE->set_course($this->course);

        $returnurl = new \moodle_url('/mod/lti/contentitem_return.php', ['course' => $this->course->id, 'id' => $this->typeid]);
        $request = lti_build_content_item_selection_request(
            $this->typeid,
            $this->course,
            $returnurl,
            '',
            '',
            [],
            [],
            false,
            true,
            false,
            false,
            false,
            'nonce-dl'
        );
        $claims = $this->decode($request->params['id_token']);

        $this->assertSame('LtiDeepLinkingRequest', $claims['https://purl.imsglobal.org/spec/lti/claim/message_type']);
        $this->assertSame($this->teacher->uuid, $claims['sub']);
        $this->assertSame('S_B148210000013', $claims[claim_builder::CLAIM_DEPLOYMENT_ID]);
        $this->assertSame([roles::INST_FACULTY, roles::MEMB_INSTRUCTOR], $claims[claim_builder::CLAIM_ROLES]);
    }

    /**
     * A submission-review style launch maps for_user_id to the reviewed user's UUID.
     */
    public function test_for_user_is_uuid(): void {
        global $PAGE;
        tool_policy::save_for_lti_type($this->typeid, new tool_policy(true, tool_policy::SUBJECT_UUID, false, false, false));
        $this->setUser($this->teacher);
        $PAGE->set_course($this->course);

        [, $params] = lti_get_launch_data(
            clone $this->instance,
            'nonce-review',
            'LtiSubmissionReviewRequest',
            (int) $this->student->id
        );
        $claims = $this->decode($params['id_token']);

        $this->assertSame(self::STUDENT_UUID, $claims['https://purl.imsglobal.org/spec/lti/claim/for_user']['user_id']);
    }
}
