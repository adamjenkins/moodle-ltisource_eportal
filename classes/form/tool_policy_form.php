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

namespace ltisource_eportal\form;

defined('MOODLE_INTERNAL') || die();

require_once($CFG->libdir . '/formslib.php');

use ltisource_eportal\tool_policy;

/**
 * Edit the 学習eポータル policy of one mod_lti tool type.
 *
 * Custom data: 'warnings' => string[] of already-translated warnings to show above the fields.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class tool_policy_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'typeid');
        $mform->setType('typeid', PARAM_INT);

        foreach ($this->_customdata['warnings'] ?? [] as $warning) {
            $mform->addElement('html', \html_writer::div(s($warning), 'alert alert-warning'));
        }

        $mform->addElement('advcheckbox', 'enabled', get_string('policy:enabled', 'ltisource_eportal'));
        $mform->addHelpButton('enabled', 'policy:enabled', 'ltisource_eportal');

        $mform->addElement('select', 'subjectmode', get_string('policy:subjectmode', 'ltisource_eportal'), [
            tool_policy::SUBJECT_UUID => get_string('policy:subjectmode_uuid', 'ltisource_eportal'),
            tool_policy::SUBJECT_MOODLE => get_string('policy:subjectmode_moodle', 'ltisource_eportal'),
        ]);
        $mform->addHelpButton('subjectmode', 'policy:subjectmode', 'ltisource_eportal');
        $mform->hideIf('subjectmode', 'enabled');

        $mform->addElement('advcheckbox', 'sendname', get_string('policy:sendname', 'ltisource_eportal'));
        $mform->addHelpButton('sendname', 'policy:sendname', 'ltisource_eportal');
        $mform->hideIf('sendname', 'enabled');

        $mform->addElement('advcheckbox', 'sendgrade', get_string('policy:sendgrade', 'ltisource_eportal'));
        $mform->addHelpButton('sendgrade', 'policy:sendgrade', 'ltisource_eportal');
        $mform->hideIf('sendgrade', 'enabled');

        $mform->addElement('advcheckbox', 'sendclassname', get_string('policy:sendclassname', 'ltisource_eportal'));
        $mform->addHelpButton('sendclassname', 'policy:sendclassname', 'ltisource_eportal');
        $mform->hideIf('sendclassname', 'enabled');

        $this->add_action_buttons();
    }
}
