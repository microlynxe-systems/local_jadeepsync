# local_jadeepsync — JADEEP Offline sync (proof of concept)

A small Moodle plugin by **Microlynxe Systems Limited**, written for JA Africa’s review during the JADEEP Offline
procurement. It shows, in working and tested code, the core of our proposed design:

1. **Transactional outbox** — on a kit (local bootcamp server), every finished quiz attempt and every activity
   completion change is copied into an outbox with a global key (kit id, sequence number, content hash).
2. **Signed batch export** — pending records are packed into a batch file signed by the kit’s Ed25519 key.
   The same file can travel by internet or on a USB stick.
3. **Idempotent ingest ledger** — the central site checks the signature, then applies the batch in one database
   transaction, writing each record’s key to a ledger. A record already in the ledger is skipped, so importing
   the same batch twice never creates a duplicate.

It also shows the safety nets around them: records stay pending until the central site acknowledges them,
a reconciliation scan captures anything an event observer missed, a tampered batch is refused, and a revoked
(stolen) kit is refused.

## What this proof is, and is not

| Included | Not included (part of the full solution) |
|---|---|
| Capture of finished quiz attempts and activity completion | Question attempt steps, grades, Page views, course completion, Choice, H5P state, logs |
| Outbox with global keys; capture ignores repeats | Users, courses and video files sent down to kits |
| Signed batches (Ed25519, SHA-256) | Encryption of batches to the central site’s key (AES-256-GCM) |
| Exactly-once ingest ledger, import audit log | Mapping imported records into Moodle’s own tables (quiz attempts, completion, gradebook) |
| Acknowledge-then-mark-sent; lost-receipt resend | Transfer over HTTPS, chunking and resume |
| Kit registry and revocation | Location Console, dashboards, alerts, golden image |
| Reconciliation scheduled task | Signed receipts; kit key stored outside the database |
| Privacy API provider | — |

In this proof, “applying” a record on the central site means storing it in the ledger table. In the full solution
the same transaction also writes it into Moodle’s own tables.

## Requirements

- Moodle 4.5 LTS (tested on 4.5.17). The CI workflow also runs on Moodle 5.3 LTS.
- PHP 8.3 with the sodium extension; PostgreSQL (tested on 16).

## Install

Copy this folder to `local/jadeepsync` in the Moodle code (on Moodle 5.1 and later: `public/local/jadeepsync`),
then visit *Site administration › Notifications* or run `php admin/cli/upgrade.php`.

## Try it from the command line

```
# On the kit
php local/jadeepsync/cli/keygen.php --kitid=kit-07           # prints the kit's public key
# On the central site
php local/jadeepsync/cli/register_kit.php --kitid=kit-07 --publickey=<key>
# On the kit, after learners have worked
php local/jadeepsync/cli/export.php --out=batch-1.json
# On the central site
php local/jadeepsync/cli/import.php --file=batch-1.json --receipt=receipt-1.json
php local/jadeepsync/cli/import.php --file=batch-1.json      # repeat: "already_applied", nothing duplicated
# On the kit
php local/jadeepsync/cli/acknowledge.php --receipt=receipt-1.json
# On the central site, if a kit is stolen
php local/jadeepsync/cli/revoke_kit.php --kitid=kit-07
```

A full run on a Moodle 4.5 site is in [docs/demo-transcript.txt](docs/demo-transcript.txt).

## Tests and checks

| Test | What it proves |
|---|---|
| `ingest_test::test_batch_is_applied_once_and_a_repeat_import_is_skipped` | Same USB package imported twice: no duplicates |
| `ingest_test::test_records_stay_pending_until_acknowledged` | Records are marked as sent only after acknowledgement |
| `ingest_test::test_lost_acknowledgement_resends_without_duplicates` | Failed sync with a lost receipt: resend, no duplicates |
| `ingest_test::test_tampered_batch_is_refused_and_nothing_is_applied` | A changed grade is detected; nothing is imported |
| `ingest_test::test_revoked_kit_is_refused` | Stolen kit: its batches are refused |
| `ingest_test::test_unknown_kit_is_refused` | Only registered kits can send data |
| `outbox_test::test_submitted_attempt_is_captured_on_a_kit` | A real quiz submission fills the outbox |
| `outbox_test::test_completion_is_captured` | Activity completion fills the outbox |
| `outbox_test::test_nothing_is_captured_when_not_a_kit` | The central site does not capture |
| `outbox_test::test_capturing_the_same_record_twice_keeps_one_entry` | Capture is idempotent |
| `outbox_test::test_reconciliation_captures_records_the_observers_missed` | The scan recovers a record lost after a crash |
| `privacy\provider_test::test_export_and_delete_keep_the_ledger_key` | Data export and deletion (R-36) |

Results of the local run (PHPUnit, Moodle coding style and PHPDoc checks) are in
[docs/test-results.txt](docs/test-results.txt). `.github/workflows/ci.yml` runs moodle-plugin-ci on Moodle 4.5
and 5.3 for every change.

Run the tests yourself:

```
php admin/tool/phpunit/cli/init.php
vendor/bin/phpunit --testsuite local_jadeepsync_testsuite
```

## Design notes

- **Same transaction.** Observers are internal, so when Moodle fires an event inside its own transaction (quiz
  submission does), the outbox entry commits or rolls back with the attempt. Activity completion is signalled after
  Moodle commits, which is why the reconciliation scan exists.
- **Global key.** `kitid:sequence:sha256(payload)`. The ledger has a unique index on it.
- **What is signed.** Format, kit id, batch id, record count and the payload’s SHA-256. Each record’s key and hash
  are checked again on import.

## Licence

GNU GPL v3 or later (see LICENSE). Copyright 2026 Microlynxe Systems Limited. Under a contract with JA Africa,
code written for the project would be assigned to JA Africa under GPL v3 or later.
