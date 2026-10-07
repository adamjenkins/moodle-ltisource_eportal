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
 * Tests for deployment_id resolution (SPEC LTI-5; V6 p.50-51).
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(deployment::class)]
final class deployment_test extends \advanced_testcase {
    /** @var \context_course Course context inside a school category. */
    private \context_course $context;

    /**
     * A school category with codes and a course in it.
     */
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();
        org::set_for_category((int) $category->id, [
            'schoolcode' => 'B148210000013',
            'municipalitycode' => '141003',
            'prefecturecode' => '14',
        ], 'manual');
        $course = $this->getDataGenerator()->create_course(['category' => $category->id]);
        $this->context = \context_course::instance($course->id);
    }

    /**
     * S/B/P from the category codes.
     */
    public function test_account_types_from_category(): void {
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');

        $student = $gen->create_eportal_user();
        $this->assertSame('S_B148210000013', deployment::get_deployment_id((int) $student->id, $this->context));

        $board = $gen->create_eportal_user([user_profile::FIELD_ACCOUNTTYPE => 'B']);
        $this->assertSame('B_141003', deployment::get_deployment_id((int) $board->id, $this->context));

        $pref = $gen->create_eportal_user([user_profile::FIELD_ACCOUNTTYPE => 'P']);
        $this->assertSame('P_14', deployment::get_deployment_id((int) $pref->id, $this->context));
    }

    /**
     * The user's own code comes before the category's (V6 p.50 D: account/deployment pairing).
     */
    public function test_user_first(): void {
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');

        $student = $gen->create_eportal_user([user_profile::FIELD_SCHOOLCODE => 'C113210000010']);
        $this->assertSame('S_C113210000010', deployment::get_deployment_id((int) $student->id, $this->context));

        $board = $gen->create_eportal_user([
            user_profile::FIELD_ACCOUNTTYPE => 'B',
            user_profile::FIELD_ORGCODE => '131016',
            user_profile::FIELD_SCHOOLCODE => 'C113210000010',
        ]);
        $this->assertSame(
            'B_131016',
            deployment::get_deployment_id((int) $board->id, $this->context),
            'Board staff use their municipality code even when they also have a school code'
        );
    }

    /**
     * No code anywhere: null.
     */
    public function test_unresolved(): void {
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');
        $course = $this->getDataGenerator()->create_course();
        $context = \context_course::instance($course->id);

        $student = $gen->create_eportal_user();
        $this->assertNull(deployment::get_deployment_id((int) $student->id, $context));

        $pref = $gen->create_eportal_user([user_profile::FIELD_ACCOUNTTYPE => 'P']);
        $this->assertNull(deployment::get_deployment_id((int) $pref->id, $context));

        // The site default then fills in.
        set_config('defaultschoolcode', 'B148210000013', 'ltisource_eportal');
        $this->assertSame('S_B148210000013', deployment::get_deployment_id((int) $student->id, $context));
        $this->assertNull(deployment::get_deployment_id((int) $pref->id, $context));
    }
}
