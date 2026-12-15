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

/**
 * Reconciliation scan: the safety net behind the event observers.
 *
 * Some Moodle events fire after Moodle has committed its own transaction (activity completion does), so a crash
 * at the wrong moment could leave a record without an outbox entry. This scan compares Moodle's tables with the
 * outbox and captures anything missing. Capture ignores a record version that is already in the outbox.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class reconciler {
    /** @var int Seconds of overlap with the previous scan, so nothing near the boundary is missed. */
    public const OVERLAP = 600;

    /**
     * Run the scan.
     *
     * @return int number of records newly captured
     */
    public static function run(): int {
        global $DB;
        if (!kit::is_node()) {
            return 0;
        }
        $start = time();
        $since = max(0, (int) get_config('local_jadeepsync', 'lastreconcile') - self::OVERLAP);
        $before = $DB->count_records('local_jadeepsync_outbox');

        $attempts = $DB->get_fieldset_select(
            'quiz_attempts',
            'id',
            "state = :state AND timemodified >= :since",
            ['state' => 'finished', 'since' => $since]
        );
        foreach ($attempts as $id) {
            capture::quiz_attempt((int) $id);
        }
        $completions = $DB->get_fieldset_select(
            'course_modules_completion',
            'id',
            'timemodified >= :since',
            ['since' => $since]
        );
        foreach ($completions as $id) {
            capture::completion((int) $id);
        }

        set_config('lastreconcile', $start, 'local_jadeepsync');
        return $DB->count_records('local_jadeepsync_outbox') - $before;
    }
}
