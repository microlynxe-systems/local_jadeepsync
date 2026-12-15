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
 * Kit: export pending learner records as a signed batch file (for internet upload or a USB stick).
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['out' => '', 'limit' => 1000, 'help' => false], ['h' => 'help']);
if ($options['help'] || $options['out'] === '') {
    cli_writeln('Usage: php local/jadeepsync/cli/export.php --out=/media/usb/batch.json [--limit=1000]');
    exit($options['help'] ? 0 : 2);
}
$json = \local_jadeepsync\local\batch::export((int) $options['limit']);
if ($json === null) {
    cli_writeln('Nothing to export: every record has been acknowledged.');
    exit(0);
}
file_put_contents($options['out'], $json);
$count = json_decode($json)->recordcount;
cli_writeln("Exported {$count} record(s) to {$options['out']}. They stay pending until a receipt is acknowledged.");
