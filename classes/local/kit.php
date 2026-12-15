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
 * Kit identity and signing keys (on a kit) and the kit registry (on the central site).
 *
 * In this proof the kit's secret key is kept in the plugin configuration. The production design keeps it
 * in a root-only file on the encrypted disk of the kit.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class kit {
    /** @var string Mode of a kit (local bootcamp server). */
    public const MODE_NODE = 'node';

    /** @var string Mode of the central site (Skillslab). */
    public const MODE_CENTRAL = 'central';

    /**
     * Current mode of this site.
     *
     * @return string node, central or an empty string when not configured
     */
    public static function mode(): string {
        return (string) get_config('local_jadeepsync', 'mode');
    }

    /**
     * Whether this site is a kit that captures learner records.
     *
     * @return bool
     */
    public static function is_node(): bool {
        return self::mode() === self::MODE_NODE && self::kitid() !== '';
    }

    /**
     * Identifier of this kit.
     *
     * @return string
     */
    public static function kitid(): string {
        return (string) get_config('local_jadeepsync', 'kitid');
    }

    /**
     * Check that a kit identifier is safe to use.
     *
     * @param string $kitid
     * @return string the identifier
     * @throws moodle_exception if it is not valid
     */
    public static function validate_kitid(string $kitid): string {
        if (!preg_match('/^[a-z0-9][a-z0-9-]{1,62}$/', $kitid)) {
            throw new moodle_exception('invalidkitid', 'local_jadeepsync');
        }
        return $kitid;
    }

    /**
     * Make this site a kit with the given identifier and a new Ed25519 key pair.
     *
     * @param string $kitid
     * @return string the base64 public key, to register on the central site
     */
    public static function setup_node(string $kitid): string {
        $kitid = self::validate_kitid($kitid);
        $pair = sodium_crypto_sign_keypair();
        set_config('mode', self::MODE_NODE, 'local_jadeepsync');
        set_config('kitid', $kitid, 'local_jadeepsync');
        set_config('secretkey', base64_encode(sodium_crypto_sign_secretkey($pair)), 'local_jadeepsync');
        $public = base64_encode(sodium_crypto_sign_publickey($pair));
        set_config('publickey', $public, 'local_jadeepsync');
        sodium_memzero($pair);
        return $public;
    }

    /**
     * Sign a message with this kit's secret key.
     *
     * @param string $message
     * @return string base64 detached signature
     * @throws moodle_exception if this site has no key
     */
    public static function sign(string $message): string {
        $secret = get_config('local_jadeepsync', 'secretkey');
        if (empty($secret)) {
            throw new moodle_exception('nokeys', 'local_jadeepsync');
        }
        $secret = base64_decode($secret);
        $signature = sodium_crypto_sign_detached($message, $secret);
        sodium_memzero($secret);
        return base64_encode($signature);
    }

    /**
     * Register a kit and its public key on the central site.
     *
     * @param string $kitid
     * @param string $publickey base64 Ed25519 public key
     * @return int id of the registry row
     */
    public static function register(string $kitid, string $publickey): int {
        global $DB;
        $kitid = self::validate_kitid($kitid);
        $raw = base64_decode($publickey, true);
        if ($raw === false || strlen($raw) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
            throw new moodle_exception('invalidpublickey', 'local_jadeepsync');
        }
        if ($DB->record_exists('local_jadeepsync_kit', ['kitid' => $kitid])) {
            throw new moodle_exception('kitexists', 'local_jadeepsync', '', $kitid);
        }
        return $DB->insert_record('local_jadeepsync_kit', (object) [
            'kitid' => $kitid,
            'publickey' => $publickey,
            'revoked' => 0,
            'timecreated' => time(),
        ]);
    }

    /**
     * Revoke a kit: every later batch from it is refused.
     *
     * @param string $kitid
     */
    public static function revoke(string $kitid): void {
        global $DB;
        $kit = $DB->get_record('local_jadeepsync_kit', ['kitid' => $kitid], '*', MUST_EXIST);
        $DB->update_record('local_jadeepsync_kit', (object) ['id' => $kit->id, 'revoked' => 1, 'timerevoked' => time()]);
    }

    /**
     * Raw public key of a registered kit that is not revoked.
     *
     * @param string $kitid
     * @return string raw key bytes
     * @throws moodle_exception if the kit is unknown or revoked
     */
    public static function trusted_public_key(string $kitid): string {
        global $DB;
        $kit = $DB->get_record('local_jadeepsync_kit', ['kitid' => $kitid]);
        if (!$kit) {
            throw new moodle_exception('unknownkit', 'local_jadeepsync', '', s($kitid));
        }
        if ($kit->revoked) {
            throw new moodle_exception('kitrevoked', 'local_jadeepsync', '', s($kitid));
        }
        return base64_decode($kit->publickey);
    }
}
