<?php
// Prepares sections.js: homework for sections 9A and 9B of Mathematics, handed in by one student of each and graded.
// Every text that belongs to a student carries a marker, so a leak is easy to recognise. Read by sections.js, which pipes it
// into PHP.
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
require_once($CFG->dirroot . '/mod/assign/locallib.php');
require_once($CFG->dirroot . '/comment/lib.php');

use local_netib\local\grader;
use local_netib\local\handin;
use local_netib\local\homework;

$course = $DB->get_record('course', ['shortname' => 'MATH9'], '*', MUST_EXIST);
$teacher = core_user::get_user_by_username('teacher01');
\core\session\manager::set_user($teacher);
$run = $argv[1];
$data = homework::get_defaults($course, time());
$data->name = "Homework check sections $run";
$data->instructions = 'Only for the browser checks.';
$data->grade = 20;
$data->accepttext = 1;
$data->classsections = array_keys(array_filter(homework::get_class_sections($course->id),
    static fn($section) => preg_match('/9[AB]$/', is_object($section) ? $section->name : $section)));
$cmid = homework::create($course, $data)->id;
[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');

$result = ['course' => (int) $course->id, 'cmid' => (int) $cmid, 'contextid' => $cm->context->id, 'assignid' => (int) $cm->instance];
foreach (homework::get_class_sections($course->id) as $groupid => $name) {
    if (!in_array($groupid, $data->classsections)) {
        continue;
    }
    $letter = substr(is_object($name) ? $name->name : $name, -1);
    $members = array_filter(groups_get_members($groupid, 'u.*'), static fn($user) => str_starts_with($user->username, 'student'));
    // The first of the section, because Moodle's list shows ten students at a time.
    usort($members, static fn($a, $b) => $a->username <=> $b->username);
    $student = $members[0];
    $marker = "SECRET$letter$run";

    \core\session\manager::set_user($student);
    $handin = new handin(new assign($cm->context, $cm, $course));
    $draftid = $handin->prepare_draft();
    $image = imagecreatetruecolor(60, 80);
    ob_start();
    imagejpeg($image);
    get_file_storage()->create_file_from_string([
        'contextid' => \core\context\user::instance($student->id)->id, 'component' => 'user', 'filearea' => 'draft',
        'itemid' => $draftid, 'filepath' => '/', 'filename' => 'page.jpg',
    ], ob_get_clean() . $marker);
    if ($errors = $handin->save($draftid, ['page.jpg'], "Answer $marker", true, 0)) {
        exit(implode(' ', $errors));
    }

    \core\session\manager::set_user($teacher);
    $assign = new assign($cm->context, $cm, $course);
    $grader = new grader($assign);
    $grader->save($student->id, (object) ['grade' => '13', 'comment' => "Comment $marker", 'criteria' => [], 'remarks' => [],
        'workflowstate' => null, 'addattempt' => false, 'token' => $grader->get_token($student->id)]);
    $grade = $assign->get_user_grade($student->id, false);
    $submission = $assign->get_user_submission($student->id, false);
    // Moodle keeps a corrected file and pictures for annotation under the number of the grade.
    foreach (['assignfeedback_file' => 'feedback_files', 'assignfeedback_editpdf' => 'pages'] as $component => $area) {
        get_file_storage()->create_file_from_string(['contextid' => $cm->context->id, 'component' => $component,
            'filearea' => $area, 'itemid' => $grade->id, 'filepath' => '/', 'filename' => 'corrected.txt'], "Corrected $marker");
    }
    $files = get_file_storage()->get_area_files($cm->context->id, 'assignsubmission_file', 'submission_files', $submission->id, '', false);
    $result['students'][$letter] = ['id' => (int) $student->id, 'username' => $student->username, 'name' => fullname($student),
        'marker' => $marker, 'photo' => reset($files)->get_filename(),
        'submission' => (int) $submission->id, 'grade' => (int) $grade->id, 'group' => (int) $groupid];
}
$result['item'] = (int) $DB->get_field('grade_items', 'id', ['itemmodule' => 'assign', 'iteminstance' => $cm->instance]);
$assistant = core_user::get_user_by_username('assistant');
foreach (['assistant' => $assistant, 'teacher01' => $teacher] as $name => $user) {
    // Moodle remembers the last filter of its own list, which could hide the students these checks look for.
    unset_user_preference('assign_filter', $user);
    $result['filekeys'][$name] = get_user_key('core_files', $user->id);
}
echo json_encode($result);
