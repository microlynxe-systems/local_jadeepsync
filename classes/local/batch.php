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

use moodle_exception;

/**
 * Signed batches: export on a kit, checking on the central site.
 *
 * A batch is a JSON envelope holding the records (base64), their SHA-256 and an Ed25519 signature by the kit.
 * The same file travels by internet or on a USB stick. In the production design the payload is also encrypted
 * to the central site's public key; this proof signs it only.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class batch {
    /** @var string Format of a batch envelope. */
    public const FORMAT = 'jadeepsync-batch/1';

    /** @var string Format of an import receipt. */
    public const RECEIPT_FORMAT = 'jadeepsync-receipt/1';

    /**
     * Export the pending records of this kit as a signed batch.
     *
     * Records stay pending until a receipt from the central site acknowledges them.
     *
     * @param int $limit most records in one batch
     * @return string|null JSON envelope, or null when nothing is pending
     */
    public static function export(int $limit = 1000): ?string {
        global $DB;
        if (!kit::is_node()) {
            throw new moodle_exception('notnode', 'local_jadeepsync');
        }
        $rows = outbox::pending($limit);
        if (!$rows) {
            return null;
        }
        $kitid = kit::kitid();
        $batchid = $kitid . '-' . date('Ymd-His') . '-' . bin2hex(random_bytes(4));
        $records = [];
        foreach ($rows as $row) {
            $records[] = [
                'recordkey' => $row->recordkey,
                'seq' => (int) $row->id,
                'objecttable' => $row->objecttable,
                'objectid' => (int) $row->objectid,
                'userid' => (int) $row->userid,
                'courseid' => (int) $row->courseid,
                'payloadhash' => $row->payloadhash,
                'timecreated' => (int) $row->timecreated,
                'data' => json_decode($row->payload, true),
            ];
        }
        $payload = canonical::encode(['records' => $records]);
        $envelope = [
            'format' => self::FORMAT,
            'kitid' => $kitid,
            'batchid' => $batchid,
            'created' => time(),
            'recordcount' => count($records),
            'sha256' => hash('sha256', $payload),
            'payload' => base64_encode($payload),
        ];
        $envelope['signature'] = kit::sign(self::signed_message($envelope));

        $now = time();
        $transaction = $DB->start_delegated_transaction();
        foreach ($rows as $row) {
            $DB->update_record('local_jadeepsync_outbox', (object) ['id' => $row->id, 'batchid' => $batchid,
                'timeexported' => $now]);
        }
        $transaction->allow_commit();
        return json_encode($envelope, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * The exact bytes the kit signs: the header fields and the payload hash.
     *
     * @param array $envelope
     * @return string
     */
    protected static function signed_message(array $envelope): string {
        return implode("\n", [$envelope['format'], $envelope['kitid'], $envelope['batchid'],
            (string) $envelope['recordcount'], $envelope['sha256']]);
    }

    /**
     * Check a batch: format, registered and unrevoked kit, signature, payload hash and every record key.
     *
     * @param string $json the envelope as received
     * @return array [envelope, records]
     * @throws moodle_exception when any check fails; nothing is applied
     */
    public static function verify(string $json): array {
        $envelope = json_decode($json, true);
        foreach (['format', 'kitid', 'batchid', 'recordcount', 'sha256', 'payload', 'signature'] as $field) {
            if (!is_array($envelope) || !isset($envelope[$field])) {
                throw new moodle_exception('invalidbatch', 'local_jadeepsync');
            }
        }
        if ($envelope['format'] !== self::FORMAT) {
            throw new moodle_exception('invalidbatch', 'local_jadeepsync');
        }
        $publickey = kit::trusted_public_key((string) $envelope['kitid']);
        $signature = base64_decode((string) $envelope['signature'], true);
        if (
            $signature === false || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES
                || !sodium_crypto_sign_verify_detached($signature, self::signed_message($envelope), $publickey)
        ) {
            throw new moodle_exception('badsignature', 'local_jadeepsync');
        }
        $payload = base64_decode((string) $envelope['payload'], true);
        if ($payload === false || !hash_equals((string) $envelope['sha256'], hash('sha256', $payload))) {
            throw new moodle_exception('badsignature', 'local_jadeepsync');
        }
        $records = json_decode($payload, true)['records'] ?? null;
        if (!is_array($records) || count($records) !== (int) $envelope['recordcount']) {
            throw new moodle_exception('invalidbatch', 'local_jadeepsync');
        }
        foreach ($records as $record) {
            $expected = outbox::make_key($envelope['kitid'], (int) ($record['seq'] ?? 0), (string) ($record['payloadhash'] ?? ''));
            if (
                ($record['recordkey'] ?? '') !== $expected
                    || canonical::hash($record['data'] ?? null) !== $record['payloadhash']
            ) {
                throw new moodle_exception('invalidbatch', 'local_jadeepsync');
            }
        }
        return [$envelope, $records];
    }
}
