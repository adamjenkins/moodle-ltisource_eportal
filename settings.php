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
 * Settings for ltisource_eportal.
 *
 * mod_lti loads ltisource settings only for holders of moodle/site:config
 * (mod/lti/classes/plugininfo/ltisource.php load_settings()), and module settings as a whole are
 * loaded inside `if ($hassiteconfig)` (admin/settings/plugins.php:61). So the external pages
 * registered here are navigation for administrators only; index.php and export.php check their
 * own capabilities and work without the admin tree for managers who hold
 * ltisource/eportal:managetools or :exportroster (lessons-moodle "Capabilities/session").
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

// Provided by the including admin tree code: $settings (admin_settingpage), $ADMIN (admin_root)
// and $parentnodename (string).

if ($ADMIN->fulltree) {
    $settings->add(new admin_setting_heading(
        'ltisource_eportal/intro',
        '',
        new lang_string('settings:intro', 'ltisource_eportal')
    ));

    $settings->add(new admin_setting_heading(
        'ltisource_eportal/orgheading',
        new lang_string('settings:orgheading', 'ltisource_eportal'),
        new lang_string('settings:orgheading_desc', 'ltisource_eportal')
    ));
    $settings->add(new admin_setting_configtext(
        'ltisource_eportal/defaultschoolcode',
        new lang_string('defaultschoolcode', 'ltisource_eportal'),
        new lang_string('defaultschoolcode_desc', 'ltisource_eportal'),
        '',
        '/^([A-H][0-9][0-9]{2}[1-3][1-9][0-9]{6}[0-9]?)?$/',
        15
    ));
    $settings->add(new admin_setting_configtext(
        'ltisource_eportal/defaultmunicipalitycode',
        new lang_string('defaultmunicipalitycode', 'ltisource_eportal'),
        new lang_string('defaultmunicipalitycode_desc', 'ltisource_eportal'),
        '',
        '/^([0-9]{5,6})?$/',
        8
    ));
    $settings->add(new admin_setting_configtext(
        'ltisource_eportal/defaultprefecturecode',
        new lang_string('defaultprefecturecode', 'ltisource_eportal'),
        new lang_string('defaultprefecturecode_desc', 'ltisource_eportal'),
        '',
        '/^([0-9]{2}|[0-9]{6})?$/',
        8
    ));

    $settings->add(new admin_setting_heading(
        'ltisource_eportal/toolheading',
        new lang_string('settings:toolheading', 'ltisource_eportal'),
        new lang_string('settings:toolheading_desc', 'ltisource_eportal')
    ));
    $settings->add(new admin_setting_configcheckbox(
        'ltisource_eportal/defaultenabled',
        new lang_string('defaultenabled', 'ltisource_eportal'),
        new lang_string('defaultenabled_desc', 'ltisource_eportal'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'ltisource_eportal/defaultsendname',
        new lang_string('defaultsendname', 'ltisource_eportal'),
        new lang_string('defaultsendname_desc', 'ltisource_eportal'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'ltisource_eportal/defaultsendgrade',
        new lang_string('defaultsendgrade', 'ltisource_eportal'),
        new lang_string('defaultsendgrade_desc', 'ltisource_eportal'),
        0
    ));
    $settings->add(new admin_setting_configcheckbox(
        'ltisource_eportal/defaultsendclassname',
        new lang_string('defaultsendclassname', 'ltisource_eportal'),
        new lang_string('defaultsendclassname_desc', 'ltisource_eportal'),
        0
    ));
}

$ADMIN->add($parentnodename, new admin_externalpage(
    'ltisource_eportal_tools',
    new lang_string('toolpolicies', 'ltisource_eportal'),
    new moodle_url('/mod/lti/source/eportal/index.php'),
    'ltisource/eportal:managetools'
));
$ADMIN->add($parentnodename, new admin_externalpage(
    'ltisource_eportal_export',
    new lang_string('exportroster', 'ltisource_eportal'),
    new moodle_url('/mod/lti/source/eportal/export.php'),
    'ltisource/eportal:exportroster'
));
