<?php
// This file is part of 2Netib, which is built on Moodle - http://moodle.org/
//
// 2Netib is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// 2Netib is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with 2Netib.  If not, see <http://www.gnu.org/licenses/>.

namespace local_netib;

/**
 * Tests for the demonstration school and the dashboards it feeds.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(demo\school::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\dashboard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\assignments::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\course_feed::class)]
final class demo_school_test extends \advanced_testcase {
    /**
     * Starts and finishes a quiz attempt without answering.
     *
     * @param \stdClass $quiz
     * @param \stdClass $student
     */
    private function finish_quiz(\stdClass $quiz, \stdClass $student): void {
        $this->setUser($student);
        $attempt = quiz_prepare_and_start_new_attempt(\mod_quiz\quiz_settings::create($quiz->id, $student->id), 1, null);
        $attemptobj = \mod_quiz\quiz_attempt::create($attempt->id);
        $attemptobj->process_submit(time(), false);
        $attemptobj->process_grade_submission(time());
    }

    public function test_school_and_dashboards(): void {
        global $DB, $PAGE;
        $this->resetAfterTest();
        $this->setAdminUser();
        setup::run();
        $school = new demo\school();
        $log = static function (): void {
        };

        $this->assertTrue($school->create($log));
        $this->assertFalse($school->create($log), 'A second run must not duplicate anything');
        $this->assertFalse($school->add_missing($log));

        $holders = $DB->get_records_sql_menu(
            'SELECT r.shortname, COUNT(DISTINCT ra.userid)
               FROM {role_assignments} ra JOIN {role} r ON r.id = ra.roleid GROUP BY r.shortname',
        );
        $this->assertEquals(100, $holders['student']);
        $this->assertEquals(10, $holders['editingteacher']);
        $this->assertEquals(1, $holders['schooladmin']);
        $this->assertEquals(5, $DB->count_records('course') - 1);

        // Every assignment grade has reached the gradebook unchanged.
        $differences = $DB->count_records_sql(
            "SELECT COUNT(*)
               FROM {assign_grades} ag
               JOIN {grade_items} gi ON gi.iteminstance = ag.assignment AND gi.itemmodule = 'assign'
          LEFT JOIN {grade_grades} gg ON gg.itemid = gi.id AND gg.userid = ag.userid
              WHERE ag.grade >= 0 AND (gg.finalgrade IS NULL OR gg.finalgrade <> ag.grade)",
        );
        $this->assertSame(0, $differences);

        $export = function (string $username) use ($DB, $PAGE): array {
            $this->setUser($DB->get_record('user', ['username' => $username], '*', MUST_EXIST));
            return (new output\dashboard(time()))->export_for_template($PAGE->get_renderer('core'));
        };
        $student = $export('student001');
        $this->assertCount(5, $student['student']['courses']);
        $this->assertNull($student['teacher']);
        $this->assertNull($student['admin']);
        $this->assertNotEmpty($student['aside']['announcements']);

        // The quiz has real questions and disappears from the list once the student has finished it.
        $this->assertCount(2, $student['aside']['quizzes']);
        $maths = $DB->get_field('course', 'id', ['shortname' => 'MATH9'], MUST_EXIST);
        $quiz = $DB->get_record('quiz', ['course' => $maths], '*', MUST_EXIST);
        $this->assertEquals(4, $quiz->sumgrades);
        $course = get_course($quiz->course);
        $this->finish_quiz($quiz, $DB->get_record('user', ['username' => 'student001']));
        $this->assertCount(1, $export('student001')['aside']['quizzes']);
        $this->assertCount(2, $export('student002')['aside']['quizzes']);
        // A due date without a closing time is a deadline too.
        $feed = local\course_feed::class;
        $DB->update_record('quiz', (object) ['id' => $quiz->id, 'timeclose' => 0, 'duedate' => time() + HOURSECS]);
        rebuild_course_cache($course->id);
        $this->assertCount(1, $feed::get_upcoming_quizzes([$course->id => get_course($course->id)], time()));
        $this->assertCount(0, $feed::get_upcoming_quizzes([$course->id => get_course($course->id)], time() + DAYSECS));

        $teacher = $export('teacher01');
        $this->assertCount(1, $teacher['teacher']['courses']);
        $this->assertStringContainsString('50', $teacher['teacher']['courses'][0]['students']);
        $this->assertNull($teacher['student']);
        $this->assertNull($teacher['admin']);

        $head = $export('departmenthead');
        $this->assertCount(5, $head['overseen']);
        $this->assertFalse($head['isempty']);
        $this->assertSame([], $teacher['overseen']);

        $admin = $export('schooladmin');
        $this->assertSame([], $admin['overseen']);
        $this->assertCount(5, $admin['admin']['overseen']);
        $this->assertSame([100, 10, 5, 4], array_slice(array_column($admin['admin']['figures'], 'value'), 0, 4));
        // Sections, teachers and the mean of the course totals, in that order.
        $mathematics = $admin['admin']['overseen'][3]['details'];
        $this->assertSame('4 class sections', $mathematics[0]);
        $this->assertEqualsCanonicalizing(['Abebe Tadesse', 'Meseret Alemu'], explode(', ', $mathematics[1]));
        $this->assertMatchesRegularExpression('/^Average course grade \d+ %$/', $mathematics[2]);
        $this->assertNull($admin['student']);
    }
}
