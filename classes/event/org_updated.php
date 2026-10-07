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

namespace ltisource_eportal\event;

/**
 * Event org_updated: The organisation codes of a course category were updated.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class org_updated extends \core\event\base {
    /**
     * Initialise the event data.
     *
     * @return void
     */
    protected function init() {
        $this->data['crud'] = 'u';
        $this->data['edulevel'] = self::LEVEL_OTHER;
        $this->data['objecttable'] = 'ltisource_eportal_org';
    }

    /**
     * Localised event name.
     *
     * @return string
     */
    public static function get_name() {
        return get_string('event:org_updated', 'ltisource_eportal');
    }

    /**
     * Non-localised description (no UUID values: they stay in the plugin's own audit log).
     *
     * @return string
     */
    public function get_description() {
        return "The user with id '{$this->userid}' updated the learning e-portal organisation codes of the course category with id " .
            "'{$this->contextinstanceid}'.";
    }

    /**
     * Validate the event data.
     *
     * @return void
     */
    protected function validate_data() {
        parent::validate_data();
        if ($this->contextlevel != CONTEXT_COURSECAT) {
            throw new \coding_exception('Context level must be CONTEXT_COURSECAT.');
        }
    }

    /**
     * Object id mapping for backup/restore: not restorable.
     *
     * @return array
     */
    public static function get_objectid_mapping() {
        return ['db' => 'ltisource_eportal_org', 'restore' => \core\event\base::NOT_MAPPED];
    }

    /**
     * Mapping of 'other' for backup/restore: nothing to map.
     *
     * @return bool
     */
    public static function get_other_mapping() {
        return false;
    }
}
