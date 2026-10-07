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
 * Tests for the role URI table (RELATIONS.md §1.5), row by row.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(roles::class)]
final class roles_test extends \advanced_testcase {
    /**
     * The rows of the table.
     *
     * @return array
     */
    public static function role_table_provider(): array {
        $student = [roles::INST_STUDENT, roles::MEMB_LEARNER];
        $faculty = [roles::INST_FACULTY, roles::MEMB_INSTRUCTOR];
        return [
            'S, student, not instructor' => ['S', 'student', false, $student],
            'S, unset, not instructor' => ['S', null, false, $student],
            'S, teacher, not instructor' => ['S', 'teacher', false, $faculty],
            'S, teacher, instructor' => ['S', 'teacher', true, $faculty],
            'S, student, instructor' => ['S', 'student', true, $faculty],
            'S, unset, instructor' => ['S', null, true, $faculty],
            'B, any, instructor' => ['B', 'teacher', true, [roles::INST_STAFF, roles::MEMB_INSTRUCTOR]],
            'B, any, not instructor' => ['B', null, false, [roles::INST_STAFF, roles::MEMB_LEARNER]],
            'P, any, instructor' => ['P', 'student', true, [roles::INST_STAFF, roles::MEMB_INSTRUCTOR]],
            'P, any, not instructor' => ['P', 'teacher', false, [roles::INST_STAFF, roles::MEMB_LEARNER]],
        ];
    }

    /**
     * Each row of the table.
     *
     * @param string $type account type
     * @param string|null $role eportalrole
     * @param bool $instructor
     * @param string[] $expected
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('role_table_provider')]
    public function test_role_table(string $type, ?string $role, bool $instructor, array $expected): void {
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        identity::set_profile((int) $user->id, [
            user_profile::FIELD_ACCOUNTTYPE => $type,
            user_profile::FIELD_ROLE => $role,
        ]);
        $uris = roles::get_role_uris((int) $user->id, \context_system::instance(), $instructor);

        sort($expected);
        $this->assertSame($expected, $uris);
        foreach ($uris as $uri) {
            $this->assertStringStartsWith('http://purl.imsglobal.org/vocab/lis/v2/', $uri, 'Full URIs only');
            $this->assertStringNotContainsString('Administrator', $uri);
        }
    }

    /**
     * A site administrator is never sent as Administrator (D-4).
     */
    public function test_admin_is_not_administrator(): void {
        $this->resetAfterTest();
        $admin = get_admin();
        $uris = roles::get_role_uris((int) $admin->id, \context_system::instance(), true);
        $this->assertSame([roles::INST_FACULTY, roles::MEMB_INSTRUCTOR], $uris);
    }
}
