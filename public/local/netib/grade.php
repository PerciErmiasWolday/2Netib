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
 * Opens the first student who is waiting for a grade.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

use local_netib\local\roster;
use local_netib\local\scope;

$cmid = required_param('id', PARAM_INT);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
require_login($course, false, $cm);
require_capability('mod/assign:grade', $cm->context);
$PAGE->set_url('/local/netib/grade.php', ['id' => $cm->id]);

$scope = scope::resolve($cm->context, $course->id);
$roster = new roster(new assign($cm->context, $cm, $course), $scope, \core\di::get(\core\clock::class)->time());
$userid = $roster->next('tograde');
$params = ['id' => $cm->id, 'group' => $scope->selected];
if ($userid) {
    redirect(new \core\url('/local/netib/grading.php', $params + ['userid' => $userid, 'show' => 'tograde']));
}
redirect(new \core\url('/local/netib/grading.php', $params), get_string('nothingtograde', 'local_netib'));
