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

use local_netib\local\course_grades;
use local_netib\local\whatif;

/**
 * Tests for the student's grades and for the what-if calculator.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(course_grades::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(whatif::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\visible_grades::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\grades::class)]
final class grades_test extends tests\school_testcase {
    /** @var \grade_item[] Manual grade items by name. */
    private array $items = [];

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        // Moodle's report remembers what is hidden from the last student it was made for, and tests reuse the same user ids.
        $this->setUser($this->abdi);
        course_grades::read($this->course);
        \cache_helper::purge_by_definition('core', 'gradesetting');
    }

    /**
     * Adds something to the gradebook.
     *
     * @param string $name
     * @param float $max
     * @param array $settings
     * @return \grade_item
     */
    private function add_item(string $name, float $max, array $settings = []): \grade_item {
        $record = $this->getDataGenerator()->create_grade_item($settings + [
            'courseid' => $this->course->id, 'itemname' => $name, 'itemtype' => 'manual', 'grademax' => $max,
        ]);
        return $this->items[$name] = \grade_item::fetch(['id' => $record->id]);
    }

    /**
     * Gives Hanna a grade in Moodle's gradebook and lets Moodle calculate.
     *
     * @param string $name
     * @param float $grade
     */
    private function give(string $name, float $grade): void {
        \grade_item::fetch(['id' => $this->items[$name]->id])->update_final_grade($this->hanna->id, $grade, 'gradebook');
        grade_regrade_final_grades($this->course->id);
    }

    /**
     * Hanna's report.
     *
     * @return course_grades
     */
    private function read(): course_grades {
        $this->setUser($this->hanna);
        return course_grades::read($this->course);
    }

    /**
     * Hanna's page.
     *
     * @param array $guesses By item name.
     * @param bool $iswhatif
     * @return array
     */
    private function page(array $guesses = [], bool $iswhatif = false): array {
        global $PAGE;
        $this->setUser($this->hanna);
        $byid = [];
        foreach ($guesses as $name => $guess) {
            $byid[$this->items[$name]->id] = $guess;
        }
        return (new output\grades(time(), get_course($this->course->id), $iswhatif, $byid))
            ->export_for_template($PAGE->get_renderer('core'));
    }

    /**
     * Every way of adding up, with the settings that change it.
     *
     * @return array[]
     */
    public static function method_provider(): array {
        global $CFG;
        require_once($CFG->libdir . '/grade/constants.php');
        $methods = [
            'natural' => GRADE_AGGREGATE_SUM, 'mean' => GRADE_AGGREGATE_MEAN, 'weighted' => GRADE_AGGREGATE_WEIGHTED_MEAN,
            'simple weighted' => GRADE_AGGREGATE_WEIGHTED_MEAN2, 'extra credit mean' => GRADE_AGGREGATE_EXTRACREDIT_MEAN,
            'median' => GRADE_AGGREGATE_MEDIAN, 'lowest' => GRADE_AGGREGATE_MIN, 'highest' => GRADE_AGGREGATE_MAX,
            'mode' => GRADE_AGGREGATE_MODE,
        ];
        $limits = ['none' => [], 'drop lowest' => ['droplow' => 1], 'keep highest' => ['keephigh' => 2]];
        $cases = [];
        foreach ($methods as $name => $method) {
            foreach ([1, 0] as $onlygraded) {
                foreach ($limits as $label => $limit) {
                    $cases["$name, " . ($onlygraded ? 'graded only' : 'all') . ", $label"]
                        = [['aggregation' => $method, 'aggregateonlygraded' => $onlygraded] + $limit];
                }
            }
        }
        return $cases;
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('method_provider')]
    public function test_whatif_agrees_with_moodle(array $settings): void {
        $category = \grade_category::fetch(['id' => $this->getDataGenerator()->create_grade_category(
            ['courseid' => $this->course->id, 'fullname' => 'Homework'],
        )->id]);
        \grade_object::set_properties($category, $settings);
        $category->update();
        $root = \grade_category::fetch_course_category($this->course->id);
        \grade_object::set_properties($root, ['aggregation' => $settings['aggregation'],
            'aggregateonlygraded' => $settings['aggregateonlygraded']]);
        $root->update();

        $usesweights = $settings['aggregation'] == GRADE_AGGREGATE_WEIGHTED_MEAN;
        foreach (['First' => 20, 'Second' => 20, 'Third' => 20, 'Fourth' => 20] as $name => $max) {
            $this->add_item($name, $max, ['categoryid' => $category->id]
                + ($usesweights ? ['aggregationcoef' => strlen($name)] : []));
        }
        $this->add_item('Exam', 60, $usesweights ? ['aggregationcoef' => 3] : []);
        // Extra credit where the method knows it.
        $extra = $root->is_extracredit_used() ? ['aggregationcoef' => 1] : ($usesweights ? ['aggregationcoef' => 1] : []);
        $this->add_item('Bonus', 5, $extra);
        $this->give('First', 13);
        $this->give('Second', 7.5);

        $whatif = new whatif($this->course->id, $this->hanna->id);
        $official = $this->read()->total;
        $this->assertTrue($whatif->is_available($official), 'The total of the real grades must match Moodle');

        // Guess, then let the teacher really give those grades.
        $guesses = ['Third' => 18, 'Second' => 11, 'Exam' => 41, 'Bonus' => 4];
        $changes = [];
        foreach ($guesses as $name => $grade) {
            $changes[$this->items[$name]->id] = (float) $grade;
        }
        $guess = $whatif->calculate($changes);
        $this->assertEquals($official, $this->read()->total, 'Guessing must not change the official total');

        $this->setUser($this->teacher);
        foreach ($guesses as $name => $grade) {
            $this->give($name, $grade);
        }
        $real = $this->read()->total;
        $this->assertEqualsWithDelta($real->value, $guess->value, 0.0001);
        $this->assertEqualsWithDelta($real->max, $guess->max, 0.0001);
    }

    /**
     * Whatever a hidden grade is, and whether there is one at all, the student's page stays the same.
     *
     * @param array $settings
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('method_provider')]
    public function test_hidden_grade_cannot_be_inferred(array $settings): void {
        // As in every 2Netib school: totals are shown, without what is hidden.
        set_config('grade_report_user_showtotalsifcontainhidden', 1);
        $category = \grade_category::fetch(['id' => $this->getDataGenerator()->create_grade_category(
            ['courseid' => $this->course->id, 'fullname' => 'Homework'],
        )->id]);
        \grade_object::set_properties($category, $settings);
        $category->update();
        $root = \grade_category::fetch_course_category($this->course->id);
        \grade_object::set_properties($root, ['aggregation' => $settings['aggregation'],
            'aggregateonlygraded' => $settings['aggregateonlygraded']]);
        $root->update();
        $weight = $settings['aggregation'] == GRADE_AGGREGATE_WEIGHTED_MEAN ? ['aggregationcoef' => 2] : [];
        foreach (['First', 'Second', 'Third', 'Secret'] as $name) {
            $this->add_item($name, 20, ['categoryid' => $category->id] + $weight);
        }
        $this->add_item('Exam', 60, $weight);
        $this->give('First', 13);
        $this->give('Second', 7.5);
        $this->give('Exam', 40);
        $this->items['Secret']->set_hidden(1);

        $look = function (): array {
            \cache_helper::purge_by_definition('core', 'gradesetting');
            return ['page' => $this->page(), 'calculator' => $this->page(['Third' => '9'], true)];
        };
        $before = $look();
        // Otherwise this would compare pages that show nothing.
        $this->assertNotNull($before['page']['total']);
        $this->assertNotNull($before['calculator']['estimate']);
        foreach ([1, 19] as $secret) {
            $this->give('Secret', $secret);
            $this->assertEquals($before, $look(), "With a hidden grade of $secret");
        }
    }

    public function test_total_and_percentage(): void {
        $this->add_item('Test', 40);
        $this->add_item('Exam', 100);
        $this->add_item('Later', 50);
        $this->give('Test', 36);
        $this->give('Exam', 80);
        set_config('grade_report_user_showlettergrade', 1);

        $page = $this->page();
        $this->assertSame(['text' => '116 / 140', 'percentage' => '82.9%', 'letter' => 'B-'], $page['total']);
        $this->assertSame(['36 / 40', '80 / 100', null], array_map(
            static fn($item) => $item['result']['text'] ?? null,
            $page['groups'][0]['items'],
        ));
        $this->assertTrue($page['canwhatif']);
    }

    public function test_states_are_told_apart(): void {
        global $DB;
        set_config('grade_report_user_showtotalsifcontainhidden', 1);
        $zero = $this->set_homework(['name' => 'Zero']);
        $waiting = $this->set_homework(['name' => 'Waiting']);
        $held = $this->set_homework(['name' => 'Held', 'holdgrades' => true]);
        $missing = $this->set_homework(['name' => 'Missing']);
        $excused = $this->set_homework(['name' => 'Excused']);
        $this->set_homework(['name' => 'Open']);
        $hidden = $this->set_homework(['name' => 'Hidden']);
        foreach ([$zero, $waiting, $held, $hidden] as $assign) {
            $this->answer($assign, $this->hanna);
        }
        $this->grade($zero, $this->hanna, '0');
        $this->grade($held, $this->hanna, '20', ['workflowstate' => ASSIGN_MARKING_WORKFLOW_STATE_READYFORRELEASE]);
        $this->grade($hidden, $this->hanna, '3', ['comment' => 'Secret']);
        $hidden->get_grade_item()->set_hidden(1);
        $DB->update_record('assign', (object) [
            'id' => $missing->get_instance()->id, 'duedate' => time() - DAYSECS, 'cutoffdate' => time() - HOURSECS,
        ]);
        $grade = new \grade_grade(['itemid' => $excused->get_grade_item()->id, 'userid' => $this->hanna->id]);
        // Moodle may have made an empty one while calculating.
        if (!$grade->id) {
            $grade->insert();
        }
        $grade->set_excluded(true);

        $page = $this->page();
        $labels = [];
        foreach ($page['groups'] as $group) {
            $labels += array_column(array_map(
                static fn($item) => [
                    'name' => $item['name'], 'label' => $item['status']['label'] . '|' . ($item['result']['text'] ?? ''),
                ],
                $group['items'],
            ), 'label', 'name');
        }
        ksort($labels);
        $unreleased = 'Submitted, grade not released yet|';
        $this->assertSame([
            'Excused' => 'Excused|',
            'Held' => $unreleased,
            'Hidden' => $unreleased,
            'Missing' => 'Closed, not submitted|',
            'Open' => 'To do|',
            'Waiting' => $unreleased,
            'Zero' => 'Graded|0 / 20',
        ], $labels);
        // Nothing on the page gives a hidden grade away. The calculator works without it.
        $this->assertStringNotContainsString('Secret', json_encode($page));
        $this->assertSame('0 / 20', $page['total']['text']);
        $this->assertTrue($page['canwhatif']);
    }

    public function test_calculator_is_only_offered_when_it_is_right(): void {
        global $DB;
        $test = $this->add_item('Test', 40);
        $this->add_item('Exam', 100);
        $this->give('Test', 30);
        $isoffered = fn() => (new whatif($this->course->id, $this->hanna->id))->is_available($this->read()->total);
        $this->assertTrue($isoffered());
        $this->assertFalse((new whatif($this->course->id, $this->hanna->id))->is_available(null));

        // The teacher overrides the total.
        $total = \grade_item::fetch_course_item($this->course->id);
        $total->update_final_grade($this->hanna->id, 99, 'gradebook');
        $this->assertFalse($isoffered());
        \grade_grade::fetch(['itemid' => $total->id, 'userid' => $this->hanna->id])->set_overridden(false);
        $total->force_regrading();
        grade_regrade_final_grades($this->course->id);
        $this->assertTrue($isoffered());

        // The total itself is hidden from this student.
        $hide = fn(int $hidden) => \grade_grade::fetch(['itemid' => $total->id, 'userid' => $this->hanna->id])->set_hidden($hidden);
        $hide(1);
        $this->assertFalse($isoffered());
        $hide(0);

        // The total is a formula.
        $DB->set_field('grade_items', 'calculation', "=##gi{$test->id}##", ['id' => $total->id]);
        $this->assertFalse($isoffered());
    }

    public function test_unpublished_homework_does_not_take_the_total_away(): void {
        $this->add_item('Test', 40);
        $this->give('Test', 30);
        $this->set_homework(['name' => 'Being prepared', 'published' => false]);
        // Moodle hides the grade of work that is taken back or copied, and only then.
        local\homework::publish($this->set_homework(['name' => 'Being prepared again'])->get_course_module(), false);

        // Moodle's own default hides the total. The page must then not claim that there are no grades.
        set_config('grade_report_user_showtotalsifcontainhidden', 0);
        $page = $this->page();
        $this->assertSame([null, true], [$page['total'], $page['iswithheld']]);

        setup::run();
        $page = $this->page();
        $this->assertSame(['30 / 40', false, true], [$page['total']['text'], $page['iswithheld'], $page['canwhatif']]);
        $this->assertStringNotContainsString('Being prepared', json_encode($page));
    }

    public function test_guesses_are_checked(): void {
        $this->add_item('Test', 40);
        $this->add_item('Exam', 60);
        $this->give('Test', 30);

        $page = $this->page(['Exam' => '45'], true);
        $this->assertSame(['text' => '75 / 100', 'percentage' => '75%'], $page['estimate']);
        $this->assertSame('30 / 40', $page['total']['text']);
        foreach (['61', '-1', 'abc'] as $guess) {
            $page = $this->page(['Exam' => $guess], true);
            $this->assertNull($page['estimate']);
            $this->assertTrue($page['haserrors']);
        }
        $this->assertNull($this->page(['Exam' => ''], true)['estimate']);
    }

    public function test_overview_and_course_home_agree_with_the_assignments_page(): void {
        global $DB, $PAGE;
        $first = $this->set_homework();
        $late = $this->set_homework(['name' => 'Late']);
        $DB->set_field('assign', 'duedate', time() - HOURSECS, ['id' => $late->get_instance()->id]);
        $this->answer($first, $this->hanna);
        $this->grade($first, $this->hanna, '15', ['comment' => 'Well explained']);

        $this->setUser($this->hanna);
        $renderer = $PAGE->get_renderer('core');
        $row = (new output\grades(time()))->export_for_template($renderer)['learning'][0];
        $this->assertSame(['name' => 'Sets & Venn diagrams', 'text' => 'Well explained'], $row['feedback']);
        $this->assertSame('15 / 20', $row['total']['text']);
        $home = (new output\course_home($this->course, time()))->export_for_template($renderer);
        $counts = (new local\student_work(enrol_get_my_courses(), time()))->counts();
        $this->assertSame([1, 1], [$counts['todo'], $counts['overdue']]);
        $this->assertSame([1, 'Late'], [$home['todocount'], $home['todo'][0]['name']]);
        $this->assertSame(['Sets & Venn diagrams'], array_column($home['feedback']['rows'], 'name'));
        $this->assertEqualsCanonicalizing(['1 to do', '1 overdue'], array_column($row['missing'], 'label'));

        $this->setUser($this->teacher);
        $home = (new output\course_home($this->course, time()))->export_for_template($renderer);
        $this->assertSame([true, true, false], [$home['isstaff'], $home['cangrade'], $home['haswaiting']]);
        $this->assertContains('Set homework', array_column($home['tools'], 'label'));
        $overview = (new output\grades(time()))->export_for_template($renderer);
        $this->assertSame([false, true], [$overview['haslearning'], $overview['hasteaching']]);
    }

    public function test_school_that_does_not_show_grades(): void {
        global $DB, $PAGE;
        $DB->set_field('course', 'showgrades', 0, ['id' => $this->course->id]);
        get_fast_modinfo(0, 0, true);
        $this->setUser($this->hanna);
        $this->assertFalse(course_grades::can_view($this->course));
        $row = (new output\grades(time()))->export_for_template($PAGE->get_renderer('core'))['learning'][0];
        $this->assertFalse($row['isvisible']);
        $this->assertArrayNotHasKey('total', $row);
    }

    public function test_quiz_states(): void {
        $generator = $this->getDataGenerator()->get_plugin_generator('mod_quiz');
        $quizzes = ['Later' => ['timeopen' => time() + DAYSECS], 'Open' => [], 'Missed' => ['timeclose' => time() - DAYSECS]];
        foreach ($quizzes as $name => $dates) {
            $generator->create_instance($dates + ['course' => $this->course->id, 'name' => $name, 'grade' => 10]);
        }
        $items = array_column($this->page()['groups'][0]['items'], 'status', 'name');
        $this->assertSame(
            ['Later' => 'Not open yet', 'Open' => 'Not taken yet', 'Missed' => 'Closed, not taken'],
            array_column($items, 'label') ? array_map(static fn($status) => $status['label'], $items) : [],
        );
    }
}
