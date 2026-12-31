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

namespace local_netib\output;

use local_netib\local\grader;
use local_netib\local\roster;
use local_netib\local\scope;

/**
 * Everybody's work on one assignment, for the teacher.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class submissions implements \core\output\renderable, \core\output\templatable {
    /**
     * Constructor.
     *
     * @param \assign $assign
     * @param roster $roster
     * @param scope $scope
     * @param string $show Filter of the roster.
     * @param string $search Part of a name.
     * @param bool $isfinished The teacher has just graded the last one.
     */
    public function __construct(
        /** @var \assign The assignment. */
        private readonly \assign $assign,
        /** @var roster Students in scope. */
        private readonly roster $roster,
        /** @var scope Sections in view. */
        private readonly scope $scope,
        /** @var string Filter of the roster. */
        private readonly string $show,
        /** @var string Part of a name. */
        private readonly string $search,
        /** @var bool The teacher has just graded the last one. */
        private readonly bool $isfinished,
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $cm = $this->assign->get_course_module();
        $course = $this->assign->get_course();
        $context = $this->assign->get_context();
        $instance = $this->assign->get_instance();
        $counts = $this->roster->counts();
        $cangrade = has_capability('mod/assign:grade', $context);
        $canextend = has_capability('mod/assign:grantextension', $context);
        $base = ['id' => $cm->id];
        $page = static fn(array $params = []) => (new \core\url('/local/netib/grading.php', $base + $params))->out(false);
        $core = static fn(array $params) => (new \core\url('/mod/assign/view.php', ['id' => $cm->id] + $params))->out(false);
        $group = $this->scope->selected;

        $students = $this->roster->filter($this->show);
        if ($this->search !== '') {
            $needle = \core_text::strtolower($this->search);
            $students = array_filter($students, static fn($one) => str_contains(\core_text::strtolower($one->name), $needle));
        }
        $rows = [];
        foreach ($students as $student) {
            $rows[] = [
                'name' => $student->name,
                'status' => work_presenter::status($student->state),
                'time' => $student->submitted ? work_presenter::moment($student->submitted) : '',
                'extended' => $student->extension ? work_presenter::moment($student->extension) : '',
                'grade' => attempt_presenter::grade($this->assign, $student->grade),
                'url' => $page(['userid' => $student->id, 'group' => $group, 'show' => $this->show]),
                'action' => get_string(match (true) {
                    !$cangrade => 'action_viewsubmission',
                    $student->group === 'tograde' => 'gradeaction',
                    default => 'openaction',
                }, 'local_netib'),
                'isprimary' => $cangrade && $student->group === 'tograde',
                'extendurl' => $canextend && $student->group === 'missing'
                    ? (new \core\url('/local/netib/extension.php', [
                        'id' => $cm->id, 'userid' => $student->id, 'group' => $this->scope->selected,
                    ]))->out(false) : null,
            ];
        }

        $tabs = [];
        foreach (roster::FILTERS as $filter) {
            $tabs[] = [
                'label' => get_string("rosterfilter_$filter", 'local_netib'),
                'count' => $counts[$filter],
                'iscurrent' => $filter === $this->show,
                'url' => $page(['show' => $filter, 'group' => $group] + ($this->search !== '' ? ['q' => $this->search] : [])),
            ];
        }
        $scopes = [];
        foreach ($this->scope->options as $id => $name) {
            $scopes[] = ['value' => $id, 'label' => $name, 'isselected' => $id === $group];
        }
        $first = $counts['tograde'] ? $this->roster->next('tograde') : 0;
        $canmanage = \local_netib\local\homework::can_create($course) && has_capability('moodle/course:manageactivities', $context);
        $held = $instance->markingworkflow && has_capability('mod/assign:releasegrades', $context)
            ? count(self::get_held($this->assign, $this->roster)) : 0;

        // The names behind anonymous work stay hidden, so nobody can be written to about it.
        $late = $counts['missing'] > 0;
        $canwrite = $cangrade && !empty($GLOBALS['CFG']->messaging) && !$this->assign->is_blind_marking()
            && $counts['missing'] + $counts['waiting'] > 0;

        return [
            'cmid' => $cm->id,
            'name' => format_string($instance->name, true, ['context' => $context, 'escape' => false]),
            'coursename' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'courseurl' => \local_netib\local\links::course($course->id)->out(false),
            'backurl' => (new \core\url('/local/netib/assignments.php', ['course' => $course->id]))->out(false),
            'due' => $this->describe_deadlines($instance),
            'isunpublished' => !$cm->visible,
            'scopename' => $this->scope->get_name(),
            'scopes' => $scopes,
            'hasscopes' => count($scopes) > 1,
            'group' => $group,
            'figures' => [
                ['label' => get_string('figure_submitted', 'local_netib'), 'value' => "{$counts['submitted']} / {$counts['all']}"],
                ['label' => get_string('rosterfilter_tograde', 'local_netib'), 'value' => $counts['tograde']],
                ['label' => get_string('rosterfilter_graded', 'local_netib'), 'value' => $counts['graded']],
                ['label' => get_string('rosterfilter_missing', 'local_netib'), 'value' => $counts['missing']],
            ],
            'writeurl' => $canwrite ? \local_netib\local\links::contact($course->id, $cm->id, [
                'group' => $group, 'audience' => $late ? 'overdue' : 'notsubmitted',
            ])->out(false) : null,
            'writelabel' => get_string($late ? 'writeoverdue' : 'writenotsubmitted', 'local_netib'),
            'isfinished' => $this->isfinished && !$counts['tograde'],
            'finished' => get_string('gradingfinished', 'local_netib', [
                'count' => $counts['graded'], 'scope' => $this->scope->get_name(),
            ]),
            'gradeurl' => $cangrade && $first ? $page(['userid' => $first, 'group' => $group, 'show' => 'tograde']) : null,
            'gradelabel' => get_string($counts['graded'] ? 'continuegrading' : 'startgrading', 'local_netib'),
            'tabs' => $tabs,
            'show' => $this->show,
            'search' => $this->search,
            'hasrows' => (bool) $rows,
            'rows' => $rows,
            'held' => $held ? get_string('heldgrades', 'local_netib', $held) : '',
            'canmanage' => $canmanage,
            'sesskey' => sesskey(),
            'editurl' => (new \core\url('/local/netib/homework.php', ['edit' => $cm->id]))->out(false),
            'previewurl' => (new \core\url('/local/netib/work.php', ['id' => $cm->id, 'preview' => 1]))->out(false),
            'gradebookurl' => has_capability('gradereport/grader:view', \core\context\course::instance($course->id))
                ? (new \core\url('/grade/report/grader/index.php', ['id' => $course->id]))->out(false) : null,
            'rubricurl' => has_capability('moodle/grade:managegradingforms', $context)
                ? (new \core\url('/grade/grading/manage.php', [
                    'contextid' => $context->id, 'component' => 'mod_assign', 'area' => 'submissions',
                ]))->out(false) : null,
            'classicurl' => $core(['action' => 'grading']),
        ];
    }

    /**
     * Students whose grade exists and is not released yet.
     *
     * @param \assign $assign
     * @param roster $roster
     * @return int[]
     */
    public static function get_held(\assign $assign, roster $roster): array {
        return array_keys(array_filter($roster->students, static fn($student) => $student->grade !== null
            && $assign->get_grading_status($student->id) !== ASSIGN_MARKING_WORKFLOW_STATE_RELEASED));
    }

    /**
     * The deadline, or the ones of the class sections that are shown when they have their own.
     *
     * @param \stdClass $instance The assignment.
     * @return string
     */
    private function describe_deadlines(\stdClass $instance): string {
        $names = \local_netib\local\homework::get_class_sections((int) $instance->course);
        $texts = [];
        foreach (\local_netib\local\homework::get_section_dates((int) $instance->id) as $id => $time) {
            if (isset($names[$id], $this->scope->options[$id])) {
                $texts[] = get_string('sectiondue', 'local_netib', [
                    'section' => $names[$id], 'time' => work_presenter::moment($time),
                ]);
            }
        }
        // The common deadline still counts for whoever has no other.
        $shown = array_intersect_key($names, $this->scope->options);
        if ($instance->duedate && (!$texts || count($texts) < count($shown))) {
            array_unshift($texts, work_presenter::moment((int) $instance->duedate));
        }
        return implode(' · ', $texts);
    }
}
