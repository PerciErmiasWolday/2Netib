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

use local_netib\local\announcements;
use local_netib\local\arrange;
use local_netib\local\contact;
use local_netib\local\links;
use local_netib\local\material;
use local_netib\local\outline;
use local_netib\local\own_pages;
use local_netib\local\scope;

/**
 * Tests for the pages of a course: lessons, materials, announcements, messages and progress.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(outline::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(material::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(arrange::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(announcements::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(contact::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(own_pages::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(links::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\my_courses::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\class_progress::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(local\quiz_work::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\course_menu::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(output\course_home::class)]
final class course_test extends tests\school_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->course = $this->getDataGenerator()->create_course([
            'groupmode' => SEPARATEGROUPS, 'enablecompletion' => 1, 'numsections' => 3,
        ]);
        foreach (['teacher' => 'editingteacher', 'hanna' => 'student', 'abdi' => 'student'] as $who => $role) {
            $this->getDataGenerator()->enrol_user($this->$who->id, $this->course->id, $role);
        }
        foreach (['A' => [$this->hanna, $this->teacher], 'B' => [$this->abdi]] as $name => $people) {
            $this->sections[$name] = $this->getDataGenerator()->create_group(['courseid' => $this->course->id, 'name' => "9$name"]);
            foreach ($people as $person) {
                groups_add_member($this->sections[$name], $person);
            }
        }
        set_config('theme', 'netib');
        set_config('enablecompletion', 1);
        set_config('enableavailability', 1);
    }

    /**
     * Adds a text lesson as the teacher.
     *
     * @param string $name
     * @param int $unit
     * @param array $changes
     * @return int Course module id.
     */
    private function add_lesson(string $name, int $unit = 1, array $changes = []): int {
        $this->setUser($this->teacher);
        $data = material::get_defaults($this->course, 'text', $unit);
        foreach (['name' => $name, 'text' => "First.\n\nSecond <b>.", ...$changes] as $key => $value) {
            $data->$key = $value;
        }
        $this->assertSame([], material::validate($data, 0));
        return material::create($this->course, $data);
    }

    /**
     * Makes an activity wait for something.
     *
     * @param int $cmid
     * @param array $condition
     * @param bool $isshown Whether students see it with its condition.
     */
    private function restrict(int $cmid, array $condition, bool $isshown = true): void {
        global $DB;
        $DB->set_field('course_modules', 'availability', json_encode(['op' => '&', 'c' => [$condition],
            'showc' => [$isshown]]), ['id' => $cmid]);
        rebuild_course_cache($this->course->id, true);
    }

    /**
     * Names in the outline of somebody.
     *
     * @param \stdClass $user
     * @return string[]
     */
    private function names(\stdClass $user): array {
        $this->setUser($user);
        $names = [];
        foreach ((new outline($this->course))->get_units() as $unit) {
            array_push($names, ...array_column($unit->items, 'name'));
        }
        return array_values(array_diff($names, ['Announcements']));
    }

    public function test_lessons_hold_what_moodle_lets_the_reader_see(): void {
        global $CFG;
        $this->add_lesson('Open');
        $this->add_lesson('Hidden', 1, ['published' => false]);
        $forb = $this->add_lesson('For 9B');
        $this->restrict($forb, ['type' => 'group', 'id' => (int) $this->sections['B']->id], false);
        $later = $this->add_lesson('Later', 2);
        $this->restrict($later, ['type' => 'date', 'd' => '>=', 't' => time() + DAYSECS]);

        $this->assertSame(['Open', 'Later'], $this->names($this->hanna));
        $this->assertSame(['Open', 'For 9B', 'Later'], $this->names($this->abdi));
        $this->assertSame(['Open', 'Hidden', 'For 9B', 'Later'], $this->names($this->teacher));

        // A locked lesson says why, and leads nowhere.
        $this->setUser($this->hanna);
        $item = (new outline($this->course))->get_units()[2]->items[0];
        $this->assertNull($item->url);
        $this->assertStringContainsString('Available from', strip_tags($item->lock));
        $this->assertSame(['Open'], array_column((new outline($this->course))->get_sequence(), 'name'));

        // A unit that is hidden is gone with everything in it.
        course_update_section($this->course, get_fast_modinfo($this->course)->get_section_info(1), ['visible' => 0]);
        $this->assertSame(['Later'], $this->names($this->hanna));
    }

    public function test_progress_follows_moodles_completion_only(): void {
        global $DB;
        $first = $this->add_lesson('First');
        $second = $this->add_lesson('Second', 1, ['tracking' => 'marked']);
        $third = $this->add_lesson('Third', 2, ['tracking' => 'none']);

        $this->setUser($this->hanna);
        $outline = new outline($this->course);
        $this->assertEquals((object) ['done' => 0, 'all' => 2], $outline->get_progress());
        $this->assertSame($first, $outline->get_continuation()->cmid);
        $neighbours = $outline->get_neighbours($first);
        $this->assertSame([null, $second], [$neighbours['previous'], $neighbours['next']->cmid]);

        // To read the first one is what its teacher asks for. The second counts only when the student says so.
        foreach ([$first, $second] as $cmid) {
            [$course, $cm] = get_course_and_cm_from_cmid($cmid);
            (new output\lesson($course, $cm, time()))->record_view();
        }
        $outline = new outline($this->course);
        $this->assertEquals((object) ['done' => 1, 'all' => 2], $outline->get_progress());
        $this->assertFalse(outline::is_done($outline->get_units()[1]));
        $this->assertSame([true, false, null], array_column($outline->get_sequence(), 'done'));

        (new \completion_info($this->course))->update_state(get_fast_modinfo($this->course)->get_cm($second), COMPLETION_COMPLETE);
        $outline = new outline($this->course);
        $this->assertTrue(outline::is_done($outline->get_units()[1]));
        // What was opened last goes on with what follows it.
        $DB->delete_records('block_recentlyaccesseditems');
        $DB->insert_record('block_recentlyaccesseditems', (object) [
            'userid' => $this->hanna->id, 'courseid' => $this->course->id, 'cmid' => $second, 'timeaccess' => time(),
        ]);
        $this->assertSame($third, (new outline($this->course))->get_continuation()->cmid);

        // The teacher's list counts the same.
        $this->setUser($this->teacher);
        $scope = scope::resolve(\core\context\course::instance($this->course->id), $this->course->id);
        $progress = new local\class_progress($this->course, $scope, time());
        $this->assertSame([2, [(int) $this->hanna->id], 2], [
            $progress->lessons, array_keys($progress->get_students()), $progress->get_students()[$this->hanna->id]->lessons,
        ]);
    }

    public function test_no_unit_appears_by_itself(): void {
        $this->set_homework(['topic' => 3]);
        // What the teacher chose last is offered again, but not when that unit is gone.
        $defaults = fn() => local\homework::get_defaults(get_course($this->course->id), time())->topic;
        local\homework::remember($this->course, local\homework::read(
            array_values(get_fast_modinfo($this->course)->get_instances_of('assign'))[0],
        ));
        $this->assertSame(3, $defaults());
        course_delete_section($this->course->id, 3, true);
        $this->assertSame(0, $defaults());
        $this->set_homework(['topic' => 3]);
        $this->assertCount(3, get_fast_modinfo($this->course->id)->get_section_info_all());

        // Students do not see units with nothing in them, their teacher does.
        $numbers = function (\stdClass $user): array {
            $this->setUser($user);
            return array_values(array_filter(array_keys((new outline(get_course($this->course->id)))->get_units())));
        };
        $this->assertSame([], $numbers($this->hanna));
        $this->assertSame([1, 2], $numbers($this->teacher));

        $data = material::get_defaults($this->course, 'text', 9);
        $data->name = 'Nowhere';
        $data->text = 'x';
        $this->expectException(\moodle_exception::class);
        material::create($this->course, $data);
    }

    public function test_marked_unit_is_the_current_one(): void {
        $this->add_lesson('One');
        $this->add_lesson('Two', 2);
        $this->setUser($this->hanna);
        $this->assertSame(1, (new outline($this->course))->get_current()->number);
        \core_courseformat\formatactions::section($this->course)
            ->set_marker(get_fast_modinfo($this->course)->get_section_info(2), true);
        $this->course = get_course($this->course->id);
        $this->assertSame(2, (new outline($this->course))->get_current()->number);
        $this->assertSame('Two', (new outline($this->course))->get_continuation()->name);
    }

    public function test_text_lesson_is_written_changed_and_moved(): void {
        global $DB;
        $cmid = $this->add_lesson('Sets');
        $cm = get_fast_modinfo($this->course)->get_cm($cmid);
        $content = $DB->get_field('page', 'content', ['id' => $cm->instance]);
        $this->assertStringContainsString('Second &lt;b&gt;.', $content);

        $data = material::read($cm);
        $this->assertSame(["First.\n\nSecond <b>.", 'opened', true], [$data->text, $data->tracking, $data->iseditable]);
        $data->name = 'Sets again';
        $data->text = 'Changed';
        $data->unit = 2;
        $data->published = false;
        material::update($cm, $data);
        $cm = get_fast_modinfo($this->course)->get_cm($cmid);
        $this->assertSame(['Sets again', 2, 0], [$cm->name, (int) $cm->sectionnum, (int) $cm->visible]);
        $this->assertStringContainsString('Changed', $DB->get_field('page', 'content', ['id' => $cm->instance]));

        // Formatting made in the full editor survives a change of the title.
        $DB->set_field('page', 'content', '<table><tr><td>1</td></tr></table>', ['id' => $cm->instance]);
        $data = material::read($cm);
        $this->assertFalse($data->isplain);
        $data->text = 'Lost?';
        $data->name = 'Third name';
        material::update($cm, $data);
        $this->assertSame('<table><tr><td>1</td></tr></table>', $DB->get_field('page', 'content', ['id' => $cm->instance]));
    }

    public function test_materials_need_something_to_show(): void {
        $this->setUser($this->teacher);
        $check = function (string $type, array $values, int $files = 0): array {
            $data = material::get_defaults($this->course, $type, 1);
            foreach ($values as $key => $value) {
                $data->$key = $value;
            }
            return array_keys(material::validate($data, $files));
        };
        $this->assertSame(['name', 'text'], $check('text', []));
        $this->assertSame(['files'], $check('file', ['name' => 'Worksheet']));
        $this->assertSame([], $check('file', ['name' => 'Worksheet'], 1));
        $this->assertSame([], $check('link', ['name' => 'Site', 'address' => 'https://example.org/a']));
        foreach (['', 'example.org', 'javascript://example.org/%0aalert(1)', 'ftp://example.org'] as $address) {
            $this->assertSame(['address'], $check('link', ['name' => 'Site', 'address' => $address]), $address);
        }
        $this->setUser($this->hanna);
        $this->expectException(\required_capability_exception::class);
        material::create($this->course, material::get_defaults($this->course, 'text', 1));
    }

    public function test_material_is_reused_without_students(): void {
        global $DB;
        $assign = $this->set_homework(['name' => 'Sheet', 'classsections' => [(int) $this->sections['A']->id]]);
        $this->answer($assign, $this->hanna);
        $target = $this->getDataGenerator()->create_course(['numsections' => 2]);
        $this->getDataGenerator()->enrol_user($this->teacher->id, $target->id, 'editingteacher');

        $this->setUser($this->teacher);
        $source = get_fast_modinfo($this->course)->get_cm($assign->get_course_module()->id);
        $copyid = material::reuse($source, $target, 2);
        $target = get_course($target->id);
        $copy = get_fast_modinfo($target)->get_cm($copyid);
        $this->assertSame(['Sheet', 2, 0, null], [$copy->name, (int) $copy->sectionnum, (int) $copy->visible, $copy->availability]);
        $this->assertSame(0, $DB->count_records('assign_submission', ['assignment' => $copy->instance]));

        // Somebody who does not teach the course cannot take from it.
        $other = $this->getDataGenerator()->create_and_enrol($target, 'editingteacher');
        $this->setUser($other);
        $this->assertSame([], material::get_reusable($target, (int) $this->course->id));
        $this->expectException(\moodle_exception::class);
        material::reuse($source, $target, 1);
    }

    public function test_units_and_lessons_are_arranged(): void {
        $first = $this->add_lesson('First');
        $second = $this->add_lesson('Second');
        $units = fn() => array_map(
            static fn($unit) => [$unit->name, array_column($unit->items, 'name')],
            array_values(array_filter((new outline($this->course))->get_units(), static fn($unit) => $unit->number)),
        );
        $id = fn(int $number) => (int) get_fast_modinfo($this->course)->get_section_info($number)->id;
        $run = fn(string $action, int $unit = 0, int $cm = 0, string $name = '', ?string $text = null, int $target = 0)
            => (new arrange($this->course))->run($action, $unit, $cm, $name, $text, $target);

        $run('up', 0, $second);
        $this->assertSame(['Second', 'First'], $units()[0][1]);
        $run('down', 0, $second);
        $this->assertSame(['First', 'Second'], $units()[0][1]);
        $run('moveto', 0, $first, target: $id(3));
        $this->assertSame([['Second'], [], ['First']], array_column($units(), 1));
        $run('saveunit', $id(3), 0, 'Geometry', 'About shapes');
        $run('unitup', $id(3));
        $this->assertSame(['Geometry', ['First']], $units()[1]);

        $this->assertTrue($run('deleteunit', $id(2))->iserror);
        $this->assertFalse($run('deleteunit', $id(3))->iserror);
        $this->assertTrue($run('addunit')->iserror);
        $run('addunit', 0, 0, 'Statistics');
        $this->assertSame('Statistics', $units()[2][0]);
        $run('hide', 0, $second);
        $this->assertSame(['First'], $this->names($this->hanna));

        $this->setUser($this->hanna);
        $this->expectException(\required_capability_exception::class);
        $run('show', 0, $second);
    }

    public function test_announcement_for_one_section_stays_in_it(): void {
        $before = $this->announce('For all', -1);
        $forb = $this->announce('Only 9A', (int) $this->sections['A']->id);
        $subjects = function (\stdClass $user): array {
            $this->setUser($user);
            return array_column(announcements::latest([$this->course->id => $this->course], 10), 'subject');
        };
        $this->assertEqualsCanonicalizing(['For all', 'Only 9A'], $subjects($this->hanna));
        $this->assertSame(['For all'], $subjects($this->abdi));

        // Read is read, for this student only.
        $this->setUser($this->hanna);
        $this->read_announcement($before);
        $unread = array_column(announcements::latest([$this->course->id => $this->course], 10), 'isunread', 'subject');
        $this->assertEquals(['Only 9A' => true, 'For all' => false], $unread);

        $this->setUser($this->abdi);
        $this->assertTrue(announcements::latest([$this->course->id => $this->course], 10)[0]->isunread);
        $this->expectException(\moodle_exception::class);
        $this->read_announcement($forb);
    }

    public function test_scheduled_announcement_waits(): void {
        $id = $this->announce('Tomorrow', -1, time() + DAYSECS);
        $this->assertTrue(announcements::latest([$this->course->id => $this->course], 5)[0]->isscheduled);
        $this->setUser($this->hanna);
        $this->assertSame([], announcements::latest([$this->course->id => $this->course], 5));
        $this->assertNull(announcements::get_place($this->course));
        $this->expectException(\moodle_exception::class);
        $this->read_announcement($id);
    }

    /**
     * Publishes an announcement as the teacher.
     *
     * @param string $subject
     * @param int $groupid
     * @param int $starts
     * @return int
     */
    private function announce(string $subject, int $groupid, int $starts = 0): int {
        $this->setUser($this->teacher);
        // The teacher may write to every section here, as a school administrator can.
        $role = $GLOBALS['DB']->get_field('role', 'id', ['shortname' => 'editingteacher']);
        assign_capability('moodle/site:accessallgroups', CAP_ALLOW, $role, \core\context\system::instance()->id);
        return announcements::create($this->course, (object) [
            'subject' => $subject, 'message' => 'Text', 'groupid' => $groupid, 'draftid' => 0, 'starts' => $starts,
        ]);
    }

    /**
     * Opens an announcement.
     *
     * @param int $id
     */
    private function read_announcement(int $id): void {
        $discussion = $GLOBALS['DB']->get_record('forum_discussions', ['id' => $id]);
        [, $cm] = get_course_and_cm_from_instance($discussion->forum, 'forum');
        announcements::read($discussion, $cm);
    }

    public function test_students_write_to_the_teacher_of_their_section(): void {
        $other = $this->getDataGenerator()->create_and_enrol($this->course, 'editingteacher');
        $this->setUser($this->hanna);
        $this->assertTrue((bool) contact::can_write_to_teachers($this->course));
        $this->assertSame([(int) $this->teacher->id], array_map('intval', array_keys(contact::get_teachers($this->course))));
        // A section without a teacher of its own can write to any.
        $this->setUser($this->abdi);
        $this->assertCount(2, contact::get_teachers($this->course));
        $this->assertFalse(contact::allows((int) $this->hanna->id, (int) $this->abdi->id));
        $this->setUser($this->teacher);
        $this->assertFalse((bool) contact::can_write_to_teachers($this->course));
        $this->assertNotEmpty($other);
    }

    public function test_groups_of_students_to_write_to(): void {
        global $DB;
        $eden = $this->getDataGenerator()->create_and_enrol($this->course, 'student', [
            'firstname' => 'Eden', 'lastname' => 'Lemma',
        ]);
        groups_add_member($this->sections['A'], $eden);
        $assign = $this->set_homework();
        $this->answer($assign, $this->hanna);
        $cm = $assign->get_course_module();
        $who = function (string $audience, ?int $wanted = null, ?int $now = null) use (&$cm): array {
            $this->setUser($this->teacher);
            $cm = get_fast_modinfo($this->course)->get_cm($cm->id);
            $scope = scope::resolve($cm->context, $this->course->id, $wanted);
            return array_values(contact::get_students($this->course, $scope, $audience, $cm, $now ?? time()));
        };
        $this->assertEqualsCanonicalizing(['Hanna Tesfaye', 'Eden Lemma'], $who('section'));
        $this->assertSame(['Eden Lemma'], $who('notsubmitted'));
        $this->assertSame([], $who('overdue'));
        $this->assertSame(['Eden Lemma'], $who('overdue', null, time() + 2 * DAYSECS));
        $this->grade($assign, $this->hanna, '5', ['addattempt' => true]);
        $this->assertSame(['Hanna Tesfaye'], $who('returned'));
        $this->assertSame(['Eden Lemma'], $who('notsubmitted'));

        // Names behind anonymous work are not given away.
        $DB->set_field('assign', 'blindmarking', 1, ['id' => $assign->get_instance()->id]);
        $this->assertSame([], $who('notsubmitted'));
    }

    public function test_every_student_gets_a_message_of_their_own(): void {
        $sink = $this->redirectMessages();
        $this->setUser($this->teacher);
        $text = contact::compose('Sheet', new \core\url('/local/netib/work.php', ['id' => 5]), ' Please hand in. ');
        $this->assertSame("Sheet\nhttps://www.example.com/moodle/local/netib/work.php?id=5\n\nPlease hand in.", $text);
        $result = contact::send([(int) $this->hanna->id, (int) $this->abdi->id], $text);
        $this->assertEquals((object) ['sent' => 2, 'refused' => []], $result);
        $messages = $sink->get_messages();
        $this->assertEqualsCanonicalizing([$this->hanna->id, $this->abdi->id], array_column($messages, 'useridto'));
        $this->assertStringNotContainsString('Bekele', implode(' ', array_column($messages, 'fullmessage')));

        // The rule about messages between students holds here too.
        $this->setUser($this->hanna);
        $result = contact::send([(int) $this->abdi->id], 'Hello');
        $this->assertSame([0, ['Abdi Bekele']], [$result->sent, $result->refused]);
    }

    public function test_links_into_moodle_open_our_pages(): void {
        global $USER;
        $this->setUser($this->hanna);
        $lesson = $this->add_lesson('One');
        $this->setUser($this->hanna);
        $id = (string) $this->course->id;
        $find = static fn(...$args) => own_pages::find(...$args)?->out_as_local_url(false);
        $this->assertSame("/local/netib/course.php?id=$id", $find('/course/view.php', ['id' => $id]));
        $this->assertSame("/local/netib/lessons.php?id=$id&unit=2", $find('/course/view.php', ['id' => $id, 'section' => '2']));
        $this->assertSame("/local/netib/lesson.php?id=$lesson", $find('/mod/page/view.php', ['id' => (string) $lesson]));
        $this->assertSame('/local/netib/courses.php', $find('/my/courses.php', []));
        $this->assertSame("/local/netib/people.php?id=$id", $find('/user/index.php', ['id' => $id]));
        $discussion = $this->announce('News', -1);
        $this->setUser($this->hanna);
        $this->assertSame(
            "/local/netib/announcement.php?d=$discussion",
            $find('/mod/forum/discuss.php', ['d' => (string) $discussion]),
        );

        // What our pages do not have stays with Moodle.
        $this->assertNull($find('/course/view.php', ['id' => $id, 'classic' => '1']));
        $this->assertNull($find('/course/view.php', ['id' => $id, 'edit' => '1']));
        $this->assertNull($find('/course/view.php', ['id' => (string) SITEID]));
        $this->assertNull($find('/course/view.php', []));
        $this->assertNull($find('/mod/quiz/view.php', ['id' => '1']));
        $social = $this->getDataGenerator()->create_course(['format' => 'social']);
        $this->assertNull($find('/course/view.php', ['id' => (string) $social->id]));

        $this->setUser($this->teacher);
        $this->assertNull($find('/user/index.php', ['id' => $id]));
        $form = 'https://www.example.com/moodle/course/modedit.php?add=quiz';
        $this->assertSame("/local/netib/content.php?id=$id", $find('/course/view.php', ['id' => $id], $form));
        $USER->editing = 1;
        $this->assertNull($find('/course/view.php', ['id' => $id]));
        $USER->editing = 0;
        set_config('classiccourse', 1, 'local_netib');
        $this->assertNull($find('/course/view.php', ['id' => $id]));
        $this->assertNotNull($find('/mod/assign/view.php', ['id' => '1']));
        set_config('classicassign', 1, 'local_netib');
        $this->assertNull($find('/mod/assign/view.php', ['id' => '1']));
    }

    public function test_course_menu_lists_what_the_course_has(): void {
        $keys = function (\stdClass $user): array {
            $this->setUser($user);
            $page = new \moodle_page();
            $page->set_course($this->course);
            return array_column(output\course_menu::export($page)['items'] ?? [], 'key');
        };
        $this->assertSame(
            ['home', 'lessons', 'grades', 'people'],
            array_values(array_diff($keys($this->hanna), ['announcements'])),
        );
        $this->add_lesson('Hidden', 1, ['published' => false]);
        $this->assertNotContains('resources', $keys($this->hanna));
        $this->add_lesson('Open');
        $this->set_homework();
        $this->assertSame(
            ['home', 'lessons', 'assignments', 'grades', 'resources', 'people'],
            array_values(array_diff($keys($this->hanna), ['announcements'])),
        );
        $this->assertContains('announcements', $keys($this->teacher));
        $this->assertSame([], $keys($this->getDataGenerator()->create_user()));
    }

    public function test_course_home_shows_students_no_tools_of_teachers(): void {
        global $PAGE;
        $this->add_lesson('One');
        $renderer = $PAGE->get_renderer('core');
        $this->setUser($this->hanna);
        $home = (new output\course_home($this->course, time()))->export_for_template($renderer);
        $this->assertFalse($home['isstaff']);
        $this->assertArrayNotHasKey('tools', $home);
        $this->assertSame('One', $home['continue']['name']);
        $this->setUser($this->teacher);
        $home = (new output\course_home($this->course, time()))->export_for_template($renderer);
        $this->assertTrue($home['isstaff']);
        $this->assertGreaterThanOrEqual(8, count($home['tools']));
    }

    public function test_courses_of_the_reader(): void {
        $this->setUser($this->hanna);
        $this->assertTrue(local\my_courses::exist());
        $all = local\my_courses::get_all();
        $this->assertCount(2, $all);
        $this->assertSame(['9A', false], [$all[$this->course->id]->sections, $all[$this->course->id]->isfavourite]);
        local\my_courses::set_favourite((int) $this->course->id, true);
        $this->assertTrue(local\my_courses::get_all()[$this->course->id]->isfavourite);
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertFalse(local\my_courses::exist());
    }

    public function test_finished_homework_is_skipped_and_no_other(): void {
        $done = $this->set_homework(['name' => 'Done']);
        $open = $this->set_homework(['name' => 'Open']);
        $this->set_homework(['name' => 'Empty']);
        foreach ([$done, $open] as $assign) {
            $this->answer($assign, $this->hanna);
        }
        $this->grade($done, $this->hanna, '5', ['addattempt' => true]);
        $waiting = function (bool $isquick): array {
            $this->setUser($this->teacher);
            $items = local\teacher_work::get_items([$this->course->id => $this->course], time(), $isquick);
            return array_column(array_filter($items, static fn($item) => $item->counts['tograde'] > 0), 'name');
        };
        $this->assertSame(['Open'], $waiting(true));
        $this->assertSame(['Open'], $waiting(false));
        // A second attempt after a grade waits again.
        $this->answer($done, $this->hanna);
        $this->assertEqualsCanonicalizing(['Done', 'Open'], $waiting(true));
        $this->assertEqualsCanonicalizing(['Done', 'Open'], $waiting(false));
    }

    public function test_quiz_answers_that_wait_for_a_mark(): void {
        global $DB;
        $this->setUser($this->teacher);
        $quiz = $this->getDataGenerator()->create_module('quiz', ['course' => $this->course->id]);
        foreach ([[$this->hanna, null], [$this->abdi, null], [$this->hanna, 5.0]] as $number => [$student, $marks]) {
            $DB->insert_record('quiz_attempts', (object) [
                'quiz' => $quiz->id, 'userid' => $student->id, 'attempt' => $number + 1, 'uniqueid' => $number + 1, 'layout' => '',
                'state' => 'finished', 'sumgrades' => $marks, 'timestart' => 1, 'timefinish' => 2, 'timemodified' => 2,
            ]);
        }
        $cms = local\course_activities::visible($this->course, 'quiz');
        $this->assertSame([(int) $quiz->id => 1], local\quiz_work::count_to_grade($this->course, $cms));
        $this->setUser($this->hanna);
        $this->assertSame([], local\quiz_work::count_to_grade($this->course, $cms));
    }
}
