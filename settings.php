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
 * Admin settings for local_jadeepsync.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_jadeepsync', new lang_string('pluginname', 'local_jadeepsync'));
    $ADMIN->add('localplugins', $settings);

    if ($ADMIN->fulltree) {
        $settings->add(new admin_setting_configselect(
            'local_jadeepsync/mode',
            new lang_string('mode', 'local_jadeepsync'),
            new lang_string('mode_desc', 'local_jadeepsync'),
            '',
            [
                '' => new lang_string('mode_off', 'local_jadeepsync'),
                'node' => new lang_string('mode_node', 'local_jadeepsync'),
                'central' => new lang_string('mode_central', 'local_jadeepsync'),
            ]
        ));
    }
}
