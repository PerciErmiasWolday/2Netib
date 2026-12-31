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

use local_netib\local\links;
use local_netib\local\outline;
use local_netib\local\student_work;
use local_netib\local\work_state;

/**
 * The home page of a course: for a student what to do now, for a teacher what waits and the tools for teaching.
 *
 * @package    local_netib
 * @copyright  2026 2Netib
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
final class course_home implements \core\output\renderable, \core\output\templatable {
    /** Rows shown per list. The pages of the course menu have the rest. */
    private const LIMIT = 4;

    /**
     * Constructor.
     *
     * @param \stdClass $course
     * @param int $now Current time.
     */
    public function __construct(
        /** @var \stdClass The course. */
        private readonly \stdClass $course,
        /** @var int Current time. */
        private readonly int $now,
    ) {
    }

    #[\Override]
    public function export_for_template(\core\output\renderer_base $output): array {
        $course = $this->course;
        $context = \core\context\course::instance($course->id);
        $outline = new outline($course);
        $isstaff = has_any_capability(['mod/assign:grade', 'mod/assign:viewgrades'], $context)
            || !has_capability('mod/assign:submit', $context, null, false);
        $work = new student_work($isstaff ? [] : [$course->id => $course], $this->now);
        $presenter = new item_presenter($course, $this->now, $work);
        $current = $outline->get_current();

        $announcements = array_map(static function (\stdClass $one): array {
            return ['moment' => work_presenter::moment($one->time)] + (array) $one;
        }, \local_netib\local\announcements::latest([$course->id => $course], 3));

        return [
            'name' => format_string($course->fullname, true, ['context' => $context, 'escape' => false]),
            'id' => $course->id,
            'iscourse' => true,
            'teachers' => $this->get_teachers(),
            'ishidden' => !$course->visible,
            'current' => $current ? $presenter->unit($outline, $current, $current->number) + [
                'url' => (new \core\url('/local/netib/lessons.php', ['id' => $course->id], "unit-$current->number"))->out(false),
                'homeworkurl' => $isstaff && \local_netib\local\homework::can_create($course) ? (new \core\url(
                    '/local/netib/homework.php',
                    ['course' => $course->id, 'topic' => $current->number],
                ))->out(false) : null,
            ] : null,
            'isstaff' => $isstaff,
            'hasannouncements' => (bool) $announcements,
            'announcements' => $announcements,
            'announcementsurl' => (new \core\url('/local/netib/announcements.php', ['id' => $course->id]))->out(false),
            'lessonsurl' => (new \core\url('/local/netib/lessons.php', ['id' => $course->id]))->out(false),
            'assignmentsurl' => (new \core\url('/local/netib/assignments.php', ['course' => $course->id]))->out(false),
            'quizzes' => $quizzes = $this->get_quizzes(),
            'hasquizzes' => (bool) $quizzes,
            'quizzesurl' => (new \core\url('/local/netib/quizzes.php', ['id' => $course->id]))->out(false),
        ] + ($isstaff ? $this->export_staff($context) : $this->export_student($outline, $presenter, $work));
    }

    /**
     * What a student needs besides the current unit.
     *
     * @param outline $outline
     * @param item_presenter $presenter
     * @param student_work $work
     * @return array
     */
    private function export_student(outline $outline, item_presenter $presenter, student_work $work): array {
        global $USER;

        $todo = array_filter($work->get_items(), fn($item) => $item->state->is_outstanding()
            || ($item->state->status === work_state::MISSING && $item->duedate > $this->now - 14 * DAYSECS));
        $sections = array_intersect_key(
            \local_netib\local\homework::get_class_sections($this->course->id),
            array_flip(groups_get_user_groups($this->course->id, $USER->id)[0]),
        );
        $next = $outline->get_continuation();
        $progress = $outline->get_progress();
        $feedback = parts::feedback([$this->course->id => $this->course], $work, 3);

        // What the teacher put at the top of the course for everybody: a syllabus, the book, the rules.
        $general = $outline->get_units()[0] ?? null;
        $important = array_filter(
            $general->items ?? [],
            static fn($item) => $item->url && outline::is_material($item->cm),
        );

        return [
            'section' => implode(', ', $sections),
            'continue' => $next ? $presenter->row($next) + [
                'unit' => $outline->get_units()[$next->unit]->name,
                'isstarted' => (bool) $outline->get_last_opened(),
            ] : null,
            'progress' => $progress->all ? ['text' => get_string('progress_course', 'local_netib', (array) $progress)]
                + (array) $progress : null,
            'todocount' => count($todo),
            'hastodo' => (bool) $todo,
            'todo' => array_map(work_presenter::student_item(...), array_slice(array_values($todo), 0, self::LIMIT)),
            'feedback' => $feedback,
            'hasimportant' => (bool) $important,
            'important' => array_map($presenter->row(...), array_values($important)),
            'contacturl' => \local_netib\local\contact::can_write_to_teachers($this->course)
                ? links::contact($this->course->id)->out(false) : null,
        ];
    }

    /**
     * What a teacher needs besides the current unit.
     *
     * @param \core\context\course $context
     * @return array
     */
    private function export_staff(\core\context\course $context): array {
        $course = $this->course;
        $page = static fn(string $name, array $params = []) => (new \core\url(
            "/local/netib/$name.php",
            ['id' => $course->id] + $params,
        ))->out(false);
        $canmanage = has_capability('moodle/course:manageactivities', $context);
        $cangrade = has_capability('mod/assign:grade', $context);
        $items = $cangrade ? \local_netib\local\teacher_work::get_items([$course->id => $course], $this->now, true) : [];
        $waiting = array_values(array_filter($items, static fn($item) => $item->counts['tograde'] > 0));
        $scope = \local_netib\local\scope::resolve($context, $course->id);
        $students = $scope->filter(get_enrolled_users($context, 'mod/assign:submit', 0, 'u.id', null, 0, 0, true));

        $tools = [];
        $add = static function (bool $isallowed, string $label, string $url) use (&$tools): void {
            if ($isallowed) {
                $tools[] = ['label' => get_string($label, 'local_netib'), 'url' => $url];
            }
        };
        $add($canmanage, 'tool_lesson', $page('material', ['type' => 'text']));
        $add($canmanage, 'tool_upload', $page('material', ['type' => 'file']));
        $add(\local_netib\local\homework::can_create($course), 'createhomework', (new \core\url(
            '/local/netib/homework.php',
            ['course' => $course->id],
        ))->out(false));
        $add((bool) \local_netib\local\announcements::get_place($course), 'tool_announce', $page('announce'));
        $add($cangrade, 'tool_message', $page('contact'));
        $add($cangrade, 'classprogress', $page('progress'));
        $add($canmanage, 'managecontent', $page('content'));
        // The rest of Moodle: settings, reports, question bank, activity types without a page of ours.
        $add(true, 'moodlecourse', links::classic_course($course->id)->out(false));

        return [
            'section' => $scope->get_name(),
            'studentcount' => get_string('studentcount', 'local_netib', count($students)),
            'tools' => $tools,
            'cangrade' => $cangrade,
            'haswaiting' => (bool) $waiting,
            'waiting' => array_map(work_presenter::teacher_item(...), array_slice($waiting, 0, self::LIMIT)),
            'previewurl' => parts::student_view_url($context, new \core\url('/local/netib/course.php', ['id' => $course->id])),
            'sesskey' => sesskey(),
            'contenturl' => $canmanage ? $page('content') : null,
        ];
    }

    /**
     * The teachers of the course.
     *
     * @return string
     */
    private function get_teachers(): string {
        return parts::teachers($this->course);
    }

    /**
     * Quizzes with a date still to come.
     *
     * @return array
     */
    private function get_quizzes(): array {
        $quizzes = \local_netib\local\course_feed::get_upcoming_quizzes([$this->course->id => $this->course], $this->now);
        return array_map(static function (\stdClass $quiz): array {
            $key = $quiz->isopen ? 'closeson' : 'openson';
            return ['moment' => get_string($key, 'local_netib', work_presenter::moment($quiz->time))] + (array) $quiz;
        }, array_slice($quizzes, 0, 3));
    }
}
