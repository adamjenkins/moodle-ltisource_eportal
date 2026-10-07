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

/**
 * Definitions and storage helpers for the eportal* custom profile fields (RELATIONS.md §1.2).
 *
 * Field creation follows core's own pattern in
 * communication/provider/matrix/classes/matrix_user_manager.php:132-181
 * (category insert + user_info_category_created event, then profile_define_*::define_save()).
 *
 * Values are read and written straight in user_info_data, because profile_save_custom_fields()
 * cannot clear a value (it skips null with isset(), user/profile/lib.php:866-889) and fires no
 * event either way.
 *
 * @package    ltisource_eportal
 * @copyright  2023 Stevani Andolo <stevani.andolo@moodle.com>
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class profile_fields {
    /** @var string Shortname of the UUID mirror field. */
    public const UUID = 'eportaluuid';

    /** @var string[] Grade codes (学年コード) [SPEC C-1; V6 p.138]. */
    public const GRADES = ['P1', 'P2', 'P3', 'P4', 'P5', 'P6', 'J1', 'J2', 'J3', 'H1', 'H2', 'H3', 'E1', 'E2', 'E3'];

    /** @var string[] Account types. */
    public const ACCOUNTTYPES = ['S', 'B', 'P'];

    /** @var string[] OneRoster primary roles. */
    public const ROLES = ['student', 'teacher'];

    /**
     * The field definitions, in display order.
     *
     * Visibility values are the PROFILE_VISIBLE_* constants of user/profile/lib.php:30-48
     * ('1' = PRIVATE, '0' = NONE), written as literals so this file needs no require.
     *
     * @return array<string, array> shortname => definition
     */
    public static function definitions(): array {
        $private = '1';
        $none = '0';
        return [
            self::UUID => [
                'datatype' => 'text', 'param1' => 36, 'param2' => 36, 'visible' => $private, 'forceunique' => 1,
            ],
            'eportalaccounttype' => [
                'datatype' => 'menu', 'param1' => implode("\n", self::ACCOUNTTYPES), 'defaultdata' => 'S',
                'visible' => $none, 'forceunique' => 0,
            ],
            'eportalrole' => [
                'datatype' => 'menu', 'param1' => implode("\n", self::ROLES), 'visible' => $none, 'forceunique' => 0,
            ],
            'eportalschoolcode' => [
                'datatype' => 'text', 'param1' => 13, 'param2' => 13, 'visible' => $none, 'forceunique' => 0,
            ],
            'eportalorgcode' => [
                'datatype' => 'text', 'param1' => 6, 'param2' => 6, 'visible' => $none, 'forceunique' => 0,
            ],
            'eportalgrade' => [
                'datatype' => 'menu', 'param1' => implode("\n", self::GRADES), 'visible' => $private, 'forceunique' => 0,
            ],
            'eportalclassname' => [
                'datatype' => 'text', 'param1' => 30, 'param2' => 100, 'visible' => $private, 'forceunique' => 0,
            ],
            'eportalshussekino' => [
                'datatype' => 'text', 'param1' => 4, 'param2' => 4, 'visible' => $none, 'forceunique' => 0,
            ],
            'eportalschoolyear' => [
                'datatype' => 'text', 'param1' => 4, 'param2' => 4, 'visible' => $none, 'forceunique' => 0,
            ],
            'eportalpreferredfamily' => [
                'datatype' => 'text', 'param1' => 30, 'param2' => 100, 'visible' => $private, 'forceunique' => 0,
            ],
            'eportalpreferredgiven' => [
                'datatype' => 'text', 'param1' => 30, 'param2' => 100, 'visible' => $private, 'forceunique' => 0,
            ],
        ];
    }

    /**
     * Create the profile category and every missing field. Existing shortnames are skipped.
     *
     * @return void
     */
    public static function install(): void {
        global $CFG, $DB;

        require_once($CFG->dirroot . '/user/profile/definelib.php');
        require_once($CFG->dirroot . '/user/profile/field/text/define.class.php');
        require_once($CFG->dirroot . '/user/profile/field/menu/define.class.php');

        $categoryid = self::ensure_category();

        foreach (self::definitions() as $shortname => $definition) {
            if ($DB->record_exists('user_info_field', ['shortname' => $shortname])) {
                continue;
            }
            $data = (object) [
                'shortname' => $shortname,
                'name' => get_string('field_' . $shortname, 'ltisource_eportal'),
                'datatype' => $definition['datatype'],
                'description' => '',
                'descriptionformat' => FORMAT_HTML,
                'categoryid' => $categoryid,
                'required' => 0,
                'locked' => 1,
                'visible' => $definition['visible'],
                'forceunique' => $definition['forceunique'],
                'signup' => 0,
                'defaultdata' => $definition['defaultdata'] ?? '',
                'defaultdataformat' => 0,
                'param1' => (string) $definition['param1'],
                'param2' => isset($definition['param2']) ? (string) $definition['param2'] : null,
            ];
            $class = '\\profile_define_' . $definition['datatype'];
            (new $class())->define_save($data);
        }
    }

    /**
     * Adopt UUIDs left in the mirror field into the source-of-truth table.
     *
     * Uninstalling keeps the profile fields and their data (D-2) but drops the plugin tables. On a
     * reinstall the mirror would otherwise look like tampering and be cleared by the observer, which
     * would destroy the national identifiers D-2 is meant to keep. Only well-formed UUIDs of
     * existing users that are not already in the table are adopted; each adoption is logged.
     *
     * @return int number of UUIDs adopted
     */
    public static function adopt_mirror_values(): int {
        global $DB;

        $fieldid = $DB->get_field('user_info_field', 'id', ['shortname' => self::UUID]);
        if (!$fieldid) {
            return 0;
        }
        $sql = "SELECT d.userid, d.data
                  FROM {user_info_data} d
                  JOIN {user} u ON u.id = d.userid AND u.deleted = 0
             LEFT JOIN {ltisource_eportal_uuid} t ON t.userid = d.userid
                 WHERE d.fieldid = :fieldid AND t.id IS NULL";
        $adopted = 0;
        $now = time();
        foreach ($DB->get_records_sql_menu($sql, ['fieldid' => $fieldid]) as $userid => $data) {
            $uuid = strtolower(trim((string) $data));
            if (
                !\ltisource_eportal\identity::is_valid_uuid($uuid)
                    || $DB->record_exists('ltisource_eportal_uuid', ['uuid' => $uuid])
            ) {
                continue;
            }
            $DB->insert_record('ltisource_eportal_uuid', (object) [
                'userid' => $userid,
                'uuid' => $uuid,
                'source' => \ltisource_eportal\identity::SOURCE_ADMIN,
                'timecreated' => $now,
                'timemodified' => $now,
            ]);
            $DB->insert_record('ltisource_eportal_uuid_log', (object) [
                'userid' => $userid,
                'uuid' => $uuid,
                'action' => 'assign',
                'source' => \ltisource_eportal\identity::SOURCE_ADMIN,
                'actorid' => null,
                'reason' => 'Adopted from the eportaluuid profile field at install',
                'timecreated' => $now,
            ]);
            $adopted++;
        }
        return $adopted;
    }

    /**
     * The id of the 学習eポータル profile category, created when missing.
     *
     * @return int
     */
    protected static function ensure_category(): int {
        global $DB;

        $configured = (int) get_config('ltisource_eportal', 'profilecategoryid');
        if ($configured && $DB->record_exists('user_info_category', ['id' => $configured])) {
            return $configured;
        }

        $name = get_string('profilecategory', 'ltisource_eportal');
        $existing = $DB->get_records('user_info_category', ['name' => $name], 'id ASC', 'id', 0, 1);
        if ($existing) {
            $categoryid = (int) reset($existing)->id;
        } else {
            $data = (object) [
                'name' => $name,
                'sortorder' => $DB->count_records('user_info_category') + 1,
            ];
            $categoryid = (int) $DB->insert_record('user_info_category', $data);
            $created = $DB->get_record('user_info_category', ['id' => $categoryid], '*', MUST_EXIST);
            \core\event\user_info_category_created::create_from_category($created)->trigger();
        }
        set_config('profilecategoryid', $categoryid, 'ltisource_eportal');
        return $categoryid;
    }

    /**
     * Field ids of the eportal* fields that exist on this site.
     *
     * @return array<string, int> shortname => user_info_field.id
     */
    public static function get_field_ids(): array {
        global $DB;

        $records = $DB->get_records_list('user_info_field', 'shortname', array_keys(self::definitions()), '', 'shortname, id');
        $ids = [];
        foreach ($records as $record) {
            $ids[$record->shortname] = (int) $record->id;
        }
        return $ids;
    }

    /**
     * Every stored eportal* value of a user (non-empty values only).
     *
     * @param int $userid
     * @return array<string, string> shortname => value
     */
    public static function get_values(int $userid): array {
        global $DB;

        [$insql, $params] = $DB->get_in_or_equal(array_keys(self::definitions()), SQL_PARAMS_NAMED, 'sn');
        $params['userid'] = $userid;
        $sql = "SELECT f.shortname, d.data
                  FROM {user_info_field} f
                  JOIN {user_info_data} d ON d.fieldid = f.id AND d.userid = :userid
                 WHERE f.shortname $insql";
        $values = [];
        foreach ($DB->get_records_sql_menu($sql, $params) as $shortname => $data) {
            if ($data !== null && $data !== '') {
                $values[$shortname] = (string) $data;
            }
        }
        return $values;
    }

    /**
     * Write eportal* values of a user. null or '' removes the stored value. No validation here.
     *
     * @param int $userid
     * @param array $values shortname => value (array<string,?string>)
     * @return void
     */
    public static function set_values(int $userid, array $values): void {
        global $DB;

        $fieldids = self::get_field_ids();
        foreach ($values as $shortname => $value) {
            if (!isset($fieldids[$shortname])) {
                debugging("ltisource_eportal: profile field '{$shortname}' does not exist", DEBUG_DEVELOPER);
                continue;
            }
            $conditions = ['fieldid' => $fieldids[$shortname], 'userid' => $userid];
            $id = $DB->get_field('user_info_data', 'id', $conditions);
            if ($value === null || $value === '') {
                if ($id) {
                    $DB->delete_records('user_info_data', ['id' => $id]);
                }
                continue;
            }
            if ($id) {
                $DB->set_field('user_info_data', 'data', (string) $value, ['id' => $id]);
            } else {
                $DB->insert_record('user_info_data', (object) ($conditions + ['data' => (string) $value, 'dataformat' => 0]));
            }
        }
    }
}
