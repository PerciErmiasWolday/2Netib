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
 * The forums of a course, apart from its announcements.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\announcements;
use local_netib\output\course_page;
use local_netib\output\work_presenter;

$course = get_course(required_param('id', PARAM_INT));
require_login($course, false);
$url = new \core\url('/local/netib/discussions.php', ['id' => $course->id]);
course_page::open($course, 'discussions', $url, get_string('discussions', 'local_netib'));
require_once($CFG->dirroot . '/mod/forum/lib.php');

$news = announcements::forum_ids($course->id);
$forums = [];
foreach (\local_netib\local\course_activities::visible($course, 'forum') as $instance => $cm) {
    if (in_array($instance, $news)) {
        continue;
    }
    $latest = [];
    // Moodle applies the rules about groups and times.
    foreach (forum_get_discussions($cm, 'd.timemodified DESC', false, -1, 3, false, -1, 0, 0) as $post) {
        $latest[] = [
            'name' => format_string($post->name, true, ['context' => $cm->context, 'escape' => false]),
            'author' => fullname($post, has_capability('moodle/site:viewfullnames', $cm->context)),
            'moment' => work_presenter::moment((int) $post->timemodified),
            'url' => (new \core\url('/mod/forum/discuss.php', ['d' => $post->discussion]))->out(false),
        ];
    }
    $forums[] = [
        'name' => $cm->get_formatted_name(['escape' => false]),
        'url' => $cm->url->out(false),
        'latest' => $latest,
        'haslatest' => (bool) $latest,
    ];
}
course_page::show('local_netib/discussions', ['forums' => $forums, 'hasforums' => (bool) $forums]);
