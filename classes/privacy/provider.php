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

namespace local_jadeepsync\privacy;

use context;
use context_system;
use core_privacy\local\metadata\collection;
use core_privacy\local\request\approved_contextlist;
use core_privacy\local\request\approved_userlist;
use core_privacy\local\request\contextlist;
use core_privacy\local\request\userlist;
use core_privacy\local\request\writer;

/**
 * Privacy API provider for local_jadeepsync.
 *
 * Learner records are held at system level. On deletion, outbox rows are removed; ledger rows keep only their
 * global key (payload and user cleared), so the central site can still refuse a repeated import.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class provider implements
    \core_privacy\local\metadata\provider,
    \core_privacy\local\request\core_userlist_provider,
    \core_privacy\local\request\plugin\provider {
    /** @var string[] Tables holding learner records. */
    public const TABLES = ['local_jadeepsync_outbox', 'local_jadeepsync_ledger'];

    /**
     * Describe the personal data stored.
     *
     * @param collection $collection
     * @return collection
     */
    public static function get_metadata(collection $collection): collection {
        foreach (['outbox', 'ledger'] as $name) {
            $collection->add_database_table('local_jadeepsync_' . $name, [
                'userid' => 'privacy:metadata:userid',
                'courseid' => 'privacy:metadata:courseid',
                'payload' => 'privacy:metadata:payload',
                'timecreated' => 'privacy:metadata:timecreated',
            ], 'privacy:metadata:' . $name);
        }
        return $collection;
    }

    /**
     * Contexts holding data for a user.
     *
     * @param int $userid
     * @return contextlist
     */
    public static function get_contexts_for_userid(int $userid): contextlist {
        global $DB;
        $contextlist = new contextlist();
        foreach (self::TABLES as $table) {
            if ($DB->record_exists($table, ['userid' => $userid])) {
                $contextlist->add_system_context();
                break;
            }
        }
        return $contextlist;
    }

    /**
     * Users with data in a context.
     *
     * @param userlist $userlist
     */
    public static function get_users_in_context(userlist $userlist) {
        if (!$userlist->get_context() instanceof context_system) {
            return;
        }
        foreach (self::TABLES as $table) {
            $userlist->add_from_sql('userid', "SELECT userid FROM {{$table}} WHERE userid > 0", []);
        }
    }

    /**
     * Export a user's records.
     *
     * @param approved_contextlist $contextlist
     */
    public static function export_user_data(approved_contextlist $contextlist) {
        global $DB;
        $userid = $contextlist->get_user()->id;
        foreach ($contextlist->get_contexts() as $context) {
            if (!$context instanceof context_system) {
                continue;
            }
            foreach (['outbox', 'ledger'] as $name) {
                $rows = $DB->get_records(
                    'local_jadeepsync_' . $name,
                    ['userid' => $userid],
                    'id ASC',
                    'id, courseid, objecttable, payload, timecreated'
                );
                if ($rows) {
                    writer::with_context($context)->export_data(
                        [get_string('pluginname', 'local_jadeepsync'), $name],
                        (object) ['records' => array_values($rows)]
                    );
                }
            }
        }
    }

    /**
     * Delete all users' data in a context.
     *
     * @param context $context
     */
    public static function delete_data_for_all_users_in_context(context $context) {
        global $DB;
        if (!$context instanceof context_system) {
            return;
        }
        $DB->delete_records('local_jadeepsync_outbox');
        $DB->execute("UPDATE {local_jadeepsync_ledger} SET userid = 0, payload = '{}'");
    }

    /**
     * Delete one user's data.
     *
     * @param approved_contextlist $contextlist
     */
    public static function delete_data_for_user(approved_contextlist $contextlist) {
        foreach ($contextlist->get_contexts() as $context) {
            if ($context instanceof context_system) {
                self::delete_users([$contextlist->get_user()->id]);
            }
        }
    }

    /**
     * Delete several users' data in a context.
     *
     * @param approved_userlist $userlist
     */
    public static function delete_data_for_users(approved_userlist $userlist) {
        if ($userlist->get_context() instanceof context_system) {
            self::delete_users($userlist->get_userids());
        }
    }

    /**
     * Remove outbox rows and clear ledger rows for the given users.
     *
     * @param int[] $userids
     */
    protected static function delete_users(array $userids): void {
        global $DB;
        if (!$userids) {
            return;
        }
        [$insql, $params] = $DB->get_in_or_equal($userids, SQL_PARAMS_NAMED);
        $DB->delete_records_select('local_jadeepsync_outbox', "userid $insql", $params);
        $DB->execute("UPDATE {local_jadeepsync_ledger} SET userid = 0, payload = '{}' WHERE userid $insql", $params);
    }
}
