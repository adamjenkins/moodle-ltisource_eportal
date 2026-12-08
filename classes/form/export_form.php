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

/**
 * Choose the school for the UUID roster CSV (one school code per file, V6 p.46).
 *
 * Custom data: 'schoolcodes' => string[] of the codes that can be exported;
 * 'cancreatemissing' => bool, whether the user holds ltisource/eportal:manageuuid (the option to
 * assign missing UUIDs is shown only then).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class export_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;
        $codes = $this->_customdata['schoolcodes'] ?? [];

        $mform->addElement(
            'select',
            'schoolcode',
            get_string('org:schoolcode', 'ltisource_eportal'),
            array_combine($codes, $codes)
        );
        $mform->addRule('schoolcode', null, 'required', null, 'client');

        $mform->addElement('advcheckbox', 'includeemail', get_string('export:includeemail', 'ltisource_eportal'));
        $mform->addHelpButton('includeemail', 'export:includeemail', 'ltisource_eportal');
        $mform->setDefault('includeemail', 0);

        $mform->addElement('advcheckbox', 'includesuspended', get_string('export:includesuspended', 'ltisource_eportal'));
        $mform->addHelpButton('includesuspended', 'export:includesuspended', 'ltisource_eportal');
        $mform->setDefault('includesuspended', 0);

        if (!empty($this->_customdata['cancreatemissing'])) {
            $mform->addElement('advcheckbox', 'createmissing', get_string('export:createmissing', 'ltisource_eportal'));
            $mform->addHelpButton('createmissing', 'export:createmissing', 'ltisource_eportal');
            $mform->setDefault('createmissing', 0);
        }

        $this->add_action_buttons(false, get_string('export:download', 'ltisource_eportal'));
    }
}
