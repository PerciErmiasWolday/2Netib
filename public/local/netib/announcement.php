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
 * One announcement.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\announcements;
use local_netib\output\attempt_presenter;
use local_netib\output\course_page;
use local_netib\output\work_presenter;

$discussion = $DB->get_record('forum_discussions', ['id' => required_param('d', PARAM_INT)], '*', MUST_EXIST);
[$course, $cm] = get_course_and_cm_from_instance($discussion->forum, 'forum', $discussion->course);
require_login($course, false, $cm);
$classicurl = new \core\url('/mod/forum/discuss.php', ['d' => $discussion->id, 'classic' => 1]);
if (!in_array($discussion->forum, announcements::forum_ids($course->id))) {
    redirect($classicurl);
}
$url = announcements::url($discussion->id);
$one = announcements::read($discussion, $cm);
course_page::open($course, 'announcements', $url, s($one->subject));

$sections = \local_netib\local\homework::get_class_sections($course->id);
$files = attempt_presenter::files($one->files);
course_page::show('local_netib/announcement', [
    'subject' => $one->subject,
    'author' => $one->author,
    'moment' => work_presenter::moment($one->time),
    'audience' => $sections[$one->groupid] ?? get_string('everyoneincourse', 'local_netib'),
    'isscheduled' => $one->isscheduled,
    'message' => $one->message,
    'files' => $files,
    'hasfiles' => (bool) $files,
    'editurl' => $one->editurl?->out(false),
    'deleteurl' => $one->deleteurl?->out(false),
    'answers' => $one->answers ? get_string('answerscount', 'local_netib', $one->answers) : '',
    'classicurl' => $classicurl->out(false),
    'listurl' => (new \core\url('/local/netib/announcements.php', ['id' => $course->id]))->out(false),
], true);
