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
 * Everything that waits for a grade, in all courses of a teacher.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\course_activities;
use local_netib\local\quiz_work;
use local_netib\local\teacher_work;
use local_netib\output\work_presenter;

require_login(null, false);
if (isguestuser()) {
    redirect(new \core\url('/'));
}
$PAGE->set_context(\core\context\user::instance($USER->id));
$PAGE->set_url('/local/netib/marking.php');
$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string('grading', 'local_netib'));
$PAGE->set_primary_active_tab('netibgrading');
$PAGE->set_secondary_navigation(false);

$courses = array_filter(enrol_get_my_courses(['enablecompletion', 'showgrades']), static fn($course) => has_capability(
    'mod/assign:grade',
    \core\context\course::instance($course->id),
));
$now = \core\di::get(\core\clock::class)->time();
$items = array_values(array_filter(
    teacher_work::get_items($courses, $now, true),
    static fn($item) => $item->counts['tograde'] > 0,
));
$quizzes = [];
foreach ($courses as $course) {
    $cms = course_activities::visible($course, 'quiz');
    foreach (quiz_work::count_to_grade($course, $cms) as $instance => $count) {
        $quizzes[] = [
            'name' => $cms[$instance]->get_formatted_name(['escape' => false]),
            'coursename' => format_string($course->fullname, true, ['context' => $cms[$instance]->context, 'escape' => false]),
            'count' => get_string('count_tograde', 'local_netib', $count),
            'url' => (new \core\url('/mod/quiz/report.php', ['id' => $cms[$instance]->id, 'mode' => 'grading']))->out(false),
        ];
    }
}
\local_netib\output\course_page::show('local_netib/marking', [
    'items' => array_map(work_presenter::teacher_item(...), $items),
    'hasitems' => (bool) $items,
    'count' => array_sum(array_map(static fn($item) => $item->counts['tograde'], $items)),
    'quizzes' => $quizzes,
    'hasquizzes' => (bool) $quizzes,
    'isempty' => !$items && !$quizzes,
    'assignmentsurl' => (new \core\url('/local/netib/assignments.php'))->out(false),
]);
