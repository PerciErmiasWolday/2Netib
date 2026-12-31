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

use local_netib\local\import_preview;
use local_netib\local\import_tracker;
use local_netib\local\message_policy;
use local_netib\local\section_guard;
use local_netib\local\separation;
use local_netib\tests\school_testcase;

/**
 * Who may not do what: school administrators and grades, assistants and other sections, students and private messages.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
#[\PHPUnit\Framework\Attributes\CoversClass(section_guard::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(separation::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(message_policy::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(import_preview::class)]
#[\PHPUnit\Framework\Attributes\CoversClass(import_tracker::class)]
final class access_test extends school_testcase {
    /** @var \core\context\course The course. */
    private \core\context\course $context;
    /** @var \stdClass Runs the school. */
    private \stdClass $schooladmin;
    /** @var \stdClass Approves teaching roles. */
    private \stdClass $approver;

    #[\Override]
    protected function setUp(): void {
        parent::setUp();
        $this->setAdminUser();
        setup::run();
        $this->context = \core\context\course::instance($this->course->id);
        $this->schooladmin = $this->getDataGenerator()->create_user();
        role_assign($this->role('schooladmin'), $this->schooladmin->id, SYSCONTEXTID);
        $this->approver = $this->getDataGenerator()->create_user();
        role_assign($this->role('appointments'), $this->approver->id, SYSCONTEXTID);
    }

    /**
     * Number of a role.
     *
     * @param string $shortname
     * @return int
     */
    private function role(string $shortname): int {
        global $DB;
        return (int) $DB->get_field('role', 'id', ['shortname' => $shortname], MUST_EXIST);
    }

    /**
     * Whether someone can grade in the course.
     *
     * @param \stdClass $user
     * @return bool
     */
    private function can_grade(\stdClass $user): bool {
        return has_any_capability(['mod/assign:grade', 'moodle/grade:edit'], $this->context, $user);
    }

    public function test_school_administrator_can_give_no_teaching_role(): void {
        foreach ([\core\context\system::instance(), $this->context->get_parent_context(), $this->context] as $context) {
            $names = get_assignable_roles($context, ROLENAME_SHORT, false, $this->schooladmin);
            $this->assertEmpty(array_intersect($names, ['teacher', 'editingteacher', 'manager', 'appointments', 'schooladmin']));
        }
        $this->assertContains('student', get_assignable_roles($this->context, ROLENAME_SHORT, false, $this->schooladmin));
    }

    public function test_creating_or_restoring_a_course_does_not_make_the_administrator_its_teacher(): void {
        // Moodle gives a teaching role to whoever creates a course, unless they already look after it.
        $this->assertTrue(is_viewing($this->context, $this->schooladmin, 'moodle/role:assign'));
        $this->assertTrue(is_viewing($this->context, $this->schooladmin, 'moodle/course:update'));
        // If a site is set up so that it does, the role is taken back.
        $this->setUser($this->schooladmin);
        enrol_try_internal_enrol($this->course->id, $this->schooladmin->id, $this->role('editingteacher'));
        $this->assertFalse($this->can_grade($this->schooladmin));
        $this->assertNotEmpty(\core\notification::fetch());
    }

    public function test_only_the_approver_or_platform_administrator_can_let_an_administrator_teach(): void {
        $role = $this->role('editingteacher');
        $give = function (?\stdClass $by) use ($role): bool {
            $this->setUser($by);
            role_assign($role, $this->schooladmin->id, $this->context->id);
            $result = $this->can_grade($this->schooladmin);
            role_unassign($role, $this->schooladmin->id, $this->context->id);
            \core\notification::fetch();
            return $result;
        };
        $this->assertFalse($give($this->schooladmin), 'themselves');
        $this->assertFalse($give($this->teacher), 'an obliging teacher');
        $this->assertFalse($give($this->hanna), 'a student');
        $this->assertTrue($give($this->approver), 'the approver');
        $this->assertTrue($give(get_admin()), 'the platform administrator');

        // Approving for oneself, or holding both roles, is not a second pair of eyes.
        $this->setAdminUser();
        role_assign($this->role('schooladmin'), $this->approver->id, SYSCONTEXTID);
        $this->assertFalse($give($this->approver), 'an approver who also runs the school');
    }

    public function test_an_administrator_cannot_give_a_teaching_role_to_a_second_account(): void {
        $this->setUser($this->schooladmin);
        $puppet = $this->getDataGenerator()->create_user();
        role_assign($this->role('teacher'), $puppet->id, $this->context->id);
        $this->assertFalse($this->can_grade($puppet));
        role_assign($this->role('appointments'), $puppet->id, SYSCONTEXTID);
        $this->assertFalse(has_capability('local/netib:approveteaching', $this->context, $puppet));
        // Students still work.
        role_assign($this->role('student'), $puppet->id, $this->context->id);
        $this->assertTrue(has_capability('mod/assign:submit', $this->context, $puppet));
        \core\notification::fetch();
    }

    public function test_an_administrator_cannot_teach_by_joining_a_group_of_teachers(): void {
        global $CFG;
        require_once($CFG->dirroot . '/cohort/lib.php');
        $CFG->enrol_plugins_enabled = 'manual,cohort';
        $cohort = $this->getDataGenerator()->create_cohort();
        enrol_get_plugin('cohort')->add_instance(
            $this->course,
            ['customint1' => $cohort->id, 'roleid' => $this->role('editingteacher')],
        );
        $colleague = $this->getDataGenerator()->create_user();
        cohort_add_member($cohort->id, $colleague->id);
        $this->assertTrue($this->can_grade($colleague));
        $this->setUser($this->schooladmin);
        cohort_add_member($cohort->id, $this->schooladmin->id);
        $this->assertFalse($this->can_grade($this->schooladmin));
        // The nightly repair, which runs as the platform administrator, does not bring it back.
        $this->setAdminUser();
        require_once($CFG->dirroot . '/enrol/cohort/locallib.php');
        enrol_cohort_sync(new \null_progress_trace());
        $this->assertFalse($this->can_grade($this->schooladmin));
        \core\notification::fetch();
    }

    public function test_the_approver_appoints_but_neither_reads_nor_changes_grades(): void {
        $names = get_assignable_roles($this->context, ROLENAME_SHORT, false, $this->approver);
        $this->assertEqualsCanonicalizing(['teacher', 'editingteacher'], $names);
        $this->assertFalse(has_any_capability(
            ['moodle/grade:viewall', 'mod/assign:viewgrades', 'mod/assign:grade', 'moodle/grade:edit', 'moodle/user:update'],
            $this->context,
            $this->approver,
        ));
    }

    public function test_school_administrator_has_no_other_way_to_a_grade(): void {
        $others = ['mod/forum:grade', 'mod/forum:rate', 'moodle/course:managescales', 'moodle/course:reset',
            'moodle/restore:userinfo', 'moodle/course:overridecompletion', 'moodle/competency:competencygrade',
            'gradepenalty/duedate:manage', 'moodle/site:manageoauth2clients', 'moodle/site:trustcontent', 'tool/customlang:edit',
            'moodle/h5p:updatelibraries', 'moodle/user:loginas', 'moodle/role:override', 'enrol/lti:config'];
        foreach ($others as $capability) {
            $this->assertNotNull(get_capability_info($capability), $capability);
            $this->assertFalse(has_capability($capability, $this->context, $this->schooladmin), $capability);
        }
        // Text by anyone is cleaned, so a course description cannot act with the rights of a teacher who reads it.
        $this->assertStringNotContainsString('script', format_text('<p>x<script>1</script></p>', FORMAT_HTML, ['noclean' => true]));
    }

    public function test_an_administrator_cannot_take_over_the_account_of_a_teacher(): void {
        global $DB;
        $before = $DB->get_record('user', ['id' => $this->teacher->id]);
        $change = static fn($user) => (object) ['id' => $user->id, 'email' => 'mine@example.com', 'username' => 'mine',
            'password' => 'Plain-2026!', 'city' => 'Adama'];
        $this->setUser($this->schooladmin);
        \core\user::update_user($change($this->teacher), true);
        $after = $DB->get_record('user', ['id' => $this->teacher->id]);
        foreach (['email', 'username', 'password', 'auth'] as $field) {
            $this->assertSame($before->$field, $after->$field, $field);
        }
        $this->assertSame('Adama', $after->city);
        $this->assertSame([$this->teacher->id => fullname($this->teacher)], separation::take_kept());
        $this->assertSame([], separation::take_kept());

        // The approver decides who teaches, so that account is as good as a teacher's.
        $this->assertTrue(separation::is_protected($this->approver->id, $this->schooladmin->id));
        // Students' accounts remain the school's to manage, and people their own.
        \core\user::update_user($change($this->hanna), true);
        $this->assertSame('mine@example.com', $DB->get_field('user', 'email', ['id' => $this->hanna->id]));
        $this->assertFalse(separation::is_protected($this->teacher->id, $this->teacher->id));
        $this->assertFalse(separation::is_protected($this->teacher->id, (int) get_admin()->id));
        $this->assertFalse(separation::is_protected($this->teacher->id, 0));
    }

    public function test_an_import_changes_a_students_password_but_not_a_teachers_and_shows_neither(): void {
        global $CFG, $DB;
        require_once($CFG->libdir . '/csvlib.class.php');
        require_once($CFG->dirroot . '/admin/tool/uploaduser/locallib.php');
        $this->setUser($this->schooladmin);
        $before = $DB->get_field('user', 'password', ['id' => $this->teacher->id]);
        $iid = \csv_import_reader::get_new_iid('uploaduser');
        $reader = new \csv_import_reader($iid, 'uploaduser');
        $reader->load_csv_content("username,password,firstname,lastname,email,course1,role1\n" .
            "{$this->teacher->username},Import-2026!,T,T,t@example.com,{$this->course->shortname},editingteacher\n" .
            "{$this->hanna->username},Import-2027!,Hanna,Tesfaye,h@example.com,{$this->course->shortname},student\n" .
            "new1,Import-2028!,New,One,n@example.com,{$this->course->shortname},editingteacher\n", 'utf-8', 'comma');
        $process = new \tool_uploaduser\process($reader, import_tracker::class);

        $preview = \html_writer::table(new import_preview($reader, $process->get_file_columns(), 10));
        $process->set_form_data((object) ['uutype' => UU_USER_ADD_UPDATE, 'uuupdatetype' => UU_UPDATE_FILEOVERRIDE,
            'uupasswordold' => 1, 'uupasswordnew' => 1, 'uuforcepasswordchange' => UU_PWRESET_NONE, 'uubulk' => 0,
            'uulegacy1' => $this->role('student'), 'uulegacy2' => 0, 'uulegacy3' => 0]);
        ob_start();
        $process->process();
        $results = ob_get_clean();

        foreach ([$preview, $results] as $html) {
            $this->assertStringNotContainsString('Import-20', $html);
            $this->assertStringContainsString($this->hanna->username, $html);
            $this->assertStringContainsString(get_string('passwordhidden', 'local_netib'), $html);
        }
        $this->assertSame($before, $DB->get_field('user', 'password', ['id' => $this->teacher->id]));
        $this->assertTrue(password_verify('Import-2027!', $DB->get_field('user', 'password', ['id' => $this->hanna->id])));
        $this->assertArrayHasKey($this->teacher->id, separation::take_kept());
        // The new account exists, without the teaching role that the file asked for.
        $this->assertFalse($this->can_grade($DB->get_record('user', ['username' => 'new1'], '*', MUST_EXIST)));
    }

    public function test_an_assistant_works_with_their_own_section_only(): void {
        $assistant = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        $allows = fn($reader, $student) => section_guard::allows($this->context, (int) $student->id, (int) $reader->id);
        // In no section: nobody's work.
        $this->assertFalse($allows($assistant, $this->hanna));
        groups_add_member($this->sections['A'], $assistant);
        $this->assertTrue($allows($assistant, $this->hanna));
        $this->assertFalse($allows($assistant, $this->abdi));
        // Everyone with "access all groups" is unaffected, and so are people who do not read others' work at all.
        foreach ([$this->teacher, $this->schooladmin, $this->hanna] as $reader) {
            $this->assertTrue($allows($reader, $this->abdi));
        }
        // A course without sections has nothing to keep apart.
        $other = $this->getDataGenerator()->create_course();
        $this->getDataGenerator()->enrol_user($assistant->id, $other->id, 'teacher');
        $this->getDataGenerator()->enrol_user($this->abdi->id, $other->id, 'student');
        $this->assertTrue(section_guard::allows(\core\context\course::instance($other->id), $this->abdi->id, $assistant->id));
    }

    public function test_files_and_functions_follow_the_section(): void {
        $assign = $this->set_homework();
        $assistant = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        groups_add_member($this->sections['A'], $assistant);
        $assignid = (int) $assign->get_instance()->id;
        $contextid = $assign->get_context()->id;
        foreach (['hanna' => true, 'abdi' => false] as $name => $expected) {
            $student = $this->$name;
            $this->answer($assign, $student);
            $this->grade($assign, $student, '12');
            $submission = $assign->get_user_submission($student->id, false);
            $grade = $assign->get_user_grade($student->id, false);
            $files = ["assignsubmission_file/submission_files/$submission->id", "assignfeedback_file/feedback_files/$grade->id",
                "assignsubmission_onlinetext/submissions_onlinetext/$submission->id", "assignfeedback_editpdf/pages/$grade->id"];
            foreach ($files as $file) {
                $isallowed = section_guard::allows_file("/$contextid/$file/1/x.jpg", $assistant->id);
                $this->assertSame($expected, $isallowed, "$name $file");
                $this->assertTrue(section_guard::allows_file("/$contextid/$file/1/x.jpg", $this->teacher->id));
            }
            $calls = [
                ['mod_assign_submit_grading_form', ['assignmentid' => $assignid, 'userid' => $student->id]],
                ['mod_assign_get_participant', ['assignid' => $assignid, 'userid' => $student->id]],
                ['mod_assign_lock_submissions', ['assignmentid' => $assignid, 'userids' => [$this->hanna->id, $student->id]]],
                ['mod_assign_save_grades', ['assignmentid' => $assignid, 'grades' => [['userid' => $student->id]]]],
                ['core_grades_get_feedback', ['courseid' => $this->course->id, 'userid' => $student->id, 'itemid' => 1]],
                ['core_get_fragment', ['component' => 'mod_assign', 'callback' => 'gradingpanel', 'contextid' => $contextid,
                    'args' => [['name' => 'userid', 'value' => (string) $student->id]]]],
                ['core_comment_get_comments', ['contextlevel' => 'module', 'instanceid' => $assign->get_course_module()->id,
                    'component' => 'assignsubmission_comments', 'itemid' => $submission->id]],
            ];
            foreach ($calls as [$function, $arguments]) {
                $isallowed = section_guard::allows_function($function, $arguments, $assistant->id);
                $this->assertSame($expected, $isallowed, "$name $function");
                $this->assertTrue(section_guard::allows_function($function, $arguments, $this->teacher->id), $function);
            }
        }
        // These return everybody's work, so an assistant with one section gets none of it this way.
        $everyone = ['assignmentids' => [$assignid]];
        $this->assertFalse(section_guard::allows_function('mod_assign_get_grades', $everyone, $assistant->id));
        // Anything that is not about a person, and nonsense, is left to Moodle.
        foreach (["/$contextid/mod_assign/intro/0/x.jpg", '/0/assignsubmission_file/submission_files/1/x', '/x', ''] as $path) {
            $this->assertTrue(section_guard::allows_file($path, $assistant->id));
        }
    }

    public function test_the_rule_is_applied_to_every_web_service_call(): void {
        $assign = $this->set_homework();
        $assistant = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        groups_add_member($this->sections['A'], $assistant);
        $this->answer($assign, $this->abdi);
        $this->setUser($assistant);
        $_POST['sesskey'] = sesskey();
        $answer = \core_external\external_api::call_external_function(
            'mod_assign_get_participant',
            ['assignid' => $assign->get_instance()->id, 'userid' => $this->abdi->id, 'embeduser' => false],
        );
        $this->assertSame('notyoursection', $answer['exception']->errorcode);
    }

    public function test_group_work_is_open_to_whoever_works_with_one_of_its_members(): void {
        global $DB;
        $assign = $this->set_homework();
        $assistant = $this->getDataGenerator()->create_and_enrol($this->course, 'teacher');
        groups_add_member($this->sections['A'], $assistant);
        $team = $this->getDataGenerator()->create_group(['courseid' => $this->course->id]);
        $insert = static fn() => $DB->insert_record('assign_submission', [
            'assignment' => $assign->get_instance()->id, 'userid' => 0,
            'groupid' => $team->id, 'timecreated' => 1, 'timemodified' => 1, 'status' => 'submitted', 'attemptnumber' => 0]);
        $path = "/{$assign->get_context()->id}/assignsubmission_file/submission_files/{$insert()}/x.jpg";
        groups_add_member($team, $this->abdi);
        $this->assertFalse(section_guard::allows_file($path, $assistant->id));
        groups_add_member($team, $this->hanna);
        $this->assertTrue(section_guard::allows_file($path, $assistant->id));
    }

    public function test_students_write_to_each_other_only_where_the_institution_allows_it(): void {
        $parent = $this->getDataGenerator()->create_user();
        role_assign($this->role('parent'), $parent->id, \core\context\user::instance($this->hanna->id)->id);
        $allows = static fn($from, $to) => message_policy::allows((int) $from->id, (int) $to->id);

        $this->assertEquals(0, get_config('local_netib', 'studentmessages'));
        $this->assertFalse($allows($this->hanna, $this->abdi));
        $pairs = [
            [$this->hanna, $this->teacher], [$this->teacher, $this->hanna], [$this->hanna, $this->schooladmin],
            [$parent, $this->hanna], [$this->hanna, $parent], [$parent, $this->teacher],
        ];
        foreach ($pairs as [$from, $to]) {
            $this->assertTrue($allows($from, $to));
        }
        $this->assertFalse($allows($parent, $this->abdi), 'Somebody else\'s child');

        set_config('studentmessages', 1, 'local_netib');
        $this->assertTrue($allows($this->hanna, $this->abdi));
        // The choice of an institution survives an update.
        setup::run();
        $this->assertEquals(1, get_config('local_netib', 'studentmessages'));
    }

    public function test_the_message_window_refuses_and_says_so(): void {
        global $DB;
        $call = function (string $function, array $arguments): array {
            $_POST['sesskey'] = sesskey();
            return \core_external\external_api::call_external_function($function, $arguments);
        };
        $send = static fn($to) => ['core_message_send_instant_messages', ['messages' => [['touserid' => $to->id, 'text' => 'Hi']]]];
        // Two students of one section, who wrote to each other while it was allowed.
        groups_add_member($this->sections['A'], $this->abdi);
        $conversation = \core_message\api::create_conversation(
            \core_message\api::MESSAGE_CONVERSATION_TYPE_INDIVIDUAL,
            [$this->hanna->id, $this->abdi->id],
        );
        $this->setUser($this->hanna);
        $calls = [
            $send($this->abdi),
            ['core_message_send_messages_to_conversation', [
                'conversationid' => $conversation->id, 'messages' => [['text' => 'Hi']],
            ]],
            ['core_message_create_contact_request', ['userid' => $this->hanna->id, 'requesteduserid' => $this->abdi->id]],
        ];
        foreach ($calls as $arguments) {
            $this->assertSame('studentmessagesoff', $call(...$arguments)['exception']->errorcode ?? '', $arguments[0]);
        }
        $this->assertSame(0, $DB->count_records('messages'));
        $info = fn($user) => $call('core_message_get_member_info', ['referenceuserid' => $this->hanna->id,
            'userids' => [$user->id], 'includecontactrequests' => false, 'includeprivacyinfo' => true]);
        $this->assertFalse($info($this->abdi)['data'][0]['canmessage']);
        $this->assertTrue($info($this->teacher)['data'][0]['canmessage']);
        $open = fn() => $call('core_message_get_conversation', ['userid' => $this->hanna->id, 'conversationid' => $conversation->id,
            'includecontactrequests' => false, 'includeprivacyinfo' => true])['data'];
        $this->assertFalse($open()['cansendmessagetoconversation'], 'The text box of a conversation that exists is taken away');

        $this->assertFalse($call(...$send($this->teacher))['error']);
        $this->assertSame(1, $DB->count_records('messages'));
        set_config('studentmessages', 1, 'local_netib');
        $this->assertFalse($call(...$send($this->abdi))['error']);
        $this->assertTrue($info($this->abdi)['data'][0]['canmessage']);
        $this->assertTrue($open()['cansendmessagetoconversation']);
    }
}
