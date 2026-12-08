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

use ltisource_eportal\org;

/**
 * Edit the organisation codes of one course category.
 *
 * Format errors block saving; a wrong check digit or a school type outside the deployment_id
 * list is only a warning, shown after saving (the V6 sample school code itself fails the check
 * digit, V6 p.143).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class category_org_form extends \moodleform {
    /**
     * Form definition.
     *
     * @return void
     */
    protected function definition() {
        $mform = $this->_form;

        $mform->addElement('hidden', 'id');
        $mform->setType('id', PARAM_INT);

        $mform->addElement('text', 'name', get_string('org:name', 'ltisource_eportal'), ['size' => 40, 'maxlength' => 255]);
        $mform->setType('name', PARAM_TEXT);

        $fields = [
            'schoolcode' => 13,
            'municipalitycode' => 6,
            'prefecturecode' => 6,
            'boardcode' => 6,
        ];
        foreach ($fields as $field => $length) {
            $mform->addElement(
                'text',
                $field,
                get_string('org:' . $field, 'ltisource_eportal'),
                ['size' => $length + 2, 'maxlength' => $length]
            );
            $mform->setType($field, PARAM_ALPHANUM);
            $mform->addHelpButton($field, 'org:' . $field, 'ltisource_eportal');
        }

        $this->add_action_buttons();
    }

    /**
     * Validate the code formats.
     *
     * @param array $data
     * @param array $files
     * @return array
     */
    public function validation($data, $files) {
        $errors = parent::validation($data, $files);
        foreach (org::CODES as $code) {
            $value = trim((string) ($data[$code] ?? ''));
            if ($code === 'schoolcode') {
                $value = strtoupper($value);
            }
            if ($value !== '' && !org::is_valid_code($code, $value)) {
                $errors[$code] = get_string('error:invalidcode_' . $code, 'ltisource_eportal');
            }
        }
        return $errors;
    }
}
