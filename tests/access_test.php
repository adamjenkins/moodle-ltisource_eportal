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

use ltisource_eportal\local\page;

/**
 * The pages refuse users without the capability for the record they show.
 *
 * Behat cannot count a thrown exception as a pass, so the refusals are tested here
 * (the pages themselves are covered for the allowed users by tests/behat/access.feature).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(page::class)]
final class access_test extends \advanced_testcase {
    /**
     * A category manager may manage the codes of their own school's category, not of another school's.
     *
     * category.php checks ltisource/eportal:manageorg in the context of the category it shows
     * (category.php:36-37).
     */
    public function test_category_manager_is_limited_to_own_category(): void {
        global $DB;
        $this->resetAfterTest();
        $gen = $this->getDataGenerator();
        $board = $gen->create_category(['name' => 'Board']);
        $sch1 = $gen->create_category(['name' => 'First Primary', 'parent' => $board->id]);
        $sch2 = $gen->create_category(['name' => 'Second Primary', 'parent' => $board->id]);
        $catmgr = $gen->create_user();
        $managerrole = (int)$DB->get_field('role', 'id', ['shortname' => 'manager']);
        role_assign($managerrole, $catmgr->id, \context_coursecat::instance($sch1->id));
        $this->setUser($catmgr);

        require_capability('ltisource/eportal:manageorg', \context_coursecat::instance($sch1->id));
        $this->expectException(\required_capability_exception::class);
        require_capability('ltisource/eportal:manageorg', \context_coursecat::instance($sch2->id));
    }

    /**
     * The tool policies page refuses a user without managetools.
     */
    public function test_tool_policies_page_refuses_without_capability(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        page::setup_system_page(
            'ltisource_eportal_tools',
            'ltisource/eportal:managetools',
            new \moodle_url('/mod/lti/source/eportal/index.php'),
            'x'
        );
    }

    /**
     * The roster export page refuses a user without exportroster.
     */
    public function test_roster_export_page_refuses_without_capability(): void {
        $this->resetAfterTest();
        $this->setUser($this->getDataGenerator()->create_user());
        $this->expectException(\required_capability_exception::class);
        page::setup_system_page(
            'ltisource_eportal_export',
            'ltisource/eportal:exportroster',
            new \moodle_url('/mod/lti/source/eportal/export.php'),
            'x'
        );
    }
}
