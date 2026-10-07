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
 * Behat fixture: a minimal LTI 1.3 tool that shows the claims of the id_token it receives.
 *
 * - ?action=login: OIDC login initiation (LTI 1.3 Core §4.1). Redirects to mod/lti/auth.php and
 *   carries the received lti_deployment_id in `state`, so the launch page can show both.
 * - POST id_token: decodes the payload WITHOUT verifying the signature (test display only) and
 *   prints one row per claim, with data-claim attributes for Behat.
 * - ?action=jwks: an empty key set (this fixture never signs anything).
 *
 * Runs only on a Behat site.
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:disable moodle.Files.RequireLogin.Missing
define('NO_MOODLE_COOKIES', true);

require(__DIR__ . '/../../../../../../config.php');

if (!defined('BEHAT_SITE_RUNNING') || !BEHAT_SITE_RUNNING) {
    http_response_code(404);
    die();
}

$action = optional_param('action', '', PARAM_ALPHA);
$selfurl = (new moodle_url('/mod/lti/source/eportal/tests/fixtures/lti13_tool.php'))->out(false);

if ($action === 'jwks') {
    header('Content-Type: application/json');
    echo json_encode(['keys' => []]);
    die();
}

if ($action === 'login') {
    $state = base64_encode(json_encode([
        'lti_deployment_id' => optional_param('lti_deployment_id', '', PARAM_RAW_TRIMMED),
    ]));
    $authurl = new moodle_url('/mod/lti/auth.php', [
        'scope' => 'openid',
        'response_type' => 'id_token',
        'response_mode' => 'form_post',
        'prompt' => 'none',
        'client_id' => required_param('client_id', PARAM_RAW_TRIMMED),
        'redirect_uri' => $selfurl,
        'login_hint' => required_param('login_hint', PARAM_RAW_TRIMMED),
        'lti_message_hint' => optional_param('lti_message_hint', '', PARAM_RAW_TRIMMED),
        'state' => $state,
        'nonce' => bin2hex(random_bytes(8)),
    ]);
    header('Location: ' . $authurl->out(false), true, 302);
    die();
}

$idtoken = optional_param('id_token', '', PARAM_RAW_TRIMMED);
$state = json_decode((string) base64_decode(optional_param('state', '', PARAM_RAW_TRIMMED)), true) ?: [];
$parts = explode('.', $idtoken);
$payload = count($parts) === 3 ? json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true) : null;

header('Content-Type: text/html; charset=utf-8');
echo "<!DOCTYPE html>\n<html lang=\"en\"><head><meta charset=\"utf-8\"><title>LTI 1.3 test tool</title></head><body>\n";
echo "<h1>LTI 1.3 test tool</h1>\n";
if (!is_array($payload)) {
    echo "<p id=\"ltisource-eportal-error\">No id_token received.</p>\n";
    $error = optional_param('error', '', PARAM_ALPHAEXT);
    if ($error !== '') {
        echo '<p>' . htmlspecialchars($error) . "</p>\n";
    }
} else {
    echo "<table id=\"ltisource-eportal-claims\">\n";
    $rows = $payload;
    $rows['login:lti_deployment_id'] = $state['lti_deployment_id'] ?? '';
    foreach ($rows as $claim => $value) {
        $display = is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        echo '<tr data-claim="' . htmlspecialchars((string) $claim, ENT_QUOTES) . '"><th>' .
            htmlspecialchars((string) $claim) . '</th><td>' . htmlspecialchars((string) $display) . "</td></tr>\n";
    }
    echo "</table>\n";
}
echo "</body></html>\n";
