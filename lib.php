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
 * Legacy callbacks for ltisource_eportal.
 *
 * mod_lti has no Hooks-API equivalent of before_launch in 5.3
 * (dev-docs/gakushu-e-portal/RELATIONS.md §2.1), so the legacy callback is the route.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

/**
 * Adjust the parameters of an mod_lti launch before it is signed.
 *
 * Called by mod_lti for resource link launches (locallib.php lti_get_launch_data()) and for
 * Deep Linking requests (lti_build_content_item_selection_request()). The returned array is
 * array_merge()d into the request parameters, then lti_sign_jwt() builds the id_token.
 *
 * @param stdClass $instance the lti record plus cmid, or a stub with only ->course for Deep Linking
 * @param string $endpoint the tool URL
 * @param array $requestparams the parameters built so far
 * @return array parameters to add or overwrite; [] when the 学習eポータル profile is off for the tool
 */
function ltisource_eportal_before_launch($instance, $endpoint, $requestparams): array {
    return \ltisource_eportal\local\launch_adapter::before_launch($instance, (string) $endpoint, (array) $requestparams);
}

/**
 * Add the "Learning e-portal organisation codes" link to a course category's settings menu.
 *
 * @param navigation_node $navigation the category settings node
 * @param context $coursecategorycontext the category context
 * @return void
 */
function ltisource_eportal_extend_navigation_category_settings(navigation_node $navigation, context $coursecategorycontext): void {
    if (!has_capability('ltisource/eportal:manageorg', $coursecategorycontext)) {
        return;
    }
    $url = new moodle_url('/mod/lti/source/eportal/category.php', ['id' => $coursecategorycontext->instanceid]);
    $node = navigation_node::create(
        get_string('orgcodes', 'ltisource_eportal'),
        $url,
        navigation_node::TYPE_SETTING,
        null,
        'ltisource_eportal_orgcodes',
        new pix_icon('i/settings', '')
    );
    $navigation->add_node($node);
}
