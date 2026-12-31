<?php
// Prepares grading.js: two temporary courses for sections 9A and 9B, read by grading.js, which pipes it into PHP.
//   create <run>             makes the courses and prints their ids
//   count <course> <0|1>     whether totals count graded work only
//   secret <item> <user> <x> gives a grade to something that is hidden from students ("none" takes it away)
//   services <course> <cmid> <user>  what Moodle's web services tell this student about the course
//   delete <run>             removes the courses
define('CLI_SCRIPT', true);
if ($argv[1] === 'services') {
    // Otherwise every function refuses a script that has no browser session.
    define('WS_SERVER', true);
}
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/group/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/grade/grading/lib.php');
require_once($CFG->dirroot . '/lib/gradelib.php');

use local_netib\local\homework;

[, $mode, $run] = $argv;
\core\session\manager::set_user(get_admin());

if ($mode === 'delete') {
    // The course is only a tool of the check, so it does not go to the recycle bin.
    $CFG->forced_plugin_settings['tool_recyclebin']['categorybinenable'] = 0;
    foreach ($DB->get_records('course', ['idnumber' => "homework-check-$run"]) + $DB->get_records('course', ['idnumber' => "homework-check-$run-b"]) as $course) {
        delete_course($course, false);
    }
    exit;
}
if ($mode === 'count') {
    foreach (grade_category::fetch_all(['courseid' => $run]) as $part) {
        $part->aggregateonlygraded = (int) $argv[3];
        $part->update();
    }
    grade_regrade_final_grades($run);
    exit;
}
if ($mode === 'secret') {
    $item = grade_item::fetch(['id' => $run]);
    $item->update_final_grade($argv[3], $argv[4] === 'none' ? null : (float) $argv[4], 'gradebook', 'SECRETFEEDBACK', FORMAT_PLAIN);
    grade_regrade_final_grades($item->courseid);
    exit;
}
if ($mode === 'services') {
    [$courseid, $cmid, $userid] = [(int) $run, (int) $argv[3], (int) $argv[4]];
    $assignid = (int) get_coursemodule_from_id('assign', $cmid)->instance;
    // Moodle tells students about grades in the background. Do it now, so that a notice would be part of the comparison.
    (new \mod_assign\task\cron_task())->execute();
    \core\session\manager::set_user(core_user::get_user($userid));
    $answers = [];
    foreach ([
        'gradereport_user_get_grade_items' => ['courseid' => $courseid, 'userid' => $userid],
        'gradereport_user_get_grades_table' => ['courseid' => $courseid, 'userid' => $userid],
        'gradereport_overview_get_course_grades' => ['userid' => $userid],
        'mod_assign_get_submission_status' => ['assignid' => $assignid, 'userid' => $userid],
        'mod_assign_get_grades' => ['assignmentids' => [$assignid]],
        'mod_assign_get_user_flags' => ['assignmentids' => [$assignid]],
        'mod_assign_get_participant' => ['assignid' => $assignid, 'userid' => $userid, 'embeduser' => false],
        'core_grades_get_feedback' => ['courseid' => $courseid, 'userid' => $userid,
            'itemid' => (int) $DB->get_field('grade_items', 'id', ['courseid' => $courseid, 'itemname' => 'Secret test'])],
        'core_completion_get_activities_completion_status' => ['courseid' => $courseid, 'userid' => $userid],
    ] as $function => $arguments) {
        $answer = \core_external\external_api::call_external_function($function, $arguments);
        if ($function === 'gradereport_user_get_grade_items') {
            // Known and documented: Moodle tells when a total was last calculated, which a hidden grade changes. 2Netib does not
            // show it, and the function can only be called where the school has switched web services on.
            foreach ($answer['data']['usergrades'][0]['gradeitems'] as &$line) {
                if (in_array($line['itemtype'], ['course', 'category'])) {
                    unset($line['gradedategraded']);
                }
            }
            unset($line);
        }
        $answers[$function] = $answer['error'] ? $answer['exception']->errorcode : $answer['data'];
    }
    // The job above prints what it does; the answer is the last line.
    echo PHP_EOL . json_encode($answers);
    exit;
}

$users = [];
foreach (['teacher01' => 'editingteacher', 'student014' => 'student', 'student015' => 'student',
    'student030' => 'student'] as $username => $role) {
    $users[$username] = core_user::get_user_by_username($username, '*', null, MUST_EXIST);
    $roles[$username] = $DB->get_field('role', 'id', ['shortname' => $role], MUST_EXIST);
}
$category = $DB->get_field('course', 'category', ['shortname' => 'MATH9'], MUST_EXIST);
$manual = enrol_get_plugin('manual');
// The two courses are checked at the same time, so each has a student of its own in section 9A.
$makecourse = function (string $name, string $idnumber, string $first) use ($users, $roles, $category, $manual, $DB): array {
    $course = create_course((object) ['fullname' => $name, 'shortname' => $name, 'idnumber' => $idnumber, 'category' => $category,
        'format' => 'topics', 'numsections' => 1, 'groupmode' => SEPARATEGROUPS, 'startdate' => time() - WEEKSECS]);
    $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual']);
    foreach (['teacher01', $first, 'student030'] as $username) {
        $manual->enrol_user($instance, $users[$username]->id, $roles[$username]);
    }
    $groups = [];
    foreach (['Section 9A' => [$first, 'teacher01'], 'Section 9B' => ['student030', 'teacher01']] as $section => $members) {
        $groups[$section] = groups_create_group((object) ['courseid' => $course->id, 'name' => $section]);
        foreach ($members as $member) {
            groups_add_member($groups[$section], $users[$member]->id);
        }
    }
    return [get_course($course->id), $groups];
};
[$weighted, $groupsa] = $makecourse("Homework check weights $run", "homework-check-$run", 'student014');
[$other, $groupsb] = $makecourse("Homework check methods $run", "homework-check-$run-b", 'student015');

\core\session\manager::set_user($users['teacher01']);
$set = function (stdClass $course, array $values): int {
    $data = homework::get_defaults($course, time());
    foreach ($values + ['grade' => 20, 'instructions' => 'Only for the browser checks.', 'accepttext' => true,
        'classsections' => array_keys(homework::get_class_sections($course->id))] as $name => $value) {
        $data->$name = $value;
    }
    return homework::create($course, $data)->id;
};

// Homework 40 %, tests 60 %, each the mean of what is in it.
$root = grade_category::fetch_course_category($weighted->id);
$root->aggregation = GRADE_AGGREGATE_WEIGHTED_MEAN;
$root->aggregateonlygraded = 1;
$root->update();
$categories = [];
foreach (['Homework' => 40, 'Tests' => 60] as $name => $weight) {
    $part = new grade_category(['courseid' => $weighted->id, 'fullname' => $name, 'aggregation' => GRADE_AGGREGATE_MEAN,
        'aggregateonlygraded' => $root->aggregateonlygraded], false);
    $part->insert();
    $item = $part->load_grade_item();
    $item->aggregationcoef = $weight;
    $item->update();
    $categories[$name] = $part->id;
}
$items = [];
foreach (['Oral test' => 0, 'Secret test' => 1, 'Final test' => 0] as $name => $hidden) {
    $item = new grade_item(['courseid' => $weighted->id, 'categoryid' => $categories['Tests'], 'itemname' => $name,
        'itemtype' => 'manual', 'gradetype' => GRADE_TYPE_VALUE, 'grademax' => 100, 'grademin' => 0], false);
    $item->insert();
    if ($hidden) {
        $item->set_hidden(1);
    }
    $items[$name] = (int) $item->id;
}
grade_item::fetch(['id' => $items['Oral test']])->update_final_grade($users['student014']->id, 60, 'gradebook');

$result = ['weighted' => (int) $weighted->id, 'other' => (int) $other->id, 'items' => $items,
    // In the school's time zone, which need not be that of the computer with the browser.
    'due' => [userdate(strtotime('+10 days 12:00'), '%d %b'), userdate(strtotime('+20 days 12:00'), '%d %b')],
    'student' => (int) $users['student014']->id, 'second' => (int) $users['student015']->id, 'cmids' => [
        'rubric' => $set($weighted, ['name' => "Homework check rubric $run", 'gradecat' => $categories['Homework']]),
        'held' => $set($weighted, ['name' => "Homework check held $run", 'gradecat' => $categories['Tests'], 'grade' => 100, 'holdgrades' => true]),
        'attempts' => $set($other, ['name' => "Homework check attempts $run"]),
        'late' => $set($other, ['name' => "Homework check late $run"]),
        'scale' => $set($other, ['name' => "Homework check scale $run"]),
        'onlya' => $set($other, ['name' => "Homework check only 9A $run", 'classsections' => [$groupsb['Section 9A']]]),
        'dates' => $set($other, ['name' => "Homework check dates $run",
            'duedate' => strtotime('+10 days 12:00'), 'sectiondates' => [$groupsb['Section 9B'] => strtotime('+20 days 12:00')]]),
    ]];

// Closed yesterday.
[$course, $cm] = get_course_and_cm_from_cmid($result['cmids']['late'], 'assign');
$DB->update_record('assign', (object) ['id' => $cm->instance, 'duedate' => time() - 2 * DAYSECS, 'cutoffdate' => time() - DAYSECS]);

// A scale of the course, as a teacher makes it in Moodle, and homework that uses it.
$scale = new grade_scale(['courseid' => $other->id, 'name' => 'Work habits', 'scale' => 'Needs work,Good,Excellent',
    'description' => '', 'userid' => $users['teacher01']->id], false);
$scale->insert();
[$course, $cm] = get_course_and_cm_from_cmid($result['cmids']['scale'], 'assign');
$DB->set_field('assign', 'grade', -$scale->id, ['id' => $cm->instance]);
$record = $DB->get_record('assign', ['id' => $cm->instance]);
$record->cmidnumber = '';
assign_grade_item_update($record);

// A rubric with 20 points: 12 for the method and 8 for the presentation.
$context = \core\context\module::instance($result['cmids']['rubric']);
$manager = get_grading_manager($context, 'mod_assign', 'submissions');
$manager->set_active_method('rubric');
$criteria = [];
foreach (['Method' => ['Missing' => 0, 'Partly right' => 7, 'Right' => 12], 'Presentation' => ['Hard to read' => 0, 'Neat' => 8]] as $name => $levels) {
    $number = count($criteria) + 1;
    $criteria["NEWID$number"] = ['sortorder' => $number, 'description' => $name, 'levels' => []];
    foreach ($levels as $definition => $score) {
        $criteria["NEWID$number"]['levels']['NEWID' . count($criteria["NEWID$number"]['levels'])]
            = ['score' => $score, 'definition' => $definition];
    }
}
$manager->get_controller('rubric')->update_definition((object) ['name' => 'Check', 'status' => gradingform_controller::DEFINITION_STATUS_READY,
    'description_editor' => ['text' => '', 'format' => FORMAT_HTML],
    'rubric' => ['criteria' => $criteria, 'options' => gradingform_rubric_controller::get_default_options()]]);
grade_regrade_final_grades($weighted->id);
rebuild_course_cache($weighted->id);
rebuild_course_cache($other->id);
echo json_encode($result);
