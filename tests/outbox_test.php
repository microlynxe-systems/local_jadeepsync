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
use local_jadeepsync\local\reconciler;

/**
 * Tests for capturing learner records into the outbox on a kit.
 *
 * @package    local_jadeepsync
 * @copyright  2026 Microlynxe Systems Limited
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \local_jadeepsync\local\outbox
 * @covers     \local_jadeepsync\local\capture
 * @covers     \local_jadeepsync\local\reconciler
 * @covers     \local_jadeepsync\observer
 */
final class outbox_test extends \advanced_testcase {
    /**
     * Course with a one-question quiz and an enrolled learner.
     *
     * @return array [course, quiz, user]
     */
    protected function make_quiz(): array {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course(['enablecompletion' => 1]);
        $user = $generator->create_and_enrol($course, 'student');
        $quizgenerator = $generator->get_plugin_generator('mod_quiz');
        $quiz = $quizgenerator->create_instance(['course' => $course->id, 'questionsperpage' => 0, 'grade' => 100,
            'sumgrades' => 1, 'completion' => COMPLETION_TRACKING_MANUAL]);
        $questiongenerator = $generator->get_plugin_generator('core_question');
        $category = $questiongenerator->create_question_category();
        $question = $questiongenerator->create_question('truefalse', null, ['category' => $category->id]);
        quiz_add_quiz_question($question->id, $quiz);
        return [$course, $quiz, $user];
    }

    /**
     * Start and submit a quiz attempt for a user.
     *
     * @param \stdClass $quiz
     * @param \stdClass $user
     * @return int attempt id
     */
    protected function submit_attempt(\stdClass $quiz, \stdClass $user): int {
        $this->setUser($user);
        $quizgenerator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $attempt = $quizgenerator->create_attempt($quiz->id, $user->id);
        $quizgenerator->submit_responses($attempt->id, [1 => 'True'], false, true);
        return (int) $attempt->id;
    }

    public function test_submitted_attempt_is_captured_on_a_kit(): void {
        global $DB;
        $this->resetAfterTest();
        kit::setup_node('kit-07');
        [$course, $quiz, $user] = $this->make_quiz();

        $attemptid = $this->submit_attempt($quiz, $user);

        $row = $DB->get_record(
            'local_jadeepsync_outbox',
            ['objecttable' => 'quiz_attempts', 'objectid' => $attemptid],
            '*',
            MUST_EXIST
        );
        $this->assertEquals($user->id, $row->userid);
        $this->assertEquals($course->id, $row->courseid);
        $this->assertEquals('kit-07:' . $row->id . ':' . $row->payloadhash, $row->recordkey);
        $this->assertEquals('finished', json_decode($row->payload)->state);
        $this->assertNull($row->timesent);
    }

    public function test_completion_is_captured(): void {
        global $DB;
        $this->resetAfterTest();
        kit::setup_node('kit-07');
        [$course, $quiz, $user] = $this->make_quiz();
        $cm = get_coursemodule_from_instance('quiz', $quiz->id);

        $this->setUser($user);
        $completion = new \completion_info($course);
        $completion->update_state($cm, COMPLETION_COMPLETE, $user->id);

        $this->assertTrue($DB->record_exists(
            'local_jadeepsync_outbox',
            ['objecttable' => 'course_modules_completion', 'userid' => $user->id]
        ));
    }

    public function test_nothing_is_captured_when_not_a_kit(): void {
        global $DB;
        $this->resetAfterTest();
        [, $quiz, $user] = $this->make_quiz();

        $this->submit_attempt($quiz, $user);

        $this->assertEquals(0, $DB->count_records('local_jadeepsync_outbox'));
    }

    public function test_capturing_the_same_record_twice_keeps_one_entry(): void {
        global $DB;
        $this->resetAfterTest();
        kit::setup_node('kit-07');
        [, $quiz, $user] = $this->make_quiz();
        $attemptid = $this->submit_attempt($quiz, $user);

        $first = capture::quiz_attempt($attemptid);
        $second = capture::quiz_attempt($attemptid);

        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, $DB->count_records('local_jadeepsync_outbox', ['objecttable' => 'quiz_attempts']));
    }

    public function test_reconciliation_captures_records_the_observers_missed(): void {
        global $DB;
        $this->resetAfterTest();
        kit::setup_node('kit-07');
        [, $quiz, $user] = $this->make_quiz();
        $attemptid = $this->submit_attempt($quiz, $user);
        // Simulate a crash between Moodle's commit and the outbox write.
        $DB->delete_records('local_jadeepsync_outbox');

        $captured = reconciler::run();

        $this->assertGreaterThanOrEqual(1, $captured);
        $this->assertTrue($DB->record_exists(
            'local_jadeepsync_outbox',
            ['objecttable' => 'quiz_attempts', 'objectid' => $attemptid]
        ));
        $this->assertEquals(0, reconciler::run(), 'A second scan must not capture anything again.');
    }
}
