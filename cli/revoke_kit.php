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
 * Central site: revoke a kit, for example after theft. Its batches are then refused.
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
    cli_writeln('Usage: php local/jadeepsync/cli/revoke_kit.php --kitid=kit-07');
    exit($options['help'] ? 0 : 2);
}
\local_jadeepsync\local\kit::revoke($options['kitid']);
cli_writeln("Kit {$options['kitid']} revoked.");
