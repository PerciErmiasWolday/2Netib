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
 * The courses of the reader. With panel=1 only the list, for the panel that opens beside another page.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\my_courses;

$ispanel = optional_param('panel', 0, PARAM_BOOL);
$favourite = optional_param('favourite', 0, PARAM_INT);

require_login(null, false, null, !$ispanel, $ispanel);
if (isguestuser()) {
    redirect(new \core\url('/'));
}
$PAGE->set_context(\core\context\user::instance($USER->id));
$PAGE->set_url('/local/netib/courses.php');

if ($favourite && data_submitted() && confirm_sesskey()) {
    if (isset(my_courses::get_all()[$favourite])) {
        my_courses::set_favourite($favourite, required_param('on', PARAM_BOOL));
    }
    if (!$ispanel) {
        redirect($PAGE->url);
    }
}

$page = new \local_netib\output\courses(
    search: trim(optional_param('q', '', PARAM_TEXT)),
    ispanel: $ispanel,
    currentid: optional_param('current', 0, PARAM_INT),
);
if ($ispanel) {
    header('Cache-Control: private, no-store');
    $renderer = $PAGE->get_renderer('core');
    echo $renderer->render_from_template('local_netib/courses_panel', $page->export_for_template($renderer));
    die;
}

$PAGE->set_pagelayout('netib');
$PAGE->set_title(get_string('courses'));
$PAGE->set_primary_active_tab('netibcourses');
$PAGE->set_secondary_navigation(false);
\local_netib\output\course_page::show('local_netib/courses', $page->export_for_template($PAGE->get_renderer('core')));
