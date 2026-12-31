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

use local_netib\local\course_grades;
use local_netib\local\student_work;
use local_netib\local\whatif;
use local_netib\local\work_state;

/**
 * A student's results: all courses, or one course in detail.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class grades implements \core\output\renderable, \core\output\templatable {
    /**
     * Constructor.
     *
     * @param int $now Current time.
     * @param \stdClass|null $course One course the user learns in, or null for all.
     * @param bool $iswhatif Show the calculator.
     * @param string[] $guesses What the student typed into the calculator, by grade item id.
     */
    public function __construct(
        /** @var int Current time. */
        private readonly int $now,
        /** @var \stdClass|null One course, or null for all. */
        private readonly ?\stdClass $course = null,
        /** @var bool Show the calculator. */
        private readonly bool $iswhatif = false,
        /** @var string[] What the student typed, by grade item id. */
        private readonly array $guesses = [],
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        return $this->course ? $this->export_course($this->course) : $this->export_overview();
    }

    /**
     * Every course with its total.
     *
     * @return array
     */
    private function export_overview(): array {
        $courses = enrol_get_my_courses(['showgrades', 'marker']);
        $learning = [];
        $teaching = [];
        foreach ($courses as $course) {
            $context = \core\context\course::instance($course->id);
            if (has_capability('mod/assign:grade', $context)) {
                $teaching[$course->id] = $course;
            } else {
                $learning[$course->id] = $course;
            }
        }

        $work = new student_work($learning, $this->now);
        $rows = [];
        foreach ($learning as $course) {
            $row = [
                'name' => self::course_name($course),
                'url' => self::url(['id' => $course->id]),
                'isvisible' => course_grades::can_view($course),
                'missing' => $this->export_counts($course, $work),
            ];
            $grades = $row['isvisible'] ? course_grades::read($course) : null;
            $row['isbusy'] = $row['isvisible'] && !$grades;
            if ($grades) {
                $row['total'] = self::export_result($grades->total);
                $row['iswithheld'] = $grades->is_total_withheld();
                $row['feedback'] = self::latest_feedback($grades->items);
            }
            $rows[] = $row;
        }

        $books = [];
        foreach ($teaching as $course) {
            if (has_capability('gradereport/grader:view', \core\context\course::instance($course->id))) {
                $books[] = [
                    'name' => self::course_name($course),
                    'url' => (new \core\url('/grade/report/grader/index.php', ['id' => $course->id]))->out(false),
                ];
            }
        }
        return [
            'haslearning' => (bool) $rows,
            'learning' => $rows,
            'hasteaching' => (bool) $books,
            'teaching' => $books,
            'hasboth' => $rows && $books,
            'isempty' => !$rows && !$books,
        ];
    }

    /**
     * One course: the total, and everything it is made of.
     *
     * @param \stdClass $course
     * @return array
     */
    private function export_course(\stdClass $course): array {
        $work = new student_work([$course->id => $course], $this->now);
        $data = [
            'name' => self::course_name($course),
            'overviewurl' => self::url(),
            'courseurl' => \local_netib\local\links::course($course->id)->out(false),
            'url' => self::url(['id' => $course->id]),
            'id' => $course->id,
            'missing' => $this->export_counts($course, $work),
            'contacturl' => \local_netib\local\contact::can_write_to_teachers($course)
                ? \local_netib\local\links::contact($course->id, 0, ['topic' => 'grade'])->out(false) : null,
        ];
        $grades = course_grades::read($course, true);
        if (!$grades) {
            return $data + ['isbusy' => true];
        }

        $whatif = new whatif($course->id, $this->get_userid());
        $isavailable = $whatif->is_available($grades->total);
        $iswhatif = $this->iswhatif && $isavailable;
        [$changes, $errors] = $iswhatif ? $this->read_guesses($grades->items) : [[], []];

        // Assignments that the gradebook leaves out, for example while their grades are held back, still belong to the course.
        $states = array_column($work->get_items(), null, 'cmid');
        $items = $grades->items;
        $shown = array_column($items, 'cmid');
        foreach ($states as $cmid => $item) {
            if (!in_array($cmid, $shown)) {
                $items[] = (object) [
                    'id' => 0, 'name' => $item->name, 'type' => 'mod', 'module' => 'assign', 'instance' => $item->id,
                    'cmid' => $cmid, 'categoryid' => $grades->rootid, 'value' => null, 'min' => 0, 'max' => 0,
                    'isvalue' => false, 'text' => null, 'percentage' => null, 'letter' => null, 'weight' => null,
                    'hint' => 'unlisted', 'feedback' => '', 'feedbackformat' => FORMAT_HTML, 'timegraded' => 0,
                ];
            }
        }
        $quizzes = $this->get_quiz_states($course, $items);

        $groups = [];
        foreach ($items as $row) {
            $state = $row->module === 'assign' && isset($states[$row->cmid])
                ? $states[$row->cmid] : ($row->module === 'quiz' ? $quizzes[$row->instance] ?? null : null);
            $category = $grades->categories[$row->categoryid] ?? null;
            $groups[$row->categoryid] ??= [
                'title' => $category?->name ?? '',
                'total' => $category && !$iswhatif ? self::export_result($category) : null,
                'weight' => $category ? self::weight($category) : '',
                'items' => [],
            ];
            $exported = $this->export_item($course, $row, $state);
            if ($iswhatif && $row->isvalue && $row->hint !== 'excluded') {
                $guess = $this->guesses[$row->id] ?? '';
                $exported['input'] = [
                    'id' => $row->id,
                    'value' => $guess,
                    'max' => format_float($row->max, 2, true, true),
                    'error' => $errors[$row->id] ?? '',
                ];
            }
            $groups[$row->categoryid]['items'][] = $exported;
        }
        // Work outside any category comes last, under a heading of its own when there are categories.
        if (isset($groups[$grades->rootid])) {
            $root = $groups[$grades->rootid];
            unset($groups[$grades->rootid]);
            $root['title'] = $groups ? get_string('othergraded', 'local_netib') : get_string('gradeditems', 'local_netib');
            $groups[] = $root;
        }

        $estimate = null;
        if ($changes && !$errors) {
            $result = $whatif->calculate($changes);
            $estimate = $result->value === null ? null : [
                'text' => format_float($result->value, 2, true, true) . ' / ' . format_float($result->max, 2, true, true),
                'percentage' => $grades->total->percentage !== null || $grades->total->value === null
                    ? self::percentage($result->value, $result->min, $result->max) : '',
            ];
        }
        return $data + [
            'total' => self::export_result($grades->total),
            'iswithheld' => $grades->is_total_withheld(),
            'basis' => get_string($grades->onlygraded ? 'basis_graded' : 'basis_all', 'local_netib'),
            'hasgroups' => (bool) $groups,
            'groups' => array_values($groups),
            'canwhatif' => $isavailable && !$iswhatif,
            'nowhatif' => !$isavailable,
            'whatifurl' => self::url(['id' => $course->id, 'whatif' => 1]),
            'iswhatif' => $iswhatif,
            'estimate' => $estimate,
            'haserrors' => (bool) $errors,
        ];
    }

    /**
     * One graded thing.
     *
     * @param \stdClass $course
     * @param \stdClass $row From course_grades.
     * @param \stdClass|null $state An item of student_work, or an entry of get_quiz_states().
     * @return array
     */
    private function export_item(\stdClass $course, \stdClass $row, ?\stdClass $state): array {
        $context = \core\context\course::instance($course->id);
        $status = match (true) {
            $row->hint === 'excluded' => ['label' => get_string('status_excused', 'local_netib'), 'style' => 'closed'],
            $row->value !== null => ['label' => get_string('status_graded', 'local_netib'), 'style' => 'done'],
            $state && isset($state->state) => work_presenter::status($state->state),
            $state !== null => $state->status,
            default => ['label' => get_string('nogradeyet', 'local_netib'), 'style' => 'open'],
        };
        if ($state && isset($state->state) && $row->value === null && $state->state->status === work_state::SUBMITTED) {
            $status['label'] .= ', ' . get_string('gradenotreleased', 'local_netib');
        }
        $details = [];
        if ($row->value === null && $state && $state->duedate) {
            $details[] = get_string('dueon', 'local_netib', work_presenter::moment($state->duedate));
        }
        if ($weight = self::weight($row)) {
            $details[] = $weight;
        }
        return [
            'name' => $row->name,
            'kind' => match (true) {
                $row->module === 'assign' => get_string('homework', 'local_netib'),
                (bool) $row->module => get_string('modulename', $row->module),
                default => get_string('manualitem', 'grades'),
            },
            'url' => $state->url ?? ($row->cmid ? get_fast_modinfo($course)->get_cm($row->cmid)->url?->out(false) : null),
            'status' => $status,
            'details' => $details,
            'result' => self::export_result($row),
            'feedback' => trim(strip_tags($row->feedback, '<img>')) === '' ? '' : format_text(
                $row->feedback,
                $row->feedbackformat,
                ['context' => $row->cmid ? \core\context\module::instance($row->cmid) : $context],
            ),
        ];
    }

    /**
     * Where the student stands with each quiz that has no grade yet.
     *
     * @param \stdClass $course
     * @param \stdClass[] $rows
     * @return \stdClass[] status, duedate and url, by quiz id.
     */
    private function get_quiz_states(\stdClass $course, array $rows): array {
        global $CFG, $DB;

        $ids = array_column(array_filter($rows, static fn($row) => $row->module === 'quiz'), 'instance');
        if (!$ids) {
            return [];
        }
        require_once($CFG->dirroot . '/mod/quiz/lib.php');
        [$insql, $params] = $DB->get_in_or_equal($ids, SQL_PARAMS_NAMED);
        $attempts = $DB->get_records_sql_menu(
            "SELECT quiz, MAX(timefinish) FROM {quiz_attempts}
              WHERE quiz $insql AND userid = :userid AND preview = 0 GROUP BY quiz",
            $params + ['userid' => $this->get_userid()],
        );
        $visible = \local_netib\local\course_activities::visible($course, 'quiz');
        $states = [];
        foreach ($DB->get_records_list('quiz', 'id', $ids) as $quiz) {
            $quiz = quiz_update_effective_access($quiz, $this->get_userid());
            [$key, $style] = match (true) {
                !empty($attempts[$quiz->id]) => ['quiz_done', 'done'],
                isset($attempts[$quiz->id]) => ['quiz_started', 'partial'],
                $quiz->timeopen > $this->now => ['quiz_notopen', 'closed'],
                $quiz->timeclose && $quiz->timeclose < $this->now => ['quiz_missed', 'urgent'],
                default => ['quiz_todo', 'open'],
            };
            $states[$quiz->id] = (object) [
                'status' => ['label' => get_string($key, 'local_netib'), 'style' => $style],
                'duedate' => (int) ($quiz->duedate ?: $quiz->timeclose),
                'url' => isset($visible[$quiz->id]) ? $visible[$quiz->id]->url->out(false) : null,
            ];
        }
        return $states;
    }

    /**
     * Checks what was typed into the calculator.
     *
     * @param \stdClass[] $rows
     * @return array[] The grades by item id, and the error messages by item id.
     */
    private function read_guesses(array $rows): array {
        $changes = [];
        $errors = [];
        foreach ($rows as $row) {
            $guess = trim($this->guesses[$row->id] ?? '');
            if ($guess === '' || !$row->isvalue || $row->hint === 'excluded') {
                continue;
            }
            $value = unformat_float($guess, true);
            if ($value === false || $value === null || $value < $row->min || $value > $row->max) {
                $errors[$row->id] = get_string('error_guess', 'local_netib', [
                    'min' => format_float($row->min, 2, true, true),
                    'max' => format_float($row->max, 2, true, true),
                ]);
            } else {
                $changes[$row->id] = (float) $value;
            }
        }
        return [$changes, $errors];
    }

    /**
     * Work of one course that was not handed in, with the same counts and links as on the assignments page.
     *
     * @param \stdClass $course
     * @param student_work $work
     * @return array
     */
    private function export_counts(\stdClass $course, student_work $work): array {
        $mine = static fn(array $items) => count(array_filter($items, static fn($item) => $item->courseid == $course->id));
        $counts = [
            'overdue' => $mine($work->filter('overdue')),
            'todo' => $mine($work->filter('todo')),
            'closed' => $mine(array_filter(
                $work->filter('closed'),
                static fn($item) => $item->state->status === work_state::MISSING,
            )),
        ];
        $links = [];
        foreach (array_filter($counts) as $show => $count) {
            $links[] = [
                'label' => get_string(
                    ['overdue' => 'count_overdue', 'todo' => 'count_todo', 'closed' => 'count_missing'][$show],
                    'local_netib',
                    $count,
                ),
                'isurgent' => $show !== 'todo',
                'url' => (new \core\url('/local/netib/assignments.php', ['course' => $course->id, 'show' => $show]))->out(false),
            ];
        }
        return $links;
    }

    /**
     * The last comment a teacher released in a course.
     *
     * @param \stdClass[] $rows
     * @return array|null
     */
    private static function latest_feedback(array $rows): ?array {
        $rows = array_filter($rows, static fn($row) => trim(strip_tags($row->feedback)) !== '');
        usort($rows, static fn($a, $b) => $b->timegraded <=> $a->timegraded);
        if (!$rows) {
            return null;
        }
        $text = html_entity_decode(strip_tags(str_replace('<', ' <', $rows[0]->feedback)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        return ['name' => $rows[0]->name, 'text' => shorten_text(trim(preg_replace('/\s+/u', ' ', $text)), 110)];
    }

    /**
     * A grade in each of the forms the school shows.
     *
     * @param \stdClass|null $row From course_grades.
     * @return array|null Null without a grade.
     */
    private static function export_result(?\stdClass $row): ?array {
        if (!$row || $row->text === null) {
            return null;
        }
        return [
            'text' => $row->text,
            'percentage' => $row->percentage === null ? '' : self::percentage($row->value, $row->min, $row->max),
            'letter' => $row->letter,
        ];
    }

    /**
     * A percentage with one decimal at most.
     *
     * @param float $value
     * @param float $min
     * @param float $max
     * @return string
     */
    private static function percentage(float $value, float $min, float $max): string {
        return $max > $min ? format_float(100 * ($value - $min) / ($max - $min), 1, true, true) . '%' : '';
    }

    /**
     * What a grade counts for, in words.
     *
     * @param \stdClass $row From course_grades.
     * @return string
     */
    private static function weight(\stdClass $row): string {
        return match (true) {
            in_array($row->hint, ['dropped', 'extra']) => get_string("counts_$row->hint", 'local_netib'),
            $row->hint === 'used' && $row->weight !== null && $row->value !== null
                => get_string('counts_used', 'local_netib', format_float(100 * $row->weight, 1, true, true)),
            default => '',
        };
    }

    /**
     * Address of the page.
     *
     * @param array $params
     * @return string
     */
    private static function url(array $params = []): string {
        return (new \core\url('/local/netib/grades.php', $params))->out(false);
    }

    /**
     * Name of a course.
     *
     * @param \stdClass $course
     * @return string
     */
    private static function course_name(\stdClass $course): string {
        $context = \core\context\course::instance($course->id);
        return format_string($course->fullname, true, ['context' => $context, 'escape' => false]);
    }

    /**
     * The student.
     *
     * @return int
     */
    private function get_userid(): int {
        global $USER;
        return (int) $USER->id;
    }
}
