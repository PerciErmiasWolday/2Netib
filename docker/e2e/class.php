<?php
// Sets one assignment for sections 9A and 9B and hands in two photographed pages for each student, through the same code as the
// website. Read by session.js, which pipes it into PHP. Prints the course module id.
define('CLI_SCRIPT', true);
require('/var/www/html/public/config.php');
if (getenv('NETIB_ENV') !== 'development') {
    exit(1);
}
require_once($CFG->dirroot . '/course/lib.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

use local_netib\local\handin;
use local_netib\local\homework;

$course = $DB->get_record('course', ['fullname' => 'Grade 9 Mathematics'], '*', MUST_EXIST);
\core\session\manager::set_user(core_user::get_user_by_username('teacher01'));
$data = homework::get_defaults($course, time());
$data->name = 'Homework check class of 50';
$data->instructions = 'Answer both questions.';
$data->grade = 20;
$data->classsections = array_keys(array_filter(homework::get_class_sections($course->id),
    static fn($section) => preg_match('/9[AB]$/', is_object($section) ? $section->name : $section)));
$cm = homework::create($course, $data);

$pages = [];
foreach ([1, 2] as $number) {
    $image = imagecreatetruecolor(1500, 2000);
    imagefill($image, 0, 0, imagecolorallocate($image, 244, 240, 228));
    $ink = imagecolorallocate($image, 30, 40, 110);
    imagesetthickness($image, 5);
    for ($line = 0; $line < 14; $line++) {
        for ($x = 150; $x < 1300; $x += 45) {
            imagearc($image, $x, 220 + $line * 120, 40, 50 + ($x * $line * $number) % 40, 0, 300, $ink);
        }
    }
    ob_start();
    imagejpeg($image, null, 80);
    $pages["page$number.jpg"] = ob_get_clean();
}
[$course, $cminfo] = get_course_and_cm_from_cmid($cm->id, 'assign');
$students = [];
foreach ($data->classsections as $groupid) {
    foreach (groups_get_members($groupid, 'u.*') as $user) {
        if (str_starts_with($user->username, 'student')) {
            $students[$user->id] = $user;
        }
    }
}
foreach ($students as $student) {
    \core\session\manager::set_user($student);
    $handin = new handin(new assign($cminfo->context, $cminfo, $course));
    $draftid = $handin->prepare_draft();
    foreach ($pages as $name => $content) {
        get_file_storage()->create_file_from_string([
            'contextid' => \core\context\user::instance($student->id)->id, 'component' => 'user', 'filearea' => 'draft',
            'itemid' => $draftid, 'filepath' => '/', 'filename' => $name,
        ], $content . $student->username);
    }
    if ($errors = $handin->save($draftid, array_keys($pages), '', true, 0)) {
        exit(implode(' ', $errors));
    }
}
echo json_encode(['cmid' => (int) $cm->id, 'students' => count($students)]);
