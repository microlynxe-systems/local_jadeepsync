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

namespace local_jadeepsync;

use local_jadeepsync\local\capture;
use local_jadeepsync\local\kit;

/**
 * Event observers that fill the outbox on a kit.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class observer {
    /**
     * A learner submitted a quiz attempt. Moodle fires this inside its own transaction, so the outbox entry commits
     * or rolls back together with the attempt.
     *
     * @param \mod_quiz\event\attempt_submitted $event
     */
    public static function quiz_attempt_submitted(\mod_quiz\event\attempt_submitted $event): void {
        if (kit::is_node()) {
            capture::quiz_attempt((int) $event->objectid);
        }
    }

    /**
     * An activity completion state changed.
     *
     * @param \core\event\course_module_completion_updated $event
     */
    public static function course_module_completion_updated(\core\event\course_module_completion_updated $event): void {
        if (kit::is_node()) {
            capture::completion((int) $event->objectid);
        }
    }
}
