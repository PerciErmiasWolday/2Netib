<?php
// Makes a course far larger than usual: 12 units with 60 lessons, 40 pieces of homework, 10 quizzes and 40 announcements, for
// 200 students of whom most have handed most of it in. Read by performance.js large, which pipes it into PHP.
// clean_checks.php removes the course and its students.
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/course/modlib.php');
require_once($CFG->dirroot . '/user/lib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/mod/forum/lib.php');

const UNITS = 12;
const STUDENTS = 200;

if ($old = $DB->get_record('course', ['idnumber' => 'homework-check-large'])) {
    exit(json_encode(['id' => (int) $old->id]));
}
\core\session\manager::set_user(get_admin());
$template = $DB->get_record('course', ['shortname' => 'MATH9'], '*', MUST_EXIST);
$course = create_course((object) [
    'fullname' => 'Large course', 'shortname' => 'LARGE', 'idnumber' => 'homework-check-large', 'category' => $template->category,
    'format' => 'topics', 'numsections' => UNITS, 'enablecompletion' => 1, 'groupmode' => SEPARATEGROUPS,
    'startdate' => $template->startdate, 'enddate' => $template->enddate, 'newsitems' => 5,
]);
$manual = enrol_get_plugin('manual');
$instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', MUST_EXIST);
$roles = $DB->get_records_menu('role', null, '', 'shortname, id');
$teacher = core_user::get_user_by_username('teacher01');
$manual->enrol_user($instance, $teacher->id, $roles['editingteacher']);
$manual->enrol_user($instance, core_user::get_user_by_username('student001')->id, $roles['student']);
$groups = [];
foreach (['A', 'B', 'C', 'D'] as $name) {
    $groups[] = groups_create_group((object) ['courseid' => $course->id, 'name' => "Section L$name"]);
    groups_add_member(end($groups), $teacher->id);
}
$password = hash_internal_user_password(random_string(20));
$students = [core_user::get_user_by_username('student001')->id];
for ($i = 1; $i < STUDENTS; $i++) {
    $students[] = $id = user_create_user((object) [
        'username' => "csvchecklarge$i", 'firstname' => 'Student', 'lastname' => sprintf('Number %03d', $i), 'password' => $password,
        'email' => "csvchecklarge$i@selamschool.example", 'confirmed' => 1, 'mnethostid' => $CFG->mnet_localhost_id,
    ], false, false);
    $manual->enrol_user($instance, $id, $roles['student']);
}
foreach ($students as $i => $id) {
    groups_add_member($groups[$i % 4], $id);
}
$add = function (string $module, int $unit, string $name, array $more) use ($course): int {
    return (int) create_module((object) ($more + [
        'modulename' => $module, 'course' => $course->id, 'section' => $unit, 'name' => $name, 'visible' => 1, 'cmidnumber' => '',
        'introeditor' => ['text' => '<p>Read this first.</p>', 'format' => FORMAT_HTML, 'itemid' => 0], 'completion' => 0,
    ]))->instance;
};
\core\session\manager::set_user($teacher);
$assigns = [];
for ($i = 0; $i < 60; $i++) {
    $add('page', $i % UNITS + 1, "Lesson $i", ['page' => ['text' => str_repeat('<p>A paragraph of the lesson.</p>', 20),
        'format' => FORMAT_HTML, 'itemid' => 0], 'content' => '', 'contentformat' => FORMAT_HTML, 'display' => 0, 'printintro' => 0,
        'printlastmodified' => 0, 'completion' => 2, 'completionview' => 1]);
}
for ($i = 0; $i < 40; $i++) {
    $data = \local_netib\local\homework::get_defaults($course, time());
    $data->name = "Exercise $i";
    $data->instructions = 'Answer all questions.';
    $data->topic = $i % UNITS + 1;
    $data->classsections = array_values($groups);
    $cm = \local_netib\local\homework::create($course, $data);
    $assigns[] = (int) get_fast_modinfo($course)->get_cm($cm->id)->instance;
    // Half of it is over.
    $DB->set_field('assign', 'duedate', time() + ($i - 20) * DAYSECS, ['id' => end($assigns)]);
}
$quiz = $DB->get_record('quiz', ['course' => $template->id], '*', MUST_EXIST);
for ($i = 0; $i < 10; $i++) {
    $settings = array_diff_key((array) $quiz, array_flip(['id', 'course', 'name', 'intro', 'introformat', 'timecreated', 'timemodified', 'sumgrades']));
    $add('quiz', $i % UNITS + 1, "Quiz $i", ['quizpassword' => '', 'timeclose' => time() + ($i - 5) * DAYSECS, 'timeopen' => 0] + $settings);
}
$forum = forum_get_course_forum($course->id, 'news');
for ($i = 0; $i < 40; $i++) {
    forum_add_discussion((object) ['course' => $course->id, 'forum' => $forum->id, 'name' => "News $i", 'message' => 'Text of the news.',
        'messageformat' => FORMAT_HTML, 'messagetrust' => 0, 'groupid' => -1, 'mailnow' => 0, 'timestart' => 0, 'timeend' => 0]);
}
// What was handed in and graded, written directly: 6000 times through the website would take too long.
$submissions = $grades = [];
foreach ($assigns as $number => $assign) {
    foreach ($students as $i => $id) {
        if (($i + $number) % 5) {
            $time = time() - DAYSECS;
            $submissions[] = (object) ['assignment' => $assign, 'userid' => $id, 'timecreated' => $time, 'timemodified' => $time,
                'status' => 'submitted', 'groupid' => 0, 'attemptnumber' => 0, 'latest' => 1];
            if ($number < 18) {
                $grades[] = (object) ['assignment' => $assign, 'userid' => $id, 'timecreated' => $time, 'timemodified' => $time + 60,
                    'grader' => $teacher->id, 'grade' => 5 + $i % 10, 'attemptnumber' => 0];
            }
        }
    }
}
$DB->insert_records('assign_submission', $submissions);
$DB->insert_records('assign_grades', $grades);
foreach ($assigns as $assign) {
    $record = $DB->get_record('assign', ['id' => $assign]);
    $record->cmidnumber = '';
    assign_update_grades($record);
}
rebuild_course_cache($course->id);
echo json_encode(['id' => (int) $course->id]);
