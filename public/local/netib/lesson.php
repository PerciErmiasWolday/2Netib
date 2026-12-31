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
 * One lesson: a text, a file or a link, with what comes before and after it.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\links;
use local_netib\output\course_page;

$cmid = required_param('id', PARAM_INT);
[$course, $cm] = get_course_and_cm_from_cmid($cmid);
require_login($course, false, $cm);
if (!in_array($cm->modname, ['page', 'resource', 'url'], true) || !links::supports($course)) {
    redirect($cm->url ? new \core\url($cm->url, ['classic' => 1]) : links::classic_course($course->id));
}
require_capability("mod/$cm->modname:view", $cm->context);
$url = new \core\url('/local/netib/lesson.php', ['id' => $cm->id]);
course_page::open($course, 'lessons', $url, $cm->get_formatted_name());

require_once($CFG->libdir . '/completionlib.php');
$done = optional_param('done', null, PARAM_BOOL);
if ($done !== null && data_submitted() && confirm_sesskey()) {
    // Only where the teacher lets students tick things off themselves. Everything else is decided by Moodle.
    $completion = new completion_info($course);
    if ($completion->is_enabled($cm) == COMPLETION_TRACKING_MANUAL && $completion->is_tracked_user($USER->id)) {
        $completion->update_state($cm, $done ? COMPLETION_COMPLETE : COMPLETION_INCOMPLETE);
    }
    redirect($url);
}

$page = new \local_netib\output\lesson($course, $cm, \core\di::get(\core\clock::class)->time());
$page->record_view();
\theme_netib\output\light_layout::add_scripts('/local/netib/js/lesson.js');
course_page::show('local_netib/lesson', $page->export_for_template($PAGE->get_renderer('core')), true);
