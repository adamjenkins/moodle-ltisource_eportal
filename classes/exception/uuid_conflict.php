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

namespace ltisource_eportal\exception;

/**
 * Thrown when a UUID cannot be assigned because the user already has a different one, or the
 * UUID already belongs to another user. Nothing is changed when it is thrown.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class uuid_conflict extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $debuginfo developer detail (never shown to users without debugging)
     */
    public function __construct(string $debuginfo = '') {
        parent::__construct('error:uuidconflict', 'ltisource_eportal', '', null, $debuginfo);
    }
}
