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
 * Central site: import a batch file exactly once and write a receipt for the kit.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['file' => '', 'receipt' => '', 'help' => false], ['h' => 'help']);
if ($options['help'] || $options['file'] === '' || !is_readable($options['file'])) {
    cli_writeln('Usage: php local/jadeepsync/cli/import.php --file=batch.json [--receipt=receipt.json]');
    exit($options['help'] ? 0 : 2);
}
$receipt = \local_jadeepsync\local\ingest::import(file_get_contents($options['file']));
cli_writeln("Batch {$receipt['batchid']}: {$receipt['status']} ({$receipt['applied']} applied, " .
    "{$receipt['skipped']} already applied and skipped).");
if ($options['receipt'] !== '') {
    file_put_contents($options['receipt'], json_encode($receipt, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    cli_writeln("Receipt written to {$options['receipt']}.");
}
