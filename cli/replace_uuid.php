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
 * CLI: replace a user's UUID, with an audit row. This script is the only route to replace a UUID;
 * there is no web page for it.
 *
 * V6 p.79 advises against rewriting UUIDs (「書き換えは行わない方が良い」); use this only to
 * correct a mistake, for example after the 校務支援 system re-issued an identifier.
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
    'userid' => 0,
    'username' => '',
    'uuid' => '',
    'reason' => '',
    'yes' => false,
], [
    'h' => 'help',
    'y' => 'yes',
]);

if ($unrecognised) {
    cli_error(get_string('cliunknowoption', 'admin', implode("\n  ", $unrecognised)));
}

$help = <<<EOT
Replace a user's learning e-portal UUID (利用者識別子). The change is logged with the reason.

Options:
     --userid=ID         The user's id, or
     --username=NAME     the user's username
     --uuid=UUID         The new UUID
     --reason=TEXT       Why the identifier is changed (required, stored in the audit log)
 -y, --yes               Do not ask for confirmation
 -h, --help              Print this help

Example:
 \$ sudo -u www-data php mod/lti/source/eportal/cli/replace_uuid.php --username=s2026001 \\
     --uuid=b331f313-3f8f-11eb-9630-6eb233e8f309 --reason="Re-issued by the school office"

EOT;

if (
    $options['help'] || $options['uuid'] === '' || trim((string) $options['reason']) === ''
        || (!$options['userid'] && $options['username'] === '')
) {
    echo $help;
    exit($options['help'] ? 0 : 1);
}

\core\cron::setup_user();

if ($options['userid']) {
    $user = $DB->get_record('user', ['id' => (int) $options['userid'], 'deleted' => 0]);
} else {
    $user = $DB->get_record('user', [
        'username' => $options['username'],
        'mnethostid' => $CFG->mnet_localhost_id,
        'deleted' => 0,
    ]);
}
if (!$user) {
    cli_error('User not found');
}
if (!identity::is_valid_uuid(trim((string) $options['uuid']))) {
    cli_error('Malformed UUID');
}

$old = identity::get_uuid((int) $user->id) ?? '-';
cli_writeln("User {$user->id} ({$user->username}): {$old} -> " . strtolower(trim((string) $options['uuid'])));
if (!$options['yes']) {
    $answer = cli_input('Replace? (y/N)', 'n', ['y', 'n', 'Y', 'N']);
    if (strtolower($answer) !== 'y') {
        exit(1);
    }
}

try {
    identity::replace_uuid((int) $user->id, (string) $options['uuid'], (string) $options['reason']);
} catch (uuid_conflict $e) {
    cli_error(get_string('error:uuidconflict', 'ltisource_eportal'));
}
cli_writeln('Done.');
exit(0);
