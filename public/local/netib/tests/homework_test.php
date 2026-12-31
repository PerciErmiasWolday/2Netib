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
 * Tests for setting and changing homework.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(local\homework::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\plain_text::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(privacy\provider::class)]
final class homework_test extends tests\school_testcase {
    /**
     * Everything Moodle stores about an assignment.
     *
     * @param \assign $assign
     * @return array[]
     */
    private function snapshot(\assign $assign): array {
        global $DB;
        $id = $assign->get_instance()->id;
        $rows = [
            'assign' => (array) $DB->get_record('assign', ['id' => $id]),
            'cm' => (array) $DB->get_record('course_modules', ['id' => $assign->get_course_module()->id]),
            'grade' => (array) $DB->get_record('grade_items', ['itemmodule' => 'assign', 'iteminstance' => $id]),
            'config' => $DB->get_records_sql_menu(
                "SELECT " . $DB->sql_concat('subtype', "'/'", 'plugin', "'/'", 'name') . ", value
                   FROM {assign_plugin_config} WHERE assignment = ? ORDER BY 1",
                [$id],
            ),
            'overrides' => array_map('get_object_vars', $DB->get_records('assign_overrides', ['assignid' => $id], 'id')),
        ];
        unset($rows['assign']['timemodified'], $rows['grade']['timemodified']);
        return $rows;
    }

    public function test_homework_is_a_complete_assignment(): void {
        global $DB;
        $assign = $this->set_homework();
        $instance = $assign->get_instance();

        $this->assertSame('Sets & Venn diagrams', $instance->name);
        $this->assertSame('<p>Question 1<br>Question 2</p>', $instance->intro);
        foreach (['onlinetext', 'file'] as $type) {
            $this->assertNotEmpty($assign->get_submission_plugin_by_type($type)->is_enabled());
        }
        $this->assertNotEmpty($assign->get_feedback_plugin_by_type('comments')->is_enabled());
        $this->assertEquals(20, $assign->get_grade_item()->grademax);
        $this->assertTrue($DB->record_exists('event', [
            'modulename' => 'assign', 'instance' => $instance->id, 'eventtype' => 'due', 'timestart' => $instance->duedate,
        ]));
        $this->assertEquals(1, $assign->get_course_module()->sectionnum);
        $this->assertNull($assign->get_course_module()->availability, 'Homework for every section needs no rule');
    }

    public function test_every_option_is_kept(): void {
        global $DB;
        $category = $this->getDataGenerator()->create_grade_category(['courseid' => $this->course->id, 'fullname' => 'Homework']);
        $form = $this->form([
            'classsections' => [(int) $this->sections['B']->id],
            'opens' => time() + HOURSECS,
            'closes' => time() + 9 * DAYSECS,
            'resubmit' => false,
            'holdgrades' => true,
            'gradecat' => (int) $category->id,
            'sectiondates' => [$this->sections['B']->id => time() + 3 * DAYSECS],
            'accepttext' => 0,
            'published' => false,
        ]);
        $assign = $this->set_homework((array) $form);
        $read = local\homework::read($assign->get_course_module());
        foreach (array_diff(array_keys((array) $form), ['sectiondates']) as $field) {
            $this->assertEquals($form->$field, $read->$field, $field);
        }
        $this->assertSame($form->sectiondates, $read->sectiondates);
        $this->assertTrue($read->iseditable && $read->isplain && !$read->hasownrules && !$read->isgradelocked);
        $this->assertCount(0, $this->work_of($this->abdi)->get_items(), 'Unpublished work is invisible to students');

        $this->setUser($this->teacher);
        local\homework::publish($assign->get_course_module(), true);
        $this->assertCount(1, $this->work_of($this->abdi)->get_items());
        $this->assertCount(0, $this->work_of($this->hanna)->get_items());
        $this->assertEquals($category->id, $DB->get_field('grade_items', 'categoryid', ['itemmodule' => 'assign']));
    }

    public function test_saving_without_changes_changes_nothing(): void {
        global $DB;
        // An assignment with settings that the short form knows nothing about.
        $DB->set_field('course', 'enablecompletion', 1, ['id' => $this->course->id]);
        rebuild_course_cache($this->course->id);
        $assign = $this->getDataGenerator()->get_plugin_generator('mod_assign')->create_instance([
            'course' => $this->course->id,
            'name' => 'From the full form',
            'intro' => '<p>With <strong>bold</strong> text</p>',
            'introformat' => FORMAT_HTML,
            'activity' => '<p>Do this</p>',
            'duedate' => time() + DAYSECS,
            'gradingduedate' => time() + 5 * DAYSECS,
            'timelimit' => 600,
            'grade' => 35,
            'gradepass' => 12,
            'blindmarking' => 1,
            'requiresubmissionstatement' => 1,
            'maxattempts' => 4,
            'attemptreopenmethod' => ASSIGN_ATTEMPT_REOPEN_METHOD_UNTILPASS,
            'markingworkflow' => 1,
            'markercount' => 1,
            'sendnotifications' => 1,
            'sendstudentnotifications' => 0,
            'completion' => COMPLETION_TRACKING_AUTOMATIC,
            'completionsubmit' => 1,
            'cmidnumber' => 'HW-7',
            'groupmode' => VISIBLEGROUPS,
            'assignsubmission_onlinetext_enabled' => 1,
            'assignsubmission_onlinetext_wordlimit' => 150,
            'assignsubmission_onlinetext_wordlimit_enabled' => 1,
            'assignsubmission_file_enabled' => 1,
            'assignsubmission_file_maxfiles' => 3,
            'assignsubmission_file_maxsizebytes' => 1048576,
            'assignsubmission_file_filetypes' => '.pdf,.jpg',
            'assignfeedback_comments_enabled' => 1,
            'assignfeedback_file_enabled' => 1,
        ]);
        $assign = $this->load($assign->cmid);
        $item = $assign->get_grade_item();
        $item->aggregationcoef2 = 0.4;
        $item->weightoverride = 1;
        $item->update();
        $this->set_homework(['name' => 'Another']);
        grade_regrade_final_grades($this->course->id);
        $this->assertEqualsWithDelta(0.4, $assign->get_grade_item()->aggregationcoef2, 0.0001);
        $before = $this->snapshot($assign);
        $cm = $assign->get_course_module();

        $form = local\homework::read($cm);
        $this->assertFalse($form->isplain, 'Bold text must not be edited as plain text');
        local\homework::update($cm, $form);
        $this->assertEquals($before, $this->snapshot($assign));

        // A change of the title and the points changes the title and the points.
        $form = local\homework::read($this->load($cm->id)->get_course_module());
        $form->name = 'New title';
        $form->grade = 40;
        local\homework::update($this->load($cm->id)->get_course_module(), $form);
        $after = $this->snapshot($assign);
        $this->assertSame(['name' => 'New title', 'grade' => '40'], array_map(
            static fn($value) => is_numeric($value) ? (string) (int) $value : $value,
            array_diff_assoc($after['assign'], $before['assign']),
        ));
        $this->assertEquals($before['cm'], $after['cm']);
        $this->assertEquals($before['config'], $after['config']);
        $this->assertSame(['itemname', 'grademax'], array_keys(array_diff_assoc($after['grade'], $before['grade'])));
    }

    public function test_changing_homework(): void {
        $assign = $this->set_homework();
        $cm = $assign->get_course_module();
        $form = local\homework::read($cm);
        $form->instructions = 'Only question 3';
        $form->classsections = [(int) $this->sections['B']->id];
        $form->acceptfiles = false;
        $form->topic = 0;
        $form->sectiondates = [$this->sections['B']->id => time() + 2 * DAYSECS];
        local\homework::update($cm, $form);

        $read = local\homework::read($this->load($cm->id)->get_course_module());
        foreach (['instructions', 'classsections', 'acceptfiles', 'accepttext', 'topic', 'sectiondates'] as $field) {
            $this->assertEquals($form->$field, $read->$field, $field);
        }
        // Taking the section's own date away again leaves no empty exception behind.
        $read->sectiondates = [$this->sections['B']->id => 0];
        local\homework::update($this->load($cm->id)->get_course_module(), $read);
        $this->assertSame([], $this->snapshot($assign)['overrides']);
    }

    public function test_points_are_fixed_once_somebody_is_graded(): void {
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $this->grade($assign, $this->hanna, '15');
        $cm = $this->load($assign->get_course_module()->id)->get_course_module();
        $form = local\homework::read($cm);
        $this->assertTrue($form->isgradelocked);
        $form->grade = 10;
        local\homework::update($cm, $form);
        $this->assertSame('15 / 20', $this->work_of($this->hanna)->get_items()[0]->grade);
    }

    public function test_access_rules_of_the_full_form_are_kept(): void {
        global $DB;
        $assign = $this->set_homework();
        $cm = $assign->get_course_module();
        $rule = json_encode(\core_availability\tree::get_root_json([\availability_date\condition::get_json('>=', 86400)]));
        $DB->set_field('course_modules', 'availability', $rule, ['id' => $cm->id]);
        rebuild_course_cache($this->course->id, true);

        $cm = $this->load($cm->id)->get_course_module();
        $form = local\homework::read($cm);
        $this->assertTrue($form->hasownrules);
        $form->classsections = [(int) $this->sections['A']->id];
        local\homework::update($cm, $form);
        $this->assertJsonStringEqualsJsonString($rule, $DB->get_field('course_modules', 'availability', ['id' => $cm->id]));
    }

    public function test_copy_is_unpublished_and_empty(): void {
        global $DB;
        $assign = $this->set_homework(['classsections' => [(int) $this->sections['A']->id]]);
        $this->answer($assign, $this->hanna);
        $this->setUser($this->teacher);
        $copy = $this->load(local\homework::duplicate($assign->get_course_module()));

        $this->assertEquals(0, $copy->get_course_module()->visible);
        $this->assertEquals($assign->get_instance()->duedate, $copy->get_instance()->duedate);
        $this->assertSame(0, $DB->count_records('assign_submission', ['assignment' => $copy->get_instance()->id]));
        $this->assertSame([(int) $this->sections['A']->id], local\homework::read($copy->get_course_module())->classsections);
    }

    public function test_usual_choices_are_remembered(): void {
        $this->setUser($this->teacher);
        $first = local\homework::get_defaults($this->course, time());
        $this->assertSame([(int) $this->sections['A']->id], array_map('intval', $first->classsections), 'Own section first');

        $form = $this->form(['grade' => 12, 'accepttext' => 0, 'duedate' => usergetmidnight(time()) + DAYSECS + 8 * HOURSECS]);
        local\homework::remember($this->course, $form);
        $next = local\homework::get_defaults($this->course, time());
        $this->assertSame([12, false, 1], [$next->grade, $next->accepttext, $next->topic]);
        $this->assertSame('08:00', userdate($next->duedate, '%H:%M', 99, false, false));

        // The preference is this plugin's only personal data, and is exported.
        privacy\provider::export_user_preferences($this->teacher->id);
        $exported = \core_privacy\local\request\writer::with_context(\core\context\system::instance());
        $this->assertCount(1, (array) $exported->get_user_preferences('local_netib'));
    }

    /**
     * Bad form input.
     *
     * @return array[]
     */
    public static function invalid_input_provider(): array {
        $day = DAYSECS;
        return [
            'blank title' => [['name' => '   '], 'name'],
            'long title' => [['name' => str_repeat('x', 256)], 'name'],
            'no deadline' => [['duedate' => 0], 'duedate'],
            'past deadline' => [['duedate' => 1], 'duedate'],
            'no points' => [['grade' => 0], 'grade'],
            'negative points' => [['grade' => -5], 'grade'],
            'too many points' => [['grade' => 101], 'grade'],
            'no way to hand in' => [['acceptfiles' => 0, 'accepttext' => 0], 'accept'],
            'no section' => [['sectionsoffered' => true, 'classsections' => []], 'classsections'],
            'opens after it is due' => [['opens' => time() + 2 * $day], 'opens'],
            'closes before it is due' => [['closes' => time() + 60], 'closes'],
            'section due after closing' => [
                ['closes' => time() + 2 * $day, 'sectiondates' => [1 => time() + 3 * $day]], 'sectiondates',
            ],
        ];
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('invalid_input_provider')]
    public function test_invalid_input(array $changes, string $field): void {
        $this->assertSame([], local\homework::validate($this->form(), time()));
        $this->assertSame([$field], array_keys(local\homework::validate($this->form($changes), time())));
    }

    public function test_old_deadline_may_stay(): void {
        $form = $this->form(['duedate' => 1000]);
        $this->assertSame([], local\homework::validate($form, time(), (object) ['duedate' => 1000]));
    }

    public function test_only_teachers_of_the_course(): void {
        $assign = $this->set_homework();
        $generator = $this->getDataGenerator();
        $people = [
            $this->hanna,
            $generator->create_and_enrol($generator->create_course(), 'editingteacher'),
            $generator->create_and_enrol($this->course, 'teacher'),
        ];
        $calls = [
            fn() => local\homework::create($this->course, $this->form()),
            fn() => local\homework::update($assign->get_course_module(), $this->form()),
            fn() => local\homework::duplicate($assign->get_course_module()),
            fn() => local\homework::publish($assign->get_course_module(), false),
        ];
        foreach ($people as $user) {
            $this->setUser($user);
            $this->assertFalse(local\homework::can_create($this->course));
            foreach ($calls as $index => $call) {
                try {
                    $call();
                    $this->fail("Call $index must be refused");
                } catch (\required_capability_exception $exception) {
                    $this->assertSame('nopermissions', $exception->errorcode);
                }
            }
        }
    }

    public function test_plain_text(): void {
        $text = "First <b> & second\nline\n\nNew paragraph";
        $html = local\plain_text::to_html($text);
        $this->assertSame('<p>First &lt;b&gt; &amp; second<br>line</p><p>New paragraph</p>', $html);
        $this->assertTrue(local\plain_text::is_plain($html));
        $this->assertSame($text, local\plain_text::from_html($html));
        $this->assertFalse(local\plain_text::is_plain('<p>With a <a href="#">link</a></p>'));
    }
}
