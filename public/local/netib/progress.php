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
 * How every student of a class is getting on.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\links;
use local_netib\local\scope;
use local_netib\output\course_page;

$course = get_course(required_param('id', PARAM_INT));
$group = optional_param('group', null, PARAM_INT);
require_login($course, false);
$url = new \core\url('/local/netib/progress.php', ['id' => $course->id]);
course_page::open($course, 'people', $url, get_string('classprogress', 'local_netib'));
require_capability('mod/assign:viewgrades', $PAGE->context);

$scope = scope::resolve($PAGE->context, $course->id, $group);
$progress = new \local_netib\local\class_progress($course, $scope, \core\di::get(\core\clock::class)->time());
$rows = array_values(array_map(static fn($student) => [
    'name' => $student->name,
    'handedin' => "$student->handedin / $student->all",
    'missing' => $student->missing,
    'hasmissing' => $student->missing > 0,
    'lessons' => $progress->lessons ? "$student->lessons / $progress->lessons" : '',
    'contacturl' => links::contact($course->id, 0, ['to' => $student->id])->out(false),
], $progress->get_students()));

$scopes = [];
foreach ($scope->options as $value => $label) {
    $scopes[] = ['value' => $value, 'label' => $label, 'isselected' => $value === $scope->selected];
}
course_page::show('local_netib/progress', [
    'id' => $course->id,
    'scopename' => $scope->get_name(),
    'scopes' => $scopes,
    'hasscopes' => count($scopes) > 1,
    'rows' => $rows,
    'hasrows' => (bool) $rows,
    'haslessons' => $progress->lessons > 0,
    'canwrite' => !empty($CFG->messaging) && \local_netib\local\contact::is_staff($course),
    'reporturl' => $progress->lessons && has_capability('report/progress:view', $PAGE->context)
        ? (new \core\url('/report/progress/index.php', ['course' => $course->id]))->out(false) : null,
]);
