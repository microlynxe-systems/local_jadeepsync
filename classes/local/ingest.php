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
 * Exactly-once import on the central site, through the ingest ledger.
 *
 * A whole batch is applied in one database transaction. Each record's global key is written to the ledger; a
 * record whose key is already there is skipped. Importing the same batch twice, or the same records by USB and
 * by internet, therefore never creates a duplicate.
 *
 * In this proof, applying a record means storing it in the ledger. The full solution maps it into Moodle's own
 * tables (quiz attempts, completion, grades, logs) inside the same transaction.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ingest {
    /**
     * Import a batch.
     *
     * @param string $json the batch envelope
     * @param int $importedby user id of the person importing (0 for a system sync)
     * @return array receipt for the kit: status, counts and the acknowledged keys
     */
    public static function import(string $json, int $importedby = 0): array {
        global $DB;
        [$envelope, $records] = batch::verify($json);
        $applied = 0;
        $skipped = 0;
        $acknowledged = [];
        $now = time();

        $transaction = $DB->start_delegated_transaction();
        foreach ($records as $record) {
            $key = $record['recordkey'];
            if ($DB->record_exists('local_jadeepsync_ledger', ['recordkey' => $key])) {
                $skipped++;
            } else {
                $DB->insert_record('local_jadeepsync_ledger', (object) [
                    'recordkey' => $key,
                    'kitid' => $envelope['kitid'],
                    'batchid' => $envelope['batchid'],
                    'objecttable' => $record['objecttable'],
                    'objectid' => (int) $record['objectid'],
                    'userid' => (int) $record['userid'],
                    'courseid' => (int) $record['courseid'],
                    'payload' => canonical::encode($record['data']),
                    'timecreated' => (int) $record['timecreated'],
                    'timeapplied' => $now,
                ]);
                $applied++;
            }
            $acknowledged[] = $key;
        }
        if ($skipped === 0) {
            $status = 'applied';
        } else if ($applied === 0) {
            $status = 'already_applied';
        } else {
            $status = 'partly_applied';
        }
        $DB->insert_record('local_jadeepsync_import', (object) [
            'batchid' => $envelope['batchid'],
            'kitid' => $envelope['kitid'],
            'sha256' => $envelope['sha256'],
            'recordcount' => count($records),
            'appliedcount' => $applied,
            'skippedcount' => $skipped,
            'status' => $status,
            'importedby' => $importedby,
            'timeimported' => $now,
        ]);
        $transaction->allow_commit();

        return [
            'format' => batch::RECEIPT_FORMAT,
            'kitid' => $envelope['kitid'],
            'batchid' => $envelope['batchid'],
            'status' => $status,
            'applied' => $applied,
            'skipped' => $skipped,
            'acknowledged' => $acknowledged,
        ];
    }
}
