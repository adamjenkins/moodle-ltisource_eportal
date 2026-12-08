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

namespace ltisource_eportal\privacy;

use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\transform;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;
use ltisource_eportal\identity;

/**
 * Privacy provider for ltisource_eportal.
 *
 * - The UUID and its audit log are the subject's data, in the user context. Log rows are kept as
 *   the audit record of the identifier after the user is deleted (see observer::user_deleted());
 *   while the user exists, a deletion request removes them.
 * - Audit rows where the user was the actor, and tool policies the user last changed, are in the
 *   system context. Organisation codes the user last changed are in the category context.
 * - The eportal* profile values are core user data (subsystem core_user).
 *
 * @package    ltisource_eportal
 * @copyright  2026 Adam Jenkins <adam@wisecat.net>
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /**
     * Describe the stored and exported data.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        $collection->add_database_table('ltisource_eportal_uuid', [
            'userid' => 'privacy:metadata:uuid:userid',
            'uuid' => 'privacy:metadata:uuid:uuid',
            'source' => 'privacy:metadata:uuid:source',
            'timecreated' => 'privacy:metadata:uuid:timecreated',
            'timemodified' => 'privacy:metadata:uuid:timemodified',
        ], 'privacy:metadata:uuid');
        $collection->add_database_table('ltisource_eportal_uuid_log', [
            'userid' => 'privacy:metadata:uuidlog:userid',
            'uuid' => 'privacy:metadata:uuidlog:uuid',
            'action' => 'privacy:metadata:uuidlog:action',
            'source' => 'privacy:metadata:uuidlog:source',
            'actorid' => 'privacy:metadata:uuidlog:actorid',
            'reason' => 'privacy:metadata:uuidlog:reason',
            'timecreated' => 'privacy:metadata:uuidlog:timecreated',
        ], 'privacy:metadata:uuidlog');
        $collection->add_database_table('ltisource_eportal_org', [
            'usermodified' => 'privacy:metadata:org:usermodified',
            'timemodified' => 'privacy:metadata:org:timemodified',
        ], 'privacy:metadata:org');
        $collection->add_database_table('ltisource_eportal_tool', [
            'usermodified' => 'privacy:metadata:tool:usermodified',
            'timemodified' => 'privacy:metadata:tool:timemodified',
        ], 'privacy:metadata:tool');
        $collection->add_subsystem_link('core_user', [], 'privacy:metadata:core_user');
        $collection->add_external_location_link('lti_tools', [
            'sub' => 'privacy:metadata:lti_tools:sub',
            'for_user_id' => 'privacy:metadata:lti_tools:for_user_id',
            'roles' => 'privacy:metadata:lti_tools:roles',
            'deployment_id' => 'privacy:metadata:lti_tools:deployment_id',
            'name' => 'privacy:metadata:lti_tools:name',
            'grade' => 'privacy:metadata:lti_tools:grade',
            'classname' => 'privacy:metadata:lti_tools:classname',
        ], 'privacy:metadata:lti_tools');
        return $collection;
    }

    /**
     * Contexts holding data about the user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();

        if (
            $DB->record_exists('ltisource_eportal_uuid', ['userid' => $userid])
                || $DB->record_exists('ltisource_eportal_uuid_log', ['userid' => $userid])
        ) {
            $contextlist->add_user_context($userid);
        }
        if (
            $DB->record_exists('ltisource_eportal_uuid_log', ['actorid' => $userid])
                || $DB->record_exists('ltisource_eportal_tool', ['usermodified' => $userid])
        ) {
            $contextlist->add_system_context();
        }
        $sql = "SELECT ctx.id
                  FROM {ltisource_eportal_org} o
                  JOIN {context} ctx ON ctx.instanceid = o.categoryid AND ctx.contextlevel = :level
                 WHERE o.usermodified = :userid";
        $contextlist->add_from_sql($sql, ['level' => CONTEXT_COURSECAT, 'userid' => $userid]);
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     * @return void
     */
    public static function get_users_in_context(userlist $userlist): void {
        $context = $userlist->get_context();
        if ($context instanceof \context_user) {
            $params = ['userid' => $context->instanceid];
            $userlist->add_from_sql('userid', 'SELECT userid FROM {ltisource_eportal_uuid} WHERE userid = :userid', $params);
            $userlist->add_from_sql('userid', 'SELECT userid FROM {ltisource_eportal_uuid_log} WHERE userid = :userid', $params);
        } else if ($context instanceof \context_system) {
            $userlist->add_from_sql(
                'actorid',
                'SELECT actorid FROM {ltisource_eportal_uuid_log} WHERE actorid IS NOT NULL',
                []
            );
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {ltisource_eportal_tool} WHERE usermodified > 0',
                []
            );
        } else if ($context instanceof \context_coursecat) {
            $userlist->add_from_sql(
                'usermodified',
                'SELECT usermodified FROM {ltisource_eportal_org} WHERE categoryid = :categoryid AND usermodified > 0',
                ['categoryid' => $context->instanceid]
            );
        }
    }

    /**
     * Export the user's data.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function export_user_data(approved_contextlist $contextlist): void {
        global $DB;
        $userid = (int) $contextlist->get_user()->id;
        $subcontext = [get_string('pluginname', 'ltisource_eportal')];

        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof \context_user && (int) $context->instanceid === $userid) {
                $data = (object) [];
                if ($row = $DB->get_record('ltisource_eportal_uuid', ['userid' => $userid])) {
                    $data->uuid = $row->uuid;
                    $data->source = $row->source;
                    $data->timecreated = transform::datetime($row->timecreated);
                    $data->timemodified = transform::datetime($row->timemodified);
                }
                $data->log = [];
                foreach ($DB->get_records('ltisource_eportal_uuid_log', ['userid' => $userid], 'id ASC') as $log) {
                    $data->log[] = (object) [
                        'uuid' => $log->uuid,
                        'action' => $log->action,
                        'source' => $log->source,
                        'reason' => $log->reason,
                        'timecreated' => transform::datetime($log->timecreated),
                    ];
                }
                writer::with_context($context)->export_data($subcontext, $data);
            } else if ($context instanceof \context_system) {
                $actions = [];
                foreach ($DB->get_records('ltisource_eportal_uuid_log', ['actorid' => $userid], 'id ASC') as $log) {
                    // Another user's identifier is not this user's data: only the action is exported.
                    $actions[] = (object) [
                        'action' => $log->action,
                        'timecreated' => transform::datetime($log->timecreated),
                    ];
                }
                $tools = [];
                foreach ($DB->get_records('ltisource_eportal_tool', ['usermodified' => $userid], 'id ASC') as $tool) {
                    $tools[] = (object) [
                        'typeid' => $tool->typeid,
                        'timemodified' => transform::datetime($tool->timemodified),
                    ];
                }
                writer::with_context($context)->export_data(
                    $subcontext,
                    (object) ['uuidactions' => $actions, 'toolpolicies' => $tools]
                );
            } else if ($context instanceof \context_coursecat) {
                $row = $DB->get_record(
                    'ltisource_eportal_org',
                    ['categoryid' => $context->instanceid, 'usermodified' => $userid]
                );
                if ($row) {
                    writer::with_context($context)->export_data($subcontext, (object) [
                        'organisationcodesmodified' => transform::datetime($row->timemodified),
                    ]);
                }
            }
        }
    }

    /**
     * Delete all data in a context.
     *
     * @param \context $context
     * @return void
     */
    public static function delete_data_for_all_users_in_context(\context $context): void {
        global $DB;
        if ($context instanceof \context_user) {
            self::delete_subject((int) $context->instanceid);
        } else if ($context instanceof \context_system) {
            $DB->set_field_select('ltisource_eportal_uuid_log', 'actorid', null, 'actorid IS NOT NULL');
            $DB->set_field('ltisource_eportal_tool', 'usermodified', 0, []);
        } else if ($context instanceof \context_coursecat) {
            $DB->set_field('ltisource_eportal_org', 'usermodified', 0, ['categoryid' => $context->instanceid]);
        }
    }

    /**
     * Delete one user's data in the approved contexts.
     *
     * @param approved_contextlist $contextlist
     * @return void
     */
    public static function delete_data_for_user(approved_contextlist $contextlist): void {
        $userid = (int) $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            self::delete_users_in_context($context, [$userid]);
        }
    }

    /**
     * Delete several users' data in one context.
     *
     * @param approved_userlist $userlist
     * @return void
     */
    public static function delete_data_for_users(approved_userlist $userlist): void {
        self::delete_users_in_context($userlist->get_context(), array_map('intval', $userlist->get_userids()));
    }

    /**
     * Delete or anonymise the given users' data in a context.
     *
     * @param \context $context
     * @param int[] $userids
     * @return void
     */
    protected static function delete_users_in_context(\context $context, array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        if ($context instanceof \context_user) {
            if (in_array((int) $context->instanceid, $userids, true)) {
                self::delete_subject((int) $context->instanceid);
            }
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        if ($context instanceof \context_system) {
            $DB->set_field_select('ltisource_eportal_uuid_log', 'actorid', null, "actorid $insql", $params);
            $DB->set_field_select('ltisource_eportal_tool', 'usermodified', 0, "usermodified $insql", $params);
        } else if ($context instanceof \context_coursecat) {
            $params['categoryid'] = $context->instanceid;
            $DB->set_field_select(
                'ltisource_eportal_org',
                'usermodified',
                0,
                "categoryid = :categoryid AND usermodified $insql",
                $params
            );
        }
    }

    /**
     * Delete the UUID, its log and the mirror profile value of one user.
     *
     * @param int $userid
     * @return void
     */
    protected static function delete_subject(int $userid): void {
        global $DB;
        $DB->delete_records('ltisource_eportal_uuid', ['userid' => $userid]);
        $DB->delete_records('ltisource_eportal_uuid_log', ['userid' => $userid]);
        identity::write_mirror($userid, null);
    }
}
