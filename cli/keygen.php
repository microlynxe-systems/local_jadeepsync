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
 * Make this site a kit: set its identifier and create its signing key pair.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['kitid' => '', 'help' => false], ['h' => 'help']);
if ($options['help'] || $options['kitid'] === '') {
    cli_writeln("Usage: php local/jadeepsync/cli/keygen.php --kitid=kit-07\n" .
        "Prints the kit's public key, to register on the central site with register_kit.php.");
    exit($options['help'] ? 0 : 2);
}
$public = \local_jadeepsync\local\kit::setup_node($options['kitid']);
cli_writeln("Kit {$options['kitid']} is ready. Public key:");
cli_writeln($public);
