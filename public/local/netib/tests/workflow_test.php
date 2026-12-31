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

use local_netib\local\work_state;

/**
 * Tests for the state of each student's work, and for every count that is made of it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\work_state::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\deadlines::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\student_work::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\teacher_work::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\roster::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\scope::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\course_activities::class)]
final class workflow_test extends tests\school_testcase {
    public function test_states_from_draft_to_graded(): void {
        $assign = $this->set_homework();
        $later = time() + 2 * DAYSECS;

        $this->assertSame(work_state::TODO, $this->state_of($this->hanna)->status);
        $this->assertFalse($this->state_of($this->hanna)->isoverdue);
        $this->assertTrue($this->state_of($this->hanna, $later)->isoverdue);

        $this->assertSame([], $this->answer($assign, $this->hanna, false));
        $this->assertSame(work_state::DRAFT, $this->state_of($this->hanna)->status);
        // A draft is never presented as submitted, not even after the deadline.
        $late = $this->state_of($this->hanna, $later);
        $this->assertSame([work_state::DRAFT, true], [$late->status, $late->isoverdue]);

        $this->assertSame([], $this->answer($assign, $this->hanna));
        $state = $this->state_of($this->hanna, $later);
        $this->assertSame([work_state::SUBMITTED, false, false], [$state->status, $state->isoverdue, $state->islate]);

        $this->assertSame('', $this->grade($assign, $this->hanna, '17,5')->error);
        $item = $this->work_of($this->hanna)->get_items()[0];
        $this->assertSame(work_state::GRADED, $item->state->status);
        $this->assertSame('17.5 / 20', $item->grade);
        $this->assertTrue($item->hascomment);
        $this->assertSame('Sets & Venn diagrams', $item->name);
    }

    public function test_every_filter_shows_what_it_counts(): void {
        $this->set_homework();
        $this->set_homework(['name' => 'Second']);
        $graded = $this->set_homework(['name' => 'Third']);
        $this->answer($graded, $this->hanna);
        $this->grade($graded, $this->hanna, '0');
        $work = $this->work_of($this->hanna);

        $this->assertSame(['todo' => 2, 'overdue' => 0, 'draft' => 0, 'returned' => 0, 'submitted' => 0, 'graded' => 1,
            'closed' => 0, 'all' => 3], $work->counts());
        // Zero is a grade, not an absence of one.
        $this->assertSame('0 / 20', $work->filter('graded')[0]->grade);
    }

    public function test_late_work(): void {
        global $DB;
        $assign = $this->set_homework();
        $DB->set_field('assign', 'duedate', time() - HOURSECS, ['id' => $assign->get_instance()->id]);
        $this->assertSame([], $this->answer($assign, $this->hanna));
        $this->assertTrue($this->state_of($this->hanna)->islate);
    }

    public function test_closed_work_is_missing(): void {
        global $DB;
        $assign = $this->set_homework();
        $DB->update_record('assign', (object) [
            'id' => $assign->get_instance()->id, 'duedate' => time() - DAYSECS, 'cutoffdate' => time() - HOURSECS,
        ]);
        $state = $this->state_of($this->hanna);
        $this->assertSame([work_state::MISSING, false, false], [$state->status, $state->isoverdue, $state->accepting]);
        $this->assertNotSame([], $this->answer($assign, $this->hanna));
        $this->assertSame(1, $this->work_of($this->hanna)->counts()['closed']);
        $this->assertSame(1, $this->counts_for($assign, $this->teacher)['missing']);
    }

    public function test_not_open_yet(): void {
        $this->set_homework(['opens' => time() + HOURSECS]);
        $this->assertSame(work_state::NOTOPEN, $this->state_of($this->hanna)->status);
    }

    public function test_extension_moves_the_deadline_for_student_and_teacher(): void {
        $assign = $this->set_homework();
        $extension = time() + 5 * DAYSECS;
        $this->assertTrue($assign->save_user_extension($this->hanna->id, $extension));
        $later = time() + 2 * DAYSECS;

        $state = $this->state_of($this->hanna, $later);
        $this->assertSame([work_state::TODO, false, $extension], [$state->status, $state->isoverdue, $state->duedate]);
        // The teacher's count follows the extension too.
        $this->assertSame(0, $this->counts_for($assign, $this->teacher, null, $later)['missing']);
        $this->assertSame(1, $this->counts_for($assign, $this->teacher, null, time() + 6 * DAYSECS)['missing']);

        // The teacher's list says so for this student and for nobody else.
        global $PAGE;
        $fresh = $this->load($assign->get_course_module()->id);
        $scope = local\scope::resolve($assign->get_context(), $this->course->id, local\scope::EVERYONE);
        $page = new output\submissions($fresh, new local\roster($fresh, $scope, time()), $scope, 'all', '', false);
        $rows = array_column($page->export_for_template($PAGE->get_renderer('core'))['rows'], 'extended', 'name');
        $this->assertSame([fullname($this->hanna) => output\work_presenter::moment($extension)], array_filter($rows));
        $this->assertGreaterThan(1, count($rows));
    }

    public function test_section_deadline(): void {
        $own = time() + 4 * DAYSECS;
        $assign = $this->set_homework(['sectiondates' => [$this->sections['B']->id => $own]]);
        $later = time() + 2 * DAYSECS;

        $this->assertTrue($this->state_of($this->hanna, $later)->isoverdue);
        $state = $this->state_of($this->abdi, $later);
        $this->assertSame([false, $own], [$state->isoverdue, $state->duedate]);
        $this->assertSame(1, $this->counts_for($assign, $this->teacher, local\scope::EVERYONE, $later)['missing']);
    }

    public function test_deadline_in_two_sections_follows_moodle(): void {
        global $DB;
        groups_add_member($this->sections['B'], $this->hanna);
        $dates = [$this->sections['A']->id => time() + 3 * DAYSECS, $this->sections['B']->id => time() + 6 * DAYSECS];
        $assign = $this->set_homework(['sectiondates' => $dates]);
        foreach ([[1, 2], [2, 1]] as [$first, $second]) {
            $DB->set_field('assign_overrides', 'sortorder', $first, ['groupid' => $this->sections['A']->id]);
            $DB->set_field('assign_overrides', 'sortorder', $second, ['groupid' => $this->sections['B']->id]);
            \cache::make('mod_assign', 'overrides')->purge();
            $this->setUser($this->hanna);
            $fresh = $this->load($assign->get_course_module()->id);
            $fresh->update_effective_access($this->hanna->id);
            $this->assertSame((int) $fresh->get_instance($this->hanna->id)->duedate, $this->state_of($this->hanna)->duedate);
        }
    }

    public function test_returned_work_keeps_both_attempts(): void {
        global $DB;
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->assertSame('', $this->grade($assign, $this->hanna, '8', ['addattempt' => true])->error);
        $this->assertSame(work_state::RETURNED, $this->state_of($this->hanna)->status);
        // The first deadline does not make the second attempt overdue.
        $this->assertFalse($this->state_of($this->hanna, time() + 2 * DAYSECS)->isoverdue);

        $this->assertSame([], $this->answer($assign, $this->hanna, true, 'Better answer'));
        $item = $this->work_of($this->hanna)->get_items()[0];
        $this->assertSame([work_state::SUBMITTED, null], [$item->state->status, $item->grade]);
        $this->assertSame(1, $this->counts_for($assign, $this->teacher)['tograde']);

        $this->grade($assign, $this->hanna, '19');
        $item = $this->work_of($this->hanna)->get_items()[0];
        $this->assertSame([work_state::GRADED, '19 / 20'], [$item->state->status, $item->grade]);

        $instance = ['assignment' => $assign->get_instance()->id, 'userid' => $this->hanna->id];
        $this->assertSame(2, $DB->count_records('assign_submission', $instance));
        $this->assertEqualsCanonicalizing([8, 19], array_map('intval', $DB->get_fieldset('assign_grades', 'grade', $instance)));
    }

    public function test_grades_stay_private(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '18');

        $this->assertNull($this->work_of($this->abdi)->get_items()[0]->grade);
        $this->assertFalse($assign->can_view_submission($this->hanna->id));
        $this->assertFalse(has_capability('moodle/grade:viewall', \core\context\course::instance($this->course->id)));
    }

    public function test_hidden_grade_is_not_shown(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '18');
        $assign->get_grade_item()->set_hidden(1);

        $item = $this->work_of($this->hanna)->get_items()[0];
        $this->assertSame([work_state::SUBMITTED, null], [$item->state->status, $item->grade]);
    }

    public function test_excused_student(): void {
        $assign = $this->set_homework();
        $grade = new \grade_grade(['itemid' => $assign->get_grade_item()->id, 'userid' => $this->hanna->id]);
        $grade->insert();
        $grade->set_excluded(true);
        $this->assertSame(work_state::EXCUSED, $this->state_of($this->hanna, time() + 2 * DAYSECS)->status);
        $this->assertSame(0, $this->counts_for($assign, $this->teacher, null, time() + 2 * DAYSECS)['missing']);
    }

    public function test_homework_for_one_section(): void {
        $assign = $this->set_homework(['classsections' => [$this->sections['A']->id]]);
        $this->assertCount(1, $this->work_of($this->hanna)->get_items());
        $this->assertCount(0, $this->work_of($this->abdi)->get_items());
        // Section B was never asked, so nobody there is counted.
        $this->assertSame(1, $this->counts_for($assign, $this->teacher, local\scope::EVERYONE)['all']);
    }

    public function test_counts_name_their_scope(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->abdi);

        $this->assertSame([0, 1], array_values(array_intersect_key(
            $this->counts_for($assign, $this->teacher),
            ['tograde' => 0, 'all' => 0],
        )));
        $this->assertSame(1, $this->counts_for($assign, $this->teacher, local\scope::EVERYONE)['tograde']);
        // The dashboard counts the same students as the list it leads to, and says which.
        $item = local\teacher_work::get_items(enrol_get_my_courses(), time())[0];
        $this->assertSame($this->counts_for($assign, $this->teacher), $item->counts);
        $this->assertSame('9A', $item->scope);
    }

    public function test_assistant_is_limited_to_own_sections(): void {
        $assign = $this->set_homework();
        $assistant = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $this->assertSame(0, $this->counts_for($assign, $assistant)['all'], 'Without a section there is nobody to grade');

        groups_add_member($this->sections['B'], $assistant);
        foreach ([null, local\scope::EVERYONE, (int) $this->sections['A']->id, local\scope::MINE] as $wanted) {
            $this->setUser($assistant);
            $scope = local\scope::resolve($assign->get_context(), $this->course->id, $wanted);
            $students = (new local\roster($assign, $scope, time()))->students;
            $this->assertSame([(int) $this->abdi->id], array_keys($students));
        }
    }

    public function test_going_through_the_class(): void {
        $assign = $this->set_homework();
        $name = ['lastname' => 'Worku', 'firstname' => 'Zed'];
        $third = $this->getDataGenerator()->create_and_enrol($this->course, 'student', $name);
        foreach ([$this->hanna, $this->abdi, $third] as $student) {
            $this->answer($assign, $student);
        }
        $this->setUser($this->teacher);
        $roster = fn() => new local\roster(
            $this->load($assign->get_course_module()->id),
            local\scope::resolve($assign->get_context(), $this->course->id, local\scope::EVERYONE),
            time(),
        );
        $order = array_keys($roster()->students);
        $this->assertSame($order[0], $roster()->next('tograde'));
        $this->assertSame($order[2], $roster()->next('tograde', $order[1]));
        // From the last one round to whoever was skipped.
        $this->assertSame($order[0], $roster()->next('tograde', $order[2]));
        $this->assertSame($order[1], $roster()->previous('tograde', $order[2]));
        $this->assertSame(0, $roster()->previous('tograde', $order[0]));

        foreach ($order as $userid) {
            $this->grade($assign, (object) ['id' => $userid], '10');
        }
        $this->assertSame(0, $roster()->next('tograde', $order[0]));
    }

    public function test_activity_that_is_still_being_added_is_left_out(): void {
        global $DB;
        $assign = $this->set_homework();
        $this->set_homework(['name' => 'Second']);
        $this->setUser($this->hanna);
        $this->assertTrue(local\course_activities::is_settled($this->course));
        // What another request sees between Moodle's cache update and the end of its transaction.
        $DB->delete_records('context', ['id' => $assign->get_context()->id]);
        \core\context_helper::reset_caches();

        $this->assertSame(['Second'], array_column($this->work_of($this->hanna)->get_items(), 'name'));
        $this->assertFalse(local\course_activities::is_settled($this->course));
        $this->assertNull(local\course_grades::read($this->course));
    }

    public function test_weighted_course_total(): void {
        global $CFG;
        require_once($CFG->dirroot . '/grade/querylib.php');

        $category = \grade_category::fetch_course_category($this->course->id);
        $category->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
        $category->update();

        $first = $this->set_homework(['grade' => 20]);
        $second = $this->set_homework(['name' => 'Second', 'grade' => 10]);
        foreach ([[$first, 1, '10'], [$second, 3, '9']] as [$assign, $weight, $points]) {
            $item = $assign->get_grade_item();
            $item->aggregationcoef = $weight;
            $item->update();
            $this->answer($assign, $this->hanna);
            $this->grade($assign, $this->hanna, $points);
        }
        // 50 % with weight 1 and 90 % with weight 3 give 80 %.
        $total = grade_get_course_grade($this->hanna->id, $this->course->id);
        $this->assertEqualsWithDelta(80, 100 * $total->grade / $total->item->grademax, 0.001);
    }
}
