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
 * Download the UUID roster CSV of one school (V6 Ⅱ-1.2.1, p.46-47).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->libdir . '/filelib.php');

use ltisource_eportal\form\export_form;
use ltisource_eportal\local\roster_exporter;

$url = new moodle_url('/mod/lti/source/eportal/export.php');
require_login(null, false);
\ltisource_eportal\local\page::setup_system_page(
    'ltisource_eportal_export',
    'ltisource/eportal:exportroster',
    $url,
    get_string('exportroster', 'ltisource_eportal')
);

$codes = roster_exporter::get_school_codes();
// Assigning missing UUIDs writes national identifiers: only for holders of manageuuid.
$cancreatemissing = has_capability('ltisource/eportal:manageuuid', context_system::instance());
$form = new export_form($url, ['schoolcodes' => $codes, 'cancreatemissing' => $cancreatemissing]);

if ($codes && ($data = $form->get_data())) {
    if (!in_array($data->schoolcode, $codes, true)) {
        throw new moodle_exception('error:invalidcode_schoolcode', 'ltisource_eportal', $url);
    }
    $exporter = new roster_exporter(
        $data->schoolcode,
        !empty($data->includeemail),
        $cancreatemissing && !empty($data->createmissing),
        !empty($data->includesuspended)
    );
    $rows = $exporter->get_rows();
    $csv = $exporter->to_csv($rows);

    \ltisource_eportal\event\roster_exported::create([
        'context' => context_system::instance(),
        'other' => [
            'schoolcode' => $data->schoolcode,
            'count' => count($rows),
            'skipped' => $exporter->get_skipped(),
            'includeemail' => !empty($data->includeemail),
        ],
    ])->trigger();

    send_file($csv, $exporter->get_filename(), 0, 0, true, true, 'text/csv; charset=utf-8');
    die();
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('exportroster', 'ltisource_eportal'));
echo html_writer::tag('p', get_string('exportroster_desc', 'ltisource_eportal'));
if (!$codes) {
    echo $OUTPUT->notification(get_string('export:noschools', 'ltisource_eportal'), \core\output\notification::NOTIFY_INFO);
} else {
    $form->display();
}
echo $OUTPUT->footer();
