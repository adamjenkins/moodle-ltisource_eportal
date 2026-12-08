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
 * CLI: copy UUIDs kept by tool_oneroster into the identity table.
 *
 * For sites where tool_oneroster ran before this plugin was installed. Soft dependency: uses only
 * \tool_oneroster\api::get_user_links() and stops when tool_oneroster is absent. Never replaces a
 * differing UUID (only cli/replace_uuid.php does that): conflicts are reported.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../../../config.php');
require_once($CFG->libdir . '/clilib.php');

use ltisource_eportal\exception\uuid_conflict;
use ltisource_eportal\identity;

[$options, $unrecognised] = cli_get_params([
    'help' => false,
    'dry-run' => false,
], [
    'h' => 'help',
    'n' => 'dry-run',
]);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}

if ($options['help']) {
    echo <<<EOT
Copy the UUIDs that tool_oneroster keeps for its users into the learning e-portal identity table.

Options:
 -n, --dry-run   Report what would be done without writing
 -h, --help      Print this help

Example:
 \$ sudo -u www-data php mod/lti/source/eportal/cli/sync_from_oneroster.php --dry-run

EOT;
    exit(0);
}

if (
    \core\plugin_manager::instance()->get_plugin_info('tool_oneroster') === null
        || !class_exists('\tool_oneroster\api')
) {
    cli_error(get_string('nooneroster', 'ltisource_eportal'));
}

\core\cron::setup_user();

$counts = ['assigned' => 0, 'unchanged' => 0, 'conflict' => 0, 'invalid' => 0];
foreach (\tool_oneroster\api::get_user_links() as $userid => $uuid) {
    $userid = (int) $userid;
    $uuid = strtolower(trim((string) $uuid));
    if (!identity::is_valid_uuid($uuid) || !$DB->record_exists('user', ['id' => $userid, 'deleted' => 0])) {
        $counts['invalid']++;
        continue;
    }
    $current = identity::get_uuid($userid);
    if ($current === $uuid) {
        $counts['unchanged']++;
        continue;
    }
    $owner = identity::find_userid_by_uuid($uuid);
    if ($current !== null || ($owner !== null && $owner !== $userid)) {
        $counts['conflict']++;
        cli_writeln("Conflict: user {$userid}");
        continue;
    }
    if (!$options['dry-run']) {
        try {
            identity::assign_uuid($userid, $uuid, identity::SOURCE_ROSTER);
        } catch (uuid_conflict $e) {
            $counts['conflict']++;
            cli_writeln("Conflict: user {$userid}");
            continue;
        }
    }
    $counts['assigned']++;
}

foreach ($counts as $label => $count) {
    cli_writeln("{$label}: {$count}");
}
exit($counts['conflict'] ? 2 : 0);
