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
 * Central site: register a kit's public key.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['kitid' => '', 'publickey' => '', 'help' => false], ['h' => 'help']);
if ($options['help'] || $options['kitid'] === '' || $options['publickey'] === '') {
    cli_writeln('Usage: php local/jadeepsync/cli/register_kit.php --kitid=kit-07 --publickey=BASE64');
    exit($options['help'] ? 0 : 2);
}
set_config('mode', \local_jadeepsync\local\kit::MODE_CENTRAL, 'local_jadeepsync');
\local_jadeepsync\local\kit::register($options['kitid'], $options['publickey']);
cli_writeln("Kit {$options['kitid']} registered.");
