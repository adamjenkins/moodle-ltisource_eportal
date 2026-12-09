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
 * Read-only value object: what a launch to a tool may disclose.
 *
 * The 学習eポータル profile is opt-in per mod_lti tool type; the site default is off, because a
 * UUID sub breaks Moodle's own AGS/NRPS for that tool.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class tool_policy {
    /** @var string sub = the UUID. */
    public const SUBJECT_UUID = 'uuid';
    /** @var string sub = Moodle's own user id (leave Moodle's sub). */
    public const SUBJECT_MOODLE = 'moodle';

    /** @var string The table. */
    private const TABLE = 'ltisource_eportal_tool';

    /**
     * Constructor.
     *
     * @param bool $enabled the 学習eポータル profile applies to launches
     * @param string $subjectmode SUBJECT_UUID or SUBJECT_MOODLE
     * @param bool $sendname send display names (name/given_name/family_name, V6 p.78-79)
     * @param bool $sendgrade send custom grade (V6 p.79)
     * @param bool $sendclassname send custom classname (V6 p.79)
     */
    public function __construct(
        /** @var bool the 学習eポータル profile applies to launches */
        public readonly bool $enabled,
        /** @var string SUBJECT_UUID or SUBJECT_MOODLE */
        public readonly string $subjectmode,
        /** @var bool send display names (name/given_name/family_name, V6 p.78-79) */
        public readonly bool $sendname,
        /** @var bool send custom grade (V6 p.79) */
        public readonly bool $sendgrade,
        /** @var bool send custom classname (V6 p.79) */
        public readonly bool $sendclassname,
    ) {
        if (!in_array($subjectmode, [self::SUBJECT_UUID, self::SUBJECT_MOODLE], true)) {
            throw new \coding_exception("Unknown subject mode: {$subjectmode}");
        }
    }

    /**
     * The policy for an lti_types.id.
     *
     * - A type with its own policy row gets that row.
     * - A site-level type (lti_types.course = SITEID, added by an administrator) without a row
     *   follows the site default.
     * - A course-level type (added by a teacher in a course) without a row is off: no administrator
     *   has looked at it, so it never receives the UUID, names, grade or class by default.
     * - A type that no longer exists is off, and a row left behind for it is deleted, so that a new
     *   type that gets the same id cannot inherit the old policy.
     *
     * @param int $typeid
     * @return self
     */
    public static function for_lti_type(int $typeid): self {
        global $DB;
        $course = $DB->get_field('lti_types', 'course', ['id' => $typeid]);
        if ($course === false) {
            $DB->delete_records(self::TABLE, ['typeid' => $typeid]);
            return self::off();
        }
        $row = $DB->get_record(self::TABLE, ['typeid' => $typeid]);
        if ($row) {
            return new self(
                enabled: (bool) $row->enabled,
                subjectmode: $row->subjectmode === self::SUBJECT_MOODLE ? self::SUBJECT_MOODLE : self::SUBJECT_UUID,
                sendname: (bool) $row->sendname,
                sendgrade: (bool) $row->sendgrade,
                sendclassname: (bool) $row->sendclassname,
            );
        }
        if ((int) $course !== (int) SITEID) {
            return self::off();
        }
        return self::site_default();
    }

    /**
     * The policy of a tool type that has none and may not follow the site default: everything off.
     *
     * @return self
     */
    public static function off(): self {
        return new self(
            enabled: false,
            subjectmode: self::SUBJECT_UUID,
            sendname: false,
            sendgrade: false,
            sendclassname: false,
        );
    }

    /**
     * Delete the policy rows of tool types that no longer exist. mod_lti fires no event when a
     * type is deleted (lti_delete_type() in mod/lti/locallib.php), so the tool policies page calls
     * this, and for_lti_type() deletes such a row when it meets one.
     *
     * @return void
     */
    public static function prune_orphans(): void {
        global $DB;
        $DB->delete_records_select(self::TABLE, 'typeid NOT IN (SELECT id FROM {lti_types})');
    }

    /**
     * The site default policy (settings defaultenabled, defaultsendname, defaultsendgrade,
     * defaultsendclassname; all off unless an administrator changes them). It applies only to
     * site-level tool types without a policy row of their own (see for_lti_type()).
     *
     * @return self
     */
    public static function site_default(): self {
        $config = get_config('ltisource_eportal');
        return new self(
            enabled: !empty($config->defaultenabled),
            subjectmode: self::SUBJECT_UUID,
            sendname: !empty($config->defaultsendname),
            sendgrade: !empty($config->defaultsendgrade),
            sendclassname: !empty($config->defaultsendclassname),
        );
    }

    /**
     * MEXCBT: enabled, UUID, nothing optional (MEXCBT needs no name, grade or class [V6 p.48-55]).
     *
     * @return self
     */
    public static function for_mexcbt(): self {
        return new self(
            enabled: true,
            subjectmode: self::SUBJECT_UUID,
            sendname: false,
            sendgrade: false,
            sendclassname: false,
        );
    }

    /**
     * Does this tool type have its own policy row?
     *
     * @param int $typeid
     * @return bool
     */
    public static function has_policy(int $typeid): bool {
        global $DB;
        return $DB->record_exists(self::TABLE, ['typeid' => $typeid]);
    }

    /**
     * Store the policy for a tool type (upsert). Caller checks ltisource/eportal:managetools.
     *
     * @param int $typeid lti_types.id
     * @param self $policy
     * @return void
     */
    public static function save_for_lti_type(int $typeid, self $policy): void {
        global $DB, $USER;
        if (!$DB->record_exists('lti_types', ['id' => $typeid])) {
            throw new \invalid_parameter_exception("Unknown tool type: {$typeid}");
        }
        $now = time();
        $fields = [
            'enabled' => (int) $policy->enabled,
            'subjectmode' => $policy->subjectmode,
            'sendname' => (int) $policy->sendname,
            'sendgrade' => (int) $policy->sendgrade,
            'sendclassname' => (int) $policy->sendclassname,
            'usermodified' => (!empty($USER->id) && isloggedin()) ? (int) $USER->id : 0,
            'timemodified' => $now,
        ];
        $row = $DB->get_record(self::TABLE, ['typeid' => $typeid]);
        if ($row) {
            $DB->update_record(self::TABLE, (object) (['id' => $row->id] + $fields));
        } else {
            $DB->insert_record(self::TABLE, (object) (['typeid' => $typeid, 'timecreated' => $now] + $fields));
        }
    }

    /**
     * Remove a tool type's own policy, so that a site-level type follows the site default again and
     * a course-level type is off.
     *
     * @param int $typeid
     * @return void
     */
    public static function delete_for_lti_type(int $typeid): void {
        global $DB;
        $DB->delete_records(self::TABLE, ['typeid' => $typeid]);
    }

    /**
     * Warnings for a tool type whose Moodle services expect Moodle user ids:
     * with a UUID sub, the tool's AGS score posts and NRPS lookups will not match Moodle users.
     *
     * @param int $typeid lti_types.id
     * @return string[] translated warnings
     */
    public static function get_service_warnings(int $typeid): array {
        $config = local\lti_compat::get_type_config($typeid);
        // Moodle 6.0 renames these settings to ltixservice_* on upgrade (MDL-90827, MDL-90828).
        $setting = fn(string $name): bool => !empty($config['ltiservice_' . $name]) || !empty($config['ltixservice_' . $name]);
        $warnings = [];
        if ($setting('gradesynchronization')) {
            $warnings[] = get_string('warning:ags', 'ltisource_eportal');
        }
        if ($setting('memberships')) {
            $warnings[] = get_string('warning:nrps', 'ltisource_eportal');
        }
        return $warnings;
    }
}
