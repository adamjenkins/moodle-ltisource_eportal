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

use ltisource_eportal\org;

/**
 * Admin setting for the default 文科省学校コード: empty, or a code that
 * org::is_valid_school_code() accepts (the same check as the course category form).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class setting_schoolcode extends \admin_setting_configtext {
    /**
     * Constructor.
     *
     * @param string $name 'ltisource_eportal/defaultschoolcode'
     * @param string|\lang_string $visiblename
     * @param string|\lang_string $description
     * @param string $defaultsetting
     */
    public function __construct($name, $visiblename, $description, $defaultsetting) {
        parent::__construct($name, $visiblename, $description, $defaultsetting, PARAM_RAW, 15);
    }

    /**
     * Store the trimmed value after validation.
     *
     * @param string $data
     * @return string '' on success, else an error message
     */
    public function write_setting($data) {
        return parent::write_setting(trim((string) $data));
    }

    /**
     * Empty, or a well-formed school code.
     *
     * @param string $data
     * @return true|string true when valid, else an error message
     */
    public function validate($data) {
        $data = (string) $data;
        if ($data === '' || org::is_valid_school_code($data)) {
            return true;
        }
        return get_string('error:invalidcode_schoolcode', 'ltisource_eportal');
    }
}
