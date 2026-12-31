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
 * Tests for the roles and settings 2Netib installs.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(setup::class)]
final class setup_test extends \advanced_testcase {
    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->resetAfterTest();
        setup::run();
    }

    /**
     * Creates a user who holds a role.
     *
     * @param string $shortname
     * @param \core\context $context
     * @return \stdClass
     */
    private function user_with_role(string $shortname, \core\context $context): \stdClass {
        global $DB;
        $user = $this->getDataGenerator()->create_user();
        role_assign($DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST), $user->id, $context->id);
        return $user;
    }

    public function test_running_twice_changes_nothing(): void {
        global $DB;
        $state = static fn() => [
            $DB->get_records('role', null, 'id'),
            $DB->count_records('role_capabilities'),
            $DB->count_records('role_allow_assign'),
            $DB->count_records('role_context_levels'),
        ];
        $before = $state();
        setup::run();
        $this->assertEquals($before, $state());
    }

    public function test_school_administrator_cannot_escalate(): void {
        $system = \core\context\system::instance();
        $user = $this->user_with_role('schooladmin', $system);

        foreach (['moodle/user:create', 'moodle/site:uploadusers', 'moodle/course:create', 'moodle/grade:export'] as $allowed) {
            $this->assertTrue(has_capability($allowed, $system, $user), $allowed);
        }
        foreach (['moodle/site:config', 'moodle/role:manage', 'moodle/role:override', 'moodle/user:loginas'] as $denied) {
            $this->assertFalse(has_capability($denied, $system, $user), $denied);
        }
        $course = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        foreach ([$system, $course->get_parent_context(), $course] as $context) {
            $names = get_assignable_roles($context, ROLENAME_SHORT, false, $user);
            $this->assertNotContains('manager', $names);
            $this->assertNotContains('schooladmin', $names);
        }
    }

    public function test_school_administrator_does_not_teach(): void {
        $generator = $this->getDataGenerator();
        $course = $generator->create_course();
        $context = \core\context\course::instance($course->id);
        $user = $this->user_with_role('schooladmin', \core\context\system::instance());

        $teaching = ['mod/assign:grade', 'mod/assign:addinstance', 'mod/quiz:grade', 'moodle/course:manageactivities',
            'moodle/grade:edit', 'moodle/grade:manage', 'moodle/question:add', 'gradeimport/csv:view'];
        foreach ($teaching as $capability) {
            $this->assertFalse(has_capability($capability, $context, $user), $capability);
        }
        foreach (['moodle/grade:viewall', 'mod/assign:view', 'moodle/course:enrolreview', 'enrol/manual:enrol'] as $capability) {
            $this->assertTrue(has_capability($capability, $context, $user), $capability);
        }
        // Someone who runs the school and also teaches a course gets both, there and nowhere else, once that is approved.
        $this->setAdminUser();
        $generator->enrol_user($user->id, $course->id, 'editingteacher');
        $this->assertTrue(has_all_capabilities(['mod/assign:grade', 'moodle/grade:edit'], $context, $user));
        $other = \core\context\course::instance($generator->create_course()->id);
        $this->assertFalse(has_capability('mod/assign:grade', $other, $user));
    }

    public function test_new_courses_keep_sections_separate(): void {
        $this->assertEquals(SEPARATEGROUPS, get_config('moodlecourse', 'groupmode'));
    }

    public function test_department_head_reads_only_their_department(): void {
        $generator = $this->getDataGenerator();
        $science = $generator->create_category();
        $physics = \core\context\course::instance($generator->create_course(['category' => $science->id])->id);
        $history = \core\context\course::instance($generator->create_course()->id);
        $user = $this->user_with_role('departmenthead', \core\context\coursecat::instance($science->id));

        $this->assertTrue(has_all_capabilities(['moodle/course:view', 'moodle/grade:viewall'], $physics, $user));
        $this->assertFalse(has_any_capability(
            ['moodle/course:manageactivities', 'moodle/grade:edit', 'mod/assign:grade', 'moodle/course:update'],
            $physics,
            $user,
        ));
        $this->assertFalse(has_any_capability(['moodle/course:view', 'moodle/grade:viewall'], $history, $user));
    }

    public function test_parent_sees_only_their_child(): void {
        $child = $this->getDataGenerator()->create_user();
        $other = $this->getDataGenerator()->create_user();
        $parent = $this->user_with_role('parent', \core\context\user::instance($child->id));

        $capability = 'moodle/user:viewuseractivitiesreport';
        $this->assertTrue(has_capability($capability, \core\context\user::instance($child->id), $parent));
        $this->assertFalse(has_capability($capability, \core\context\user::instance($other->id), $parent));
    }

    public function test_dashboard_is_home_and_login_is_required(): void {
        global $CFG;
        $this->setUser($this->getDataGenerator()->create_user());
        $this->assertEquals(HOMEPAGE_URL, get_home_page());
        $this->assertStringEndsWith('/local/netib/index.php', get_default_home_page_url()->out(false));
        $this->assertEquals(1, $CFG->forcelogin);
    }

    public function test_activity_names_are_not_linked_unless_a_teacher_wants_it(): void {
        setup::run();
        $this->assertArrayNotHasKey('activitynames', filter_get_active_in_context(\core\context\system::instance()));
        $context = \core\context\course::instance($this->getDataGenerator()->create_course()->id);
        filter_set_local_state('activitynames', $context->id, TEXTFILTER_ON);
        $this->assertArrayHasKey('activitynames', filter_get_active_in_context($context));
    }
}
