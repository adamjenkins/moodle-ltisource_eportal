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
 * Organisation codes per course category, with site defaults.
 *
 * One course category per school. Resolution walks from the context's
 * category to the top; the nearest row with a non-null value for a code wins, then the site
 * default, then null.
 *
 * Raw data access only: no capability checks.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class org {
    /** @var string The table. */
    private const TABLE = 'ltisource_eportal_org';

    /** @var string[] Writable code columns. */
    public const CODES = ['schoolcode', 'municipalitycode', 'prefecturecode', 'boardcode', 'name'];

    /** @var string[] 学校種 codes of the 文科省学校コード (文部科学省「学校コードの取り扱いについて」, 2020-12-22, §1). */
    public const SCHOOL_TYPES = ['A1', 'A2', 'B1', 'C1', 'C2', 'D1', 'D2', 'E1', 'F1', 'F2', 'G1', 'H1', 'H2'];

    /** @var string[] 学校種 codes allowed in an S_ deployment_id: 一条校 小・中・義務・高・中等・特支 (V6 p.50 E). */
    public const DEPLOYMENT_SCHOOL_TYPES = ['B1', 'C1', 'C2', 'D1', 'D2', 'E1'];

    /** @var string[] Sources of a row. */
    public const SOURCES = ['manual', 'oneroster'];

    /**
     * Codes resolved for a context (§1.3 order). Never null; fields may be null.
     *
     * @param \context $context
     * @return org_codes
     */
    public static function resolve_for_context(\context $context): org_codes {
        global $DB;

        $values = array_fill_keys(self::CODES, null);
        $supplier = null;

        $categoryids = self::category_chain($context);
        if ($categoryids) {
            $rows = [];
            foreach ($DB->get_records_list(self::TABLE, 'categoryid', $categoryids) as $row) {
                $rows[(int) $row->categoryid] = $row;
            }
            foreach ($categoryids as $categoryid) {
                if (!isset($rows[$categoryid])) {
                    continue;
                }
                foreach (self::CODES as $code) {
                    $value = $rows[$categoryid]->$code;
                    if ($values[$code] === null && $value !== null && $value !== '') {
                        $values[$code] = (string) $value;
                        $supplier ??= $categoryid;
                    }
                }
            }
        }

        $defaults = [
            'schoolcode' => 'defaultschoolcode',
            'municipalitycode' => 'defaultmunicipalitycode',
            'prefecturecode' => 'defaultprefecturecode',
        ];
        foreach ($defaults as $code => $setting) {
            if ($values[$code] === null) {
                // A default that is not a valid code (e.g. set in config.php) is never used.
                $default = trim((string) get_config('ltisource_eportal', $setting));
                $values[$code] = ($default === '' || !self::is_valid_code($code, $default)) ? null : $default;
            }
        }

        return new org_codes(
            schoolcode: $values['schoolcode'],
            municipalitycode: $values['municipalitycode'],
            prefecturecode: $values['prefecturecode'],
            boardcode: $values['boardcode'],
            name: $values['name'],
            categoryid: $supplier,
        );
    }

    /**
     * The row on this exact category, or null.
     *
     * @param int $categoryid
     * @return org_codes|null
     */
    public static function get_for_category(int $categoryid): ?org_codes {
        global $DB;
        $row = $DB->get_record(self::TABLE, ['categoryid' => $categoryid]);
        if (!$row) {
            return null;
        }
        $blank = fn($v) => ($v === null || $v === '') ? null : (string) $v;
        return new org_codes(
            schoolcode: $blank($row->schoolcode),
            municipalitycode: $blank($row->municipalitycode),
            prefecturecode: $blank($row->prefecturecode),
            boardcode: $blank($row->boardcode),
            name: $blank($row->name),
            categoryid: (int) $row->categoryid,
        );
    }

    /**
     * Upsert the row for a category. A null value leaves a column unchanged, '' clears it.
     *
     * @param int $categoryid
     * @param array $codes keys from self::CODES (array<string,?string>)
     * @param string $source manual | oneroster
     * @return void
     * @throws \invalid_parameter_exception on an unknown key, an invalid code or an unknown category
     */
    public static function set_for_category(int $categoryid, array $codes, string $source): void {
        global $DB, $USER;

        if (!in_array($source, self::SOURCES, true)) {
            throw new \invalid_parameter_exception("Unknown source: {$source}");
        }
        if (!$DB->record_exists('course_categories', ['id' => $categoryid])) {
            throw new \invalid_parameter_exception("Unknown category: {$categoryid}");
        }
        $changes = [];
        foreach ($codes as $code => $value) {
            if (!in_array($code, self::CODES, true)) {
                throw new \invalid_parameter_exception("Unknown organisation code: {$code}");
            }
            if ($value === null) {
                continue;
            }
            $value = trim((string) $value);
            if ($value !== '' && !self::is_valid_code($code, $value)) {
                throw new \invalid_parameter_exception("Invalid value for {$code}");
            }
            $changes[$code] = $value === '' ? null : $value;
        }

        $now = time();
        $userid = (!empty($USER->id) && isloggedin()) ? (int) $USER->id : 0;
        $row = $DB->get_record(self::TABLE, ['categoryid' => $categoryid]);
        if ($row) {
            foreach ($changes as $code => $value) {
                $row->$code = $value;
            }
            $row->source = $source;
            $row->usermodified = $userid;
            $row->timemodified = $now;
            $DB->update_record(self::TABLE, $row);
        } else {
            $row = (object) (array_fill_keys(self::CODES, null) + [
                'categoryid' => $categoryid,
                'source' => $source,
                'usermodified' => $userid,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            foreach ($changes as $code => $value) {
                $row->$code = $value;
            }
            $row->id = $DB->insert_record(self::TABLE, $row);
        }

        \ltisource_eportal\event\org_updated::create([
            'objectid' => $row->id,
            'context' => \context_coursecat::instance($categoryid),
            'other' => ['source' => $source],
        ])->trigger();
    }

    /**
     * Validate one non-empty organisation value.
     *
     * @param string $code a key from self::CODES
     * @param string $value
     * @return bool
     */
    public static function is_valid_code(string $code, string $value): bool {
        return match ($code) {
            'schoolcode' => self::is_valid_school_code($value),
            // 5-digit 団体コード, or 6 digits with the check digit (教育データ標準 5.1 stores 6;
            // V6 p.50 says only 「全国地方公共団体コード」).
            'municipalitycode' => (bool) preg_match('/^\d{5,6}$/', $value),
            // 2-digit JIS X 0401 code or 6-digit 都道府県 団体コード (V6 p.50 does not say which).
            'prefecturecode' => (bool) preg_match('/^(\d{2}|\d{6})$/', $value),
            // MEXT 文科省「教育委員会コード」, 6 digits (V6 p.89).
            'boardcode' => (bool) preg_match('/^\d{6}$/', $value),
            'name' => \core_text::strlen($value) <= 255,
            default => false,
        };
    }

    /**
     * Is this a well-formed 文科省学校コード? 13 characters, or 12 without the check digit.
     * The check digit is NOT enforced: the V6 sample S_C113210000010 (V6 p.143) itself fails it.
     *
     * @param string $code
     * @return bool
     */
    public static function is_valid_school_code(string $code): bool {
        // The prefecture number is not limited to 01-47: MEXT's own worked examples and the V6
        // samples (B148210000013) use 48, so any two digits except 00 are accepted.
        if (!preg_match('/^([A-H][0-9])(0[1-9]|[1-9][0-9])([1-3])([1-9]\d{6})(\d?)$/', $code, $m)) {
            return false;
        }
        return in_array($m[1], self::SCHOOL_TYPES, true);
    }

    /**
     * Warning about a school code.
     *
     * @param string $code
     * @return string|null null = well-formed with a valid check digit; otherwise a lang string key
     *         (component ltisource_eportal) describing the problem
     */
    public static function school_code_warning(string $code): ?string {
        if (!self::is_valid_school_code($code)) {
            return 'warning:schoolcodeformat';
        }
        if (strlen($code) === 12) {
            return 'warning:schoolcodenocheckdigit';
        }
        if ((int) $code[12] !== self::school_code_check_digit(substr($code, 0, 12))) {
            return 'warning:schoolcodecheckdigit';
        }
        if (!in_array(substr($code, 0, 2), self::DEPLOYMENT_SCHOOL_TYPES, true)) {
            return 'warning:schoolcodetype';
        }
        return null;
    }

    /**
     * The 検査数字 of a school code (文部科学省「学校コードにおける検査数字の計算方法について」,
     * 別添1 別紙 of 「学校コードの取り扱いについて」, 2020-12-22): the letter becomes two digits (A=01 … H=08),
     * digits are multiplied by 1 and 2 alternately from the left, two-digit products are replaced
     * by their digit sum, and the check digit is (10 - sum mod 10) mod 10.
     * The source says 「積が 10 を超える桁」; a product of exactly 10 (5 x 2) is treated as 1 + 0,
     * as in the Luhn scheme. Neither MEXT worked example
     * contains that case, so it is unconfirmed; the check digit is only ever a warning.
     *
     * @param string $first12 the first 12 characters of the code
     * @return int
     */
    public static function school_code_check_digit(string $first12): int {
        $digits = sprintf('%02d', ord($first12[0]) - ord('A') + 1) . substr($first12, 1);
        $sum = 0;
        for ($i = 0, $n = strlen($digits); $i < $n; $i++) {
            $product = (int) $digits[$i] * (($i % 2 === 0) ? 1 : 2);
            $sum += intdiv($product, 10) + ($product % 10);
        }
        return (10 - ($sum % 10)) % 10;
    }

    /**
     * Category ids from the context's own category up to the top, nearest first.
     *
     * @param \context $context
     * @return int[]
     */
    private static function category_chain(\context $context): array {
        global $DB;

        $contextids = $context->get_parent_context_ids(true);
        if (!$contextids) {
            return [];
        }
        [$insql, $params] = $DB->get_in_or_equal($contextids, SQL_PARAMS_NAMED, 'ctx');
        $params['level'] = CONTEXT_COURSECAT;
        $map = $DB->get_records_sql_menu(
            "SELECT id, instanceid FROM {context} WHERE contextlevel = :level AND id $insql",
            $params
        );
        $chain = [];
        foreach ($contextids as $contextid) {
            if (isset($map[$contextid])) {
                $chain[] = (int) $map[$contextid];
            }
        }
        return $chain;
    }
}
