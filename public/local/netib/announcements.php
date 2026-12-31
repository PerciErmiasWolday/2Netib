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
 * Announcements of one course, or of all courses of the reader.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\announcements;
use local_netib\output\course_page;
use local_netib\output\work_presenter;

$courseid = optional_param('id', 0, PARAM_INT);
$course = $courseid ? get_course($courseid) : null;
require_login($course, false);
if (isguestuser()) {
    redirect(new \core\url('/'));
}
$title = get_string($course ? 'announcements' : 'allannouncements', 'local_netib');
$url = new \core\url('/local/netib/announcements.php', $course ? ['id' => $course->id] : []);
if ($course) {
    course_page::open($course, 'announcements', $url, $title);
} else {
    $PAGE->set_context(\core\context\user::instance($USER->id));
    $PAGE->set_url($url);
    $PAGE->set_pagelayout('netib');
    $PAGE->set_title($title);
    $PAGE->set_primary_active_tab('netibdashboard');
    $PAGE->set_secondary_navigation(false);
}

$sections = $course ? \local_netib\local\homework::get_class_sections($course->id) : [];
$rows = array_map(static fn($one) => [
    'moment' => work_presenter::moment($one->time),
    'audience' => $sections[$one->groupid] ?? '',
] + (array) $one, announcements::latest($course ? [$course->id => $course] : enrol_get_my_courses(), 50));
$canannounce = $course && announcements::get_place($course);
course_page::show('local_netib/announcements', [
    'title' => $title,
    'rows' => $rows,
    'hasrows' => (bool) $rows,
    'iscourse' => (bool) $course,
    'addurl' => $canannounce ? (new \core\url('/local/netib/announce.php', ['id' => $course->id]))->out(false) : null,
    'allurl' => $course ? (new \core\url('/local/netib/announcements.php'))->out(false) : null,
]);
