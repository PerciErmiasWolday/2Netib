<?php
// Adds an activity through Moodle's own create_module() and holds the database transaction open for eight seconds, as a slow
// server would. None of 2Netib's code runs here. Read by race.js, which pipes it into PHP.
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');
\core\session\manager::set_user(get_admin());
$courseid = $DB->get_field('course', 'id', ['fullname' => 'Grade 9 Mathematics'], MUST_EXIST);
$transaction = $DB->start_delegated_transaction();
create_module((object) [
    'modulename' => 'assign', 'course' => $courseid, 'section' => 0, 'visible' => 1, 'cmidnumber' => '', 'groupmode' => 0,
    'name' => 'Homework check held open', 'introeditor' => ['text' => 'x', 'format' => FORMAT_HTML, 'itemid' => 0],
    'alwaysshowdescription' => 1, 'allowsubmissionsfromdate' => 0, 'duedate' => 0, 'cutoffdate' => 0, 'gradingduedate' => 0,
    'grade' => 10, 'submissiondrafts' => 1, 'requiresubmissionstatement' => 0, 'sendnotifications' => 0,
    'sendlatenotifications' => 0, 'sendstudentnotifications' => 0, 'teamsubmission' => 0, 'requireallteammemberssubmit' => 0,
    'blindmarking' => 0, 'markingworkflow' => 0, 'markingallocation' => 0, 'maxattempts' => -1, 'attemptreopenmethod' => 'none',
    'assignsubmission_onlinetext_enabled' => 1, 'assignsubmission_file_enabled' => 0, 'assignfeedback_comments_enabled' => 1,
]);
echo "HELD $courseid\n";
flush();
sleep(8);
$transaction->allow_commit();
echo "COMMITTED\n";
