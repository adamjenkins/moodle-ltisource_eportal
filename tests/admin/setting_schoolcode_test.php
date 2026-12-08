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

namespace ltisource_eportal\admin;

/**
 * Tests for the default school code setting.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setting_schoolcode::class)]
final class setting_schoolcode_test extends \advanced_testcase {
    /**
     * Load the admin library (admin_setting_configtext does not autoload).
     *
     * @return void
     */
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->libdir . '/adminlib.php');
    }

    /**
     * The setting accepts what org::is_valid_school_code() accepts, and an empty value.
     */
    public function test_validate(): void {
        $this->resetAfterTest();
        $setting = new setting_schoolcode('ltisource_eportal/defaultschoolcode', 'School code', '', '');

        $this->assertTrue($setting->validate(''));
        $this->assertTrue($setting->validate('B148210000013'));
        $this->assertTrue($setting->validate('B14821000001'), 'Without the check digit');
        $this->assertTrue($setting->validate('C113210000010'), 'A wrong check digit is only a warning elsewhere');

        $this->assertIsString($setting->validate('B100210000013'), 'Prefecture number 00');
        $this->assertIsString($setting->validate('A348210000013'), 'School type A3');
        $this->assertIsString($setting->validate('b148210000013'), 'Lower case');
        $this->assertIsString($setting->validate('X1234'));
    }

    /**
     * Saving stores a valid code and refuses an invalid one.
     */
    public function test_write_setting(): void {
        $this->resetAfterTest();
        $setting = new setting_schoolcode('ltisource_eportal/defaultschoolcode', 'School code', '', '');

        $this->assertSame('', $setting->write_setting(' B148210000013 '));
        $this->assertSame('B148210000013', get_config('ltisource_eportal', 'defaultschoolcode'));

        $this->assertNotSame('', $setting->write_setting('H948210000013'));
        $this->assertSame('B148210000013', get_config('ltisource_eportal', 'defaultschoolcode'), 'Unchanged');
    }
}
