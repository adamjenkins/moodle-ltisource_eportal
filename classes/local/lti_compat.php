<?php
// This file is part of Moodle - http://moodle.org/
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
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

namespace ltisource_eportal\local;

/**
 * The tool type lookups the launch route needs, from core_ltix where Moodle has it, else from mod_lti.
 *
 * Moodle 6.0 moves these helpers to core_ltix\helper and deprecates the mod_lti functions (MDL-90303).
 * A deprecation is a debugging() call, and one raised during mod/lti/auth.php with debug display on
 * breaks the launch (MDL-90829). On Moodle 5.3 core_ltix does not exist and the mod_lti functions are used.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class lti_compat {
    /**
     * Whether core_ltix\helper offers a method.
     *
     * @param string $method the method name
     * @return bool
     */
    private static function has_core(string $method): bool {
        return class_exists('\core_ltix\helper') && method_exists('\core_ltix\helper', $method);
    }

    /**
     * Load mod_lti's locallib, for Moodle versions without core_ltix.
     *
     * @return void
     */
    private static function require_locallib(): void {
        global $CFG;
        require_once($CFG->dirroot . '/mod/lti/locallib.php');
    }

    /**
     * The lti_types record of an activity.
     *
     * @param \stdClass $instance the lti record
     * @return \stdClass|false
     */
    public static function get_instance_type(\stdClass $instance) {
        if (self::has_core('get_instance_type')) {
            return \core_ltix\helper::get_instance_type($instance);
        }
        self::require_locallib();
        return lti_get_instance_type($instance);
    }

    /**
     * The tool type whose URL matches a tool URL, as Deep Linking finds it.
     *
     * @param string $url the tool URL
     * @param int|null $courseid the course, or null for site tool types only
     * @return \stdClass|null
     */
    public static function get_tool_by_url_match(string $url, ?int $courseid = null) {
        if (self::has_core('get_tool_by_url_match')) {
            return \core_ltix\helper::get_tool_by_url_match($url, $courseid);
        }
        self::require_locallib();
        return lti_get_tool_by_url_match($url, $courseid);
    }

    /**
     * The configuration of a tool type, keyed by setting name.
     *
     * @param int $typeid lti_types.id
     * @return array
     */
    public static function get_type_config(int $typeid): array {
        if (self::has_core('get_type_config')) {
            return \core_ltix\helper::get_type_config($typeid);
        }
        self::require_locallib();
        return lti_get_type_config($typeid);
    }
}
