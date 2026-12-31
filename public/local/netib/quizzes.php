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
 * The quizzes and tests of a course.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\output\course_page;
use local_netib\output\work_presenter;

$course = get_course(required_param('id', PARAM_INT));
require_login($course, false);
$url = new \core\url('/local/netib/quizzes.php', ['id' => $course->id]);
course_page::open($course, 'quizzes', $url, get_string('quizzes', 'local_netib'));
$now = \core\di::get(\core\clock::class)->time();

$cms = \local_netib\local\course_activities::visible($course, 'quiz');
$isstaff = has_capability('mod/quiz:viewreports', $PAGE->context);
$grades = $isstaff ? [] : \local_netib\local\visible_grades::get([$course->id => $course], 'quiz', array_keys($cms));
$waiting = $isstaff ? \local_netib\local\quiz_work::count_to_grade($course, $cms) : [];
$attempts = !$isstaff && $cms ? $DB->get_records_sql(
    'SELECT quiz, MAX(CASE WHEN timefinish > 0 THEN 1 ELSE 0 END) AS finished
       FROM {quiz_attempts} WHERE userid = ? AND preview = 0 AND quiz '
        . ($in = $DB->get_in_or_equal(array_keys($cms)))[0] . ' GROUP BY quiz',
    [$USER->id, ...$in[1]],
) : [];

$rows = [];
foreach ($cms as $instance => $cm) {
    $opens = (int) ($cm->customdata['timeopen'] ?? 0);
    $closes = (int) ($cm->customdata['timeclose'] ?? 0);
    $isfinished = !empty($attempts[$instance]->finished);
    $key = match (true) {
        $isfinished => 'done',
        isset($attempts[$instance]) => 'started',
        $opens > $now => 'notopen',
        $closes && $closes <= $now => 'missed',
        default => 'todo',
    };
    $rows[] = [
        'name' => $cm->get_formatted_name(['escape' => false]),
        'url' => $cm->url->out(false),
        'grade' => $grades[$instance]->text ?? null,
        'opens' => $opens > $now ? get_string('openson', 'local_netib', work_presenter::moment($opens)) : '',
        'closes' => $closes ? get_string(
            $closes > $now ? 'closeson' : 'closedon',
            'local_netib',
            work_presenter::moment($closes),
        ) : '',
        'ishidden' => !$cm->visible,
        'status' => $isstaff ? null : ['label' => isset($grades[$instance]->text)
            ? get_string('status_graded', 'local_netib') : get_string("quiz_$key", 'local_netib')] + ['style' => match ($key) {
                'done' => 'done',
                'started' => 'partial',
                'missed' => 'urgent',
                'notopen' => 'closed',
                default => 'open',
            }],
        'action' => $isstaff ? null : get_string(match ($key) {
            'done' => 'action_viewresult',
            'started' => 'quiz_continue',
            'todo' => 'quiz_start',
            default => 'action_viewdetails',
        }, 'local_netib'),
        'isprimary' => in_array($key, ['started', 'todo']),
        'tograde' => empty($waiting[$instance]) ? null : [
            'label' => get_string('count_tograde', 'local_netib', $waiting[$instance]),
            'url' => (new \core\url('/mod/quiz/report.php', ['id' => $cm->id, 'mode' => 'grading']))->out(false),
        ],
        'time' => $closes ?: ($opens ?: PHP_INT_MAX),
        'isover' => $isfinished || ($closes && $closes <= $now),
    ];
}
// What is still to come first, by date; then what is over, the latest first.
usort($rows, static fn($a, $b) => $a['isover'] <=> $b['isover']
    ?: ($a['isover'] ? $b['time'] <=> $a['time'] : $a['time'] <=> $b['time']));

course_page::show('local_netib/quizzes', [
    'rows' => $rows,
    'hasrows' => (bool) $rows,
    'addurl' => has_capability('moodle/course:manageactivities', $PAGE->context) ? (new \core\url('/course/modedit.php', [
        'add' => 'quiz', 'course' => $course->id, 'section' => 0, 'return' => 0,
    ]))->out(false) : null,
]);
