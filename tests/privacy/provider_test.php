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

use core_privacy\local\request\approved_contextlist;
use core_privacy\tests\provider_testcase;
use core_privacy\local\request\writer;
use local_jadeepsync\local\batch;
use local_jadeepsync\local\ingest;
use local_jadeepsync\local\kit;
use local_jadeepsync\local\outbox;

/**
 * Privacy provider tests.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_jadeepsync\privacy\provider
 */
final class provider_test extends provider_testcase {
    public function test_export_and_delete_keep_the_ledger_key(): void {
        global $DB;
        $this->resetAfterTest();
        $user = $this->getDataGenerator()->create_user();
        $public = kit::setup_node('kit-07');
        kit::register('kit-07', $public);
        outbox::capture('course_modules_completion', 1, $user->id, 2, ['userid' => $user->id, 'completionstate' => 1]);
        ingest::import(batch::export());

        $context = \context_system::instance();
        $contextlist = provider::get_contexts_for_userid($user->id);
        $this->assertEquals([$context->id], $contextlist->get_contextids());

        $approved = new approved_contextlist($user, 'local_jadeepsync', [$context->id]);
        provider::export_user_data($approved);
        $this->assertTrue(writer::with_context($context)->has_any_data());

        provider::delete_data_for_user($approved);
        $this->assertEquals(0, $DB->count_records('local_jadeepsync_outbox', ['userid' => $user->id]));
        $ledger = $DB->get_record('local_jadeepsync_ledger', [], '*', MUST_EXIST);
        $this->assertEquals(0, $ledger->userid);
        $this->assertEquals('{}', $ledger->payload);
    }
}
