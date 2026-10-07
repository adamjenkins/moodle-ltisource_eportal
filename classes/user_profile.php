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
 * Read-only value object holding a user's 学習eポータル profile (RELATIONS.md §1.4).
 *
 * Public API: other plugins in the suite use it. It does not check capabilities.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class user_profile {
    /** @var string Account type S/B/P. */
    public const FIELD_ACCOUNTTYPE = 'eportalaccounttype';
    /** @var string OneRoster primary role student/teacher. */
    public const FIELD_ROLE = 'eportalrole';
    /** @var string 文科省学校コード. */
    public const FIELD_SCHOOLCODE = 'eportalschoolcode';
    /** @var string Municipality or prefecture code for B/P accounts. */
    public const FIELD_ORGCODE = 'eportalorgcode';
    /** @var string 学年コード. */
    public const FIELD_GRADE = 'eportalgrade';
    /** @var string 主所属クラス名. */
    public const FIELD_CLASSNAME = 'eportalclassname';
    /** @var string 出席番号. */
    public const FIELD_SHUSSEKINO = 'eportalshussekino';
    /** @var string 年度. */
    public const FIELD_SCHOOLYEAR = 'eportalschoolyear';
    /** @var string 表示氏名(姓). */
    public const FIELD_PREFERREDFAMILY = 'eportalpreferredfamily';
    /** @var string 表示氏名(名). */
    public const FIELD_PREFERREDGIVEN = 'eportalpreferredgiven';

    /**
     * Constructor.
     *
     * @param int $userid
     * @param string|null $uuid lower-case UUID from the source-of-truth table
     * @param string $accounttype S, B or P
     * @param string|null $role student or teacher
     * @param string|null $schoolcode
     * @param string|null $orgcode
     * @param string|null $grade
     * @param string|null $classname
     * @param string|null $shussekino
     * @param string|null $schoolyear
     * @param string|null $preferredfamily
     * @param string|null $preferredgiven
     */
    public function __construct(
        /** @var int Moodle user id */
        public readonly int $userid,
        /** @var string|null lower-case UUID from the source-of-truth table */
        public readonly ?string $uuid,
        /** @var string S, B or P */
        public readonly string $accounttype,
        /** @var string|null student or teacher */
        public readonly ?string $role,
        /** @var string|null 文科省学校コード */
        public readonly ?string $schoolcode,
        /** @var string|null municipality or prefecture code (B/P accounts) */
        public readonly ?string $orgcode,
        /** @var string|null 学年コード */
        public readonly ?string $grade,
        /** @var string|null 主所属クラス名 */
        public readonly ?string $classname,
        /** @var string|null 出席番号 */
        public readonly ?string $shussekino,
        /** @var string|null 年度 */
        public readonly ?string $schoolyear,
        /** @var string|null 表示氏名(姓) */
        public readonly ?string $preferredfamily,
        /** @var string|null 表示氏名(名) */
        public readonly ?string $preferredgiven,
    ) {
    }

    /**
     * Every writable field shortname (all FIELD_* constants).
     *
     * @return string[]
     */
    public static function writable_fields(): array {
        return [
            self::FIELD_ACCOUNTTYPE, self::FIELD_ROLE, self::FIELD_SCHOOLCODE, self::FIELD_ORGCODE, self::FIELD_GRADE,
            self::FIELD_CLASSNAME, self::FIELD_SHUSSEKINO, self::FIELD_SCHOOLYEAR, self::FIELD_PREFERREDFAMILY,
            self::FIELD_PREFERREDGIVEN,
        ];
    }
}
