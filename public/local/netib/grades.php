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
 * The user's own grades in all courses, or in one with a calculator for possible results.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('id', 0, PARAM_INT);
$course = $courseid ? get_course($courseid) : null;

require_login($course, false);
if (isguestuser()) {
    redirect(new \core\url('/'));
}
if ($course) {
    $context = \core\context\course::instance($course->id);
    if (has_capability('gradereport/grader:view', $context)) {
        redirect(new \core\url('/grade/report/grader/index.php', ['id' => $course->id]));
    }
    if (!is_enrolled($context, null, '', true) || !\local_netib\local\course_grades::can_view($course)) {
        throw new \moodle_exception('nopermissiontoviewgrades', 'error');
    }
} else {
    $PAGE->set_context(\core\context\user::instance($USER->id));
}

$PAGE->set_url('/local/netib/grades.php', $course ? ['id' => $course->id] : []);
$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string('grades') . ($course ? ': ' . format_string($course->fullname) : ''));
$PAGE->set_primary_active_tab($course ? 'netibcourses' : 'netibgrades');
if ($course) {
    \local_netib\output\course_menu::choose('grades');
}
$PAGE->set_secondary_navigation(false);
$PAGE->set_show_navigation_footer(false);

$page = new \local_netib\output\grades(
    now: \core\di::get(\core\clock::class)->time(),
    course: $course,
    iswhatif: optional_param('whatif', 0, PARAM_BOOL),
    guesses: optional_param_array('guess', [], PARAM_TEXT),
);
$renderer = $PAGE->get_renderer('core');
$html = $renderer->render_from_template(
    $course ? 'local_netib/grades_course' : 'local_netib/grades',
    $page->export_for_template($renderer),
);
\theme_netib\output\light_layout::check_filters($html);

echo $OUTPUT->header();
echo $html;
echo $OUTPUT->footer();
