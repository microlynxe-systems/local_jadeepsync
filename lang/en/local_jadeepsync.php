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
 * English strings for local_jadeepsync.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['badsignature'] = 'The batch signature or checksum is not valid. Nothing was imported.';
$string['invalidbatch'] = 'This file is not a valid JADEEP sync batch. Nothing was imported.';
$string['invalidkitid'] = 'A kit identifier must be 2 to 63 lower-case letters, digits or hyphens.';
$string['invalidpublickey'] = 'The public key is not a valid Ed25519 key.';
$string['invalidreceipt'] = 'This receipt is not valid for this kit.';
$string['kitexists'] = 'Kit {$a} is already registered.';
$string['kitrevoked'] = 'Kit {$a} has been revoked. Its batches are refused.';
$string['mode'] = 'Mode';
$string['mode_central'] = 'Central site (Skillslab)';
$string['mode_desc'] = 'A kit (local bootcamp server) captures learner records and exports them. The central site imports them.';
$string['mode_node'] = 'Kit (local bootcamp server)';
$string['mode_off'] = 'Not configured';
$string['nokeys'] = 'This kit has no signing key. Run the key generation script first.';
$string['notnode'] = 'This site is not configured as a kit.';
$string['pluginname'] = 'JADEEP Offline sync (proof of concept)';
$string['privacy:metadata:courseid'] = 'The course the record belongs to.';
$string['privacy:metadata:ledger'] = 'Learner records imported from kits on the central site, keyed so that each is applied once.';
$string['privacy:metadata:outbox'] = 'Learner records captured on a kit and waiting to be sent to the central site.';
$string['privacy:metadata:payload'] = 'A copy of the learner record, such as a quiz attempt or an activity completion state.';
$string['privacy:metadata:timecreated'] = 'When the record was captured on the kit.';
$string['privacy:metadata:userid'] = 'The learner the record belongs to.';
$string['taskreconcile'] = 'Reconcile learner records with the sync outbox';
$string['unknownkit'] = 'Kit {$a} is not registered on this site.';
