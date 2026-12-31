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

use local_netib\local\student_work;
use local_netib\local\teacher_work;

/**
 * The full assignment list, for students and for teachers, with filters that work without scripts.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class assignments implements \core\output\renderable, \core\output\templatable {
    /** Ways to narrow a teacher's list. */
    private const TEACHER_FILTERS = ['all', 'tograde', 'open', 'closed', 'unpublished'];

    /**
     * Constructor.
     *
     * @param int $now Current time.
     * @param int $courseid Only this course, or 0 for all.
     * @param string $show A filter, or an empty string for the usual one.
     * @param string $search Words from the title.
     * @param string $sort soonest or latest.
     */
    public function __construct(
        /** @var int Current time. */
        private readonly int $now,
        /** @var int Only this course, or 0 for all. */
        private readonly int $courseid = 0,
        /** @var string A filter, or an empty string for the usual one. */
        private readonly string $show = '',
        /** @var string Words from the title. */
        private readonly string $search = '',
        /** @var string Order by deadline: soonest or latest first. */
        private readonly string $sort = '',
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $courses = enrol_get_my_courses(['showgrades', 'marker']);
        $teaching = array_filter(
            $courses,
            static fn($course) => has_capability('mod/assign:grade', \core\context\course::instance($course->id)),
        );
        $learning = array_diff_key($courses, $teaching);

        $options = [['value' => 0, 'label' => get_string('allcourses', 'local_netib')]];
        foreach ($courses as $course) {
            $options[] = [
                'value' => $course->id,
                'label' => format_string($course->fullname, true, ['escape' => false]),
                'isselected' => $course->id == $this->courseid,
            ];
        }
        $student = $learning ? $this->export_student($learning) : null;
        $teacher = $teaching ? $this->export_teacher($teaching) : null;
        return [
            'iscourse' => (bool) $this->courseid,
            'courseid' => $this->courseid,
            'allurl' => (new \core\url('/local/netib/assignments.php'))->out(false),
            'homeworkurl' => array_filter($teaching, \local_netib\local\homework::can_create(...)) ? (new \core\url(
                '/local/netib/homework.php',
                $this->courseid ? ['course' => $this->courseid] : [],
            ))->out(false) : null,
            'courses' => $options,
            'show' => $this->show,
            'search' => $this->search,
            'islatest' => $this->sort === 'latest',
            'student' => $student,
            'teacher' => $teacher,
            // Someone who both learns and teaches needs to know which list is which.
            'hasboth' => $student && $teacher,
            'hascourses' => (bool) $courses,
        ];
    }

    /**
     * The student's list.
     *
     * @param \stdClass[] $courses
     * @return array
     */
    private function export_student(array $courses): array {
        $work = new student_work($this->in_course($courses), $this->now);
        $counts = $work->counts();
        $show = in_array($this->show, student_work::FILTERS, true) ? $this->show : 'todo';
        $items = $this->narrow($show === 'graded' && !$this->sort ? $work->recently_graded() : $work->filter($show));
        return [
            'tabs' => $this->export_tabs(student_work::FILTERS, $counts, $show, 'filter_'),
            'hasitems' => (bool) $items,
            'items' => array_map(work_presenter::student_item(...), $items),
            'empty' => get_string($this->search !== '' ? 'nomatches' : "empty_$show", 'local_netib'),
        ];
    }

    /**
     * The teacher's list.
     *
     * @param \stdClass[] $courses
     * @return array
     */
    private function export_teacher(array $courses): array {
        $all = teacher_work::get_items($this->in_course($courses), $this->now);
        $matches = static fn(string $filter) => array_values(array_filter($all, static fn($item) => match ($filter) {
            'all' => true,
            'tograde' => $item->counts['tograde'] > 0,
            'open' => $item->ispublished && !$item->ispastdue,
            'closed' => $item->ispublished && $item->ispastdue,
            'unpublished' => !$item->ispublished,
        }));
        $filters = array_combine(self::TEACHER_FILTERS, self::TEACHER_FILTERS);
        $counts = array_map(static fn($filter) => count($matches($filter)), $filters);
        $show = in_array($this->show, self::TEACHER_FILTERS, true) ? $this->show : 'all';
        $items = $this->narrow($matches($show));
        return [
            'tabs' => $this->export_tabs(self::TEACHER_FILTERS, $counts, $show, 'teacherfilter_'),
            'hasitems' => (bool) $items,
            'items' => array_map(work_presenter::teacher_item(...), $items),
            'empty' => get_string($this->search !== '' ? 'nomatches' : 'noassignments', 'local_netib'),
        ];
    }

    /**
     * Keeps the chosen course.
     *
     * @param \stdClass[] $courses
     * @return \stdClass[]
     */
    private function in_course(array $courses): array {
        return $this->courseid ? array_intersect_key($courses, [$this->courseid => true]) : $courses;
    }

    /**
     * Applies the search and the order.
     *
     * @param \stdClass[] $items
     * @return \stdClass[]
     */
    private function narrow(array $items): array {
        if ($this->search !== '') {
            $needle = \core_text::strtolower($this->search);
            $items = array_values(array_filter(
                $items,
                static fn($item) => str_contains(\core_text::strtolower($item->name), $needle),
            ));
        }
        if ($this->sort === 'latest') {
            usort($items, static fn($a, $b) => $b->duedate <=> $a->duedate);
        }
        return $items;
    }

    /**
     * Links to each filter, with the number of items behind them.
     *
     * @param string[] $filters
     * @param int[] $counts
     * @param string $current
     * @param string $prefix Of the language strings.
     * @return array
     */
    private function export_tabs(array $filters, array $counts, string $current, string $prefix): array {
        return array_map(fn(string $filter) => [
            'label' => get_string($prefix . $filter, 'local_netib'),
            'count' => $counts[$filter],
            'iscurrent' => $filter === $current,
            'url' => (new \core\url('/local/netib/assignments.php', array_filter([
                'show' => $filter,
                'course' => $this->courseid,
                'q' => $this->search,
                'sort' => $this->sort,
            ])))->out(false),
        ], $filters);
    }
}
