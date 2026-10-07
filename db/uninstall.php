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

/**
 * Uninstall steps for ltisource_eportal.
 *
 * The plugin tables are dropped by core. The eportal* custom profile fields and their data are
 * deliberately kept (decision D-2, RELATIONS.md §1.2): national UUIDs must survive a reinstall.
 * README.md explains how an administrator removes them by hand.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Remove plugin configuration; keep the profile fields and their data.
 *
 * @return bool
 */
function xmldb_ltisource_eportal_uninstall() {
    unset_all_config_for_plugin('ltisource_eportal');
    return true;
}
