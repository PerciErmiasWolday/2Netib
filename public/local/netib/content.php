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
 * A teacher arranges the units and materials of a course.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require_once(__DIR__ . '/../../config.php');

use local_netib\local\homework;
use local_netib\local\links;
use local_netib\local\outline;
use local_netib\output\course_page;
use local_netib\output\item_presenter;

$course = get_course(required_param('id', PARAM_INT));
require_login($course, false);
if (!links::supports($course)) {
    redirect(links::classic_course($course->id));
}
$url = new \core\url('/local/netib/content.php', ['id' => $course->id]);
course_page::open($course, 'lessons', $url, get_string('managecontent', 'local_netib'));
require_capability('moodle/course:manageactivities', $PAGE->context);

$arrange = new \local_netib\local\arrange($course);
$action = optional_param('action', '', PARAM_ALPHA);
if ($action && data_submitted() && confirm_sesskey()) {
    $result = $arrange->run(
        action: $action,
        unitid: optional_param('unit', 0, PARAM_INT),
        cmid: optional_param('cm', 0, PARAM_INT),
        name: trim(optional_param('name', '', PARAM_TEXT)),
        text: optional_param('text', null, PARAM_RAW),
        target: optional_param('target', 0, PARAM_INT),
    );
    redirect(new \core\url($url, [], $result->anchor), $result->message, null, $result->iserror
        ? \core\output\notification::NOTIFY_ERROR : \core\output\notification::NOTIFY_SUCCESS);
}

$outline = new outline($course);
$units = $outline->get_units();
$names = array_values(array_map(static fn($unit) => ['id' => $unit->id, 'name' => $unit->name], $units));
$context = $PAGE->context;
$canmove = has_capability('moodle/course:movesections', $context);
$canupdate = has_capability('moodle/course:update', $context);
$canhide = has_capability('moodle/course:activityvisibility', $context);
$canhideunits = has_capability('moodle/course:sectionvisibility', $context);
$last = $units ? max(array_keys($units)) : 0;

$rows = [];
foreach ($units as $unit) {
    $form = static fn(string $type) => (new \core\url('/local/netib/material.php', [
        'id' => $course->id, 'type' => $type, 'unit' => $unit->number,
    ]))->out(false);
    $items = [];
    foreach ($unit->items as $index => $item) {
        $edit = match (true) {
            $item->kind === 'activity' && in_array($item->cm->modname, \local_netib\local\material::TYPES)
                => new \core\url('/local/netib/material.php', ['edit' => $item->cmid]),
            $item->cm->modname === 'assign' && homework::can_create($course)
                => new \core\url('/local/netib/homework.php', ['edit' => $item->cmid]),
            default => new \core\url('/course/modedit.php', ['update' => $item->cmid, 'return' => 0]),
        };
        $items[] = [
            'cmid' => $item->cmid,
            'name' => $item->kind === 'text' ? shorten_text(trim(html_to_text($item->text, 0, false)), 60) : $item->name,
            'url' => $item->url?->out(false),
            'type' => item_presenter::type($item->cm),
            'ishidden' => $item->ishidden,
            'lock' => trim(strip_tags($item->lock)),
            'editurl' => $edit->out(false),
            'isfirst' => $index === 0,
            'islast' => $index === count($unit->items) - 1,
            'canhide' => $canhide,
            'units' => array_values(array_filter($names, static fn($one) => $one['id'] !== $unit->id)),
        ];
    }
    $rows[] = [
        'id' => $unit->id,
        'number' => $unit->number,
        'name' => $unit->name,
        'summary' => $unit->summary,
        'issummaryplain' => \local_netib\local\plain_text::is_plain($unit->summary),
        'summarytext' => \local_netib\local\plain_text::from_html($unit->summary),
        'ishidden' => $unit->ishidden,
        'iscurrent' => $unit->iscurrent,
        'items' => $items,
        'hasitems' => (bool) $items,
        'texturl' => $form('text'),
        'fileurl' => $form('file'),
        'linkurl' => $form('link'),
        'homeworkurl' => homework::can_create($course) ? (new \core\url('/local/netib/homework.php', [
            'course' => $course->id, 'topic' => $unit->number,
        ]))->out(false) : null,
        'reuseurl' => (new \core\url('/local/netib/reuse.php', ['id' => $course->id, 'unit' => $unit->number]))->out(false),
        'quizurl' => (new \core\url('/course/modedit.php', [
            'add' => 'quiz', 'course' => $course->id, 'section' => $unit->number, 'return' => 0,
        ]))->out(false),
        'canupdate' => $canupdate,
        'canmoveup' => $canmove && $unit->number > 1,
        'canmovedown' => $canmove && $unit->number && $unit->number < $last,
        'canhide' => $canhideunits && $unit->number,
        'cansetcurrent' => $unit->number && !$unit->iscurrent && $course->format === 'topics'
            && has_capability('moodle/course:setcurrentsection', $context),
        'candelete' => $unit->number && !$items && $canupdate,
    ];
}

course_page::show('local_netib/content', [
    'id' => $course->id,
    'courseid' => $course->id,
    'sesskey' => sesskey(),
    'units' => $rows,
    'canadd' => $canupdate,
    'previewurl' => \local_netib\output\parts::student_view_url(
        $context,
        new \core\url('/local/netib/lessons.php', ['id' => $course->id]),
    ),
    'classicurl' => (new \core\url('/course/view.php', [
        'id' => $course->id, 'sesskey' => sesskey(), 'edit' => 1,
    ]))->out(false),
    'lessonsurl' => (new \core\url('/local/netib/lessons.php', ['id' => $course->id]))->out(false),
], true);
