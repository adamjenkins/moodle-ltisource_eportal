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
 * Per-tool-type 学習eポータル policies (opt-in: the site default is off).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../../config.php');
require_once($CFG->dirroot . '/mod/lti/locallib.php');

use ltisource_eportal\form\tool_policy_form;
use ltisource_eportal\tool_policy;

$typeid = optional_param('typeid', 0, PARAM_INT);
$action = optional_param('action', '', PARAM_ALPHA);

$baseurl = new moodle_url('/mod/lti/source/eportal/index.php');
$pageurl = $typeid ? new moodle_url($baseurl, ['typeid' => $typeid]) : $baseurl;
require_login(null, false);
\ltisource_eportal\local\page::setup_system_page(
    'ltisource_eportal_tools',
    'ltisource/eportal:managetools',
    $pageurl,
    get_string('toolpolicies', 'ltisource_eportal')
);
$context = context_system::instance();

if ($typeid) {
    $type = $DB->get_record('lti_types', ['id' => $typeid], '*', MUST_EXIST);
    if ($type->ltiversion !== LTI_VERSION_1P3) {
        throw new moodle_exception('error:notlti13', 'ltisource_eportal', $baseurl);
    }
    $typename = format_string($type->name, true, ['context' => $context]);

    if ($action === 'reset') {
        require_sesskey();
        tool_policy::delete_for_lti_type($typeid);
        redirect($baseurl, get_string('policyreset', 'ltisource_eportal'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    $policy = tool_policy::for_lti_type($typeid);
    $form = new tool_policy_form($pageurl, ['warnings' => tool_policy::get_service_warnings($typeid)]);
    $form->set_data([
        'typeid' => $typeid,
        'enabled' => (int) $policy->enabled,
        'subjectmode' => $policy->subjectmode,
        'sendname' => (int) $policy->sendname,
        'sendgrade' => (int) $policy->sendgrade,
        'sendclassname' => (int) $policy->sendclassname,
    ]);
    if ($form->is_cancelled()) {
        redirect($baseurl);
    } else if ($data = $form->get_data()) {
        $subjectmode = $data->subjectmode === tool_policy::SUBJECT_MOODLE ? tool_policy::SUBJECT_MOODLE : tool_policy::SUBJECT_UUID;
        tool_policy::save_for_lti_type($typeid, new tool_policy(
            enabled: !empty($data->enabled),
            subjectmode: $subjectmode,
            sendname: !empty($data->sendname),
            sendgrade: !empty($data->sendgrade),
            sendclassname: !empty($data->sendclassname),
        ));
        redirect($baseurl, get_string('policysaved', 'ltisource_eportal'), null, \core\output\notification::NOTIFY_SUCCESS);
    }

    echo $OUTPUT->header();
    echo $OUTPUT->heading(get_string('editpolicy', 'ltisource_eportal', $typename));
    if (!tool_policy::has_policy($typeid)) {
        $notice = ((int) $type->course === (int) SITEID) ? 'followsdefault' : 'coursetoolnodefault';
        echo $OUTPUT->notification(get_string($notice, 'ltisource_eportal'), \core\output\notification::NOTIFY_INFO);
    } else {
        $reseturl = new moodle_url($pageurl, ['action' => 'reset', 'sesskey' => sesskey()]);
        echo html_writer::div(html_writer::link($reseturl, get_string('resetpolicy', 'ltisource_eportal')), 'mb-3');
    }
    $form->display();
    echo $OUTPUT->footer();
    exit;
}

// Policy rows of deleted tool types are removed (mod_lti fires no event when a type is deleted).
tool_policy::prune_orphans();

$table = new \core_table\flexible_table('ltisource-eportal-tool-policies');
$table->define_baseurl($baseurl);
$table->define_columns(['name', 'course', 'enabled', 'subject', 'disclosed', 'warnings', 'edit']);
$table->define_headers([
    get_string('tooltype', 'ltisource_eportal'),
    get_string('toolcourse', 'ltisource_eportal'),
    get_string('policy:enabled', 'ltisource_eportal'),
    get_string('policy:subjectmode', 'ltisource_eportal'),
    get_string('disclosed', 'ltisource_eportal'),
    get_string('warnings', 'ltisource_eportal'),
    html_writer::span(get_string('edit'), 'visually-hidden'),
]);
$table->sortable(true, 'name', SORT_ASC);
$table->no_sorting('edit');
$table->setup();

$types = $DB->get_records('lti_types', ['ltiversion' => LTI_VERSION_1P3], 'name ASC, id ASC');
$rows = [];
foreach ($types as $type) {
    $policy = tool_policy::for_lti_type((int) $type->id);
    $sitetype = (int) $type->course === (int) SITEID;
    $haspolicy = tool_policy::has_policy((int) $type->id);
    $disclosed = [];
    if ($policy->sendname) {
        $disclosed[] = get_string('policy:sendname', 'ltisource_eportal');
    }
    if ($policy->sendgrade) {
        $disclosed[] = get_string('policy:sendgrade', 'ltisource_eportal');
    }
    if ($policy->sendclassname) {
        $disclosed[] = get_string('policy:sendclassname', 'ltisource_eportal');
    }
    $warnings = $policy->enabled ? tool_policy::get_service_warnings((int) $type->id) : [];
    $coursename = $sitetype ? get_string('site')
        : format_string(
            (string) $DB->get_field('course', 'fullname', ['id' => $type->course]),
            true,
            ['context' => $context, 'escape' => false]
        );
    $note = '';
    if (!$haspolicy) {
        $note = get_string($sitetype ? 'followsdefault' : 'coursetooloff', 'ltisource_eportal');
    }
    $rows[] = (object) [
        'id' => (int) $type->id,
        'name' => format_string($type->name, true, ['context' => $context, 'escape' => false]),
        'course' => $coursename,
        'enabled' => $policy->enabled,
        'note' => $note,
        'subject' => $policy->enabled ? get_string('policy:subjectmode_' . $policy->subjectmode, 'ltisource_eportal') : '',
        'disclosed' => $policy->enabled ? ($disclosed ? implode(', ', $disclosed) : get_string('none')) : '',
        'warnings' => $warnings,
    ];
}

// Sort in PHP: the columns are computed, not read from one SQL query.
$sortkeys = [
    'name' => fn($row) => core_text::strtolower($row->name),
    'course' => fn($row) => core_text::strtolower($row->course),
    'enabled' => fn($row) => (int) $row->enabled,
    'subject' => fn($row) => core_text::strtolower($row->subject),
    'disclosed' => fn($row) => core_text::strtolower($row->disclosed),
    'warnings' => fn($row) => count($row->warnings),
];
$sortcolumns = array_intersect_key($table->get_sort_columns(), $sortkeys);
usort($rows, function ($a, $b) use ($sortcolumns, $sortkeys) {
    foreach ($sortcolumns as $column => $direction) {
        $cmp = $sortkeys[$column]($a) <=> $sortkeys[$column]($b);
        if ($cmp !== 0) {
            return $direction == SORT_DESC ? -$cmp : $cmp;
        }
    }
    return $a->id <=> $b->id;
});

foreach ($rows as $row) {
    $enabled = $row->enabled
        ? html_writer::span(get_string('on', 'ltisource_eportal'), 'badge text-bg-success')
        : html_writer::span(get_string('off', 'ltisource_eportal'), 'badge text-bg-secondary');
    if ($row->note !== '') {
        $enabled .= html_writer::div(s($row->note), 'small text-body-secondary');
    }
    $warninglist = '';
    if ($row->warnings) {
        $items = array_map(fn($w) => html_writer::tag('li', s($w), ['class' => 'text-danger']), $row->warnings);
        $warninglist = html_writer::tag('ul', implode('', $items), ['class' => 'list-unstyled mb-0']);
    }
    $table->add_data([
        s($row->name),
        s($row->course),
        $enabled,
        s($row->subject),
        s($row->disclosed),
        $warninglist,
        html_writer::link(new moodle_url($baseurl, ['typeid' => $row->id]), get_string('edit')),
    ]);
}

echo $OUTPUT->header();
echo $OUTPUT->heading(get_string('toolpolicies', 'ltisource_eportal'));
echo $OUTPUT->render_from_template('ltisource_eportal/tool_policies', [
    'hastypes' => !empty($rows),
]);
if ($rows) {
    $table->finish_output();
}
echo $OUTPUT->footer();
