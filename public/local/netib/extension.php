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
 * A teacher gives one student more time.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\roster;
use local_netib\local\scope;
use local_netib\output\course_page;
use local_netib\output\homework;

[$course, $cm] = get_course_and_cm_from_cmid(required_param('id', PARAM_INT), 'assign');
$userid = required_param('userid', PARAM_INT);
require_login($course, false, $cm);
$url = new \core\url('/local/netib/extension.php', ['id' => $cm->id, 'userid' => $userid]);
$listurl = new \core\url('/local/netib/grading.php', [
    'id' => $cm->id, 'group' => optional_param('group', scope::MINE, PARAM_INT), 'show' => 'all',
]);
course_page::open($course, 'assignments', $url, get_string('givemoretime', 'local_netib'));
require_capability('mod/assign:grantextension', $cm->context);
require_once($CFG->dirroot . '/mod/assign/locallib.php');

$assign = new assign($cm->context, $cm, $course);
$now = \core\di::get(\core\clock::class)->time();
$scope = scope::resolve($cm->context, $course->id, scope::EVERYONE);
$student = (new roster($assign, $scope, $now))->students[$userid] ?? null;
if (!$student) {
    throw new \moodle_exception('error_notinscope', 'local_netib', $listurl);
}
$flags = $assign->get_user_flags($userid, false);
$current = $flags ? (int) $flags->extensionduedate : 0;
$deadline = (new \local_netib\local\deadlines([$assign->get_instance()->id => $assign->get_instance()], [$userid]))
    ->get($assign->get_instance()->id, $userid);

$error = '';
$until = $current;
if (data_submitted() && confirm_sesskey()) {
    $isremoved = optional_param('action', '', PARAM_ALPHA) === 'remove';
    $until = $isremoved ? 0 : homework::read_moment('until');
    if (!$isremoved && $until <= $now) {
        $error = get_string('error_extension', 'local_netib');
    } else if ($assign->save_user_extension($userid, $until ?: null)) {
        redirect($listurl, get_string($isremoved ? 'extensionremoved' : 'extensionsaved', 'local_netib', [
            'name' => $student->name, 'time' => $until ? \local_netib\output\work_presenter::moment($until) : '',
        ]), null, \core\output\notification::NOTIFY_SUCCESS);
    } else {
        // Moodle refuses a date before the deadline or before the homework opens.
        $error = get_string('error_extensionearly', 'local_netib');
    }
}
course_page::show('local_netib/extension', [
    'action' => $url->out(false),
    'group' => optional_param('group', scope::MINE, PARAM_INT),
    'sesskey' => sesskey(),
    'student' => $student->name,
    'name' => $cm->get_formatted_name(['escape' => false]),
    'due' => $assign->get_instance($userid)->duedate
        ? \local_netib\output\work_presenter::moment((int) $assign->get_instance($userid)->duedate) : '',
    'current' => $current ? \local_netib\output\work_presenter::moment($current) : '',
    'until' => homework::moment($until ?: max($now, (int) $deadline->duedate) + 2 * DAYSECS, '23:59'),
    'error' => $error,
    'listurl' => $listurl->out(false),
]);
