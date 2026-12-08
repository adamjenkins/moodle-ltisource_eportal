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
 * Tests for organisation codes.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(org::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(org_codes::class)]
final class org_test extends \advanced_testcase {
    /**
     * School code format, check digit and school-type warnings (V6 p.50, p.143).
     *
     * Expected check digits computed by hand with the MEXT algorithm (別添1 別紙):
     * B148210000013 → 0,2,1,4,8,2,1,0,0,0,0,0,1 × 1,2,1,2… = 0+4+1+8+8+4+1+0+0+0+0+0+1 = 27 → 3.
     * C11321000001x → 0,3,1,1,3,2,1,0,0,0,0,0,1 → 0+6+1+2+3+4+1+0+0+0+0+0+1 = 18 → 2 (sample has 0).
     * B1-48-2-1234567 → 4 (MEXT's own worked example).
     */
    public function test_school_codes(): void {
        $this->assertSame(3, org::school_code_check_digit('B14821000001'));
        $this->assertSame(2, org::school_code_check_digit('C11321000001'));
        $this->assertSame(4, org::school_code_check_digit('B14821234567'));

        $this->assertTrue(org::is_valid_school_code('B148210000013'));
        $this->assertTrue(org::is_valid_school_code('C113210000010'), 'Check digit is not enforced');
        $this->assertTrue(org::is_valid_school_code('B14821000001'), '12 characters without check digit');
        $this->assertFalse(org::is_valid_school_code('b148210000013'));
        $this->assertFalse(org::is_valid_school_code('Z148210000013'));
        $this->assertFalse(org::is_valid_school_code('B148210000013X'));
        $this->assertFalse(org::is_valid_school_code('B100210000013'), 'Prefecture 00');
        $this->assertFalse(org::is_valid_school_code('B148410000013'), 'Establishment type 4');
        $this->assertFalse(org::is_valid_school_code('B148200000013'), 'School number starts with 0');

        $this->assertNull(org::school_code_warning('B148210000013'));
        $this->assertSame('warning:schoolcodecheckdigit', org::school_code_warning('C113210000010'));
        $this->assertSame('warning:schoolcodenocheckdigit', org::school_code_warning('B14821000001'));
        $this->assertSame('warning:schoolcodeformat', org::school_code_warning('nonsense'));
        // F1 (university) is a valid school code but not usable in an S_ deployment_id.
        $f1 = 'F1132' . '1000001';
        $this->assertSame('warning:schoolcodetype', org::school_code_warning($f1 . org::school_code_check_digit($f1)));

        foreach (
            ['warning:schoolcodecheckdigit', 'warning:schoolcodenocheckdigit', 'warning:schoolcodeformat',
                'warning:schoolcodetype'] as $key
        ) {
            $this->assertTrue(get_string_manager()->string_exists($key, 'ltisource_eportal'), $key);
        }
    }

    /**
     * Upsert semantics: null leaves a column, '' clears it; the event is fired in the category context.
     */
    public function test_set_for_category(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();

        $sink = $this->redirectEvents();
        org::set_for_category((int) $category->id, ['schoolcode' => 'B148210000013', 'name' => 'First Primary'], 'manual');
        $events = $sink->get_events();
        $sink->close();
        $this->assertCount(1, $events);
        $this->assertInstanceOf(event\org_updated::class, $events[0]);
        $this->assertEquals(\context_coursecat::instance($category->id)->id, $events[0]->contextid);

        org::set_for_category((int) $category->id, ['schoolcode' => null, 'boardcode' => '141003'], 'oneroster');
        $codes = org::get_for_category((int) $category->id);
        $this->assertSame('B148210000013', $codes->schoolcode);
        $this->assertSame('141003', $codes->boardcode);
        $this->assertSame('First Primary', $codes->name);
        $this->assertSame((int) $category->id, $codes->categoryid);

        org::set_for_category((int) $category->id, ['name' => ''], 'manual');
        $this->assertNull(org::get_for_category((int) $category->id)->name);

        $this->assertNull(org::get_for_category((int) $category->id + 1000));
    }

    /**
     * Invalid input is refused.
     */
    public function test_set_for_category_invalid(): void {
        $this->resetAfterTest();
        $category = $this->getDataGenerator()->create_category();

        foreach (
            [['schoolcode' => 'X1'], ['municipalitycode' => '12'], ['prefecturecode' => '123'],
                ['boardcode' => '12345'], ['unknown' => 'x']] as $codes
        ) {
            try {
                org::set_for_category((int) $category->id, $codes, 'manual');
                $this->fail('invalid_parameter_exception expected for ' . json_encode($codes));
            } catch (\invalid_parameter_exception $e) {
                $this->assertNull(org::get_for_category((int) $category->id));
            }
        }
        $this->expectException(\invalid_parameter_exception::class);
        org::set_for_category((int) $category->id, ['schoolcode' => 'B148210000013'], 'elsewhere');
    }

    /**
     * Resolution walks up the categories, per code, then uses the site defaults.
     */
    public function test_resolve_for_context(): void {
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $board = $gen->create_category(['name' => 'Board']);
        $school = $gen->create_category(['name' => 'School', 'parent' => $board->id]);
        $class = $gen->create_category(['name' => 'Class', 'parent' => $school->id]);
        $course = $gen->create_course(['category' => $class->id]);
        $lti = $gen->create_module('lti', ['course' => $course->id]);
        $cmcontext = \context_module::instance($lti->cmid);

        // Nothing anywhere: all null.
        $codes = org::resolve_for_context($cmcontext);
        $this->assertNull($codes->schoolcode);
        $this->assertNull($codes->municipalitycode);
        $this->assertNull($codes->categoryid);

        // Site defaults.
        set_config('defaultschoolcode', 'C113210000010', 'ltisource_eportal');
        set_config('defaultprefecturecode', '14', 'ltisource_eportal');
        $codes = org::resolve_for_context($cmcontext);
        $this->assertSame('C113210000010', $codes->schoolcode);
        $this->assertSame('14', $codes->prefecturecode);
        $this->assertNull($codes->categoryid);

        // Board category supplies the municipality code, school category the school code.
        org::set_for_category((int) $board->id, ['municipalitycode' => '141003', 'schoolcode' => 'B148210000099'], 'manual');
        org::set_for_category((int) $school->id, ['schoolcode' => 'B148210000013'], 'manual');
        $codes = org::resolve_for_context($cmcontext);
        $this->assertSame('B148210000013', $codes->schoolcode, 'Nearest category wins');
        $this->assertSame('141003', $codes->municipalitycode, 'Walks further up for a code the nearer row lacks');
        $this->assertSame('14', $codes->prefecturecode, 'Site default fills the rest');
        $this->assertSame((int) $school->id, $codes->categoryid);

        // Course context and category context resolve the same way.
        $this->assertEquals($codes, org::resolve_for_context(\context_course::instance($course->id)));
        $this->assertSame('B148210000099', org::resolve_for_context(\context_coursecat::instance($board->id))->schoolcode);

        // System context: site defaults only.
        $this->assertSame('C113210000010', org::resolve_for_context(\context_system::instance())->schoolcode);
    }

    /**
     * A site default that is not a valid code (prefecture number 00, or school type A3, which is
     * not a 学校種) is never used in a deployment_id. Such values passed the old settings check.
     */
    public function test_invalid_site_default_is_ignored(): void {
        $this->resetAfterTest();
        $system = \context_system::instance();

        set_config('defaultschoolcode', 'B100210000013', 'ltisource_eportal');
        $this->assertNull(org::resolve_for_context($system)->schoolcode, 'Prefecture number 00 is refused');

        set_config('defaultschoolcode', 'A348210000013', 'ltisource_eportal');
        $this->assertNull(org::resolve_for_context($system)->schoolcode, 'School type A3 is refused');

        set_config('defaultprefecturecode', '1', 'ltisource_eportal');
        $this->assertNull(org::resolve_for_context($system)->prefecturecode);

        set_config('defaultschoolcode', 'B148210000013', 'ltisource_eportal');
        set_config('defaultprefecturecode', '14', 'ltisource_eportal');
        $codes = org::resolve_for_context($system);
        $this->assertSame('B148210000013', $codes->schoolcode);
        $this->assertSame('14', $codes->prefecturecode);
    }
}
