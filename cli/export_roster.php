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
 * CLI: write the UUID roster CSV of one school (V6 Ⅱ-1.2.1).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use ltisource_eportal\local\roster_exporter;

[$options, $unrecognised] = cli_get_params([
    'help' => false,
    'schoolcode' => '',
    'output' => '',
    'includeemail' => false,
    'createmissing' => false,
    'includesuspended' => false,
    'list' => false,
], [
    'h' => 'help',
    's' => 'schoolcode',
    'o' => 'output',
]);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}

$help = <<<EOT
Write the learning e-portal UUID roster CSV of one school
(UTF-8 without BOM, every value quoted, one school code per file).

Options:
 -s, --schoolcode=CODE   文科省学校コード of the school (required unless --list)
 -o, --output=FILE       Write to FILE instead of standard output
     --includeemail      Include e-mail addresses (left empty by default)
     --createmissing     Assign a new v4 UUID to users who have none (default: skip them)
     --includesuspended  Include suspended users (left out by default)
     --list              List the school codes that can be exported
 -h, --help              Print this help

Example:
 \$ sudo -u www-data php mod/lti/source/eportal/cli/export_roster.php --schoolcode=B148210000013 --output=/tmp/roster.csv

EOT;

if ($options['help']) {
    echo $help;
    exit(0);
}

\core\cron::setup_user();

if ($options['list']) {
    foreach (roster_exporter::get_school_codes() as $code) {
        cli_writeln($code);
    }
    exit(0);
}

if ($options['schoolcode'] === '') {
    cli_error($help);
}

try {
    $exporter = new roster_exporter(
        (string) $options['schoolcode'],
        !empty($options['includeemail']),
        !empty($options['createmissing']),
        !empty($options['includesuspended'])
    );
} catch (invalid_parameter_exception $e) {
    cli_error(get_string('error:invalidcode_schoolcode', 'ltisource_eportal'));
}

$rows = $exporter->get_rows();
$csv = $exporter->to_csv($rows);

if ($options['output'] !== '') {
    if (file_put_contents($options['output'], $csv) === false) {
        cli_error('Cannot write ' . $options['output']);
    }
} else {
    echo $csv;
}

\ltisource_eportal\event\roster_exported::create([
    'context' => context_system::instance(),
    'other' => [
        'schoolcode' => (string) $options['schoolcode'],
        'count' => count($rows),
        'skipped' => $exporter->get_skipped(),
        'includeemail' => !empty($options['includeemail']),
    ],
])->trigger();

if ($exporter->get_skipped()) {
    fwrite(STDERR, get_string('export:skipped', 'ltisource_eportal', $exporter->get_skipped()) . "\n");
}
exit(0);
