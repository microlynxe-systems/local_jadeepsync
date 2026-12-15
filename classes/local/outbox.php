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

namespace local_jadeepsync\local;

/**
 * The transactional outbox on a kit.
 *
 * Every learner record is copied here with a global key (kit id, sequence number and content hash). A record is
 * marked as sent only when the central site has acknowledged it, so an interrupted transfer is simply resent.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class outbox {
    /**
     * Add a record to the outbox, unless the same version of it is already there.
     *
     * @param string $objecttable Moodle table the record comes from
     * @param int $objectid id of the row in that table
     * @param int $userid learner
     * @param int $courseid course
     * @param array $data the record's fields
     * @return \stdClass the outbox row
     */
    public static function capture(string $objecttable, int $objectid, int $userid, int $courseid, array $data): \stdClass {
        global $DB;
        $payload = canonical::encode($data);
        $payloadhash = hash('sha256', $payload);
        $existing = $DB->get_record(
            'local_jadeepsync_outbox',
            ['objecttable' => $objecttable, 'objectid' => $objectid, 'payloadhash' => $payloadhash]
        );
        if ($existing) {
            return $existing;
        }
        $kitid = kit::kitid();
        $transaction = $DB->start_delegated_transaction();
        $row = (object) [
            'kitid' => $kitid,
            'objecttable' => $objecttable,
            'objectid' => $objectid,
            'userid' => $userid,
            'courseid' => $courseid,
            'payload' => $payload,
            'payloadhash' => $payloadhash,
            'timecreated' => time(),
        ];
        $row->id = $DB->insert_record('local_jadeepsync_outbox', $row);
        $row->recordkey = self::make_key($kitid, (int) $row->id, $payloadhash);
        $DB->set_field('local_jadeepsync_outbox', 'recordkey', $row->recordkey, ['id' => $row->id]);
        $transaction->allow_commit();
        return $row;
    }

    /**
     * The global key of a record.
     *
     * @param string $kitid
     * @param int $sequence
     * @param string $payloadhash
     * @return string
     */
    public static function make_key(string $kitid, int $sequence, string $payloadhash): string {
        return $kitid . ':' . $sequence . ':' . $payloadhash;
    }

    /**
     * Records not yet acknowledged by the central site, oldest first.
     *
     * @param int $limit
     * @return \stdClass[]
     */
    public static function pending(int $limit = 1000): array {
        global $DB;
        return array_values($DB->get_records('local_jadeepsync_outbox', ['timesent' => null], 'id ASC', '*', 0, $limit));
    }

    /**
     * Number of records not yet acknowledged.
     *
     * @return int
     */
    public static function count_pending(): int {
        global $DB;
        return $DB->count_records('local_jadeepsync_outbox', ['timesent' => null]);
    }

    /**
     * Mark records as sent, from the central site's receipt.
     *
     * @param array $receipt decoded receipt
     * @return int number of records newly marked as sent
     */
    public static function acknowledge(array $receipt): int {
        global $DB;
        if (($receipt['format'] ?? '') !== batch::RECEIPT_FORMAT || ($receipt['kitid'] ?? '') !== kit::kitid()) {
            throw new \moodle_exception('invalidreceipt', 'local_jadeepsync');
        }
        $count = 0;
        $now = time();
        $transaction = $DB->start_delegated_transaction();
        foreach ($receipt['acknowledged'] ?? [] as $key) {
            $row = $DB->get_record('local_jadeepsync_outbox', ['recordkey' => $key, 'timesent' => null], 'id');
            if ($row) {
                $DB->set_field('local_jadeepsync_outbox', 'timesent', $now, ['id' => $row->id]);
                $count++;
            }
        }
        $transaction->allow_commit();
        return $count;
    }
}
