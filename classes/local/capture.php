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
 * Builds outbox records from Moodle data.
 *
 * This proof covers finished quiz attempts and activity completion. The full solution also covers question
 * attempt steps, grades, Page views, course completion, Choice answers, H5P states and the standard log.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class capture {
    /**
     * Capture a quiz attempt.
     *
     * @param int $attemptid quiz_attempts.id
     * @return \stdClass|null the outbox row, or null if the attempt no longer exists
     */
    public static function quiz_attempt(int $attemptid): ?\stdClass {
        global $DB;
        $sql = "SELECT qa.id, qa.quiz, qa.userid, qa.attempt, qa.uniqueid, qa.state, qa.timestart, qa.timefinish,
                       qa.timemodified, qa.sumgrades, q.course
                  FROM {quiz_attempts} qa
                  JOIN {quiz} q ON q.id = qa.quiz
                 WHERE qa.id = :id";
        $attempt = $DB->get_record_sql($sql, ['id' => $attemptid]);
        if (!$attempt) {
            return null;
        }
        $data = [
            'quiz' => (int) $attempt->quiz,
            'userid' => (int) $attempt->userid,
            'attempt' => (int) $attempt->attempt,
            'uniqueid' => (int) $attempt->uniqueid,
            'state' => $attempt->state,
            'timestart' => (int) $attempt->timestart,
            'timefinish' => (int) $attempt->timefinish,
            'timemodified' => (int) $attempt->timemodified,
            'sumgrades' => $attempt->sumgrades === null ? null : (string) $attempt->sumgrades,
        ];
        return outbox::capture('quiz_attempts', (int) $attempt->id, (int) $attempt->userid, (int) $attempt->course, $data);
    }

    /**
     * Capture an activity completion state.
     *
     * @param int $completionid course_modules_completion.id
     * @return \stdClass|null the outbox row, or null if the row no longer exists
     */
    public static function completion(int $completionid): ?\stdClass {
        global $DB;
        $sql = "SELECT cmc.id, cmc.coursemoduleid, cmc.userid, cmc.completionstate, cmc.overrideby, cmc.timemodified,
                       cm.course
                  FROM {course_modules_completion} cmc
                  JOIN {course_modules} cm ON cm.id = cmc.coursemoduleid
                 WHERE cmc.id = :id";
        $row = $DB->get_record_sql($sql, ['id' => $completionid]);
        if (!$row) {
            return null;
        }
        $data = [
            'coursemoduleid' => (int) $row->coursemoduleid,
            'userid' => (int) $row->userid,
            'completionstate' => (int) $row->completionstate,
            'overrideby' => $row->overrideby === null ? null : (int) $row->overrideby,
            'timemodified' => (int) $row->timemodified,
        ];
        return outbox::capture('course_modules_completion', (int) $row->id, (int) $row->userid, (int) $row->course, $data);
    }
}
