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
 * Event observers for ltisource_eportal.
 *
 * The user_updated observer keeps the UUID immutable: whether the
 * before_user_updated hook sees profile-field data is open, and profile fields are saved after
 * \core\user::update_user() anyway (user/editadvanced.php:223, :272, :287).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$observers = [
    [
        'eventname' => '\core\event\user_updated',
        'callback' => '\ltisource_eportal\observer::user_updated',
    ],
    [
        'eventname' => '\core\event\user_created',
        'callback' => '\ltisource_eportal\observer::user_updated',
    ],
    [
        'eventname' => '\core\event\user_deleted',
        'callback' => '\ltisource_eportal\observer::user_deleted',
    ],
    [
        'eventname' => '\core\event\course_category_deleted',
        'callback' => '\ltisource_eportal\observer::course_category_deleted',
    ],
];
