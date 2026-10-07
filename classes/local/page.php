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
 * Page set-up for the system-level pages (tool policies, roster export).
 *
 * Administrators get the admin tree page (admin_externalpage_setup) for navigation. Holders of the
 * custom capability without moodle/site:config cannot use the admin tree, because mod_lti
 * registers ltisource settings only for site administrators (settings.php comment), so they get
 * a plain admin-layout page after an explicit capability check.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class page {
    /**
     * Log in, check the capability and set up $PAGE.
     *
     * @param string $section admin_externalpage name
     * @param string $capability capability required in the system context
     * @param \moodle_url $url page URL
     * @param string $title page title
     * @return void
     */
    public static function setup_system_page(string $section, string $capability, \moodle_url $url, string $title): void {
        global $CFG, $PAGE, $SITE;
        require_once($CFG->libdir . '/adminlib.php');

        $context = \context_system::instance();
        require_login(null, false);
        require_capability($capability, $context);

        if (has_capability('moodle/site:config', $context)) {
            admin_externalpage_setup($section, '', null, $url);
        } else {
            $PAGE->set_context($context);
            $PAGE->set_url($url);
            $PAGE->set_pagelayout('admin');
            $PAGE->set_heading($SITE->fullname);
        }
        $PAGE->set_title($title);
    }
}
