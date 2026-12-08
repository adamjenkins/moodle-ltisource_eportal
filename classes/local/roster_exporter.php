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

namespace ltisource_eportal\local;

use ltisource_eportal\identity;
use ltisource_eportal\org;
use ltisource_eportal\user_profile;

/**
 * The 名簿情報 CSV of 標準モデル Ver. 6.00 Ⅱ-1.2.1 (V6 p.42, p.46-47, p.79).
 *
 * - UTF-8 without BOM; every value in double quotes; CRLF line ends.
 * - Header with the column names exactly as printed in V6 (user_master_Identifier, shusseki_no …).
 * - One 文科省学校コード per file: the exporter is built for one school code.
 * - "NULL" where V6 says so: display names the portal does not hold, grades of teachers,
 *   class_title when the user has no main class.
 *
 * Users are those whose eportalschoolcode profile value equals the school code. Suspended users
 * are left out unless $includesuspended is set. Users without a UUID are skipped unless
 * $createmissing is set (then a v4 UUID is assigned and logged; this writes national identifiers,
 * so it needs ltisource/eportal:manageuuid in the system context). E-mail addresses are written
 * only when $includeemail is set (privacy by default).
 *
 * A value that starts with = + - @, a tab or a carriage return gets a leading apostrophe, so that a
 * spreadsheet opening the file does not run it as a formula. UUIDs, codes, numbers and "NULL"
 * never start with these characters.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class roster_exporter {
    /** @var string[] Column names, spelled as in V6 p.46-47. */
    public const COLUMNS = [
        'user_master_Identifier', 'preferred_name', 'preferred_given_name', 'preferred_family_name',
        'preferred_middle_name', 'email', 'school_year', 'grades', 'role', 'orgs_code', 'class_title', 'shusseki_no',
    ];

    /** @var string The literal V6 uses for "not held". */
    public const NULL = 'NULL';

    /** @var int Users skipped because they had no UUID. */
    private int $skipped = 0;

    /**
     * Constructor.
     *
     * @param string $schoolcode the 文科省学校コード of the file
     * @param bool $includeemail write e-mail addresses
     * @param bool $createmissing assign a UUID to users who lack one instead of skipping them
     *        (requires ltisource/eportal:manageuuid)
     * @param bool $includesuspended include suspended users
     * @throws \invalid_parameter_exception for an invalid school code
     * @throws \required_capability_exception when $createmissing is set without manageuuid
     */
    public function __construct(
        /** @var string the 文科省学校コード of the file */
        private readonly string $schoolcode,
        /** @var bool write e-mail addresses */
        private readonly bool $includeemail = false,
        /** @var bool assign a UUID to users who lack one instead of skipping them */
        private readonly bool $createmissing = false,
        /** @var bool include suspended users */
        private readonly bool $includesuspended = false,
    ) {
        if (!org::is_valid_school_code($schoolcode)) {
            throw new \invalid_parameter_exception('Invalid school code');
        }
        if ($createmissing) {
            require_capability('ltisource/eportal:manageuuid', \context_system::instance());
        }
    }

    /**
     * School codes that can be exported: those held in users' eportalschoolcode values.
     *
     * @return string[] sorted
     */
    public static function get_school_codes(): array {
        global $DB;
        $sql = "SELECT DISTINCT " . $DB->sql_compare_text('d.data', 13) . " AS code
                  FROM {user_info_data} d
                  JOIN {user_info_field} f ON f.id = d.fieldid
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
                 WHERE f.shortname = :shortname";
        $codes = array_filter(
            $DB->get_fieldset_sql($sql, ['shortname' => user_profile::FIELD_SCHOOLCODE]),
            fn($code) => org::is_valid_school_code((string) $code)
        );
        $codes = array_values(array_unique(array_map('strval', $codes)));
        sort($codes);
        return $codes;
    }

    /**
     * The data rows (without the header), in the column order of self::COLUMNS.
     *
     * @return string[][]
     */
    public function get_rows(): array {
        global $DB;

        $this->skipped = 0;
        $datacompare = $DB->sql_compare_text('d.data', 13);
        $suspended = $this->includesuspended ? '' : 'AND u.suspended = 0';
        $sql = "SELECT u.id, u.email
                  FROM {user} u
                  JOIN {user_info_data} d ON d.userid = u.id
                  JOIN {user_info_field} f ON f.id = d.fieldid AND f.shortname = :shortname
                 WHERE u.deleted = 0 {$suspended} AND {$datacompare} = :schoolcode
              ORDER BY u.id ASC";
        $params = ['shortname' => user_profile::FIELD_SCHOOLCODE, 'schoolcode' => $this->schoolcode];
        $users = $DB->get_records_sql($sql, $params);

        $rows = [];
        foreach ($users as $user) {
            $profile = identity::get_profile((int) $user->id);
            $uuid = $profile->uuid;
            if ($uuid === null) {
                if (!$this->createmissing) {
                    $this->skipped++;
                    continue;
                }
                $uuid = identity::get_or_create_uuid((int) $user->id);
            }
            $family = (string) $profile->preferredfamily;
            $given = (string) $profile->preferredgiven;
            $hasname = $family !== '' || $given !== '';
            $isteacher = $profile->role === 'teacher';
            $rows[] = [
                $uuid,
                $hasname ? trim($family . ' ' . $given) : self::NULL,
                $given !== '' ? $given : self::NULL,
                $family !== '' ? $family : self::NULL,
                '',
                $this->includeemail ? (string) $user->email : '',
                (string) $profile->schoolyear,
                $isteacher ? self::NULL : ($profile->grade ?? self::NULL),
                $isteacher ? 'teacher' : 'student',
                $this->schoolcode,
                $profile->classname !== null ? $profile->classname : self::NULL,
                (string) $profile->shussekino,
            ];
        }
        return $rows;
    }

    /**
     * Users skipped by the last get_rows() call because they had no UUID.
     *
     * @return int
     */
    public function get_skipped(): int {
        return $this->skipped;
    }

    /**
     * The whole file: header plus rows, every value quoted, CRLF, no BOM.
     *
     * @param string[][]|null $rows rows from get_rows(); null = call it
     * @return string
     */
    public function to_csv(?array $rows = null): string {
        $rows ??= $this->get_rows();
        $lines = [self::csv_line(self::COLUMNS)];
        foreach ($rows as $row) {
            $lines[] = self::csv_line($row);
        }
        return implode("\r\n", $lines) . "\r\n";
    }

    /**
     * Suggested file name.
     *
     * @return string
     */
    public function get_filename(): string {
        return 'eportal_roster_' . $this->schoolcode . '_' . date('Ymd') . '.csv';
    }

    /**
     * One CSV line with every value quoted and quotes doubled (RFC 4180). A value starting with
     * = + - @, a tab or a carriage return gets a leading apostrophe (CSV formula injection), and
     * line breaks inside a value become spaces.
     *
     * @param array $values
     * @return string
     */
    public static function csv_line(array $values): string {
        return implode(',', array_map(
            function ($value): string {
                $value = (string) $value;
                if ($value !== '' && strpos("=+-@\t\r", $value[0]) !== false) {
                    $value = "'" . $value;
                }
                return '"' . str_replace('"', '""', str_replace(["\r", "\n"], ' ', $value)) . '"';
            },
            $values
        ));
    }
}
