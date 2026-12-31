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

namespace local_netib\tests;

use local_netib\local;

/**
 * A course with two class sections, their teacher and one student in each.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
abstract class school_testcase extends \advanced_testcase {
    /** @var \stdClass Course with two class sections. */
    protected \stdClass $course;
    /** @var \stdClass[] Groups keyed A and B. */
    protected array $sections;
    /** @var \stdClass Teacher of section A. */
    protected \stdClass $teacher;
    /** @var \stdClass Student in section A. */
    protected \stdClass $hanna;
    /** @var \stdClass Student in section B. */
    protected \stdClass $abdi;

    #[\Override]
    protected function setUp(): void {
        global $CFG;
        parent::setUp();
        require_once($CFG->dirroot . '/mod/assign/locallib.php');
        require_once($CFG->libdir . '/gradelib.php');
        $this->resetAfterTest();
        $this->preventResetByRollback();
        $this->redirectMessages();

        $generator = $this->getDataGenerator();
        $this->course = $generator->create_course(['groupmode' => SEPARATEGROUPS]);
        $this->teacher = $generator->create_and_enrol($this->course, 'editingteacher');
        $this->hanna = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Hanna', 'lastname' => 'Tesfaye']);
        $this->abdi = $generator->create_and_enrol($this->course, 'student', ['firstname' => 'Abdi', 'lastname' => 'Bekele']);
        foreach (['A' => $this->hanna, 'B' => $this->abdi] as $name => $student) {
            $this->sections[$name] = $generator->create_group(['courseid' => $this->course->id, 'name' => "9$name"]);
            groups_add_member($this->sections[$name], $student);
        }
        groups_add_member($this->sections['A'], $this->teacher);
    }

    /**
     * What the homework form sends when a teacher fills in only the usual fields.
     *
     * @param array $changes
     * @return \stdClass
     */
    protected function form(array $changes = []): \stdClass {
        return (object) ($changes + [
            'name' => 'Sets & Venn diagrams',
            'instructions' => "Question 1\nQuestion 2",
            'classsections' => array_values(array_map(static fn($group) => (int) $group->id, $this->sections)),
            'topic' => 1,
            'duedate' => time() + DAYSECS,
            'grade' => 20,
            'acceptfiles' => 1,
            'accepttext' => 1,
            'opens' => 0,
            'closes' => 0,
            'resubmit' => true,
            'holdgrades' => false,
            'gradecat' => 0,
            'sectiondates' => [],
            'published' => true,
        ]);
    }

    /**
     * Sets homework as the teacher.
     *
     * @param array $changes Form values that differ from the usual.
     * @return \assign
     */
    protected function set_homework(array $changes = []): \assign {
        $this->setUser($this->teacher);
        return $this->load(local\homework::create($this->course, $this->form($changes))->id);
    }

    /**
     * Reads an assignment again.
     *
     * @param int $cmid
     * @return \assign
     */
    protected function load(int $cmid): \assign {
        [$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
        return new \assign($cm->context, $cm, $course);
    }

    /**
     * Types an answer on the hand-in page.
     *
     * @param \assign $assign
     * @param \stdClass $student
     * @param bool $submit
     * @param string $text
     * @return string[] Errors.
     */
    protected function answer(\assign $assign, \stdClass $student, bool $submit = true, string $text = 'My answer'): array {
        global $DB;
        $this->setUser($student);
        $handin = new local\handin($this->load($assign->get_course_module()->id));
        $attempt = (int) ($handin->get_submission()->attemptnumber ?? 0);
        $errors = $handin->save(
            $handin->prepare_draft(),
            array_keys($handin->get_files($handin->get_submission())),
            $text,
            $submit,
            $attempt,
        );
        // Moodle counts work as ungraded when it arrived in the same second as its grade, which only happens in tests.
        $DB->execute(
            'UPDATE {assign_submission} SET timemodified = ? WHERE userid = ? AND timemodified >= ?',
            [time() - MINSECS, $student->id, time() - 5],
        );
        return $errors;
    }

    /**
     * Grades on the grading page.
     *
     * @param \assign $assign
     * @param \stdClass $student
     * @param string $grade As typed.
     * @param array $changes Other input that differs from the usual.
     * @return \stdClass error and isconflict.
     */
    protected function grade(\assign $assign, \stdClass $student, string $grade, array $changes = []): \stdClass {
        $this->setUser($this->teacher);
        $grader = new local\grader($this->load($assign->get_course_module()->id));
        return $grader->save($student->id, (object) ($changes + [
            'grade' => $grade,
            'comment' => 'Good work',
            'criteria' => [],
            'remarks' => [],
            'workflowstate' => null,
            'addattempt' => false,
            'token' => $grader->get_token($student->id),
        ]));
    }

    /**
     * A student's own list at a given moment.
     *
     * @param \stdClass $student
     * @param int|null $now
     * @return local\student_work
     */
    protected function work_of(\stdClass $student, ?int $now = null): local\student_work {
        $this->setUser($student);
        return new local\student_work(enrol_get_my_courses(), $now ?? time());
    }

    /**
     * State of a student's first item.
     *
     * @param \stdClass $student
     * @param int|null $now
     * @return local\work_state
     */
    protected function state_of(\stdClass $student, ?int $now = null): local\work_state {
        return $this->work_of($student, $now)->get_items()[0]->state;
    }

    /**
     * Counts that a member of staff sees.
     *
     * @param \assign $assign
     * @param \stdClass $user
     * @param int|null $wanted A scope.
     * @param int|null $now
     * @return int[]
     */
    protected function counts_for(\assign $assign, \stdClass $user, ?int $wanted = null, ?int $now = null): array {
        $this->setUser($user);
        $scope = local\scope::resolve($assign->get_context(), $this->course->id, $wanted);
        return (new local\roster($this->load($assign->get_course_module()->id), $scope, $now ?? time()))->counts();
    }
}
