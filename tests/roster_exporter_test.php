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

use ltisource_eportal\local\roster_exporter;

/**
 * Tests for the UUID roster CSV (V6 Ⅱ-1.2.1, p.46-47).
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(roster_exporter::class)]
final class roster_exporter_test extends \advanced_testcase {
    /**
     * Two schools; a student, a teacher, a user without UUID and a user without display names.
     *
     * @return \stdClass[] keyed by role
     */
    private function create_users(): array {
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');
        $school = 'B148210000013';
        $users = [];
        $users['student'] = $gen->create_eportal_user([
            'email' => 'taro@example.com',
            user_profile::FIELD_SCHOOLCODE => $school,
            user_profile::FIELD_ROLE => 'student',
            user_profile::FIELD_GRADE => 'P6',
            user_profile::FIELD_CLASSNAME => '6年1組',
            user_profile::FIELD_SHUSSEKINO => '3',
            user_profile::FIELD_SCHOOLYEAR => '2026',
            user_profile::FIELD_PREFERREDFAMILY => '山田',
            user_profile::FIELD_PREFERREDGIVEN => '太郎 "たろう"',
        ]);
        $users['teacher'] = $gen->create_eportal_user([
            user_profile::FIELD_SCHOOLCODE => $school,
            user_profile::FIELD_ROLE => 'teacher',
            user_profile::FIELD_GRADE => 'P6',
            user_profile::FIELD_SCHOOLYEAR => '2026',
        ]);
        $users['nouuid'] = $gen->create_eportal_user([
            'uuid' => false,
            user_profile::FIELD_SCHOOLCODE => $school,
            user_profile::FIELD_ROLE => 'student',
        ]);
        $users['otherschool'] = $gen->create_eportal_user([
            user_profile::FIELD_SCHOOLCODE => 'C113210000010',
            user_profile::FIELD_ROLE => 'student',
        ]);
        return $users;
    }

    /**
     * Format: no BOM, header spelled as V6, every value quoted, CRLF, NULL where V6 says.
     */
    public function test_csv_format(): void {
        $this->resetAfterTest();
        $users = $this->create_users();

        $exporter = new roster_exporter('B148210000013');
        $csv = $exporter->to_csv();

        $this->assertStringStartsNotWith("\xEF\xBB\xBF", $csv, 'No BOM');
        $this->assertTrue(mb_check_encoding($csv, 'UTF-8'));
        $lines = explode("\r\n", rtrim($csv, "\r\n"));
        $this->assertSame('"user_master_Identifier","preferred_name","preferred_given_name","preferred_family_name",'
            . '"preferred_middle_name","email","school_year","grades","role","orgs_code","class_title","shusseki_no"', $lines[0]);
        $this->assertCount(3, $lines, 'Header + student + teacher; the user without UUID is skipped');
        $this->assertSame(1, $exporter->get_skipped());

        foreach ($lines as $line) {
            $values = str_getcsv($line, ',', '"', '');
            $this->assertCount(12, $values);
            // Every value is quoted: re-quoting every parsed value gives the same line back.
            $requoted = implode(',', array_map(fn($v) => '"' . str_replace('"', '""', $v) . '"', $values));
            $this->assertSame($requoted, $line);
        }

        $student = str_getcsv($lines[1], ',', '"', '');
        $this->assertSame([
            $users['student']->uuid, '山田 太郎 "たろう"', '太郎 "たろう"', '山田', '', '', '2026', 'P6', 'student',
            'B148210000013', '6年1組', '3',
        ], $student);

        $teacher = str_getcsv($lines[2], ',', '"', '');
        $this->assertSame([
            $users['teacher']->uuid, 'NULL', 'NULL', 'NULL', '', '', '2026', 'NULL', 'teacher', 'B148210000013', 'NULL', '',
        ], $teacher, 'grades and class_title are NULL for a teacher; display names NULL when not held');

        $this->assertStringNotContainsString('C113210000010', $csv, 'One school per file');
        $this->assertStringNotContainsString('taro@example.com', $csv, 'No e-mail unless asked');
    }

    /**
     * Options: e-mail addresses, and assigning UUIDs to users who lack one.
     */
    public function test_options(): void {
        $this->resetAfterTest();
        $this->setAdminUser();
        $users = $this->create_users();

        $csv = (new roster_exporter('B148210000013', true))->to_csv();
        $this->assertStringContainsString('"taro@example.com"', $csv);

        $exporter = new roster_exporter('B148210000013', false, true);
        $rows = $exporter->get_rows();
        $this->assertCount(3, $rows);
        $this->assertSame(0, $exporter->get_skipped());
        $this->assertTrue(identity::is_valid_uuid((string) identity::get_uuid((int) $users['nouuid']->id), true));
    }

    /**
     * A value starting with = + - @ or a tab is written with a leading apostrophe, so that a
     * spreadsheet opening the roster does not run it as a formula.
     */
    public function test_csv_line_neutralises_formulas(): void {
        $line = roster_exporter::csv_line([
            '=HYPERLINK("https://evil.example","x")',
            '+1+1',
            '-2+3',
            '@SUM(A1)',
            "\tTAB",
            'plain',
            'a=b',
            '',
            'NULL',
        ]);
        $this->assertSame(
            '"\'=HYPERLINK(""https://evil.example"",""x"")","\'+1+1","\'-2+3","\'@SUM(A1)","\'' . "\t" . 'TAB",'
                . '"plain","a=b","","NULL"',
            $line
        );
    }

    /**
     * A display name a user can edit cannot smuggle a formula into the roster file.
     */
    public function test_csv_neutralises_formula_in_display_name(): void {
        $this->resetAfterTest();
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');
        $gen->create_eportal_user([
            user_profile::FIELD_SCHOOLCODE => 'B148210000013',
            user_profile::FIELD_ROLE => 'student',
            user_profile::FIELD_PREFERREDFAMILY => '=cmd|\' /C calc\'!A0',
            user_profile::FIELD_PREFERREDGIVEN => 'Taro',
        ]);

        $csv = (new roster_exporter('B148210000013'))->to_csv();

        $this->assertStringContainsString(',"\'=cmd|\' /C calc\'!A0",', $csv);
        $this->assertStringNotContainsString(',"=cmd', $csv);
    }

    /**
     * Assigning UUIDs while exporting writes national identifiers: it needs
     * ltisource/eportal:manageuuid, not only the read capability exportroster.
     */
    public function test_createmissing_requires_manageuuid(): void {
        $this->resetAfterTest();
        $users = $this->create_users();
        $manager = $this->getDataGenerator()->create_user();
        role_assign($this->get_manager_roleid(), $manager->id, \context_system::instance());
        $this->setUser($manager);
        $this->assertTrue(has_capability('ltisource/eportal:exportroster', \context_system::instance()));
        $this->assertFalse(has_capability('ltisource/eportal:manageuuid', \context_system::instance()));

        $refused = false;
        try {
            (new roster_exporter('B148210000013', false, true))->get_rows();
        } catch (\required_capability_exception $e) {
            $refused = true;
        }
        $this->assertTrue($refused, 'A user without manageuuid must not assign UUIDs through the export');
        $this->assertNull(identity::get_uuid((int) $users['nouuid']->id), 'No UUID was assigned');

        // Without createmissing the same user exports as before.
        $this->assertCount(2, (new roster_exporter('B148210000013'))->get_rows());
    }

    /**
     * The id of the manager role.
     *
     * @return int
     */
    private function get_manager_roleid(): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => 'manager'], MUST_EXIST);
    }

    /**
     * Suspended users (for example students who left, suspended by the roster import) are left
     * out by default and included only on request.
     */
    public function test_suspended_users(): void {
        $this->resetAfterTest();
        $users = $this->create_users();
        /** @var \ltisource_eportal_generator $gen */
        $gen = $this->getDataGenerator()->get_plugin_generator('ltisource_eportal');
        $suspended = $gen->create_eportal_user([
            'suspended' => 1,
            user_profile::FIELD_SCHOOLCODE => 'B148210000013',
            user_profile::FIELD_ROLE => 'student',
        ]);

        $csv = (new roster_exporter('B148210000013'))->to_csv();
        $this->assertStringNotContainsString($suspended->uuid, $csv, 'Suspended users are left out by default');
        $this->assertStringContainsString($users['student']->uuid, $csv);

        $csv = (new roster_exporter('B148210000013', false, false, true))->to_csv();
        $this->assertStringContainsString($suspended->uuid, $csv, 'Included when asked for');
    }

    /**
     * School codes on offer, and an invalid school code.
     */
    public function test_school_codes(): void {
        $this->resetAfterTest();
        $this->create_users();
        $this->assertSame(['B148210000013', 'C113210000010'], roster_exporter::get_school_codes());

        $this->expectException(\invalid_parameter_exception::class);
        new roster_exporter('nonsense');
    }
}
