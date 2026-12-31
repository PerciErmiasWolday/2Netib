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

namespace local_netib\local;

/**
 * The current user's own assignments across their courses.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class student_work {
    /** Ways to narrow the list, in the order they are offered. */
    public const FILTERS = ['todo', 'overdue', 'draft', 'returned', 'submitted', 'graded', 'closed', 'all'];

    /** @var \stdClass[]|null Items, built once per request. */
    private ?array $items = null;

    /**
     * Constructor.
     *
     * @param \stdClass[] $courses The current user's courses.
     * @param int $now Current time.
     */
    public function __construct(
        /** @var \stdClass[] The current user's courses. */
        private readonly array $courses,
        /** @var int Current time. */
        private readonly int $now,
    ) {
    }

    /**
     * All assignments, ordered by deadline with undated work last.
     *
     * @return \stdClass[] Each with a work_state in state.
     */
    public function get_items(): array {
        global $CFG, $DB, $USER;

        if ($this->items !== null) {
            return $this->items;
        }
        require_once($CFG->dirroot . '/mod/assign/locallib.php');

        $cms = [];
        foreach ($this->courses as $course) {
            foreach (course_activities::visible($course, 'assign') as $cm) {
                if (has_capability('mod/assign:submit', $cm->context, null, false)) {
                    $cms[$cm->instance] = $cm;
                }
            }
        }
        if (!$cms) {
            return $this->items = [];
        }

        $assigns = $DB->get_records_list('assign', 'id', array_keys($cms));
        $deadlines = new deadlines($assigns, [$USER->id]);
        [$insql, $params] = $DB->get_in_or_equal(array_keys($cms), SQL_PARAMS_NAMED);
        $submissions = $DB->get_records_select(
            'assign_submission',
            "assignment $insql AND userid = :userid AND latest = 1",
            $params + ['userid' => $USER->id],
            '',
            'assignment, status, attemptnumber, timemodified',
        );
        // The gradebook keeps the grade of the last attempt until the next one is graded.
        $isgraded = $DB->get_records_sql_menu(
            "SELECT g.assignment, g.attemptnumber
               FROM {assign_grades} g
               JOIN {assign_submission} s ON s.assignment = g.assignment AND s.userid = g.userid AND s.latest = 1
                    AND s.attemptnumber = g.attemptnumber
              WHERE g.assignment $insql AND g.userid = :userid AND g.grade >= 0",
            $params + ['userid' => $USER->id],
        );
        $grades = visible_grades::get($this->courses, 'assign', array_keys($cms));

        $items = [];
        foreach ($cms as $instanceid => $cm) {
            $assign = $assigns[$instanceid];
            $submission = $submissions[$instanceid] ?? null;
            if ($assign->teamsubmission) {
                // Rare enough to pay for a full assign object: the submission belongs to the group.
                $team = (new \assign($cm->context, $cm, $cm->get_course()))->get_group_submission($USER->id, 0, false);
                $submission = $team ?: null;
            }
            $grade = $grades[$instanceid] ?? null;
            $isagain = $submission && $submission->attemptnumber > 0;
            if ($grade && $isagain && !isset($isgraded[$instanceid]) && !$grade->isoverridden) {
                $grade->text = null;
            }
            $state = work_state::decide(
                $deadlines->get($instanceid, $USER->id),
                $submission,
                isset($grade->text),
                !empty($grade->isexcused),
                $this->now,
                (bool) $assign->nosubmissions,
            );

            $items[] = (object) [
                'id' => (int) $instanceid,
                'cmid' => (int) $cm->id,
                'courseid' => (int) $cm->course,
                'name' => $cm->get_formatted_name(['escape' => false]),
                'coursename' => format_string($cm->get_course()->fullname, true, ['context' => $cm->context, 'escape' => false]),
                'url' => (new \core\url('/local/netib/work.php', ['id' => $cm->id]))->out(false),
                'duedate' => $state->duedate,
                'maxpoints' => $assign->grade > 0 ? (float) $assign->grade : null,
                'state' => $state,
                'grade' => $grade->text ?? null,
                'hascomment' => $grade->hascomment ?? false,
                'timegraded' => $grade->time ?? 0,
            ];
        }

        \core_collator::asort_objects_by_property($items, 'name');
        usort($items, static fn($a, $b) => ($a->duedate ?: PHP_INT_MAX) <=> ($b->duedate ?: PHP_INT_MAX));
        return $this->items = $items;
    }

    /**
     * One assignment.
     *
     * @param int $cmid
     * @return \stdClass|null
     */
    public function find(int $cmid): ?\stdClass {
        foreach ($this->get_items() as $item) {
            if ($item->cmid === $cmid) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Items that match one of the filters.
     *
     * @param string $filter One of FILTERS.
     * @return \stdClass[]
     */
    public function filter(string $filter): array {
        $matches = static fn(work_state $state): bool => match ($filter) {
            'todo' => $state->is_outstanding(),
            'overdue' => $state->isoverdue,
            'draft' => $state->status === work_state::DRAFT,
            'returned' => $state->status === work_state::RETURNED,
            'submitted' => $state->status === work_state::SUBMITTED,
            'graded' => $state->status === work_state::GRADED,
            'closed' => in_array($state->status, [work_state::MISSING, work_state::EXCUSED], true),
            'all' => true,
        };
        return array_values(array_filter($this->get_items(), static fn($item) => $matches($item->state)));
    }

    /**
     * How many items each filter shows.
     *
     * @return int[] Keyed by filter.
     */
    public function counts(): array {
        $counts = [];
        foreach (self::FILTERS as $filter) {
            $counts[$filter] = count($this->filter($filter));
        }
        return $counts;
    }

    /**
     * Graded items, most recent first.
     *
     * @return \stdClass[]
     */
    public function recently_graded(): array {
        $items = $this->filter('graded');
        usort($items, static fn($a, $b) => $b->timegraded <=> $a->timegraded);
        return $items;
    }
}
