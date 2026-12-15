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
 * Kit: apply a receipt from the central site, marking acknowledged records as sent.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

define('CLI_SCRIPT', true);

require(__DIR__ . '/../../../config.php');
require_once($CFG->libdir . '/clilib.php');

[$options] = cli_get_params(['receipt' => '', 'help' => false], ['h' => 'help']);
if ($options['help'] || $options['receipt'] === '' || !is_readable($options['receipt'])) {
    cli_writeln('Usage: php local/jadeepsync/cli/acknowledge.php --receipt=receipt.json');
    exit($options['help'] ? 0 : 2);
}
$count = \local_jadeepsync\local\outbox::acknowledge(json_decode(file_get_contents($options['receipt']), true));
$pending = \local_jadeepsync\local\outbox::count_pending();
cli_writeln("{$count} record(s) marked as sent. {$pending} still pending.");
