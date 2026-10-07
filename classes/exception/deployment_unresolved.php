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
 * Thrown by claim_builder::get_claims(true) when no deployment_id can be resolved for the user
 * in the context (no school, municipality or prefecture code anywhere).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class deployment_unresolved extends \moodle_exception {
    /**
     * Constructor.
     *
     * @param string $debuginfo developer detail
     */
    public function __construct(string $debuginfo = '') {
        parent::__construct('error:deploymentunresolved', 'ltisource_eportal', '', null, $debuginfo);
    }
}
