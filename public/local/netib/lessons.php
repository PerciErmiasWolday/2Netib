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
 * The units and lessons of a course.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\links;
use local_netib\local\outline;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$wanted = optional_param('unit', null, PARAM_INT);
require_login($course, false);
if (!links::supports($course)) {
    redirect(links::classic_course($course->id));
}
$url = new \core\url('/local/netib/lessons.php', ['id' => $course->id]);
course_page::open($course, 'lessons', $url, get_string('lessons', 'local_netib'));

$outline = new outline($course);
$units = $outline->get_units();
$open = $wanted !== null && isset($units[$wanted]) ? $wanted : ($outline->get_current()?->number ?? 0);
require_once($CFG->dirroot . '/course/lib.php');
course_view($PAGE->context, $open);

$presenter = new \local_netib\output\item_presenter($course, \core\di::get(\core\clock::class)->time());
$progress = $outline->get_progress();
$next = $outline->get_continuation();
$canmanage = has_capability('moodle/course:manageactivities', $PAGE->context);
course_page::show('local_netib/lessons', [
    'units' => array_values(array_map(static fn($unit) => $presenter->unit($outline, $unit, $open), $units)),
    'hasunits' => (bool) $units,
    'progress' => $progress->all
        ? ['text' => get_string('progress_course', 'local_netib', (array) $progress)] + (array) $progress : null,
    'continue' => $next && !$canmanage ? $presenter->row($next) : null,
    'contenturl' => $canmanage ? (new \core\url('/local/netib/content.php', ['id' => $course->id]))->out(false) : null,
    'previewurl' => \local_netib\output\parts::student_view_url($PAGE->context, $url),
    'sesskey' => sesskey(),
], true);
