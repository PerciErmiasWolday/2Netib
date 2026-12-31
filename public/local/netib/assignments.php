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
 * Every assignment across the user's courses.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

$courseid = optional_param('course', 0, PARAM_INT);
require_login(null, false);
if (isguestuser()) {
    redirect(new \core\url('/'));
}

// With one course chosen this is the list of that course, inside its menu.
$course = $courseid ? $DB->get_record('course', ['id' => $courseid]) : null;
if ($course && $course->id != SITEID && can_access_course($course, null, '', true)) {
    require_login($course, false);
    \local_netib\output\course_menu::choose('assignments');
} else {
    $courseid = 0;
    $PAGE->set_context(\core\context\user::instance($USER->id));
}
$PAGE->set_url('/local/netib/assignments.php', $courseid ? ['course' => $courseid] : []);
$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string('assignments', 'local_netib'));
$PAGE->set_primary_active_tab($courseid ? 'netibcourses' : 'netibassignments');
$PAGE->set_secondary_navigation(false);

$page = new \local_netib\output\assignments(
    now: \core\di::get(\core\clock::class)->time(),
    courseid: $courseid,
    show: optional_param('show', '', PARAM_ALPHA),
    search: trim(optional_param('q', '', PARAM_TEXT)),
    sort: optional_param('sort', '', PARAM_ALPHA),
);

echo $OUTPUT->header();
echo $OUTPUT->render_from_template('local_netib/assignments', $page->export_for_template($PAGE->get_renderer('core')));
echo $OUTPUT->footer();
