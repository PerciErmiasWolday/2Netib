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
 * The home page of a course.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\links;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
require_login($course, false);
if (!links::supports($course)) {
    redirect(links::classic_course($course->id));
}
course_page::open($course, 'home', links::course($course->id), '');
require_once($CFG->dirroot . '/course/lib.php');
course_view($PAGE->context);

$page = new \local_netib\output\course_home($course, \core\di::get(\core\clock::class)->time());
course_page::show('local_netib/course_home', $page->export_for_template($PAGE->get_renderer('core')), true);
