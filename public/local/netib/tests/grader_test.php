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
 * Tests for grading.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\grader::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\rubric::class)]
final class grader_test extends tests\school_testcase {
    /**
     * Hanna's grade as the database has it.
     *
     * @param \assign $assign
     * @return \stdClass|null grade and comment.
     */
    private function stored(\assign $assign): ?\stdClass {
        $grader = new local\grader($this->load($assign->get_course_module()->id));
        $grade = $grader->get_grade($this->hanna->id);
        return $grade ? (object) [
            'grade' => (float) $grade->grade, 'comment' => $grader->get_comment($grade)->commenttext ?? null,
        ] : null;
    }

    /**
     * What may be typed as a grade out of 20.
     *
     * @return array[]
     */
    public static function typed_provider(): array {
        return [
            'whole' => ['17', 17.0], 'point' => ['7.5', 7.5], 'comma' => ['7,5', 7.5], 'zero' => ['0', 0.0],
            'spaces' => [' 20 ', 20.0],
            'above' => ['20.1', null], 'negative' => ['-1', null], 'word' => ['good', null], 'two numbers' => ['1 2', null],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('typed_provider')]
    public function test_typed_grades(string $typed, ?float $expected): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $result = $this->grade($assign, $this->hanna, $typed);
        $this->assertSame($expected === null, $result->error !== '');
        $this->assertSame($expected, $this->stored($assign)?->grade);
    }

    public function test_grade_reaches_the_gradebook_with_the_comment(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '12', ['comment' => "Check <b>\nquestion 2"]);
        $grade = grade_get_grades($this->course->id, 'mod', 'assign', $assign->get_instance()->id, $this->hanna->id)->items[0]
            ->grades[$this->hanna->id];
        $this->assertEquals(12, $grade->grade);
        $this->assertStringContainsString('Check &lt;b&gt;<br>question 2', $grade->feedback);
    }

    public function test_two_teachers(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->setUser($this->teacher);
        $token = (new local\grader($assign))->get_token($this->hanna->id);

        // A colleague grades while this page is open.
        $first = $this->teacher;
        $this->teacher = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->assertSame('', $this->grade($assign, $this->hanna, '15', ['comment' => 'From a colleague'])->error);
        $this->teacher = $first;

        $result = $this->grade($assign, $this->hanna, '9', ['token' => $token]);
        $this->assertTrue($result->isconflict);
        $this->assertEquals(['grade' => 15.0, 'comment' => '<p>From a colleague</p>'], (array) $this->stored($assign));
    }

    public function test_student_hands_in_again_while_the_page_is_open(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '5', ['addattempt' => true]);
        $token = (new local\grader($assign))->get_token($this->hanna->id);
        $this->answer($assign, $this->hanna, true, 'Second');
        $this->assertTrue($this->grade($assign, $this->hanna, '6', ['token' => $token])->isconflict);
    }

    public function test_repeated_request_grades_once(): void {
        global $DB;
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->setUser($this->teacher);
        $token = (new local\grader($assign))->get_token($this->hanna->id);
        foreach ([false, true] as $addattempt) {
            $sink = $this->redirectEvents();
            for ($i = 0; $i < 2; $i++) {
                $result = $this->grade($assign, $this->hanna, '14', ['token' => $token, 'addattempt' => $addattempt]);
                $this->assertSame(['', false], [$result->error, $result->isconflict]);
            }
            $graded = array_filter($sink->get_events(), static fn($event) => $event instanceof \mod_assign\event\submission_graded);
            $this->assertCount(1, $graded);
            $sink->close();
            $token = (new local\grader($assign))->get_token($this->hanna->id);
        }
        $this->assertSame(2, $DB->count_records('assign_submission', ['userid' => $this->hanna->id]), 'Returned once, not twice');
    }

    public function test_locked_and_overridden_grades(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '10');
        $grade = \grade_grade::fetch(['itemid' => $assign->get_grade_item()->id, 'userid' => $this->hanna->id]);
        $grade->set_overridden(true);
        $this->assertNotSame('', $this->grade($assign, $this->hanna, '11')->error);
        $grade->set_overridden(false);
        $grade->set_locked(1);
        $this->assertNotSame('', $this->grade($assign, $this->hanna, '11')->error);
        $this->assertSame(10.0, $this->stored($assign)->grade);
    }

    public function test_held_grades_until_release(): void {
        $assign = $this->set_homework(['holdgrades' => true]);
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '16', ['workflowstate' => ASSIGN_MARKING_WORKFLOW_STATE_READYFORRELEASE]);
        $item = $this->work_of($this->hanna)->get_items()[0];
        $this->assertSame([local\work_state::SUBMITTED, null], [$item->state->status, $item->grade]);

        $this->setUser($this->teacher);
        $grader = new local\grader($this->load($assign->get_course_module()->id));
        // Abdi has no grade, so there is nothing to release.
        $this->assertSame(1, $grader->release([$this->hanna->id, $this->abdi->id]));
        $this->assertSame(0, $grader->release([$this->hanna->id]));
        $this->assertSame('16 / 20', $this->work_of($this->hanna)->get_items()[0]->grade);
    }

    public function test_scale(): void {
        global $DB;
        $scale = $this->getDataGenerator()->create_scale(['scale' => 'Try again, Good, Excellent']);
        $assign = $this->set_homework();
        $DB->set_field('assign', 'grade', -$scale->id, ['id' => $assign->get_instance()->id]);
        $assign = $this->load($assign->get_course_module()->id);
        $instance = clone $assign->get_instance();
        $instance->cmidnumber = '';
        assign_grade_item_update($instance);
        $this->answer($assign, $this->hanna);
        $this->assertNotSame('', $this->grade($assign, $this->hanna, '4')->error);
        $this->assertSame('', $this->grade($assign, $this->hanna, '2')->error);
        $this->assertSame('Good', $this->work_of($this->hanna)->get_items()[0]->grade);
    }

    public function test_rubric(): void {
        $assign = $this->set_homework();
        $this->setUser($this->teacher);
        $controller = $this->getDataGenerator()->get_plugin_generator('gradingform_rubric')
            ->get_test_rubric($assign->get_context(), 'assign', 'submissions');
        $this->answer($assign, $this->hanna);
        $this->setUser($this->teacher);
        $definition = $controller->get_definition()->rubric_criteria;
        $best = array_map(static function (array $criterion): int {
            $levels = $criterion['levels'];
            uasort($levels, static fn($a, $b) => $b['score'] <=> $a['score']);
            return (int) array_key_first($levels);
        }, $definition);

        $incomplete = $this->grade($assign, $this->hanna, '', ['criteria' => array_slice($best, 0, 1, true)]);
        $this->assertSame(get_string('error_rubricincomplete', 'local_netib'), $incomplete->error);
        $remarks = [array_key_first($best) => 'Neat'];
        $this->assertSame('', $this->grade($assign, $this->hanna, '', ['criteria' => $best, 'remarks' => $remarks])->error);
        $this->assertSame(20.0, $this->stored($assign)->grade, 'The best level everywhere gives full points');

        $grader = new local\grader($this->load($assign->get_course_module()->id));
        $export = local\rubric::export($grader->controller, $grader->get_grade($this->hanna->id)->id, true);
        $this->assertSame(array_values($best), array_map(static fn($criterion) => $criterion['chosen']['id'], $export));
        $this->assertSame('Neat', $export[0]['remark']);
    }

    public function test_comments_can_be_reused(): void {
        $assign = $this->set_homework();
        foreach ([$this->hanna, $this->abdi] as $student) {
            $this->answer($assign, $student);
            $this->grade($assign, $student, '10', ['comment' => 'Show your working']);
        }
        $this->assertSame(['Show your working'], (new local\grader($assign))->get_reusable_comments());
        $this->setUser($this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher'));
        $this->assertSame([], (new local\grader($assign))->get_reusable_comments(), 'Comments of a colleague are not offered');
    }

    public function test_formatted_feedback_survives(): void {
        global $DB;
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '10');
        $DB->set_field('assignfeedback_comments', 'commenttext', '<p>See <strong>page 3</strong></p>', []);
        $this->assertSame('', $this->grade($assign, $this->hanna, '11', ['comment' => null])->error);
        $this->assertEquals(['grade' => 11.0, 'comment' => '<p>See <strong>page 3</strong></p>'], (array) $this->stored($assign));
    }

    public function test_only_graders_grade(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->teacher = $this->abdi;
        $this->expectException(\required_capability_exception::class);
        $this->grade($assign, $this->hanna, '20');
    }
}
