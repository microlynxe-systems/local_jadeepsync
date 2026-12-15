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

namespace local_jadeepsync;

use local_jadeepsync\local\batch;
use local_jadeepsync\local\ingest;
use local_jadeepsync\local\kit;
use local_jadeepsync\local\outbox;

/**
 * Tests for signed batches and exactly-once import through the ingest ledger.
 *
 * The same test site plays both the kit and the central site.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_jadeepsync\local\batch
 * @covers     \local_jadeepsync\local\ingest
 * @covers     \local_jadeepsync\local\kit
 * @covers     \local_jadeepsync\local\outbox
 */
final class ingest_test extends \advanced_testcase {
    /**
     * Set up a kit registered with itself, holding a number of captured records.
     *
     * @param int $count
     */
    protected function kit_with_records(int $count): void {
        $public = kit::setup_node('kit-07');
        kit::register('kit-07', $public);
        $this->add_records($count, 1);
    }

    /**
     * Capture some synthetic learner records.
     *
     * @param int $count
     * @param int $firstid
     */
    protected function add_records(int $count, int $firstid): void {
        for ($i = $firstid; $i < $firstid + $count; $i++) {
            outbox::capture(
                'course_modules_completion',
                $i,
                100 + $i,
                2,
                ['coursemoduleid' => 5, 'userid' => 100 + $i, 'completionstate' => 1, 'timemodified' => 1765000000 + $i]
            );
        }
    }

    public function test_batch_is_applied_once_and_a_repeat_import_is_skipped(): void {
        global $DB;
        $this->resetAfterTest();
        $this->kit_with_records(5);
        $json = batch::export();

        $first = ingest::import($json);
        $second = ingest::import($json);

        $this->assertEquals('applied', $first['status']);
        $this->assertEquals(5, $first['applied']);
        $this->assertEquals('already_applied', $second['status']);
        $this->assertEquals(0, $second['applied']);
        $this->assertEquals(5, $second['skipped']);
        $this->assertEquals(5, $DB->count_records('local_jadeepsync_ledger'));
        $this->assertEquals(2, $DB->count_records('local_jadeepsync_import'));
    }

    public function test_records_stay_pending_until_acknowledged(): void {
        $this->resetAfterTest();
        $this->kit_with_records(3);

        $receipt = ingest::import(batch::export());
        $this->assertEquals(3, outbox::count_pending(), 'Exporting alone must not mark records as sent.');

        $this->assertEquals(3, outbox::acknowledge($receipt));
        $this->assertEquals(0, outbox::count_pending());
        $this->assertNull(batch::export());
    }

    public function test_lost_acknowledgement_resends_without_duplicates(): void {
        global $DB;
        $this->resetAfterTest();
        $this->kit_with_records(3);
        // The central site applies the batch but the receipt never reaches the kit.
        ingest::import(batch::export());
        $this->add_records(2, 10);

        $receipt = ingest::import(batch::export());

        $this->assertEquals('partly_applied', $receipt['status']);
        $this->assertEquals(2, $receipt['applied']);
        $this->assertEquals(3, $receipt['skipped']);
        $this->assertEquals(5, $DB->count_records('local_jadeepsync_ledger'));
        $this->assertEquals(5, outbox::acknowledge($receipt));
    }

    public function test_tampered_batch_is_refused_and_nothing_is_applied(): void {
        global $DB;
        $this->resetAfterTest();
        $this->kit_with_records(2);
        $envelope = json_decode(batch::export(), true);
        $payload = json_decode(base64_decode($envelope['payload']), true);
        $payload['records'][0]['data']['completionstate'] = 0;
        $envelope['payload'] = base64_encode(json_encode($payload));

        try {
            ingest::import(json_encode($envelope));
            $this->fail('A tampered batch must be refused.');
        } catch (\moodle_exception $e) {
            $this->assertEquals('badsignature', $e->errorcode);
        }
        $this->assertEquals(0, $DB->count_records('local_jadeepsync_ledger'));
    }

    public function test_revoked_kit_is_refused(): void {
        global $DB;
        $this->resetAfterTest();
        $this->kit_with_records(2);
        $json = batch::export();
        kit::revoke('kit-07');

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('kitrevoked', 'local_jadeepsync', 'kit-07'));
        ingest::import($json);
    }

    public function test_unknown_kit_is_refused(): void {
        $this->resetAfterTest();
        kit::setup_node('kit-08');
        $this->add_records(1, 1);

        $this->expectException(\moodle_exception::class);
        $this->expectExceptionMessage(get_string('unknownkit', 'local_jadeepsync', 'kit-08'));
        ingest::import(batch::export());
    }
}
