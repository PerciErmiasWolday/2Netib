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
 * Grading: the list of everybody's work on an assignment and, with userid, one student's work with its grade.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');
require_once($CFG->dirroot . '/mod/assign/locallib.php');

use local_netib\local\grader;
use local_netib\local\roster;
use local_netib\local\scope;

$cmid = required_param('id', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
$group = optional_param('group', null, PARAM_INT);
$show = optional_param('show', '', PARAM_ALPHA);
$action = optional_param('action', '', PARAM_ALPHA);
$isajax = optional_param('ajax', 0, PARAM_BOOL);

[$course, $cm] = get_course_and_cm_from_cmid($cmid, 'assign');
require_login($course, false, $cm);
$context = $cm->context;
if (!has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades'], $context)) {
    require_capability('mod/assign:viewgrades', $context);
}

$now = \core\di::get(\core\clock::class)->time();
$assign = new assign($context, $cm, $course);
$scope = scope::resolve($context, $course->id, $group);
$roster = new roster($assign, $scope, $now);
$show = in_array($show, roster::FILTERS, true) ? $show
    : ($userid || $roster->filter('tograde') ? 'tograde' : 'all');
$listurl = new \core\url('/local/netib/grading.php', ['id' => $cm->id, 'group' => $scope->selected]);
$errortext = '';
$input = null;

$PAGE->set_url($listurl, $userid ? ['userid' => $userid, 'show' => $show] : ['show' => $show]);
$PAGE->set_pagelayout('netib');
$PAGE->set_title(format_string($cm->name, true, ['context' => $context]));
$PAGE->set_primary_active_tab('netibcourses');
$PAGE->set_secondary_navigation(false);
$PAGE->set_show_navigation_footer(false);

// After the homework form.
$notice = [
    'changes' => 'homeworksaved', 'published' => 'homeworkcreated', 'unpublished' => 'homeworksavedunpublished',
][optional_param('saved', '', PARAM_ALPHA)] ?? null;
if ($notice) {
    \core\notification::success(get_string($notice, 'local_netib'));
}

if ($action === 'release' && data_submitted() && confirm_sesskey()) {
    $count = (new grader($assign))->release(\local_netib\output\submissions::get_held($assign, $roster));
    redirect(
        $listurl,
        get_string('gradesreleased', 'local_netib', $count),
        null,
        \core\output\notification::NOTIFY_SUCCESS,
    );
}

if ($userid) {
    // Somebody outside the reader's sections is treated like somebody who does not exist.
    if (!isset($roster->students[$userid])) {
        throw new \moodle_exception('error_notinscope', 'local_netib', $listurl);
    }
    $grader = new grader($assign);
    if (!$grader->is_supported() || optional_param('classic', 0, PARAM_BOOL)) {
        // With a filter left from an earlier visit, Moodle's page would open another student without saying so.
        set_user_preference('assign_filter', '');
        redirect(new \core\url('/mod/assign/view.php', [
            'id' => $cm->id, 'action' => 'grader', 'userid' => $userid, 'group' => max(0, $scope->selected),
        ]));
    }
    if (in_array($action, ['save', 'next']) && data_submitted() && confirm_sesskey()) {
        $input = (object) [
            'grade' => optional_param('grade', '', PARAM_RAW_TRIMMED),
            'comment' => optional_param('comment', null, PARAM_RAW),
            'criteria' => optional_param_array('criterion', [], PARAM_INT),
            'remarks' => optional_param_array('remark', [], PARAM_TEXT),
            'workflowstate' => optional_param('workflowstate', null, PARAM_ALPHA),
            'addattempt' => optional_param('addattempt', 0, PARAM_BOOL),
            'token' => required_param('token', PARAM_ALPHANUM),
        ];
        $result = $grader->save($userid, $input);
        $target = new \core\url($listurl, ['userid' => $userid, 'show' => $show]);
        if (!$result->error && $action === 'next') {
            // Counted again: somebody else may have graded meanwhile.
            $next = (new roster($assign, $scope, $now))->next($show, $userid);
            $target = $next ? new \core\url($listurl, ['userid' => $next, 'show' => $show])
                : new \core\url($listurl, ['finished' => 1]);
        }
        if ($isajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                'ok' => !$result->error,
                'error' => $result->error,
                'isconflict' => $result->isconflict,
                'token' => $grader->get_token($userid),
                'time' => userdate(time(), get_string('strftimetime24', 'langconfig')),
                'url' => $target->out(false),
                'reload' => (bool) $input->addattempt,
            ]);
            die;
        }
        if (!$result->error) {
            redirect($target, get_string('gradesaved', 'local_netib'), null, \core\output\notification::NOTIFY_SUCCESS);
        }
        $errortext = $result->error;
    }
}

$renderer = $PAGE->get_renderer('core');
if ($userid) {
    $PAGE->add_body_class('nb-workspace');
    \theme_netib\output\light_layout::add_scripts('/local/netib/js/grading.js');
    $page = new \local_netib\output\workspace(
        assign: $assign,
        grader: $grader,
        roster: $roster,
        scope: $scope,
        show: $show,
        userid: $userid,
        attempt: optional_param('attempt', null, PARAM_INT),
        input: $input,
        error: $errortext,
    );
    $data = $page->export_for_template($renderer);
    \theme_netib\output\light_layout::check_filters($data['answer']);
    $html = $renderer->render_from_template('local_netib/workspace', $data);
} else {
    $page = new \local_netib\output\submissions(
        assign: $assign,
        roster: $roster,
        scope: $scope,
        show: $show,
        search: trim(optional_param('q', '', PARAM_TEXT)),
        isfinished: optional_param('finished', 0, PARAM_BOOL),
    );
    $html = $renderer->render_from_template('local_netib/submissions', $page->export_for_template($renderer));
}

echo $OUTPUT->header();
echo $html;
echo $OUTPUT->footer();
