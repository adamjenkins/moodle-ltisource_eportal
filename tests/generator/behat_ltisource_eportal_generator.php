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
 * Behat data generator for ltisource_eportal.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2020 Catalyst IT
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_ltisource_eportal_generator extends behat_generator_base {
    /**
     * Entities this generator can create.
     *
     * @return array[]
     */
    protected function get_creatable_entities(): array {
        return [
            'orgs' => [
                'singular' => 'org',
                'datagenerator' => 'behat_org',
                'required' => ['category'],
                'switchids' => ['category' => 'categoryid'],
            ],
            'profiles' => [
                'singular' => 'profile',
                'datagenerator' => 'profile',
                'required' => ['user'],
                'switchids' => ['user' => 'userid'],
            ],
            'test tools' => [
                'singular' => 'test tool',
                'datagenerator' => 'test_tool',
                'required' => ['name'],
                'switchids' => ['course' => 'course'],
            ],
            'tool policies' => [
                'singular' => 'tool policy',
                'datagenerator' => 'tool_policy',
                'required' => ['tool'],
                'switchids' => ['tool' => 'typeid'],
            ],
        ];
    }

    /**
     * Resolve a tool type name to its id (same as behat_mod_lti_generator::get_tool_id()).
     *
     * @param string $name lti_types.name
     * @return int
     */
    protected function get_tool_id(string $name): int {
        global $DB;
        if (!$id = $DB->get_field('lti_types', 'id', ['name' => $name])) {
            throw new coding_exception('The specified tool with name "' . $name . '" does not exist');
        }
        return (int) $id;
    }
}
