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

/**
 * The teachers and students of a course.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\contact;
use local_netib\local\homework;
use local_netib\local\links;
use local_netib\local\scope;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$group = optional_param('group', null, PARAM_INT);
$search = trim(optional_param('q', '', PARAM_TEXT));
require_login($course, false);
$url = new \core\url('/local/netib/people.php', ['id' => $course->id]);
course_page::open($course, 'people', $url, get_string('people', 'local_netib'));
course_require_view_participants($PAGE->context);

$context = $PAGE->context;
$isstaff = has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades', 'moodle/course:enrolreview'], $context);
$sections = homework::get_class_sections($course->id);
$scope = scope::resolve($context, $course->id, $group);
$students = get_enrolled_users($context, 'mod/assign:submit', 0, 'u.*', null, 0, 0, true);
if ($isstaff) {
    $students = $scope->filter($students);
} else if ($sections && groups_get_course_groupmode($course) == SEPARATEGROUPS) {
    // Where sections are separate, classmates are the people of the reader's own section.
    $mine = groups_get_user_groups($course->id, $USER->id)[0];
    $students = array_filter($students, static fn($student) => array_intersect(
        $mine,
        groups_get_user_groups($course->id, $student->id)[0],
    ));
}
$teachers = array_diff_key(get_enrolled_users($context, 'mod/assign:grade', 0, 'u.*', null, 0, 0, true), $students);

$viewfull = has_capability('moodle/site:viewfullnames', $context);
$canwrite = !empty($CFG->messaging) && has_capability('moodle/site:sendmessage', \core\context\system::instance());
$groups = $DB->get_records_sql('SELECT m.id, m.userid, m.groupid FROM {groups_members} m JOIN {groups} g ON g.id = m.groupid
    WHERE g.courseid = ? ORDER BY g.name', [$course->id]);
$membership = [];
foreach ($groups as $one) {
    $membership[$one->userid][] = $sections[$one->groupid] ?? '';
}
$export = static function (array $people, string $links) use ($viewfull, $course, $search, $membership, $USER): array {
    $rows = [];
    foreach ($people as $person) {
        $name = fullname($person, $viewfull);
        if ($search !== '' && !str_contains(\core_text::strtolower($name), \core_text::strtolower($search))) {
            continue;
        }
        $rows[] = [
            'name' => $name,
            'initials' => \core_user::get_initials($person),
            'sections' => implode(', ', array_unique($membership[$person->id] ?? [])),
            'url' => (new \core\url('/user/view.php', ['id' => $person->id, 'course' => $course->id]))->out(false),
            'contacturl' => match (true) {
                $links === '' || $person->id == $USER->id => null,
                default => links::contact($course->id, 0, ['to' => $person->id])->out(false),
            },
        ];
    }
    return $rows;
};
$cangrade = contact::is_staff($course);
$mine = !$canwrite || $cangrade ? [] : contact::get_teachers($course);
$teacherrows = [...$export(array_intersect_key($teachers, $mine), 'contact'), ...$export(array_diff_key($teachers, $mine), '')];
$studentrows = $export($students, $canwrite && $cangrade ? 'contact' : '');

$scopes = [];
foreach ($isstaff ? $scope->options : [] as $value => $label) {
    $scopes[] = ['value' => $value, 'label' => $label, 'isselected' => $value === $scope->selected];
}
course_page::show('local_netib/people', [
    'id' => $course->id,
    'teachers' => $teacherrows,
    'hasteachers' => (bool) $teacherrows,
    'students' => $studentrows,
    'hasstudents' => (bool) $studentrows,
    'studentcount' => count($studentrows),
    'scopes' => $scopes,
    'hasscopes' => count($scopes) > 1,
    'search' => $search,
    'writeurl' => $canwrite && $cangrade
        ? links::contact($course->id, 0, ['group' => $scope->selected])->out(false) : null,
    'manageurl' => has_capability('moodle/course:enrolreview', $context)
        ? (new \core\url('/user/index.php', ['id' => $course->id]))->out(false) : null,
]);
