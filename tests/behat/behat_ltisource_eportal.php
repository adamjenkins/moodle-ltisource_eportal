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

// NOTE: no MOODLE_INTERNAL test here, this file may be required by behat before including /config.php.

require_once(__DIR__ . '/../../../../../../lib/behat/behat_base.php');

use Behat\Mink\Exception\ExpectationException;

/**
 * Behat steps for ltisource_eportal launches.
 *
 * @package    ltisource_eportal
 * @category   test
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class behat_ltisource_eportal extends behat_base {
    /**
     * Launch an External tool activity (by its name) and wait for the test tool's claim page.
     *
     * @Given /^I launch the "(?P<name_string>(?:[^"]|\\")*)" external tool activity$/
     * @param string $name activity name
     */
    public function i_launch_the_external_tool_activity(string $name): void {
        global $DB;
        $lti = $DB->get_record('lti', ['name' => $name], '*', MUST_EXIST);
        $cm = get_coursemodule_from_instance('lti', $lti->id, $lti->course, false, MUST_EXIST);
        $url = new moodle_url('/mod/lti/launch.php', ['id' => $cm->id]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $this->wait_for_claims();
    }

    /**
     * Start a Deep Linking request to a tool type in a course and wait for the test tool's claim page.
     *
     * @Given /^I start a deep linking request to the "(?P<tool>(?:[^"]|\\")*)" tool in course "(?P<course_string>(?:[^"]|\\")*)"$/
     * @param string $toolname lti_types.name
     * @param string $shortname course short name
     */
    public function i_start_a_deep_linking_request(string $toolname, string $shortname): void {
        global $DB;
        $typeid = $DB->get_field('lti_types', 'id', ['name' => $toolname], MUST_EXIST);
        $courseid = $DB->get_field('course', 'id', ['shortname' => $shortname], MUST_EXIST);
        $url = new moodle_url('/mod/lti/contentitem.php', ['id' => $typeid, 'course' => $courseid]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
        $this->wait_for_claims();
    }

    /**
     * Check a claim shown by the test tool.
     *
     * @Then /^the launched claim "(?P<claim_string>(?:[^"]|\\")*)" should be "(?P<value_string>(?:[^"]|\\")*)"$/
     * @param string $claim full claim name
     * @param string $expected expected text (JSON for arrays/objects)
     */
    public function the_launched_claim_should_be(string $claim, string $expected): void {
        $actual = $this->get_claim_text($claim);
        if ($actual !== $expected) {
            throw new ExpectationException("Claim '{$claim}' is '{$actual}', expected '{$expected}'", $this->getSession());
        }
    }

    /**
     * Check a claim shown by the test tool against a regular expression.
     *
     * @Then /^the launched claim "(?P<claim_string>(?:[^"]|\\")*)" should match "(?P<regex_string>(?:[^"]|\\")*)"$/
     * @param string $claim full claim name
     * @param string $regex PCRE pattern including delimiters
     */
    public function the_launched_claim_should_match(string $claim, string $regex): void {
        $actual = $this->get_claim_text($claim);
        if (!preg_match($regex, $actual)) {
            throw new ExpectationException("Claim '{$claim}' is '{$actual}', which does not match {$regex}", $this->getSession());
        }
    }

    /**
     * Check that a claim is not shown, or is empty.
     *
     * @Then /^the launched claim "(?P<claim_string>(?:[^"]|\\")*)" should be empty$/
     * @param string $claim full claim name
     */
    public function the_launched_claim_should_be_empty(string $claim): void {
        $row = $this->find_claim_row($claim);
        $value = $row ? trim($row->find('css', 'td')->getText()) : '';
        if ($value !== '' && $value !== '""' && $value !== 'null') {
            throw new ExpectationException("Claim '{$claim}' is '{$value}', expected it empty or absent", $this->getSession());
        }
    }

    /**
     * Check that a claim does not match a regular expression (absent claims pass).
     *
     * @Then /^the launched claim "(?P<claim_string>(?:[^"]|\\")*)" should not match "(?P<regex_string>(?:[^"]|\\")*)"$/
     * @param string $claim full claim name
     * @param string $regex PCRE pattern including delimiters
     */
    public function the_launched_claim_should_not_match(string $claim, string $regex): void {
        $row = $this->find_claim_row($claim);
        $actual = $row ? trim($row->find('css', 'td')->getText()) : '';
        if (preg_match($regex, $actual)) {
            throw new ExpectationException("Claim '{$claim}' is '{$actual}', which matches {$regex}", $this->getSession());
        }
    }

    /**
     * Open the organisation codes page of a course category.
     *
     * @Given /^I am on the eportal organisation codes page for category "(?P<idnumber_string>(?:[^"]|\\")*)"$/
     * @param string $idnumber category idnumber
     */
    public function i_am_on_the_org_codes_page(string $idnumber): void {
        global $DB;
        $id = $DB->get_field('course_categories', 'id', ['idnumber' => $idnumber], MUST_EXIST);
        $url = new moodle_url('/mod/lti/source/eportal/category.php', ['id' => $id]);
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Open the tool policies page.
     *
     * @Given /^I am on the eportal tool policies page$/
     */
    public function i_am_on_the_tool_policies_page(): void {
        $url = new moodle_url('/mod/lti/source/eportal/index.php');
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Open the UUID roster export page.
     *
     * @Given /^I am on the eportal roster export page$/
     */
    public function i_am_on_the_roster_export_page(): void {
        $url = new moodle_url('/mod/lti/source/eportal/export.php');
        $this->getSession()->visit($this->locate_path($url->out_as_local_url(false)));
    }

    /**
     * Wait until the test tool shows its claim table.
     *
     * @return void
     */
    protected function wait_for_claims(): void {
        $this->ensure_element_exists('#ltisource-eportal-claims', 'css_element');
    }

    /**
     * The row of a claim, or null.
     *
     * @param string $claim
     * @return \Behat\Mink\Element\NodeElement|null
     */
    protected function find_claim_row(string $claim) {
        $selector = '#ltisource-eportal-claims tr[data-claim="' . str_replace('"', '\\"', $claim) . '"]';
        return $this->getSession()->getPage()->find('css', $selector);
    }

    /**
     * The text of a claim's value cell.
     *
     * @param string $claim
     * @return string
     */
    protected function get_claim_text(string $claim): string {
        $row = $this->find_claim_row($claim);
        if (!$row) {
            throw new ExpectationException("Claim '{$claim}' was not sent", $this->getSession());
        }
        return trim($row->find('css', 'td')->getText());
    }
}
