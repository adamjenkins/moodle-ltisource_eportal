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
 * Organisation codes of a course category (RELATIONS.md §1.3; owner decision 7).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');

use ltisource_eportal\form\category_org_form;
use ltisource_eportal\org;

$id = required_param('id', PARAM_INT);

$category = $DB->get_record('course_categories', ['id' => $id], '*', MUST_EXIST);
$context = context_coursecat::instance($id);
$url = new moodle_url('/mod/lti/source/eportal/category.php', ['id' => $id]);

require_login(null, false);
require_capability('ltisource/eportal:manageorg', $context);

$PAGE->set_url($url);
$PAGE->set_category_by_id($id);
$PAGE->set_pagelayout('admin');
$categoryname = format_string($category->name, true, ['context' => $context]);
$PAGE->set_title(get_string('orgcodes', 'ltisource_eportal') . moodle_page::TITLE_SEPARATOR . $categoryname);
$PAGE->set_heading($categoryname);

$current = org::get_for_category($id);
$form = new category_org_form($url);
$form->set_data([
    'id' => $id,
    'name' => $current?->name ?? '',
    'schoolcode' => $current?->schoolcode ?? '',
    'municipalitycode' => $current?->municipalitycode ?? '',
    'prefecturecode' => $current?->prefecturecode ?? '',
    'boardcode' => $current?->boardcode ?? '',
]);

$returnurl = new moodle_url('/course/index.php', ['categoryid' => $id]);
if ($form->is_cancelled()) {
    redirect($returnurl);
} else if ($data = $form->get_data()) {
    $codes = [];
    foreach (org::CODES as $code) {
        // An empty value clears a code; every field is on the form, so none is left unchanged.
        $codes[$code] = trim((string) ($data->$code ?? ''));
    }
    $codes['schoolcode'] = strtoupper($codes['schoolcode']);
    org::set_for_category($id, $codes, 'manual');

    if ($codes['schoolcode'] !== '' && ($warning = org::school_code_warning($codes['schoolcode'])) !== null) {
        redirect(
            $url,
            get_string('orgsavedwithwarning', 'ltisource_eportal', get_string($warning, 'ltisource_eportal')),
            null,
            \core\output\notification::NOTIFY_WARNING
        );
    }
    redirect($url, get_string('orgsaved', 'ltisource_eportal'), null, \core\output\notification::NOTIFY_SUCCESS);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('orgcodes', 'ltisource_eportal'));
echo html_writer::tag('p', get_string('orgcodes_desc', 'ltisource_eportal'));

// What launches from courses in this category will actually use.
$effective = org::resolve_for_context($context);
$table = new html_table();
$table->attributes['class'] = 'generaltable';
$table->caption = get_string('effectivecodes', 'ltisource_eportal');
$table->head = [get_string('code', 'ltisource_eportal'), get_string('value', 'ltisource_eportal')];
foreach (['schoolcode', 'municipalitycode', 'prefecturecode', 'boardcode'] as $code) {
    $value = $effective->$code;
    $table->data[] = [
        get_string('org:' . $code, 'ltisource_eportal'),
        $value === null ? get_string('notset', 'ltisource_eportal') : s($value),
    ];
}
echo html_writer::table($table);
if ($effective->categoryid !== null && $effective->categoryid !== $id) {
    $source = $DB->get_field('course_categories', 'name', ['id' => $effective->categoryid]);
    echo html_writer::tag(
        'p',
        get_string(
            'inheritedfrom',
            'ltisource_eportal',
            format_string((string) $source, true, ['context' => context_coursecat::instance($effective->categoryid)])
        ),
        ['class' => 'small text-body-secondary']
    );
}

$form->display();
echo $OUTPUT->footer();
